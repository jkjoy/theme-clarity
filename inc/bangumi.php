<?php
if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

function clarity_bangumi_normalize_uid(string $uid): string
{
    $uid = preg_replace('/\D+/', '', $uid);
    return $uid ?? '';
}

function clarity_bangumi_cache_dir(): string
{
    return dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'cache';
}

function clarity_bangumi_cache_file(string $uid): string
{
    $safeUid = clarity_bangumi_normalize_uid($uid);
    return clarity_bangumi_cache_dir() . DIRECTORY_SEPARATOR . 'clarity-bangumis-' . $safeUid . '.json';
}

function clarity_bangumi_cache_ttl(): int
{
    $defaultMinutes = (int) floor((int) CLARITY_BANGUMI_CACHE_TTL / 60);
    if ($defaultMinutes <= 0) {
        $defaultMinutes = 1440;
    }

    $minutes = (int) clarity_opt('bangumi_cache_minutes', (string) $defaultMinutes);
    if ($minutes <= 0) {
        $minutes = $defaultMinutes;
    }
    if ($minutes < 1) {
        $minutes = 1;
    }
    if ($minutes > 525600) {
        $minutes = 525600;
    }

    return $minutes * 60;
}

function clarity_bangumi_cache_read(string $uid, bool $allowStale = false): ?array
{
    $file = clarity_bangumi_cache_file($uid);
    if (!is_file($file)) {
        return null;
    }
    $raw = @file_get_contents($file);
    if (!is_string($raw) || $raw === '') {
        return null;
    }
    $payload = json_decode($raw, true);
    if (!is_array($payload) || !isset($payload['time'], $payload['data']) || !is_array($payload['data'])) {
        return null;
    }
    $isExpired = (time() - (int) $payload['time']) > clarity_bangumi_cache_ttl();
    if ($isExpired && !$allowStale) {
        return null;
    }
    return $payload['data'];
}

function clarity_bangumi_cache_write(string $uid, array $data): void
{
    $dir = clarity_bangumi_cache_dir();
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    if (!is_dir($dir) || !is_writable($dir)) {
        return;
    }
    $file = clarity_bangumi_cache_file($uid);
    $payload = [
        'time' => time(),
        'data' => array_values($data),
    ];
    $encoded = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (!is_string($encoded)) {
        return;
    }

    // Atomic write to prevent concurrent readers from seeing corrupted partial JSON
    $tmp = $file . '.tmp-' . uniqid('', true);
    if (@file_put_contents($tmp, $encoded, LOCK_EX) !== false) {
        if (!@rename($tmp, $file)) {
            @file_put_contents($file, $encoded, LOCK_EX);
            @unlink($tmp);
        }
    }
}

function clarity_bangumi_request_page(string $uid, int $page, int $pageSize, ?int $followStatus = null): ?array
{
    $params = [
        'type' => 1,
        'vmid' => $uid,
        'pn' => max(1, $page),
        'ps' => max(1, $pageSize),
    ];
    if ($followStatus !== null) {
        $params['follow_status'] = $followStatus;
    }

    $headers = [
        'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Safari/537.36',
        'Referer' => 'https://www.bilibili.com/',
        'Accept' => 'application/json',
    ];

    $endpoints = [
        'https://api.bilibili.com/x/space/bangumi/follow/list',
        'https://api.bilibili.com/pgc/space/follow/list',
    ];

    foreach ($endpoints as $base) {
        $url = $base . '?' . http_build_query($params);
        $data = clarity_http_get_json($url, $headers, 6);
        if (is_array($data) && isset($data['data'])) {
            return $data;
        }
    }
    return null;
}

function clarity_bangumi_fetch_list(string $uid, ?int $followStatus = null): ?array
{
    $page = 1;
    $pageSize = 30;
    // Cap pages to avoid blocking PHP-FPM workers for minutes on huge lists
    $maxPages = 10;
    $items = [];
    do {
        $data = clarity_bangumi_request_page($uid, $page, $pageSize, $followStatus);
        if (!is_array($data) || !array_key_exists('code', $data)) {
            return null;
        }
        if ((int) $data['code'] !== 0) {
            return null;
        }
        $list = $data['data']['list'] ?? [];
        if (is_array($list)) {
            $items = array_merge($items, $list);
        }
        $total = (int) ($data['data']['total'] ?? 0);
        $pages = $total > 0 ? (int) ceil($total / $pageSize) : $page;
        $page++;
    } while ($page <= $pages && $page <= $maxPages);
    return $items;
}

