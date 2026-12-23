<?php
if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

function clarity_member_internal_templates(): array
{
    return [
        'page-user.php',
        'page-user',
        'user.php',
        'user',
        'page-write.php',
        'page-write',
        'write.php',
        'page-moment-post.php',
        'page-moment-post',
        'page-profile.php',
        'page-profile',
    ];
}

function clarity_member_find_page_url(array $templates, array $slugs = []): string
{
    static $cache = [];
    $cacheKey = implode(',', $templates) . '|' . implode(',', $slugs);
    if (array_key_exists($cacheKey, $cache)) {
        return $cache[$cacheKey];
    }

    $options = \Typecho\Widget::widget('Widget_Options');
    $indexBase = (string) ($options->index ?? '');

    try {
        $db = \Typecho\Db::get();
        $row = null;

        if (!empty($templates)) {
            $select = $db->select()
                ->from('table.contents')
                ->where('table.contents.type = ?', 'page')
                ->where('(table.contents.status = ? OR table.contents.status = ?)', 'publish', 'hidden');

            $conds = [];
            $params = [];
            foreach ($templates as $tpl) {
                $conds[] = 'table.contents.template = ?';
                $params[] = $tpl;
            }
            $select->where('(' . implode(' OR ', $conds) . ')', ...$params);

            $rows = $db->fetchAll(
                $select->order('table.contents.created', \Typecho\Db::SORT_DESC)->limit(10)
            );
            foreach ($rows as $candidate) {
                if (($candidate['status'] ?? '') === 'publish') {
                    $row = $candidate;
                    break;
                }
            }
            if (!$row && !empty($rows)) {
                $row = $rows[0];
            }
        }

        if (!$row && !empty($slugs)) {
            $select = $db->select()
                ->from('table.contents')
                ->where('table.contents.type = ?', 'page')
                ->where('(table.contents.status = ? OR table.contents.status = ?)', 'publish', 'hidden');

            $conds = [];
            $params = [];
            foreach ($slugs as $slug) {
                $conds[] = 'table.contents.slug = ?';
                $params[] = $slug;
            }
            $select->where('(' . implode(' OR ', $conds) . ')', ...$params);

            $rows = $db->fetchAll(
                $select->order('table.contents.created', \Typecho\Db::SORT_DESC)->limit(10)
            );
            foreach ($rows as $candidate) {
                if (($candidate['status'] ?? '') === 'publish') {
                    $row = $candidate;
                    break;
                }
            }
            if (!$row && !empty($rows)) {
                $row = $rows[0];
            }
        }

        if ($row) {
            $url = trim((string) \Typecho\Router::url('page', $row, $indexBase));
            if ($url !== '') {
                if (!preg_match('#^https?://#i', $url) && strpos($url, '//') !== 0) {
                    $url = \Typecho\Common::url($url, $options->siteUrl);
                }
                $cache[$cacheKey] = $url;
                return $url;
            }
        }
    } catch (\Throwable $e) {
    }

    $cache[$cacheKey] = '';
    return '';
}

function clarity_member_append_query(string $baseUrl, array $params): string
{
    if ($baseUrl === '' || empty($params)) {
        return $baseUrl;
    }
    $sep = strpos($baseUrl, '?') === false ? '?' : '&';
    return $baseUrl . $sep . http_build_query($params);
}

function clarity_member_center_url(): string
{
    return clarity_member_find_page_url(
        ['page-user.php', 'page-user', 'user.php', 'user'],
        ['user']
    );
}

function clarity_member_write_url(int $cid = 0): string
{
    $standalone = clarity_member_find_page_url(
        ['page-write.php', 'page-write', 'write.php'],
        ['write']
    );
    if ($standalone !== '') {
        return $cid > 0 ? clarity_member_append_query($standalone, ['cid' => $cid]) : $standalone;
    }
    $center = clarity_member_center_url();
    if ($center === '') {
        return '';
    }
    $params = ['view' => 'write'];
    if ($cid > 0) {
        $params['cid'] = $cid;
    }
    return clarity_member_append_query($center, $params);
}

function clarity_member_moments_post_url(): string
{
    $standalone = clarity_member_find_page_url(
        ['page-moment-post.php', 'page-moment-post'],
        ['moment-post', 'publish-moment']
    );
    if ($standalone !== '') {
        return $standalone;
    }
    $center = clarity_member_center_url();
    return $center !== '' ? clarity_member_append_query($center, ['view' => 'moments']) : '';
}

function clarity_member_profile_url(string $section = 'profile'): string
{
    $standalone = clarity_member_find_page_url(
        ['page-profile.php', 'page-profile'],
        ['profile', 'account']
    );
    if ($standalone !== '') {
        return $section === 'comments'
            ? clarity_member_append_query($standalone, ['tab' => 'comments'])
            : $standalone;
    }
    $center = clarity_member_center_url();
    if ($center === '') {
        return '';
    }
    $view = $section === 'comments' ? 'comments' : 'profile';
    return clarity_member_append_query($center, ['view' => $view]);
}

function clarity_member_api_url(): string
{
    $options = \Typecho\Widget::widget('Widget_Options');
    $apiBase = (string) ($options->index ?? $options->siteUrl);
    $apiSep = strpos($apiBase, '?') === false ? '?' : '&';
    return $apiBase . $apiSep . 'clarity_action=member';
}

function clarity_member_can_contribute($user = null): bool
{
    if ($user === null) {
        $user = \Typecho\Widget::widget('Widget_User');
    }
    if (!is_object($user) || !method_exists($user, 'hasLogin') || !$user->hasLogin()) {
        return false;
    }
    if (method_exists($user, 'pass')) {
        return (bool) $user->pass('contributor', true);
    }
    $group = isset($user->group) ? (string) $user->group : '';
    return in_array($group, ['administrator', 'editor', 'contributor'], true);
}

function clarity_member_can_publish_directly($user = null): bool
{
    if ($user === null) {
        $user = \Typecho\Widget::widget('Widget_User');
    }
    if (!is_object($user) || !method_exists($user, 'hasLogin') || !$user->hasLogin()) {
        return false;
    }
    if (method_exists($user, 'pass')) {
        return (bool) $user->pass('editor', true);
    }
    $group = isset($user->group) ? (string) $user->group : '';
    return in_array($group, ['administrator', 'editor'], true);
}

function clarity_member_is_admin($user = null): bool
{
    if ($user === null) {
        $user = \Typecho\Widget::widget('Widget_User');
    }
    if (!is_object($user) || !method_exists($user, 'hasLogin') || !$user->hasLogin()) {
        return false;
    }
    if (method_exists($user, 'pass')) {
        return (bool) $user->pass('administrator', true);
    }
    $group = isset($user->group) ? (string) $user->group : '';
    return $group === 'administrator';
}

function clarity_member_enhancement_enabled(): bool
{
    $options = \Typecho\Widget::widget('Widget_Options');
    return isset($options->plugins['activated']['Enhancement']);
}

function clarity_member_moments_list(int $page = 1, int $pageSize = 10): array
{
    $page = max(1, $page);
    $pageSize = max(1, min(50, $pageSize));
    $result = [
        'items' => [],
        'total' => 0,
        'page' => $page,
        'totalPages' => 1,
    ];
    if (!clarity_member_enhancement_enabled()) {
        return $result;
    }

    try {
        if (class_exists('Enhancement_Plugin') && method_exists('Enhancement_Plugin', 'ensureMomentsTable')) {
            Enhancement_Plugin::ensureMomentsTable();
        }
        $db = \Typecho\Db::get();
        $options = \Typecho\Widget::widget('Widget_Options');
        $baseUrl = clarity_moments_base_url();

        $countRow = $db->fetchRow(
            $db->select(['COUNT(mid)' => 'num'])->from('table.moments')
        );
        $total = (int) ($countRow['num'] ?? 0);
        $totalPages = $total > 0 ? (int) ceil($total / $pageSize) : 1;
        if ($page > $totalPages) {
            $page = $totalPages;
        }

        $rows = $db->fetchAll(
            $db->select()
                ->from('table.moments')
                ->order('table.moments.mid', \Typecho\Db::SORT_DESC)
                ->page($page, $pageSize)
        );

        $items = [];
        foreach ($rows as $row) {
            $normalized = clarity_moments_normalize_db_row($row, $baseUrl, (string) $options->siteUrl);
            $normalized['plainText'] = clarity_decode_text((string) ($row['content'] ?? ''));
            $items[] = $normalized;
        }

        $result = [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'totalPages' => $totalPages,
        ];
    } catch (\Throwable $e) {
    }

    return $result;
}

