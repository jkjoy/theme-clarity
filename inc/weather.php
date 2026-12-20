<?php
if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

function clarity_weather_cache_dir(): string
{
    return dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'cache';
}

function clarity_weather_client_ip(): ?string
{
    // The edge proxy must overwrite client IP headers. If its selected value
    // is unusable, do not walk down the chain and locate the proxy instead.
    if (defined('__TYPECHO_IP_SOURCE__')) {
        $header = 'HTTP_' . strtoupper(str_replace('-', '_', __TYPECHO_IP_SOURCE__));
        $address = $_SERVER[$header] ?? '';
    } else {
        $address = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['HTTP_X_FORWARDED_FOR']
            ?? $_SERVER['HTTP_X_REAL_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? '';
    }

    $ip = trim(explode(',', $address, 2)[0]);
    $packed = inet_pton($ip);
    if ($packed === false) {
        return null;
    }
    // IPv4-mapped IPv6 is common on dual-stack web servers.
    if (strlen($packed) === 16 && substr($packed, 0, 12) === str_repeat("\0", 10) . "\xff\xff") {
        $packed = substr($packed, 12);
    }
    // Multicast addresses cannot identify an individual visitor.
    if (strlen($packed) === 4 ? ord($packed[0]) >= 224 : ord($packed[0]) === 255) {
        return null;
    }
    $ip = inet_ntop($packed);
    $flags = defined('FILTER_FLAG_GLOBAL_RANGE') ? FILTER_FLAG_GLOBAL_RANGE
        : FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE;
    return filter_var($ip, FILTER_VALIDATE_IP, $flags) !== false ? $ip : null;
}

function clarity_weather_valid(array $data): bool
{
    return is_string($data['city'] ?? null) && trim($data['city']) !== ''
        && is_numeric($data['temperature'] ?? null);
}

function clarity_weather_read_cache(string $file): ?array
{
    if (!is_file($file)) {
        return null;
    }
    $cached = json_decode((string) @file_get_contents($file), true);
    if (!is_array($cached['data'] ?? null) || !clarity_weather_valid($cached['data'])) {
        return null;
    }
    $age = time() - (int) ($cached['time'] ?? 0);
    return $age >= 0 && $age < 1800 ? $cached['data'] : null;
}

function clarity_weather_write_cache(string $file, array $data): void
{
    $dir = dirname($file);
    if (!clarity_fs_mkdir($dir) || !is_writable($dir)) {
        return;
    }
    $payload = json_encode(['time' => time(), 'data' => $data], JSON_UNESCAPED_UNICODE);
    if (is_string($payload)) {
        $tmp = $file . '.tmp-' . uniqid('', true);
        if (@file_put_contents($tmp, $payload, LOCK_EX) !== strlen($payload) || !@rename($tmp, $file)) {
            @unlink($tmp);
        }
    }
}

function clarity_weather_lookup(string $key, string $visitorIp): array
{
    $id = hash('sha256', $key . "\n" . $visitorIp . "\n" . \Typecho\Date::$timezoneOffset);
    $file = clarity_weather_cache_dir() . DIRECTORY_SEPARATOR . 'clarity-weather-' . $id . '.json';
    $cached = clarity_weather_read_cache($file);
    if ($cached !== null) {
        return $cached;
    }

    $query = http_build_query([
        'key' => $key,
        'location' => $visitorIp,
        'language' => 'zh-Hans',
        'unit' => 'c',
    ]);
    $url = 'https://api.seniverse.com/v3/weather/now.json?' . $query;
    $resp = clarity_http_get_json($url, ['Accept' => 'application/json'], 6, true);
    // These codes refer to location coverage, unknown city, failed IP lookup or coordinates.
    if (!empty($resp['status_code'])) {
        $locationError = in_array($resp['status_code'], ['AP010006', 'AP010010', 'AP010011', 'AP010017'], true);
        return ['error' => $locationError ? 'location unavailable' : 'upstream error'];
    }
    if (($resp['results'] ?? null) === []) {
        return ['error' => 'location unavailable'];
    }
    $entry = $resp['results'][0] ?? null;
    $city = $entry['location']['name'] ?? null;
    $temperature = $entry['now']['temperature'] ?? null;
    if (!clarity_weather_valid(['city' => $city, 'temperature' => $temperature])) {
        return ['error' => 'upstream error'];
    }

    $lastUpdate = $entry['last_update'] ?? '';
    $ts = is_string($lastUpdate) && $lastUpdate !== '' ? strtotime($lastUpdate) : false;
    $code = $entry['now']['code'] ?? null;
    $text = $entry['now']['text'] ?? '';
    $data = [
        'temperature' => (string) $temperature,
        'text' => is_string($text) ? $text : '',
        'code' => is_numeric($code) && $code >= 0 && $code <= 38 ? (string) (int) $code : '99',
        'city' => trim($city),
        'updateTime' => $ts !== false ? (new \Typecho\Date($ts))->format('H:i') . ' 更新' : '',
    ];
    clarity_weather_write_cache($file, $data);
    return $data;
}

function clarity_handle_weather_proxy($response): void
{
    // Use Typecho's response object so its output buffer preserves error statuses.
    $response->setHeader('Cache-Control', 'private, no-store');
    $key = trim((string) clarity_opt('weather_key', ''));
    if ($key === '') {
        $response->setStatus(404)->throwJson(['error' => 'weather disabled']);
    }

    // Sending location=ip from PHP would give the server's city.
    $visitorIp = clarity_weather_client_ip();
    $data = $visitorIp === null ? ['error' => 'location unavailable'] : clarity_weather_lookup($key, $visitorIp);
    if (isset($data['error'])) {
        $response->setStatus(502)->throwJson($data);
    }
    $response->throwJson($data);
}
