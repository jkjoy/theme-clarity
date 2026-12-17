<?php
/**
 * 友链
 *
 * @package custom
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$linksTitle = trim((string) clarity_opt('links_title', '友链'));
clarity_set('showAside', false);
clarity_set('pageTitle', $linksTitle);
clarity_set('isLinksPage', true);
?>
<?php $this->need('header.php'); ?>
<?php
$logoFallback = \Typecho\Common::url('assets/images/logo.svg', $this->options->themeUrl);
$logo = clarity_safe_url(clarity_site_logo($logoFallback), $logoFallback);
$siteSubtitle = trim((string) clarity_opt('subtitle', $this->options->description));
$groups = clarity_links_groups();

$myInfoRaw = trim((string) clarity_opt('links_my_info', ''));
$myInfo = $myInfoRaw !== '' ? json_decode($myInfoRaw, true) : [];
if (!is_array($myInfo)) $myInfo = [];
$myTitle = (string) ($myInfo['title'] ?? $this->options->title);
$myUrl = clarity_safe_url((string) ($myInfo['url'] ?? $this->options->siteUrl), (string) $this->options->siteUrl);
$myLogo = clarity_safe_url((string) ($myInfo['logo'] ?? $logo), '');
$myDesc = (string) ($myInfo['description'] ?? $siteSubtitle);
$myRss = clarity_safe_url((string) ($myInfo['rss'] ?? $this->options->feedUrl), '');
$linksApply = trim((string) clarity_opt('links_apply', ''));
$enhancementEnabled = isset($this->options->plugins['activated']['Enhancement']);
$enhancementTurnstileRequired = $enhancementEnabled && class_exists('Enhancement_Plugin') && Enhancement_Plugin::turnstileReady();
$enhancementAction = $enhancementEnabled ? Helper::security()->getIndex('/action/enhancement-submit') : '';
$enhancementSubmitted = $this->request->get('enhancement_submitted') ? true : false;

$flatLinks = [];
if (is_array($groups)) {
    foreach ($groups as $group) {
        if (!is_array($group)) continue;
        $links = $group['links'] ?? [];
        if (!is_array($links)) continue;
        foreach ($links as $link) {
            if (!is_array($link)) continue;
            $safeLinkUrl = clarity_safe_url((string) ($link['url'] ?? ''), '');
            $flatLinks[] = [
                'name' => (string) ($link['name'] ?? $link['title'] ?? ''),
                'url' => $safeLinkUrl,
                'logo' => clarity_safe_url((string) ($link['logo'] ?? ''), ''),
                'desc' => (string) ($link['desc'] ?? $link['description'] ?? ''),
            ];
        }
    }
}
?>

<?php clarity_render_brand_header($linksTitle, true); ?>

<div class="links-page">
  <?php if (is_array($groups)): ?>
    <?php foreach ($groups as $group): ?>
      <?php
      if (!is_array($group)) continue;
      $groupTitle = $group['title'] ?? '';
      $groupDesc = $group['description'] ?? '';
      $links = $group['links'] ?? [];
      if (!is_array($links) || empty($links)) continue;
      ?>
      <section class="feed-group">
        <h3 class="feed-title"><?php echo htmlspecialchars((string) $groupTitle, ENT_QUOTES, 'UTF-8'); ?></h3>
        <?php if (!empty($groupDesc)): ?>
          <p class="feed-desc"><?php echo htmlspecialchars((string) $groupDesc, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>

        <menu class="feed-list">
          <?php foreach ($links as $link): ?>
            <?php
            if (!is_array($link)) continue;
            $name = (string) ($link['name'] ?? $link['title'] ?? '');
            $url = clarity_safe_url((string) ($link['url'] ?? '#'), '#');
            $logoUrl = clarity_safe_url((string) ($link['logo'] ?? ''), '');
            $desc = (string) ($link['desc'] ?? $link['description'] ?? '');
            $domain = preg_replace('#^https?://#', '', $url);
            ?>
            <li>
              <div class="feed-card-wrapper" data-link="<?php echo htmlspecialchars($url, ENT_QUOTES, 'UTF-8'); ?>">
                <a href="<?php echo htmlspecialchars($url, ENT_QUOTES, 'UTF-8'); ?>" class="feed-card gradient-card" target="_blank" rel="noopener noreferrer">
                  <div class="avatar">
                    <?php if ($logoUrl !== ''): ?>
                      <img src="<?php echo htmlspecialchars($logoUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>" loading="lazy" />
                    <?php else: ?>
                      <span class="icon-[ph--link-bold]"></span>
                    <?php endif; ?>
                  </div>
                  <span class="author"><?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?></span>
                </a>

                <div class="feed-tooltip">
                  <div class="site-content">
                    <?php if ($logoUrl !== ''): ?>
                      <img class="site-icon" src="<?php echo htmlspecialchars($logoUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>" />
                    <?php else: ?>
                      <span class="icon-[ph--link-bold]"></span>
                    <?php endif; ?>
                    <div class="site-info">
                      <h4 class="text-creative"><?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?></h4>
                      <code class="domain"><?php echo htmlspecialchars((string) $domain, ENT_QUOTES, 'UTF-8'); ?></code>
                    </div>
                  </div>
                  <div class="desc-content">
                    <p><?php echo htmlspecialchars($desc, ENT_QUOTES, 'UTF-8'); ?></p>
                  </div>
                </div>
              </div>
            </li>
          <?php endforeach; ?>
        </menu>
      </section>
    <?php endforeach; ?>
  <?php endif; ?>

  <div class="custom-tabs-container" id="link-tabs">
    <div class="custom-tabs-header">
      <div class="custom-tabs-nav">
        <button class="custom-tab-item active" data-tab="tab-info" onclick="switchTab(this)">我的博客信息</button>
        <button class="custom-tab-item" data-tab="tab-apply" onclick="switchTab(this)">申请友链</button>
      </div>
    </div>

    <div class="custom-tabs-content">
      <div id="tab-info" class="custom-tab-pane active">
        <div class="link-tab">
          <div class="my-feed-card gradient-card">
            <div class="avatar">
              <?php if ($myLogo !== ''): ?>
                <img src="<?php echo htmlspecialchars($myLogo, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($myTitle, ENT_QUOTES, 'UTF-8'); ?>" />
              <?php else: ?>
                <span class="icon-[ph--planet-bold]"></span>
              <?php endif; ?>
            </div>
            <div class="info">
              <span class="author"><?php echo htmlspecialchars($myTitle, ENT_QUOTES, 'UTF-8'); ?></span>
              <span class="title"><?php echo htmlspecialchars($myDesc, ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
          </div>

          <div class="copy-fields">
            <div class="copy-item">
              <span class="prompt">名称</span>
              <div class="code"><?php echo htmlspecialchars($myTitle, ENT_QUOTES, 'UTF-8'); ?></div>
              <button class="operation copy-btn" aria-label="复制" data-copy="<?php echo htmlspecialchars($myTitle, ENT_QUOTES, 'UTF-8'); ?>">
                <span class="icon-[ph--copy-bold]"></span>
              </button>
            </div>
            <div class="copy-item">
              <span class="prompt">网址</span>
              <div class="code"><?php echo htmlspecialchars($myUrl, ENT_QUOTES, 'UTF-8'); ?></div>
              <button class="operation copy-btn" aria-label="复制" data-copy="<?php echo htmlspecialchars($myUrl, ENT_QUOTES, 'UTF-8'); ?>">
                <span class="icon-[ph--copy-bold]"></span>
              </button>
            </div>
            <div class="copy-item">
              <span class="prompt">Logo</span>
              <div class="code"><?php echo htmlspecialchars($myLogo, ENT_QUOTES, 'UTF-8'); ?></div>
              <button class="operation copy-btn" aria-label="复制" data-copy="<?php echo htmlspecialchars($myLogo, ENT_QUOTES, 'UTF-8'); ?>">
                <span class="icon-[ph--copy-bold]"></span>
              </button>
            </div>
            <div class="copy-item">
              <span class="prompt">描述</span>
              <div class="code"><?php echo htmlspecialchars($myDesc, ENT_QUOTES, 'UTF-8'); ?></div>
              <button class="operation copy-btn" aria-label="复制" data-copy="<?php echo htmlspecialchars($myDesc, ENT_QUOTES, 'UTF-8'); ?>">
                <span class="icon-[ph--copy-bold]"></span>
              </button>
            </div>
            <div class="copy-item">
              <span class="prompt">RSS</span>
              <div class="code"><?php echo htmlspecialchars($myRss, ENT_QUOTES, 'UTF-8'); ?></div>
              <button class="operation copy-btn" aria-label="复制" data-copy="<?php echo htmlspecialchars($myRss, ENT_QUOTES, 'UTF-8'); ?>">
                <span class="icon-[ph--copy-bold]"></span>
              </button>
            </div>
          </div>
        </div>
      </div>

      <div id="tab-apply" class="custom-tab-pane">
        <div class="link-tab">
          <div class="apply-content article">
            <?php if ($linksApply !== ''): ?>
              <?php echo $linksApply; ?>
            <?php else: ?>
              <p>欢迎与我交换友链！请在评论区留下你的博客信息：</p>
              <ul>
                <li><strong>博客名称</strong>：你的博客标题</li>
                <li><strong>博客地址</strong>：你的博客 URL</li>
                <li><strong>博客描述</strong>：一句话介绍</li>
                <li><strong>博客头像</strong>：Logo 或头像链接</li>
              </ul>
              <p>我会尽快审核并添加你的友链。</p>
            <?php endif; ?>
          </div>
          <div class="link-submit-actions">
            <?php if ($enhancementEnabled): ?>
              <div class="link-submit-content">
                <?php if ($enhancementSubmitted): ?>
                  <div class="submit-message success" style="display:flex;">
                    <span class="msg-icon">✓</span>
                    <span class="msg-text">提交成功，等待审核。</span>
                  </div>
                <?php endif; ?>
                <form id="link-submit-form" class="link-submit-form" method="post" action="<?php echo htmlspecialchars($enhancementAction, ENT_QUOTES, 'UTF-8'); ?>">
                  <div id="submit-message" class="submit-message" style="display:none"></div>
                  <div class="comment-fields">
                    <input type="text" name="name" class="comment-input" placeholder="站点名称（必填）" required />
                    <input type="url" name="url" class="comment-input" placeholder="站点地址（必填）" required />
                  </div>
                  <div class="comment-fields">
                    <input type="email" name="email" class="comment-input" placeholder="联系邮箱（可选）" />
                    <input type="url" name="image" class="comment-input" placeholder="Logo 地址（可选）" />
                  </div>
                  <textarea name="description" class="comment-textarea" placeholder="站点简介（可选）"></textarea>
                  <input type="hidden" name="sort" value="" />
                  <input type="hidden" name="user" value="" />
                  <input type="hidden" name="do" value="submit" />
                  <div class="comment-actions">
                    <?php if ($enhancementTurnstileRequired): echo Enhancement_Plugin::turnstileRenderBlock('link-submit'); endif; ?>
                    <button type="submit" class="z-btn primary" id="enhancement-submit-btn">
                      <span class="icon-[ph--paper-plane-right-bold]"></span>
                      <span>提交申请</span>
                    </button>
                  </div>
                </form>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>

  <?php if ($this->allow('comment')): ?>
    <h3 class="comment-title">
      <span class="icon-[ph--chat-circle-text-bold]"></span>
      评论区
    </h3>
    <section class="z-comment" id="comment">
      <?php $this->need('comments.php'); ?>
    </section>
  <?php endif; ?>
</div>

<button id="random-link-btn" class="random-link-btn" onclick="randomVisitLink()" title="随机穿梭">
  <span class="icon-[ph--shuffle-bold]"></span>
</button>

<script>
  window.linkSubmitConfig = {
    enableSubmit: false,
    enableUpdate: false,
    verifyType: 'email',
    turnstileRequired: <?php echo $enhancementTurnstileRequired ? 'true' : 'false'; ?>
  };
  window.clarityLinks = <?php echo clarity_json_for_script($flatLinks); ?>;

  window.randomVisitLink = window.randomVisitLink || function () {
    const linkCards = document.querySelectorAll('.feed-card-wrapper[data-link]');
    if (linkCards.length === 0) {
      alert('暂无友链可访问');
      return;
    }
    const linksInfo = Array.from(linkCards)
      .map((card) => ({
        url: card.getAttribute('data-link') || '',
        name: card.querySelector('.author')?.textContent?.trim() || '',
        logo: card.querySelector('.avatar img')?.src || '',
        desc: card.querySelector('.desc-content p')?.textContent?.trim() || ''
      }))
      .filter((item) => /^https?:\/\//i.test(item.url));

    if (linksInfo.length === 0) {
      alert('暂无友链可访问');
      return;
    }

    const randomLink = linksInfo[Math.floor(Math.random() * linksInfo.length)];
    if (window.openShuttle) {
      window.openShuttle(randomLink);
    } else {
      window.open(randomLink.url, '_blank', 'noopener,noreferrer');
    }
  };

  window.switchTab = window.switchTab || function (btn) {
    const targetId = btn.getAttribute('data-tab');
    const tabsContainer = btn.closest('.custom-tabs-container');
    if (!tabsContainer) return;
    tabsContainer.querySelectorAll('.custom-tab-item').forEach((t) => t.classList.remove('active'));
    btn.classList.add('active');
    tabsContainer.querySelectorAll('.custom-tab-pane').forEach((content) => {
      content.classList.toggle('active', content.id === targetId);
    });
  };

  (function () {
    const enhancementForm = document.getElementById('link-submit-form');
    if (enhancementForm) {
      const submitBtn = document.getElementById('enhancement-submit-btn');
      const messageBox = document.getElementById('submit-message');
      const turnstileEl = enhancementForm.querySelector('.cf-turnstile');
      const turnstileRequired = !!window.linkSubmitConfig?.turnstileRequired;
      const iconMap = { success: '✓', error: '✕', info: 'i' };

      const showMessage = (text, type = 'info') => {
        if (!messageBox) return;
        messageBox.textContent = '';
        const iconSpan = document.createElement('span');
        iconSpan.className = 'msg-icon';
        iconSpan.textContent = iconMap[type] || 'i';
        const textSpan = document.createElement('span');
        textSpan.className = 'msg-text';
        textSpan.textContent = String(text || '');
        messageBox.appendChild(iconSpan);
        messageBox.appendChild(textSpan);
        messageBox.className = `submit-message ${type}`;
        messageBox.style.display = 'flex';
        setTimeout(() => { messageBox.style.display = 'none'; }, type === 'success' ? 8000 : 5000);
      };

      enhancementForm.addEventListener('submit', async function (event) {
        if (!window.fetch) return;
        event.preventDefault();

        const actionUrl = enhancementForm.getAttribute('action');
        if (!actionUrl) {
          showMessage('提交地址无效', 'error');
          return;
        }

        const token = enhancementForm.querySelector('input[name="cf-turnstile-response"]')?.value || '';
        if (turnstileRequired && !token) {
          showMessage('请先完成人机验证', 'error');
          return;
        }

        const originalHtml = submitBtn ? submitBtn.innerHTML : '';
        if (submitBtn) {
          submitBtn.disabled = true;
          submitBtn.innerHTML = '<span class="icon-[ph--spinner] animate-spin"></span><span>提交中...</span>';
        }

        try {
          const formData = new FormData(enhancementForm);
          const response = await fetch(actionUrl, {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: formData
          });

          const data = await response.json().catch(() => null);
          if (!response.ok || !data) {
            throw new Error('提交失败');
          }

          if (data.success) {
            showMessage(data.message || '提交成功，等待审核。', 'success');
            enhancementForm.reset();
          } else {
            showMessage(data.message || '提交失败，请检查填写内容。', 'error');
          }
        } catch (err) {
          showMessage(err.message || '提交失败，请稍后重试。', 'error');
        } finally {
          if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalHtml;
          }
          if (window.turnstile && turnstileEl) {
            try { window.turnstile.reset(turnstileEl); } catch (e) {}
          }
        }
      });
    }

    document.querySelectorAll('.feed-card-wrapper').forEach((wrapper) => {
      const link = wrapper.getAttribute('data-link') || '';
      let hash = 0;
      for (const char of link) hash = hash * 31 + char.charCodeAt(0);
      wrapper.style.setProperty('--delay', (Math.abs(hash) % 1000) / 1000 + 's');
    });

    document.querySelectorAll('.feed-card-wrapper').forEach((wrapper) => {
      wrapper.addEventListener('mouseenter', function () {
        const tooltip = this.querySelector('.feed-tooltip');
        if (!tooltip) return;
        tooltip.style.visibility = 'visible';
        tooltip.style.opacity = '0';
        const rect = tooltip.getBoundingClientRect();
        if (rect.top < 10) {
          tooltip.classList.add('tooltip-bottom');
        } else {
          tooltip.classList.remove('tooltip-bottom');
        }
        tooltip.style.visibility = '';
        tooltip.style.opacity = '';
      });

      wrapper.addEventListener('mouseleave', function () {
        const tooltip = this.querySelector('.feed-tooltip');
        if (tooltip) {
          tooltip.classList.remove('tooltip-bottom');
        }
      });
    });
  })();
</script>

<?php $this->need('footer.php'); ?>
