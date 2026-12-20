<?php
if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

function clarity_fs_path_inside(string $path, string $root): bool
{
    $pathReal = realpath($path);
    $rootReal = realpath($root);
    if ($pathReal === false || $rootReal === false) {
        return false;
    }

    $pathNorm = rtrim(str_replace('\\', '/', $pathReal), '/');
    $rootNorm = rtrim(str_replace('\\', '/', $rootReal), '/');
    return $pathNorm === $rootNorm || strpos($pathNorm, $rootNorm . '/') === 0;
}

function clarity_fs_mkdir(string $dir): bool
{
    if (is_dir($dir)) {
        return true;
    }
    if (@mkdir($dir, 0755, true)) {
        return true;
    }
    return is_dir($dir);
}

function clarity_fs_remove_tree(string $path, string $allowedRoot = ''): bool
{
    if ($path === '' || !file_exists($path)) {
        return true;
    }
    if ($allowedRoot !== '' && !clarity_fs_path_inside($path, $allowedRoot)) {
        return false;
    }

    if (is_file($path) || is_link($path)) {
        return @unlink($path);
    }

    $items = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($items as $item) {
        $itemPath = $item->getPathname();
        if ($item->isDir() && !$item->isLink()) {
            if (!@rmdir($itemPath)) {
                return false;
            }
        } else {
            if (!@unlink($itemPath)) {
                return false;
            }
        }
    }

    return @rmdir($path);
}

function clarity_is_allowed_github_url(string $url): bool
{
    $parts = parse_url(trim($url));
    if (!is_array($parts)) {
        return false;
    }
    $scheme = strtolower((string) ($parts['scheme'] ?? ''));
    $host = strtolower((string) ($parts['host'] ?? ''));
    if ($scheme !== 'https' || $host === '') {
        return false;
    }
    $allowedHosts = [
        'api.github.com',
        'github.com',
        'codeload.github.com',
        'objects.githubusercontent.com',
        'release-assets.githubusercontent.com',
    ];
    return in_array($host, $allowedHosts, true);
}

function clarity_http_get_json(string $url, array $headers = [], int $timeout = 8, bool $includeErrorBody = false): ?array
{
    if (!preg_match('#^https://#i', trim($url))) {
        return null;
    }

    $response = '';
    $headerLines = [];
    foreach ($headers as $name => $value) {
        $headerLines[] = $name . ': ' . $value;
    }

    $hasCurl = function_exists('curl_init');
    if ($hasCurl) {
        $ch = curl_init($url);
        $userAgent = isset($headers['User-Agent']) ? (string) $headers['User-Agent'] : 'Typecho-Clarity';
        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => min(5, $timeout),
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => $headerLines,
            CURLOPT_USERAGENT => $userAgent,
        ];
        if (defined('CURLPROTO_HTTPS')) {
            $opts[CURLOPT_PROTOCOLS] = CURLPROTO_HTTPS;
            $opts[CURLOPT_REDIR_PROTOCOLS] = CURLPROTO_HTTPS;
        }
        curl_setopt_array($ch, $opts);
        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if (PHP_VERSION_ID < 80000) {
            curl_close($ch);
        }
        if (!$includeErrorBody && ($httpCode < 200 || $httpCode >= 300)) {
            $response = '';
        }
    }

    // A weather request may return a location error as JSON with HTTP 4xx.
    // Do not repeat that request (or a timeout) through a second transport.
    if (!$hasCurl || (!$includeErrorBody && (!is_string($response) || $response === ''))) {
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'header' => implode("\r\n", $headerLines),
                'timeout' => $timeout,
                'ignore_errors' => $includeErrorBody,
                'max_redirects' => 5,
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
            ],
        ]);
        $response = @file_get_contents($url, false, $context);
    }

    if (!is_string($response) || $response === '') {
        return null;
    }
    $data = json_decode($response, true);
    return is_array($data) ? $data : null;
}

