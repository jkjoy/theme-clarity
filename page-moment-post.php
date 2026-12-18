<?php
/**
 * 发布瞬间
 *
 * @package custom
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$memberPageTitle = trim((string) ($this->title ?? '发布瞬间'));
if ($memberPageTitle === '') {
    $memberPageTitle = '发布瞬间';
}

clarity_set('showAside', false);
clarity_set('pageTitle', $memberPageTitle);
clarity_set('isLinksPage', false);
?>
<?php $this->need('header.php'); ?>
<?php
if (!$this->user->hasLogin()) {
    require __DIR__ . '/inc/member-views/guest.php';
} else {
    require __DIR__ . '/inc/member-views/moments.php';
}
?>
<?php $this->need('footer.php'); ?>
