<?php
if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

if (!defined('CLARITY_STEAM_CACHE_TTL')) {
    define('CLARITY_STEAM_CACHE_TTL', 3600);
}

function clarity_steam_cache_dir(): string
{
    return dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'cache';
}

function clarity_steam_cache_ttl(): int
{
    $defaultMinutes = (int) floor((int) CLARITY_STEAM_CACHE_TTL / 60);
    if ($defaultMinutes <= 0) {
        $defaultMinutes = 60;
    }

    $minutes = (int) clarity_opt('steam_cache_minutes', (string) $defaultMinutes);
    if ($minutes <= 0) {
        $minutes = $defaultMinutes;
    }
    if ($minutes < 1) {
        $minutes = 1;
    }
    if ($minutes > 10080) {
        $minutes = 10080;
    }

    return $minutes * 60;
}

function clarity_steam_api_base(): string
{
    $default = 'https://api.steampowered.com';
    $custom = trim((string) clarity_opt('steam_api_proxy', ''));
    if ($custom === '') {
        return $default;
    }
    $custom = rtrim($custom, '/');
    if (!preg_match('~^https://[a-z0-9.-]+(?::\d+)?(?:/[^\s?#]*)?$~i', $custom)) {
        return $default;
    }
    return $custom;
}

function clarity_steam_cdn_base(): string
{
    $default = 'https://shared.fastly.steamstatic.com/store_item_assets/steam/apps';
    $custom = trim((string) clarity_opt('steam_cdn_proxy', ''));
    if ($custom === '') {
        return $default;
    }
    $custom = rtrim($custom, '/');
    if (!preg_match('~^https?://[a-z0-9.-]+(?::\d+)?(?:/[^\s?#]*)?$~i', $custom)) {
        return $default;
    }
    return $custom;
}

function clarity_steam_parse_identifier(string $raw): array
{
    $raw = trim($raw);
    if ($raw === '') {
        return ['type' => 'empty', 'value' => ''];
    }

    if (preg_match('/^\d{17}$/', $raw)) {
        return ['type' => 'steamid64', 'value' => $raw];
    }

    if (preg_match('#steamcommunity\.com/profiles/(\d{17})#i', $raw, $match)) {
        return ['type' => 'steamid64', 'value' => $match[1]];
    }

    if (preg_match('~steamcommunity\.com/id/([^/?#]+)~i', $raw, $match)) {
        $vanity = trim(rawurldecode($match[1]));
        if ($vanity !== '') {
            return ['type' => 'vanity', 'value' => $vanity];
        }
    }

    $vanity = trim($raw, " \t\n\r\0\x0B/");
    if ($vanity !== '' && preg_match('/^[a-zA-Z0-9_\-.]{2,64}$/', $vanity)) {
        return ['type' => 'vanity', 'value' => $vanity];
    }

    return ['type' => 'invalid', 'value' => $raw];
}

function clarity_steam_cache_file(string $identifierKey, string $apiBase): string
{
    $hash = hash('sha256', strtolower($identifierKey) . "\n" . strtolower($apiBase));
    return clarity_steam_cache_dir() . DIRECTORY_SEPARATOR . 'clarity-steam-' . substr($hash, 0, 24) . '.json';
}

function clarity_steam_cache_read(string $file, bool $allowStale = false): ?array
{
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
    $age = time() - (int) $payload['time'];
    $isExpired = $age < 0 || $age > clarity_steam_cache_ttl();
    if ($isExpired && !$allowStale) {
        return null;
    }
    $data = $payload['data'];
    $data['updated'] = (int) $payload['time'];
    $data['stale'] = $isExpired;
    return $data;
}

function clarity_steam_cache_write(string $file, array $data): void
{
    $dir = dirname($file);
    if (!clarity_fs_mkdir($dir) || !is_writable($dir)) {
        return;
    }
    $now = time();
    $data['updated'] = $now;
    $data['stale'] = false;

    $payload = [
        'time' => $now,
        'data' => $data,
    ];
    $encoded = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (!is_string($encoded)) {
        return;
    }

    $tmp = $file . '.tmp-' . uniqid('', true);
    if (@file_put_contents($tmp, $encoded, LOCK_EX) !== false) {
        if (!@rename($tmp, $file)) {
            @file_put_contents($file, $encoded, LOCK_EX);
            @unlink($tmp);
        }
    }
}