function clarity_member_csrf_token($user = null): string
{
    if ($user === null) {
        $user = \Typecho\Widget::widget('Widget_User');
    }
    $options = \Typecho\Widget::widget('Widget_Options');
    $uid = (is_object($user) && isset($user->uid)) ? (int) $user->uid : 0;
    $authCode = (is_object($user) && isset($user->authCode)) ? (string) $user->authCode : '';
    $secret = (string) ($options->secret ?? '');
    return hash_hmac('sha256', 'clarity-member:' . $uid . ':' . $authCode, $secret !== '' ? $secret : __FILE__);
}

function clarity_member_verify_csrf(string $token, $user = null): bool
{
    $expected = clarity_member_csrf_token($user);
    return $token !== '' && hash_equals($expected, $token);
}

function clarity_member_json_response(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function clarity_member_sanitize_markdown(string $markdown): string
{
    // Keep code blocks intact while neutralizing dangerous raw HTML outside fenced code blocks
    $parts = preg_split('/(```[\s\S]*?```|`[^`\n]+`)/', $markdown, -1, PREG_SPLIT_DELIM_CAPTURE);
    if (!is_array($parts)) {
        return clarity_sanitize_rich_html($markdown);
    }
    foreach ($parts as $idx => $part) {
        if ($idx % 2 === 1) {
            continue;
        }
        $parts[$idx] = clarity_sanitize_rich_html($part);
    }
    return implode('', $parts);
}

function clarity_member_upload_max_bytes(): int
{
    $mb = (int) clarity_opt('member_upload_max_mb', '5');
    if ($mb < 1) {
        $mb = 1;
    }
    if ($mb > 20) {
        $mb = 20;
    }
    return $mb * 1024 * 1024;
}

function clarity_member_upload_hourly_limit(): int
{
    $limit = (int) clarity_opt('member_upload_hourly_limit', '30');
    if ($limit < 1) {
        $limit = 1;
    }
    if ($limit > 200) {
        $limit = 200;
    }
    return $limit;
}

function clarity_member_rate_limit_check(int $uid, string $bucket, int $maxPerHour): bool
{
    $cacheDir = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'cache';
    if (!clarity_fs_mkdir($cacheDir) || !is_writable($cacheDir)) {
        return true;
    }
    $safeBucket = preg_replace('/[^a-z0-9_-]/i', '', $bucket) ?: 'default';
    $file = $cacheDir . DIRECTORY_SEPARATOR . 'clarity-rate-' . $safeBucket . '-' . $uid . '.json';
    $now = time();
    $windowStart = $now - 3600;

    $fp = @fopen($file, 'cb+');
    if (!$fp) {
        return true;
    }
    if (!@flock($fp, LOCK_EX)) {
        @fclose($fp);
        return true;
    }

    try {
        $raw = stream_get_contents($fp);
        $timestamps = is_string($raw) && $raw !== '' ? json_decode($raw, true) : [];
        if (!is_array($timestamps)) {
            $timestamps = [];
        }
        $timestamps = array_values(array_filter(array_map('intval', $timestamps), function ($ts) use ($windowStart) {
            return $ts >= $windowStart;
        }));
        if (count($timestamps) >= $maxPerHour) {
            return false;
        }
        $timestamps[] = $now;
        rewind($fp);
        ftruncate($fp, 0);
        fwrite($fp, json_encode($timestamps));
        fflush($fp);
        return true;
    } finally {
        @flock($fp, LOCK_UN);
        @fclose($fp);
    }
}

function clarity_member_user_stats(int $uid): array
{
    $stats = [
        'published' => 0,
        'waiting' => 0,
        'draft' => 0,
        'comments' => 0,
        'views' => 0,
    ];
    if ($uid <= 0) {
        return $stats;
    }

    try {
        $db = \Typecho\Db::get();
        $hasViews = clarity_views_column_exists();
        $cols = $hasViews ? ['type', 'status', 'views'] : ['type', 'status'];
        $rows = $db->fetchAll(
            $db->select(...$cols)
                ->from('table.contents')
                ->where('authorId = ?', $uid)
                ->where('(type = ? OR type = ?)', 'post', 'post_draft')
        );
        foreach ($rows as $row) {
            $type = (string) ($row['type'] ?? '');
            $status = (string) ($row['status'] ?? '');
            if ($type === 'post_draft') {
                $stats['draft']++;
            } elseif ($status === 'publish') {
                $stats['published']++;
            } else {
                $stats['waiting']++;
            }
            if ($hasViews && isset($row['views'])) {
                $stats['views'] += (int) $row['views'];
            }
        }

        $commentRow = $db->fetchRow(
            $db->select(['COUNT(coid)' => 'num'])
                ->from('table.comments')
                ->where('authorId = ?', $uid)
        );
        $stats['comments'] = (int) ($commentRow['num'] ?? 0);
    } catch (\Throwable $e) {
    }

    return $stats;
}

function clarity_member_get_categories(): array
{
    $list = [];
    try {
        $db = \Typecho\Db::get();
        $rows = $db->fetchAll(
            $db->select('mid', 'name', 'slug', 'parent', 'count')
                ->from('table.metas')
                ->where('type = ?', 'category')
                ->order('order', \Typecho\Db::SORT_ASC)
        );
        foreach ($rows as $row) {
            $list[] = [
                'mid' => (int) ($row['mid'] ?? 0),
                'name' => (string) ($row['name'] ?? ''),
                'slug' => (string) ($row['slug'] ?? ''),
                'parent' => (int) ($row['parent'] ?? 0),
                'count' => (int) ($row['count'] ?? 0),
            ];
        }
    } catch (\Throwable $e) {
    }
    return $list;
}

function clarity_member_user_posts(int $uid, string $filter = 'all', int $page = 1, int $pageSize = 15): array
{
    $page = max(1, $page);
    $pageSize = max(1, min(50, $pageSize));
    $result = [
        'items' => [],
        'total' => 0,
        'page' => $page,
        'totalPages' => 1,
    ];
    if ($uid <= 0) {
        return $result;
    }

    try {
        $db = \Typecho\Db::get();
        $options = \Typecho\Widget::widget('Widget_Options');
        $indexBase = (string) ($options->index ?? '');

        $applyFilter = function ($select) use ($uid, $filter) {
            $select->where('table.contents.authorId = ?', $uid);
            if ($filter === 'publish') {
                $select->where('table.contents.type = ?', 'post')
                    ->where('table.contents.status = ?', 'publish');
            } elseif ($filter === 'waiting') {
                $select->where('table.contents.type = ?', 'post')
                    ->where('table.contents.status != ?', 'publish');
            } elseif ($filter === 'draft') {
                $select->where('table.contents.type = ?', 'post_draft');
            } else {
                $select->where('(table.contents.type = ? OR table.contents.type = ?)', 'post', 'post_draft');
            }
            return $select;
        };

        $countRow = $db->fetchRow(
            $applyFilter($db->select(['COUNT(cid)' => 'num'])->from('table.contents'))
        );
        $total = (int) ($countRow['num'] ?? 0);
        $totalPages = $total > 0 ? (int) ceil($total / $pageSize) : 1;
        if ($page > $totalPages) {
            $page = $totalPages;
        }

        $hasViews = clarity_views_column_exists();
        $cols = ['cid', 'title', 'slug', 'created', 'modified', 'type', 'status', 'commentsNum'];
        if ($hasViews) {
            $cols[] = 'views';
        }
        $rows = $db->fetchAll(
            $applyFilter($db->select(...$cols)->from('table.contents'))
                ->order('table.contents.modified', \Typecho\Db::SORT_DESC)
                ->page($page, $pageSize)
        );

        $cids = [];
        foreach ($rows as $row) {
            $cids[] = (int) ($row['cid'] ?? 0);
        }
        $cids = array_values(array_filter($cids));

        $catNamesByCid = [];
        $catSlugByCid = [];
        if (!empty($cids)) {
            $catRows = $db->fetchAll(
                $db->select('table.relationships.cid', 'table.metas.name', 'table.metas.slug')
                    ->from('table.relationships')
                    ->join('table.metas', 'table.relationships.mid = table.metas.mid')
                    ->where('table.metas.type = ?', 'category')
                    ->where('table.relationships.cid IN ?', $cids)
            );
            foreach ($catRows as $cr) {
                $cid = (int) ($cr['cid'] ?? 0);
                if ($cid <= 0) {
                    continue;
                }
                $catNamesByCid[$cid][] = (string) ($cr['name'] ?? '');
                if (!isset($catSlugByCid[$cid])) {
                    $catSlugByCid[$cid] = (string) ($cr['slug'] ?? '');
                }
            }
        }

        $items = [];
        foreach ($rows as $row) {
            $cid = (int) ($row['cid'] ?? 0);
            $type = (string) ($row['type'] ?? 'post');
            $status = (string) ($row['status'] ?? 'publish');
            $created = (int) ($row['created'] ?? 0);
            $modified = (int) ($row['modified'] ?? $created);
            $stateKey = $type === 'post_draft' ? 'draft' : ($status === 'publish' ? 'publish' : 'waiting');

            $permalink = '';
            if ($stateKey === 'publish') {
                $routeRow = $row;
                $catSlug = $catSlugByCid[$cid] ?? '';
                $routeRow['category'] = $catSlug;
                $routeRow['directory'] = $catSlug;
                $routeRow['year'] = date('Y', $created ?: time());
                $routeRow['month'] = date('m', $created ?: time());
                $routeRow['day'] = date('d', $created ?: time());
                $permalink = clarity_safe_url((string) \Typecho\Router::url('post', $routeRow, $indexBase), '');
            }

            $items[] = [
                'cid' => $cid,
                'title' => (string) ($row['title'] ?? ''),
                'state' => $stateKey,
                'created' => $created > 0 ? date('Y-m-d H:i', $created) : '',
                'modified' => $modified > 0 ? date('Y-m-d H:i', $modified) : '',
                'categories' => $catNamesByCid[$cid] ?? [],
                'commentsNum' => (int) ($row['commentsNum'] ?? 0),
                'views' => $hasViews ? (int) ($row['views'] ?? 0) : 0,
                'permalink' => $permalink,
            ];
        }

        $result = [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'totalPages' => $totalPages,
        ];
    } catch (\Throwable $e) {
    }

    return $result;
}

function clarity_member_user_comments(int $uid, int $limit = 30): array
{
    if ($uid <= 0) {
        return [];
    }
    $items = [];
    try {
        $db = \Typecho\Db::get();
        $options = \Typecho\Widget::widget('Widget_Options');
        $indexBase = (string) ($options->index ?? '');

        $rows = $db->fetchAll(
            $db->select(
                'table.comments.coid',
                'table.comments.cid',
                'table.comments.created',
                'table.comments.text',
                'table.comments.status',
                'table.contents.title AS postTitle',
                'table.contents.slug AS postSlug',
                'table.contents.type AS postType',
                'table.contents.created AS postCreated'
            )
                ->from('table.comments')
                ->join('table.contents', 'table.comments.cid = table.contents.cid', \Typecho\Db::LEFT_JOIN)
                ->where('table.comments.authorId = ?', $uid)
                ->order('table.comments.created', \Typecho\Db::SORT_DESC)
                ->limit($limit)
        );

        foreach ($rows as $row) {
            $postPermalink = '';
            $postType = (string) ($row['postType'] ?? 'post');
            if (!empty($row['cid']) && in_array($postType, ['post', 'page'], true)) {
                $postCreated = (int) ($row['postCreated'] ?? time());
                $routeRow = [
                    'cid' => (int) $row['cid'],
                    'slug' => (string) ($row['postSlug'] ?? ''),
                    'type' => $postType,
                    'year' => date('Y', $postCreated),
                    'month' => date('m', $postCreated),
                    'day' => date('d', $postCreated),
                    'category' => '',
                    'directory' => '',
                ];
                $postPermalink = clarity_safe_url((string) \Typecho\Router::url($postType, $routeRow, $indexBase), '');
                if ($postPermalink !== '') {
                    $postPermalink .= '#comment-' . (int) ($row['coid'] ?? 0);
                }
            }

            $items[] = [
                'coid' => (int) ($row['coid'] ?? 0),
                'cid' => (int) ($row['cid'] ?? 0),
                'postTitle' => (string) ($row['postTitle'] ?? '已删除内容'),
                'postPermalink' => $postPermalink,
                'created' => !empty($row['created']) ? date('Y-m-d H:i', (int) $row['created']) : '',
                'status' => (string) ($row['status'] ?? 'approved'),
                'text' => clarity_decode_text((string) ($row['text'] ?? '')),
            ];
        }
    } catch (\Throwable $e) {
    }

    return $items;
}

function clarity_member_attachment_url(array $meta, string $uploadBaseUrl): string
{
    $path = trim((string) ($meta['path'] ?? ''));
    if (preg_match('~^(?:https?:)?//~i', $path)) {
        return clarity_safe_url($path);
    }

    // Keep both old and new local paths valid after a custom upload directory is set.
    $uploadDir = defined('__TYPECHO_UPLOAD_DIR__') ? trim(__TYPECHO_UPLOAD_DIR__, '/') : '';
    if ($uploadDir !== '' && $uploadDir !== 'usr/uploads') {
        $relative = ltrim($path, '/');
        if (strpos($relative, $uploadDir . '/') === 0 || strpos($relative, 'usr/uploads/') === 0) {
            return clarity_safe_url(\Typecho\Common::url($path, $uploadBaseUrl));
        }
    }

    // Enhancement stores an object key. Resolve it with the current S3 domain and prefix.
    if (
        $path !== ''
        && clarity_member_enhancement_enabled()
        && is_callable(['Enhancement_Plugin', 'resolveAttachmentUrl'])
    ) {
        try {
            // Legacy serialized metadata may contain an incomplete nested attachment object.
            $url = clarity_safe_url((string) Enhancement_Plugin::resolveAttachmentUrl(['path' => $path]));
            if ($url !== '') {
                return $url;
            }
        } catch (\Throwable $e) {
            // A failed lookup should not prevent the rest of the library from loading.
        }
    }

    $storedUrl = clarity_safe_url((string) ($meta['url'] ?? ''));
    if (preg_match('~^(?:https?://|/)~i', $storedUrl)) {
        return $storedUrl;
    }
    return $path !== '' ? clarity_safe_url(\Typecho\Common::url($path, $uploadBaseUrl)) : '';
}

function clarity_member_user_uploads(int $uid, int $limit = 24): array
{
    if ($uid <= 0) {
        return [];
    }
    $items = [];
    try {
        $db = \Typecho\Db::get();
        $options = \Typecho\Widget::widget('Widget_Options');
        $uploadBaseUrl = defined('__TYPECHO_UPLOAD_URL__') ? __TYPECHO_UPLOAD_URL__ : $options->siteUrl;

        $rows = $db->fetchAll(
            $db->select('cid', 'title', 'text', 'created')
                ->from('table.contents')
                ->where('type = ?', 'attachment')
                ->where('authorId = ?', $uid)
                ->order('created', \Typecho\Db::SORT_DESC)
                ->limit($limit)
        );
        foreach ($rows as $row) {
            $raw = (string) ($row['text'] ?? '');
            $meta = json_decode($raw, true);
            if (!is_array($meta)) {
                $meta = @unserialize($raw, ['allowed_classes' => false]);
            }
            if (!is_array($meta)) {
                continue;
            }
            $ext = strtolower((string) ($meta['type'] ?? ''));
            if ($ext === '') {
                $path = (string) ($meta['path'] ?? $meta['url'] ?? '');
                $ext = strtolower(pathinfo((string) parse_url($path, PHP_URL_PATH), PATHINFO_EXTENSION));
            }
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
                continue;
            }
            $url = clarity_member_attachment_url($meta, $uploadBaseUrl);
            if ($url === '') {
                continue;
            }
            $items[] = [
                'cid' => (int) ($row['cid'] ?? 0),
                'name' => (string) ($meta['name'] ?? $row['title'] ?? ''),
                'url' => $url,
                'size' => (int) ($meta['size'] ?? 0),
                'created' => !empty($row['created']) ? date('Y-m-d H:i', (int) $row['created']) : '',
            ];
        }
    } catch (\Throwable $e) {
    }
    return $items;
}