function clarity_http_download_file(string $url, array $headers, string $target, int $timeout = 20): bool
{
    if (!clarity_is_allowed_github_url($url)) {
        return false;
    }

    $targetDir = dirname($target);
    if (!clarity_fs_mkdir($targetDir) || !is_writable($targetDir)) {
        return false;
    }

    if (function_exists('curl_init')) {
        $fp = @fopen($target, 'wb');
        if ($fp === false) {
            return false;
        }

        $headerLines = [];
        foreach ($headers as $name => $value) {
            $headerLines[] = $name . ': ' . $value;
        }

        $ch = curl_init($url);
        $userAgent = isset($headers['User-Agent']) ? (string) $headers['User-Agent'] : 'Typecho-Clarity';
        $opts = [
            CURLOPT_FILE => $fp,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => min(10, $timeout),
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => $headerLines,
            CURLOPT_USERAGENT => $userAgent,
            CURLOPT_FAILONERROR => true,
        ];
        if (defined('CURLPROTO_HTTPS')) {
            $opts[CURLOPT_PROTOCOLS] = CURLPROTO_HTTPS;
            $opts[CURLOPT_REDIR_PROTOCOLS] = CURLPROTO_HTTPS;
        }
        curl_setopt_array($ch, $opts);
        $result = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $effectiveUrl = (string) curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
        curl_close($ch);
        fclose($fp);

        if (
            $result === false ||
            $httpCode < 200 ||
            $httpCode >= 300 ||
            ($effectiveUrl !== '' && !clarity_is_allowed_github_url($effectiveUrl)) ||
            !is_file($target) ||
            filesize($target) === 0
        ) {
            @unlink($target);
            return false;
        }
        return true;
    }

    $headerLines = [];
    foreach ($headers as $name => $value) {
        $headerLines[] = $name . ': ' . $value;
    }
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'header' => implode("\r\n", $headerLines),
            'timeout' => $timeout,
            'max_redirects' => 5,
            'ignore_errors' => false,
        ],
        'ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
        ],
    ]);
    $data = @file_get_contents($url, false, $context);
    if (!is_string($data) || $data === '') {
        @unlink($target);
        return false;
    }
    if (@file_put_contents($target, $data) === false || filesize($target) === 0) {
        @unlink($target);
        return false;
    }
    return true;
}

function clarity_zip_extract_safe(string $zipFile, string $destination, ?string &$error = null): bool
{
    $error = '';
    if (!class_exists('ZipArchive')) {
        $error = _t('当前环境不支持 ZipArchive');
        return false;
    }

    if (!is_file($zipFile)) {
        $error = _t('更新包不存在');
        return false;
    }

    if (!clarity_fs_mkdir($destination)) {
        $error = _t('无法创建解压目录');
        return false;
    }

    $zip = new ZipArchive();
    if ($zip->open($zipFile) !== true) {
        $error = _t('无法打开更新包');
        return false;
    }

    $maxFiles = 2000;
    $maxTotalBytes = 100 * 1024 * 1024; // 100MB zip-bomb protection
    if ($zip->numFiles > $maxFiles) {
        $zip->close();
        $error = _t('更新包文件数量异常');
        return false;
    }

    $totalSize = 0;
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $stat = $zip->statIndex($i);
        if (!is_array($stat)) {
            continue;
        }
        $name = str_replace('\\', '/', (string) ($stat['name'] ?? ''));
        if ($name === '') {
            continue;
        }
        if (strpos($name, "\0") !== false || preg_match('#(^/|^[A-Za-z]:|(^|/)\.\.(/|$))#', $name)) {
            $zip->close();
            $error = _t('更新包包含非法路径');
            return false;
        }

        // Reject Unix symlinks inside ZIP archives
        $opsys = 0;
        $attr = 0;
        if (method_exists($zip, 'getExternalAttributesIndex') && $zip->getExternalAttributesIndex($i, $opsys, $attr)) {
            $unixMode = ($attr >> 16) & 0170000;
            if ($unixMode === 0120000) {
                $zip->close();
                $error = _t('更新包包含不支持的符号链接');
                return false;
            }
        }

        $totalSize += max(0, (int) ($stat['size'] ?? 0));
        if ($totalSize > $maxTotalBytes) {
            $zip->close();
            $error = _t('更新包解压体积超出限制');
            return false;
        }
    }

    if (!$zip->extractTo($destination)) {
        $zip->close();
        $error = _t('更新包解压失败');
        return false;
    }
    $zip->close();
    return true;
}

