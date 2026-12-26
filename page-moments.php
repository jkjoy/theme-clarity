<?php
/**
 * 瞬间
 *
 * @package custom
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
if ($this->hidden) {
    $this->need('page.php');
    return;
}

$base = (string) $this->permalink;
$title = trim((string) clarity_opt('moments_title', '瞬间')) ?: '瞬间';
$escape = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$link = static function (array $params) use ($base) {
    return clarity_member_append_query($base, $params);
};
$feedUrl = $this->allow('feed') ? $link(['moment_feed' => 'rss']) : '';
if ($feedUrl && $this->request->get('moment_feed') === 'rss') {
    clarity_moments_feed($this, $title, $feedUrl);
}
$likeToken = $this->security->getToken('moment-like-' . $this->cid);
if ($this->request->get('moment_like') !== null) {
    clarity_moment_like($this, $likeToken);
}

$tagParam = trim((string) $this->request->get('tag', ''));
$detail = (string) $this->request->get('moment', '');
$isDetail = $detail !== '';
$list = clarity_opt('moments_template', 'card') === 'list';
$listItem = $list && !$isDetail;
$showMeta = clarity_bool(clarity_opt('moments_meta', '0'));
$pageSize = (int) clarity_opt('moments_page_size', '20');
$interactive = clarity_moments_interactive();
$allowComments = $interactive && $this->allow('comment');
$liked = $interactive ? Enhancement_MomentsHelper::likedPublicIds() : [];
$readError = false;

try {
    $result = clarity_moments_query((int) $this->request->get('page', 1), $pageSize > 0 ? $pageSize : 20, $tagParam, $detail, $base);
} catch (\Throwable $e) {
    $this->response->setStatus(503);
    $readError = true;
    $result = ['items' => [], 'totalPages' => 1, 'total' => 0];
}
$items = $result['items'];
if ($isDetail && !$items && !$readError) {
    $this->response->setStatus(404);
    $this->need('404.php');
    return;
}
$counts = [];
if ($allowComments && $items) {
    try {
        $counts = Enhancement_MomentCommentHelper::counts((int) $this->cid, array_column($items, 'mid'));
    } catch (\Throwable $e) {
        $allowComments = false;
    }
}
$authorName = (string) ($this->author->screenName ?: $this->options->title);
$authorAvatar = $this->author->mail
    ? \Typecho\Common::gravatarUrl($this->author->mail, 96, 'X', 'mp', clarity_is_https()) : '';
$tagLink = static function (string $tag) use ($link) {
    return $link(['tag' => $tag]);
};
$pageLink = static function (int $page) use ($link, $tagParam) {
    $params = $tagParam !== '' ? ['tag' => $tagParam] : [];
    if ($page > 1) $params['page'] = $page;
    return $link($params);
};

clarity_set('showAside', true);
clarity_set('isMomentsPage', true);
clarity_set('pageTitle', $isDetail ? clarity_opt('moment_title', '瞬间详情') : $title);
clarity_set('momentFeed', $feedUrl);
if (
    !$isDetail && $tagParam === '' && (int) ($result['currentPage'] ?? 1) === 1 && !$readError
    && ((int) ($result['totalPages'] ?? 1) <= 1 || count($items) >= max(0, (int) clarity_opt('moments_widget_count', '3')))
) {
    clarity_set('asideMomentsPrefetch', $items);
}
if ($isDetail && $items) {
    $item = $items[0];
    $summary = clarity_moment_plain_summary(clarity_moment_html((string) ($item['content'] ?? '')), !empty($item['media']), $title);
    clarity_set('momentDescription', \Typecho\Common::subStr($summary, 0, 120, '…'));
    clarity_set('momentCanonical', $item['url']);
}
$this->need('header.php');
?>

<?php if ($isDetail): ?>
  <div class="moment-back<?php if ($list) echo ' moment-back-simple'; ?>">
    <a class="back-link" href="<?php echo $escape($base); ?>"><span class="icon-[ph--arrow-left-bold]"></span>返回瞬间</a>
  </div>
<?php else: ?>
  <?php if ($list): ?>
    <?php $banner = clarity_moment_media_url((string) clarity_opt('moments_banner_image', ''), $this->options->siteUrl); ?>
    <div class="moments-banner"<?php if ($banner) echo ' style="background-image:url(' . $escape(clarity_json_for_script($banner)) . ')"'; ?>>
      <div class="moments-banner-content">
        <h1 class="moments-banner-title"><?php echo $escape($title); ?></h1>
        <div class="moments-banner-bottom">
          <p class="moments-banner-desc"><?php echo $escape(clarity_opt('moments_banner_desc', '记录生活中的点滴瞬间。')); ?></p>
          <div class="moments-banner-meta">
            <?php if ($result['total']): ?><span class="moments-banner-count"><strong><?php echo $result['total']; ?></strong> 条瞬间</span><?php endif; ?>
            <?php if ($feedUrl): ?>
              <a class="moments-banner-rss" href="<?php echo $escape($feedUrl); ?>" title="RSS 订阅" aria-label="RSS 订阅" target="_blank" rel="noopener"><span class="icon-[ph--rss-simple-bold]"></span></a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  <?php else: ?>
    <div class="moments-header">
      <div class="moments-title">
        <span class="icon-[ph--shooting-star-bold]"></span>
        <h1 class="text-creative"><?php echo $escape($title); ?></h1>
      </div>
      <?php if ($feedUrl): ?>
        <a class="rss-link" href="<?php echo $escape($feedUrl); ?>" title="RSS 订阅" target="_blank" rel="noopener">
          <span class="icon-[ph--rss-simple-bold]"></span>RSS 订阅
        </a>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <?php if (!empty($result['tags'])): ?>
    <?php if ($list): ?><div class="moments-list-tags"><?php endif; ?>
    <div class="moments-tags-wrapper">
      <nav class="moments-tags scrollcheck-x" aria-label="瞬间标签">
        <a href="<?php echo $escape($base); ?>" class="tag-item<?php if ($tagParam === '') echo ' active'; ?>">全部<span class="tag-count"><?php echo $result['all']; ?></span></a>
        <?php foreach ($result['tags'] as $name => $count): ?>
          <a href="<?php echo $escape($tagLink($name)); ?>" class="tag-item<?php if ($tagParam === (string) $name) echo ' active'; ?>">
            <span><?php echo $escape($name); ?></span><span class="tag-count"><?php echo $count; ?></span>
          </a>
        <?php endforeach; ?>
      </nav>
      <div class="at-slide-hover"><span class="icon-[ph--mouse-simple-bold]"></span><span>滚动查看更多</span></div>
    </div>
    <?php if ($list): ?></div><?php endif; ?>
  <?php endif; ?>

  <div class="<?php echo $list ? 'page-moments-list' : 'moments-list'; ?> proper-height">
    <?php if ($list): ?><div class="moment-list-items"><?php endif; ?>
<?php endif; ?>

<?php foreach ($items as $index => $moment): ?>
  <?php include __DIR__ . '/inc/moment-card.php'; ?>
<?php endforeach; ?>
<?php if (!$items): ?>
  <div class="moments-empty"><span class="icon-[ph--shooting-star-bold]"></span><p><?php echo $readError ? '瞬间暂时无法读取' : '暂无瞬间'; ?></p></div>
<?php endif; ?>

<?php if (!$isDetail): ?>
    <?php if ($list): ?></div><?php endif; ?>
    <?php if ($result['totalPages'] > 1): ?>
      <?php $current = $result['currentPage']; $last = $result['totalPages']; ?>
      <nav class="pagination-wrapper" aria-label="瞬间分页">
        <div class="pagination">
          <?php if ($current > 1): ?>
            <a class="page-btn page-prev" aria-label="上一页" href="<?php echo $escape($pageLink($current - 1)); ?>"><span class="icon-[ph--caret-left-bold]"></span></a>
          <?php else: ?>
            <span class="page-btn page-prev disabled"><span class="icon-[ph--caret-left-bold]"></span></span>
          <?php endif; ?>
          <div class="page-numbers">
            <?php
            $numbers = array_unique(array_merge([1], range(max(1, $current - 5), min($last, $current + 5)), [$last]));
            $previous = 0;
            foreach ($numbers as $number):
                if ($number > $previous + 1) echo '<span class="page-ellipsis">…</span>';
                $previous = $number;
                ?>
              <?php if ($number === $current): ?>
                <span class="page-num active" aria-current="page"><?php echo $number; ?></span>
              <?php else: ?>
                <a class="page-num" href="<?php echo $escape($pageLink($number)); ?>"><?php echo $number; ?></a>
              <?php endif; ?>
            <?php endforeach; ?>
          </div>
          <?php if ($current < $last): ?>
            <a class="page-btn page-next" aria-label="下一页" href="<?php echo $escape($pageLink($current + 1)); ?>"><span class="icon-[ph--caret-right-bold]"></span></a>
          <?php else: ?>
            <span class="page-btn page-next disabled"><span class="icon-[ph--caret-right-bold]"></span></span>
          <?php endif; ?>
        </div>
      </nav>
      <div class="pagination-anchor" aria-hidden="true"></div>
    <?php endif; ?>
  </div>
<?php endif; ?>

<?php if ($allowComments && $items): ?>
  <?php clarity_set('commentMoment', $isDetail ? $items[0] : []); ?>
  <section class="z-comment" id="comment"<?php if (!$isDetail) echo ' hidden'; ?>>
    <h3 class="comment-title"><span class="icon-[ph--chat-circle-text-bold]"></span><?php echo $isDetail ? '评论区' : '评论'; ?></h3>
    <?php if ($isDetail && $this->request->get('pending') === '1'): ?><p role="status">您的评论正在等待审核。</p><?php endif; ?>
    <?php $this->need('comments.php'); ?>
  </section>
<?php endif; ?>

<?php $this->need('footer.php'); ?>
