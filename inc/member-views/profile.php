<?php
if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

$user = $this->user;
$uid = (int) $user->uid;
$centerUrl = clarity_member_center_url() ?: (string) $this->options->siteUrl;
$activeSection = isset($memberProfileSection) ? (string) $memberProfileSection : trim((string) $this->request->get('tab', 'profile'));
if ($activeSection !== 'comments') {
    $activeSection = 'profile';
}

$userName = trim((string) ($user->screenName ?? ''));
if ($userName === '') {
    $userName = trim((string) ($user->name ?? '用户'));
}
$loginName = (string) ($user->name ?? '');
$userMail = (string) ($user->mail ?? '');
$userUrl = (string) ($user->url ?? '');
$myComments = clarity_member_user_comments($uid, 30);
$csrfToken = clarity_member_csrf_token($user);
?>

<div class="member-page proper-height">
  <header class="member-subpage-bar card">
    <div class="member-subpage-left">
      <a class="z-btn" href="<?php echo htmlspecialchars($centerUrl, ENT_QUOTES, 'UTF-8'); ?>">
        <span class="icon-[ph--arrow-left-bold]"></span>
        <span>返回会员中心</span>
      </a>
      <div class="member-subpage-heading">
        <h1 class="text-creative">账号与互动</h1>
        <span class="member-subpage-tip">管理个人资料、登录密码与历史评论</span>
      </div>
    </div>
  </header>

  <div id="member-toast" class="member-toast" role="status" aria-live="polite" style="display:none"></div>

  <nav class="member-tabs" role="tablist">
    <button type="button" class="member-tab<?php echo $activeSection === 'profile' ? ' active' : ''; ?>" data-profile-tab="profile">
      <span class="icon-[ph--user-gear-bold]"></span>
      <span>资料与密码</span>
    </button>
    <button type="button" class="member-tab<?php echo $activeSection === 'comments' ? ' active' : ''; ?>" data-profile-tab="comments">
      <span class="icon-[ph--chat-circle-dots-bold]"></span>
      <span>我的评论（<?php echo count($myComments); ?>）</span>
    </button>
  </nav>

  <section class="member-panel card<?php echo $activeSection === 'profile' ? ' active' : ''; ?>" data-profile-panel="profile">
    <div class="member-profile-grid">
      <form id="member-profile-form" class="member-subform">
        <h3>基本资料</h3>
        <div class="member-field">
          <label>登录用户名</label>
          <input type="text" class="member-input" value="<?php echo htmlspecialchars($loginName, ENT_QUOTES, 'UTF-8'); ?>" disabled />
        </div>
        <div class="member-field">
          <label for="profile-screenName">显示昵称</label>
          <input id="profile-screenName" name="screenName" type="text" class="member-input" maxlength="32" value="<?php echo htmlspecialchars($userName, ENT_QUOTES, 'UTF-8'); ?>" required />
        </div>
        <div class="member-field">
          <label for="profile-mail">电子邮箱</label>
          <input id="profile-mail" name="mail" type="email" class="member-input" value="<?php echo htmlspecialchars($userMail, ENT_QUOTES, 'UTF-8'); ?>" required />
        </div>
        <div class="member-field">
          <label for="profile-url">个人主页（可选）</label>
          <input id="profile-url" name="url" type="url" class="member-input" placeholder="https://example.com" value="<?php echo htmlspecialchars($userUrl, ENT_QUOTES, 'UTF-8'); ?>" />
        </div>
        <button type="submit" class="z-btn primary">
          <span class="icon-[ph--check-bold]"></span>
          <span>保存资料</span>
        </button>
      </form>

      <form id="member-password-form" class="member-subform">
        <h3>修改密码</h3>
        <div class="member-field">
          <label for="pwd-old">当前密码</label>
          <input id="pwd-old" name="oldPassword" type="password" class="member-input" autocomplete="current-password" required />
        </div>
        <div class="member-field">
          <label for="pwd-new">新密码（6 ~ 72 位）</label>
          <input id="pwd-new" name="password" type="password" class="member-input" autocomplete="new-password" minlength="6" maxlength="72" required />
        </div>
        <div class="member-field">
          <label for="pwd-confirm">确认新密码</label>
          <input id="pwd-confirm" name="confirm" type="password" class="member-input" autocomplete="new-password" minlength="6" maxlength="72" required />
        </div>
        <button type="submit" class="z-btn primary">
          <span class="icon-[ph--key-bold]"></span>
          <span>更新密码</span>
        </button>
      </form>
    </div>
  </section>

  <section class="member-panel card<?php echo $activeSection === 'comments' ? ' active' : ''; ?>" data-profile-panel="comments">
    <?php if (empty($myComments)): ?>
      <div class="empty-state">
        <span class="icon-[ph--chat-circle-dots-bold]"></span>
        <p>还没有发表过评论</p>
      </div>
    <?php else: ?>
      <div class="member-comments-list">
        <?php foreach ($myComments as $cm): ?>
          <article class="member-comment-card">
            <div class="member-comment-head">
              <?php if ($cm['postPermalink'] !== ''): ?>
                <a class="member-comment-post" href="<?php echo htmlspecialchars($cm['postPermalink'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($cm['postTitle'], ENT_QUOTES, 'UTF-8'); ?></a>
              <?php else: ?>
                <span class="member-comment-post"><?php echo htmlspecialchars($cm['postTitle'], ENT_QUOTES, 'UTF-8'); ?></span>
              <?php endif; ?>
              <span class="member-comment-meta">
                <?php if ($cm['status'] !== 'approved'): ?>
                  <span class="member-badge waiting">待审核</span>
                <?php endif; ?>
                <time><?php echo htmlspecialchars($cm['created'], ENT_QUOTES, 'UTF-8'); ?></time>
              </span>
            </div>
            <p class="member-comment-text"><?php echo htmlspecialchars($cm['text'], ENT_QUOTES, 'UTF-8'); ?></p>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</div>