function clarity_bangumi_map_item(array $item, int $statusFallback): array
{
    $title = (string) ($item['title'] ?? $item['name'] ?? '');
    $cover = (string) ($item['cover'] ?? '');
    if ($cover !== '' && strpos($cover, '//') === 0) {
        $cover = 'https:' . $cover;
    }
    $cover = clarity_safe_url($cover, '');
    $type = (string) ($item['season_type_name'] ?? $item['type_name'] ?? $item['type'] ?? '');
    $area = (string) ($item['area'] ?? '');
    if ($area === '' && isset($item['areas']) && is_array($item['areas'])) {
        $areaNames = [];
        foreach ($item['areas'] as $areaItem) {
            if (is_array($areaItem) && isset($areaItem['name'])) {
                $areaNames[] = $areaItem['name'];
            } elseif (is_string($areaItem)) {
                $areaNames[] = $areaItem;
            }
        }
        if (!empty($areaNames)) {
            $area = implode('/', $areaNames);
        }
    }
    $totalCount = (string) ($item['total_count'] ?? $item['totalCount'] ?? $item['total_ep'] ?? '');
    $stat = is_array($item['stat'] ?? null) ? $item['stat'] : [];
    $follow = (string) ($stat['follow'] ?? $item['follow'] ?? '');
    $view = (string) ($stat['view'] ?? $item['view'] ?? '');
    $danmaku = (string) ($stat['danmaku'] ?? $item['danmaku'] ?? '');
    $coin = (string) ($stat['coin'] ?? $item['coin'] ?? '');
    $rating = is_array($item['rating'] ?? null) ? $item['rating'] : [];
    $score = (string) ($rating['score'] ?? $item['score'] ?? ($stat['score'] ?? ''));
    $desc = (string) ($item['evaluate'] ?? $item['desc'] ?? $item['description'] ?? '');
    $seasonId = $item['season_id'] ?? $item['seasonId'] ?? '';
    $url = (string) ($item['url'] ?? '');
    if ($url === '' && $seasonId !== '') {
        $url = 'https://www.bilibili.com/bangumi/play/ss' . rawurlencode((string) $seasonId);
    }
    $url = clarity_safe_url($url, '');
    $statusRaw = $item['follow_status'] ?? $item['status'] ?? $statusFallback;
    $status = (int) $statusRaw;
    if ($status < 0 || $status > 3) {
        $status = $statusFallback;
    }

    return [
        'title' => $title,
        'cover' => $cover,
        'type' => $type,
        'area' => $area,
        'totalCount' => $totalCount,
        'follow' => $follow,
        'view' => $view,
        'danmaku' => $danmaku,
        'coin' => $coin,
        'score' => $score,
        'desc' => $desc,
        'url' => $url,
        'status' => $status,
        '_id' => (string) ($item['season_id'] ?? $item['media_id'] ?? $item['seasonId'] ?? $title),
    ];
}

function clarity_bangumis_from_bilibili(string $uid): array
{
    static $memo = [];
    $uid = clarity_bangumi_normalize_uid($uid);
    if ($uid === '') {
        return [];
    }
    if (isset($memo[$uid])) {
        return $memo[$uid];
    }

    $cached = clarity_bangumi_cache_read($uid, false);
    if (is_array($cached)) {
        $memo[$uid] = $cached;
        return $cached;
    }

    $stale = clarity_bangumi_cache_read($uid, true);

    // Non-blocking lock to prevent cache stampede under concurrent requests
    $lockFile = clarity_bangumi_cache_file($uid) . '.lock';
    $lockDir = dirname($lockFile);
    if (!is_dir($lockDir)) {
        @mkdir($lockDir, 0755, true);
    }
    $lockFp = @fopen($lockFile, 'cb');
    $lockAcquired = $lockFp && @flock($lockFp, LOCK_EX | LOCK_NB);
    if (!$lockAcquired) {
        if ($lockFp) {
            @fclose($lockFp);
        }
        $fallback = is_array($stale) ? $stale : [];
        $memo[$uid] = $fallback;
        return $fallback;
    }

    try {
        $result = [];
        $seen = [];
        $statusGroups = [1, 2, 3];
        $usedStatusFetch = false;
        $fetchOk = false;

        foreach ($statusGroups as $status) {
            $list = clarity_bangumi_fetch_list($uid, $status);
            if ($list === null) {
                $result = [];
                $usedStatusFetch = false;
                break;
            }
            $usedStatusFetch = true;
            $fetchOk = true;
            foreach ($list as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $mapped = clarity_bangumi_map_item($item, $status);
                if ($mapped['title'] === '') {
                    continue;
                }
                $id = $mapped['_id'] !== '' ? $mapped['_id'] : $mapped['title'];
                if (isset($seen[$id])) {
                    continue;
                }
                $seen[$id] = true;
                unset($mapped['_id']);
                $result[] = $mapped;
            }
        }

        if (!$usedStatusFetch) {
            $list = clarity_bangumi_fetch_list($uid, null);
            if (is_array($list)) {
                $fetchOk = true;
                foreach ($list as $item) {
                    if (!is_array($item)) {
                        continue;
                    }
                    $mapped = clarity_bangumi_map_item($item, 0);
                    if ($mapped['title'] === '') {
                        continue;
                    }
                    $id = $mapped['_id'] !== '' ? $mapped['_id'] : $mapped['title'];
                    if (isset($seen[$id])) {
                        continue;
                    }
                    $seen[$id] = true;
                    unset($mapped['_id']);
                    $result[] = $mapped;
                }
            }
        }

        if ($fetchOk) {
            clarity_bangumi_cache_write($uid, $result);
            $memo[$uid] = $result;
            return $result;
        }

        // Graceful stale-while-revalidate fallback when upstream fails
        if (is_array($stale)) {
            $memo[$uid] = $stale;
            return $stale;
        }

        $memo[$uid] = [];
        return [];
    } finally {
        @flock($lockFp, LOCK_UN);
        @fclose($lockFp);
    }
}

function clarity_get_bangumis_data(): array
{
    $uid = trim((string) clarity_opt('bangumis_uid', ''));
    if ($uid !== '') {
        $data = clarity_bangumis_from_bilibili($uid);
        if (!empty($data)) {
            return $data;
        }
    }
    return [];
}
