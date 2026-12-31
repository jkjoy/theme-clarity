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

function clarity_font_presets(): array
{
    return [
        'default' => [
            'label' => _t('默认字体（跟随主题）'),
            'stack' => '',
            'stylesheet' => '',
        ],
        'sans' => [
            'label' => _t('无衬线黑体（系统字体）'),
            'stack' => '"PingFang SC", "Microsoft YaHei", "Noto Sans SC", system-ui, sans-serif',
            'stylesheet' => '',
        ],
        'kuaikanshijieti' => [
            'label' => _t('快看世界体（主题内置）'),
            'stack' => '"快看世界体", "PingFang SC", "Microsoft YaHei", system-ui, sans-serif',
            'stylesheet' => '',
        ],
        'jetbrains-mono' => [
            'label' => _t('JetBrains Mono（主题内置）'),
            'stack' => '"JetBrains Mono", ui-monospace, "Cascadia Code", "Consolas", "PingFang SC", "Microsoft YaHei", monospace',
            'stylesheet' => '',
        ],
        'sleek' => [
            'label' => _t('Sleek（主题内置）'),
            'stack' => '"Sleek", "PingFang SC", "Microsoft YaHei", system-ui, sans-serif',
            'stylesheet' => '',
            'theme_stylesheet' => 'assets/fonts/sleek/sleek.css',
        ],
        'fangyuanti' => [
            'label' => _t('阿里妈妈方圆体（主题内置）'),
            'stack' => '"阿里妈妈方圆体", "PingFang SC", "Microsoft YaHei", system-ui, sans-serif',
            'stylesheet' => '',
            'theme_stylesheet' => 'assets/fonts/fangyuanti/fangyuanti.css',
        ],
        'serif' => [
            'label' => _t('衬线宋体（系统字体）'),
            'stack' => '"Songti SC", "Noto Serif SC", "Source Han Serif SC", "STSong", "SimSun", Georgia, serif',
            'stylesheet' => '',
        ],
        'lxgw-wenkai' => [
            'label' => _t('霞鹜文楷（CDN 分片加载）'),
            'stack' => '"LXGW WenKai", "PingFang SC", "Microsoft YaHei", system-ui, sans-serif',
            'stylesheet' => 'https://chinese-fonts-cdn.netlify.app/packages/lxgwwenkai/dist/LXGWWenKai-Regular/result.css',
        ],
        'smiley-sans' => [
            'label' => _t('得意黑（CDN 分片加载）'),
            'stack' => '"Smiley Sans Oblique", "PingFang SC", "Microsoft YaHei", system-ui, sans-serif',
            'stylesheet' => 'https://chinese-fonts-cdn.netlify.app/packages/dyh/dist/SmileySans-Oblique/result.css',
        ],
        'custom' => [
            'label' => _t('自定义字体地址'),
            'stack' => '',
            'stylesheet' => '',
        ],
    ];
}

function clarity_font_preset_options(): array
{
    $options = [];
    foreach (clarity_font_presets() as $key => $meta) {
        $options[$key] = $meta['label'];
    }
    return $options;
}

function clarity_font_format_from_url(string $url): string
{
    $path = parse_url($url, PHP_URL_PATH);
    if (!is_string($path) || $path === '') {
        return '';
    }
    $ext = strtolower((string) pathinfo($path, PATHINFO_EXTENSION));
    switch ($ext) {
        case 'woff2':
            return 'woff2';
        case 'woff':
            return 'woff';
        case 'ttf':
            return 'truetype';
        case 'otf':
            return 'opentype';
        case 'eot':
            return 'embedded-opentype';
        default:
            return '';
    }
}

