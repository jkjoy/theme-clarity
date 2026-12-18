<?php
/**
 * 会员中心
 *
 * @package custom
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$view = strtolower(trim((string) $this->request->get('view', '')));
if ($view === '' && (int) $this->request->get('edit', 0) > 0) {
    $view = 'write';
}

$baseTitle = trim((string) ($this->title ?? '会员中心'));
if ($baseTitle === '') {
    $baseTitle = '会员中心';
}

$viewTitles = [
    'write' => '撰写文章',
    'moments' => '发布瞬间',
    'profile' => '账号设置',
    'comments' => '我的评论',
];
$memberPageTitle = $viewTitles[$view] ?? $baseTitle;

clarity_set('showAside', false);
clarity_set('pageTitle', $memberPageTitle);
clarity_set('isLinksPage', false);
?>
<?php $this->need('header.php'); ?>
<?php
if (!$this->user->hasLogin()) {
    require __DIR__ . '/inc/member-views/guest.php';
} elseif ($view === 'write') {
    require __DIR__ . '/inc/member-views/write.php';
} elseif ($view === 'moments') {
    require __DIR__ . '/inc/member-views/moments.php';
} elseif ($view === 'profile' || $view === 'comments') {
    $memberProfileSection = $view;
    require __DIR__ . '/inc/member-views/profile.php';
} else {
    require __DIR__ . '/inc/member-views/home.php';
}
?>
<?php $this->need('footer.php'); ?>