function clarity_member_sync_relationships($db, int $cid, array $categoryIds, array $tagNames, bool $wasPublished, bool $isPublished): void
{
    $oldMetaRows = $db->fetchAll(
        $db->select('mid')->from('table.relationships')->where('cid = ?', $cid)
    );
    $oldMids = [];
    foreach ($oldMetaRows as $r) {
        $mid = (int) ($r['mid'] ?? 0);
        if ($mid > 0) {
            $oldMids[] = $mid;
        }
    }

    // Decrement counts for old published relationships
    if ($wasPublished && !empty($oldMids)) {
        foreach ($oldMids as $mid) {
            $db->query(
                $db->update('table.metas')
                    ->expression('count', 'CASE WHEN count > 0 THEN count - 1 ELSE 0 END')
                    ->where('mid = ?', $mid)
            );
        }
    }

    // Delete old relationships
    $db->query($db->delete('table.relationships')->where('cid = ?', $cid));

    // Validate category IDs against existing categories
    $validCatMids = [];
    $categoryIds = array_values(array_unique(array_filter(array_map('intval', $categoryIds), function ($id) {
        return $id > 0;
    })));
    if (!empty($categoryIds)) {
        $catRows = $db->fetchAll(
            $db->select('mid')
                ->from('table.metas')
                ->where('type = ?', 'category')
                ->where('mid IN ?', $categoryIds)
        );
        foreach ($catRows as $cr) {
            $validCatMids[] = (int) $cr['mid'];
        }
    }
    if (empty($validCatMids)) {
        $defaultCat = $db->fetchRow(
            $db->select('mid')
                ->from('table.metas')
                ->where('type = ?', 'category')
                ->order('order', \Typecho\Db::SORT_ASC)
                ->limit(1)
        );
        if ($defaultCat && !empty($defaultCat['mid'])) {
            $validCatMids[] = (int) $defaultCat['mid'];
        }
    }

    // Resolve or create tags
    $tagMids = [];
    $cleanTags = [];
    foreach ($tagNames as $tag) {
        $tag = trim((string) $tag);
        if ($tag !== '') {
            $cleanTags[] = mb_substr($tag, 0, 40, 'UTF-8');
        }
    }
    $cleanTags = array_slice(array_values(array_unique($cleanTags)), 0, 15);
    foreach ($cleanTags as $tagName) {
        $slug = \Typecho\Common::slugName($tagName);
        if ($slug === '') {
            $slug = 'tag-' . substr(md5($tagName), 0, 8);
        }
        $existing = $db->fetchRow(
            $db->select('mid')
                ->from('table.metas')
                ->where('type = ?', 'tag')
                ->where('(name = ? OR slug = ?)', $tagName, $slug)
                ->limit(1)
        );
        if ($existing && !empty($existing['mid'])) {
            $tagMids[] = (int) $existing['mid'];
        } else {
            $newMid = (int) $db->query(
                $db->insert('table.metas')->rows([
                    'name' => $tagName,
                    'slug' => $slug,
                    'type' => 'tag',
                    'description' => '',
                    'count' => 0,
                    'order' => 0,
                    'parent' => 0,
                ])
            );
            if ($newMid > 0) {
                $tagMids[] = $newMid;
            }
        }
    }

    $newMids = array_values(array_unique(array_merge($validCatMids, $tagMids)));
    foreach ($newMids as $mid) {
        $db->query(
            $db->insert('table.relationships')->rows([
                'cid' => $cid,
                'mid' => $mid,
            ])
        );
        if ($isPublished) {
            $db->query(
                $db->update('table.metas')
                    ->expression('count', 'count + 1')
                    ->where('mid = ?', $mid)
            );
        }
    }
}

