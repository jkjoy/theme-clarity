<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
<?php
$showAside = clarity_get('showAside', true);
$enableAside = clarity_bool(clarity_opt('aside_enable', '1'));
$showAside = $showAside && $enableAside;
$isTocPage = (bool) clarity_get('isTocPage', false);
?>

<?php if (!$showAside): ?>
  <aside id="z-aside" style="display:none"></aside>
  <?php return; ?>
<?php endif; ?>

<aside id="z-aside">
  <?php if ($isTocPage): ?>
      <section class="widget toc-widget" id="catalog-widget" style="display:none">
        <hgroup class="widget-title">
          <span class="title-text">文章目录</span>
          <a href="#content" aria-label="返回顶部" data-title="返回顶部" onclick="window.scrollTo({ top: 0, behavior: 'smooth' }); return false;">
            <span class="icon-[ph--arrow-circle-up-bold]"></span>
          </a>
          <?php if ($this->allow('comment')): ?>
            <a href="#comment" aria-label="评论区" data-title="评论区" onclick="document.getElementById('comment')?.scrollIntoView({ behavior: 'smooth' }); return false;">
              <span class="icon-[ph--chat-circle-text-bold]"></span>
            </a>
          <?php endif; ?>
        </hgroup>
        <div class="widget-body widget-card toc-body">
          <nav id="catalog-content" class="toc-nav"></nav>
          <p id="no-toc-tip" class="no-toc" style="display:none">暂无目录信息</p>
        </div>
      </section>

      <script>
        (function () {
          function closeMobileAside() {
            const aside = document.getElementById('z-aside');
            const mask = document.getElementById('z-aside-bgmask');
            const toggle = document.getElementById('toggle-aside');
            if (aside && aside.classList.contains('show')) {
              aside.classList.remove('show');
              if (mask) mask.classList.add('hidden');
              if (toggle) toggle.classList.remove('active');
            }
          }

          function generateCatalog() {
            const article = document.querySelector('.article') || document.getElementById('article-content');
            const catalogWidget = document.getElementById('catalog-widget');
            const catalogContent = document.getElementById('catalog-content');
            const noTocTip = document.getElementById('no-toc-tip');

            if (!article || !catalogWidget || !catalogContent) return;

            if (window.__clarityTocCleanup) {
              window.__clarityTocCleanup();
              window.__clarityTocCleanup = null;
            }

            const rawHeaders = Array.from(article.querySelectorAll('h1, h2, h3, h4, h5, h6'));
            const headers = rawHeaders.filter((header) => {
              if (!header || header.closest('pre, code, .no-toc, [hidden]')) return false;
              return (header.textContent || '').trim() !== '';
            });

            if (headers.length === 0) {
              catalogWidget.style.display = 'block';
              catalogContent.style.display = 'none';
              if (noTocTip) noTocTip.style.display = 'block';
              return;
            }

            catalogWidget.style.display = 'block';
            catalogContent.style.display = 'block';
            if (noTocTip) noTocTip.style.display = 'none';
            catalogContent.replaceChildren();

            const usedIds = new Set();
            const root = { children: [] };
            const stack = [root];

            headers.forEach((header, index) => {
              let baseId = (header.id || '').trim() || ('heading-' + index);
              let uniqueId = baseId;
              let suffix = 2;
              while (usedIds.has(uniqueId) || (document.getElementById(uniqueId) && document.getElementById(uniqueId) !== header)) {
                uniqueId = baseId + '-' + suffix++;
              }
              if (header.id !== uniqueId) {
                header.id = uniqueId;
              }
              usedIds.add(uniqueId);

              const level = parseInt(header.tagName.substring(1), 10) || 1;
              const text = (header.textContent || '').trim();
              const item = { id: uniqueId, text: text, level: level, children: [] };
              while (stack.length > 1 && stack[stack.length - 1].level >= level) {
                stack.pop();
              }
              stack[stack.length - 1].children.push(item);
              stack.push(item);
            });

            const tocItemMap = new Map();

            function ensureActiveVisible(currentLi) {
              if (!currentLi || catalogContent.scrollHeight <= catalogContent.clientHeight) return;
              const viewTop = catalogContent.scrollTop;
              const viewBottom = viewTop + catalogContent.clientHeight;
              const itemTop = currentLi.offsetTop;
              const itemBottom = itemTop + currentLi.offsetHeight;
              if (itemTop < viewTop + 24 || itemBottom > viewBottom - 24) {
                catalogContent.scrollTo({
                  top: Math.max(0, itemTop - catalogContent.clientHeight * 0.35),
                  behavior: 'smooth',
                });
              }
            }

            function setActiveById(id, scrollToc) {
              if (!id) return;
              catalogContent.querySelectorAll('li.active, li.has-active').forEach((el) => {
                el.classList.remove('active', 'has-active');
              });
              const currentLi = tocItemMap.get(id);
              if (!currentLi) return;
              currentLi.classList.add('active');
              let parent = currentLi.parentElement ? currentLi.parentElement.closest('li') : null;
              while (parent) {
                parent.classList.add('has-active');
                parent = parent.parentElement ? parent.parentElement.closest('li') : null;
              }
              if (scrollToc) {
                ensureActiveVisible(currentLi);
              }
            }

            function renderTree(items) {
              if (!items.length) return null;
              const ol = document.createElement('ol');
              items.forEach((item) => {
                const li = document.createElement('li');
                li.dataset.id = item.id;
                const a = document.createElement('a');
                a.href = '#' + encodeURIComponent(item.id);
                a.textContent = item.text;
                a.title = item.text;
                a.onclick = (e) => {
                  e.preventDefault();
                  const target = document.getElementById(item.id);
                  if (target) {
                    target.scrollIntoView({ behavior: 'smooth' });
                    try {
                      history.pushState(null, '', '#' + encodeURIComponent(item.id));
                    } catch (err) {}
                    target.classList.remove('toc-highlight');
                    void target.offsetWidth;
                    target.classList.add('toc-highlight');
                    setTimeout(() => target.classList.remove('toc-highlight'), 2000);
                    setActiveById(item.id, true);
                    closeMobileAside();
                  }
                };
                li.appendChild(a);
                tocItemMap.set(item.id, li);
                const childrenOl = renderTree(item.children);
                if (childrenOl) li.appendChild(childrenOl);
                ol.appendChild(li);
              });
              return ol;
            }

            const treeDom = renderTree(root.children);
            if (treeDom) catalogContent.appendChild(treeDom);

            function resolveCurrentHeadingId() {
              const marker = 140;
              let currentId = headers[0].id;
              for (let i = 0; i < headers.length; i++) {
                const rect = headers[i].getBoundingClientRect();
                if (rect.top <= marker) {
                  currentId = headers[i].id;
                } else {
                  break;
                }
              }
              return currentId;
            }

            let rafId = 0;
            const onScroll = () => {
              if (rafId) return;
              rafId = window.requestAnimationFrame(() => {
                rafId = 0;
                setActiveById(resolveCurrentHeadingId(), false);
              });
            };

            window.addEventListener('scroll', onScroll, { passive: true });
            window.addEventListener('resize', onScroll);
            window.__clarityTocCleanup = () => {
              window.removeEventListener('scroll', onScroll);
              window.removeEventListener('resize', onScroll);
              if (rafId) window.cancelAnimationFrame(rafId);
            };

            setActiveById(resolveCurrentHeadingId(), false);

            if (window.location.hash && window.location.hash.length > 1) {
              try {
                const hashId = decodeURIComponent(window.location.hash.slice(1));
                if (tocItemMap.has(hashId)) {
                  const hashTarget = document.getElementById(hashId);
                  if (hashTarget) {
                    hashTarget.scrollIntoView();
                    setActiveById(hashId, true);
                  }
                }
              } catch (err) {}
            }
          }

          if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => {
              setTimeout(generateCatalog, 0);
            }, { once: true });
          } else {
            setTimeout(generateCatalog, 0);
          }
        })();
      </script>
  <?php else: ?>
    <?php
    $widgets = clarity_get_widgets();
    $weatherKey = trim((string) clarity_opt('weather_key', ''));
    ?>
    <?php foreach ($widgets as $widget): ?>
      <?php switch ($widget):
        case 'stats': ?>
          <section class="widget">
            <hgroup class="widget-title text-creative">博客统计</hgroup>
            <div class="widget-body widget-card">
              <dl class="dl-group small">
                <div>
                  <dt>运营时长</dt>
                  <dd id="site-runtime" title="博客于 <?php echo htmlspecialchars((string) clarity_opt('site_start_time', '2024-01-01'), ENT_QUOTES, 'UTF-8'); ?> 上线">-</dd>
                </div>
                <div>
                  <dt>上次更新</dt>
                  <?php $latest = clarity_get_latest_post_time(); ?>
                  <dd class="time-ago" id="latest-update-time" data-time="<?php echo htmlspecialchars($latest ?? '', ENT_QUOTES, 'UTF-8'); ?>">-</dd>
                </div>
                <div>
                  <dt>文章数目</dt>
                  <dd><?php echo clarity_get_post_count(); ?></dd>
                </div>
              </dl>
            </div>
          </section>
          <?php break; ?>
        <?php case 'tech-info': ?>
          <?php $licenseUrl = clarity_safe_url((string) clarity_opt('license_url', ''), '#'); ?>
          <section class="widget">
            <hgroup class="widget-title text-creative">技术信息</hgroup>
            <div class="widget-body widget-card">
              <dl class="dl-group medium">
                <div>
                  <dt>软件协议</dt>
                  <dd>GPL-3.0</dd>
                </div>
                <div>
                  <dt>文章许可</dt>
                  <dd><a href="<?php echo htmlspecialchars($licenseUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer"><?php echo htmlspecialchars((string) clarity_opt('license', ''), ENT_QUOTES, 'UTF-8'); ?></a></dd>
                </div>
                <div>
                  <dt>规范域名</dt>
                  <dd class="domain-text" title="<?php echo htmlspecialchars((string) $this->options->siteUrl, ENT_QUOTES, 'UTF-8'); ?>">
                    <?php
                    $cleanUrl = preg_replace('#^https?://#', '', (string) $this->options->siteUrl);
                    $cleanUrl = preg_replace('#^www\.#', '', (string) $cleanUrl);
                    $cleanUrl = rtrim((string) $cleanUrl, '/');
                    echo htmlspecialchars($cleanUrl, ENT_QUOTES, 'UTF-8');
                    ?>
                  </dd>
                </div>
              </dl>
              <div class="z-expand" x-data="{ expand: false }">
                <div class="expand-content" x-show="expand" x-collapse>
                  <dl class="dl-group small build-info">
                    <div><dt>Theme</dt><dd>Clarity</dd></div>
                    <div><dt>Version</dt><dd><?php echo htmlspecialchars(CLARITY_VERSION, ENT_QUOTES, 'UTF-8'); ?></dd></div>
                    <div><dt>Framework</dt><dd>Typecho</dd></div>
                  </dl>
                </div>
                <button class="toggle-btn in-place" @click="expand = !expand">
                  <span class="icon-[ph--caret-double-down-bold] toggle-icon" :class="{ 'expand': expand }"></span>
                  <span x-text="expand ? '收起构建信息' : '展开构建信息'"></span>
                </button>
              </div>
            </div>
          </section>
          <?php break; ?>
        <?php case 'weather': ?>
          <?php if ($weatherKey !== ''): ?>
            <?php
            // Keep the request on the page origin, including on aliases and subdirectory installs.
            $weatherPath = '/' . ltrim((string) parse_url($this->options->index, PHP_URL_PATH), '/');
            $weatherProxyUrl = $weatherPath . '?clarity_action=weather';
            ?>
            <section class="widget">
              <hgroup class="widget-title text-creative">
                天气预报
                <a href="https://www.seniverse.com/" target="_blank" rel="noopener noreferrer" style="font:normal .75rem sans-serif;color:var(--c-text-3)">心知天气</a>
              </hgroup>
              <div class="widget-body widget-card" id="weather-container" data-api="<?php echo htmlspecialchars($weatherProxyUrl, ENT_QUOTES, 'UTF-8'); ?>" data-icon-base="<?php $this->options->themeUrl('assets/images'); ?>">
                <div class="weather-card" aria-live="polite">
                  <div class="weather-loading">
                    <span class="icon-[ph--spinner] animate-spin"></span>获取天气中...
                  </div>
                  <button type="button" class="weather-error" style="display:none;width:100%">
                    <span class="icon-[ph--arrow-clockwise-bold]"></span><span>点击重试</span>
                  </button>
                  <div class="weather-content" style="display:none">
                    <div class="weather-left"><img class="weather-icon" alt="" width="48" height="48" /></div>
                    <div class="weather-right">
                      <div class="weather-main">
                        <span class="temp-value"></span><span class="temp-unit">°C</span><span class="weather-text"></span>
                      </div>
                      <div class="weather-meta">
                        <span class="weather-city"><span class="icon-[ph--map-pin-bold]"></span><span></span></span>
                        <span class="weather-update"><span class="icon-[ph--clock-bold]"></span><span></span></span>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              <script async src="<?php $this->options->themeUrl('assets/dist/weather.js'); ?>?v=<?php echo CLARITY_VERSION; ?>"></script>
            </section>
          <?php endif; ?>
          <?php break; ?>
        <?php case 'moments': ?>
          <?php
          $momentsCount = (int) clarity_opt('moments_widget_count', '3');
          $momentsTitle = (string) clarity_opt('moments_widget_title', '微语');
          $momentsNoText = (string) clarity_opt('moments_widget_no_text', '');
          $momentsPageUrl = clarity_get('isMomentsPage') ? $this->permalink : clarity_moments_base_url();
          $momentsNeed = $momentsCount + (clarity_get('momentCanonical') ? 1 : 0);
          $prefetchedMoments = clarity_get('isMomentsPage') ? clarity_get('asideMomentsPrefetch') : null;
          if (is_array($prefetchedMoments)) {
              $moments = $momentsCount > 0 ? array_slice($prefetchedMoments, 0, $momentsNeed) : [];
          } else {
              $moments = $momentsCount > 0 ? clarity_moments_items($momentsNeed, $momentsPageUrl) : [];
          }
          $momentsTagLink = function (string $tag) use ($momentsPageUrl): string {
              return clarity_member_append_query($momentsPageUrl, ['tag' => $tag]);
          };
          ?>
          <section class="widget">
            <hgroup class="widget-title">
              <span class="title-text text-creative"><?php echo htmlspecialchars($momentsTitle, ENT_QUOTES, 'UTF-8'); ?></span>
              <a href="<?php echo htmlspecialchars(clarity_safe_url($momentsPageUrl, '#'), ENT_QUOTES, 'UTF-8'); ?>" aria-label="查看全部" title="查看全部">
                <span class="icon-[ph--arrow-right-bold]"></span>
              </a>
            </hgroup>
            <div class="widget-body widget-card moments-widget">
              <?php
              $shown = 0;
              foreach ($moments as $moment):
                  if ($shown >= $momentsCount) break;
                  if ($moment['url'] === clarity_get('momentCanonical')) continue;
                  $hasMedia = !empty($moment['media']);
                  $displayText = clarity_moment_plain_summary(clarity_moment_html((string) ($moment['content'] ?? '')), $hasMedia, $momentsTitle, $momentsNoText);
                  if ($displayText === '') {
                      continue;
                  }
                  $time = (string) ($moment['time'] ?? '');
                  $tags = isset($moment['tags']) && is_array($moment['tags']) ? $moment['tags'] : [];
                  $url = clarity_safe_url((string) ($moment['url'] ?? '#'), '#');
                  $shown++;
              ?>
                <article class="moment-item" data-has-media="<?php echo $hasMedia ? 'true' : 'false'; ?>">
                  <a class="moment-content" href="<?php echo htmlspecialchars($url, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($displayText, ENT_QUOTES, 'UTF-8'); ?></a>
                  <div class="moment-meta">
                    <time class="moment-time" datetime="<?php echo htmlspecialchars($time, ENT_QUOTES, 'UTF-8'); ?>">
                      <span class="icon-[ph--clock-bold]"></span>
                      <span><?php echo htmlspecialchars(preg_replace('/^\d{4}-/', '', $time), ENT_QUOTES, 'UTF-8'); ?></span>
                    </time>
                    <?php if (!empty($tags)): ?>
                      <div class="moment-tags">
                        <?php foreach (array_slice($tags, 0, 2) as $tag): ?>
                          <a class="moment-tag" href="<?php echo htmlspecialchars(clarity_safe_url($momentsTagLink((string) $tag), '#'), ENT_QUOTES, 'UTF-8'); ?>">
                            <span class="tag-hash">#</span><span><?php echo htmlspecialchars((string) $tag, ENT_QUOTES, 'UTF-8'); ?></span>
                          </a>
                        <?php endforeach; ?>
                      </div>
                    <?php endif; ?>
                  </div>
                </article>
              <?php endforeach; ?>
              <?php if ($shown === 0): ?>
                <div class="empty-tip">
                  <span class="icon-[ph--shooting-star-bold]"></span>
                  暂无微语
                </div>
              <?php endif; ?>
            </div>
          </section>
          <?php break; ?>
        <?php case 'community': ?>
          <?php $communityImage = clarity_safe_url((string) clarity_opt('community_image', ''), ''); ?>
          <?php if ($communityImage !== ''): ?>
            <section class="widget dim">
              <hgroup class="widget-title text-creative"><?php echo htmlspecialchars((string) clarity_opt('community_title', '博客/技术社区'), ENT_QUOTES, 'UTF-8'); ?></hgroup>
              <div class="widget-body widget-card with-bg">
                <img class="bg-img bg-right" src="<?php echo htmlspecialchars($communityImage, ENT_QUOTES, 'UTF-8'); ?>" alt="" loading="lazy" />
                <div class="comm-title text-creative"><?php echo htmlspecialchars((string) clarity_opt('community_name', '技术交流群'), ENT_QUOTES, 'UTF-8'); ?></div>
                <p class="comm-tip">
                  <span class="icon-[ph--chat-circle-dots-bold]"></span>
                  <span><?php echo htmlspecialchars((string) clarity_opt('community_desc', ''), ENT_QUOTES, 'UTF-8'); ?></span>
                </p>
              </div>
            </section>
          <?php endif; ?>
          <?php break; ?>
        <?php case 'sponsor': ?>
          <?php
          $sponsorUrl = clarity_safe_url((string) clarity_opt('sponsor_url', '#'), '#');
          $sponsorLogo = clarity_safe_url((string) clarity_opt('sponsor_logo', ''), '');
          ?>
          <section class="widget dim">
            <hgroup class="widget-title text-creative"><?php echo htmlspecialchars((string) clarity_opt('sponsor_title', '云计算支持'), ENT_QUOTES, 'UTF-8'); ?></hgroup>
            <a href="<?php echo htmlspecialchars($sponsorUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" class="widget-body widget-card with-bg sponsor-card">
              <?php if ($sponsorLogo !== ''): ?>
                <img class="bg-img bg-right" src="<?php echo htmlspecialchars($sponsorLogo, ENT_QUOTES, 'UTF-8'); ?>" alt="" loading="lazy" />
              <?php endif; ?>
              <div class="sponsor-name text-creative"><?php echo htmlspecialchars((string) clarity_opt('sponsor_name', '赞助商'), ENT_QUOTES, 'UTF-8'); ?></div>
              <p class="sponsor-tip">
                <span class="icon-[ph--cloud-bold]"></span>
                <span><?php echo htmlspecialchars((string) clarity_opt('sponsor_desc', '提供云计算服务'), ENT_QUOTES, 'UTF-8'); ?></span>
              </p>
            </a>
          </section>
          <?php break; ?>
        <?php case 'custom': ?>
          <section class="widget">
            <hgroup class="widget-title text-creative"><?php echo htmlspecialchars((string) clarity_opt('aside_custom_title', '自定义'), ENT_QUOTES, 'UTF-8'); ?></hgroup>
            <div class="widget-body widget-card"><?php echo clarity_opt('aside_custom_html', ''); ?></div>
          </section>
          <?php break; ?>
      <?php endswitch; ?>
    <?php endforeach; ?>
  <?php endif; ?>

  <script>
    (function () {
      const startTime = <?php echo clarity_json_for_script((string) clarity_opt('site_start_time', '')); ?>;
      if (startTime) {
        const start = new Date(startTime).getTime();
        if (!Number.isNaN(start)) {
          const now = Date.now();
          const days = Math.max(0, Math.floor((now - start) / (1000 * 60 * 60 * 24)));
          const years = Math.floor(days / 365);
          const remainingDays = days % 365;
          const months = Math.floor(remainingDays / 30);
          let text = '';
          if (years > 0) text += years + '年';
          if (months > 0) text += months + '个月';
          if (years === 0 && months === 0) text = days + '天';
          const el = document.getElementById('site-runtime');
          if (el) el.textContent = text;
        }
      }

      document.querySelectorAll('.time-ago').forEach((el) => {
        let timeStr = el.getAttribute('data-time');
        if (!timeStr) timeStr = (el.textContent || '').trim();
        if (!timeStr) return;

        const parsed = new Date(timeStr);
        if (Number.isNaN(parsed.getTime())) return;

        const time = parsed.getTime();
        const now = Date.now();
        const diff = now - time;
        const minutes = Math.floor(diff / (1000 * 60));
        const hours = Math.floor(diff / (1000 * 60 * 60));
        const days = Math.floor(diff / (1000 * 60 * 60 * 24));
        let text = '';
        if (days > 0) text = days + '天前';
        else if (hours > 0) text = hours + '小时前';
        else if (minutes > 0) text = minutes + '分钟前';
        else text = '刚刚';
        el.textContent = text;
        el.title = '更新于 ' + parsed.toLocaleString('zh-CN');
      });
    })();
  </script>
</aside>
