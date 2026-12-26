<?php
if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

function clarity_moments_base_url(): string
{
    static $url = null;
    if ($url === null) {
        $url = (string) \Typecho\Widget::widget('Widget_Options')->siteUrl;
        foreach (clarity_all_pages() as $page) {
            if (($page['status'] ?? '') !== 'publish') {
                continue;
            }
            if (($page['template'] ?? '') === 'page-moments.php') {
                $url = (string) ($page['permalink'] ?? $url);
                break;
            }
            if (($page['slug'] ?? '') === 'moments') {
                $url = (string) ($page['permalink'] ?? $url);
            }
        }
    }
    return $url;
}

function clarity_moments_interactive(): bool
{
    static $enabled = null;
    if ($enabled === null) {
        $enabled = clarity_member_enhancement_enabled() && class_exists('Enhancement_Plugin')
            && method_exists('Enhancement_MomentsHelper', 'publicSelect');
    }
    return $enabled;
}

function clarity_moments_select(...$fields)
{
    if (clarity_moments_interactive()) {
        return Enhancement_MomentsHelper::publicSelect(...$fields);
    }
    // Keep older installations of Enhancement readable during a rolling upgrade.
    return \Typecho\Db::get()->select(...$fields)->from('table.moments')
        ->where('status = ? OR status IS NULL OR status = ?', 'public', '');
}

function clarity_moments_parse_tags($raw): array
{
    if (clarity_moments_interactive() && method_exists('Enhancement_MomentsHelper', 'parseTags')) {
        return Enhancement_MomentsHelper::parseTags($raw);
    }
    if (!is_array($raw)) {
        $decoded = json_decode((string) $raw, true);
        $raw = is_array($decoded) ? $decoded : explode(',', (string) $raw);
    }
    $tags = [];
    foreach ($raw as $tag) {
        if (is_scalar($tag) && trim((string) $tag) !== '') {
            $tags[] = trim((string) $tag);
        }
    }
    return array_values(array_unique($tags));
}