function clarity_normalize_update_version(string $version): string
{
    $normalized = preg_replace('/^[vV]\s*/', '', trim($version));
    return is_string($normalized) ? trim($normalized) : '';
}

function clarity_theme_index_info(string $indexFile): ?array
{
    if (!is_file($indexFile)) {
        return null;
    }

    $content = @file_get_contents($indexFile);
    if (!is_string($content) || $content === '') {
        return null;
    }

    $tokens = token_get_all(ltrim($content, "\xEF\xBB\xBF"));
    $doc = '';
    foreach ($tokens as $token) {
        if (is_array($token) && $token[0] === T_DOC_COMMENT) {
            $doc = (string) $token[1];
            break;
        }
    }

    if ($doc === '') {
        return null;
    }

    $info = [
        'package' => '',
        'version' => '',
    ];
    foreach (preg_split('/\r\n|\r|\n/', $doc) ?: [] as $line) {
        $line = trim((string) $line, " \t/*");
        if (preg_match('/@package\s+(.+)/i', $line, $match)) {
            $info['package'] = trim((string) $match[1]);
            continue;
        }
        if (preg_match('/@version\s+(.+)/i', $line, $match)) {
            $info['version'] = trim((string) $match[1]);
        }
    }

    return $info['package'] !== '' ? $info : null;
}

function clarity_find_extracted_theme_source(string $extractBase, string $expectedVersion, ?string &$error = null): ?array
{
    $error = '';
    if (!is_dir($extractBase)) {
        $error = _t('更新包解压目录不存在');
        return null;
    }

    $candidates = [$extractBase];
    foreach (scandir($extractBase) ?: [] as $name) {
        if ($name === '.' || $name === '..' || $name === '__MACOSX') {
            continue;
        }
        $path = $extractBase . DIRECTORY_SEPARATOR . $name;
        if (is_dir($path)) {
            $candidates[] = $path;
        }
    }

    $current = clarity_normalize_update_version((string) CLARITY_VERSION);
    $expected = clarity_normalize_update_version($expectedVersion);
    foreach ($candidates as $candidate) {
        $indexFile = rtrim($candidate, '\\/') . DIRECTORY_SEPARATOR . 'index.php';
        $info = clarity_theme_index_info($indexFile);
        if (!is_array($info)) {
            continue;
        }

        $package = (string) ($info['package'] ?? '');
        if (!preg_match('/\bclarity\b/i', $package)) {
            continue;
        }

        $version = clarity_normalize_update_version((string) ($info['version'] ?? ''));
        if ($version === '') {
            $error = _t('更新包 index.php 缺少主题版本号');
            continue;
        }

        if ($current !== '' && !version_compare($version, $current, '>')) {
            $error = _t('更新包版本未高于当前版本：%s', $version);
            continue;
        }

        if ($expected !== '' && version_compare($version, $expected, '<')) {
            $error = _t('更新包版本与远程版本不一致：%s', $version);
            continue;
        }

        return [
            'path' => $candidate,
            'package' => $package,
            'version' => $version,
        ];
    }

    if ($error === '') {
        $error = _t('更新包中没有找到有效的 Clarity 主题目录');
    }
    return null;
}

function clarity_github_repo_is_valid(string $repo): bool
{
    return (bool) preg_match('/^[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+$/', trim($repo));
}

function clarity_github_api_headers(): array
{
    return [
        'User-Agent' => 'Typecho-Clarity',
        'Accept' => 'application/vnd.github+json',
    ];
}

