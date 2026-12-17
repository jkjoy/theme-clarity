<?php
if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

function clarity_moments_base_url(): string
{
    static $memo = null;
    if ($memo !== null) {
        return $memo;
    }

    $options = \Typecho\Widget::widget('Widget_Options');
    $indexBase = $options->index ?? '';
    $templates = ['moments', 'page-moments', 'page-moments.php', 'moments.php'];
    $normalizeUrl = function (string $url) use ($options): string {
        $url = trim($url);
        if ($url === '') {
            return $options->siteUrl;
        }
        if (preg_match('#^https?:/[^/]#i', $url)) {
            $url = (string) preg_replace('#^(https?):/#i', '$1://', $url, 1);
        }
        if (preg_match('#^https?://#i', $url) || strpos($url, '//') === 0) {
            return $url;
        }
        return \Typecho\Common::url($url, $options->siteUrl);
    };

    try {
        $db = \Typecho\Db::get();
        $select = $db->select()
            ->from('table.contents')
            ->where('table.contents.type = ?', 'page')
            ->where('table.contents.status = ?', 'publish');

        $templateConditions = [];
        $templateParams = [];
        foreach ($templates as $template) {
            $templateConditions[] = 'table.contents.template = ?';
            $templateParams[] = $template;
        }
        if (!empty($templateConditions)) {
            $select->where('(' . implode(' OR ', $templateConditions) . ')', ...$templateParams);
        }

        $row = $db->fetchRow(
            $select
                ->order('table.contents.created', \Typecho\Db::SORT_DESC)
                ->limit(1)
        );

        if (!$row) {
            $row = $db->fetchRow(
                $db->select()
                    ->from('table.contents')
                    ->where('table.contents.type = ?', 'page')
                    ->where('table.contents.status = ?', 'publish')
                    ->where('table.contents.slug = ?', 'moments')
                    ->order('table.contents.created', \Typecho\Db::SORT_DESC)
                    ->limit(1)
            );
        }

        if ($row) {
            $url = \Typecho\Router::url('page', $row, $indexBase);
            $memo = $normalizeUrl($url);
            return $memo;
        }
    } catch (\Throwable $e) {
    }

    $memo = (string) $options->siteUrl;
    return $memo;
}

function clarity_moments_parse_tags($raw): array
{
    if (is_array($raw)) {
        $tags = [];
        foreach ($raw as $tag) {
            $tag = trim((string) $tag);
            if ($tag !== '') {
                $tags[] = $tag;
            }
        }
        return array_values(array_unique($tags));
    }

    $raw = trim((string) $raw);
    if ($raw === '') {
        return [];
    }

    $decoded = json_decode($raw, true);
    if (is_array($decoded)) {
        $tags = [];
        foreach ($decoded as $tag) {
            $tag = trim((string) $tag);
            if ($tag !== '') {
                $tags[] = $tag;
            }
        }
        return array_values(array_unique($tags));
    }

    $parts = preg_split('/\s*,\s*/', $raw);
    $tags = [];
    if (is_array($parts)) {
        foreach ($parts as $tag) {
            $tag = trim((string) $tag);
            if ($tag !== '') {
                $tags[] = $tag;
            }
        }
    }
    return array_values(array_unique($tags));
}

function clarity_moments_parse_media($raw, string $siteUrl): array
{
    if (is_array($raw)) {
        $decoded = $raw;
    } else {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }
    }

    if (!array_key_exists(0, $decoded)) {
        $decoded = [$decoded];
    }

    $items = [];
    foreach ($decoded as $item) {
        if (!is_array($item)) {
            continue;
        }
        $url = $item['url'] ?? '';
        $url = is_string($url) ? trim($url) : '';
        if ($url === '') {
            continue;
        }
        if (!preg_match('#^(https?:)?//#i', $url) && strpos($url, '/') !== 0 && strpos($url, ':') === false) {
            $url = \Typecho\Common::url($url, $siteUrl);
        }
        $safeUrl = clarity_safe_url($url, '');
        if ($safeUrl === '') {
            continue;
        }
        $item['url'] = $safeUrl;
        $items[] = $item;
    }

    return $items;
}

