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

function clarity_handle_weather_proxy(): void
{
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: private, max-age=1800');

    $weatherKey = trim((string) clarity_opt('weather_key', ''));
    if ($weatherKey === '') {
        http_response_code(404);
        echo json_encode(['error' => 'weather disabled']);
        exit;
    }

    $location = clarity_weather_client_ip();
    $cacheKey = md5($location);
    $cacheDir = clarity_weather_cache_dir();
    $cacheFile = $cacheDir . DIRECTORY_SEPARATOR . 'clarity-weather-' . $cacheKey . '.json';
    $ttl = 1800;

    if (is_file($cacheFile)) {
        $raw = @file_get_contents($cacheFile);
        if (is_string($raw) && $raw !== '') {
            $cached = json_decode($raw, true);
            if (is_array($cached) && isset($cached['time'], $cached['data']) && (time() - (int) $cached['time']) < $ttl) {
                echo json_encode($cached['data'], JSON_UNESCAPED_UNICODE);
                exit;
            }
        }
    }

    $query = http_build_query([
        'key' => $weatherKey,
        'location' => $location,
        'language' => 'zh-Hans',
        'unit' => 'c',
    ]);
    $url = 'https://api.seniverse.com/v3/weather/now.json?' . $query;
    $resp = clarity_http_get_json($url, ['Accept' => 'application/json'], 6);
    if (!is_array($resp) || empty($resp['results'][0])) {
        http_response_code(502);
        echo json_encode(['error' => 'upstream error']);
        exit;
    }

    $entry = $resp['results'][0];
    $lastUpdate = (string) ($entry['last_update'] ?? '');
    $ts = $lastUpdate !== '' ? strtotime($lastUpdate) : false;
    $updateTime = $ts ? (date('H:i', $ts) . ' 更新') : '';

    $result = [
        'temperature' => (string) ($entry['now']['temperature'] ?? ''),
        'text' => (string) ($entry['now']['text'] ?? ''),
        'code' => (string) ($entry['now']['code'] ?? '99'),
        'city' => (string) ($entry['location']['name'] ?? ''),
        'updateTime' => $updateTime,
    ];

    if (clarity_fs_mkdir($cacheDir) && is_writable($cacheDir)) {
        $payload = json_encode(['time' => time(), 'data' => $result], JSON_UNESCAPED_UNICODE);
        if (is_string($payload)) {
            $tmp = $cacheFile . '.tmp-' . uniqid('', true);
            if (@file_put_contents($tmp, $payload, LOCK_EX) !== false) {
                if (!@rename($tmp, $cacheFile)) {
                    @unlink($tmp);
                }
            }
        }
    }

    echo json_encode($result, JSON_UNESCAPED_UNICODE);
    exit;
}