function clarity_github_pick_latest_tag(array $tags): ?array
{
    $fallback = null;
    $best = null;
    $bestVersion = '';

    foreach ($tags as $tag) {
        if (!is_array($tag)) {
            continue;
        }
        $name = (string) ($tag['name'] ?? '');
        if ($name === '') {
            continue;
        }
        if ($fallback === null) {
            $fallback = $tag;
        }

        $version = clarity_normalize_update_version($name);
        if ($version === '' || !preg_match('/^\d+(?:\.\d+)*/', $version)) {
            continue;
        }

        if ($best === null || version_compare($version, $bestVersion, '>')) {
            $best = $tag;
            $bestVersion = $version;
        }
    }

    return $best ?: $fallback;
}

function clarity_github_latest_package(string $repo): ?array
{
    $repo = trim($repo);
    if (!clarity_github_repo_is_valid($repo)) {
        return null;
    }

    $headers = clarity_github_api_headers();
    $release = clarity_http_get_json('https://api.github.com/repos/' . $repo . '/releases/latest', $headers, 8);
    $releaseTag = is_array($release) ? (string) ($release['tag_name'] ?? $release['name'] ?? '') : '';
    if ($releaseTag !== '') {
        $releaseZip = (string) ($release['zipball_url'] ?? '');
        if ($releaseZip === '' || !clarity_is_allowed_github_url($releaseZip)) {
            $encodedTag = rawurlencode($releaseTag);
            $releaseZip = 'https://api.github.com/repos/' . $repo . '/zipball/' . $encodedTag;
        }
        $htmlUrl = (string) ($release['html_url'] ?? '');
        if ($htmlUrl !== '' && !clarity_is_allowed_github_url($htmlUrl)) {
            $htmlUrl = 'https://github.com/' . $repo . '/releases/tag/' . rawurlencode($releaseTag);
        }
        return [
            'tag_name' => $releaseTag,
            'html_url' => $htmlUrl,
            'published_at' => (string) ($release['published_at'] ?? ''),
            'zipball_url' => $releaseZip,
            'source' => 'release',
        ];
    }

    $tags = clarity_http_get_json('https://api.github.com/repos/' . $repo . '/tags?per_page=50', $headers, 8);
    if (!is_array($tags)) {
        return null;
    }

    $tag = clarity_github_pick_latest_tag($tags);
    if (!is_array($tag)) {
        return null;
    }

    $tagName = (string) ($tag['name'] ?? '');
    if ($tagName === '') {
        return null;
    }

    $encodedTag = rawurlencode($tagName);
    $tagZip = (string) ($tag['zipball_url'] ?? '');
    if ($tagZip === '' || !clarity_is_allowed_github_url($tagZip)) {
        $tagZip = 'https://api.github.com/repos/' . $repo . '/zipball/' . $encodedTag;
    }
    return [
        'tag_name' => $tagName,
        'html_url' => 'https://github.com/' . $repo . '/tree/' . $encodedTag,
        'published_at' => '',
        'zipball_url' => $tagZip,
        'source' => 'tag',
    ];
}