function clarity_moments_normalize_db_row(array $row, string $baseUrl, string $siteUrl, int $pageNumber = 1): array
{
    $mid = (int) ($row['mid'] ?? 0);
    $id = $mid > 0 ? 'moment-' . $mid : '';
    $created = $row['created'] ?? 0;
    if (is_numeric($created)) {
        $timestamp = (int) $created;
    } else {
        $parsed = strtotime((string) $created);
        $timestamp = $parsed ? $parsed : 0;
    }
    $time = $timestamp > 0 ? date('Y-m-d H:i', $timestamp) : '';
    $baseSep = strpos($baseUrl, '?') === false ? '?' : '&';
    $pageParam = $pageNumber > 1 ? ($baseSep . 'page=' . $pageNumber) : '';
    $statusRaw = strtolower(trim((string) ($row['status'] ?? 'public')));
    $status = $statusRaw === 'private' ? 'private' : 'public';
    $locationAddress = trim((string) ($row['location_address'] ?? ''));
    $latitude = trim((string) ($row['latitude'] ?? ''));
    $longitude = trim((string) ($row['longitude'] ?? ''));
    $location = $locationAddress;
    if ($location === '' && $latitude !== '' && $longitude !== '') {
        $location = $latitude . ',' . $longitude;
    }
    $sourceRaw = strtolower(trim((string) ($row['source'] ?? 'web')));
    $source = in_array($sourceRaw, ['web', 'mobile', 'api'], true) ? $sourceRaw : 'web';

    return [
        'id' => $id,
        'content' => (string) ($row['content'] ?? ''),
        'time' => $time,
        'tags' => clarity_moments_parse_tags($row['tags'] ?? ''),
        'media' => clarity_moments_parse_media($row['media'] ?? '', $siteUrl),
        'status' => $status,
        'location' => $location,
        'location_address' => $locationAddress,
        'latitude' => $latitude,
        'longitude' => $longitude,
        'source' => $source,
        'url' => $id !== '' ? ($baseUrl . $pageParam . '#' . $id) : ($baseUrl . $pageParam),
    ];
}

function clarity_moments_items(int $limit = 0): array
{
    $options = \Typecho\Widget::widget('Widget_Options');
    if (isset($options->plugins['activated']['Enhancement'])) {
        try {
            $db = \Typecho\Db::get();
            $sql = $db->select()->from('table.moments')->order('table.moments.mid', \Typecho\Db::SORT_DESC);
            if ($limit > 0) {
                $sql = $sql->limit($limit);
            }
            $rows = $db->fetchAll($sql);
            $items = [];
            $baseUrl = clarity_moments_base_url();
            $pageSize = (int) clarity_opt('moments_page_size', '20');
            if ($pageSize <= 0) {
                $pageSize = 20;
            }
            if ($pageSize > 100) {
                $pageSize = 100;
            }
            foreach ($rows as $index => $row) {
                $pageNumber = $pageSize > 0 ? (int) floor($index / $pageSize) + 1 : 1;
                $items[] = clarity_moments_normalize_db_row($row, $baseUrl, (string) $options->siteUrl, $pageNumber);
            }
            return $items;
        } catch (\Throwable $e) {
        }
    }

    $data = clarity_json_option('moments_data', []);
    if (!is_array($data)) {
        return [];
    }
    return $limit > 0 ? array_slice($data, 0, $limit) : $data;
}