function clarity_member_set_field($db, int $cid, string $name, string $value): void
{
    $value = trim($value);
    $exists = $db->fetchRow(
        $db->select('cid')
            ->from('table.fields')
            ->where('cid = ?', $cid)
            ->where('name = ?', $name)
            ->limit(1)
    );
    if ($value === '') {
        if ($exists) {
            $db->query(
                $db->delete('table.fields')
                    ->where('cid = ?', $cid)
                    ->where('name = ?', $name)
            );
        }
        return;
    }
    if ($exists) {
        $db->query(
            $db->update('table.fields')
                ->rows(['type' => 'str', 'str_value' => $value, 'int_value' => 0, 'float_value' => 0])
                ->where('cid = ?', $cid)
                ->where('name = ?', $name)
        );
    } else {
        $db->query(
            $db->insert('table.fields')->rows([
                'cid' => $cid,
                'name' => $name,
                'type' => 'str',
                'str_value' => $value,
                'int_value' => 0,
                'float_value' => 0,
            ])
        );
    }
}

function clarity_member_unique_slug($db, string $desired, int $excludeCid = 0): string
{
    $base = \Typecho\Common::slugName($desired);
    if ($base === '') {
        $base = 'post-' . date('YmdHis');
    }
    $base = substr($base, 0, 120);
    $slug = $base;
    $suffix = 1;
    while (true) {
        $select = $db->select('cid')->from('table.contents')->where('slug = ?', $slug);
        if ($excludeCid > 0) {
            $select->where('cid != ?', $excludeCid);
        }
        $exists = $db->fetchRow($select->limit(1));
        if (!$exists) {
            return $slug;
        }
        $slug = $base . '-' . $suffix;
        $suffix++;
        if ($suffix > 100) {
            return $base . '-' . substr(md5(uniqid('', true)), 0, 6);
        }
    }
}

