<?php
if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

function clarity_views_cookie_key(): string
{
    return 'clarity_contents_views';
}

function clarity_views_cookie_read(): array
{
    $raw = '';
    if (class_exists('\\Typecho\\Cookie')) {
        $raw = (string) \Typecho\Cookie::get(clarity_views_cookie_key(), '');
    } elseif (class_exists('Typecho_Cookie')) {
        $raw = (string) Typecho_Cookie::get(clarity_views_cookie_key());
    }

    if ($raw === '') {
        return [];
    }

    $items = array_filter(array_map('trim', explode(',', $raw)), function ($item) {
        return $item !== '' && ctype_digit($item);
    });
    return array_values(array_unique($items));
}

function clarity_views_cookie_write(array $items): void
{
    $items = array_values(array_unique(array_filter(array_map('strval', $items), function ($item) {
        return $item !== '' && ctype_digit($item);
    })));
    // Keep cookie compact to avoid browser 4KB limit / Nginx 400 Request Header Too Large
    if (count($items) > 150) {
        $items = array_slice($items, -150);
    }
    while (count($items) > 1 && strlen(implode(',', $items)) > 1800) {
        array_shift($items);
    }
    $value = implode(',', $items);

    if (class_exists('\\Typecho\\Cookie')) {
        \Typecho\Cookie::set(clarity_views_cookie_key(), $value);
    } elseif (class_exists('Typecho_Cookie')) {
        Typecho_Cookie::set(clarity_views_cookie_key(), $value);
    }
}

function clarity_views_cookie_has(int $cid): bool
{
    if ($cid <= 0) {
        return true;
    }
    return in_array((string) $cid, clarity_views_cookie_read(), true);
}

function clarity_views_cookie_add(int $cid): void
{
    if ($cid <= 0) {
        return;
    }
    $items = clarity_views_cookie_read();
    $items[] = (string) $cid;
    clarity_views_cookie_write($items);
}

function clarity_views_is_single($post): bool
{
    if (!is_object($post) || !method_exists($post, 'is')) {
        return false;
    }
    try {
        return (bool) $post->is('single');
    } catch (\Throwable $e) {
        return false;
    }
}

function clarity_views_should_increment(): bool
{
    $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    if ($method !== '' && $method !== 'GET') {
        return false;
    }

    $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
    if ($ua !== '' && preg_match(
        '/bot\b|spider|crawl|slurp|mediapartners|adsbot|facebookexternalhit|whatsapp|telegrambot|discordbot|bingpreview|applebot|petalbot|semrush|ahrefs|mj12bot|dotbot|gptbot|claudebot|ccbot|bytespider|headlesschrome|lighthouse|pagespeed|curl\/|wget\/|python-requests|go-http-client|uptime-kuma/i',
        $ua
    )) {
        return false;
    }

    return true;
}

function clarity_views_column_exists(?bool $knownExists = null): bool
{
    static $exists = null;
    if ($knownExists !== null) {
        $exists = $knownExists;
        return $exists;
    }
    if ($exists !== null) {
        return $exists;
    }

    $exists = false;
    try {
        $db = \Typecho\Db::get();
        $db->fetchRow($db->select('views')->from('table.contents')->limit(1));
        $exists = true;
    } catch (\Throwable $e) {
        $exists = false;
    }
    return $exists;
}

function clarity_views_ensure_column(bool $allowMigrate = false): bool
{
    if (clarity_views_column_exists()) {
        return true;
    }
    if (!$allowMigrate) {
        return false;
    }

    try {
        $db = \Typecho\Db::get();
        $adapterObj = method_exists($db, 'getAdapter') ? $db->getAdapter() : null;
        $quoteColumn = ($adapterObj && method_exists($adapterObj, 'quoteColumn'))
            ? [$adapterObj, 'quoteColumn']
            : null;
        $tableName = $db->getPrefix() . 'contents';
        $tableSql = $quoteColumn ? call_user_func($quoteColumn, $tableName) : $tableName;
        $viewsColumnSql = $quoteColumn ? call_user_func($quoteColumn, 'views') : 'views';
        $adapter = strtolower((string) $db->getAdapterName());
        if (strpos($adapter, 'pgsql') !== false) {
            $db->query('ALTER TABLE ' . $tableSql . ' ADD COLUMN ' . $viewsColumnSql . ' INTEGER DEFAULT 0');
        } elseif (strpos($adapter, 'sqlite') !== false) {
            $db->query('ALTER TABLE ' . $tableSql . ' ADD COLUMN ' . $viewsColumnSql . ' INTEGER NOT NULL DEFAULT 0');
        } else {
            $db->query('ALTER TABLE ' . $tableSql . ' ADD ' . $viewsColumnSql . ' INT(10) NOT NULL DEFAULT 0');
        }
        $db->fetchRow($db->select('views')->from('table.contents')->limit(1));
        clarity_views_column_exists(true);
        return true;
    } catch (\Throwable $e) {
        return false;
    }
}

