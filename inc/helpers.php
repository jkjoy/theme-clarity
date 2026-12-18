<?php
if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

function clarity_opt(string $key, $default = null)
{
    static $options = null;
    if ($options === null) {
        $options = \Typecho\Widget::widget('Widget_Options');
    }
    $name = 'clarity_' . $key;
    if (isset($options->{$name})) {
        $val = $options->{$name};
        if (is_array($val)) {
            return $val;
        }
        if ($val !== '') {
            return $val;
        }
    }
    return $default;
}

function clarity_theme_name(): string
{
    $options = \Typecho\Widget::widget('Widget_Options');
    $theme = $options->theme ?? '';
    if ($theme !== '') {
        return $theme;
    }
    return basename(dirname(__DIR__));
}

function clarity_db_get_option_value(string $name): ?string
{
    try {
        $db = \Typecho\Db::get();
        $row = $db->fetchRow(
            $db->select()->from('table.options')->where('name = ?', $name)->where('user = ?', 0)->limit(1)
        );
        if (is_array($row) && array_key_exists('value', $row)) {
            return $row['value'];
        }
    } catch (\Throwable $e) {
    }
    return null;
}

function clarity_db_set_option_value(string $name, string $value, ?string &$dbError = null): bool
{
    $dbError = '';
    try {
        $db = \Typecho\Db::get();
        $exists = $db->fetchRow(
            $db->select()->from('table.options')->where('name = ?', $name)->where('user = ?', 0)->limit(1)
        );
        if ($exists) {
            $db->query(
                $db->update('table.options')->rows(['value' => $value])->where('name = ?', $name)->where('user = ?', 0)
            );
        } else {
            $db->query(
                $db->insert('table.options')->rows(['name' => $name, 'value' => $value, 'user' => 0])
            );
        }
        return true;
    } catch (\Throwable $e) {
        $dbError = $e->getMessage();
        return false;
    }
}

function clarity_json_encode_for_storage($data): ?string
{
    $flags = JSON_UNESCAPED_SLASHES;
    if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
        $flags |= JSON_INVALID_UTF8_SUBSTITUTE;
    }
    $encoded = json_encode($data, $flags);
    return is_string($encoded) ? $encoded : null;
}

function clarity_json_for_script($data): string
{
    $flags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
    if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
        $flags |= JSON_INVALID_UTF8_SUBSTITUTE;
    }
    $encoded = json_encode($data, $flags);
    return is_string($encoded) ? $encoded : 'null';
}

function clarity_safe_url(string $url, string $fallback = ''): string
{
    $url = trim($url);
    if ($url === '') {
        return $fallback;
    }
    // Strip ASCII control characters and zero-width chars that could obfuscate scheme
    $cleaned = preg_replace('/[\x00-\x1F\x7F]+/', '', $url);
    if (!is_string($cleaned) || $cleaned === '') {
        return $fallback;
    }
    $cleaned = trim($cleaned);

    // Allow safe relative URLs, hash anchors, and query links
    if (
        strpos($cleaned, '/') === 0 ||
        strpos($cleaned, './') === 0 ||
        strpos($cleaned, '../') === 0 ||
        strpos($cleaned, '#') === 0 ||
        strpos($cleaned, '?') === 0
    ) {
        return $cleaned;
    }

    // Check explicit scheme
    if (preg_match('/^([a-zA-Z][a-zA-Z0-9+.\-]*):/', $cleaned, $match)) {
        $scheme = strtolower($match[1]);
        if (in_array($scheme, ['http', 'https', 'mailto'], true)) {
            return $cleaned;
        }
        return $fallback;
    }

    // Relative path without explicit scheme (e.g., "assets/images/logo.svg")
    if (strpos($cleaned, ':') === false) {
        return $cleaned;
    }

    return $fallback;
}

function clarity_sanitize_css_color(string $color, string $fallback = '#3b82f6'): string
{
    $color = trim($color);
    if ($color === '') {
        return $fallback;
    }
    // Hex color: #rgb, #rgba, #rrggbb, #rrggbbaa
    if (preg_match('/^#(?:[0-9a-fA-F]{3,4}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $color)) {
        return $color;
    }
    // rgb(), rgba(), hsl(), hsla(), oklch(), oklab()
    if (preg_match('/^(?:rgba?|hsla?|oklch|oklab)\([0-9.,%\s\/a-zA-Z\-]+\)$/', $color)) {
        return $color;
    }
    // Standard CSS color keyword
    if (preg_match('/^[a-zA-Z]{3,24}$/', $color)) {
        return $color;
    }
    return $fallback;
}

function clarity_sanitize_inline_css(string $css): string
{
    $css = trim($css);
    if ($css === '') {
        return '';
    }
    // Prevent breaking out of <style> element
    return (string) preg_replace('#<\s*/\s*style\b[^>]*>#i', '', $css);
}

function clarity_sanitize_rich_html(string $html): string
{
    if (trim($html) === '') {
        return '';
    }
    // Remove dangerous container tags and their contents
    $html = (string) preg_replace('#<(script|style|iframe|object|embed|applet|form|meta|link|base)\b[^>]*>.*?</\1>#is', '', $html);
    $html = (string) preg_replace('#<(script|style|iframe|object|embed|applet|form|meta|link|base)\b[^>]*/?>#is', '', $html);
    // Remove inline event handler attributes (on*)
    $html = (string) preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html);
    // Neutralize javascript:/vbscript:/data:text/html in href/src/action attributes
    $html = (string) preg_replace(
        '/\b(href|src|action|xlink:href)\s*=\s*(["\'])\s*(?:javascript|vbscript|data\s*:\s*text\/html)\s*:[^"\']*\2/i',
        '$1="#"',
        $html
    );
    $html = (string) preg_replace(
        '/\b(href|src|action|xlink:href)\s*=\s*(?:javascript|vbscript):[^\s>]+/i',
        '$1="#"',
        $html
    );
    return $html;
}