function clarity_handle_member_action($archive): void
{
    $user = \Typecho\Widget::widget('Widget_User');
    if (!$user->hasLogin()) {
        clarity_member_json_response(['success' => false, 'message' => '请先登录后再操作'], 401);
    }

    $request = $archive->request;
    $do = trim((string) $request->get('do', ''));
    $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

    // GET endpoints
    if ($method === 'GET') {
        if ($do === 'posts') {
            if (!clarity_member_can_contribute($user)) {
                clarity_member_json_response(['success' => false, 'message' => '需要贡献者及以上权限'], 403);
            }
            $filter = trim((string) $request->get('status', 'all'));
            $page = max(1, (int) $request->get('page', 1));
            $data = clarity_member_user_posts((int) $user->uid, $filter, $page, 15);
            clarity_member_json_response(['success' => true, 'data' => $data]);
        }

        if ($do === 'post') {
            if (!clarity_member_can_contribute($user)) {
                clarity_member_json_response(['success' => false, 'message' => '需要贡献者及以上权限'], 403);
            }
            $cid = (int) $request->get('cid', 0);
            if ($cid <= 0) {
                clarity_member_json_response(['success' => false, 'message' => '文章 ID 无效'], 400);
            }
            try {
                $db = \Typecho\Db::get();
                $row = $db->fetchRow(
                    $db->select('cid', 'title', 'slug', 'text', 'authorId', 'type', 'status', 'allowComment')
                        ->from('table.contents')
                        ->where('cid = ?', $cid)
                        ->where('(type = ? OR type = ?)', 'post', 'post_draft')
                        ->limit(1)
                );
                if (!$row) {
                    clarity_member_json_response(['success' => false, 'message' => '文章不存在'], 404);
                }
                if ((int) $row['authorId'] !== (int) $user->uid && !clarity_member_can_publish_directly($user)) {
                    clarity_member_json_response(['success' => false, 'message' => '无权编辑他人文章'], 403);
                }

                $text = (string) ($row['text'] ?? '');
                if (strpos($text, '<!--markdown-->') === 0) {
                    $text = substr($text, 15);
                }

                $metaRows = $db->fetchAll(
                    $db->select('table.metas.mid', 'table.metas.name', 'table.metas.type')
                        ->from('table.relationships')
                        ->join('table.metas', 'table.relationships.mid = table.metas.mid')
                        ->where('table.relationships.cid = ?', $cid)
                );
                $categories = [];
                $tags = [];
                foreach ($metaRows as $mr) {
                    if (($mr['type'] ?? '') === 'category') {
                        $categories[] = (int) $mr['mid'];
                    } elseif (($mr['type'] ?? '') === 'tag') {
                        $tags[] = (string) $mr['name'];
                    }
                }

                $fieldRows = $db->fetchAll(
                    $db->select('name', 'str_value')
                        ->from('table.fields')
                        ->where('cid = ?', $cid)
                        ->where('name IN ?', ['cover', 'summary'])
                );
                $cover = '';
                $summary = '';
                foreach ($fieldRows as $fr) {
                    if (($fr['name'] ?? '') === 'cover') {
                        $cover = (string) ($fr['str_value'] ?? '');
                    } elseif (($fr['name'] ?? '') === 'summary') {
                        $summary = (string) ($fr['str_value'] ?? '');
                    }
                }

                clarity_member_json_response([
                    'success' => true,
                    'data' => [
                        'cid' => (int) $row['cid'],
                        'title' => (string) $row['title'],
                        'slug' => (string) $row['slug'],
                        'text' => $text,
                        'type' => (string) $row['type'],
                        'status' => (string) $row['status'],
                        'allowComment' => (string) ($row['allowComment'] ?? '1') === '1',
                        'categories' => $categories,
                        'tags' => implode(', ', $tags),
                        'cover' => $cover,
                        'summary' => $summary,
                    ],
                ]);
            } catch (\Throwable $e) {
                clarity_member_json_response(['success' => false, 'message' => '加载文章失败'], 500);
            }
        }

        if ($do === 'uploads') {
            if (!clarity_member_can_contribute($user)) {
                clarity_member_json_response(['success' => false, 'message' => '需要贡献者及以上权限'], 403);
            }
            clarity_member_json_response([
                'success' => true,
                'data' => clarity_member_user_uploads((int) $user->uid, 24),
            ]);
        }

        if ($do === 'moments') {
            if (!clarity_member_is_admin($user)) {
                clarity_member_json_response(['success' => false, 'message' => '仅管理员可管理瞬间'], 403);
            }
            if (!clarity_member_enhancement_enabled()) {
                clarity_member_json_response(['success' => false, 'message' => '未启用 Enhancement 插件'], 400);
            }
            $page = max(1, (int) $request->get('page', 1));
            clarity_member_json_response([
                'success' => true,
                'data' => clarity_member_moments_list($page, 10),
            ]);
        }

        clarity_member_json_response(['success' => false, 'message' => '未知请求'], 400);
    }

    if ($method !== 'POST') {
        clarity_member_json_response(['success' => false, 'message' => '不支持的请求方法'], 405);
    }

    // CSRF protection for all POST actions
    $token = trim((string) ($_SERVER['HTTP_X_CLARITY_TOKEN'] ?? $request->get('_token', '')));
    if (!clarity_member_verify_csrf($token, $user)) {
        clarity_member_json_response(['success' => false, 'message' => '安全校验失败，请刷新页面重试'], 403);
    }

    if ($do === 'save_post') {
        clarity_member_action_save_post($user, $request);
    } elseif ($do === 'delete_post') {
        clarity_member_action_delete_post($user, $request);
    } elseif ($do === 'upload_image') {
        clarity_member_action_upload_image($user, $request);
    } elseif ($do === 'save_moment') {
        clarity_member_action_save_moment($user, $request);
    } elseif ($do === 'delete_moment') {
        clarity_member_action_delete_moment($user, $request);
    } elseif ($do === 'update_profile') {
        clarity_member_action_update_profile($user, $request);
    } elseif ($do === 'update_password') {
        clarity_member_action_update_password($user, $request);
    }

    clarity_member_json_response(['success' => false, 'message' => '未知操作'], 400);
}

function clarity_member_action_save_post($user, $request): void
{
    if (!clarity_member_can_contribute($user)) {
        clarity_member_json_response(['success' => false, 'message' => '仅贡献者及以上权限可投稿'], 403);
    }

    if (!clarity_member_rate_limit_check((int) $user->uid, 'post', 30)) {
        clarity_member_json_response(['success' => false, 'message' => '操作过于频繁，请稍后再试'], 429);
    }

    $cid = (int) $request->get('cid', 0);
    $title = trim((string) $request->get('title', ''));
    $rawText = (string) $request->get('text', '');
    $mode = trim((string) $request->get('mode', 'publish')); // 'draft' or 'publish'
    $cover = clarity_safe_url(trim((string) $request->get('cover', '')), '');
    $summary = trim((string) $request->get('summary', ''));
    $allowComment = ((string) $request->get('allowComment', '1')) === '1' ? '1' : '0';

    $categoriesInput = $request->getArray('categories');
    if (empty($categoriesInput)) {
        $catRaw = trim((string) $request->get('categories', ''));
        if ($catRaw !== '') {
            $categoriesInput = explode(',', $catRaw);
        }
    }
    $tagsRaw = trim((string) $request->get('tags', ''));
    $tagNames = $tagsRaw !== '' ? (preg_split('/[,，]+/u', $tagsRaw) ?: []) : [];

    if ($title === '') {
        clarity_member_json_response(['success' => false, 'message' => '请填写文章标题'], 400);
    }
    if (mb_strlen($title, 'UTF-8') > 150) {
        clarity_member_json_response(['success' => false, 'message' => '文章标题不能超过 150 个字符'], 400);
    }
    if (trim($rawText) === '') {
        clarity_member_json_response(['success' => false, 'message' => '请填写文章正文内容'], 400);
    }
    if (strlen($rawText) > 200000) {
        clarity_member_json_response(['success' => false, 'message' => '正文内容过长'], 400);
    }
    if (mb_strlen($summary, 'UTF-8') > 300) {
        $summary = mb_substr($summary, 0, 300, 'UTF-8');
    }

    $canPublishDirect = clarity_member_can_publish_directly($user);
    // Strip dangerous raw HTML for non-editor contributors
    $cleanMarkdown = $canPublishDirect ? $rawText : clarity_member_sanitize_markdown($rawText);
    $storedText = '<!--markdown-->' . $cleanMarkdown;

    // Enforce editorial workflow server-side: contributors cannot bypass moderation
    $targetType = ($mode === 'draft') ? 'post_draft' : 'post';
    $targetStatus = ($targetType === 'post')
        ? ($canPublishDirect ? 'publish' : 'waiting')
        : ($canPublishDirect ? 'publish' : 'waiting');

    try {
        $db = \Typecho\Db::get();
        $now = time();
        $wasPublished = false;

        if ($cid > 0) {
            $existing = $db->fetchRow(
                $db->select('cid', 'authorId', 'type', 'status', 'slug')
                    ->from('table.contents')
                    ->where('cid = ?', $cid)
                    ->where('(type = ? OR type = ?)', 'post', 'post_draft')
                    ->limit(1)
            );
            if (!$existing) {
                clarity_member_json_response(['success' => false, 'message' => '文章不存在'], 404);
            }
            if ((int) $existing['authorId'] !== (int) $user->uid && !$canPublishDirect) {
                clarity_member_json_response(['success' => false, 'message' => '无权修改他人文章'], 403);
            }

            $wasPublished = (($existing['type'] ?? '') === 'post' && ($existing['status'] ?? '') === 'publish');

            $db->query(
                $db->update('table.contents')
                    ->rows([
                        'title' => $title,
                        'text' => $storedText,
                        'modified' => $now,
                        'type' => $targetType,
                        'status' => $targetStatus,
                        'allowComment' => $allowComment,
                    ])
                    ->where('cid = ?', $cid)
            );
        } else {
            $slug = clarity_member_unique_slug($db, $title);
            $insertData = [
                'title' => $title,
                'slug' => $slug,
                'created' => $now,
                'modified' => $now,
                'text' => $storedText,
                'order' => 0,
                'authorId' => (int) $user->uid,
                'template' => null,
                'type' => $targetType,
                'status' => $targetStatus,
                'password' => null,
                'commentsNum' => 0,
                'allowComment' => $allowComment,
                'allowPing' => '1',
                'allowFeed' => '1',
                'parent' => 0,
            ];
            $cid = (int) $db->query($db->insert('table.contents')->rows($insertData));
            if ($cid <= 0) {
                clarity_member_json_response(['success' => false, 'message' => '保存文章失败'], 500);
            }
        }

        $isPublished = ($targetType === 'post' && $targetStatus === 'publish');
        clarity_member_sync_relationships($db, $cid, $categoriesInput, $tagNames, $wasPublished, $isPublished);
        clarity_member_set_field($db, $cid, 'cover', $cover);
        clarity_member_set_field($db, $cid, 'summary', $summary);

        // Attach any uploaded images passed in attachmentIds owned by this user
        $attachIds = $request->getArray('attachments');
        if (!empty($attachIds)) {
            $attachIds = array_values(array_filter(array_map('intval', $attachIds), function ($id) {
                return $id > 0;
            }));
            if (!empty($attachIds)) {
                $db->query(
                    $db->update('table.contents')
                        ->rows(['parent' => $cid])
                        ->where('type = ?', 'attachment')
                        ->where('authorId = ?', (int) $user->uid)
                        ->where('parent = ?', 0)
                        ->where('cid IN ?', $attachIds)
                );
            }
        }

        $msg = '草稿已保存';
        if ($targetType === 'post') {
            $msg = $isPublished ? '文章已发布' : '投稿已提交，等待管理员审核';
        }

        clarity_member_json_response([
            'success' => true,
            'message' => $msg,
            'data' => [
                'cid' => $cid,
                'state' => $targetType === 'post_draft' ? 'draft' : ($isPublished ? 'publish' : 'waiting'),
            ],
        ]);
    } catch (\Throwable $e) {
        clarity_member_json_response(['success' => false, 'message' => '保存失败：' . $e->getMessage()], 500);
    }
}

