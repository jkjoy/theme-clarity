<?php
/**
 * 账号设置
 *
 * @package custom
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$memberPageTitle = trim((string) ($this->title ?? '账号设置'));
if ($memberPageTitle === '') {
    $memberPageTitle = '账号设置';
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
    $memberProfileSection = trim((string) $this->request->get('tab', 'profile'));
    require __DIR__ . '/inc/member-views/profile.php';
}
?>
<?php $this->need('footer.php'); ?>