function clarity_is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && stripos((string) $_SERVER['HTTP_X_FORWARDED_PROTO'], 'https') === 0) {
        return true;
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_SSL']) === 'on') {
        return true;
    }
    if (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443) {
        return true;
    }
    return false;
}

function clarity_can_edit_content($user, $content = null): bool
{
    if (!is_object($user) || !method_exists($user, 'hasLogin') || !$user->hasLogin()) {
        return false;
    }
    if (method_exists($user, 'pass')) {
        if ($user->pass('editor', true)) {
            return true;
        }
        if ($user->pass('contributor', true) && is_object($content) && isset($content->authorId, $user->uid)) {
            return (int) $user->uid === (int) $content->authorId;
        }
        return false;
    }
    $group = isset($user->group) ? (string) $user->group : '';
    if (in_array($group, ['administrator', 'editor'], true)) {
        return true;
    }
    if ($group === 'contributor' && is_object($content) && isset($content->authorId, $user->uid)) {
        return (int) $user->uid === (int) $content->authorId;
    }
    return false;
}

function clarity_render_icon(string $icon): string
{
    $icon = trim($icon);
    if ($icon === '') {
        return '';
    }
    if (preg_match('/icon-\[([a-z0-9]+)--([^\]]+)\]/i', $icon, $match)) {
        $prefix = strtolower($match[1]);
        $name = $match[2];
        $safeName = (string) preg_replace('/[^a-z0-9\-:_]/i', '', $name);
        $iconName = $prefix . ':' . $safeName;
        $iconUrl = 'https://api.iconify.design/' . rawurlencode($prefix) . '/' . rawurlencode($safeName) . '.svg';
        return '<span class="iconify-mask ' . htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') . '" data-icon="' . htmlspecialchars($iconName, ENT_QUOTES, 'UTF-8') . '" style="--icon-url:url(\'' . htmlspecialchars($iconUrl, ENT_QUOTES, 'UTF-8') . '\')"></span>';
    }
    if (preg_match('/\bph\s+ph-([a-z0-9-]+)\b/i', $icon, $match)) {
        $name = strtolower($match[1]);
        $iconName = 'ph:' . $name;
        $iconUrl = 'https://api.iconify.design/ph/' . rawurlencode($name) . '.svg';
        return '<span class="iconify-mask ' . htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') . '" data-icon="' . htmlspecialchars($iconName, ENT_QUOTES, 'UTF-8') . '" style="--icon-url:url(\'' . htmlspecialchars($iconUrl, ENT_QUOTES, 'UTF-8') . '\')"></span>';
    }
    if (preg_match('/^(https?:)?\//i', $icon) || preg_match('/^\.\//', $icon) || preg_match('/^\.\.\//', $icon)) {
        $safeImg = clarity_safe_url($icon, '');
        if ($safeImg === '') {
            return '';
        }
        return '<img src="' . htmlspecialchars($safeImg, ENT_QUOTES, 'UTF-8') . '" alt="" />';
    }
    return '<span class="' . htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') . '"></span>';
}

function clarity_render_brand_header(string $subtitle, bool $mobileOnly = false): void
{
    $options = \Typecho\Widget::widget('Widget_Options');
    $logoFallback = \Typecho\Common::url('assets/images/logo.svg', $options->themeUrl);
    $logo = clarity_safe_url(clarity_site_logo($logoFallback), $logoFallback);
    $showTitle = clarity_bool(clarity_opt('show_title', '1'));
    $emojiTail = trim((string) clarity_opt('emoji_tail', ''));
    $siteUrl = htmlspecialchars((string) $options->siteUrl, ENT_QUOTES, 'UTF-8');
    $siteTitle = (string) ($options->title ?? '');
    $className = $mobileOnly ? 'clarity-header mobile-only' : 'clarity-header';
    ?>
  <div class="<?php echo $className; ?>">
    <?php if ($emojiTail !== ''): ?>
      <div class="emoji-tail">
        <?php
        $emojis = array_values(array_filter(array_map('trim', explode(',', $emojiTail)), function ($item) {
            return $item !== '';
        }));
        foreach ($emojis as $index => $emoji):
        ?>
          <span class="split-char" style="--delay: <?php echo ($index * 0.6 - 3); ?>s"><?php echo htmlspecialchars($emoji, ENT_QUOTES, 'UTF-8'); ?></span>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <a href="<?php echo $siteUrl; ?>">
      <?php if ($logo !== ''): ?>
        <img src="<?php echo htmlspecialchars($logo, ENT_QUOTES, 'UTF-8'); ?>" class="clarity-logo<?php echo $showTitle ? ' circle' : ''; ?>" alt="<?php echo htmlspecialchars($siteTitle, ENT_QUOTES, 'UTF-8'); ?>" />
      <?php endif; ?>
    </a>

    <?php if ($showTitle): ?>
      <div class="clarity-text">
        <div class="header-title">
          <?php
          $chars = preg_split('//u', $siteTitle, -1, PREG_SPLIT_NO_EMPTY) ?: [];
          foreach ($chars as $idx => $char):
          ?>
            <span class="split-char" style="--delay: <?php echo (($idx + 1) * 0.1); ?>s"><?php echo htmlspecialchars($char, ENT_QUOTES, 'UTF-8'); ?></span>
          <?php endforeach; ?>
        </div>
        <div class="header-subtitle"><?php echo htmlspecialchars($subtitle, ENT_QUOTES, 'UTF-8'); ?></div>
      </div>
    <?php endif; ?>
  </div>
<?php
}

function clarity_bool($value, bool $default = false): bool
{
    if ($value === null) {
        return $default;
    }
    if (is_bool($value)) {
        return $value;
    }
    if (is_array($value)) {
        if (empty($value)) {
            return false;
        }
        foreach ($value as $item) {
            if (clarity_bool($item, $default)) {
                return true;
            }
        }
        return false;
    }
    if (is_int($value) || is_float($value)) {
        return ((int) $value) === 1;
    }
    $val = strtolower(trim((string) $value));
    return in_array($val, ['1', 'true', 'yes', 'on'], true);
}

function clarity_set(string $key, $value): void
{
    if (!isset($GLOBALS['clarity']) || !is_array($GLOBALS['clarity'])) {
        $GLOBALS['clarity'] = [];
    }
    $GLOBALS['clarity'][$key] = $value;
}

function clarity_get(string $key, $default = null)
{
    if (!isset($GLOBALS['clarity']) || !is_array($GLOBALS['clarity'])) {
        return $default;
    }
    return $GLOBALS['clarity'][$key] ?? $default;
}

function clarity_parse_lines(string $value): array
{
    $lines = preg_split('/\r\n|\n|\r/', $value) ?: [];
    $items = [];
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line !== '') {
            $items[] = $line;
        }
    }
    return $items;
}