function clarity_member_action_delete_post($user, $request): void
{
    if (!clarity_member_can_contribute($user)) {
        clarity_member_json_response(['success' => false, 'message' => '无权执行此操作'], 403);
    }

    $cid = (int) $request->get('cid', 0);
    if ($cid <= 0) {
        clarity_member_json_response(['success' => false, 'message' => '文章 ID 无效'], 400);
    }

    try {
        $db = \Typecho\Db::get();
        $row = $db->fetchRow(
            $db->select('cid', 'authorId', 'type', 'status')
                ->from('table.contents')
                ->where('cid = ?', $cid)
                ->where('(type = ? OR type = ?)', 'post', 'post_draft')
                ->limit(1)
        );
        if (!$row) {
            clarity_member_json_response(['success' => false, 'message' => '文章不存在'], 404);
        }
        if ((int) $row['authorId'] !== (int) $user->uid && !clarity_member_can_publish_directly($user)) {
            clarity_member_json_response(['success' => false, 'message' => '无权删除他人文章'], 403);
        }

        $wasPublished = (($row['type'] ?? '') === 'post' && ($row['status'] ?? '') === 'publish');
        if ($wasPublished) {
            $metas = $db->fetchAll(
                $db->select('mid')->from('table.relationships')->where('cid = ?', $cid)
            );
            foreach ($metas as $meta) {
                $db->query(
                    $db->update('table.metas')
                        ->expression('count', 'CASE WHEN count > 0 THEN count - 1 ELSE 0 END')
                        ->where('mid = ?', (int) $meta['mid'])
                );
            }
        }

        $db->query($db->delete('table.relationships')->where('cid = ?', $cid));
        $db->query($db->delete('table.fields')->where('cid = ?', $cid));
        $db->query($db->delete('table.comments')->where('cid = ?', $cid));
        $db->query($db->delete('table.contents')->where('cid = ?', $cid));

        clarity_member_json_response(['success' => true, 'message' => '文章已删除']);
    } catch (\Throwable $e) {
        clarity_member_json_response(['success' => false, 'message' => '删除失败'], 500);
    }
}

function clarity_member_action_upload_image($user, $request): void
{
    if (!clarity_member_can_contribute($user)) {
        clarity_member_json_response(['success' => false, 'message' => '仅贡献者及以上权限可上传图片'], 403);
    }

    $hourlyLimit = clarity_member_upload_hourly_limit();
    if (!clarity_member_rate_limit_check((int) $user->uid, 'upload', $hourlyLimit)) {
        clarity_member_json_response(['success' => false, 'message' => '上传频率已达每小时上限（' . $hourlyLimit . ' 张），请稍后再试'], 429);
    }

    if (empty($_FILES['file']) || !is_array($_FILES['file'])) {
        clarity_member_json_response(['success' => false, 'message' => '未检测到上传文件'], 400);
    }

    $file = $_FILES['file'];
    $errCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($errCode !== UPLOAD_ERR_OK) {
        clarity_member_json_response(['success' => false, 'message' => '文件上传失败（错误码：' . $errCode . '）'], 400);
    }

    $tmpPath = (string) ($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        clarity_member_json_response(['success' => false, 'message' => '非法上传请求'], 400);
    }

    $size = (int) ($file['size'] ?? 0);
    $maxBytes = clarity_member_upload_max_bytes();
    if ($size <= 0 || $size > $maxBytes) {
        $maxMb = (int) ceil($maxBytes / (1024 * 1024));
        clarity_member_json_response(['success' => false, 'message' => '图片大小需在 1B ~ ' . $maxMb . 'MB 之间'], 400);
    }

    // Strictly validate real image binary headers (blocks SVG/PHP/polyglots)
    $imgInfo = @getimagesize($tmpPath);
    if (!is_array($imgInfo) || empty($imgInfo[0]) || empty($imgInfo[1])) {
        clarity_member_json_response(['success' => false, 'message' => '仅支持有效的 JPG / PNG / GIF / WebP 图片'], 400);
    }

    $allowedMimeToExt = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];

    $detectedMime = (string) ($imgInfo['mime'] ?? '');
    if (function_exists('finfo_open')) {
        $finfo = @finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $finfoMime = (string) @finfo_file($finfo, $tmpPath);
            @finfo_close($finfo);
            if ($finfoMime !== '') {
                $detectedMime = $finfoMime;
            }
        }
    }

    if (!isset($allowedMimeToExt[$detectedMime])) {
        clarity_member_json_response(['success' => false, 'message' => '不支持的图片格式，仅允许 JPG / PNG / GIF / WebP'], 400);
    }
    $ext = $allowedMimeToExt[$detectedMime];

    $uploadRoot = defined('__TYPECHO_UPLOAD_ROOT_DIR__') ? __TYPECHO_UPLOAD_ROOT_DIR__ : __TYPECHO_ROOT_DIR__;
    $uploadSub = defined('__TYPECHO_UPLOAD_DIR__') ? __TYPECHO_UPLOAD_DIR__ : '/usr/uploads';
    $dateSub = '/' . date('Y') . '/' . date('m');
    $relDir = '/' . trim($uploadSub, '/') . $dateSub;
    $absDir = rtrim($uploadRoot, '\\/') . str_replace('/', DIRECTORY_SEPARATOR, $relDir);

    if (!clarity_fs_mkdir($absDir) || !is_writable($absDir)) {
        clarity_member_json_response(['success' => false, 'message' => '上传目录不可写，请检查服务器权限'], 500);
    }

    try {
        $rand = bin2hex(random_bytes(6));
    } catch (\Throwable $e) {
        $rand = substr(md5(uniqid('', true)), 0, 12);
    }
    $savedFileName = date('dHis') . '_' . $rand . '.' . $ext;
    $absTarget = $absDir . DIRECTORY_SEPARATOR . $savedFileName;
    $relPath = $relDir . '/' . $savedFileName;

    if (!@move_uploaded_file($tmpPath, $absTarget)) {
        clarity_member_json_response(['success' => false, 'message' => '保存图片文件失败'], 500);
    }
    @chmod($absTarget, 0644);

    $origName = basename((string) ($file['name'] ?? $savedFileName));
    $origName = (string) preg_replace('/[\x00-\x1F\x7F<>:"\/\\\\|?*]+/', '', $origName);
    if ($origName === '') {
        $origName = $savedFileName;
    }

    $parentCid = (int) $request->get('cid', 0);
    $options = \Typecho\Widget::widget('Widget_Options');
    $uploadBaseUrl = defined('__TYPECHO_UPLOAD_URL__') ? __TYPECHO_UPLOAD_URL__ : $options->siteUrl;
    $publicUrl = \Typecho\Common::url($relPath, $uploadBaseUrl);

    $attachmentCid = 0;
    try {
        $db = \Typecho\Db::get();
        if ($parentCid > 0) {
            $owner = $db->fetchRow(
                $db->select('authorId')->from('table.contents')->where('cid = ?', $parentCid)->limit(1)
            );
            if (!$owner || ((int) $owner['authorId'] !== (int) $user->uid && !clarity_member_can_publish_directly($user))) {
                $parentCid = 0;
            }
        }
        $now = time();
        $metaPayload = [
            'name' => $origName,
            'path' => $relPath,
            'size' => $size,
            'type' => $ext,
            'mime' => $detectedMime,
        ];
        $attachmentCid = (int) $db->query(
            $db->insert('table.contents')->rows([
                'title' => $origName,
                'slug' => clarity_member_unique_slug($db, pathinfo($savedFileName, PATHINFO_FILENAME)),
                'created' => $now,
                'modified' => $now,
                'text' => json_encode($metaPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'order' => 0,
                'authorId' => (int) $user->uid,
                'template' => null,
                'type' => 'attachment',
                'status' => 'publish',
                'password' => null,
                'commentsNum' => 0,
                'allowComment' => '1',
                'allowPing' => '0',
                'allowFeed' => '1',
                'parent' => $parentCid,
            ])
        );
    } catch (\Throwable $e) {
    }

    clarity_member_json_response([
        'success' => true,
        'message' => '上传成功',
        'data' => [
            'cid' => $attachmentCid,
            'name' => $origName,
            'url' => $publicUrl,
            'size' => $size,
        ],
    ]);
}

