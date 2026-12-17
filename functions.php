<?php
if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

if (!defined('CLARITY_VERSION')) {
    $clarityVersion = '0.0.0';
    $indexFile = __DIR__ . '/index.php';
    $indexContent = @file_get_contents($indexFile, false, null, 0, 2048);
    if ($indexContent !== false && preg_match('/@version\s+([^\s*]+)/', $indexContent, $match)) {
        $clarityVersion = trim($match[1]);
    }
    define('CLARITY_VERSION', $clarityVersion);
}

if (!defined('CLARITY_BANGUMI_CACHE_TTL')) {
    define('CLARITY_BANGUMI_CACHE_TTL', 86400);
}

if (!defined('CLARITY_GITHUB_UPDATE_TTL')) {
    define('CLARITY_GITHUB_UPDATE_TTL', 1800);
}

if (!defined('CLARITY_GITHUB_REPO')) {
    define('CLARITY_GITHUB_REPO', 'jkjoy/Theme-Clarity');
}

require_once __DIR__ . '/inc/helpers.php';
require_once __DIR__ . '/inc/views.php';
require_once __DIR__ . '/inc/moments.php';
require_once __DIR__ . '/inc/bangumi.php';
require_once __DIR__ . '/inc/updater.php';
require_once __DIR__ . '/inc/weather.php';
require_once __DIR__ . '/inc/member.php';
require_once __DIR__ . '/inc/config.php';

function themeInit($archive)
{
    if (is_object($archive) && isset($archive->request) && method_exists($archive->request, 'get')) {
        $action = trim((string) $archive->request->get('clarity_action', ''));
        if ($action === 'weather') {
            clarity_handle_weather_proxy();
        } elseif ($action === 'member') {
            clarity_handle_member_action($archive);
        }
    }
}