function clarity_resolve_slot_font(string $presetKey, string $customKey, string $fontFamily, array $cssVars): array
{
    $presets = clarity_font_presets();
    $preset = trim((string) clarity_opt($presetKey, 'default'));
    $rawCustom = trim((string) clarity_opt($customKey, ''));

    if (!isset($presets[$preset])) {
        $preset = 'default';
    }

    $useCustom = ($preset === 'custom') || ($preset === 'default' && $rawCustom !== '');
    if ($useCustom) {
        if ($rawCustom === '') {
            return ['stylesheet' => '', 'css' => ''];
        }
        $safeFamily = str_replace(['\\', '"'], '', $fontFamily);

        // Backward compatibility with legacy raw @font-face CSS blocks
        if (stripos($rawCustom, '@font-face') !== false || strpos($rawCustom, '{') !== false) {
            $css = clarity_sanitize_inline_css($rawCustom);
            $resolvedFamily = $safeFamily;
            if (preg_match('/font-family\s*:\s*(["\']?)([^;"\'\r\n},]+)\1/i', $css, $m)) {
                $candidate = trim(str_replace(['\\', '"'], '', $m[2]));
                if ($candidate !== '') {
                    $resolvedFamily = $candidate;
                }
            }
            $declarations = [];
            foreach ($cssVars as $varName) {
                if (strpos($css, $varName) === false) {
                    $declarations[] = $varName . ':"' . $resolvedFamily . '","PingFang SC","Microsoft YaHei",system-ui,sans-serif;';
                }
            }
            if (!empty($declarations)) {
                $css .= "\n:root{" . implode('', $declarations) . '}';
            }
            return [
                'stylesheet' => '',
                'css' => $css,
            ];
        }

        $safeUrl = clarity_safe_url($rawCustom, '');
        if ($safeUrl === '' || stripos($safeUrl, 'mailto:') === 0) {
            return ['stylesheet' => '', 'css' => ''];
        }

        $cssUrl = str_replace(['\\', '"', "'", "\r", "\n"], ['%5C', '%22', '%27', '', ''], $safeUrl);
        $format = clarity_font_format_from_url($safeUrl);
        $formatClause = $format !== '' ? ' format("' . $format . '")' : '';
        $declarations = [];
        foreach ($cssVars as $varName) {
            $declarations[] = $varName . ':"' . $safeFamily . '","PingFang SC","Microsoft YaHei",system-ui,sans-serif;';
        }
        $varCss = !empty($declarations) ? ':root{' . implode('', $declarations) . '}' : '';

        return [
            'stylesheet' => '',
            'css' => '@font-face{font-family:"' . $safeFamily . '";src:url("' . $cssUrl . '")' . $formatClause . ';font-display:swap;}' . $varCss,
        ];
    }

    if ($preset === 'default') {
        return ['stylesheet' => '', 'css' => ''];
    }

    $meta = $presets[$preset];
    $stack = (string) ($meta['stack'] ?? '');
    $stylesheet = (string) ($meta['stylesheet'] ?? '');
    if ($stylesheet === '' && !empty($meta['theme_stylesheet'])) {
        $options = \Typecho\Widget::widget('Widget_Options');
        $stylesheet = \Typecho\Common::url((string) $meta['theme_stylesheet'], $options->themeUrl);
        if (defined('CLARITY_VERSION')) {
            $stylesheet .= '?v=' . rawurlencode((string) CLARITY_VERSION);
        }
    }
    $declarations = [];
    if ($stack !== '') {
        foreach ($cssVars as $varName) {
            $declarations[] = $varName . ':' . $stack . ';';
        }
    }

    return [
        'stylesheet' => $stylesheet,
        'css' => !empty($declarations) ? ':root{' . implode('', $declarations) . '}' : '',
    ];
}

function clarity_friendly_time(int $timestamp, string $fallback = ''): string
{
    if ($timestamp <= 0) {
        return $fallback;
    }

    $diff = time() - $timestamp;
    if ($diff < 0) {
        return (new \Typecho\Date($timestamp))->format('Y-m-d H:i');
    }
    if ($diff < 60) {
        return _t('刚刚');
    }
    if ($diff < 3600) {
        return (int) floor($diff / 60) . ' ' . _t('分钟前');
    }
    if ($diff < 86400) {
        return (int) floor($diff / 3600) . ' ' . _t('小时前');
    }
    if ($diff < 30 * 86400) {
        return (int) floor($diff / 86400) . ' ' . _t('天前');
    }
    if ($diff < 365 * 86400) {
        $months = max(1, min(11, (int) floor($diff / (30 * 86400))));
        return $months . ' ' . _t('个月前');
    }

    return (int) floor($diff / (365 * 86400)) . ' ' . _t('年前');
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

    return [];
}

