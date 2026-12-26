<?php
if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

function clarity_friends_plugin_available(): bool
{
    static $available = null;
    if ($available === null) {
        $available = clarity_member_enhancement_enabled()
            && class_exists('Enhancement_Plugin')
            && method_exists('Enhancement_Plugin', 'friendPosts');
    }
    return $available;
}

function clarity_friends_links_url(): string
{
    static $url = null;
    if ($url !== null) {
        return $url;
    }

    $url = '';
    try {
        $pages = \Typecho\Widget::widget('Widget_Contents_Page_List@clarityFriendsLinks');
        while ($pages->next()) {
            if ($pages->template === 'page-links.php') {
                $url = (string) $pages->permalink;
                break;
            }
            if ($url === '' && $pages->slug === 'links') {
                $url = (string) $pages->permalink;
            }
        }
    } catch (\Throwable $e) {
        $url = '';
    }

    return $url !== '' ? clarity_safe_url($url, '') : '';
}

function clarity_friends_banner_url(string $url, string $siteUrl): string
{
    $url = trim(html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    if ($url === '' || preg_match('/[\x00-\x1f\x7f\\\\]/', $url)) {
        return '';
    }
    $site = parse_url($siteUrl);
    if (strpos($url, '//') === 0) {
        $url = ($site['scheme'] ?? 'https') . ':' . $url;
    } elseif (strpos($url, '/') === 0 && !empty($site['scheme']) && !empty($site['host'])) {
        $url = $site['scheme'] . '://' . $site['host'] . (isset($site['port']) ? ':' . $site['port'] : '') . $url;
    } elseif (!preg_match('~^[a-z][a-z0-9+.-]*:~i', $url)) {
        $url = \Typecho\Common::url($url, $siteUrl);
    }
    return preg_match('~^https?://~i', $url) && parse_url($url, PHP_URL_HOST) ? $url : '';
}

function clarity_friends_normalize_item(array $item): array
{
    $friend = isset($item['friend']) && is_array($item['friend']) ? $item['friend'] : [];
    $url = clarity_safe_url((string) ($item['url'] ?? ''), '#');
    $authorUrl = clarity_safe_url((string) ($friend['url'] ?? ''), '');
    if ($authorUrl === '') {
        $authorUrl = $url;
    }
    $authorLogo = clarity_safe_url((string) ($friend['image'] ?? ''), '');

    $author = trim((string) ($friend['name'] ?? ''));
    if ($author === '') {
        $author = trim((string) ($item['author'] ?? ''));
    }
    if ($author === '') {
        $host = parse_url($authorUrl !== '#' ? $authorUrl : $url, PHP_URL_HOST);
        $author = is_string($host) && $host !== '' ? $host : '友链';
    }

    $published = isset($item['published']) ? max(0, (int) $item['published']) : 0;
    $datetime = '';
    $dateCard = '';
    $dateList = '';
    if ($published > 0) {
        $dateObj = new \Typecho\Date($published);
        $datetime = $dateObj->format('c');
        $dateCard = $dateObj->format('m-d');
        $dateList = $dateObj->format('Y-m-d');
    }

    return [
        'title' => trim((string) ($item['title'] ?? '')),
        'url' => $url,
        'summary' => trim((string) ($item['summary'] ?? '')),
        'published' => $published,
        'datetime' => $datetime,
        'dateCard' => $dateCard,
        'dateList' => $dateList,
        'author' => $author,
        'authorUrl' => $authorUrl,
        'authorLogo' => $authorLogo,
    ];
}

function clarity_friends_format_updated(int $timestamp): array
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
        $label = $exact;
    }

    return ['label' => $label, 'exact' => $exact];
}

function clarity_friends_query(int $pageSize = 30, int $page = 1, bool $withStats = false): array
{
    $pageSize = max(1, min(100, $pageSize));
    $page = max(1, $page);

    $empty = [
        'available' => false,
        'enabled' => false,
        'items' => [],
        'total' => 0,
        'page' => $page,
        'pageSize' => $pageSize,
        'pages' => 1,
        'hasNext' => false,
        'nextPage' => null,
        'updated' => 0,
        'linkCount' => 0,
        'error' => '',
    ];

    if (!clarity_friends_plugin_available()) {
        return $empty;
    }

    $empty['available'] = true;

    try {
        $raw = Enhancement_Plugin::friendPosts($pageSize, $page);
    } catch (\Throwable $e) {
        $empty['enabled'] = true;
        $empty['error'] = '朋友文章暂时无法读取。';
        return $empty;
    }

    if (!is_array($raw)) {
        return $empty;
    }

    $enabled = !empty($raw['enabled']);
    $items = [];
    if ($enabled && !empty($raw['items']) && is_array($raw['items'])) {
        foreach ($raw['items'] as $row) {
            if (!is_array($row)) {
                continue;
            }
            $normalized = clarity_friends_normalize_item($row);
            if ($normalized['title'] === '' || $normalized['url'] === '#') {
                continue;
            }
            $items[] = $normalized;
        }
    }

    $total = isset($raw['total']) ? max(0, (int) $raw['total']) : count($items);
    $currentPage = isset($raw['page']) ? max(1, (int) $raw['page']) : $page;
    $totalPages = isset($raw['pages']) ? max(1, (int) $raw['pages']) : 1;
    $updated = isset($raw['updated']) ? max(0, (int) $raw['updated']) : 0;
    $hasNext = $enabled && $currentPage < $totalPages;
    $linkCount = 0;

    if ($withStats && $enabled && class_exists('Enhancement_FriendPostsHelper') && method_exists('Enhancement_FriendPostsHelper', 'status')) {
        try {
            $status = Enhancement_FriendPostsHelper::status();
            if (is_array($status)) {
                if (isset($status['feeds']) && is_array($status['feeds'])) {
                    $linkCount = count($status['feeds']);
                }
                if (isset($status['updated'])) {
                    $updated = max($updated, (int) $status['updated']);
                }
            }
        } catch (\Throwable $e) {
        }
    }

    return [
        'available' => true,
        'enabled' => $enabled,
        'items' => $items,
        'total' => $total,
        'page' => $currentPage,
        'pageSize' => isset($raw['pageSize']) ? max(1, (int) $raw['pageSize']) : $pageSize,
        'pages' => $totalPages,
        'hasNext' => $hasNext,
        'nextPage' => $hasNext ? ($currentPage + 1) : null,
        'updated' => $updated,
        'linkCount' => $linkCount,
        'error' => isset($raw['error']) ? trim((string) $raw['error']) : '',
    ];
}

function clarity_friends_send_json(array $payload, int $status = 200): void
{
    if (function_exists('http_response_code')) {
        http_response_code($status);
    }
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo clarity_json_for_script($payload);
    exit;
}