function clarity_json_option(string $key, array $default = []): array
{
    $raw = trim((string) clarity_opt($key, ''));
    if ($raw === '') {
        return $default;
    }
    $data = json_decode($raw, true);
    if (is_array($data)) {
        return $data;
    }
    return $default;
}

function clarity_db()
{
    if (class_exists('\\Typecho\\Db') && method_exists('\\Typecho\\Db', 'get')) {
        return \Typecho\Db::get();
    }
    if (class_exists('Typecho_Db') && method_exists('Typecho_Db', 'get')) {
        return \Typecho_Db::get();
    }
    return null;
}

function clarity_widget_instance(string $alias, $params = null, $request = null)
{
    if (class_exists('\\Typecho\\Widget')) {
        return \Typecho\Widget::widget($alias, $params, $request);
    }
    if (class_exists('Typecho_Widget')) {
        return \Typecho_Widget::widget($alias, $params, $request);
    }
    return null;
}

function clarity_contents_from($alias, $query)
{
    if (class_exists('\\Widget\\Contents\\From')) {
        if ($alias !== null && $alias !== '') {
            return \Widget\Contents\From::allocWithAlias($alias, ['query' => $query]);
        }
        return \Widget\Contents\From::alloc(['query' => $query]);
    }

    if (class_exists('Widget_Contents_From')) {
        if ($alias !== null && $alias !== '') {
            return \Widget_Contents_From::allocWithAlias($alias, ['query' => $query]);
        }
        return \Widget_Contents_From::alloc(['query' => $query]);
    }

    return clarity_query_iterator_from_query($query, $alias);
}

function clarity_query_iterator_from_query($query, $aliasPrefix = null)
{
    $db = clarity_db();
    if (!$db) {
        return null;
    }

    try {
        $rows = $db->fetchAll($query);
    } catch (\Throwable $e) {
        return null;
    }

    $prefix = $aliasPrefix ? (string) $aliasPrefix : 'clarity_query';
    return new Clarity_Query_Iterator($rows, $prefix);
}

function clarity_widget_from_row($row, string $alias)
{
    $cid = 0;
    if (is_array($row) && isset($row['cid'])) {
        $cid = (int) $row['cid'];
    } elseif (is_object($row) && isset($row->cid)) {
        $cid = (int) $row->cid;
    }

    if ($cid > 0) {
        $widget = clarity_widget_instance('Widget_Archive@' . $alias, 'type=post', 'cid=' . $cid);
        if ($widget && method_exists($widget, 'have') && $widget->have()) {
            $widget->next();
            return $widget;
        }
    }

    return is_array($row) ? (object) $row : $row;
}

if (!class_exists('Clarity_Query_Iterator')) {
    class Clarity_Query_Iterator
    {
        private $rows = [];
        private $index = 0;
        private $current = null;
        private $aliasPrefix = '';

        public function __construct(array $rows, $aliasPrefix)
        {
            $this->rows = array_values($rows);
            $this->aliasPrefix = (string) $aliasPrefix;
        }

        public function have()
        {
            return !empty($this->rows);
        }

        public function next()
        {
            if ($this->index >= count($this->rows)) {
                $this->current = null;
                $this->index = 0;
                return false;
            }

            $row = $this->rows[$this->index++];
            $this->current = clarity_widget_from_row($row, $this->aliasPrefix . '_' . $this->index);
            return $this->current;
        }

        public function __get($name)
        {
            if (is_object($this->current)) {
                return $this->current->{$name} ?? null;
            }
            if (is_array($this->current)) {
                return $this->current[$name] ?? null;
            }
            return null;
        }

        public function __call($name, $args)
        {
            if (is_object($this->current) && method_exists($this->current, $name)) {
                return $this->current->{$name}(...$args);
            }

            $value = null;
            if (is_object($this->current) && isset($this->current->{$name})) {
                $value = $this->current->{$name};
            } elseif (is_array($this->current) && isset($this->current[$name])) {
                $value = $this->current[$name];
            }

            if ($value !== null) {
                echo $value;
            }

            return null;
        }

        public function __isset($name)
        {
            if (is_object($this->current)) {
                return isset($this->current->{$name});
            }
            if (is_array($this->current)) {
                return isset($this->current[$name]);
            }
            return false;
        }
    }
}