function clarity_member_action_update_profile($user, $request): void
{
    $screenName = trim((string) $request->get('screenName', ''));
    $mail = trim((string) $request->get('mail', ''));
    $url = trim((string) $request->get('url', ''));

    if ($screenName === '') {
        $screenName = (string) ($user->name ?? '');
    }
    if (mb_strlen($screenName, 'UTF-8') > 32) {
        clarity_member_json_response(['success' => false, 'message' => '昵称长度不能超过 32 个字符'], 400);
    }
    if (preg_match('/[<>"\'&]/', $screenName)) {
        clarity_member_json_response(['success' => false, 'message' => '昵称不能包含特殊 HTML 字符'], 400);
    }
    if ($mail === '' || !filter_var($mail, FILTER_VALIDATE_EMAIL)) {
        clarity_member_json_response(['success' => false, 'message' => '请输入有效的电子邮箱地址'], 400);
    }
    if ($url !== '') {
        $safeUrl = clarity_safe_url($url, '');
        if ($safeUrl === '' || !preg_match('#^https?://#i', $safeUrl)) {
            clarity_member_json_response(['success' => false, 'message' => '个人主页地址必须以 http:// 或 https:// 开头'], 400);
        }
        $url = $safeUrl;
    }

    try {
        $db = \Typecho\Db::get();
        $uid = (int) $user->uid;

        $dupName = $db->fetchRow(
            $db->select('uid')->from('table.users')->where('screenName = ?', $screenName)->where('uid != ?', $uid)->limit(1)
        );
        if ($dupName) {
            clarity_member_json_response(['success' => false, 'message' => '该昵称已被其他用户占用'], 400);
        }

        $dupMail = $db->fetchRow(
            $db->select('uid')->from('table.users')->where('mail = ?', $mail)->where('uid != ?', $uid)->limit(1)
        );
        if ($dupMail) {
            clarity_member_json_response(['success' => false, 'message' => '该电子邮箱已被其他用户占用'], 400);
        }

        $db->query(
            $db->update('table.users')
                ->rows([
                    'screenName' => $screenName,
                    'mail' => $mail,
                    'url' => $url,
                ])
                ->where('uid = ?', $uid)
        );

        clarity_member_json_response(['success' => true, 'message' => '个人资料已更新']);
    } catch (\Throwable $e) {
        clarity_member_json_response(['success' => false, 'message' => '更新资料失败'], 500);
    }
}

function clarity_member_action_update_password($user, $request): void
{
    $oldPassword = (string) $request->get('oldPassword', '');
    $newPassword = (string) $request->get('password', '');
    $confirm = (string) $request->get('confirm', '');

    if ($oldPassword === '') {
        clarity_member_json_response(['success' => false, 'message' => '请输入当前密码'], 400);
    }
    if (strlen($newPassword) < 6 || strlen($newPassword) > 72) {
        clarity_member_json_response(['success' => false, 'message' => '新密码长度需在 6 ~ 72 位之间'], 400);
    }
    if ($newPassword !== $confirm) {
        clarity_member_json_response(['success' => false, 'message' => '两次输入的新密码不一致'], 400);
    }

    try {
        $db = \Typecho\Db::get();
        $uid = (int) $user->uid;
        $row = $db->fetchRow(
            $db->select('password')->from('table.users')->where('uid = ?', $uid)->limit(1)
        );
        if (!$row || empty($row['password'])) {
            clarity_member_json_response(['success' => false, 'message' => '用户记录异常'], 404);
        }

        $hasher = class_exists('\\Utils\\PasswordHash')
            ? new \Utils\PasswordHash(8, true)
            : new \PasswordHash(8, true);

        $storedHash = (string) $row['password'];
        $verified = false;
        if (strpos($storedHash, '$P$') === 0 || strpos($storedHash, '$2') === 0) {
            $verified = $hasher->checkPassword($oldPassword, $storedHash);
        } else {
            $verified = hash_equals($storedHash, md5($oldPassword));
        }

        if (!$verified) {
            clarity_member_json_response(['success' => false, 'message' => '当前密码不正确'], 400);
        }

        $newHash = $hasher->hashPassword($newPassword);
        $db->query(
            $db->update('table.users')
                ->rows(['password' => $newHash])
                ->where('uid = ?', $uid)
        );

        clarity_member_json_response(['success' => true, 'message' => '密码已成功修改']);
    } catch (\Throwable $e) {
        clarity_member_json_response(['success' => false, 'message' => '修改密码失败'], 500);
    }
}