function clarity_fs_copy_tree(string $source, string $destination, ?string &$error = null): bool
{
    $error = '';
    if (!is_dir($source)) {
        $error = _t('更新包源目录不存在');
        return false;
    }
    if (!clarity_fs_mkdir($destination)) {
        $error = _t('无法创建目标目录');
        return false;
    }

    $sourceLength = strlen(rtrim($source, '\\/')) + 1;
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );

    foreach ($iterator as $item) {
        $srcPath = $item->getPathname();
        $relative = substr($srcPath, $sourceLength);
        if ($relative === false || $relative === '') {
            continue;
        }

        // Skip VCS metadata if copying backup
        if ($relative === '.git' || strpos($relative, '.git' . DIRECTORY_SEPARATOR) === 0 || strpos($relative, '.git/') === 0) {
            continue;
        }

        $destPath = rtrim($destination, '\\/') . DIRECTORY_SEPARATOR . $relative;
        if ($item->isLink()) {
            $error = _t('更新包包含链接文件：%s', $relative);
            return false;
        }

        if ($item->isDir() && !$item->isLink()) {
            if (!is_dir($destPath) && !@mkdir($destPath, 0755, true) && !is_dir($destPath)) {
                $error = _t('无法创建目录：%s', $relative);
                return false;
            }
            continue;
        }

        $destDir = dirname($destPath);
        if (!is_dir($destDir) && !@mkdir($destDir, 0755, true) && !is_dir($destDir)) {
            $error = _t('无法创建目录：%s', $relative);
            return false;
        }

        if (is_dir($destPath)) {
            $error = _t('目标路径已被目录占用：%s', $relative);
            return false;
        }

        $tmpPath = $destPath . '.clarity-tmp-' . uniqid('', true);
        if (is_file($tmpPath) || is_link($tmpPath)) {
            @unlink($tmpPath);
        }
        if (!@copy($srcPath, $tmpPath)) {
            @unlink($tmpPath);
            $error = _t('无法复制文件：%s', $relative);
            return false;
        }

        // Prefer atomic rename without pre-unlinking; fallback to unlink+rename on Windows
        if (!@rename($tmpPath, $destPath)) {
            if ((is_file($destPath) || is_link($destPath)) && @unlink($destPath) && @rename($tmpPath, $destPath)) {
                // Replaced successfully
            } else {
                @unlink($tmpPath);
                $error = _t('无法覆盖文件：%s', $relative);
                return false;
            }
        }

        $perms = @fileperms($srcPath);
        if ($perms !== false) {
            @chmod($destPath, ($perms & 0755) ?: 0644);
        }
        $mtime = @filemtime($srcPath);
        if ($mtime !== false) {
            @touch($destPath, $mtime);
        }
    }

    return true;
}

function clarity_theme_install_latest_release(string $repo, ?string &$error = null): ?array
{
    $error = '';
    $repo = trim($repo);
    if (!clarity_github_repo_is_valid($repo)) {
        $error = _t('更新仓库地址无效');
        return null;
    }

    $package = clarity_github_latest_package($repo);
    if (!is_array($package)) {
        $error = _t('无法获取最新更新包');
        return null;
    }

    $latest = clarity_normalize_update_version((string) ($package['tag_name'] ?? ''));
    if ($latest === '') {
        $error = _t('更新版本号无效');
        return null;
    }

    $current = clarity_normalize_update_version((string) CLARITY_VERSION);
    if ($current !== '' && !version_compare($latest, $current, '>')) {
        $error = _t('当前已经是最新版本');
        return null;
    }

    $zipUrl = trim((string) ($package['zipball_url'] ?? ''));
    if ($zipUrl === '' || !clarity_is_allowed_github_url($zipUrl)) {
        $error = _t('更新包下载地址不受信任');
        return null;
    }

    $themeDir = dirname(__DIR__);
    $themeDirReal = realpath($themeDir);
    if ($themeDirReal !== false) {
        $themeDir = $themeDirReal;
    }

    if (!is_dir($themeDir) || !is_writable($themeDir)) {
        $error = _t('当前主题目录不可写：%s', $themeDir);
        return null;
    }

    $baseDir = sys_get_temp_dir();
    if (!is_dir($baseDir) || !is_writable($baseDir)) {
        $error = _t('系统临时目录不可写');
        return null;
    }

    $workDir = rtrim($baseDir, '\\/') . DIRECTORY_SEPARATOR . 'clarity-update-' . uniqid('', true);
    $extractDir = $workDir . DIRECTORY_SEPARATOR . 'extract';
    $backupDir = $workDir . DIRECTORY_SEPARATOR . 'rollback-backup';
    $zipFile = $workDir . DIRECTORY_SEPARATOR . 'package.zip';
    if (!clarity_fs_mkdir($extractDir)) {
        $error = _t('无法创建临时工作目录');
        return null;
    }

    try {
        if (!clarity_http_download_file($zipUrl, clarity_github_api_headers(), $zipFile, 30)) {
            $error = _t('更新包下载失败');
            return null;
        }

        $extractBase = $extractDir . DIRECTORY_SEPARATOR . 'payload';
        if (!clarity_fs_mkdir($extractBase)) {
            $error = _t('无法准备解压目录');
            return null;
        }

        $zipError = '';
        if (!clarity_zip_extract_safe($zipFile, $extractBase, $zipError)) {
            $error = $zipError !== '' ? $zipError : _t('更新包解压失败');
            return null;
        }

        $sourceError = '';
        $sourceInfo = clarity_find_extracted_theme_source($extractBase, $latest, $sourceError);
        if (!is_array($sourceInfo) || empty($sourceInfo['path'])) {
            $error = $sourceError !== '' ? $sourceError : _t('更新包结构异常');
            return null;
        }

        // Snapshot current theme files before overwriting so we can rollback on partial failure
        $backupError = '';
        $hasBackup = clarity_fs_copy_tree($themeDir, $backupDir, $backupError);

        $sourceRoot = (string) $sourceInfo['path'];
        $copyError = '';
        if (!clarity_fs_copy_tree($sourceRoot, $themeDir, $copyError)) {
            if ($hasBackup) {
                $rollbackError = '';
                clarity_fs_copy_tree($backupDir, $themeDir, $rollbackError);
            }
            $error = $copyError !== '' ? $copyError : _t('覆盖主题文件失败');
            return null;
        }

        return [
            'version' => (string) ($sourceInfo['version'] ?? $latest),
            'source' => (string) ($package['source'] ?? ''),
            'download_url' => $zipUrl,
        ];
    } finally {
        clarity_fs_remove_tree($workDir, $baseDir);
    }
}

