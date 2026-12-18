<?php
if (!defined('__TYPECHO_ROOT_DIR__')) {
    exit;
}

$user = $this->user;
$uid = (int) $user->uid;
$canContribute = clarity_member_can_contribute($user);
$canPublishDirect = clarity_member_can_publish_directly($user);
$isAdmin = clarity_member_is_admin($user);
$enhancementEnabled = clarity_member_enhancement_enabled();
$canUseMoments = $isAdmin && $enhancementEnabled;

$roleMap = [
    'administrator' => '管理员',
    'editor' => '编辑',
    'contributor' => '贡献者',
    'subscriber' => '订阅者',
];
$userName = trim((string) ($user->screenName ?? ''));
if ($userName === '') {
    $userName = trim((string) ($user->name ?? '用户'));
}
$loginName = (string) ($user->name ?? '');
$userMail = (string) ($user->mail ?? '');
$userGroup = (string) ($user->group ?? 'subscriber');
$roleLabel = $roleMap[$userGroup] ?? '会员';
$avatar = $userMail !== '' ? \Typecho\Common::gravatarUrl($userMail, 128, 'X', 'mp', clarity_is_https()) : '';

$stats = clarity_member_user_stats($uid);
$initialPosts = $canContribute ? clarity_member_user_posts($uid, 'all', 1, 15) : ['items' => [], 'total' => 0, 'page' => 1, 'totalPages' => 1];
$csrfToken = clarity_member_csrf_token($user);

$writeUrl = clarity_member_write_url();
$writeEditTemplate = clarity_member_write_url(999999999);
$momentsPostUrl = $canUseMoments ? clarity_member_moments_post_url() : '';
$profileUrl = clarity_member_profile_url('profile');
$commentsUrl = clarity_member_profile_url('comments');
?>

<div class="member-page proper-height">
  <section class="member-hero card">
    <div class="member-hero-top">
      <div class="member-hero-main">
        <div class="member-avatar">
          <?php if ($avatar !== ''): ?>
            <img src="<?php echo htmlspecialchars($avatar, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($userName, ENT_QUOTES, 'UTF-8'); ?>" />
          <?php else: ?>
            <span class="icon-[ph--user-circle-bold]"></span>
          <?php endif; ?>
        </div>
        <div class="member-identity">
          <div class="member-name-row">
            <h1 class="member-name text-creative"><?php echo htmlspecialchars($userName, ENT_QUOTES, 'UTF-8'); ?></h1>
            <span class="member-role-badge role-<?php echo htmlspecialchars($userGroup, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($roleLabel, ENT_QUOTES, 'UTF-8'); ?></span>
          </div>
          <p class="member-sub">@<?php echo htmlspecialchars($loginName, ENT_QUOTES, 'UTF-8'); ?><?php echo $userMail !== '' ? ' · ' . htmlspecialchars($userMail, ENT_QUOTES, 'UTF-8') : ''; ?></p>
        </div>
      </div>

      <div class="member-hero-actions">
        <?php if ($canContribute && $writeUrl !== ''): ?>
          <a class="z-btn primary" href="<?php echo htmlspecialchars($writeUrl, ENT_QUOTES, 'UTF-8'); ?>">
            <span class="icon-[ph--pencil-line-bold]"></span>
            <span>写文章</span>
          </a>
        <?php endif; ?>
        <?php if ($canUseMoments && $momentsPostUrl !== ''): ?>
          <a class="z-btn" href="<?php echo htmlspecialchars($momentsPostUrl, ENT_QUOTES, 'UTF-8'); ?>">
            <span class="icon-[ph--shooting-star-bold]"></span>
            <span>发瞬间</span>
          </a>
        <?php endif; ?>
        <?php if ($profileUrl !== ''): ?>
          <a class="z-btn" href="<?php echo htmlspecialchars($profileUrl, ENT_QUOTES, 'UTF-8'); ?>">
            <span class="icon-[ph--user-gear-bold]"></span>
            <span>账号设置</span>
          </a>
        <?php endif; ?>
        <?php if ($canPublishDirect): ?>
          <a class="z-btn" href="<?php echo htmlspecialchars((string) $this->options->adminUrl, ENT_QUOTES, 'UTF-8'); ?>">
            <span class="icon-[ph--gear-six-bold]"></span>
            <span>管理后台</span>
          </a>
        <?php endif; ?>
        <a class="z-btn" href="<?php $this->options->logoutUrl(); ?>">
          <span class="icon-[ph--sign-out-bold]"></span>
          <span>退出</span>
        </a>
      </div>
    </div>

    <div class="member-stats-grid">
      <div class="member-stat-item">
        <span class="stat-value"><?php echo (int) $stats['published']; ?></span>
        <span class="stat-label">已发布文章</span>
      </div>
      <div class="member-stat-item">
        <span class="stat-value"><?php echo (int) ($stats['waiting'] + $stats['draft']); ?></span>
        <span class="stat-label">待审 / 草稿</span>
      </div>
      <?php if ($commentsUrl !== ''): ?>
        <a class="member-stat-item member-stat-link" href="<?php echo htmlspecialchars($commentsUrl, ENT_QUOTES, 'UTF-8'); ?>">
          <span class="stat-value"><?php echo (int) $stats['comments']; ?></span>
          <span class="stat-label">我的评论</span>
        </a>
      <?php else: ?>
        <div class="member-stat-item">
          <span class="stat-value"><?php echo (int) $stats['comments']; ?></span>
          <span class="stat-label">我的评论</span>
        </div>
      <?php endif; ?>
      <div class="member-stat-item">
        <span class="stat-value"><?php echo (int) $stats['views']; ?></span>
        <span class="stat-label">文章总阅读</span>
      </div>
    </div>
  </section>

  <div id="member-toast" class="member-toast" role="status" aria-live="polite" style="display:none"></div>

  <section class="member-panel active card">
    <div class="member-section-head">
      <h2 class="member-section-title text-creative">
        <span class="icon-[ph--article-bold]"></span>
        <span>我的文章</span>
      </h2>
      <?php if ($canContribute): ?>
        <div class="member-filter-group" id="member-post-filters">
          <button type="button" class="member-filter-btn active" data-filter="all">全部</button>
          <button type="button" class="member-filter-btn" data-filter="publish">已发布</button>
          <button type="button" class="member-filter-btn" data-filter="waiting">待审核</button>
          <button type="button" class="member-filter-btn" data-filter="draft">草稿</button>
        </div>
      <?php endif; ?>
    </div>

    <?php if (!$canContribute): ?>
      <div class="member-permission-tip">
        <span class="icon-[ph--lock-key-bold]"></span>
        <h3>当前角色暂不支持投稿</h3>
        <p>前台发布文章与图片上传仅限 <strong>贡献者（Contributor）及以上权限</strong> 使用。你当前的角色为「<?php echo htmlspecialchars($roleLabel, ENT_QUOTES, 'UTF-8'); ?>」，如需投稿请联系站长提升权限。</p>
        <div class="member-permission-links">
          <?php if ($commentsUrl !== ''): ?>
            <a class="z-btn" href="<?php echo htmlspecialchars($commentsUrl, ENT_QUOTES, 'UTF-8'); ?>">
              <span class="icon-[ph--chat-circle-dots-bold]"></span>
              <span>查看我的评论</span>
            </a>
          <?php endif; ?>
          <?php if ($profileUrl !== ''): ?>
            <a class="z-btn primary" href="<?php echo htmlspecialchars($profileUrl, ENT_QUOTES, 'UTF-8'); ?>">
              <span class="icon-[ph--user-gear-bold]"></span>
              <span>管理账号资料</span>
            </a>
          <?php endif; ?>
        </div>
      </div>
    <?php else: ?>
      <div id="member-posts-list" class="member-posts-list"></div>
      <div id="member-posts-pager" class="member-posts-pager"></div>
    <?php endif; ?>
  </section>
