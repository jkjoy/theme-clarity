<?php
/**
 * 朋友文章
 *
 * @package custom
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$isJsonRequest = $this->request->get('friends_json') === '1';
if ($this->hidden) {
    if ($isJsonRequest) {
        clarity_friends_send_json(['success' => false, 'error' => '页面已加密，无法读取。'], 403);
    }
    $this->need('page.php');
    return;
}

$pageSize = (int) clarity_opt('friends_page_size', '30');
$pageSize = max(1, min(100, $pageSize > 0 ? $pageSize : 30));
$currentPage = max(1, (int) $this->request->get('page', 1));

if ($isJsonRequest) {
    $data = clarity_friends_query($pageSize, $currentPage, false);
    if (!$data['available'] || !$data['enabled'] || $data['error'] !== '') {
        clarity_friends_send_json([
            'success' => false,
            'error' => $data['error'] !== '' ? $data['error'] : '朋友文章功能未启用。',
        ], $data['error'] !== '' ? 503 : 400);
    }
    clarity_friends_send_json([
        'success' => true,
        'items' => $data['items'],
        'page' => $data['page'],
        'pages' => $data['pages'],
        'total' => $data['total'],
        'hasNext' => $data['hasNext'],
        'nextPage' => $data['nextPage'],
    ]);
}

$title = trim((string) clarity_opt('friends_title', '朋友文章'));
if ($title === '') {
    $title = trim((string) $this->title) ?: '朋友文章';
}
$template = clarity_opt('friends_template', 'card') === 'list' ? 'list' : 'card';
$bannerDesc = trim((string) clarity_opt('friends_banner_desc', '发现更多有趣的博主。'));
$bannerImage = clarity_friends_banner_url((string) clarity_opt('friends_banner_image', ''), (string) $this->options->siteUrl);
$enableRandom = clarity_bool(clarity_opt('friends_enable_random', '1'), true);
$enableStats = clarity_bool(clarity_opt('friends_enable_stats', '0'), false);
$linksUrl = clarity_friends_links_url();

$result = clarity_friends_query($pageSize, $currentPage, $enableStats);
$items = $result['items'];
$updatedMeta = clarity_friends_format_updated((int) $result['updated']);

$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

clarity_set('showAside', true);
clarity_set('isFriendsPage', true);
clarity_set('isLinksPage', false);
clarity_set('pageTitle', $title);
$this->need('header.php');
?>

<div class="friends-page">
  <?php if (!$result['available'] || !$result['enabled']): ?>
    <div class="page-header">
      <div class="page-title">
        <span class="icon-[ph--rss-bold]"></span>
        <h1 class="text-creative"><?php echo $escape($title); ?></h1>
      </div>
    </div>
    <div class="friends-empty">
      <?php if (!$result['available']): ?>
        <span class="icon-[ph--plugs-bold]"></span>
        <p>朋友文章需要 Enhancement 插件支持</p>
        <span class="empty-hint">
          请安装并启用 Enhancement 插件（≥ 1.6.0），在插件设置中开启「朋友文章」，并在「管理 → 朋友文章」刷新订阅缓存
        </span>
      <?php else: ?>
        <span class="icon-[ph--rss-bold]"></span>
        <p>朋友文章功能未开启</p>
        <span class="empty-hint">
          请在 Enhancement 插件设置的「朋友文章」分组中开启「获取朋友的最近文章」
        </span>
      <?php endif; ?>
    </div>
  <?php elseif ($template === 'card'): ?>
    <div class="page-header">
      <div class="page-title">
        <span class="icon-[ph--rss-bold]"></span>
        <h1 class="text-creative"><?php echo $escape($title); ?></h1>
      </div>
      <div class="page-actions">
        <?php if (!empty($items)): ?>
          <span class="page-count">
            已加载 <strong id="friends-count"><?php echo count($items); ?></strong> 篇
          </span>
        <?php endif; ?>
        <?php if ($linksUrl !== ''): ?>
          <a href="<?php echo $escape($linksUrl . '#link-tabs'); ?>" class="page-action-link" title="申请友链">
            <span class="icon-[ph--handshake-bold]"></span>
            申请友链
          </a>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($enableStats): ?>
      <div class="friends-stats" id="friends-stats">
        <div class="friends-stat-item">
          <span class="friends-stat-icon icon-[ph--link-bold]"></span>
          <div class="friends-stat-info">
            <span class="friends-stat-value" id="stats-link-count"><?php echo (int) $result['linkCount']; ?></span>
            <span class="friends-stat-label">友链</span>
          </div>
        </div>
        <div class="friends-stat-item">
          <span class="friends-stat-icon icon-[ph--rss-bold]"></span>
          <div class="friends-stat-info">
            <span class="friends-stat-value" id="stats-feed-count"><?php echo $result['total'] > 0 ? $escape(number_format((int) $result['total'])) : '—'; ?></span>
            <span class="friends-stat-label">收录文章</span>
          </div>
        </div>
        <div class="friends-stat-item">
          <span class="friends-stat-icon icon-[ph--clock-bold]"></span>
          <div class="friends-stat-info">
            <span class="friends-stat-value" id="stats-last-fetch"<?php if ($updatedMeta['exact'] !== '') echo ' title="' . $escape($updatedMeta['exact']) . '"'; ?>><?php echo $escape($updatedMeta['label']); ?></span>
            <span class="friends-stat-label">上次抓取</span>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <div class="friends-list proper-height" id="friends-list">
      <?php if (!empty($items)): ?>
        <?php foreach ($items as $index => $item): ?>
          <article class="friend-card" style="--delay: <?php echo number_format($index * 0.03, 2, '.', ''); ?>s">
            <header class="friend-header">
              <a href="<?php echo $escape($item['authorUrl']); ?>" target="_blank" rel="noopener noreferrer" class="author-info">
                <?php if ($item['authorLogo'] !== ''): ?>
                  <img
                    src="<?php echo $escape($item['authorLogo']); ?>"
                    alt="<?php echo $escape($item['author']); ?>"
                    class="author-avatar"
                    loading="lazy"
                  />
                <?php else: ?>
                  <span class="author-avatar-placeholder">
                    <span class="icon-[ph--user-bold]"></span>
                  </span>
                <?php endif; ?>
                <span class="author-name"><?php echo $escape($item['author']); ?></span>
              </a>
              <?php if ($item['dateCard'] !== ''): ?>
                <time class="friend-time" datetime="<?php echo $escape($item['datetime']); ?>"><?php echo $escape($item['dateCard']); ?></time>
              <?php endif; ?>
            </header>

            <a href="<?php echo $escape($item['url']); ?>" target="_blank" rel="noopener noreferrer" class="friend-content">
              <h2 class="friend-title"><?php echo $escape($item['title']); ?></h2>
              <?php if ($item['summary'] !== ''): ?>
                <p class="friend-desc"><?php echo $escape($item['summary']); ?></p>
              <?php endif; ?>
            </a>

            <footer class="friend-footer">
              <a href="<?php echo $escape($item['url']); ?>" target="_blank" rel="noopener noreferrer" class="read-more">
                <span>阅读原文</span>
                <span class="icon-[ph--arrow-up-right-bold]"></span>
              </a>
            </footer>
          </article>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="friends-empty">
          <span class="icon-[ph--rss-bold]"></span>
          <p><?php echo $result['error'] !== '' ? $escape($result['error']) : '暂无订阅内容'; ?></p>
          <span class="empty-hint">
            <?php echo $result['error'] !== ''
                ? '请检查服务器临时目录写入权限或稍后重试'
                : '请在 Enhancement 插件「管理 → 链接」审核友链，并前往「管理 → 朋友文章」刷新订阅缓存'; ?>
          </span>
        </div>
      <?php endif; ?>
    </div>

    <?php if ($result['hasNext'] && $result['nextPage']): ?>
      <div class="friends-load-more">
        <button
          type="button"
          id="friends-load-more-btn"
          class="friends-load-more-btn"
          data-next-page="<?php echo (int) $result['nextPage']; ?>"
        >
          <span class="friends-load-more-text">加载更多</span>
        </button>
      </div>
    <?php endif; ?>
  <?php else: ?>
    <div
      class="fcircle-banner"<?php if ($bannerImage !== '') echo ' style="background-image: url(' . $escape(clarity_json_for_script($bannerImage)) . ')"'; ?>
    >
      <div class="fcircle-banner-content">
        <h1 class="fcircle-banner-title"><?php echo $escape($title); ?></h1>
        <div class="fcircle-banner-bottom">
          <p class="fcircle-banner-desc"><?php echo $escape($bannerDesc !== '' ? $bannerDesc : '发现更多有趣的博主。'); ?></p>
          <?php if (!empty($items)): ?>
            <span class="fcircle-banner-count">
              已加载 <strong id="friends-count"><?php echo count($items); ?></strong> 篇
            </span>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <?php if ($enableStats): ?>
      <div class="friends-stats" id="friends-stats">
        <div class="friends-stat-item">
          <span class="friends-stat-icon icon-[ph--link-bold]"></span>
          <div class="friends-stat-info">
            <span class="friends-stat-value" id="stats-link-count"><?php echo (int) $result['linkCount']; ?></span>
            <span class="friends-stat-label">友链</span>
          </div>
        </div>
        <div class="friends-stat-item">
          <span class="friends-stat-icon icon-[ph--rss-bold]"></span>
          <div class="friends-stat-info">
            <span class="friends-stat-value" id="stats-feed-count"><?php echo $result['total'] > 0 ? $escape(number_format((int) $result['total'])) : '—'; ?></span>
            <span class="friends-stat-label">收录文章</span>
          </div>
        </div>
        <div class="friends-stat-item">
          <span class="friends-stat-icon icon-[ph--clock-bold]"></span>
          <div class="friends-stat-info">
            <span class="friends-stat-value" id="stats-last-fetch"<?php if ($updatedMeta['exact'] !== '') echo ' title="' . $escape($updatedMeta['exact']) . '"'; ?>><?php echo $escape($updatedMeta['label']); ?></span>
            <span class="friends-stat-label">上次抓取</span>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <div class="page-fcircle proper-height">
      <?php if ($enableRandom && !empty($items)): ?>
        <div class="fcircle-random-wrapper" id="fcircle-random" style="display: none">
          <span class="fcircle-random-title">随机阅读</span>
          <a class="fcircle-random-card" href="#" target="_blank" rel="noopener noreferrer"></a>
          <button type="button" class="fcircle-random-refresh" title="换一个" aria-label="换一个">
            <span class="icon-[ph--arrows-clockwise-bold]"></span>
          </button>
        </div>
      <?php endif; ?>

      <?php if (!empty($items)): ?>
        <div class="fcircle-articles" id="friends-list">
          <?php foreach ($items as $index => $item): ?>
            <div class="fcircle-item" style="--delay: <?php echo number_format($index * 0.03, 2, '.', ''); ?>s">
              <?php if ($item['authorLogo'] !== ''): ?>
                <a href="<?php echo $escape($item['authorUrl']); ?>" target="_blank" rel="noopener noreferrer" class="fcircle-item-image">
                  <img src="<?php echo $escape($item['authorLogo']); ?>" alt="<?php echo $escape($item['author']); ?>" loading="lazy" />
                </a>
              <?php else: ?>
                <a href="<?php echo $escape($item['authorUrl']); ?>" target="_blank" rel="noopener noreferrer" class="fcircle-avatar-placeholder">
                  <span class="icon-[ph--user-bold]"></span>
                </a>
              <?php endif; ?>
              <a href="<?php echo $escape($item['url']); ?>" target="_blank" rel="noopener noreferrer" class="fcircle-item-container gradient-card">
                <div class="fcircle-item-header">
                  <span class="fcircle-item-author"><?php echo $escape($item['author']); ?></span>
                  <span class="fcircle-item-title"><?php echo $escape($item['title']); ?></span>
                  <?php if ($item['dateList'] !== ''): ?>
                    <time class="fcircle-item-date" datetime="<?php echo $escape($item['datetime']); ?>"><?php echo $escape($item['dateList']); ?></time>
                  <?php endif; ?>
                </div>
                <?php if ($item['summary'] !== ''): ?>
                  <span class="fcircle-item-desc"><?php echo $escape($item['summary']); ?></span>
                <?php endif; ?>
              </a>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="friends-empty">
          <span class="icon-[ph--rss-bold]"></span>
          <p><?php echo $result['error'] !== '' ? $escape($result['error']) : '暂无订阅内容'; ?></p>
          <span class="empty-hint">
            <?php echo $result['error'] !== ''
                ? '请检查服务器临时目录写入权限或稍后重试'
                : '请在 Enhancement 插件「管理 → 链接」审核友链，并前往「管理 → 朋友文章」刷新订阅缓存'; ?>
          </span>
        </div>
      <?php endif; ?>

      <?php if ($result['hasNext'] && $result['nextPage']): ?>
        <div class="friends-load-more">
          <button
            type="button"
            id="friends-load-more-btn"
            class="friends-load-more-btn"
            data-next-page="<?php echo (int) $result['nextPage']; ?>"
          >
            <span class="friends-load-more-text">加载更多</span>
          </button>
        </div>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</div>

<script>
  window.friendsPageConfig = <?php echo clarity_json_for_script([
      'apiUrl' => (string) $this->permalink,
      'feedLimit' => $pageSize,
      'enableRandom' => $enableRandom,
  ]); ?>;
</script>

<?php $this->need('footer.php'); ?>
