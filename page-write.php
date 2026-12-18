<?php
/**
 * 前台写作
 *
 * @package custom
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$memberPageTitle = trim((string) ($this->title ?? '前台写作'));
if ($memberPageTitle === '') {
    $memberPageTitle = '前台写作';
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
    require __DIR__ . '/inc/member-views/write.php';
}
?>
<?php $this->need('footer.php'); ?>