function clarity_site_logo(string $fallback = ''): string
{
    $logo = trim((string) clarity_opt('logo', ''));
    if ($logo !== '') {
        return $logo;
    }
    return $fallback;
}

function clarity_all_pages(): array
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    $cached = [];
    $options = \Typecho\Widget::widget('Widget_Options');
    $indexBase = (string) ($options->index ?? '');
    $siteUrl = (string) ($options->siteUrl ?? '');

    try {
        $db = \Typecho\Db::get();
        $rows = $db->fetchAll(
            $db->select('cid', 'title', 'slug', 'created', 'status', 'template', 'table.contents.order')
                ->from('table.contents')
                ->where('table.contents.type = ?', 'page')
                ->where('(table.contents.status = ? OR table.contents.status = ?)', 'publish', 'hidden')
                ->order('table.contents.order', \Typecho\Db::SORT_ASC)
                ->order('table.contents.created', \Typecho\Db::SORT_DESC)
        );
        foreach ($rows as $row) {
            $url = trim((string) \Typecho\Router::url('page', $row, $indexBase));
            if ($url !== '' && !preg_match('#^https?://#i', $url) && strpos($url, '//') !== 0) {
                $url = \Typecho\Common::url($url, $siteUrl);
            }
            $row['permalink'] = $url;
            $cached[] = $row;
        }
    } catch (\Throwable $e) {
        $cached = [];
    }

    return $cached;
}

function clarity_menu_items(): array
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    $items = clarity_json_option('menu_json', []);
    if (!empty($items)) {
        $cached = $items;
        return $cached;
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

    foreach (clarity_all_pages() as $page) {
        if (($page['status'] ?? '') !== 'publish') {
            continue;
        }
        $tpl = trim((string) ($page['template'] ?? ''));
        if ($tpl !== '' && in_array($tpl, $hiddenTemplates, true)) {
            continue;
        }
        $list[] = [
            'text' => (string) ($page['title'] ?? ''),
            'url' => (string) ($page['permalink'] ?? ''),
            'icon' => '',
        ];
    }

    $cached = $list;
    return $cached;
}

function clarity_posts_cache_store(?array $map = null): array
{
    static $cache = [];
    if (is_array($map)) {
        foreach ($map as $cid => $postObj) {
            $cidInt = (int) $cid;
            if ($cidInt > 0 && is_object($postObj)) {
                $cache[$cidInt] = $postObj;
            }
        }
    }
    return $cache;
}