function clarity_parse_user_agent(string $ua): array
{
    $ua = strtolower($ua);
    $os = '';
    $osIcon = '';
    if (strpos($ua, 'windows') !== false) {
        $os = 'Windows';
        $osIcon = 'icon-[ph--monitor-bold]';
    } elseif (strpos($ua, 'android') !== false) {
        $os = 'Android';
        $osIcon = 'icon-[ph--monitor-bold]';
    } elseif (strpos($ua, 'iphone') !== false || strpos($ua, 'ipad') !== false || strpos($ua, 'ipod') !== false) {
        $os = 'iOS';
        $osIcon = 'icon-[ph--monitor-bold]';
    } elseif (strpos($ua, 'mac os x') !== false) {
        $os = 'macOS';
        $osIcon = 'icon-[ph--monitor-bold]';
    } elseif (strpos($ua, 'linux') !== false) {
        $os = 'Linux';
        $osIcon = 'icon-[ph--monitor-bold]';
    }

    $browser = '';
    $browserIcon = '';
    $version = '';

    if (strpos($ua, 'edg/') !== false || strpos($ua, 'edgios') !== false) {
        $browser = 'Edge';
        $browserIcon = 'icon-[ph--globe-bold]';
        if (preg_match('/edg(?:ios)?\/([0-9.]+)/', $ua, $match)) {
            $version = explode('.', $match[1])[0];
        }
    } elseif (strpos($ua, 'opr/') !== false || strpos($ua, 'opera') !== false) {
        $browser = 'Opera';
        $browserIcon = 'icon-[ph--globe-bold]';
        if (preg_match('/(opr|opera)\/([0-9.]+)/', $ua, $match)) {
            $version = explode('.', $match[2])[0];
        }
    } elseif (strpos($ua, 'crios/') !== false) {
        $browser = 'Chrome';
        $browserIcon = 'icon-[ph--globe-bold]';
        if (preg_match('/crios\/([0-9.]+)/', $ua, $match)) {
            $version = explode('.', $match[1])[0];
        }
    } elseif (strpos($ua, 'chrome/') !== false && strpos($ua, 'edg/') === false && strpos($ua, 'opr/') === false) {
        $browser = 'Chrome';
        $browserIcon = 'icon-[ph--globe-bold]';
        if (preg_match('/chrome\/([0-9.]+)/', $ua, $match)) {
            $version = explode('.', $match[1])[0];
        }
    } elseif (strpos($ua, 'fxios/') !== false) {
        $browser = 'Firefox';
        $browserIcon = 'icon-[ph--globe-bold]';
        if (preg_match('/fxios\/([0-9.]+)/', $ua, $match)) {
            $version = explode('.', $match[1])[0];
        }
    } elseif (strpos($ua, 'firefox/') !== false) {
        $browser = 'Firefox';
        $browserIcon = 'icon-[ph--globe-bold]';
        if (preg_match('/firefox\/([0-9.]+)/', $ua, $match)) {
            $version = explode('.', $match[1])[0];
        }
    } elseif (
        strpos($ua, 'safari') !== false &&
        strpos($ua, 'chrome') === false &&
        strpos($ua, 'chromium') === false &&
        strpos($ua, 'crios') === false &&
        strpos($ua, 'fxios') === false &&
        strpos($ua, 'edg') === false
    ) {
        $browser = 'Safari';
        $browserIcon = 'icon-[ph--globe-bold]';
        if (preg_match('/version\/([0-9.]+)/', $ua, $match)) {
            $version = explode('.', $match[1])[0];
        }
    }

    if ($browser !== '' && $version !== '') {
        $browser .= ' ' . $version;
    }

    return [
        'os' => $os,
        'os_icon' => $osIcon,
        'browser' => $browser,
        'browser_icon' => $browserIcon,
    ];
}

function clarity_links_groups(): array
{
    $options = \Typecho\Widget::widget('Widget_Options');
    $useEnhancement = isset($options->plugins['activated']['Enhancement']);
    $useLinks = isset($options->plugins['activated']['Links']);
    if ($useEnhancement || $useLinks) {
        try {
            $db = \Typecho\Db::get();
            $sql = $db->select()->from('table.links')->order('table.links.order', \Typecho\Db::SORT_ASC);
            $links = $db->fetchAll($sql);
        } catch (\Throwable $e) {
            $links = [];
        }

        $groups = [];
        foreach ($links as $link) {
            if (isset($link['state']) && (int) $link['state'] !== 1) {
                continue;
            }
            $groupKey = trim((string) ($link['sort'] ?? ''));
            if ($groupKey === '') {
                $groupKey = '友链';
            }
            if (!isset($groups[$groupKey])) {
                $groups[$groupKey] = [
                    'title' => $groupKey,
                    'description' => '',
                    'links' => [],
                ];
            }

            $image = $link['image'] ?? '';
            if (($image === null || $image === '') && !empty($link['email'])) {
                $avatarBase = $useEnhancement ? 'https://cn.cravatar.com/avatar/' : 'https://gravatar.helingqi.com/wavatar/';
                $image = $avatarBase . md5(strtolower(trim((string) $link['email']))) . '?s=64&d=mm';
            }
            if ($image === null || $image === '') {
                $nopicPath = $useEnhancement ? 'usr/plugins/Enhancement/nopic.png' : 'usr/plugins/Links/nopic.png';
                $image = \Typecho\Common::url($nopicPath, $options->siteUrl);
            } else {
                $image = trim((string) $image);
                if (!preg_match('#^https?://#i', $image) && strpos($image, '//') !== 0) {
                    $image = \Typecho\Common::url($image, $options->siteUrl);
                }
                $image = clarity_safe_url($image, '');
            }

            $groups[$groupKey]['links'][] = [
                'name' => $link['name'] ?? '',
                'url' => clarity_safe_url((string) ($link['url'] ?? ''), '#'),
                'logo' => $image ?: '',
                'desc' => $link['description'] ?? '',
            ];
        }

        return array_values($groups);
    }

    return clarity_json_option('links_data', []);
}

function clarity_site_logo(string $fallback = ''): string
{
    $logo = trim((string) clarity_opt('logo', ''));
    if ($logo !== '') {
        return $logo;
    }
    return $fallback;
}

