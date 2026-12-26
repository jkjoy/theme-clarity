<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit;
/**
 * 基于 halo主题 Clarity 修改的 Typecho 主题
 * @package Clarity
 * @author jkjoy
 * @version 1.5.0
 * @link https://jkjoy.de
 */
clarity_set('showAside', true);
clarity_set('pageTitle', null);
clarity_set('isLinksPage', false);
$this->need('header.php');
$subtitle = trim((string) clarity_opt('subtitle', $this->options->description));
$isHomePage = $this->getCurrentPage() == 1;
$featuredOnlyHome = clarity_bool(clarity_opt('featured_posts_page', '1'));
$featuredPosts = (!$featuredOnlyHome || $isHomePage) ? clarity_featured_posts() : [];
$showFeatured = !empty($featuredPosts);
$showDefaultCover = clarity_bool(clarity_opt('default_cover', '1'));
$showAuthor = clarity_bool(clarity_opt('show_post_author', '1'));
$stickyCids = clarity_get_sticky_cids();
$stickyMap = !empty($stickyCids) ? array_fill_keys($stickyCids, true) : [];
$regularPosts = [];
$regularByCid = [];
while ($this->next()) {
    $cloned = clone $this;
    $cid = (int) ($cloned->cid ?? 0);
    if ($cid > 0) {
        $regularByCid[$cid] = $cloned;
    }
    $regularPosts[] = $cloned;
}
if (!empty($regularByCid)) {
    clarity_posts_cache_store($regularByCid);
}
$stickyPosts = ($isHomePage && !empty($stickyCids)) ? clarity_get_sticky_posts($stickyCids) : [];
clarity_posts_preload(array_merge($featuredPosts, $stickyPosts, $regularPosts), [
    'fields' => true,
    'views' => true,
    'authors' => $showAuthor,
    'categories' => true,
]);
?>

<?php clarity_render_brand_header($subtitle, true); ?>

<?php if ($showFeatured): ?>
  <?php clarity_render_featured_posts($featuredPosts); ?>
<?php endif; ?>

<div class="post-list">
  <div class="toolbar">
    <div></div>
    <div class="order-toggle">
      <div class="dropdown dropdown-end">
        <div tabindex="0" role="button" class="dropdown-trigger">
          <span class="icon-[ph--folder-bold]"></span>
          <span>全部分类</span>
          <span class="icon-[ph--caret-down-bold]" style="font-size:0.75em;"></span>
        </div>
        <ul tabindex="0" class="dropdown-content menu bg-base-100 rounded-box z-[9999] w-48 p-2 shadow-lg">
          <li><a href="<?php echo htmlspecialchars((string) $this->options->siteUrl, ENT_QUOTES, 'UTF-8'); ?>" class="active"><span class="icon-[ph--squares-four-bold]"></span>全部分类</a></li>
          <?php $this->widget('Widget_Metas_Category_List')->to($categories); ?>
          <?php while ($categories->next()): ?>
            <li class="cat-level level-<?php echo (int) $categories->levels; ?>">
              <a href="<?php echo htmlspecialchars((string) $categories->permalink, ENT_QUOTES, 'UTF-8'); ?>">
                <?php if ($categories->levels > 0): ?>
                  <span class="cat-indent">
                    <?php for ($i = 0; $i < $categories->levels; $i++): ?>
                      <span class="cat-indent-line"></span>
                    <?php endfor; ?>
                    <span class="cat-indent-corner">└</span>
                  </span>
                <?php endif; ?>
                <span class="icon-[ph--folder]"></span>
                <span><?php echo htmlspecialchars((string) $categories->name, ENT_QUOTES, 'UTF-8'); ?></span>
              </a>
            </li>
          <?php endwhile; ?>
        </ul>
      </div>
    </div>
  </div>

  <menu class="posts-container proper-height">
    <?php
    $cards = [];
    $renderedCids = [];
    $pushCard = function ($post, bool $isSticky) use (&$cards, &$renderedCids, $showDefaultCover, $showAuthor) {
        $cid = (int) ($post->cid ?? 0);
        if ($cid > 0) {
            if (isset($renderedCids[$cid])) {
                return;
            }
            $renderedCids[$cid] = true;
        }
        $cards[] = clarity_render_post_card($post, [
            'isSticky' => $isSticky,
            'showDefaultCover' => $showDefaultCover,
            'showAuthor' => $showAuthor,
            'showCategory' => true,
            'delay' => '__CLARITY_DELAY__',
        ]);
    };

    if ($isHomePage && !empty($stickyPosts)) {
        foreach ($stickyPosts as $stickyPost) {
            $pushCard($stickyPost, true);
        }
    }

    // Do not truncate regular posts on page 1 so paginated posts are never dropped across pages
    foreach ($regularPosts as $postItem) {
        $cid = (int) ($postItem->cid ?? 0);
        if (isset($stickyMap[$cid])) {
            continue;
        }
        $pushCard($postItem, false);
    }

    $delayIndex = 0;
    foreach ($cards as $cardHtml) {
        $delay = $delayIndex * 0.05;
        echo str_replace('__CLARITY_DELAY__', (string) $delay, $cardHtml);
        $delayIndex++;
    }
    ?>
  </menu>

  <?php clarity_render_pagination($this, 'index'); ?>
</div>

<?php $this->need('footer.php'); ?>
