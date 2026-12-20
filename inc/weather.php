<?php
if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

function clarity_weather_cache_dir(): string
{
    return dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'cache';
}

function clarity_weather_client_ip(): string
{
    $candidates = [];
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
        $candidates[] = (string) $_SERVER['HTTP_CF_CONNECTING_IP'];
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $parts = explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR']);
        if (!empty($parts[0])) {
            $candidates[] = trim($parts[0]);
        }
    }
    if (!empty($_SERVER['REMOTE_ADDR'])) {
        $candidates[] = (string) $_SERVER['REMOTE_ADDR'];
    }

    foreach ($candidates as $ip) {
        $ip = trim($ip);
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
            return $ip;
        }
    }
    return 'ip';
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

function clarity_weather_lookup(string $key, string $location): array
{
    // Keep successful observations separate across keys, locations and site timezones.
    $id = hash('sha256', $key . "\n" . $location . "\n" . \Typecho\Date::$timezoneOffset);
    $file = clarity_weather_cache_dir() . DIRECTORY_SEPARATOR . 'clarity-weather-' . $id . '.json';
    $cached = clarity_weather_read_cache($file);
    if ($cached !== null) {
        return $cached;
    }

    $query = http_build_query([
        'key' => $key,
        'location' => $location,
        'language' => 'zh-Hans',
        'unit' => 'c',
    ]);
    $url = 'https://api.seniverse.com/v3/weather/now.json?' . $query;
    $resp = clarity_http_get_json($url, ['Accept' => 'application/json'], 6, true);
    // These codes refer to location coverage, unknown city, failed IP lookup or coordinates.
    // Never try a second city on authentication, rate limit or transport errors.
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

    $location = clarity_weather_client_ip();
    $fallback = trim((string) clarity_opt('weather_fallback_city', ''));
    // Seniverse resolves "ip" to the server's address, not the visitor's.
    $hasFallback = $fallback !== '' && $fallback !== $location;
    $useFallback = $location === 'ip' && $hasFallback;
    $data = clarity_weather_lookup($key, $useFallback ? $fallback : $location);
    if ($hasFallback && !$useFallback && ($data['error'] ?? '') === 'location unavailable') {
        $useFallback = true;
        $data = clarity_weather_lookup($key, $fallback);
    }
    if (isset($data['error'])) {
        $response->setStatus(502)->throwJson($data);
    }
    if ($useFallback) {
        $data['fallback'] = true;
    }
    $response->throwJson($data);
}