function clarity_views_cache_store(?array $map = null): array
{
    static $cache = [];
    if (is_array($map)) {
        foreach ($map as $cid => $views) {
            $cidInt = (int) $cid;
            if ($cidInt > 0) {
                $cache[$cidInt] = (int) $views;
            }
        }
    }
    return $cache;
}

function clarity_views_preload(array $cids, array $posts = []): array
{
    $harvested = [];
    foreach ($posts as $post) {
        if (is_object($post) && isset($post->cid, $post->views) && is_numeric($post->views)) {
            $postCid = (int) $post->cid;
            if ($postCid > 0) {
                $harvested[$postCid] = (int) $post->views;
            }
        }
    }
    if (!empty($harvested)) {
        clarity_views_column_exists(true);
        clarity_views_cache_store($harvested);
    }

    $cids = array_values(array_unique(array_filter(array_map('intval', $cids), function ($cid) {
        return $cid > 0;
    })));
    $current = clarity_views_cache_store();
    if (empty($cids)) {
        return $current;
    }

    $missing = array_values(array_diff($cids, array_keys($current)));
    if (empty($missing) || !clarity_views_column_exists()) {
        return $current;
    }

    try {
        $db = \Typecho\Db::get();
        $rows = $db->fetchAll(
            $db->select('cid', 'views')
                ->from('table.contents')
                ->where('cid IN ?', $missing)
        );
        $fetched = [];
        foreach ($rows as $row) {
            $cid = (int) ($row['cid'] ?? 0);
            if ($cid > 0) {
                $fetched[$cid] = (int) ($row['views'] ?? 0);
            }
        }
        return clarity_views_cache_store($fetched);
    } catch (\Throwable $e) {
        return $current;
    }
}

function clarity_get_views($post): ?int
{
    $cid = isset($post->cid) ? (int) $post->cid : 0;
    if ($cid <= 0) {
        return null;
    }

    if (function_exists('get_post_view')) {
        $obLevel = ob_get_level();
        try {
            ob_start();
            $value = get_post_view($post);
            $echoed = trim((string) ob_get_clean());
            if (is_numeric($value)) {
                return (int) $value;
            }
            if (is_numeric($echoed)) {
                return (int) $echoed;
            }
        } catch (\Throwable $e) {
            while (ob_get_level() > $obLevel) {
                ob_end_clean();
            }
            // Only fallback to $cid if passing $post threw a TypeError / exception
            $obLevel2 = ob_get_level();
            try {
                ob_start();
                $value = get_post_view($cid);
                $echoed = trim((string) ob_get_clean());
                if (is_numeric($value)) {
                    return (int) $value;
                }
                if (is_numeric($echoed)) {
                    return (int) $echoed;
                }
            } catch (\Throwable $e2) {
                while (ob_get_level() > $obLevel2) {
                    ob_end_clean();
                }
            }
        }
    }

    $isSingle = clarity_views_is_single($post);
    $hasPostViews = isset($post->views) && is_numeric($post->views);
    if ($hasPostViews) {
        clarity_views_column_exists(true);
    }

    // Fast path for archive/list cards: avoid N+1 DB queries when views is already on $post or preloaded
    if (!$isSingle) {
        $cache = clarity_views_cache_store();
        if (array_key_exists($cid, $cache)) {
            return $cache[$cid];
        }
        if ($hasPostViews) {
            $views = (int) $post->views;
            clarity_views_cache_store([$cid => $views]);
            return $views;
        }
    }

    // Fast path for single post pages when Typecho already loaded $post->views
    if ($isSingle && $hasPostViews) {
        $views = (int) $post->views;
        if (!clarity_views_should_increment() || clarity_views_cookie_has($cid)) {
            clarity_views_cache_store([$cid => $views]);
            return $views;
        }
        try {
            $db = \Typecho\Db::get();
            $db->query(
                $db->update('table.contents')
                    ->expression('views', 'views + 1')
                    ->where('cid = ?', $cid)
            );
            clarity_views_cookie_add($cid);
            $views++;
        } catch (\Throwable $e) {
        }
        clarity_views_cache_store([$cid => $views]);
        return $views;
    }

    if (!clarity_views_column_exists()) {
        if ($hasPostViews) {
            return (int) $post->views;
        }
        return null;
    }

    try {
        $db = \Typecho\Db::get();

        if ($isSingle && clarity_views_should_increment() && !clarity_views_cookie_has($cid)) {
            // Atomic increment to avoid lost updates under concurrency
            $db->query(
                $db->update('table.contents')
                    ->expression('views', 'views + 1')
                    ->where('cid = ?', $cid)
            );
            clarity_views_cookie_add($cid);
        }

        $row = $db->fetchRow(
            $db->select('views')
                ->from('table.contents')
                ->where('cid = ?', $cid)
                ->limit(1)
        );
        $views = isset($row['views']) ? (int) $row['views'] : 0;
        clarity_views_cache_store([$cid => $views]);
        return $views;
    } catch (\Throwable $e) {
        if ($hasPostViews) {
            return (int) $post->views;
        }
        return null;
    }
}