function clarity_steam_http_get_multi(array $urls, int $timeout = 8): array
{
    $results = [];
    foreach ($urls as $key => $url) {
        $results[$key] = null;
    }
    if (empty($urls)) {
        return $results;
    }

    $headers = [
        'Accept' => 'application/json',
        'User-Agent' => 'Typecho-Clarity/' . (defined('CLARITY_VERSION') ? CLARITY_VERSION : '1.0'),
    ];

    if (function_exists('curl_multi_init') && function_exists('curl_init')) {
        $mh = curl_multi_init();
        $handles = [];
        $headerLines = [];
        foreach ($headers as $name => $value) {
            $headerLines[] = $name . ': ' . $value;
        }

        foreach ($urls as $key => $url) {
            if (!is_string($url) || !preg_match('#^https://#i', trim($url))) {
                continue;
            }
            $ch = curl_init($url);
            $opts = [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => $timeout,
                CURLOPT_CONNECTTIMEOUT => min(5, $timeout),
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 3,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_HTTPHEADER => $headerLines,
                CURLOPT_USERAGENT => $headers['User-Agent'],
            ];
            if (defined('CURLPROTO_HTTPS')) {
                $opts[CURLOPT_PROTOCOLS] = CURLPROTO_HTTPS;
                $opts[CURLOPT_REDIR_PROTOCOLS] = CURLPROTO_HTTPS;
            }
            curl_setopt_array($ch, $opts);
            curl_multi_add_handle($mh, $ch);
            $handles[$key] = $ch;
        }

        $running = null;
        do {
            $status = curl_multi_exec($mh, $running);
            if ($running) {
                $selected = curl_multi_select($mh, 1.0);
                if ($selected === -1) {
                    usleep(10000);
                }
            }
        } while ($running && $status === CURLM_OK);

        foreach ($handles as $key => $ch) {
            $body = curl_multi_getcontent($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_multi_remove_handle($mh, $ch);
            if (PHP_VERSION_ID < 80000) {
                curl_close($ch);
            }
            if ($httpCode >= 200 && $httpCode < 300 && is_string($body) && $body !== '') {
                $decoded = json_decode($body, true);
                if (is_array($decoded)) {
                    $results[$key] = $decoded;
                }
            }
        }
        curl_multi_close($mh);
        return $results;
    }

    foreach ($urls as $key => $url) {
        if (is_string($url) && preg_match('#^https://#i', trim($url))) {
            $results[$key] = clarity_http_get_json($url, $headers, $timeout);
        }
    }

    return $results;
}

function clarity_steam_resolve_vanity(string $apiBase, string $apiKey, string $vanity): ?string
{
    $url = $apiBase . '/ISteamUser/ResolveVanityURL/v1/?' . http_build_query([
        'key' => $apiKey,
        'vanityurl' => $vanity,
        'format' => 'json',
    ]);
    $data = clarity_http_get_json($url, ['Accept' => 'application/json'], 8);
    if (!is_array($data) || !isset($data['response']) || !is_array($data['response'])) {
        return null;
    }
    $resp = $data['response'];
    if ((int) ($resp['success'] ?? 0) === 1 && !empty($resp['steamid']) && preg_match('/^\d{17}$/', (string) $resp['steamid'])) {
        return (string) $resp['steamid'];
    }
    return null;
}

function clarity_steam_persona_state_meta(int $state, string $gameExtraInfo = ''): array
{
    if ($gameExtraInfo !== '') {
        return ['label' => '正在游玩', 'class' => 'in-game'];
    }
    switch ($state) {
        case 1:
            return ['label' => '在线', 'class' => 'online'];
        case 2:
            return ['label' => '忙碌', 'class' => 'busy'];
        case 3:
            return ['label' => '离开', 'class' => 'away'];
        case 4:
            return ['label' => '打盹', 'class' => 'away'];
        case 5:
            return ['label' => '寻求交易', 'class' => 'online'];
        case 6:
            return ['label' => '寻求游戏', 'class' => 'online'];
        default:
            return ['label' => '离线', 'class' => 'offline'];
    }
}

function clarity_steam_game_cover_urls(int $appid, string $cdnBase, string $iconHash = ''): array
{
    $primary = $cdnBase . '/' . $appid . '/header.jpg';
    $fallback = 'https://cdn.akamai.steamstatic.com/steam/apps/' . $appid . '/header.jpg';
    if ($primary === $fallback) {
        $fallback = 'https://shared.akamai.steamstatic.com/store_item_assets/steam/apps/' . $appid . '/header.jpg';
    }
    $icon = '';
    if ($iconHash !== '' && preg_match('/^[a-zA-Z0-9_-]+$/', $iconHash)) {
        $icon = 'https://media.steampowered.com/steamcommunity/public/images/apps/' . $appid . '/' . $iconHash . '.jpg';
    }
    return [
        'cover' => clarity_safe_url($primary, ''),
        'fallbackCover' => clarity_safe_url($fallback, ''),
        'icon' => clarity_safe_url($icon, ''),
    ];
}

function clarity_steam_normalize_game(array $game, string $cdnBase): ?array
{
    $appid = (int) ($game['appid'] ?? 0);
    if ($appid <= 0) {
        return null;
    }
    $name = trim((string) ($game['name'] ?? ''));
    if ($name === '') {
        $name = 'App #' . $appid;
    }
    $playtimeForever = max(0, (int) ($game['playtime_forever'] ?? 0));
    $playtime2Weeks = max(0, (int) ($game['playtime_2weeks'] ?? 0));
    $lastPlayed = max(0, (int) ($game['rtime_last_played'] ?? 0));
    $iconHash = trim((string) ($game['img_icon_url'] ?? ''));
    $covers = clarity_steam_game_cover_urls($appid, $cdnBase, $iconHash);

    return [
        'appid' => $appid,
        'name' => $name,
        'playtimeForever' => $playtimeForever,
        'playtime2Weeks' => $playtime2Weeks,
        'lastPlayed' => $lastPlayed,
        'lastPlayedText' => $lastPlayed > 0 ? (new \Typecho\Date($lastPlayed))->format('Y-m-d') : '',
        'cover' => $covers['cover'],
        'fallbackCover' => $covers['fallbackCover'],
        'icon' => $covers['icon'],
        'storeUrl' => 'https://store.steampowered.com/app/' . $appid . '/',
    ];
}

function clarity_steam_format_playtime(int $minutes, bool $compact = false): string
{
    if ($minutes <= 0) {
        return $compact ? '未玩' : '未游玩';
    }
    if ($minutes < 60) {
        return $compact ? ($minutes . 'm') : ($minutes . ' 分钟');
    }
    $hours = $minutes / 60;
    if ($hours >= 100) {
        $formatted = number_format(round($hours), 0, '.', ',');
    } else {
        $formatted = rtrim(rtrim(number_format($hours, 1, '.', ''), '0'), '.');
    }
    return $compact ? ($formatted . 'h') : ($formatted . ' 小时');
}

function clarity_steam_format_relative_time(int $timestamp): array
{
    if ($timestamp <= 0) {
        return ['label' => '—', 'exact' => ''];
    }
    $exact = (new \Typecho\Date($timestamp))->format('Y-m-d H:i');
    $diff = time() - $timestamp;
    if ($diff < 0) {
        $label = $exact;
    } elseif ($diff < 60) {
        $label = '刚刚';
    } elseif ($diff < 3600) {
        $label = (int) floor($diff / 60) . ' 分钟前';
    } elseif ($diff < 86400) {
        $label = (int) floor($diff / 3600) . ' 小时前';
    } elseif ($diff < 30 * 86400) {
        $label = (int) floor($diff / 86400) . ' 天前';
    } else {
        $label = (new \Typecho\Date($timestamp))->format('Y-m-d');
    }
    return ['label' => $label, 'exact' => $exact];
}

function clarity_steam_fetch_remote(string $apiBase, string $apiKey, string $steamId, string $cdnBase): array
{
    $urls = [
        'summary' => $apiBase . '/ISteamUser/GetPlayerSummaries/v2/?' . http_build_query([
            'key' => $apiKey,
            'steamids' => $steamId,
            'format' => 'json',
        ]),
        'level' => $apiBase . '/IPlayerService/GetSteamLevel/v1/?' . http_build_query([
            'key' => $apiKey,
            'steamid' => $steamId,
            'format' => 'json',
        ]),
        'recent' => $apiBase . '/IPlayerService/GetRecentlyPlayedGames/v1/?' . http_build_query([
            'key' => $apiKey,
            'steamid' => $steamId,
            'count' => 12,
            'format' => 'json',
        ]),
        'owned' => $apiBase . '/IPlayerService/GetOwnedGames/v1/?' . http_build_query([
            'key' => $apiKey,
            'steamid' => $steamId,
            'include_appinfo' => 1,
            'include_played_free_games' => 1,
            'format' => 'json',
        ]),
    ];

    $responses = clarity_steam_http_get_multi($urls, 8);
    $summaryResp = $responses['summary'] ?? null;
    $players = is_array($summaryResp) ? ($summaryResp['response']['players'] ?? null) : null;

    if (!is_array($players) || empty($players) || !is_array($players[0])) {
        return [
            'ok' => false,
            'error' => '无法从 Steam API 获取该账号信息，请检查 Steam Web API Key、Steam ID 或服务器网络连通性。',
        ];
    }

    $player = $players[0];
    $gameExtraInfo = trim((string) ($player['gameextrainfo'] ?? ''));
    $gameId = (int) ($player['gameid'] ?? 0);
    $personaState = (int) ($player['personastate'] ?? 0);
    $stateMeta = clarity_steam_persona_state_meta($personaState, $gameExtraInfo);
    $timeCreated = max(0, (int) ($player['timecreated'] ?? 0));
    $lastLogoff = max(0, (int) ($player['lastlogoff'] ?? 0));
    $visibility = (int) ($player['communityvisibilitystate'] ?? 0);

    $levelResp = $responses['level'] ?? null;
    $level = null;
    if (is_array($levelResp) && isset($levelResp['response']['player_level']) && is_numeric($levelResp['response']['player_level'])) {
        $level = max(0, (int) $levelResp['response']['player_level']);
    }

    $profile = [
        'steamid' => (string) ($player['steamid'] ?? $steamId),
        'name' => trim((string) ($player['personaname'] ?? 'Steam Player')),
        'profileUrl' => clarity_safe_url((string) ($player['profileurl'] ?? ('https://steamcommunity.com/profiles/' . $steamId . '/')), 'https://steamcommunity.com/profiles/' . $steamId . '/'),
        'avatar' => clarity_safe_url((string) ($player['avatarfull'] ?? $player['avatarmedium'] ?? $player['avatar'] ?? ''), ''),
        'personaState' => $personaState,
        'stateLabel' => $stateMeta['label'],
        'stateClass' => $stateMeta['class'],
        'gameExtraInfo' => $gameExtraInfo,
        'gameId' => $gameId,
        'gameStoreUrl' => $gameId > 0 ? ('https://store.steampowered.com/app/' . $gameId . '/') : '',
        'level' => $level,
        'country' => strtoupper(trim((string) ($player['loccountrycode'] ?? ''))),
        'timeCreated' => $timeCreated,
        'joinYear' => $timeCreated > 0 ? (new \Typecho\Date($timeCreated))->format('Y') : '',
        'lastLogoff' => $lastLogoff,
        'isPublic' => $visibility === 3,
    ];

    $recentGames = [];
    $recentMap = [];
    $recentResp = $responses['recent'] ?? null;
    if (is_array($recentResp) && !empty($recentResp['response']['games']) && is_array($recentResp['response']['games'])) {
        foreach ($recentResp['response']['games'] as $rawGame) {
            if (!is_array($rawGame)) {
                continue;
            }
            $item = clarity_steam_normalize_game($rawGame, $cdnBase);
            if ($item === null) {
                continue;
            }
            $recentGames[] = $item;
            $recentMap[$item['appid']] = $item;
        }
        usort($recentGames, static function ($a, $b) {
            $cmp = ($b['playtime2Weeks'] ?? 0) <=> ($a['playtime2Weeks'] ?? 0);
            return $cmp !== 0 ? $cmp : (($b['playtimeForever'] ?? 0) <=> ($a['playtimeForever'] ?? 0));
        });
    }

    $ownedGames = [];
    $ownedResp = $responses['owned'] ?? null;
    $ownedCountFromApi = 0;
    if (is_array($ownedResp) && isset($ownedResp['response']) && is_array($ownedResp['response'])) {
        $ownedCountFromApi = max(0, (int) ($ownedResp['response']['game_count'] ?? 0));
        if (!empty($ownedResp['response']['games']) && is_array($ownedResp['response']['games'])) {
            foreach ($ownedResp['response']['games'] as $rawGame) {
                if (!is_array($rawGame)) {
                    continue;
                }
                $item = clarity_steam_normalize_game($rawGame, $cdnBase);
                if ($item === null) {
                    continue;
                }
                if ($item['playtime2Weeks'] === 0 && isset($recentMap[$item['appid']])) {
                    $item['playtime2Weeks'] = $recentMap[$item['appid']]['playtime2Weeks'];
                }
                $ownedGames[] = $item;
            }
        }
    }

    usort($ownedGames, static function ($a, $b) {
        $cmp = ($b['playtimeForever'] ?? 0) <=> ($a['playtimeForever'] ?? 0);
        if ($cmp !== 0) {
            return $cmp;
        }
        $lastCmp = ($b['lastPlayed'] ?? 0) <=> ($a['lastPlayed'] ?? 0);
        if ($lastCmp !== 0) {
            return $lastCmp;
        }
        return strcasecmp((string) ($a['name'] ?? ''), (string) ($b['name'] ?? ''));
    });

    $totalMinutes = 0;
    $playedGames = 0;
    $maxPlaytimeMinutes = 0;
    foreach ($ownedGames as $game) {
        $mins = (int) ($game['playtimeForever'] ?? 0);
        $totalMinutes += $mins;
        if ($mins > 0) {
            $playedGames++;
        }
        if ($mins > $maxPlaytimeMinutes) {
            $maxPlaytimeMinutes = $mins;
        }
    }

    $recentMinutes = 0;
    $maxRecentMinutes = 0;
    foreach ($recentGames as $game) {
        $mins = (int) ($game['playtime2Weeks'] ?? 0);
        $recentMinutes += $mins;
        if ($mins > $maxRecentMinutes) {
            $maxRecentMinutes = $mins;
        }
    }

    $totalGames = max($ownedCountFromApi, count($ownedGames));
    $unplayedGames = max(0, $totalGames - $playedGames);
    $playedPercent = $totalGames > 0 ? round(($playedGames / $totalGames) * 100, 1) : 0.0;
    $gamesHidden = empty($ownedGames) && $ownedCountFromApi === 0;

    return [
        'ok' => true,
        'profile' => $profile,
        'stats' => [
            'totalGames' => $totalGames,
            'playedGames' => $playedGames,
            'unplayedGames' => $unplayedGames,
            'playedPercent' => $playedPercent,
            'totalMinutes' => $totalMinutes,
            'recentGamesCount' => count($recentGames),
            'recentMinutes' => $recentMinutes,
            'maxPlaytimeMinutes' => $maxPlaytimeMinutes,
            'maxRecentMinutes' => $maxRecentMinutes,
            'gamesHidden' => $gamesHidden,
        ],
        'recentGames' => $recentGames,
        'games' => $ownedGames,
    ];
}

function clarity_get_steam_data(): array
{
    static $memo = null;
    if ($memo !== null) {
        return $memo;
    }

    $rawId = trim((string) clarity_opt('steam_id', ''));
    $apiKey = trim((string) clarity_opt('steam_api_key', ''));

    if ($rawId === '' || $apiKey === '') {
        $memo = [
            'configured' => false,
            'ok' => false,
            'error' => '',
            'profile' => null,
            'stats' => [],
            'recentGames' => [],
            'games' => [],
            'updated' => 0,
            'stale' => false,
        ];
        return $memo;
    }

    $parsed = clarity_steam_parse_identifier($rawId);
    if ($parsed['type'] === 'invalid' || $parsed['type'] === 'empty') {
        $memo = [
            'configured' => true,
            'ok' => false,
            'error' => 'Steam ID 格式无效，请填写 17 位 SteamID64、自定义个性域名或完整 Steam 主页链接。',
            'profile' => null,
            'stats' => [],
            'recentGames' => [],
            'games' => [],
            'updated' => 0,
            'stale' => false,
        ];
        return $memo;
    }

    $apiBase = clarity_steam_api_base();
    $cdnBase = clarity_steam_cdn_base();
    $cacheKey = $parsed['type'] . ':' . $parsed['value'] . '|' . $cdnBase;
    $cacheFile = clarity_steam_cache_file($cacheKey, $apiBase);

    $cached = clarity_steam_cache_read($cacheFile, false);
    if (is_array($cached) && !empty($cached['ok'])) {
        $cached['configured'] = true;
        $memo = $cached;
        return $memo;
    }

    $stale = clarity_steam_cache_read($cacheFile, true);

    $lockFile = $cacheFile . '.lock';
    $lockDir = dirname($lockFile);
    if (!clarity_fs_mkdir($lockDir)) {
        $fallback = is_array($stale) && !empty($stale['ok']) ? $stale : [
            'ok' => false,
            'error' => '无法初始化本地缓存目录，请检查 usr/cache 权限。',
            'profile' => null,
            'stats' => [],
            'recentGames' => [],
            'games' => [],
            'updated' => 0,
            'stale' => false,
        ];
        $fallback['configured'] = true;
        $memo = $fallback;
        return $memo;
    }

    $lockFp = @fopen($lockFile, 'cb');
    $lockAcquired = $lockFp && @flock($lockFp, LOCK_EX | LOCK_NB);
    if (!$lockAcquired) {
        if ($lockFp) {
            @fclose($lockFp);
        }
        if (is_array($stale) && !empty($stale['ok'])) {
            $stale['configured'] = true;
            $memo = $stale;
            return $memo;
        }
        $memo = [
            'configured' => true,
            'ok' => false,
            'error' => '正在同步 Steam 数据，请稍后刷新页面。',
            'profile' => null,
            'stats' => [],
            'recentGames' => [],
            'games' => [],
            'updated' => 0,
            'stale' => false,
        ];
        return $memo;
    }

    try {
        $steamId = $parsed['value'];
        if ($parsed['type'] === 'vanity') {
            $resolved = clarity_steam_resolve_vanity($apiBase, $apiKey, $parsed['value']);
            if ($resolved === null) {
                if (is_array($stale) && !empty($stale['ok'])) {
                    $stale['configured'] = true;
                    $memo = $stale;
                    return $memo;
                }
                $memo = [
                    'configured' => true,
                    'ok' => false,
                    'error' => '未能解析 Steam 个性域名，请确认自定义 URL 正确，或直接填写 17 位 SteamID64。',
                    'profile' => null,
                    'stats' => [],
                    'recentGames' => [],
                    'games' => [],
                    'updated' => 0,
                    'stale' => false,
                ];
                return $memo;
            }
            $steamId = $resolved;
        }

        $remote = clarity_steam_fetch_remote($apiBase, $apiKey, $steamId, $cdnBase);
        if (!empty($remote['ok'])) {
            clarity_steam_cache_write($cacheFile, $remote);
            $remote['configured'] = true;
            $remote['updated'] = time();
            $remote['stale'] = false;
            $memo = $remote;
            return $memo;
        }

        if (is_array($stale) && !empty($stale['ok'])) {
            $stale['configured'] = true;
            $memo = $stale;
            return $memo;
        }

        $memo = [
            'configured' => true,
            'ok' => false,
            'error' => (string) ($remote['error'] ?? '暂时无法获取 Steam 数据，请稍后重试。'),
            'profile' => null,
            'stats' => [],
            'recentGames' => [],
            'games' => [],
            'updated' => 0,
            'stale' => false,
        ];
        return $memo;
    } finally {
        @flock($lockFp, LOCK_UN);
        @fclose($lockFp);
    }
}

function clarity_steam_query_games(array $games, array $opts = []): array
{
    $tab = (string) ($opts['tab'] ?? 'all');
    if (!in_array($tab, ['all', 'recent', 'played', 'unplayed'], true)) {
        $tab = 'all';
    }

    $sort = (string) ($opts['sort'] ?? 'playtime');
    if (!in_array($sort, ['playtime', 'recent', 'name'], true)) {
        $sort = 'playtime';
    }

    $query = trim((string) ($opts['q'] ?? ''));
    $pageSize = max(6, min(100, (int) ($opts['pageSize'] ?? 24)));
    $page = max(1, (int) ($opts['page'] ?? 1));

    $counts = [
        'all' => count($games),
        'recent' => 0,
        'played' => 0,
        'unplayed' => 0,
    ];

    foreach ($games as $game) {
        $forever = (int) ($game['playtimeForever'] ?? 0);
        $twoWeeks = (int) ($game['playtime2Weeks'] ?? 0);
        if ($twoWeeks > 0) {
            $counts['recent']++;
        }
        if ($forever > 0) {
            $counts['played']++;
        } else {
            $counts['unplayed']++;
        }
    }

    $filtered = [];
    foreach ($games as $game) {
        $forever = (int) ($game['playtimeForever'] ?? 0);
        $twoWeeks = (int) ($game['playtime2Weeks'] ?? 0);

        if ($tab === 'recent' && $twoWeeks <= 0) {
            continue;
        }
        if ($tab === 'played' && $forever <= 0) {
            continue;
        }
        if ($tab === 'unplayed' && $forever > 0) {
            continue;
        }

        if ($query !== '') {
            $name = (string) ($game['name'] ?? '');
            $matched = function_exists('mb_stripos')
                ? (mb_stripos($name, $query, 0, 'UTF-8') !== false)
                : (stripos($name, $query) !== false);
            if (!$matched && (string) ($game['appid'] ?? '') !== $query) {
                continue;
            }
        }

        $filtered[] = $game;
    }

    if ($sort === 'recent') {
        usort($filtered, static function ($a, $b) {
            $cmp = ($b['lastPlayed'] ?? 0) <=> ($a['lastPlayed'] ?? 0);
            if ($cmp !== 0) {
                return $cmp;
            }
            $cmp2 = ($b['playtime2Weeks'] ?? 0) <=> ($a['playtime2Weeks'] ?? 0);
            if ($cmp2 !== 0) {
                return $cmp2;
            }
            return ($b['playtimeForever'] ?? 0) <=> ($a['playtimeForever'] ?? 0);
        });
    } elseif ($sort === 'name') {
        usort($filtered, static function ($a, $b) {
            return strcasecmp((string) ($a['name'] ?? ''), (string) ($b['name'] ?? ''));
        });
    } else {
        usort($filtered, static function ($a, $b) {
            $cmp = ($b['playtimeForever'] ?? 0) <=> ($a['playtimeForever'] ?? 0);
            if ($cmp !== 0) {
                return $cmp;
            }
            return ($b['lastPlayed'] ?? 0) <=> ($a['lastPlayed'] ?? 0);
        });
    }

    $total = count($filtered);
    $pages = max(1, (int) ceil($total / $pageSize));
    if ($page > $pages) {
        $page = $pages;
    }
    $offset = ($page - 1) * $pageSize;
    $slice = array_slice($filtered, $offset, $pageSize);

    $maxPlaytime = 0;
    foreach ($games as $game) {
        $mins = (int) ($game['playtimeForever'] ?? 0);
        if ($mins > $maxPlaytime) {
            $maxPlaytime = $mins;
        }
    }

    $items = [];
    foreach ($slice as $game) {
        $forever = (int) ($game['playtimeForever'] ?? 0);
        $twoWeeks = (int) ($game['playtime2Weeks'] ?? 0);
        $ratio = ($maxPlaytime > 0 && $forever > 0)
            ? min(100, max(2, round(($forever / $maxPlaytime) * 100, 1)))
            : 0;
        $items[] = [
            'appid' => (int) ($game['appid'] ?? 0),
            'name' => (string) ($game['name'] ?? ''),
            'playtimeForever' => $forever,
            'playtime2Weeks' => $twoWeeks,
            'playtimeLabel' => clarity_steam_format_playtime($forever, false),
            'playtimeBadge' => clarity_steam_format_playtime($forever, true),
            'recentLabel' => $twoWeeks > 0 ? clarity_steam_format_playtime($twoWeeks, false) : '',
            'lastPlayed' => (int) ($game['lastPlayed'] ?? 0),
            'lastPlayedText' => (string) ($game['lastPlayedText'] ?? ''),
            'ratio' => $ratio,
            'cover' => (string) ($game['cover'] ?? ''),
            'fallbackCover' => (string) ($game['fallbackCover'] ?? ''),
            'storeUrl' => (string) ($game['storeUrl'] ?? ''),
        ];
    }

    $hasNext = $page < $pages;

    return [
        'items' => $items,
        'total' => $total,
        'page' => $page,
        'pageSize' => $pageSize,
        'pages' => $pages,
        'hasNext' => $hasNext,
        'nextPage' => $hasNext ? ($page + 1) : null,
        'counts' => $counts,
        'tab' => $tab,
        'sort' => $sort,
        'q' => $query,
    ];
}

function clarity_steam_send_json(array $payload, int $status = 200): void
{
    if (function_exists('http_response_code')) {
        http_response_code($status);
    }
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo clarity_json_for_script($payload);
    exit;
}