<script>
  (function () {
    const CONFIG = <?php echo clarity_json_for_script([
        'apiUrl' => clarity_member_api_url(),
        'csrfToken' => $csrfToken,
    ]); ?>;

    const toastEl = document.getElementById('member-toast');
    let toastTimer = null;

    function showToast(msg, type = 'info') {
      if (!toastEl) return;
      toastEl.textContent = String(msg || '');
      toastEl.className = 'member-toast ' + type;
      toastEl.style.display = 'block';
      if (toastTimer) clearTimeout(toastTimer);
      toastTimer = setTimeout(() => { toastEl.style.display = 'none'; }, type === 'error' ? 5000 : 3200);
    }

    function apiEndpoint(doName) {
      const sep = CONFIG.apiUrl.includes('?') ? '&' : '?';
      return CONFIG.apiUrl + sep + 'do=' + encodeURIComponent(doName);
    }

    async function apiPost(doName, formData) {
      formData.append('_token', CONFIG.csrfToken);
      const resp = await fetch(apiEndpoint(doName), {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'X-Clarity-Token': CONFIG.csrfToken },
        body: formData
      });
      const data = await resp.json().catch(() => null);
      if (!resp.ok || !data) throw new Error((data && data.message) || '请求失败');
      return data;
    }

    document.querySelectorAll('[data-profile-tab]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const target = btn.dataset.profileTab;
        document.querySelectorAll('[data-profile-tab]').forEach((b) => b.classList.toggle('active', b.dataset.profileTab === target));
        document.querySelectorAll('[data-profile-panel]').forEach((p) => p.classList.toggle('active', p.dataset.profilePanel === target));
      });
    });

    const profileForm = document.getElementById('member-profile-form');
    profileForm?.addEventListener('submit', async (e) => {
      e.preventDefault();
      const submitBtn = profileForm.querySelector('button[type="submit"]');
      if (submitBtn) submitBtn.disabled = true;
      try {
        const res = await apiPost('update_profile', new FormData(profileForm));
        showToast(res.message || '个人资料已更新', 'success');
      } catch (err) {
        showToast(err.message || '保存失败', 'error');
      } finally {
        if (submitBtn) submitBtn.disabled = false;
      }
    });

    const pwdForm = document.getElementById('member-password-form');
    pwdForm?.addEventListener('submit', async (e) => {
      e.preventDefault();
      const submitBtn = pwdForm.querySelector('button[type="submit"]');
      if (submitBtn) submitBtn.disabled = true;
      try {
        const res = await apiPost('update_password', new FormData(pwdForm));
        showToast(res.message || '密码已修改', 'success');
        pwdForm.reset();
      } catch (err) {
        showToast(err.message || '修改密码失败', 'error');
      } finally {
        if (submitBtn) submitBtn.disabled = false;
      }
    });
  })();
</script>