function clarity_github_update_info(string $repo, bool $allowRemote = false): ?array
{
    $repo = trim($repo);
    if ($repo === '' || !clarity_github_repo_is_valid($repo)) {
        return null;
    }

    $cacheRaw = clarity_db_get_option_value(clarity_theme_update_key());
    $cache = [];
    if (is_string($cacheRaw) && $cacheRaw !== '') {
        $decoded = json_decode($cacheRaw, true);
        if (is_array($decoded)) {
            $cache = $decoded;
        }
    }

    $cacheTime = (int) ($cache['time'] ?? 0);
    $cacheData = is_array($cache['data'] ?? null) ? $cache['data'] : null;
    $ttl = defined('CLARITY_GITHUB_UPDATE_TTL') ? (int) CLARITY_GITHUB_UPDATE_TTL : 21600;
    if ($cacheData && $cacheTime > 0 && (!$allowRemote || (time() - $cacheTime) < $ttl)) {
        $cacheData['checked_at'] = date('Y-m-d H:i:s', $cacheTime);
        return $cacheData;
    }

    if (!$allowRemote) {
        return null;
    }

    $data = clarity_github_latest_package($repo);
    if (!is_array($data)) {
        if ($cacheData) {
            $cacheData['checked_at'] = $cacheTime ? date('Y-m-d H:i:s', $cacheTime) : '';
            return $cacheData;
        }
        return null;
    }

    $tag = (string) ($data['tag_name'] ?? $data['name'] ?? '');
    $tag = clarity_normalize_update_version($tag);
    if ($tag === '') {
        if ($cacheData) {
            $cacheData['checked_at'] = $cacheTime ? date('Y-m-d H:i:s', $cacheTime) : '';
            return $cacheData;
        }
        return null;
    }
    $current = clarity_normalize_update_version((string) CLARITY_VERSION);
    $needUpdate = $tag !== '' && $current !== '' ? version_compare($tag, $current, '>') : false;

    $htmlUrl = (string) ($data['html_url'] ?? '');
    if ($htmlUrl !== '' && !clarity_is_allowed_github_url($htmlUrl)) {
        $htmlUrl = '';
    }

    $info = [
        'current' => $current,
        'latest' => $tag,
        'url' => $htmlUrl,
        'published_at' => (string) ($data['published_at'] ?? ''),
        'zipball_url' => (string) ($data['zipball_url'] ?? ''),
        'source' => (string) ($data['source'] ?? ''),
        'need_update' => $needUpdate,
    ];

    $cachePayload = clarity_json_encode_for_storage(['time' => time(), 'data' => $info]);
    if (is_string($cachePayload) && $cachePayload !== '') {
        clarity_db_set_option_value(clarity_theme_update_key(), $cachePayload);
    }

    $info['checked_at'] = date('Y-m-d H:i:s');
    return $info;
}