function clarity_menu_items(): array
{
    $items = clarity_json_option('menu_json', []);
    if (!empty($items)) {
        return $items;
    }

    $list = [];
    $options = \Typecho\Widget::widget('Widget_Options');
    $list[] = [
        'text' => _t('首页'),
        'url' => $options->siteUrl,
        'icon' => '',
    ];

    $hiddenTemplates = function_exists('clarity_member_internal_templates')
        ? clarity_member_internal_templates()
        : ['page-user.php', 'page-write.php', 'page-moment-post.php', 'page-profile.php'];

    $pages = \Typecho\Widget::widget('Widget_Contents_Page_List');
    while ($pages->next()) {
        $tpl = trim((string) ($pages->template ?? ''));
        if ($tpl !== '' && in_array($tpl, $hiddenTemplates, true)) {
            continue;
        }
        $list[] = [
            'text' => $pages->title,
            'url' => $pages->permalink,
            'icon' => '',
        ];
    }

    return $list;
}

function clarity_posts_by_cids(array $cids, string $aliasPrefix): array
{
    $cids = array_values(array_unique(array_filter(array_map('intval', $cids), function ($cid) {
        return $cid > 0;
    })));
    if (empty($cids)) {
        return [];
    }

    $db = clarity_db();
    if (!$db) {
        return [];
    }

    try {
        $query = $db->select()
            ->from('table.contents')
            ->where('table.contents.cid IN ?', $cids)
            ->where('table.contents.type = ?', 'post')
            ->where('table.contents.status = ?', 'publish')
            ->where("table.contents.password IS NULL OR table.contents.password = ''");
        $widget = clarity_contents_from($aliasPrefix . '_' . md5(implode(',', $cids)), $query);
        if (!$widget || !$widget->have()) {
            return [];
        }

        $byCid = [];
        while ($widget->next()) {
            $cid = (int) ($widget->cid ?? 0);
            if ($cid > 0) {
                $byCid[$cid] = clone $widget;
            }
        }

        $ordered = [];
        foreach ($cids as $cid) {
            if (isset($byCid[$cid])) {
                $ordered[] = $byCid[$cid];
            }
        }
        return $ordered;
    } catch (\Throwable $e) {
        // Fallback to single fetch if Widget\Contents\From or clone is unavailable
        $posts = [];
        foreach ($cids as $cid) {
            try {
                $w = \Typecho\Widget::widget('Widget_Archive@' . $aliasPrefix . '_' . $cid, 'type=post', 'cid=' . $cid);
                if ($w->have()) {
                    $w->next();
                    $posts[] = $w;
                }
            } catch (\Throwable $inner) {
                continue;
            }
        }
        return $posts;
    }
}

function clarity_featured_posts(): array
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    $raw = trim((string) clarity_opt('featured_posts', ''));
    if ($raw === '') {
        $cached = [];
        return $cached;
    }

    $ids = preg_split('/[\s,]+/', $raw, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
    if (empty($ids)) {
        $cached = [];
        return $cached;
    }

    $cached = clarity_posts_by_cids($ids, 'clarity_featured');
    return $cached;
}

function clarity_render_featured_posts(array $featuredPosts): void
{
    if (empty($featuredPosts)) {
        return;
    }

    static $instance = 0;
    $instance++;
    $containerId = 'slide-scroll-container-' . $instance;
    ?>
  <div class="z-slide">
    <div class="z-slide-header">
      <span class="title text-creative">精选文章</span>
      <div class="at-slide-hover">
        <span class="icon-[ph--mouse-simple-bold]"></span>
        <span>按住 Shift 横向滚动</span>
      </div>
    </div>

    <div class="z-slide-body">
      <div class="slide-list" id="<?php echo $containerId; ?>">
        <?php foreach ($featuredPosts as $post): ?>
          <?php
          $cover = clarity_safe_url(clarity_get_cover($post), '');
          $postTitle = clarity_display_text((string) ($post->title ?? ''));
          $permalink = htmlspecialchars(clarity_safe_url((string) ($post->permalink ?? ''), '#'), ENT_QUOTES, 'UTF-8');
          ?>
          <a href="<?php echo $permalink; ?>" class="slide-item gradient-card" title="<?php echo htmlspecialchars(clarity_get_excerpt($post, 120), ENT_QUOTES, 'UTF-8'); ?>">
            <?php if ($cover !== ''): ?>
              <img src="<?php echo htmlspecialchars($cover, ENT_QUOTES, 'UTF-8'); ?>" class="cover" loading="lazy" alt="<?php echo $postTitle; ?>" />
            <?php else: ?>
              <div class="cover flex items-center justify-center bg-gray-200 dark:bg-gray-700">
                <span class="icon-[ph--image-broken] text-4xl opacity-20"></span>
              </div>
            <?php endif; ?>
            <div class="info">
              <div class="title text-creative"><?php echo $postTitle; ?></div>
              <div class="desc">
                <span class="icon-[ph--calendar-dots-bold]"></span>
                <span><?php echo htmlspecialchars((string) $post->date('Y-m-d'), ENT_QUOTES, 'UTF-8'); ?></span>
              </div>
            </div>
          </a>
        <?php endforeach; ?>
      </div>

      <button class="carousel-action prev at-slide-hover" aria-label="上一页" onclick="document.getElementById('<?php echo $containerId; ?>').scrollBy({ left: -300, behavior: 'smooth' })">
        <span class="icon-[ph--caret-left-bold]"></span>
      </button>
      <button class="carousel-action next at-slide-hover" aria-label="下一页" onclick="document.getElementById('<?php echo $containerId; ?>').scrollBy({ left: 300, behavior: 'smooth' })">
        <span class="icon-[ph--caret-right-bold]"></span>
      </button>
    </div>

    <script>
      (function () {
        const container = document.getElementById('<?php echo $containerId; ?>');
        if (container) {
          container.addEventListener('wheel', (e) => {
            if (!e.shiftKey && Math.abs(e.deltaY) > Math.abs(e.deltaX)) {
              e.preventDefault();
              container.scrollLeft += e.deltaY;
            }
          }, { passive: false });
        }
      })();
    </script>
  </div>
<?php
}

