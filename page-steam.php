<?php
/**
 * Steam
 *
 * @package custom
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$isJsonRequest = $this->request->get('steam_json') === '1';
if ($this->hidden) {
    if ($isJsonRequest) {
        clarity_steam_send_json(['success' => false, 'error' => '页面已加密，无法读取。'], 403);
    }
    $this->need('page.php');
    return;
}

$pageSize = (int) clarity_opt('steam_page_size', '24');
$pageSize = max(6, min(100, $pageSize > 0 ? $pageSize : 24));
$tab = trim((string) $this->request->get('tab', 'all'));
$sort = trim((string) $this->request->get('sort', 'playtime'));
$queryText = trim((string) $this->request->get('q', ''));
$currentPage = max(1, (int) $this->request->get('page', 1));

$steam = clarity_get_steam_data();

if ($isJsonRequest) {
    if (empty($steam['configured']) || empty($steam['ok'])) {
        clarity_steam_send_json([
            'success' => false,
            'error' => !empty($steam['error']) ? (string) $steam['error'] : 'Steam 信息尚未配置或暂时无法读取。',
        ], empty($steam['configured']) ? 400 : 503);
    }
    $gamesResult = clarity_steam_query_games(
        is_array($steam['games'] ?? null) ? $steam['games'] : [],
        [
            'tab' => $tab,
            'sort' => $sort,
            'q' => $queryText,
            'page' => $currentPage,
            'pageSize' => $pageSize,
        ]
    );
    clarity_steam_send_json([
        'success' => true,
        'items' => $gamesResult['items'],
        'total' => $gamesResult['total'],
        'page' => $gamesResult['page'],
        'pages' => $gamesResult['pages'],
        'hasNext' => $gamesResult['hasNext'],
        'nextPage' => $gamesResult['nextPage'],
        'counts' => $gamesResult['counts'],
        'tab' => $gamesResult['tab'],
        'sort' => $gamesResult['sort'],
        'q' => $gamesResult['q'],
    ]);
}

$title = trim((string) clarity_opt('steam_title', 'Steam'));
if ($title === '') {
    $title = trim((string) $this->title) ?: 'Steam';
}

$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

$profile = is_array($steam['profile'] ?? null) ? $steam['profile'] : null;
$stats = is_array($steam['stats'] ?? null) ? $steam['stats'] : [];
$recentGames = is_array($steam['recentGames'] ?? null) ? $steam['recentGames'] : [];
$allGames = is_array($steam['games'] ?? null) ? $steam['games'] : [];
$updatedMeta = clarity_steam_format_relative_time((int) ($steam['updated'] ?? 0));

$gamesResult = clarity_steam_query_games($allGames, [
    'tab' => $tab,
    'sort' => $sort,
    'q' => $queryText,
    'page' => $currentPage,
    'pageSize' => $pageSize,
]);

$activeTab = $gamesResult['tab'];
$activeSort = $gamesResult['sort'];
$activeQuery = $gamesResult['q'];
$counts = $gamesResult['counts'];

$basePermalink = (string) $this->permalink;
$buildUrl = static function (array $params) use ($basePermalink): string {
    $filtered = [];
    foreach ($params as $k => $v) {
        if ($v === '' || $v === null) {
            continue;
        }
        if ($k === 'tab' && $v === 'all') {
            continue;
        }
        if ($k === 'sort' && $v === 'playtime') {
            continue;
        }
        if ($k === 'page' && (int) $v <= 1) {
            continue;
        }
        $filtered[$k] = $v;
    }
    if (empty($filtered)) {
        return $basePermalink;
    }
    $sep = strpos($basePermalink, '?') === false ? '?' : '&';
    return $basePermalink . $sep . http_build_query($filtered);
};

clarity_set('showAside', true);
clarity_set('isSteamPage', true);
clarity_set('isLinksPage', false);
clarity_set('pageTitle', $title);
$this->need('header.php');
?>

<div class="steam-page">
  <div class="steam-header">
    <div class="steam-title">
      <span class="steam-icon steam-icon-logo" aria-hidden="true"></span>
      <h1 class="text-creative"><?php echo $escape($title); ?></h1>
    </div>
    <div class="steam-header-actions">
      <?php if (!empty($steam['ok']) && !empty($updatedMeta['label']) && $updatedMeta['label'] !== '—'): ?>
        <span class="steam-updated"<?php if ($updatedMeta['exact'] !== '') echo ' title="数据同步时间：' . $escape($updatedMeta['exact']) . '"'; ?>>
          <span class="icon-[ph--clock-bold]"></span>
          <span><?php echo !empty($steam['stale']) ? '缓存于 ' : '更新于 '; ?><?php echo $escape($updatedMeta['label']); ?></span>
        </span>
      <?php endif; ?>
      <?php if ($profile && !empty($profile['profileUrl'])): ?>
        <a href="<?php echo $escape($profile['profileUrl']); ?>" target="_blank" rel="noopener noreferrer" class="steam-profile-link">
          <span>Steam 主页</span>
          <span class="icon-[ph--arrow-up-right-bold]"></span>
        </a>
      <?php endif; ?>
    </div>
  </div>

  <?php if (empty($steam['configured'])): ?>
    <div class="steam-empty">
      <span class="steam-icon steam-icon-gamepad" aria-hidden="true"></span>
      <p>Steam 信息尚未配置</p>
      <span class="steam-empty-hint">
        请前往 Typecho 后台「外观 → 设置外观 → 页面」，填写「Steam ID / 主页链接」和「Steam Web API Key」，并确保 Steam 隐私设置中的「游戏详情」已设为公开。
      </span>
    </div>
  <?php elseif (empty($steam['ok']) || !$profile): ?>
    <div class="steam-empty">
      <span class="icon-[ph--warning-circle-bold]"></span>
      <p>暂时无法获取 Steam 数据</p>
      <span class="steam-empty-hint">
        <?php echo $escape(!empty($steam['error']) ? $steam['error'] : '请检查 Steam Web API Key、Steam ID 以及服务器网络状态后重试。'); ?>
      </span>
    </div>
  <?php else: ?>
    <?php
    $stateClass = (string) ($profile['stateClass'] ?? 'offline');
    $stateLabel = (string) ($profile['stateLabel'] ?? '离线');
    $lastLogoffMeta = clarity_steam_format_relative_time((int) ($profile['lastLogoff'] ?? 0));
    $totalGames = (int) ($stats['totalGames'] ?? 0);
    $playedGames = (int) ($stats['playedGames'] ?? 0);
    $playedPercent = (float) ($stats['playedPercent'] ?? 0);
    $totalMinutes = (int) ($stats['totalMinutes'] ?? 0);
    $recentMinutes = (int) ($stats['recentMinutes'] ?? 0);
    $recentCount = (int) ($stats['recentGamesCount'] ?? 0);
    $maxRecentMinutes = (int) ($stats['maxRecentMinutes'] ?? 0);
    $gamesHidden = !empty($stats['gamesHidden']);
    ?>

    <section class="steam-hero card">
      <div class="steam-hero-top">
        <div class="steam-identity">
          <a href="<?php echo $escape($profile['profileUrl']); ?>" target="_blank" rel="noopener noreferrer" class="steam-avatar-wrap is-<?php echo $escape($stateClass); ?>">
            <?php if (!empty($profile['avatar'])): ?>
              <img
                src="<?php echo $escape($profile['avatar']); ?>"
                alt="<?php echo $escape($profile['name']); ?>"
                class="steam-avatar"
                loading="eager"
                referrerpolicy="no-referrer"
              />
            <?php else: ?>
              <span class="steam-avatar-fallback"><span class="icon-[ph--user-bold]"></span></span>
            <?php endif; ?>
            <span class="steam-status-dot is-<?php echo $escape($stateClass); ?>" title="<?php echo $escape($stateLabel); ?>"></span>
          </a>

          <div class="steam-user-meta">
            <div class="steam-name-row">
              <h2 class="steam-persona-name text-creative">
                <a href="<?php echo $escape($profile['profileUrl']); ?>" target="_blank" rel="noopener noreferrer"><?php echo $escape($profile['name']); ?></a>
              </h2>
              <?php if ($profile['level'] !== null): ?>
                <span class="steam-badge steam-level-badge" title="Steam 等级">Lv. <?php echo (int) $profile['level']; ?></span>
              <?php endif; ?>
              <?php if (!empty($profile['country'])): ?>
                <span class="steam-badge steam-country-badge" title="地区"><?php echo $escape($profile['country']); ?></span>
              <?php endif; ?>
              <?php if (!empty($profile['joinYear'])): ?>
                <span class="steam-badge steam-join-badge" title="注册年份">始于 <?php echo $escape($profile['joinYear']); ?></span>
              <?php endif; ?>
            </div>

            <div class="steam-status-line">
              <?php if (!empty($profile['gameExtraInfo'])): ?>
                <span class="steam-status-pill is-in-game">
                  <span class="steam-pulse-dot" aria-hidden="true"></span>
                  <span>正在游玩：</span>
                  <?php if (!empty($profile['gameStoreUrl'])): ?>
                    <a href="<?php echo $escape($profile['gameStoreUrl']); ?>" target="_blank" rel="noopener noreferrer"><?php echo $escape($profile['gameExtraInfo']); ?></a>
                  <?php else: ?>
                    <strong><?php echo $escape($profile['gameExtraInfo']); ?></strong>
                  <?php endif; ?>
                </span>
              <?php else: ?>
                <span class="steam-status-pill is-<?php echo $escape($stateClass); ?>">
                  <span class="steam-pill-dot" aria-hidden="true"></span>
                  <span><?php echo $escape($stateLabel); ?></span>
                </span>
                <?php if ($stateClass === 'offline' && $lastLogoffMeta['label'] !== '—'): ?>
                  <span class="steam-last-logoff"<?php if ($lastLogoffMeta['exact'] !== '') echo ' title="上次在线：' . $escape($lastLogoffMeta['exact']) . '"'; ?>>
                    上次在线 <?php echo $escape($lastLogoffMeta['label']); ?>
                  </span>
                <?php endif; ?>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>

      <div class="steam-stats-grid">
        <div class="steam-stat-card">
          <span class="steam-stat-icon" aria-hidden="true">
            <span class="steam-icon steam-icon-gamepad"></span>
          </span>
          <div class="steam-stat-info">
            <span class="steam-stat-value"><?php echo $gamesHidden ? '—' : $escape(number_format($totalGames)); ?></span>
            <span class="steam-stat-label">游戏库存</span>
          </div>
        </div>

        <div class="steam-stat-card">
          <span class="steam-stat-icon" aria-hidden="true">
            <span class="icon-[ph--clock-bold]"></span>
          </span>
          <div class="steam-stat-info">
            <span class="steam-stat-value"><?php echo $gamesHidden ? '—' : $escape(clarity_steam_format_playtime($totalMinutes, false)); ?></span>
            <span class="steam-stat-label">累计游玩</span>
          </div>
        </div>

        <div class="steam-stat-card">
          <span class="steam-stat-icon" aria-hidden="true">
            <span class="steam-icon steam-icon-flame"></span>
          </span>
          <div class="steam-stat-info">
            <span class="steam-stat-value"><?php echo $recentMinutes > 0 ? $escape(clarity_steam_format_playtime($recentMinutes, false)) : '0 小时'; ?></span>
            <span class="steam-stat-label">近两周<?php echo $recentCount > 0 ? ' · ' . $recentCount . ' 款' : ''; ?></span>
          </div>
        </div>

        <div class="steam-stat-card">
          <span class="steam-stat-icon" aria-hidden="true">
            <span class="steam-icon steam-icon-trophy"></span>
          </span>
          <div class="steam-stat-info">
            <span class="steam-stat-value"><?php echo $gamesHidden ? '—' : ($escape(number_format($playedGames)) . ' 款'); ?></span>
            <span class="steam-stat-label"><?php echo $gamesHidden ? '已体验游戏' : ('已体验 · ' . $escape((string) $playedPercent) . '%'); ?></span>
          </div>
        </div>
      </div>
    </section>

    <?php if (!empty($recentGames)): ?>
      <section class="steam-section steam-recent-section">
        <div class="steam-section-header">
          <h2 class="steam-section-title text-creative">
            <span class="steam-icon steam-icon-flame" aria-hidden="true"></span>
            <span>近期游玩</span>
          </h2>
          <span class="steam-section-meta">
            近两周 <?php echo (int) $recentCount; ?> 款 · <?php echo $escape(clarity_steam_format_playtime($recentMinutes, false)); ?>
          </span>
        </div>

        <div class="steam-recent-grid">
          <?php foreach ($recentGames as $idx => $game): ?>
            <?php
            $recentMins = (int) ($game['playtime2Weeks'] ?? 0);
            $foreverMins = (int) ($game['playtimeForever'] ?? 0);
            $recentRatio = ($maxRecentMinutes > 0 && $recentMins > 0)
                ? min(100, max(6, round(($recentMins / $maxRecentMinutes) * 100, 1)))
                : 0;
            ?>
            <a
              href="<?php echo $escape($game['storeUrl']); ?>"
              target="_blank"
              rel="noopener noreferrer"
              class="steam-recent-card"
              style="--delay: <?php echo number_format($idx * 0.04, 2, '.', ''); ?>s"
            >
              <div class="steam-cover-box">
                <img
                  src="<?php echo $escape($game['cover']); ?>"
                  data-fallback-src="<?php echo $escape($game['fallbackCover']); ?>"
                  alt="<?php echo $escape($game['name']); ?>"
                  class="steam-game-cover"
                  loading="lazy"
                  referrerpolicy="no-referrer"
                />
                <span class="steam-recent-badge">近两周 <?php echo $escape(clarity_steam_format_playtime($recentMins, true)); ?></span>
              </div>
              <div class="steam-recent-body">
                <h3 class="steam-game-name" title="<?php echo $escape($game['name']); ?>"><?php echo $escape($game['name']); ?></h3>
                <div class="steam-recent-meta">
                  <span>总计 <?php echo $escape(clarity_steam_format_playtime($foreverMins, false)); ?></span>
                  <span class="steam-store-hint">商店 <span class="icon-[ph--arrow-up-right-bold]"></span></span>
                </div>
                <div class="steam-progress-track" aria-hidden="true">
                  <span class="steam-progress-bar is-recent" style="width: <?php echo $escape((string) $recentRatio); ?>%"></span>
                </div>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>

    <section class="steam-section steam-library-section" id="steam-library">
      <div class="steam-section-header">
        <h2 class="steam-section-title text-creative">
          <span class="steam-icon steam-icon-gamepad" aria-hidden="true"></span>
          <span>游戏库</span>
        </h2>
        <?php if (!$gamesHidden): ?>
          <span class="steam-section-meta">
            共 <strong id="steam-filtered-total"><?php echo (int) $gamesResult['total']; ?></strong> 款游戏
          </span>
        <?php endif; ?>
      </div>

      <?php if ($gamesHidden): ?>
        <div class="steam-empty steam-empty-compact">
          <span class="icon-[ph--shield-check-bold]"></span>
          <p>游戏库列表不可见</p>
          <span class="steam-empty-hint">
            Steam 隐私设置当前未公开游戏详情。请前往 Steam「编辑个人资料 → 隐私设置」，将「游戏详情」设为「公开」，并取消勾选「即使我的游戏详情设为公开，也始终保持我的总游戏时间私密」。
          </span>
        </div>
      <?php else: ?>
        <div class="steam-toolbar">
          <nav class="steam-tabs scrollcheck-x" id="steam-tabs" aria-label="游戏筛选">
            <?php
            $tabDefs = [
                'all' => ['label' => '全部', 'count' => (int) ($counts['all'] ?? 0)],
                'recent' => ['label' => '近两周', 'count' => (int) ($counts['recent'] ?? 0)],
                'played' => ['label' => '玩过', 'count' => (int) ($counts['played'] ?? 0)],
                'unplayed' => ['label' => '未玩', 'count' => (int) ($counts['unplayed'] ?? 0)],
            ];
            foreach ($tabDefs as $tabKey => $tabInfo):
                $tabHref = $buildUrl(['tab' => $tabKey, 'sort' => $activeSort, 'q' => $activeQuery, 'page' => 1]);
            ?>
              <a
                href="<?php echo $escape($tabHref); ?>"
                class="tag-item steam-tab-btn<?php echo $activeTab === $tabKey ? ' active' : ''; ?>"
                data-steam-tab="<?php echo $escape($tabKey); ?>"
              >
                <span><?php echo $escape($tabInfo['label']); ?></span>
                <span class="tag-count"><?php echo (int) $tabInfo['count']; ?></span>
              </a>
            <?php endforeach; ?>
          </nav>

          <form class="steam-controls" id="steam-filter-form" method="get" action="<?php echo $escape($basePermalink); ?>">
            <input type="hidden" name="tab" id="steam-tab-input" value="<?php echo $escape($activeTab); ?>" />
            <div class="steam-search-box">
              <span class="icon-[ph--magnifying-glass-bold]" aria-hidden="true"></span>
              <input
                type="search"
                name="q"
                id="steam-search-input"
                class="steam-search-input"
                value="<?php echo $escape($activeQuery); ?>"
                placeholder="搜索游戏名称..."
                autocomplete="off"
                aria-label="搜索游戏名称"
              />
              <button type="button" id="steam-search-clear" class="steam-search-clear<?php echo $activeQuery === '' ? ' hidden' : ''; ?>" aria-label="清除搜索" title="清除搜索">
                <span class="icon-[ph--x-bold]"></span>
              </button>
            </div>

            <select name="sort" id="steam-sort-select" class="steam-sort-select" aria-label="排序方式">
              <option value="playtime"<?php echo $activeSort === 'playtime' ? ' selected' : ''; ?>>按总时长</option>
              <option value="recent"<?php echo $activeSort === 'recent' ? ' selected' : ''; ?>>按最近游玩</option>
              <option value="name"<?php echo $activeSort === 'name' ? ' selected' : ''; ?>>按名称 A-Z</option>
            </select>
          </form>
        </div>

        <div class="steam-games-grid" id="steam-games-list">
          <?php if (!empty($gamesResult['items'])): ?>
            <?php foreach ($gamesResult['items'] as $idx => $game): ?>
              <a
                href="<?php echo $escape($game['storeUrl']); ?>"
                target="_blank"
                rel="noopener noreferrer"
                class="steam-game-card"
                style="--delay: <?php echo number_format(min($idx, 12) * 0.025, 3, '.', ''); ?>s"
              >
                <div class="steam-cover-box">
                  <img
                    src="<?php echo $escape($game['cover']); ?>"
                    data-fallback-src="<?php echo $escape($game['fallbackCover']); ?>"
                    alt="<?php echo $escape($game['name']); ?>"
                    class="steam-game-cover"
                    loading="lazy"
                    referrerpolicy="no-referrer"
                  />
                  <span class="steam-playtime-badge<?php echo $game['playtimeForever'] > 0 ? '' : ' is-unplayed'; ?>">
                    <?php echo $escape($game['playtimeBadge']); ?>
                  </span>
                </div>

                <div class="steam-game-body">
                  <h3 class="steam-game-name" title="<?php echo $escape($game['name']); ?>"><?php echo $escape($game['name']); ?></h3>
                  <div class="steam-game-meta">
                    <span class="steam-meta-item">
                      <span class="icon-[ph--clock-bold]"></span>
                      <span><?php echo $escape($game['playtimeLabel']); ?></span>
                    </span>
                    <?php if ($game['recentLabel'] !== ''): ?>
                      <span class="steam-meta-item is-recent">近两周 <?php echo $escape($game['recentLabel']); ?></span>
                    <?php elseif ($game['lastPlayedText'] !== ''): ?>
                      <span class="steam-meta-item">最近 <?php echo $escape($game['lastPlayedText']); ?></span>
                    <?php endif; ?>
                  </div>
                  <div class="steam-progress-track" aria-hidden="true">
                    <span class="steam-progress-bar" style="width: <?php echo $escape((string) $game['ratio']); ?>%"></span>
                  </div>
                </div>
              </a>
            <?php endforeach; ?>
          <?php else: ?>
            <div class="steam-empty steam-empty-compact steam-grid-empty">
              <span class="steam-icon steam-icon-gamepad" aria-hidden="true"></span>
              <p>没有匹配的游戏</p>
              <span class="steam-empty-hint">尝试切换筛选分类或更换搜索关键词</span>
            </div>
          <?php endif; ?>
        </div>

        <div class="steam-load-more<?php echo ($gamesResult['hasNext'] && $gamesResult['nextPage']) ? '' : ' hidden'; ?>" id="steam-load-more-wrap">
          <button
            type="button"
            id="steam-load-more-btn"
            class="steam-load-more-btn"
            data-next-page="<?php echo (int) ($gamesResult['nextPage'] ?? 0); ?>"
          >
            <span class="steam-load-more-text">加载更多</span>
          </button>
          <?php if ($gamesResult['hasNext'] && $gamesResult['nextPage']): ?>
            <noscript>
              <a
                class="steam-load-more-btn"
                href="<?php echo $escape($buildUrl(['tab' => $activeTab, 'sort' => $activeSort, 'q' => $activeQuery, 'page' => $gamesResult['nextPage']])); ?>"
              >下一页</a>
            </noscript>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </section>
  <?php endif; ?>

  <?php
  $rawPageText = trim((string) ($this->text ?? ''));
  if ($rawPageText !== ''):
  ?>
    <article class="article steam-custom-content">
      <?php $this->content(); ?>
    </article>
  <?php endif; ?>

  <?php if ($this->allow('comment')): ?>
    <h3 class="comment-title"><span class="icon-[ph--chat-circle-text-bold]"></span>评论区</h3>
    <section class="z-comment" id="comment">
      <?php $this->need('comments.php'); ?>
    </section>
  <?php endif; ?>
</div>

<?php if (!empty($steam['ok']) && !$gamesHidden): ?>
  <script>
    window.steamPageConfig = <?php echo clarity_json_for_script([
        'apiUrl' => $basePermalink,
        'pageSize' => $pageSize,
        'tab' => $activeTab,
        'sort' => $activeSort,
        'q' => $activeQuery,
        'page' => (int) $gamesResult['page'],
        'hasNext' => (bool) $gamesResult['hasNext'],
        'nextPage' => $gamesResult['nextPage'],
    ]); ?>;
  </script>
<?php endif; ?>

<?php $this->need('footer.php'); ?>