function clarity_moment_media_url(string $url, string $siteUrl): string
{
    $url = trim(html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    if ($url === '' || preg_match('/[\x00-\x1f\x7f\\\\]/', $url)) {
        return '';
    }
    $site = parse_url($siteUrl);
    if (strpos($url, '//') === 0) {
        $url = ($site['scheme'] ?? 'https') . ':' . $url;
    } elseif (strpos($url, '/') === 0) {
        $url = $site['scheme'] . '://' . $site['host'] . (isset($site['port']) ? ':' . $site['port'] : '') . $url;
    } elseif (!preg_match('~^[a-z][a-z0-9+.-]*:~i', $url)) {
        $url = \Typecho\Common::url($url, $siteUrl);
    }
    return preg_match('~^https?://~i', $url) && parse_url($url, PHP_URL_HOST) ? $url : '';
}

function clarity_moments_parse_media($raw, string $siteUrl): array
{
    $decoded = is_array($raw) ? $raw : json_decode((string) $raw, true);
    if (!is_array($decoded)) {
        return [];
    }
    $items = [];
    foreach (isset($decoded['url']) ? [$decoded] : $decoded as $item) {
        if (is_string($item)) {
            $item = ['url' => $item];
        }
        if (!is_string($item['url'] ?? null)) {
            continue;
        }
        $url = clarity_moment_media_url($item['url'], $siteUrl);
        if ($url === '') {
            continue;
        }
        $type = $item['type'] ?? $item['mime'] ?? '';
        $type = is_string($type) ? strtoupper(explode('/', $type)[0]) : '';
        if (!in_array($type, ['PHOTO', 'IMAGE', 'VIDEO', 'AUDIO'], true)) {
            $ext = strtolower(pathinfo((string) parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));
            $type = in_array($ext, ['mp4', 'webm', 'm4v', 'mov'], true) ? 'VIDEO'
                : (in_array($ext, ['mp3', 'wav', 'm4a', 'ogg'], true) ? 'AUDIO' : 'PHOTO');
        }
        $items[] = [
            'url' => $url,
            'type' => $type === 'IMAGE' ? 'PHOTO' : $type,
            'alt' => is_string($item['alt'] ?? null) ? $item['alt'] : '瞬间图片',
        ];
    }
    return $items;
}

function clarity_moments_normalize_db_row(array $row, string $baseUrl, string $siteUrl): array
{
    $mid = (int) $row['mid'];
    $created = is_numeric($row['created']) ? (int) $row['created'] : (int) strtotime((string) $row['created']);
    $address = trim((string) ($row['location_address'] ?? ''));
    $latitude = trim((string) ($row['latitude'] ?? ''));
    $longitude = trim((string) ($row['longitude'] ?? ''));
    $source = strtolower(trim((string) ($row['source'] ?? 'web')));
    return [
        'mid' => $mid,
        'id' => 'moment-' . $mid,
        'content' => (string) $row['content'],
        'created' => $created,
        'time' => (new \Typecho\Date($created))->format('Y-m-d H:i'),
        'tags' => clarity_moments_parse_tags($row['tags'] ?? ''),
        'media' => clarity_moments_parse_media($row['media'] ?? '', $siteUrl),
        'status' => ($row['status'] ?? '') === 'private' ? 'private' : 'public',
        'location' => $address !== '' ? $address : ($latitude !== '' && $longitude !== '' ? "$latitude,$longitude" : ''),
        'location_address' => $address,
        'latitude' => $latitude,
        'longitude' => $longitude,
        'source' => in_array($source, ['web', 'mobile', 'api', 'qq', 'weixin'], true) ? $source : 'web',
        'likes' => (int) ($row['likes'] ?? 0),
        'url' => clarity_member_append_query($baseUrl, ['moment' => $mid]),
    ];
}

function clarity_moments_json(string $baseUrl): array
{
    $items = [];
    $siteUrl = (string) \Typecho\Widget::widget('Widget_Options')->siteUrl;
    foreach (clarity_json_option('moments_data') as $i => $item) {
        if (!is_array($item) || !in_array(strtolower(trim((string) ($item['status'] ?? 'public'))), ['', 'public'], true)) {
            continue;
        }
        $id = (string) ($item['id'] ?? $item['name'] ?? $item['slug'] ?? 'moment-' . $i);
        $item['id'] = $id;
        $item['url'] = clarity_member_append_query($baseUrl, ['moment' => $id]);
        $item['tags'] = clarity_moments_parse_tags($item['tags'] ?? []);
        $item['media'] = clarity_moments_parse_media($item['media'] ?? [], $siteUrl);
        $time = trim((string) ($item['time'] ?? ''));
        $timestamp = strtotime($time);
        $item['created'] = $timestamp === false ? 0 : $timestamp - \Typecho\Date::$timezoneOffset + \Typecho\Date::$serverTimezoneOffset;
        $items[$id] = $item;
    }
    return $items;
}

function clarity_moments_rows($query, string $baseUrl): array
{
    $siteUrl = (string) \Typecho\Widget::widget('Widget_Options')->siteUrl;
    $rows = \Typecho\Db::get()->fetchAll($query->order('mid', \Typecho\Db::SORT_DESC));
    return array_map(static function ($row) use ($baseUrl, $siteUrl) {
        return clarity_moments_normalize_db_row($row, $baseUrl, $siteUrl);
    }, $rows);
}

function clarity_moments_items(int $limit = 0, string $baseUrl = ''): array
{
    $baseUrl = $baseUrl ?: clarity_moments_base_url();
    if (!clarity_member_enhancement_enabled()) {
        return array_slice(clarity_moments_json($baseUrl), 0, $limit > 0 ? $limit : null);
    }
    try {
        $query = clarity_moments_select();
        if ($limit > 0) {
            $query->limit($limit);
        }
        return clarity_moments_rows($query, $baseUrl);
    } catch (\Throwable $e) {
        return [];
    }
}

function clarity_moments_query(int $page, int $pageSize, string $tagFilter = '', string $detail = '', string $baseUrl = ''): array
{
    $baseUrl = $baseUrl ?: clarity_moments_base_url();
    $plugin = clarity_member_enhancement_enabled();
    $json = $plugin ? [] : clarity_moments_json($baseUrl);
    if ($detail !== '') {
        if ($plugin) {
            $items = ctype_digit($detail) && (int) $detail > 0
                ? clarity_moments_rows(clarity_moments_select()->where('mid = ?', (int) $detail), $baseUrl) : [];
        } else {
            $items = isset($json[$detail]) ? [$json[$detail]] : [];
        }
        return ['items' => $items, 'totalPages' => 1];
    }

    // Tags may be CSV or JSON. Load bodies and attachments only for this page.
    $meta = $plugin ? \Typecho\Db::get()->fetchAll(clarity_moments_select('mid', 'tags')
        ->order('mid', \Typecho\Db::SORT_DESC)) : $json;
    $counts = [];
    $ids = [];
    foreach ($meta as $key => $row) {
        $tags = clarity_moments_parse_tags($row['tags'] ?? '');
        foreach ($tags as $tag) {
            $counts[$tag] = ($counts[$tag] ?? 0) + 1;
        }
        if ($tagFilter === '' || in_array($tagFilter, $tags, true)) {
            $ids[] = $plugin ? (int) $row['mid'] : $key;
        }
    }
    $pageSize = max(1, min(100, $pageSize));
    $pages = max(1, (int) ceil(count($ids) / $pageSize));
    $page = min($pages, max(1, $page));
    $slice = array_slice($ids, ($page - 1) * $pageSize, $pageSize);
    $items = [];
    if ($slice) {
        $items = $plugin ? clarity_moments_rows(clarity_moments_select()->where('mid IN ?', $slice), $baseUrl)
            : array_values(array_intersect_key($json, array_flip($slice)));
    }
    return [
        'items' => $items, 'tags' => $counts, 'all' => count($meta),
        'total' => count($ids), 'totalPages' => $pages, 'currentPage' => $page,
    ];
}

function clarity_moment_plain_summary(string $rawHtml, bool $hasMedia, string $momentsTitle, string $noTextConfig = ''): string
{
    $text = '';
    if ($rawHtml !== '') {
        // Strip inline .tag spans if present, then strip all HTML tags safely
        $withoutTags = (string) preg_replace('#<([a-z0-9]+)\b[^>]*class=["\'][^"\']*\btag\b[^"\']*["\'][^>]*>.*?</\1>#is', '', $rawHtml);
        $text = clarity_decode_text($withoutTags);
        if (!$hasMedia && preg_match('/<(?:img|video|audio|iframe|source)\b[^>]*\bsrc\s*=|<figure\b[^>]*data-content-type=["\'](?:image|video)["\']/i', $rawHtml)) {
            $hasMedia = true;
        }
    }

    if ($text !== '') {
        return $text;
    }
    if ($hasMedia) {
        $noTextConfig = trim($noTextConfig);
        return $noTextConfig !== '' ? $noTextConfig : ('此' . $momentsTitle . '无文字，请点击查看。');
    }
    return '';
}

/** Only carry known formatting and safe links from plugin/API submissions into HTML and RSS. */
function clarity_moment_html(string $text): string
{
    $text = trim($text);
    if ($text === '') {
        return '';
    }
    $escape = static function ($value) {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    };
    if (!class_exists('DOMDocument')) {
        return nl2br($escape(strip_tags($text)), false);
    }
    if (!preg_match('~</?[a-z][^>]*>~i', $text)) {
        $text = \Utils\Markdown::convert($text);
    }

    $doc = new DOMDocument();
    $doc->loadHTML('<!doctype html><meta charset="UTF-8"><body>' . $text . '</body>',
        LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
    $allowed = explode(' ', 'p br hr strong b em i a img h1 h2 h3 h4 h5 h6 ul ol li blockquote code pre del s mark');
    $render = static function ($node) use (&$render, $escape, $allowed) {
        if ($node instanceof DOMText) {
            return $escape($node->nodeValue);
        }
        if (!$node instanceof DOMElement) {
            return '';
        }
        $name = strtolower($node->tagName);
        if (in_array($name, ['script', 'style', 'iframe', 'object', 'form', 'svg', 'math', 'template'], true)
            || in_array('tag', explode(' ', $node->getAttribute('class')), true)) {
            return '';
        }
        $html = '';
        foreach ($node->childNodes as $child) {
            $html .= $render($child);
        }
        if ($name === 'a') {
            $href = clarity_safe_url($node->getAttribute('href'));
            return $href === '' ? $html : '<a href="' . $escape($href) . '" rel="noopener noreferrer">' . $html . '</a>';
        }
        if ($name === 'img') {
            $src = clarity_moment_media_url($node->getAttribute('src'), \Typecho\Widget::widget('Widget_Options')->siteUrl);
            return $src === '' ? '' : '<img loading="lazy" src="' . $escape($src) . '" alt="' . $escape($node->getAttribute('alt')) . '">';
        }
        if (!in_array($name, $allowed, true)) {
            return $html;
        }
        return in_array($name, ['br', 'hr'], true) ? "<$name>" : "<$name>$html</$name>";
    };
    return $render($doc->getElementsByTagName('body')->item(0));
}

function clarity_moments_feed($archive, string $title, string $feedUrl): void
{
    $base = (string) $archive->permalink;
    $feed = new \Typecho\Feed(\Typecho\Common::VERSION, \Typecho\Feed::RSS2, 'UTF-8', 'zh-CN');
    $feed->setTitle($title . ' - ' . \Typecho\Widget::widget('Widget_Options')->title);
    $feed->setSubTitle($title);
    $feed->setBaseUrl(htmlspecialchars($base, ENT_QUOTES, 'UTF-8'));
    $feed->setFeedUrl(htmlspecialchars($feedUrl, ENT_QUOTES, 'UTF-8'));
    foreach (clarity_moments_items(20, $base) as $item) {
        $html = clarity_moment_html((string) ($item['content'] ?? ''));
        $summary = clarity_moment_plain_summary($html, !empty($item['media']), $title);
        foreach ($item['media'] as $media) {
            $src = htmlspecialchars($media['url'], ENT_QUOTES, 'UTF-8');
            $html .= $media['type'] === 'PHOTO' ? '<p><img src="' . $src . '" alt="瞬间图片"></p>'
                : '<p><a href="' . $src . '">' . ($media['type'] === 'VIDEO' ? '视频' : '音频') . '</a></p>';
        }
        $feed->addItem([
            'title' => \Typecho\Common::subStr($summary, 0, 48, '…') ?: $title,
            'date' => $item['created'],
            'link' => htmlspecialchars($item['url'], ENT_QUOTES, 'UTF-8'),
            'author' => $archive->author,
            'excerpt' => str_replace(']]>', ']]&gt;', $summary),
            'content' => $html,
        ]);
    }
    $archive->response->throwContent((string) $feed, 'application/rss+xml');
}

function clarity_moment_like($archive, string $token): void
{
    $archive->response->setHeader('Cache-Control', 'private, no-store');
    if (!$archive->request->isPost() || !hash_equals($token, (string) $archive->request->getHeader('X-Moment-Token'))) {
        $archive->response->setStatus(403)->throwJson(['success' => false]);
    }
    $likes = clarity_moments_interactive()
        ? Enhancement_MomentsHelper::likePublic($archive->request->get('moment_like')) : null;
    if ($likes === null) {
        $archive->response->setStatus(404)->throwJson(['success' => false]);
    }
    $archive->response->throwJson(['success' => true, 'likes' => $likes]);
}