</div>

<?php if ($canContribute): ?>
<script>
  (function () {
    const CONFIG = <?php echo clarity_json_for_script([
        'apiUrl' => clarity_member_api_url(),
        'csrfToken' => $csrfToken,
        'writeUrl' => $writeUrl,
        'writeEditTemplate' => $writeEditTemplate,
        'initialPosts' => $initialPosts,
    ]); ?>;

    const toastEl = document.getElementById('member-toast');
    const postsListEl = document.getElementById('member-posts-list');
    const postsPagerEl = document.getElementById('member-posts-pager');
    let toastTimer = null;
    let currentFilter = 'all';
    let currentPage = 1;

    function showToast(msg, type = 'info') {
      if (!toastEl) return;
      toastEl.textContent = String(msg || '');
      toastEl.className = 'member-toast ' + type;
      toastEl.style.display = 'block';
      if (toastTimer) clearTimeout(toastTimer);
      toastTimer = setTimeout(() => { toastEl.style.display = 'none'; }, type === 'error' ? 5000 : 3000);
    }

    function apiEndpoint(doName, extraQuery) {
      const sep = CONFIG.apiUrl.includes('?') ? '&' : '?';
      let url = CONFIG.apiUrl + sep + 'do=' + encodeURIComponent(doName);
      if (extraQuery) url += '&' + extraQuery;
      return url;
    }

    async function apiGet(doName, params) {
      const qs = params ? new URLSearchParams(params).toString() : '';
      const resp = await fetch(apiEndpoint(doName, qs), { credentials: 'same-origin' });
      const data = await resp.json().catch(() => null);
      if (!resp.ok || !data) throw new Error((data && data.message) || '请求失败');
      return data;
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

    function buildEditUrl(cid) {
      if (CONFIG.writeEditTemplate) {
        return CONFIG.writeEditTemplate.replace('999999999', String(cid));
      }
      return CONFIG.writeUrl || '#';
    }

    function renderPosts(data) {
      if (!postsListEl || !postsPagerEl) return;
      postsListEl.textContent = '';
      postsPagerEl.textContent = '';

      const items = (data && Array.isArray(data.items)) ? data.items : [];
      if (!items.length) {
        const empty = document.createElement('div');
        empty.className = 'empty-state';
        const icon = document.createElement('span');
        icon.className = 'icon-[ph--article-bold]';
        const p = document.createElement('p');
        p.textContent = '暂无符合条件的文章';
        empty.append(icon, p);
        postsListEl.appendChild(empty);
        return;
      }

      const stateLabels = { publish: '已发布', waiting: '待审核', draft: '草稿' };
      items.forEach((item) => {
        const row = document.createElement('article');
        row.className = 'member-post-item';

        const info = document.createElement('div');
        info.className = 'member-post-main';

        const titleLine = document.createElement('div');
        titleLine.className = 'member-post-title-line';

        const badge = document.createElement('span');
        badge.className = 'member-badge ' + (item.state || 'draft');
        badge.textContent = stateLabels[item.state] || item.state;
        titleLine.appendChild(badge);

        if (item.permalink) {
          const a = document.createElement('a');
          a.className = 'member-post-title';
          a.href = item.permalink;
          a.target = '_blank';
          a.rel = 'noopener noreferrer';
          a.textContent = item.title || '无标题';
          titleLine.appendChild(a);
        } else {
          const span = document.createElement('span');
          span.className = 'member-post-title';
          span.textContent = item.title || '无标题';
          titleLine.appendChild(span);
        }

        const meta = document.createElement('div');
        meta.className = 'member-post-meta';
        const metaParts = ['更新于 ' + (item.modified || item.created || '-')];
        if (Array.isArray(item.categories) && item.categories.length) {
          metaParts.push('分类：' + item.categories.join(', '));
        }
        metaParts.push('阅读 ' + (item.views || 0));
        metaParts.push('评论 ' + (item.commentsNum || 0));
        meta.textContent = metaParts.join(' · ');

        info.append(titleLine, meta);

        const ops = document.createElement('div');
        ops.className = 'member-post-ops';

        const editLink = document.createElement('a');
        editLink.className = 'z-btn';
        editLink.href = buildEditUrl(item.cid);
        editLink.textContent = '编辑';

        const delBtn = document.createElement('button');
        delBtn.type = 'button';
        delBtn.className = 'z-btn danger';
        delBtn.textContent = '删除';
        delBtn.addEventListener('click', async () => {
          if (!window.confirm('确认删除文章《' + (item.title || '') + '》？此操作不可恢复。')) return;
          delBtn.disabled = true;
          try {
            const fd = new FormData();
            fd.append('cid', String(item.cid));
            const res = await apiPost('delete_post', fd);
            showToast(res.message || '文章已删除', 'success');
            await fetchPosts(currentFilter, currentPage);
          } catch (err) {
            showToast(err.message || '删除失败', 'error');
            delBtn.disabled = false;
          }
        });

        ops.append(editLink, delBtn);
        row.append(info, ops);
        postsListEl.appendChild(row);
      });

      const totalPages = Number(data.totalPages || 1);
      const page = Number(data.page || 1);
      if (totalPages > 1) {
        const prev = document.createElement('button');
        prev.type = 'button';
        prev.className = 'z-btn';
        prev.textContent = '上一页';
        prev.disabled = page <= 1;
        prev.addEventListener('click', () => fetchPosts(currentFilter, page - 1));

        const indicator = document.createElement('span');
        indicator.className = 'pager-info';
        indicator.textContent = page + ' / ' + totalPages;

        const next = document.createElement('button');
        next.type = 'button';
        next.className = 'z-btn';
        next.textContent = '下一页';
        next.disabled = page >= totalPages;
        next.addEventListener('click', () => fetchPosts(currentFilter, page + 1));

        postsPagerEl.append(prev, indicator, next);
      }
    }

    async function fetchPosts(filter, page) {
      currentFilter = filter || 'all';
      currentPage = page || 1;
      try {
        const res = await apiGet('posts', { status: currentFilter, page: String(currentPage) });
        renderPosts(res.data);
      } catch (err) {
        showToast(err.message || '加载文章列表失败', 'error');
      }
    }

    document.querySelectorAll('#member-post-filters .member-filter-btn').forEach((btn) => {
      btn.addEventListener('click', () => {
        document.querySelectorAll('#member-post-filters .member-filter-btn').forEach((b) => b.classList.remove('active'));
        btn.classList.add('active');
        fetchPosts(btn.dataset.filter || 'all', 1);
      });
    });

    renderPosts(CONFIG.initialPosts);
  })();
</script>
<?php endif; ?>