function clarity_moments_query(int $page, int $pageSize, string $tagFilter = ''): array
{
    $page = max(1, $page);
    $pageSize = max(1, min(100, $pageSize));
    $options = \Typecho\Widget::widget('Widget_Options');

    if (isset($options->plugins['activated']['Enhancement'])) {
        try {
            $db = \Typecho\Db::get();
            $baseUrl = clarity_moments_base_url();

            // Fetch only lightweight tag/status columns to build tag cloud counts without loading full content/media
            $metaRows = $db->fetchAll(
                $db->select('mid', 'tags', 'status')
                    ->from('table.moments')
                    ->order('table.moments.mid', \Typecho\Db::SORT_DESC)
            );

            $tagsMap = [];
            $matchingMids = [];
            foreach ($metaRows as $metaRow) {
                $statusRaw = strtolower(trim((string) ($metaRow['status'] ?? 'public')));
                $isPrivate = $statusRaw === 'private';
                $tags = $isPrivate ? [] : clarity_moments_parse_tags($metaRow['tags'] ?? '');
                foreach ($tags as $tag) {
                    if ($tag === '') {
                        continue;
                    }
                    $tagsMap[$tag] = ($tagsMap[$tag] ?? 0) + 1;
                }
                if ($tagFilter === '' || in_array($tagFilter, $tags, true)) {
                    $mid = (int) ($metaRow['mid'] ?? 0);
                    if ($mid > 0) {
                        $matchingMids[] = $mid;
                    }
                }
            }

            $tagList = [];
            foreach ($tagsMap as $tagName => $count) {
                $tagList[] = ['name' => $tagName, 'count' => $count];
            }

            $total = count($matchingMids);
            $totalPages = $total > 0 ? (int) ceil($total / $pageSize) : 1;
            if ($page > $totalPages) {
                $page = $totalPages;
            }

            $offset = ($page - 1) * $pageSize;
            $pageMids = array_slice($matchingMids, $offset, $pageSize);

            $paged = [];
            if (!empty($pageMids)) {
                $rows = $db->fetchAll(
                    $db->select()
                        ->from('table.moments')
                        ->where('table.moments.mid IN ?', $pageMids)
                        ->order('table.moments.mid', \Typecho\Db::SORT_DESC)
                );
                foreach ($rows as $row) {
                    $item = clarity_moments_normalize_db_row($row, $baseUrl, (string) $options->siteUrl, $page);
                    if ($item['status'] === 'private') {
                        $item['tags'] = [];
                    }
                    $paged[] = $item;
                }
            }

            return [
                'items' => $paged,
                'tags' => $tagList,
                'total' => $total,
                'totalPages' => $totalPages,
                'currentPage' => $page,
            ];
        } catch (\Throwable $e) {
        }
    }

    // Fallback to JSON config moments_data
    $moments = clarity_json_option('moments_data', []);
    $tagsMap = [];
    $filtered = [];
    foreach ($moments as $index => $moment) {
        if (!is_array($moment)) {
            continue;
        }
        $statusRaw = strtolower(trim((string) ($moment['status'] ?? 'public')));
        $isPrivate = $statusRaw === 'private';
        $moment['status'] = $isPrivate ? 'private' : 'public';
        $tags = isset($moment['tags']) && is_array($moment['tags']) ? $moment['tags'] : [];
        if ($isPrivate) {
            $tags = [];
        }
        $moment['tags'] = $tags;
        foreach ($tags as $tag) {
            $tag = trim((string) $tag);
            if ($tag === '') {
                continue;
            }
            $tagsMap[$tag] = ($tagsMap[$tag] ?? 0) + 1;
        }
        if ($tagFilter === '' || in_array($tagFilter, $tags, true)) {
            $moment['__index'] = $index;
            $filtered[] = $moment;
        }
    }

    $tagList = [];
    foreach ($tagsMap as $tagName => $count) {
        $tagList[] = ['name' => $tagName, 'count' => $count];
    }

    $total = count($filtered);
    $totalPages = $total > 0 ? (int) ceil($total / $pageSize) : 1;
    if ($page > $totalPages) {
        $page = $totalPages;
    }
    $offset = ($page - 1) * $pageSize;

    return [
        'items' => array_slice($filtered, $offset, $pageSize),
        'tags' => $tagList,
        'total' => $total,
        'totalPages' => $totalPages,
        'currentPage' => $page,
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
