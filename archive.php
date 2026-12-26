<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
<?php
clarity_set('showAside', true);
ob_start();
$this->archiveTitle([
    'category' => _t('分类 %s'),
    'search' => _t('搜索 %s'),
    'tag' => _t('标签 %s'),
    'author' => _t('%s 的文章'),
    'date' => _t('%s 归档')
], '', '');
$archiveTitle = trim(ob_get_clean());
clarity_set('pageTitle', $archiveTitle);
clarity_set('isLinksPage', false);
$showDefaultCover = clarity_bool(clarity_opt('default_cover', '1'));
$showAuthor = clarity_bool(clarity_opt('show_post_author', '1'));
$featuredOnlyHome = clarity_bool(clarity_opt('featured_posts_page', '1'));
$featuredPosts = $featuredOnlyHome ? [] : clarity_featured_posts();
$showFeatured = !empty($featuredPosts);
?>
<?php $this->need('header.php'); ?>

<div class="archive proper-height">
  <header class="tag-header">
    <div class="tag-info">
      <h1 class="tag-name"><span class="icon-[ph--article-bold]"></span><span><?php echo clarity_display_text($archiveTitle); ?></span></h1>
      <p class="tag-meta">共 <strong><?php echo (int) $this->getTotal(); ?></strong> 篇文章</p>
    </div>
  </header>
  <?php if ($showFeatured): ?>
    <?php clarity_render_featured_posts($featuredPosts); ?>
  <?php endif; ?>

  <menu class="posts-container proper-height">
    <?php
    $posts = [];
    while ($this->next()) {
        $posts[] = clone $this;
    }
    clarity_posts_preload($posts, [
        'fields' => true,
        'views' => true,
        'authors' => $showAuthor,
        'categories' => true,
    ]);
    $delayIndex = 0;
    foreach ($posts as $postItem) {
        echo clarity_render_post_card($postItem, [
            'isSticky' => false,
            'showDefaultCover' => $showDefaultCover,
            'showAuthor' => $showAuthor,
            'showCategory' => true,
            'delay' => (string) ($delayIndex * 0.05),
        ]);
        $delayIndex++;
    }
    ?>
  </menu>

  <?php if (empty($posts)): ?>
    <div class="empty-state">
      <span class="icon-[ph--article-bold]"></span>
      <p>暂无内容</p>
    </div>
  <?php endif; ?>

  <?php clarity_render_pagination($this, 'archive'); ?>
</div>

<?php $this->need('footer.php'); ?>