function clarity_member_action_save_moment($user, $request): void
{
    if (!clarity_member_enhancement_enabled()) {
        clarity_member_json_response(['success' => false, 'message' => '未启用 Enhancement 插件，无法发布瞬间'], 400);
    }
    if (!clarity_member_is_admin($user)) {
        clarity_member_json_response(['success' => false, 'message' => '仅管理员可发布瞬间'], 403);
    }

    $mid = (int) $request->get('mid', 0);
    $canManageAll = true;

    if (!clarity_member_rate_limit_check((int) $user->uid, 'moment', 30)) {
        clarity_member_json_response(['success' => false, 'message' => '发布过于频繁，请稍后再试'], 429);
    }

    $rawContent = trim((string) $request->get('content', ''));
    $tagsRaw = trim((string) $request->get('tags', ''));
    $statusRaw = strtolower(trim((string) $request->get('status', 'public')));
    $status = $statusRaw === 'private' ? 'private' : 'public';
    $locationAddress = trim((string) $request->get('location_address', ''));
    if (mb_strlen($locationAddress, 'UTF-8') > 255) {
        $locationAddress = mb_substr($locationAddress, 0, 255, 'UTF-8');
    }

    if (mb_strlen($rawContent, 'UTF-8') > 5000) {
        clarity_member_json_response(['success' => false, 'message' => '瞬间内容不能超过 5000 个字符'], 400);
    }

    // Parse attached media URLs
    $mediaUrls = $request->getArray('media');
    if (empty($mediaUrls)) {
        $mediaJsonRaw = trim((string) $request->get('media_json', ''));
        if ($mediaJsonRaw !== '') {
            $decoded = json_decode($mediaJsonRaw, true);
            if (is_array($decoded)) {
                $mediaUrls = $decoded;
            }
        }
    }

    $mediaItems = [];
    $seenUrls = [];
    foreach ($mediaUrls as $m) {
        $url = '';
        $type = 'PHOTO';
        if (is_array($m)) {
            $url = trim((string) ($m['url'] ?? ''));
            $t = strtoupper(trim((string) ($m['type'] ?? 'PHOTO')));
            if (in_array($t, ['PHOTO', 'VIDEO', 'AUDIO'], true)) {
                $type = $t;
            }
        } else {
            $url = trim((string) $m);
        }
        $safeUrl = clarity_safe_url($url, '');
        if ($safeUrl === '' || isset($seenUrls[$safeUrl])) {
            continue;
        }
        $seenUrls[$safeUrl] = true;
        $path = parse_url($safeUrl, PHP_URL_PATH);
        $ext = is_string($path) ? strtolower(pathinfo($path, PATHINFO_EXTENSION)) : '';
        if ($type === 'PHOTO' && in_array($ext, ['mp4', 'webm', 'ogg', 'm4v', 'mov'], true)) {
            $type = 'VIDEO';
        }
        $mediaItems[] = [
            'type' => $type,
            'url' => $safeUrl,
        ];
        if (count($mediaItems) >= 9) {
            break;
        }
    }

    // Extract Markdown images from content if no explicit media list was passed
    if (empty($mediaItems) && $rawContent !== '' && class_exists('Enhancement_Plugin') && method_exists('Enhancement_Plugin', 'extractMediaFromContent')) {
        $cleaned = $rawContent;
        $extracted = Enhancement_Plugin::extractMediaFromContent($rawContent, $cleaned);
        if (is_array($extracted) && !empty($extracted)) {
            foreach ($extracted as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $safeUrl = clarity_safe_url((string) ($item['url'] ?? ''), '');
                if ($safeUrl === '' || isset($seenUrls[$safeUrl])) {
                    continue;
                }
                $seenUrls[$safeUrl] = true;
                $mediaItems[] = [
                    'type' => strtoupper((string) ($item['type'] ?? 'PHOTO')),
                    'url' => $safeUrl,
                ];
                if (count($mediaItems) >= 9) {
                    break;
                }
            }
            $rawContent = trim((string) $cleaned);
        }
    }

    if ($rawContent === '' && empty($mediaItems)) {
        clarity_member_json_response(['success' => false, 'message' => '请输入瞬间内容或至少上传一张图片'], 400);
    }

    // Sanitize content to prevent stored XSS
    if ($rawContent === '' && !empty($mediaItems)) {
        $storedContent = '';
    } elseif ($canManageAll) {
        $storedContent = clarity_sanitize_rich_html($rawContent);
    } else {
        $storedContent = nl2br(htmlspecialchars($rawContent, ENT_QUOTES, 'UTF-8'), false);
    }

    // Normalize tags as comma-separated string (compatible with Enhancement & clarity_moments_parse_tags)
    $tagParts = $tagsRaw !== '' ? (preg_split('/[,，\s]+/u', $tagsRaw) ?: []) : [];
    $cleanTags = [];
    foreach ($tagParts as $tag) {
        $tag = ltrim(trim((string) $tag), '#');
        if ($tag !== '') {
            $cleanTags[] = mb_substr($tag, 0, 30, 'UTF-8');
        }
    }
    $cleanTags = array_slice(array_values(array_unique($cleanTags)), 0, 10);
    $tagsStr = implode(',', $cleanTags);

    $mediaJson = !empty($mediaItems) ? json_encode($mediaItems, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;

    try {
        if (class_exists('Enhancement_Plugin') && method_exists('Enhancement_Plugin', 'ensureMomentsTable')) {
            Enhancement_Plugin::ensureMomentsTable();
        }
        $db = \Typecho\Db::get();

        $payload = [
            'content' => $storedContent,
            'tags' => $tagsStr,
            'media' => $mediaJson,
            'status' => $status,
            'location_address' => $locationAddress !== '' ? $locationAddress : null,
        ];

        if ($mid > 0) {
            $exists = $db->fetchRow(
                $db->select('mid')->from('table.moments')->where('mid = ?', $mid)->limit(1)
            );
            if (!$exists) {
                clarity_member_json_response(['success' => false, 'message' => '瞬间不存在'], 404);
            }
            $db->query($db->update('table.moments')->rows($payload)->where('mid = ?', $mid));
            clarity_member_json_response([
                'success' => true,
                'message' => '瞬间已更新',
                'data' => ['mid' => $mid],
            ]);
        } else {
            $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
            if (class_exists('Enhancement_Plugin') && method_exists('Enhancement_Plugin', 'detectMomentSourceByUserAgent')) {
                $source = Enhancement_Plugin::detectMomentSourceByUserAgent($ua);
            } else {
                $source = preg_match('/mobile|android|iphone|ipad|ipod|windows phone|mobi/i', $ua) ? 'mobile' : 'web';
            }
            $payload['source'] = $source;
            $payload['latitude'] = null;
            $payload['longitude'] = null;
            $payload['created'] = time();

            $newMid = (int) $db->query($db->insert('table.moments')->rows($payload));
            clarity_member_json_response([
                'success' => true,
                'message' => '瞬间已发布',
                'data' => ['mid' => $newMid],
            ]);
        }
    } catch (\Throwable $e) {
        clarity_member_json_response(['success' => false, 'message' => '保存瞬间失败：' . $e->getMessage()], 500);
    }
}

function clarity_member_action_delete_moment($user, $request): void
{
    if (!clarity_member_enhancement_enabled()) {
        clarity_member_json_response(['success' => false, 'message' => '未启用 Enhancement 插件'], 400);
    }
    if (!clarity_member_is_admin($user)) {
        clarity_member_json_response(['success' => false, 'message' => '仅管理员可删除瞬间'], 403);
    }

    $mid = (int) $request->get('mid', 0);
    if ($mid <= 0) {
        clarity_member_json_response(['success' => false, 'message' => '瞬间 ID 无效'], 400);
    }

    try {
        $db = \Typecho\Db::get();
        if (clarity_moments_interactive()) {
            Enhancement_MomentsHelper::ensureTable();
        }
        $db->query($db->delete('table.moments')->where('mid = ?', $mid));
        if (clarity_moments_interactive()) {
            try {
                $db->query($db->delete('table.moments_comments')->where('mid = ?', $mid));
            } catch (\Throwable $e) {
                // The moment is already deleted. Orphaned mappings cannot match without its creation time.
                error_log('Clarity: failed to remove comment mappings for moment ' . $mid);
            }
        }
        clarity_member_json_response(['success' => true, 'message' => '瞬间已删除']);
    } catch (\Throwable $e) {
        clarity_member_json_response(['success' => false, 'message' => '删除瞬间失败'], 500);
    }
}