function clarity_posts_by_cids(array $cids, string $aliasPrefix): array
{
    $cids = array_values(array_unique(array_filter(array_map('intval', $cids), function ($cid) {
        return $cid > 0;
    })));
    if (empty($cids)) {
        return [];
    }

    $cachedMap = clarity_posts_cache_store();
    $missing = array_values(array_diff($cids, array_keys($cachedMap)));

    if (!empty($missing)) {
        $db = clarity_db();
        if ($db) {
            try {
                $query = $db->select()
                    ->from('table.contents')
                    ->where('table.contents.cid IN ?', $missing)
                    ->where('table.contents.type = ?', 'post')
                    ->where('table.contents.status = ?', 'publish')
                    ->where("table.contents.password IS NULL OR table.contents.password = ''");
                $widget = clarity_contents_from($aliasPrefix . '_' . md5(implode(',', $missing)), $query);
                if ($widget && $widget->have()) {
                    $fetched = [];
                    while ($widget->next()) {
                        $cid = (int) ($widget->cid ?? 0);
                        if ($cid > 0) {
                            $fetched[$cid] = clone $widget;
                        }
                    }
                    $cachedMap = clarity_posts_cache_store($fetched);
                }
            } catch (\Throwable $e) {
                $fetched = [];
                foreach ($missing as $cid) {
                    try {
                        $w = \Typecho\Widget::widget('Widget_Archive@' . $aliasPrefix . '_' . $cid, 'type=post', 'cid=' . $cid);
                        if ($w->have()) {
                            $w->next();
                            $fetched[$cid] = clone $w;
                        }
                    } catch (\Throwable $inner) {
                        continue;
                    }
                }
                $cachedMap = clarity_posts_cache_store($fetched);
            }
        }
    }

    $ordered = [];
    foreach ($cids as $cid) {
        if (isset($cachedMap[$cid])) {
            $ordered[] = $cachedMap[$cid];
        }
    }
    return $ordered;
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

    clarity_posts_preload($featuredPosts, [
        'fields' => true,
        'views' => false,
        'authors' => false,
        'categories' => false,
    ]);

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

function clarity_fields_cache_store(?array $map = null): array
{
    static $cache = [];
    if (is_array($map)) {
        foreach ($map as $cid => $fields) {
            $cidInt = (int) $cid;
            if ($cidInt > 0 && is_array($fields)) {
                $cache[$cidInt] = $fields;
            }
        }
    }
    return $cache;
}

function clarity_fields_preload(array $cids): array
{
    $cids = array_values(array_unique(array_filter(array_map('intval', $cids), function ($cid) {
        return $cid > 0;
    })));
    $current = clarity_fields_cache_store();
    if (empty($cids)) {
        return $current;
    }

    $missing = array_values(array_diff($cids, array_keys($current)));
    if (empty($missing)) {
        return $current;
    }

    $fetched = [];
    foreach ($missing as $cid) {
        $fetched[$cid] = [];
    }

    try {
        $db = \Typecho\Db::get();
        $rows = $db->fetchAll(
            $db->select('cid', 'name', 'type', 'str_value', 'int_value', 'float_value')
                ->from('table.fields')
                ->where('cid IN ?', $missing)
        );
        foreach ($rows as $row) {
            $cid = (int) ($row['cid'] ?? 0);
            $name = (string) ($row['name'] ?? '');
            if ($cid <= 0 || $name === '') {
                continue;
            }
            $type = (string) ($row['type'] ?? 'str');
            if ($type === 'int') {
                $val = (string) ($row['int_value'] ?? '');
            } elseif ($type === 'float') {
                $val = (string) ($row['float_value'] ?? '');
            } else {
                $val = (string) ($row['str_value'] ?? '');
            }
            $fetched[$cid][$name] = $val;
        }
    } catch (\Throwable $e) {
        return $current;
    }

    return clarity_fields_cache_store($fetched);
}

function clarity_authors_cache_store(?array $map = null): array
{
    static $cache = [];
    if (is_array($map)) {
        foreach ($map as $uid => $author) {
            $uidInt = (int) $uid;
            if ($uidInt > 0 && is_array($author)) {
                $cache[$uidInt] = $author;
            }
        }
    }
    return $cache;
}

function clarity_authors_preload(array $posts): array
{
    $uids = [];
    foreach ($posts as $post) {
        if (is_object($post) && isset($post->authorId)) {
            $uid = (int) $post->authorId;
            if ($uid > 0) {
                $uids[] = $uid;
            }
        }
    }
    $uids = array_values(array_unique($uids));
    $current = clarity_authors_cache_store();
    if (empty($uids)) {
        return $current;
    }

    $missing = array_values(array_diff($uids, array_keys($current)));
    if (empty($missing)) {
        return $current;
    }

    $fetched = [];
    foreach ($missing as $uid) {
        $fetched[$uid] = [];
    }

    try {
        $db = \Typecho\Db::get();
        $options = \Typecho\Widget::widget('Widget_Options');
        $indexBase = (string) ($options->index ?? '');
        $rows = $db->fetchAll(
            $db->select('uid', 'name', 'screenName', 'mail', 'url')
                ->from('table.users')
                ->where('uid IN ?', $missing)
        );
        foreach ($rows as $row) {
            $uid = (int) ($row['uid'] ?? 0);
            if ($uid <= 0) {
                continue;
            }
            $permalink = \Typecho\Router::url('author', $row, $indexBase);
            $fetched[$uid] = [
                'uid' => $uid,
                'name' => (string) ($row['name'] ?? ''),
                'screenName' => (string) (($row['screenName'] ?? '') !== '' ? $row['screenName'] : ($row['name'] ?? '')),
                'mail' => (string) ($row['mail'] ?? ''),
                'permalink' => (string) $permalink,
            ];
        }
    } catch (\Throwable $e) {
        return $current;
    }

    return clarity_authors_cache_store($fetched);
}

function clarity_category_catalog(): array
{
    static $catalog = null;
    if ($catalog !== null) {
        return $catalog;
    }

    $catalog = [];
    try {
        $widget = \Typecho\Widget::widget('Widget_Metas_Category_List');
        if ($widget && method_exists($widget, 'toArray')) {
            $rows = $widget->toArray(['mid', 'name', 'slug', 'parent', 'order', 'permalink']);
            foreach ($rows as $row) {
                $mid = (int) ($row['mid'] ?? 0);
                if ($mid <= 0) {
                    continue;
                }
                $catalog[$mid] = [
                    'mid' => $mid,
                    'name' => (string) ($row['name'] ?? ''),
                    'slug' => (string) ($row['slug'] ?? ''),
                    'parent' => (int) ($row['parent'] ?? 0),
                    'order' => (int) ($row['order'] ?? 0),
                    'permalink' => (string) ($row['permalink'] ?? ''),
                ];
            }
        }
    } catch (\Throwable $e) {
        $catalog = [];
    }

    return $catalog;
}

function clarity_categories_cache_store(?array $map = null): array
{
    static $cache = [];
    if (is_array($map)) {
        foreach ($map as $cid => $cats) {
            $cidInt = (int) $cid;
            if ($cidInt > 0 && is_array($cats)) {
                $cache[$cidInt] = $cats;
            }
        }
    }
    return $cache;
}

function clarity_categories_preload(array $cids): array
{
    $cids = array_values(array_unique(array_filter(array_map('intval', $cids), function ($cid) {
        return $cid > 0;
    })));
    $current = clarity_categories_cache_store();
    if (empty($cids)) {
        return $current;
    }

    $missing = array_values(array_diff($cids, array_keys($current)));
    if (empty($missing)) {
        return $current;
    }

    $catalog = clarity_category_catalog();
    $fetched = [];
    foreach ($missing as $cid) {
        $fetched[$cid] = [];
    }

    if (empty($catalog)) {
        return clarity_categories_cache_store($fetched);
    }

    try {
        $db = \Typecho\Db::get();
        $rows = $db->fetchAll(
            $db->select('cid', 'mid')
                ->from('table.relationships')
                ->where('cid IN ?', $missing)
        );
        foreach ($rows as $row) {
            $cid = (int) ($row['cid'] ?? 0);
            $mid = (int) ($row['mid'] ?? 0);
            if ($cid > 0 && isset($catalog[$mid])) {
                $fetched[$cid][] = $catalog[$mid];
            }
        }
        foreach ($fetched as $cid => &$cats) {
            if (count($cats) > 1) {
                usort($cats, static function ($a, $b) {
                    $order = ($a['order'] ?? 0) <=> ($b['order'] ?? 0);
                    return $order !== 0 ? $order : (($a['mid'] ?? 0) <=> ($b['mid'] ?? 0));
                });
            }
        }
        unset($cats);
    } catch (\Throwable $e) {
        return $current;
    }

    return clarity_categories_cache_store($fetched);
}

function clarity_posts_preload(array $posts, array $options = []): void
{
    if (empty($posts)) {
        return;
    }

    $cids = [];
    foreach ($posts as $post) {
        if (is_object($post) && isset($post->cid)) {
            $cid = (int) $post->cid;
            if ($cid > 0) {
                $cids[] = $cid;
            }
        }
    }
    $cids = array_values(array_unique($cids));
    if (empty($cids)) {
        return;
    }

    if (!array_key_exists('fields', $options) || !empty($options['fields'])) {
        clarity_fields_preload($cids);
    }
    if (!array_key_exists('views', $options) || !empty($options['views'])) {
        if (function_exists('clarity_views_preload')) {
            clarity_views_preload($cids, $posts);
        }
    }
    if (!empty($options['authors'])) {
        clarity_authors_preload($posts);
    }
    if (!empty($options['categories'])) {
        clarity_categories_preload($cids);
    }
}

function clarity_post_route_needs_category(): bool
{
    static $needed = null;
    if ($needed !== null) {
        return $needed;
    }

    $needed = true;
    try {
        if (class_exists('\\Typecho\\Router') && method_exists('\\Typecho\\Router', 'get')) {
            $route = \Typecho\Router::get('post');
            if (is_array($route) && isset($route['params']) && is_array($route['params'])) {
                $needed = in_array('category', $route['params'], true)
                    || in_array('directory', $route['params'], true);
            }
        }
    } catch (\Throwable $e) {
        $needed = true;
    }

    return $needed;
}

function clarity_build_post_permalink(array $row, array $categoryMap = []): string
{
    $options = \Typecho\Widget::widget('Widget_Options');
    $indexBase = (string) ($options->index ?? '');
    $cid = (int) ($row['cid'] ?? 0);
    $created = (int) ($row['created'] ?? 0);
    $routeRow = $row;
    $catSlug = (string) ($categoryMap[$cid] ?? '');
    $routeRow['category'] = $catSlug;
    $routeRow['directory'] = $catSlug;
    if ($created > 0) {
        $dateObj = new \Typecho\Date($created);
        $routeRow['year'] = $dateObj->format('Y');
        $routeRow['month'] = $dateObj->format('m');
        $routeRow['day'] = $dateObj->format('d');
    }
    $type = (string) ($row['type'] ?? 'post');
    return (string) \Typecho\Router::url($type, $routeRow, $indexBase);
}

function clarity_get_custom_field_value($post, string $key): string
{
    if (!is_object($post)) {
        return '';
    }
    $cid = isset($post->cid) ? (int) $post->cid : 0;
    if ($cid > 0) {
        $preloaded = clarity_fields_cache_store();
        if (array_key_exists($cid, $preloaded)) {
            return trim((string) ($preloaded[$cid][$key] ?? ''));
        }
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
    $name = '';
    $email = '';
    $permalinkRaw = '';

    $uid = (is_object($post) && isset($post->authorId)) ? (int) $post->authorId : 0;
    $preloaded = $uid > 0 ? clarity_authors_cache_store() : [];
    if ($uid > 0 && array_key_exists($uid, $preloaded)) {
        $authorRow = $preloaded[$uid];
        if (empty($authorRow)) {
            return;
        }
        $name = (string) ($authorRow['screenName'] ?? '');
        $email = (string) ($authorRow['mail'] ?? '');
        $permalinkRaw = (string) ($authorRow['permalink'] ?? '');
    } else {
        if (!isset($post->author)) {
            return;
        }
        $author = $post->author;
        $name = (string) ($author->screenName ?? '');
        $email = (string) ($author->mail ?? '');
        $permalinkRaw = (string) ($author->permalink ?? '');
    }

    if ($name === '') {
        return;
    }
    $avatar = '';
    if ($email !== '') {
        $avatar = \Typecho\Common::gravatarUrl($email, 64, 'X', 'mp', clarity_is_https());
    }
    $permalink = htmlspecialchars(clarity_safe_url($permalinkRaw, '#'), ENT_QUOTES, 'UTF-8');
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

            <?php if ($showCategory): ?>
              <?php
              $cid = isset($post->cid) ? (int) $post->cid : 0;
              $preloadedCats = $cid > 0 ? clarity_categories_cache_store() : [];
              if ($cid > 0 && array_key_exists($cid, $preloadedCats)) {
                  $catItems = $preloadedCats[$cid];
                  if (!empty($catItems)):
                      $links = [];
                      foreach ($catItems as $catItem) {
                          $catHref = htmlspecialchars(clarity_safe_url((string) ($catItem['permalink'] ?? ''), '#'), ENT_QUOTES, 'UTF-8');
                          $catName = htmlspecialchars((string) ($catItem['name'] ?? ''), ENT_QUOTES, 'UTF-8');
                          $links[] = '<a href="' . $catHref . '">' . $catName . '</a>';
                      }
                      ?>
                      <span class="info-item article-category">
                        <span class="icon-[ph--folder-bold]"></span>
                        <?php echo implode(',', $links); ?>
                      </span>
                  <?php
                  endif;
              } elseif ($post->categories) {
                  ?>
                  <span class="info-item article-category">
                    <span class="icon-[ph--folder-bold]"></span>
                    <?php $post->category(','); ?>
                  </span>
                  <?php
              }
              ?>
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

function clarity_site_post_stats(?array $prime = null): array
{
    static $stats = null;
    if (is_array($prime)) {
        $stats = [
            'count' => max(0, (int) ($prime['count'] ?? 0)),
            'latest' => isset($prime['latest']) ? (int) $prime['latest'] : 0,
        ];
        return $stats;
    }
    if ($stats !== null) {
        return $stats;
    }

    $stats = ['count' => 0, 'latest' => 0];
    try {
        $db = \Typecho\Db::get();
        $options = \Typecho\Widget::widget('Widget_Options');
        $row = $db->fetchRow(
            $db->select(['COUNT(cid)' => 'post_count', 'MAX(created)' => 'latest_created'])
                ->from('table.contents')
                ->where('table.contents.type = ?', 'post')
                ->where('table.contents.status = ?', 'publish')
                ->where('table.contents.created < ?', $options->time)
        );
        if (is_array($row)) {
            $stats['count'] = max(0, (int) ($row['post_count'] ?? 0));
            $stats['latest'] = max(0, (int) ($row['latest_created'] ?? 0));
        }
    } catch (\Throwable $e) {
    }
    return $stats;
}

function clarity_get_latest_post_time(): ?string
{
    $stats = clarity_site_post_stats();
    if (!empty($stats['latest'])) {
        return (new \Typecho\Date((int) $stats['latest']))->format('c');
    }
    return null;
}

function clarity_get_post_count(): int
{
    $stats = clarity_site_post_stats();
    return (int) ($stats['count'] ?? 0);
}

function clarity_should_show_toc($widget, string $type): bool
{
    $globalEnabled = $type === 'post'
        ? clarity_bool(clarity_opt('enable_post_toc', '1'))
        : clarity_bool(clarity_opt('enable_page_toc', '0'));

    $hasField = false;
    $fieldValue = null;
    try {
        $fields = is_object($widget) ? $widget->fields : null;
        if ($fields instanceof \Typecho\Config) {
            $data = $fields->toArray();
            if (array_key_exists('toc', $data)) {
                $hasField = true;
                $fieldValue = $data['toc'];
            }
        } elseif (is_array($fields) && array_key_exists('toc', $fields)) {
            $hasField = true;
            $fieldValue = $fields['toc'];
        } elseif (is_object($fields) && isset($fields->toc)) {
            $hasField = true;
            $fieldValue = $fields->toc;
        }
    } catch (\Throwable $e) {
    }

    if ($type === 'page') {
        if ($hasField) {
            return clarity_bool($fieldValue, $globalEnabled);
        }
        return $globalEnabled;
    }

    if (!$globalEnabled) {
        return false;
    }
    if ($hasField) {
        return clarity_bool($fieldValue, $globalEnabled);
    }
    return $globalEnabled;
}