function clarity_get_custom_field_value($post, string $key): string
{
    if (!is_object($post)) {
        return '';
    }
    try {
        $fields = $post->fields;
    } catch (\Throwable $e) {
        return '';
    }

    $value = '';
    if ($fields instanceof \Typecho\Config) {
        $data = $fields->toArray();
        if (array_key_exists($key, $data)) {
            $value = (string) $data[$key];
        }
    } elseif (is_array($fields) && array_key_exists($key, $fields)) {
        $value = (string) $fields[$key];
    } elseif (is_object($fields) && property_exists($fields, $key)) {
        $value = (string) $fields->{$key};
    } elseif (is_object($fields) && method_exists($fields, '__get')) {
        $value = (string) $fields->{$key};
    }

    return trim($value);
}

function clarity_is_truthy_field_row(array $row): bool
{
    $type = $row['type'] ?? 'str';
    if ($type === 'int') {
        return (int) ($row['int_value'] ?? 0) !== 0;
    }
    if ($type === 'float') {
        return (float) ($row['float_value'] ?? 0) != 0.0;
    }
    $value = trim((string) ($row['str_value'] ?? ''));
    if ($value === '') {
        return false;
    }
    $lower = strtolower($value);
    if (in_array($lower, ['0', 'false', 'no', 'off', 'null'], true)) {
        return false;
    }
    return true;
}

function clarity_get_sticky_cids(): array
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    try {
        $db = \Typecho\Db::get();
    } catch (\Throwable $e) {
        $cached = [];
        return $cached;
    }

    try {
        $rows = $db->fetchAll(
            $db->select(
                'table.fields.cid',
                'table.fields.type',
                'table.fields.str_value',
                'table.fields.int_value',
                'table.fields.float_value',
                'table.contents.created'
            )
                ->from('table.fields')
                ->join('table.contents', 'table.fields.cid = table.contents.cid')
                ->where('table.fields.name = ?', 'sticky')
                ->where('table.contents.type = ?', 'post')
                ->where('table.contents.status = ?', 'publish')
                ->where("table.contents.password IS NULL OR table.contents.password = ''")
                ->order('table.contents.created', \Typecho\Db::SORT_DESC)
        );
    } catch (\Throwable $e) {
        $cached = [];
        return $cached;
    }

    if (empty($rows)) {
        $cached = [];
        return $cached;
    }

    $cids = [];
    foreach ($rows as $row) {
        if (!clarity_is_truthy_field_row($row)) {
            continue;
        }
        $cid = (int) ($row['cid'] ?? 0);
        if ($cid > 0) {
            $cids[] = $cid;
        }
    }

    $cached = array_values(array_unique($cids));
    return $cached;
}

function clarity_get_sticky_posts(array $cids = []): array
{
    if (empty($cids)) {
        $cids = clarity_get_sticky_cids();
    }
    if (empty($cids)) {
        return [];
    }

    return clarity_posts_by_cids($cids, 'clarity_sticky');
}

function clarity_get_cover($post): string
{
    if (!is_object($post)) {
        return '';
    }
    $cover = clarity_get_custom_field_value($post, 'cover');
    if ($cover !== '') {
        return trim($cover);
    }

    $content = '';
    if (isset($post->text)) {
        $content = (string) $post->text;
    } elseif (isset($post->content)) {
        $content = (string) $post->content;
    }

    return clarity_extract_first_image($content);
}

function clarity_extract_first_image(string $content): string
{
    $content = trim($content);
    if ($content === '') {
        return '';
    }
    $matches = [];
    if (preg_match('/<img[^>]+src=[\'"]([^\'"]+)[\'"]/i', $content, $matches)) {
        return trim($matches[1]);
    }
    if (preg_match('/!\[[^\]]*\]\(([^)\s]+)(?:\s+"[^"]*")?\)/', $content, $matches)) {
        return trim($matches[1]);
    }
    if (preg_match('/!\[[^\]]*\]\(([^)]+)\)/', $content, $matches)) {
        return trim($matches[1]);
    }
    return '';
}

