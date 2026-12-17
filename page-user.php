<?php
/**
 * 会员中心
 *
 * @package custom
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$memberTitle = trim((string) ($this->title ?? '会员中心'));
if ($memberTitle === '') {
    $memberTitle = '会员中心';
}
clarity_set('showAside', false);
clarity_set('pageTitle', $memberTitle);
clarity_set('isLinksPage', false);
?>
<?php $this->need('header.php'); ?>
<?php
$user = $this->user;
$isLoggedIn = $user->hasLogin();
$canContribute = clarity_member_can_contribute($user);
$canPublishDirect = clarity_member_can_publish_directly($user);
$pagePermalink = (string) $this->permalink;
$apiBase = (string) ($this->options->index ?? $this->options->siteUrl);
$apiSep = strpos($apiBase, '?') === false ? '?' : '&';
$memberApiUrl = $apiBase . $apiSep . 'clarity_action=member';

$roleMap = [
    'administrator' => '管理员',
    'editor' => '编辑',
    'contributor' => '贡献者',
    'subscriber' => '订阅者',
];
?>

<div class="member-page proper-height">
  <?php if (!$isLoggedIn): ?>
    <section class="member-guest-card card">
      <div class="member-guest-icon">
        <span class="icon-[ph--user-circle-bold]"></span>
      </div>
      <h1 class="member-guest-title text-creative"><?php echo htmlspecialchars($memberTitle, ENT_QUOTES, 'UTF-8'); ?></h1>
      <p class="member-guest-desc">登录后可管理个人资料、查看互动评论；贡献者及以上权限支持前台直接投稿与上传图片。</p>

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
        <input type="hidden" name="referer" value="<?php echo htmlspecialchars($pagePermalink, ENT_QUOTES, 'UTF-8'); ?>" />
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
  <?php else: ?>
    <?php
    $uid = (int) $user->uid;
    $userName = trim((string) ($user->screenName ?? ''));
    if ($userName === '') {
        $userName = trim((string) ($user->name ?? '用户'));
    }
    $loginName = (string) ($user->name ?? '');
    $userMail = (string) ($user->mail ?? '');
    $userUrl = (string) ($user->url ?? '');
    $userGroup = (string) ($user->group ?? 'subscriber');
    $roleLabel = $roleMap[$userGroup] ?? '会员';
    $avatar = $userMail !== '' ? \Typecho\Common::gravatarUrl($userMail, 128, 'X', 'mp', clarity_is_https()) : '';
    $stats = clarity_member_user_stats($uid);
    $isAdmin = clarity_member_is_admin($user);
    $enhancementEnabled = clarity_member_enhancement_enabled();
    $canUseMoments = $isAdmin && $enhancementEnabled;
    $categories = $canContribute ? clarity_member_get_categories() : [];
    $initialPosts = $canContribute ? clarity_member_user_posts($uid, 'all', 1, 15) : ['items' => [], 'total' => 0, 'page' => 1, 'totalPages' => 1];
    $initialUploads = $canContribute ? clarity_member_user_uploads($uid, 24) : [];
    $initialMoments = $canUseMoments ? clarity_member_moments_list(1, 10) : ['items' => [], 'total' => 0, 'page' => 1, 'totalPages' => 1];
    $momentsPageUrl = $canUseMoments ? clarity_moments_base_url() : '';
    $myComments = clarity_member_user_comments($uid, 30);
    $csrfToken = clarity_member_csrf_token($user);
    $uploadMaxMb = (int) ceil(clarity_member_upload_max_bytes() / (1024 * 1024));
    $defaultTab = $canContribute ? 'posts' : 'profile';
    $editCidParam = $canContribute ? max(0, (int) $this->request->get('edit', 0)) : 0;
    ?>

    <section class="member-hero card">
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
        <?php if ($canContribute): ?>
          <button type="button" class="z-btn primary" id="member-new-post-btn">
            <span class="icon-[ph--pencil-line-bold]"></span>
            <span>发布文章</span>
          </button>
        <?php endif; ?>
        <?php if ($canUseMoments): ?>
          <button type="button" class="z-btn" id="member-new-moment-btn">
            <span class="icon-[ph--shooting-star-bold]"></span>
            <span>发瞬间</span>
          </button>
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

      <div class="member-stats-grid">
        <div class="member-stat-item">
          <span class="stat-value" id="stat-published"><?php echo (int) $stats['published']; ?></span>
          <span class="stat-label">已发布</span>
        </div>
        <div class="member-stat-item">
          <span class="stat-value" id="stat-pending"><?php echo (int) ($stats['waiting'] + $stats['draft']); ?></span>
          <span class="stat-label">待审 / 草稿</span>
        </div>
        <div class="member-stat-item">
          <span class="stat-value"><?php echo (int) $stats['comments']; ?></span>
          <span class="stat-label">我的评论</span>
        </div>
        <div class="member-stat-item">
          <span class="stat-value"><?php echo (int) $stats['views']; ?></span>
          <span class="stat-label">文章阅读</span>
        </div>
      </div>
    </section>

    <div id="member-toast" class="member-toast" role="status" aria-live="polite" style="display:none"></div>

    <nav class="member-tabs" role="tablist">
      <button type="button" class="member-tab<?php echo $defaultTab === 'posts' ? ' active' : ''; ?>" data-member-tab="posts">
        <span class="icon-[ph--article-bold]"></span>
        <span>我的文章</span>
      </button>
      <?php if ($canContribute): ?>
        <button type="button" class="member-tab" data-member-tab="editor">
          <span class="icon-[ph--note-pencil-bold]"></span>
          <span id="member-editor-tab-label">发布文章</span>
        </button>
      <?php endif; ?>
      <?php if ($canUseMoments): ?>
        <button type="button" class="member-tab" data-member-tab="moments">
          <span class="icon-[ph--shooting-star-bold]"></span>
          <span>发布瞬间</span>
        </button>
      <?php endif; ?>
      <button type="button" class="member-tab" data-member-tab="comments">
        <span class="icon-[ph--chat-circle-dots-bold]"></span>
        <span>我的评论</span>
      </button>
      <button type="button" class="member-tab<?php echo $defaultTab === 'profile' ? ' active' : ''; ?>" data-member-tab="profile">
        <span class="icon-[ph--user-gear-bold]"></span>
        <span>个人资料</span>
      </button>
    </nav>

    <!-- Tab 1: My Posts -->
    <section class="member-panel card<?php echo $defaultTab === 'posts' ? ' active' : ''; ?>" data-member-panel="posts">
      <?php if (!$canContribute): ?>
        <div class="member-permission-tip">
          <span class="icon-[ph--lock-key-bold]"></span>
          <h3>当前角色暂不支持投稿</h3>
          <p>前台发布文章与图片上传仅限 <strong>贡献者（Contributor）及以上权限</strong> 使用。你当前的角色为「<?php echo htmlspecialchars($roleLabel, ENT_QUOTES, 'UTF-8'); ?>」，如需投稿请联系站长提升权限。</p>
        </div>
      <?php else: ?>
        <div class="member-panel-toolbar">
          <div class="member-filter-group" id="member-post-filters">
            <button type="button" class="member-filter-btn active" data-filter="all">全部</button>
            <button type="button" class="member-filter-btn" data-filter="publish">已发布</button>
            <button type="button" class="member-filter-btn" data-filter="waiting">待审核</button>
            <button type="button" class="member-filter-btn" data-filter="draft">草稿</button>
          </div>
          <button type="button" class="z-btn primary" id="member-list-new-btn">
            <span class="icon-[ph--plus-bold]"></span>
            <span>写新文章</span>
          </button>
        </div>

        <div id="member-posts-list" class="member-posts-list"></div>
        <div id="member-posts-pager" class="member-posts-pager"></div>
      <?php endif; ?>
    </section>

    <!-- Tab 2: Post Editor -->
    <?php if ($canContribute): ?>
      <section class="member-panel card" data-member-panel="editor">
        <div class="member-editor-notice">
          <span class="icon-[ph--info-bold]"></span>
          <span id="member-editor-mode-tip">
            <?php if ($canPublishDirect): ?>
              你拥有直接发布权限，提交后文章将立即公开显示。
            <?php else: ?>
              贡献者提交的文章将自动进入「待审核」状态，经管理员审核后公开展示。
            <?php endif; ?>
          </span>
          <button type="button" class="member-link-btn" id="member-reset-editor-btn" style="display:none">切换为新建文章</button>
        </div>

        <form id="member-post-form" class="member-editor-form">
          <input type="hidden" name="cid" id="editor-cid" value="0" />

          <div class="member-field">
            <label for="editor-title">文章标题 <span class="required">*</span></label>
            <input id="editor-title" name="title" type="text" class="member-input member-title-input" placeholder="输入一个清晰吸引人的标题..." maxlength="150" required />
          </div>

          <div class="member-editor-box" id="member-editor-dropzone">
            <div class="member-editor-toolbar">
              <div class="toolbar-left">
                <button type="button" class="tb-btn" data-md-action="h2" title="二级标题">H2</button>
                <button type="button" class="tb-btn" data-md-action="bold" title="加粗"><strong>B</strong></button>
                <button type="button" class="tb-btn" data-md-action="italic" title="斜体"><em>I</em></button>
                <button type="button" class="tb-btn" data-md-action="quote" title="引用">&ldquo;</button>
                <button type="button" class="tb-btn" data-md-action="code" title="代码块">&lt;/&gt;</button>
                <button type="button" class="tb-btn" data-md-action="link" title="插入链接"><span class="icon-[ph--link-bold]"></span></button>
                <button type="button" class="tb-btn tb-upload" id="editor-upload-btn" title="上传并插入图片（也支持拖拽或 Ctrl+V 粘贴图片）">
                  <span class="icon-[ph--image-bold]"></span>
                  <span>上传图片</span>
                </button>
                <input type="file" id="editor-image-input" accept="image/jpeg,image/png,image/gif,image/webp" multiple style="display:none" />
              </div>
              <div class="toolbar-right">
                <button type="button" class="tb-mode-btn active" data-editor-view="edit">编辑</button>
                <button type="button" class="tb-mode-btn" data-editor-view="split">分栏</button>
                <button type="button" class="tb-mode-btn" data-editor-view="preview">预览</button>
              </div>
            </div>

            <div class="member-editor-workspace view-edit" id="member-editor-workspace">
              <textarea id="editor-text" name="text" class="member-textarea" placeholder="使用 Markdown 编写文章内容...&#10;&#10;提示：可直接拖拽或 Ctrl+V 粘贴图片上传（JPG / PNG / GIF / WebP，单张不超过 <?php echo $uploadMaxMb; ?>MB）。" required></textarea>
              <div id="editor-preview" class="member-preview article"></div>
            </div>

            <div class="member-editor-status">
              <span id="editor-upload-status">支持拖拽或粘贴图片上传（单张 ≤ <?php echo $uploadMaxMb; ?>MB）</span>
              <span id="editor-word-count">0 字</span>
            </div>
          </div>

          <div class="member-meta-grid">
            <div class="member-field">
              <label>文章分类</label>
              <div class="member-category-list" id="editor-categories">
                <?php foreach ($categories as $cat): ?>
                  <label class="member-cat-pill">
                    <input type="checkbox" name="categories[]" value="<?php echo (int) $cat['mid']; ?>" />
                    <span><?php echo htmlspecialchars($cat['name'], ENT_QUOTES, 'UTF-8'); ?></span>
                  </label>
                <?php endforeach; ?>
              </div>
            </div>

            <div class="member-field">
              <label for="editor-tags">文章标签</label>
              <input id="editor-tags" name="tags" type="text" class="member-input" placeholder="多个标签用英文逗号分隔，如：PHP, Typecho" />
            </div>

            <div class="member-field">
              <label for="editor-cover">封面图 URL</label>
              <div class="member-input-group">
                <input id="editor-cover" name="cover" type="url" class="member-input" placeholder="留空将自动使用正文首图" />
                <button type="button" class="z-btn" id="editor-cover-upload-btn">
                  <span class="icon-[ph--upload-simple-bold]"></span>
                  <span>上传封面</span>
                </button>
                <input type="file" id="editor-cover-input" accept="image/jpeg,image/png,image/gif,image/webp" style="display:none" />
              </div>
              <div id="editor-cover-preview" class="member-cover-preview" style="display:none"></div>
            </div>

            <div class="member-field">
              <label for="editor-summary">自定义摘要（可选）</label>
              <input id="editor-summary" name="summary" type="text" class="member-input" maxlength="300" placeholder="一句话概括文章内容，留空自动截取" />
            </div>
          </div>

          <div class="member-uploads-section">
            <div class="member-uploads-header">
              <span>我上传的图片</span>
              <span class="uploads-hint">点击图片插入正文，或设为封面</span>
            </div>
            <div id="member-uploads-grid" class="member-uploads-grid"></div>
          </div>

          <div class="member-editor-footer">
            <label class="member-check">
              <input type="checkbox" id="editor-allow-comment" name="allowComment" value="1" checked />
              <span>允许读者评论</span>
            </label>
            <div class="member-editor-submit">
              <button type="button" class="z-btn" id="editor-save-draft-btn">
                <span class="icon-[ph--floppy-disk-bold]"></span>
                <span>保存草稿</span>
              </button>
              <button type="submit" class="z-btn primary" id="editor-publish-btn">
                <span class="icon-[ph--paper-plane-right-bold]"></span>
                <span><?php echo $canPublishDirect ? '立即发布' : '提交审核'; ?></span>
              </button>
            </div>
          </div>
        </form>
      </section>
    <?php endif; ?>

    <!-- Tab 2.5: Moments (Enhancement Plugin) -->
    <?php if ($canUseMoments): ?>
      <section class="member-panel card" data-member-panel="moments">
        <div class="member-editor-notice">
          <span class="icon-[ph--shooting-star-bold]"></span>
          <span id="moment-editor-tip">基于 Enhancement 插件发布瞬间，支持文字、标签、位置与最多 9 张图片（可拖拽或 Ctrl+V 粘贴上传）。</span>
          <?php if ($momentsPageUrl !== ''): ?>
            <a class="member-link-btn" href="<?php echo htmlspecialchars(clarity_safe_url($momentsPageUrl, '#'), ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer">查看瞬间页</a>
          <?php endif; ?>
          <button type="button" class="member-link-btn" id="moment-cancel-edit-btn" style="display:none">取消编辑</button>
        </div>

        <form id="member-moment-form" class="member-moment-form">
          <input type="hidden" id="moment-mid" name="mid" value="0" />

          <div class="moment-composer-box" id="moment-dropzone">
            <textarea id="moment-content" name="content" class="member-textarea moment-textarea" maxlength="5000" placeholder="记录此刻的想法、见闻或生活片段...（可直接拖拽或 Ctrl+V 粘贴图片上传）"></textarea>
            <div id="moment-media-preview" class="moment-media-preview" style="display:none"></div>
            <div class="moment-composer-bar">
              <div class="moment-bar-left">
                <button type="button" class="tb-btn tb-upload" id="moment-upload-btn">
                  <span class="icon-[ph--image-bold]"></span>
                  <span>添加图片</span>
                </button>
                <input type="file" id="moment-image-input" accept="image/jpeg,image/png,image/gif,image/webp" multiple style="display:none" />
                <span class="moment-upload-hint" id="moment-upload-status">最多 9 张，单张 ≤ <?php echo $uploadMaxMb; ?>MB</span>
              </div>
              <span class="moment-count" id="moment-char-count">0 / 5000</span>
            </div>
          </div>

          <div class="moment-meta-row">
            <div class="member-field">
              <label for="moment-tags">标签（逗号或空格分隔）</label>
              <input id="moment-tags" name="tags" type="text" class="member-input" placeholder="如：生活, 碎碎念" />
            </div>
            <div class="member-field">
              <label for="moment-location">位置（可选）</label>
              <input id="moment-location" name="location_address" type="text" class="member-input" maxlength="255" placeholder="如：上海 · 静安" />
            </div>
            <div class="member-field">
              <label for="moment-status">可见状态</label>
              <select id="moment-status" name="status" class="member-input">
                <option value="public">公开可见</option>
                <option value="private">私密隐藏</option>
              </select>
            </div>
          </div>

          <div class="member-editor-footer">
            <span class="uploads-hint">仅管理员可发布与管理瞬间</span>
            <button type="submit" class="z-btn primary" id="moment-submit-btn">
              <span class="icon-[ph--paper-plane-right-bold]"></span>
              <span id="moment-submit-text">发布瞬间</span>
            </button>
          </div>
        </form>

        <div class="member-moments-history">
          <div class="member-moments-history-head">
            <h3>最近瞬间</h3>
            <span id="member-moments-total" class="uploads-hint"></span>
          </div>
          <div id="member-moments-list" class="member-moments-list"></div>
          <div id="member-moments-pager" class="member-posts-pager"></div>
        </div>
      </section>
    <?php endif; ?>

    <!-- Tab 3: My Comments -->
    <section class="member-panel card" data-member-panel="comments">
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

    <!-- Tab 4: Profile & Password -->
    <section class="member-panel card<?php echo $defaultTab === 'profile' ? ' active' : ''; ?>" data-member-panel="profile">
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

    <script>
      (function () {
        const CONFIG = <?php echo clarity_json_for_script([
            'apiUrl' => $memberApiUrl,
            'csrfToken' => $csrfToken,
            'canContribute' => $canContribute,
            'canPublishDirect' => $canPublishDirect,
            'isAdmin' => $isAdmin,
            'canUseMoments' => $canUseMoments,
            'uploadMaxMb' => $uploadMaxMb,
            'initialPosts' => $initialPosts,
            'initialUploads' => $initialUploads,
            'initialMoments' => $initialMoments,
            'editCid' => $editCidParam,
        ]); ?>;

        const toastEl = document.getElementById('member-toast');
        let toastTimer = null;
        function showToast(msg, type = 'info') {
          if (!toastEl) return;
          toastEl.textContent = String(msg || '');
          toastEl.className = 'member-toast ' + type;
          toastEl.style.display = 'block';
          if (toastTimer) clearTimeout(toastTimer);
          toastTimer = setTimeout(() => {
            toastEl.style.display = 'none';
          }, type === 'error' ? 5000 : 3200);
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

        // Tab switching
        function switchMemberTab(tabName) {
          document.querySelectorAll('[data-member-tab]').forEach((btn) => {
            btn.classList.toggle('active', btn.dataset.memberTab === tabName);
          });
          document.querySelectorAll('[data-member-panel]').forEach((panel) => {
            panel.classList.toggle('active', panel.dataset.memberPanel === tabName);
          });
        }

        document.querySelectorAll('[data-member-tab]').forEach((btn) => {
          btn.addEventListener('click', () => switchMemberTab(btn.dataset.memberTab));
        });

        // Profile form
        const profileForm = document.getElementById('member-profile-form');
        if (profileForm) {
          profileForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const submitBtn = profileForm.querySelector('button[type="submit"]');
            if (submitBtn) submitBtn.disabled = true;
            try {
              const res = await apiPost('update_profile', new FormData(profileForm));
              showToast(res.message || '资料已更新', 'success');
              const nameEl = document.querySelector('.member-name');
              const newName = profileForm.querySelector('#profile-screenName')?.value?.trim();
              if (nameEl && newName) nameEl.textContent = newName;
            } catch (err) {
              showToast(err.message || '保存失败', 'error');
            } finally {
              if (submitBtn) submitBtn.disabled = false;
            }
          });
        }

        // Password form
        const pwdForm = document.getElementById('member-password-form');
        if (pwdForm) {
          pwdForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const submitBtn = pwdForm.querySelector('button[type="submit"]');
            if (submitBtn) submitBtn.disabled = true;
            try {
              const res = await apiPost('update_password', new FormData(pwdForm));
              showToast(res.message || '密码已更新', 'success');
              pwdForm.reset();
            } catch (err) {
              showToast(err.message || '修改密码失败', 'error');
            } finally {
              if (submitBtn) submitBtn.disabled = false;
            }
          });
        }

        if (!CONFIG.canContribute) return;

        // Contributor+ features: posts list, Markdown editor, image upload
        let currentFilter = 'all';
        let currentPage = 1;
        let uploadedAttachmentIds = [];
        let uploadsCache = Array.isArray(CONFIG.initialUploads) ? CONFIG.initialUploads.slice() : [];

        const postsListEl = document.getElementById('member-posts-list');
        const postsPagerEl = document.getElementById('member-posts-pager');
        const postForm = document.getElementById('member-post-form');
        const cidInput = document.getElementById('editor-cid');
        const titleInput = document.getElementById('editor-title');
        const textArea = document.getElementById('editor-text');
        const previewEl = document.getElementById('editor-preview');
        const workspaceEl = document.getElementById('member-editor-workspace');
        const tagsInput = document.getElementById('editor-tags');
        const coverInput = document.getElementById('editor-cover');
        const coverPreviewEl = document.getElementById('editor-cover-preview');
        const summaryInput = document.getElementById('editor-summary');
        const allowCommentInput = document.getElementById('editor-allow-comment');
        const wordCountEl = document.getElementById('editor-word-count');
        const uploadStatusEl = document.getElementById('editor-upload-status');
        const uploadsGridEl = document.getElementById('member-uploads-grid');
        const editorTabLabel = document.getElementById('member-editor-tab-label');
        const resetEditorBtn = document.getElementById('member-reset-editor-btn');
        const editorModeTip = document.getElementById('member-editor-mode-tip');

        function escapeHtml(str) {
          return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
        }

        function safePreviewUrl(url) {
          const u = String(url || '').trim();
          if (/^(https?:\/\/|\/)/i.test(u)) return escapeHtml(u);
          return '#';
        }

        function renderMarkdownPreview(md) {
          let src = String(md || '').replace(/\r\n/g, '\n');
          const codeBlocks = [];
          src = src.replace(/```([a-zA-Z0-9_-]*)\n([\s\S]*?)```/g, (_, lang, code) => {
            const idx = codeBlocks.length;
            codeBlocks.push('<pre><code>' + escapeHtml(code) + '</code></pre>');
            return '\u0000CODEBLOCK' + idx + '\u0000';
          });

          const lines = src.split('\n');
          const out = [];
          let inUl = false;
          for (let i = 0; i < lines.length; i++) {
            const line = lines[i];
            if (/^\u0000CODEBLOCK\d+\u0000$/.test(line.trim())) {
              if (inUl) { out.push('</ul>'); inUl = false; }
              out.push(line.trim());
              continue;
            }
            const hMatch = line.match(/^(#{1,6})\s+(.+)$/);
            if (hMatch) {
              if (inUl) { out.push('</ul>'); inUl = false; }
              const lvl = hMatch[1].length;
              out.push('<h' + lvl + '>' + inlineMd(hMatch[2]) + '</h' + lvl + '>');
              continue;
            }
            const qMatch = line.match(/^>\s?(.*)$/);
            if (qMatch) {
              if (inUl) { out.push('</ul>'); inUl = false; }
              out.push('<blockquote>' + inlineMd(qMatch[1]) + '</blockquote>');
              continue;
            }
            const ulMatch = line.match(/^[-*+]\s+(.+)$/);
            if (ulMatch) {
              if (!inUl) { out.push('<ul>'); inUl = true; }
              out.push('<li>' + inlineMd(ulMatch[1]) + '</li>');
              continue;
            }
            if (inUl) { out.push('</ul>'); inUl = false; }
            if (line.trim() === '') {
              continue;
            }
            if (/^---+$/.test(line.trim())) {
              out.push('<hr />');
              continue;
            }
            out.push('<p>' + inlineMd(line) + '</p>');
          }
          if (inUl) out.push('</ul>');

          let html = out.join('\n');
          html = html.replace(/\u0000CODEBLOCK(\d+)\u0000/g, (_, idx) => codeBlocks[Number(idx)] || '');
          return html || '<p style="color:var(--c-text-3)">暂无预览内容</p>';
        }

        function inlineMd(text) {
          let s = escapeHtml(text);
          s = s.replace(/`([^`]+)`/g, '<code>$1</code>');
          s = s.replace(/!\[([^\]]*)\]\(([^)\s]+)\)/g, (_, alt, url) => {
            return '<img src="' + safePreviewUrl(url) + '" alt="' + alt + '" loading="lazy" />';
          });
          s = s.replace(/\[([^\]]+)\]\(([^)\s]+)\)/g, (_, label, url) => {
            return '<a href="' + safePreviewUrl(url) + '" target="_blank" rel="noopener noreferrer">' + label + '</a>';
          });
          s = s.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');
          s = s.replace(/\*([^*]+)\*/g, '<em>$1</em>');
          return s;
        }

        function updateWordCountAndPreview() {
          const val = textArea ? textArea.value : '';
          if (wordCountEl) wordCountEl.textContent = val.replace(/\s+/g, '').length + ' 字';
          if (previewEl && workspaceEl && !workspaceEl.classList.contains('view-edit')) {
            previewEl.innerHTML = renderMarkdownPreview(val);
          }
        }

        function updateCoverPreview() {
          if (!coverPreviewEl || !coverInput) return;
          const url = coverInput.value.trim();
          coverPreviewEl.textContent = '';
          if (/^(https?:\/\/|\/)/i.test(url)) {
            const img = document.createElement('img');
            img.src = url;
            img.alt = '封面预览';
            coverPreviewEl.appendChild(img);
            coverPreviewEl.style.display = 'block';
          } else {
            coverPreviewEl.style.display = 'none';
          }
        }

        if (coverInput) {
          coverInput.addEventListener('input', updateCoverPreview);
        }

        function insertAtCursor(snippet) {
          if (!textArea) return;
          const start = textArea.selectionStart || 0;
          const end = textArea.selectionEnd || 0;
          const before = textArea.value.slice(0, start);
          const after = textArea.value.slice(end);
          textArea.value = before + snippet + after;
          const pos = start + snippet.length;
          textArea.focus();
          textArea.setSelectionRange(pos, pos);
          updateWordCountAndPreview();
        }

        function wrapSelection(prefix, suffix, placeholder) {
          if (!textArea) return;
          const start = textArea.selectionStart || 0;
          const end = textArea.selectionEnd || 0;
          const selected = textArea.value.slice(start, end) || placeholder;
          const inserted = prefix + selected + suffix;
          textArea.value = textArea.value.slice(0, start) + inserted + textArea.value.slice(end);
          textArea.focus();
          textArea.setSelectionRange(start + prefix.length, start + prefix.length + selected.length);
          updateWordCountAndPreview();
        }

        document.querySelectorAll('[data-md-action]').forEach((btn) => {
          btn.addEventListener('click', () => {
            const act = btn.dataset.mdAction;
            if (act === 'h2') wrapSelection('\n## ', '\n', '小标题');
            else if (act === 'bold') wrapSelection('**', '**', '加粗文字');
            else if (act === 'italic') wrapSelection('*', '*', '斜体文字');
            else if (act === 'quote') wrapSelection('\n> ', '\n', '引用内容');
            else if (act === 'code') wrapSelection('\n```\n', '\n```\n', '代码内容');
            else if (act === 'link') wrapSelection('[', '](https://)', '链接文字');
          });
        });

        document.querySelectorAll('[data-editor-view]').forEach((btn) => {
          btn.addEventListener('click', () => {
            const mode = btn.dataset.editorView;
            document.querySelectorAll('[data-editor-view]').forEach((b) => b.classList.toggle('active', b === btn));
            if (workspaceEl) {
              workspaceEl.classList.remove('view-edit', 'view-split', 'view-preview');
              workspaceEl.classList.add('view-' + mode);
            }
            updateWordCountAndPreview();
          });
        });

        if (textArea) {
          textArea.addEventListener('input', updateWordCountAndPreview);
        }

        // Render uploads gallery safely via DOM
        function renderUploads() {
          if (!uploadsGridEl) return;
          uploadsGridEl.textContent = '';
          if (!uploadsCache.length) {
            const empty = document.createElement('div');
            empty.className = 'uploads-empty';
            empty.textContent = '暂无已上传图片，点击上方「上传图片」或拖拽/粘贴图片即可上传';
            uploadsGridEl.appendChild(empty);
            return;
          }
          uploadsCache.forEach((item) => {
            const card = document.createElement('div');
            card.className = 'upload-thumb';

            const img = document.createElement('img');
            img.src = item.url;
            img.alt = item.name || '图片';
            img.loading = 'lazy';
            img.addEventListener('click', () => {
              insertAtCursor('\n![' + (item.name || '图片').replace(/[\[\]]/g, '') + '](' + item.url + ')\n');
              showToast('已插入图片到正文', 'success');
            });

            const actions = document.createElement('div');
            actions.className = 'upload-thumb-actions';

            const insertBtn = document.createElement('button');
            insertBtn.type = 'button';
            insertBtn.textContent = '插入';
            insertBtn.addEventListener('click', () => {
              insertAtCursor('\n![' + (item.name || '图片').replace(/[\[\]]/g, '') + '](' + item.url + ')\n');
              showToast('已插入图片到正文', 'success');
            });

            const coverBtn = document.createElement('button');
            coverBtn.type = 'button';
            coverBtn.textContent = '封面';
            coverBtn.addEventListener('click', () => {
              if (coverInput) {
                coverInput.value = item.url;
                updateCoverPreview();
                showToast('已设为文章封面', 'success');
              }
            });

            actions.appendChild(insertBtn);
            actions.appendChild(coverBtn);
            card.appendChild(img);
            card.appendChild(actions);
            uploadsGridEl.appendChild(card);
          });
        }

        async function uploadSingleImage(file, targetMode = 'content') {
          const maxBytes = CONFIG.uploadMaxMb * 1024 * 1024;
          if (!file || !/^image\/(jpeg|png|gif|webp)$/i.test(file.type || '')) {
            showToast('仅支持 JPG / PNG / GIF / WebP 格式图片', 'error');
            return;
          }
          if (file.size > maxBytes) {
            showToast('单张图片大小不能超过 ' + CONFIG.uploadMaxMb + 'MB', 'error');
            return;
          }
          if (uploadStatusEl) uploadStatusEl.textContent = '正在上传 ' + file.name + ' ...';
          try {
            const fd = new FormData();
            fd.append('file', file);
            fd.append('cid', cidInput ? cidInput.value : '0');
            const res = await apiPost('upload_image', fd);
            const info = res.data;
            if (info && info.url) {
              if (info.cid) uploadedAttachmentIds.push(info.cid);
              uploadsCache.unshift(info);
              if (uploadsCache.length > 24) uploadsCache = uploadsCache.slice(0, 24);
              renderUploads();
              if (targetMode === 'cover' && coverInput) {
                coverInput.value = info.url;
                updateCoverPreview();
                showToast('封面上传成功', 'success');
              } else {
                const safeAlt = (info.name || '图片').replace(/[\[\]\r\n]/g, '');
                insertAtCursor('\n![' + safeAlt + '](' + info.url + ')\n');
                showToast('图片上传成功并已插入正文', 'success');
              }
            }
          } catch (err) {
            showToast(err.message || '图片上传失败', 'error');
          } finally {
            if (uploadStatusEl) {
              uploadStatusEl.textContent = '支持拖拽或粘贴图片上传（单张 ≤ ' + CONFIG.uploadMaxMb + 'MB）';
            }
          }
        }

        const imageInput = document.getElementById('editor-image-input');
        const uploadBtn = document.getElementById('editor-upload-btn');
        if (uploadBtn && imageInput) {
          uploadBtn.addEventListener('click', () => imageInput.click());
          imageInput.addEventListener('change', async () => {
            const files = Array.from(imageInput.files || []);
            for (const f of files) {
              await uploadSingleImage(f, 'content');
            }
            imageInput.value = '';
          });
        }

        const coverUploadBtn = document.getElementById('editor-cover-upload-btn');
        const coverFileInput = document.getElementById('editor-cover-input');
        if (coverUploadBtn && coverFileInput) {
          coverUploadBtn.addEventListener('click', () => coverFileInput.click());
          coverFileInput.addEventListener('change', async () => {
            const f = coverFileInput.files && coverFileInput.files[0];
            if (f) await uploadSingleImage(f, 'cover');
            coverFileInput.value = '';
          });
        }

        // Drag & drop + Ctrl+V paste image upload
        const dropzone = document.getElementById('member-editor-dropzone');
        if (dropzone) {
          ['dragenter', 'dragover'].forEach((evt) => {
            dropzone.addEventListener(evt, (e) => {
              e.preventDefault();
              dropzone.classList.add('is-dragging');
            });
          });
          ['dragleave', 'drop'].forEach((evt) => {
            dropzone.addEventListener(evt, (e) => {
              e.preventDefault();
              dropzone.classList.remove('is-dragging');
            });
          });
          dropzone.addEventListener('drop', async (e) => {
            const files = Array.from(e.dataTransfer?.files || []).filter((f) => /^image\//i.test(f.type));
            for (const f of files) {
              await uploadSingleImage(f, 'content');
            }
          });
        }

        if (textArea) {
          textArea.addEventListener('paste', async (e) => {
            const items = Array.from(e.clipboardData?.items || []);
            const imgItems = items.filter((it) => it.kind === 'file' && /^image\//i.test(it.type));
            if (!imgItems.length) return;
            e.preventDefault();
            for (const item of imgItems) {
              const file = item.getAsFile();
              if (file) await uploadSingleImage(file, 'content');
            }
          });
        }

        function resetEditor() {
          if (!postForm) return;
          postForm.reset();
          if (cidInput) cidInput.value = '0';
          if (allowCommentInput) allowCommentInput.checked = true;
          uploadedAttachmentIds = [];
          if (editorTabLabel) editorTabLabel.textContent = '发布文章';
          if (resetEditorBtn) resetEditorBtn.style.display = 'none';
          if (editorModeTip) {
            editorModeTip.textContent = CONFIG.canPublishDirect
              ? '你拥有直接发布权限，提交后文章将立即公开显示。'
              : '贡献者提交的文章将自动进入「待审核」状态，经管理员审核后公开展示。';
          }
          updateCoverPreview();
          updateWordCountAndPreview();
        }

        async function loadPostIntoEditor(cid) {
          try {
            const res = await apiGet('post', { cid: String(cid) });
            const p = res.data;
            if (!p) return;
            if (cidInput) cidInput.value = String(p.cid);
            if (titleInput) titleInput.value = p.title || '';
            if (textArea) textArea.value = p.text || '';
            if (tagsInput) tagsInput.value = p.tags || '';
            if (coverInput) coverInput.value = p.cover || '';
            if (summaryInput) summaryInput.value = p.summary || '';
            if (allowCommentInput) allowCommentInput.checked = !!p.allowComment;

            const selectedCats = new Set((p.categories || []).map(Number));
            document.querySelectorAll('#editor-categories input[type="checkbox"]').forEach((cb) => {
              cb.checked = selectedCats.has(Number(cb.value));
            });

            if (editorTabLabel) editorTabLabel.textContent = '编辑文章 #' + p.cid;
            if (resetEditorBtn) resetEditorBtn.style.display = 'inline-block';
            if (editorModeTip) {
              editorModeTip.textContent = '正在编辑文章 #' + p.cid + (CONFIG.canPublishDirect ? '' : '（保存发布后将重新进入待审核状态）');
            }
            updateCoverPreview();
            updateWordCountAndPreview();
            switchMemberTab('editor');
          } catch (err) {
            showToast(err.message || '加载文章失败', 'error');
          }
        }

        async function submitPost(mode) {
          if (!postForm) return;
          const title = titleInput ? titleInput.value.trim() : '';
          const text = textArea ? textArea.value.trim() : '';
          if (!title) { showToast('请填写文章标题', 'error'); titleInput?.focus(); return; }
          if (!text) { showToast('请填写文章正文', 'error'); textArea?.focus(); return; }

          const publishBtn = document.getElementById('editor-publish-btn');
          const draftBtn = document.getElementById('editor-save-draft-btn');
          if (publishBtn) publishBtn.disabled = true;
          if (draftBtn) draftBtn.disabled = true;

          try {
            const fd = new FormData(postForm);
            fd.set('mode', mode);
            fd.set('allowComment', allowCommentInput && allowCommentInput.checked ? '1' : '0');
            uploadedAttachmentIds.forEach((id) => fd.append('attachments[]', String(id)));
            const res = await apiPost('save_post', fd);
            showToast(res.message || '保存成功', 'success');
            if (mode === 'draft' && res.data && res.data.cid) {
              if (cidInput) cidInput.value = String(res.data.cid);
              if (editorTabLabel) editorTabLabel.textContent = '编辑草稿 #' + res.data.cid;
              if (resetEditorBtn) resetEditorBtn.style.display = 'inline-block';
            } else {
              resetEditor();
              switchMemberTab('posts');
            }
            await fetchPosts(currentFilter, 1);
          } catch (err) {
            showToast(err.message || '保存失败', 'error');
          } finally {
            if (publishBtn) publishBtn.disabled = false;
            if (draftBtn) draftBtn.disabled = false;
          }
        }

        if (postForm) {
          postForm.addEventListener('submit', (e) => {
            e.preventDefault();
            submitPost('publish');
          });
        }

        document.getElementById('editor-save-draft-btn')?.addEventListener('click', () => submitPost('draft'));
        resetEditorBtn?.addEventListener('click', resetEditor);
        document.getElementById('member-new-post-btn')?.addEventListener('click', () => {
          resetEditor();
          switchMemberTab('editor');
        });
        document.getElementById('member-list-new-btn')?.addEventListener('click', () => {
          resetEditor();
          switchMemberTab('editor');
        });

        // Render posts list safely via DOM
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

            const editBtn = document.createElement('button');
            editBtn.type = 'button';
            editBtn.className = 'z-btn';
            editBtn.textContent = '编辑';
            editBtn.addEventListener('click', () => loadPostIntoEditor(item.cid));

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
                showToast(res.message || '已删除', 'success');
                await fetchPosts(currentFilter, currentPage);
              } catch (err) {
                showToast(err.message || '删除失败', 'error');
                delBtn.disabled = false;
              }
            });

            ops.append(editBtn, delBtn);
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
        renderUploads();
        updateWordCountAndPreview();

        if (CONFIG.editCid > 0) {
          loadPostIntoEditor(CONFIG.editCid);
        }

        // Enhancement Moments Publisher & History
        if (CONFIG.canUseMoments) {
          let momentMedia = [];
          let momentPage = 1;

          const momentForm = document.getElementById('member-moment-form');
          const momentMidInput = document.getElementById('moment-mid');
          const momentContentEl = document.getElementById('moment-content');
          const momentTagsInput = document.getElementById('moment-tags');
          const momentLocationInput = document.getElementById('moment-location');
          const momentStatusSelect = document.getElementById('moment-status');
          const momentMediaPreviewEl = document.getElementById('moment-media-preview');
          const momentUploadBtn = document.getElementById('moment-upload-btn');
          const momentImageInput = document.getElementById('moment-image-input');
          const momentUploadStatusEl = document.getElementById('moment-upload-status');
          const momentCharCountEl = document.getElementById('moment-char-count');
          const momentSubmitBtn = document.getElementById('moment-submit-btn');
          const momentSubmitText = document.getElementById('moment-submit-text');
          const momentCancelEditBtn = document.getElementById('moment-cancel-edit-btn');
          const momentEditorTip = document.getElementById('moment-editor-tip');
          const momentsListEl = document.getElementById('member-moments-list');
          const momentsPagerEl = document.getElementById('member-moments-pager');
          const momentsTotalEl = document.getElementById('member-moments-total');
          const momentDropzone = document.getElementById('moment-dropzone');

          function updateMomentCharCount() {
            if (momentCharCountEl && momentContentEl) {
              momentCharCountEl.textContent = momentContentEl.value.length + ' / 5000';
            }
          }

          function renderMomentMedia() {
            if (!momentMediaPreviewEl) return;
            momentMediaPreviewEl.textContent = '';
            if (!momentMedia.length) {
              momentMediaPreviewEl.style.display = 'none';
              return;
            }
            momentMediaPreviewEl.style.display = 'grid';
            momentMedia.forEach((item, idx) => {
              const card = document.createElement('div');
              card.className = 'moment-media-thumb';
              const img = document.createElement('img');
              img.src = item.url;
              img.alt = '配图';
              const del = document.createElement('button');
              del.type = 'button';
              del.className = 'moment-media-remove';
              del.title = '移除图片';
              del.textContent = '×';
              del.addEventListener('click', () => {
                momentMedia.splice(idx, 1);
                renderMomentMedia();
              });
              card.append(img, del);
              momentMediaPreviewEl.appendChild(card);
            });
          }

          function resetMomentForm() {
            if (!momentForm) return;
            momentForm.reset();
            if (momentMidInput) momentMidInput.value = '0';
            momentMedia = [];
            renderMomentMedia();
            updateMomentCharCount();
            if (momentSubmitText) momentSubmitText.textContent = '发布瞬间';
            if (momentCancelEditBtn) momentCancelEditBtn.style.display = 'none';
            if (momentEditorTip) {
              momentEditorTip.textContent = '基于 Enhancement 插件发布瞬间，支持文字、标签、位置与最多 9 张图片（可拖拽或 Ctrl+V 粘贴上传）。';
            }
          }

          async function uploadMomentImage(file) {
            if (momentMedia.length >= 9) {
              showToast('每条瞬间最多添加 9 张图片', 'error');
              return;
            }
            const maxBytes = CONFIG.uploadMaxMb * 1024 * 1024;
            if (!file || !/^image\/(jpeg|png|gif|webp)$/i.test(file.type || '')) {
              showToast('仅支持 JPG / PNG / GIF / WebP 格式图片', 'error');
              return;
            }
            if (file.size > maxBytes) {
              showToast('单张图片大小不能超过 ' + CONFIG.uploadMaxMb + 'MB', 'error');
              return;
            }
            if (momentUploadStatusEl) momentUploadStatusEl.textContent = '正在上传 ' + file.name + ' ...';
            try {
              const fd = new FormData();
              fd.append('file', file);
              fd.append('cid', '0');
              const res = await apiPost('upload_image', fd);
              if (res.data && res.data.url) {
                momentMedia.push({ type: 'PHOTO', url: res.data.url });
                renderMomentMedia();
                uploadsCache.unshift(res.data);
                if (uploadsCache.length > 24) uploadsCache = uploadsCache.slice(0, 24);
                renderUploads();
                showToast('瞬间配图上传成功', 'success');
              }
            } catch (err) {
              showToast(err.message || '图片上传失败', 'error');
            } finally {
              if (momentUploadStatusEl) {
                momentUploadStatusEl.textContent = '最多 9 张，单张 ≤ ' + CONFIG.uploadMaxMb + 'MB';
              }
            }
          }

          momentContentEl?.addEventListener('input', updateMomentCharCount);
          momentUploadBtn?.addEventListener('click', () => momentImageInput?.click());
          momentImageInput?.addEventListener('change', async () => {
            const files = Array.from(momentImageInput.files || []);
            for (const f of files) {
              if (momentMedia.length >= 9) break;
              await uploadMomentImage(f);
            }
            momentImageInput.value = '';
          });

          if (momentDropzone) {
            ['dragenter', 'dragover'].forEach((evt) => {
              momentDropzone.addEventListener(evt, (e) => {
                e.preventDefault();
                momentDropzone.classList.add('is-dragging');
              });
            });
            ['dragleave', 'drop'].forEach((evt) => {
              momentDropzone.addEventListener(evt, (e) => {
                e.preventDefault();
                momentDropzone.classList.remove('is-dragging');
              });
            });
            momentDropzone.addEventListener('drop', async (e) => {
              const files = Array.from(e.dataTransfer?.files || []).filter((f) => /^image\//i.test(f.type));
              for (const f of files) {
                if (momentMedia.length >= 9) break;
                await uploadMomentImage(f);
              }
            });
          }

          momentContentEl?.addEventListener('paste', async (e) => {
            const items = Array.from(e.clipboardData?.items || []);
            const imgItems = items.filter((it) => it.kind === 'file' && /^image\//i.test(it.type));
            if (!imgItems.length) return;
            e.preventDefault();
            for (const item of imgItems) {
              if (momentMedia.length >= 9) break;
              const file = item.getAsFile();
              if (file) await uploadMomentImage(file);
            }
          });

          momentCancelEditBtn?.addEventListener('click', resetMomentForm);
          document.getElementById('member-new-moment-btn')?.addEventListener('click', () => {
            resetMomentForm();
            switchMemberTab('moments');
            momentContentEl?.focus();
          });

          momentForm?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const content = momentContentEl ? momentContentEl.value.trim() : '';
            if (!content && !momentMedia.length) {
              showToast('请输入瞬间内容或至少上传一张图片', 'error');
              momentContentEl?.focus();
              return;
            }
            if (momentSubmitBtn) momentSubmitBtn.disabled = true;
            try {
              const fd = new FormData(momentForm);
              fd.set('media_json', JSON.stringify(momentMedia));
              const res = await apiPost('save_moment', fd);
              showToast(res.message || '瞬间已发布', 'success');
              resetMomentForm();
              await fetchMoments(1);
            } catch (err) {
              showToast(err.message || '发布瞬间失败', 'error');
            } finally {
              if (momentSubmitBtn) momentSubmitBtn.disabled = false;
            }
          });

          function renderMoments(data) {
            if (!momentsListEl || !momentsPagerEl) return;
            momentsListEl.textContent = '';
            momentsPagerEl.textContent = '';
            const total = Number((data && data.total) || 0);
            if (momentsTotalEl) momentsTotalEl.textContent = '共 ' + total + ' 条';

            const items = (data && Array.isArray(data.items)) ? data.items : [];
            if (!items.length) {
              const empty = document.createElement('div');
              empty.className = 'empty-state';
              const icon = document.createElement('span');
              icon.className = 'icon-[ph--shooting-star-bold]';
              const p = document.createElement('p');
              p.textContent = '暂无瞬间记录';
              empty.append(icon, p);
              momentsListEl.appendChild(empty);
              return;
            }

            items.forEach((item) => {
              const card = document.createElement('article');
              card.className = 'member-moment-item';

              const head = document.createElement('div');
              head.className = 'member-moment-head';

              const metaLeft = document.createElement('div');
              metaLeft.className = 'member-moment-meta';

              const badge = document.createElement('span');
              badge.className = 'member-badge ' + (item.status === 'private' ? 'draft' : 'publish');
              badge.textContent = item.status === 'private' ? '私密' : '公开';
              metaLeft.appendChild(badge);

              const timeSpan = document.createElement('span');
              timeSpan.textContent = item.time || '';
              metaLeft.appendChild(timeSpan);

              if (item.location_address) {
                const locSpan = document.createElement('span');
                locSpan.textContent = '· ' + item.location_address;
                metaLeft.appendChild(locSpan);
              }

              const ops = document.createElement('div');
              ops.className = 'member-post-ops';

              if (item.url) {
                const viewA = document.createElement('a');
                viewA.className = 'z-btn';
                viewA.href = item.url;
                viewA.target = '_blank';
                viewA.rel = 'noopener noreferrer';
                viewA.textContent = '查看';
                ops.appendChild(viewA);
              }

              if (CONFIG.isAdmin && item.mid > 0) {
                const editBtn = document.createElement('button');
                editBtn.type = 'button';
                editBtn.className = 'z-btn';
                editBtn.textContent = '编辑';
                editBtn.addEventListener('click', () => {
                  if (momentMidInput) momentMidInput.value = String(item.mid);
                  if (momentContentEl) momentContentEl.value = item.plainText || item.content || '';
                  if (momentTagsInput) momentTagsInput.value = Array.isArray(item.tags) ? item.tags.join(', ') : '';
                  if (momentLocationInput) momentLocationInput.value = item.location_address || '';
                  if (momentStatusSelect) momentStatusSelect.value = item.status === 'private' ? 'private' : 'public';
                  momentMedia = Array.isArray(item.media) ? item.media.map((m) => ({ type: m.type || 'PHOTO', url: m.url })) : [];
                  renderMomentMedia();
                  updateMomentCharCount();
                  if (momentSubmitText) momentSubmitText.textContent = '保存修改';
                  if (momentCancelEditBtn) momentCancelEditBtn.style.display = 'inline-block';
                  if (momentEditorTip) momentEditorTip.textContent = '正在编辑瞬间 #' + item.mid;
                  momentContentEl?.focus();
                  momentForm?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                });

                const delBtn = document.createElement('button');
                delBtn.type = 'button';
                delBtn.className = 'z-btn danger';
                delBtn.textContent = '删除';
                delBtn.addEventListener('click', async () => {
                  if (!window.confirm('确认删除瞬间 #' + item.mid + '？')) return;
                  delBtn.disabled = true;
                  try {
                    const fd = new FormData();
                    fd.append('mid', String(item.mid));
                    const res = await apiPost('delete_moment', fd);
                    showToast(res.message || '瞬间已删除', 'success');
                    await fetchMoments(momentPage);
                  } catch (err) {
                    showToast(err.message || '删除失败', 'error');
                    delBtn.disabled = false;
                  }
                });

                ops.append(editBtn, delBtn);
              }

              head.append(metaLeft, ops);
              card.appendChild(head);

              const textP = document.createElement('p');
              textP.className = 'member-moment-text';
              textP.textContent = item.plainText || (Array.isArray(item.media) && item.media.length ? '[图片瞬间]' : '');
              card.appendChild(textP);

              if (Array.isArray(item.media) && item.media.length) {
                const mediaStrip = document.createElement('div');
                mediaStrip.className = 'member-moment-thumbs';
                item.media.forEach((m) => {
                  if (!m || !m.url) return;
                  const img = document.createElement('img');
                  img.src = m.url;
                  img.alt = '瞬间图片';
                  img.loading = 'lazy';
                  mediaStrip.appendChild(img);
                });
                card.appendChild(mediaStrip);
              }

              if (Array.isArray(item.tags) && item.tags.length) {
                const tagsWrap = document.createElement('div');
                tagsWrap.className = 'member-moment-tags';
                item.tags.forEach((t) => {
                  const tagSpan = document.createElement('span');
                  tagSpan.className = 'member-moment-tag';
                  tagSpan.textContent = '#' + t;
                  tagsWrap.appendChild(tagSpan);
                });
                card.appendChild(tagsWrap);
              }

              momentsListEl.appendChild(card);
            });

            const totalPages = Number((data && data.totalPages) || 1);
            const page = Number((data && data.page) || 1);
            if (totalPages > 1) {
              const prev = document.createElement('button');
              prev.type = 'button';
              prev.className = 'z-btn';
              prev.textContent = '上一页';
              prev.disabled = page <= 1;
              prev.addEventListener('click', () => fetchMoments(page - 1));

              const info = document.createElement('span');
              info.className = 'pager-info';
              info.textContent = page + ' / ' + totalPages;

              const next = document.createElement('button');
              next.type = 'button';
              next.className = 'z-btn';
              next.textContent = '下一页';
              next.disabled = page >= totalPages;
              next.addEventListener('click', () => fetchMoments(page + 1));

              momentsPagerEl.append(prev, info, next);
            }
          }

          async function fetchMoments(page) {
            momentPage = page || 1;
            try {
              const res = await apiGet('moments', { page: String(momentPage) });
              renderMoments(res.data);
            } catch (err) {
              showToast(err.message || '加载瞬间列表失败', 'error');
            }
          }

          renderMoments(CONFIG.initialMoments);
          updateMomentCharCount();
        }
      })();
    </script>
  <?php endif; ?>
</div>

<?php $this->need('footer.php'); ?>
