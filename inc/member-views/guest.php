<?php
if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

$guestTitle = isset($memberPageTitle) && $memberPageTitle !== '' ? $memberPageTitle : '会员中心';
$currentRequestUri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '';
$scheme = clarity_is_https() ? 'https' : 'http';
$host = isset($_SERVER['HTTP_HOST']) ? (string) $_SERVER['HTTP_HOST'] : '';
$refererUrl = ($host !== '' && $currentRequestUri !== '')
    ? ($scheme . '://' . $host . $currentRequestUri)
    : (string) $this->permalink;
?>
<div class="member-page proper-height">
  <section class="member-guest-card card">
    <div class="member-guest-icon">
      <span class="icon-[ph--user-circle-bold]"></span>
    </div>
    <h1 class="member-guest-title text-creative"><?php echo htmlspecialchars($guestTitle, ENT_QUOTES, 'UTF-8'); ?></h1>
    <p class="member-guest-desc">登录后可查看个人概览与文章管理；贡献者及以上支持前台写作与图片上传。</p>

    <form class="member-login-form" method="post" action="<?php $this->options->loginAction(); ?>">
      <div class="member-field">
        <label for="member-login-name">用户名或邮箱</label>
        <input id="member-login-name" class="member-input" type="text" name="name" autocomplete="username" required />
      </div>
      <div class="member-field">
        <label for="member-login-password">密码</label>
        <input id="member-login-password" class="member-input" type="password" name="password" autocomplete="current-password" required />
      </div>
      <label class="member-check">
        <input type="checkbox" name="remember" value="1" />
        <span>下次自动登录</span>
      </label>
      <input type="hidden" name="referer" value="<?php echo htmlspecialchars($refererUrl, ENT_QUOTES, 'UTF-8'); ?>" />
      <div class="member-guest-actions">
        <button type="submit" class="z-btn primary">
          <span class="icon-[ph--sign-in-bold]"></span>
          <span>立即登录</span>
        </button>
        <?php if ($this->options->allowRegister): ?>
          <a class="z-btn" href="<?php $this->options->registerUrl(); ?>">
            <span class="icon-[ph--user-plus-bold]"></span>
            <span>注册账号</span>
          </a>
        <?php endif; ?>
      </div>
    </form>
  </section>
</div>