function clarity_decode_text(string $text): string
{
    $decoded = $text;
    for ($i = 0; $i < 2; $i++) {
        $next = html_entity_decode($decoded, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if ($next === $decoded) {
            break;
        }
        $decoded = $next;
    }
    return trim(strip_tags($decoded));
}

function clarity_display_text(string $text): string
{
    return htmlspecialchars(clarity_decode_text($text), ENT_QUOTES, 'UTF-8');
}

function clarity_get_excerpt($post, int $length = 120): string
{
    $summary = clarity_get_custom_field_value($post, 'summary');
    if ($summary !== '') {
        $summaryText = clarity_decode_text($summary);
        if ($summaryText !== '') {
            if ($length > 0) {
                return \Typecho\Common::subStr($summaryText, 0, $length, '...');
            }
            return $summaryText;
        }
    }
    ob_start();
    $post->excerpt($length, '...');
    return clarity_decode_text((string) ob_get_clean());
}

function clarity_render_author_capsule($post): void
{
    if (!isset($post->author)) {
        return;
    }
    $author = $post->author;
    $name = (string) ($author->screenName ?? '');
    if ($name === '') {
        return;
    }
    $email = (string) ($author->mail ?? '');
    $avatar = '';
    if ($email !== '') {
        $avatar = \Typecho\Common::gravatarUrl($email, 64, 'X', 'mp', clarity_is_https());
    }
    $permalink = htmlspecialchars(clarity_safe_url((string) ($author->permalink ?? ''), '#'), ENT_QUOTES, 'UTF-8');
    $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    echo '<a class="author-capsule" href="' . $permalink . '">';
    if ($avatar !== '') {
        echo '<img src="' . htmlspecialchars($avatar, ENT_QUOTES, 'UTF-8') . '" alt="' . $safeName . '" loading="lazy" />';
    }
    echo '<span>' . $safeName . '</span></a>';
}

function clarity_render_post_card($post, array $options = []): string
{
    $isSticky = !empty($options['isSticky']);
    $showDefaultCover = !empty($options['showDefaultCover']);
    $showAuthor = !empty($options['showAuthor']);
    $showCategory = array_key_exists('showCategory', $options) ? (bool) $options['showCategory'] : true;
    $delayPlaceholder = array_key_exists('delay', $options) ? (string) $options['delay'] : '__CLARITY_DELAY__';

    $cover = clarity_safe_url(clarity_get_cover($post), '');
    $excerpt = clarity_get_excerpt($post, 120);
    $views = clarity_get_views($post);
    $postTitle = clarity_display_text((string) ($post->title ?? ''));
    $permalink = htmlspecialchars(clarity_safe_url((string) ($post->permalink ?? ''), '#'), ENT_QUOTES, 'UTF-8');

    ob_start();
    ?>
      <article class="article-card card" style="--delay: <?php echo htmlspecialchars($delayPlaceholder, ENT_QUOTES, 'UTF-8'); ?>s">
        <a href="<?php echo $permalink; ?>">
          <?php if ($cover !== ''): ?>
            <img src="<?php echo htmlspecialchars($cover, ENT_QUOTES, 'UTF-8'); ?>" class="article-cover" loading="lazy" alt="<?php echo $postTitle; ?>" />
          <?php elseif ($showDefaultCover): ?>
            <div class="article-cover default-cover">
              <span class="default-cover-title"><?php echo $postTitle; ?></span>
            </div>
          <?php endif; ?>
        </a>

        <div class="article-body">
          <h2 class="article-title text-creative">
            <a href="<?php echo $permalink; ?>"><?php echo $postTitle; ?></a>
            <?php if ($isSticky): ?>
              <span class="pinned-post">
                <svg class="icon" viewBox="0 0 1024 1024" xmlns="http://www.w3.org/2000/svg" width="200" height="200">
                  <path d="M450 230c37.16-33.787 94.508-31.666 129 5l319 344c8.957 9.352 14 22.087 14 35 0 29.03-23.404 52.012-52 52H733a8 8 0 0 0-8 8v150c0 70.692-57.308 128-128 128H427c-70.692 0-128-57.308-128-128V674a8 8 0 0 0-8-8H164c-13.106 0.012-25.431-4.704-35-13v-1c-21.566-19.037-22.505-51.627-3-73l318-343c1.757-1.842 3.36-3.467 5-5z m78.351 57.65c-9.674-9.061-24.861-8.565-33.923 1.109L213.618 588.53A8 8 0 0 0 219.455 602H311c28.418 0 51.483 22.81 52 51v171c0 35.346 28.654 64 64 64h170c35.346 0 64-28.654 64-64V654c0.01-28.709 23.253-51.982 52-52h89.625a8 8 0 0 0 5.856-13.45l-278.97-299.735a24 24 0 0 0-1.16-1.164zM838 81c17.673 0 32 14.327 32 32 0 17.673-14.327 32-32 32H182c-17.673 0-32-14.327-32-32 0-17.673 14.327-32 32-32h656z" fill="currentColor"></path>
                </svg>
              </span>
            <?php endif; ?>
          </h2>

          <?php if ($excerpt !== ''): ?>
            <p class="article-description"><?php echo htmlspecialchars($excerpt, ENT_QUOTES, 'UTF-8'); ?></p>
          <?php endif; ?>

          <div class="article-info">
            <span class="info-item">
              <span class="icon-[ph--calendar-dots-bold]"></span>
              <time><?php $post->date('Y-m-d'); ?></time>
            </span>

            <?php if ($showCategory && $post->categories): ?>
              <span class="info-item article-category">
                <span class="icon-[ph--folder-bold]"></span>
                <?php $post->category(','); ?>
              </span>
            <?php endif; ?>

            <span class="info-item">
              <span class="icon-[ph--eye-bold]"></span>
              <span><?php echo $views !== null ? (int) $views : 0; ?></span>
            </span>

            <?php if ($showAuthor): ?>
              <?php clarity_render_author_capsule($post); ?>
            <?php endif; ?>
          </div>
        </div>
      </article>
    <?php
    return (string) ob_get_clean();
}

function clarity_get_page_template($widget): ?string
{
    try {
        $ref = new \ReflectionClass($widget);
        if (!$ref->hasProperty('pageRow')) {
            return null;
        }
        $prop = $ref->getProperty('pageRow');
        if (PHP_VERSION_ID < 80100) {
            $prop->setAccessible(true);
        }
        $pageRow = $prop->getValue($widget);
        $type = $widget->parameter->type ?? 'index';
        if (false === strpos($type, '_page')) {
            $type .= '_page';
        }
        $indexBase = '';
        if (isset($widget->options) && isset($widget->options->index)) {
            $indexBase = (string) $widget->options->index;
        } else {
            $opts = \Typecho\Widget::widget('Widget_Options');
            if (isset($opts->index)) {
                $indexBase = (string) $opts->index;
            }
        }
        return \Typecho\Router::url($type, $pageRow, $indexBase);
    } catch (\Throwable $e) {
        return null;
    }
}

function clarity_page_url($widget, int $page): ?string
{
    if ($page <= 1 && method_exists($widget, 'getArchiveUrl')) {
        $firstUrl = $widget->getArchiveUrl();
        if (!empty($firstUrl)) {
            return $firstUrl;
        }
    }
    $template = clarity_get_page_template($widget);
    if (!$template) {
        return null;
    }
    return str_replace(['{page}', '%7Bpage%7D'], (string) $page, $template);
}

function clarity_render_pagination($widget, string $mode = 'index'): void
{
    $total = $widget->getTotal();
    $pageSize = max(1, (int) ($widget->parameter->pageSize ?? 10));
    $totalPages = (int) ceil($total / $pageSize);
    if ($totalPages <= 1) {
        return;
    }

    $current = (int) $widget->getCurrentPage();
    $current = $current > 0 ? $current : 1;

    $prevUrl = $current > 1 ? clarity_page_url($widget, $current - 1) : null;
    $nextUrl = $current < $totalPages ? clarity_page_url($widget, $current + 1) : null;
    $enableJump = clarity_bool(clarity_opt('enable_page_jump', '0'));

    echo '<nav class="pagination-wrapper">';
    echo '<div class="pagination">';

    if ($prevUrl) {
        echo '<a class="page-btn page-prev" href="' . htmlspecialchars(clarity_safe_url($prevUrl, '#'), ENT_QUOTES, 'UTF-8') . '"><span class="icon-[ph--caret-left-bold]"></span></a>';
    } else {
        echo '<span class="page-btn page-prev disabled"><span class="icon-[ph--caret-left-bold]"></span></span>';
    }

    if ($mode === 'index' && !$enableJump) {
        echo '<div class="page-numbers">';
        if ($current > 2) {
            $firstUrl = clarity_page_url($widget, 1);
            if ($firstUrl) {
                echo '<a class="page-num" href="' . htmlspecialchars(clarity_safe_url($firstUrl, '#'), ENT_QUOTES, 'UTF-8') . '">1</a>';
            }
        }
        if ($current > 3) {
            echo '<span class="page-ellipsis">...</span>';
        }
        if ($current > 1) {
            $prevNumUrl = clarity_page_url($widget, $current - 1);
            if ($prevNumUrl) {
                echo '<a class="page-num" href="' . htmlspecialchars(clarity_safe_url($prevNumUrl, '#'), ENT_QUOTES, 'UTF-8') . '">' . ($current - 1) . '</a>';
            }
        }
        echo '<span class="page-num active">' . $current . '</span>';
        if ($current < $totalPages) {
            $nextNumUrl = clarity_page_url($widget, $current + 1);
            if ($nextNumUrl) {
                echo '<a class="page-num" href="' . htmlspecialchars(clarity_safe_url($nextNumUrl, '#'), ENT_QUOTES, 'UTF-8') . '">' . ($current + 1) . '</a>';
            }
        }
        if ($current < $totalPages - 2) {
            echo '<span class="page-ellipsis">...</span>';
        }
        if ($current < $totalPages - 1) {
            $lastUrl = clarity_page_url($widget, $totalPages);
            if ($lastUrl) {
                echo '<a class="page-num" href="' . htmlspecialchars(clarity_safe_url($lastUrl, '#'), ENT_QUOTES, 'UTF-8') . '">' . $totalPages . '</a>';
            }
        }
        echo '</div>';
    } else {
        echo '<span class="page-info"><span class="page-current">' . $current . '</span><span class="page-sep">/</span><span class="page-total">' . $totalPages . '</span></span>';
    }

    if ($nextUrl) {
        echo '<a class="page-btn page-next" href="' . htmlspecialchars(clarity_safe_url($nextUrl, '#'), ENT_QUOTES, 'UTF-8') . '"><span class="icon-[ph--caret-right-bold]"></span></a>';
    } else {
        echo '<span class="page-btn page-next disabled"><span class="icon-[ph--caret-right-bold]"></span></span>';
    }

    if ($enableJump) {
        $pattern = clarity_safe_url((string) (clarity_get_page_template($widget) ?: ''), '');
        $firstUrl = clarity_safe_url((string) (clarity_page_url($widget, 1) ?: ''), '');
        echo '<div class="page-jump">';
        echo '<input type="number" class="page-input" min="1" max="' . $totalPages . '" data-current-page="' . $current . '" data-total-pages="' . $totalPages . '" data-url-pattern="' . htmlspecialchars($pattern, ENT_QUOTES, 'UTF-8') . '" data-first-page-url="' . htmlspecialchars($firstUrl, ENT_QUOTES, 'UTF-8') . '" placeholder="页码" aria-label="输入页码" onkeypress="if(event.keyCode==13) jumpToPageWithPattern(this.nextElementSibling)" oninput="if(this.value>' . $totalPages . ') this.value=' . $totalPages . '" />';
        echo '<button class="page-jump-btn" onclick="jumpToPageWithPattern(this)" aria-label="跳转到指定页" title="跳转到指定页"><span class="icon-[ph--arrow-right-bold]"></span></button>';
        echo '</div>';
    }

    echo '</div>';
    echo '</nav>';
}

function clarity_get_widgets(): array
{
    $raw = trim((string) clarity_opt('aside_widgets', ''));
    if ($raw === '') {
        return ['stats', 'tech-info', 'community'];
    }
    return clarity_parse_lines($raw);
}

function clarity_get_latest_post_time(): ?string
{
    $latest = \Typecho\Widget::widget('Widget_Contents_Post_Recent', 'pageSize=1');
    if ($latest->have()) {
        $latest->next();
        return $latest->date->format('c');
    }
    return null;
}

function clarity_get_post_count(): int
{
    $stat = \Typecho\Widget::widget('Widget_Stat');
    return (int) ($stat->publishedPostsNum ?? 0);
}

function clarity_should_show_toc($widget, string $type): bool
{
    $enabled = $type === 'post'
        ? clarity_bool(clarity_opt('enable_post_toc', '1'))
        : clarity_bool(clarity_opt('enable_page_toc', '0'));
    if (!$enabled) {
        return false;
    }
    if (isset($widget->fields->toc)) {
        return clarity_bool($widget->fields->toc, $enabled);
    }
    return $enabled;
}
