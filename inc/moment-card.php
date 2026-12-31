<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$mid = (int) ($moment['mid'] ?? 0);
$time = (string) ($moment['time'] ?? '');
$author = $moment['author'] ?? [];
$nickname = (string) ($author['name'] ?? $authorName);
$avatar = clarity_safe_url((string) ($author['avatar'] ?? $authorAvatar));
$media = $moment['media'];
$body = clarity_moment_html((string) ($moment['content'] ?? ''));
$permalink = $escape($moment['url']);
$cardClass = $isDetail ? ($list ? 'moment-detail-list' : 'moment-detail') : ($list ? 'moment-list-item' : 'moment-card');
?>
<article class="<?php echo $cardClass; ?>" id="<?php echo $escape($moment['id']); ?>" style="--delay: <?php echo min($index, 12) * 0.05; ?>s">
  <header class="<?php echo $listItem ? 'moment-list-meta' : 'moment-header'; ?>">
    <?php if (!$list): ?><div class="author-info"><?php endif; ?>
    <?php if ($avatar): ?>
      <img class="<?php echo $listItem ? 'moment-list-avatar' : 'author-avatar'; ?>" src="<?php echo $escape($avatar); ?>" alt="<?php echo $escape($nickname); ?>" loading="lazy" />
    <?php elseif ($list): ?>
      <span class="moment-list-avatar-placeholder"><span class="icon-[ph--user-bold]"></span></span>
    <?php endif; ?>
    <?php if ($list): ?>
      <div class="<?php echo $listItem ? 'moment-list-info' : 'author-name'; ?>">
        <span<?php if ($listItem) echo ' class="moment-list-nick"'; ?>><?php echo $escape($nickname); ?></span>
    <?php else: ?>
        <span class="author-name"><?php echo $escape($nickname); ?></span>
      </div>
    <?php endif; ?>
    <time class="<?php echo $listItem ? 'moment-list-date' : 'moment-time'; ?>" datetime="<?php echo gmdate('c', $moment['created']); ?>" title="<?php echo $escape($time); ?>">
      <?php if (!$isDetail): ?><a href="<?php echo $permalink; ?>" aria-label="查看瞬间详情"><?php endif; ?>
        <?php if (!$list): ?><span class="icon-[ph--calendar-dots-bold]"></span><?php endif; ?>
        <span><?php echo $escape($list || $isDetail ? $time : substr($time, 0, 10)); ?></span>
      <?php if (!$isDetail): ?></a><?php endif; ?>
    </time>
    <?php if ($list): ?></div><?php endif; ?>
  </header>

  <div class="moment-body<?php if ($listItem) echo ' moment-list-content'; ?>">
    <?php if ($body !== ''): ?><div class="moment-text"><?php echo $body; ?></div><?php endif; ?>
    <?php if ($media): ?>
      <div class="moment-media <?php echo count($media) === 1 ? 'single' : (count($media) === 2 ? 'double' : 'grid'); ?>">
        <?php foreach ($media as $medium): ?>
          <figure class="media-item <?php echo strtolower($medium['type']); ?>">
            <?php if ($medium['type'] === 'VIDEO'): ?>
              <video src="<?php echo $escape($medium['url']); ?>" controls playsinline preload="metadata"></video>
            <?php elseif ($medium['type'] === 'AUDIO'): ?>
              <audio src="<?php echo $escape($medium['url']); ?>" controls preload="metadata"></audio>
            <?php else: ?>
              <img src="<?php echo $escape($medium['url']); ?>" alt="<?php echo $escape($medium['alt']); ?>" loading="lazy" />
            <?php endif; ?>
          </figure>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <?php
  $locationText = !empty($moment['location_address']) ? (string) $moment['location_address'] : (string) ($moment['location'] ?? '');
  $sourceKey = (string) ($moment['source'] ?? '');
  $sourceLabels = ['qq' => 'QQ', 'weixin' => '微信', 'mobile' => '手机', 'api' => 'API', 'web' => '网页'];
  $sourceLabel = $sourceKey !== '' ? ($sourceLabels[$sourceKey] ?? $sourceKey) : '';
  $sourceIcons = [
      'web' => '<span class="icon-[ph--globe-bold]" aria-hidden="true"></span>',
      'api' => '<span class="icon-[ph--cube-bold]" aria-hidden="true"></span>',
      'qq' => '<span class="icon-[ph--chat-circle-dots-bold]" aria-hidden="true"></span>',
      'weixin' => '<span class="icon-[ph--chat-circle-text-bold]" aria-hidden="true"></span>',
      'mobile' => '<svg class="moment-extra-svg" viewBox="0 0 256 256" aria-hidden="true"><rect x="64" y="24" width="128" height="208" rx="16" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="24"/><line x1="64" y1="60" x2="192" y2="60" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="24"/><line x1="64" y1="196" x2="192" y2="196" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="24"/></svg>',
  ];
  $sourceIcon = $sourceIcons[$sourceKey] ?? '<span class="icon-[ph--paper-plane-tilt-bold]" aria-hidden="true"></span>';
  $hasExtra = $showMeta && ($locationText !== '' || $sourceLabel !== '');
  ?>

  <footer class="moment-footer<?php if ($listItem) echo ' moment-list-bottom'; ?>">
    <?php if ($moment['tags'] || $hasExtra): ?>
      <div class="moment-footer-meta">
        <?php if ($moment['tags']): ?>
          <div class="<?php echo $listItem ? 'moment-list-tags' : 'moment-tags'; ?>">
            <?php foreach ($moment['tags'] as $tag): ?>
              <a class="<?php echo $listItem ? 'moment-list-tag' : 'moment-tag'; ?>" href="<?php echo $escape($tagLink($tag)); ?>">
                <?php if ($list): ?><span class="icon-[ph--tag-bold]"></span><?php else: ?><span class="tag-hash">#</span><?php endif; ?>
                <span><?php echo $escape($tag); ?></span>
              </a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
        <?php if ($hasExtra): ?>
          <div class="moment-extra">
            <?php if ($locationText !== ''): ?>
              <span class="moment-extra-item moment-location" title="<?php echo $escape('发布位置：' . $locationText); ?>">
                <span class="icon-[ph--map-pin-bold]" aria-hidden="true"></span>
                <span class="moment-extra-text"><?php echo $escape($locationText); ?></span>
              </span>
            <?php endif; ?>
            <?php if ($sourceLabel !== ''): ?>
              <span class="moment-extra-item moment-source moment-source-<?php echo $escape(preg_replace('/[^a-z0-9_-]/i', '', $sourceKey) ?: 'other'); ?>" title="<?php echo $escape('发布来源：' . $sourceLabel); ?>">
                <?php echo $sourceIcon; ?>
                <span class="moment-extra-text">来自 <?php echo $escape($sourceLabel); ?></span>
              </span>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
    <?php endif; ?>
    <div class="moment-actions">
      <?php if ($interactive): ?>
        <?php $isLiked = in_array($mid, $liked, true); ?>
        <button type="button" class="action-btn like<?php if ($isLiked) echo ' active'; ?>" aria-label="点赞" title="点赞"
          aria-pressed="<?php echo $isLiked ? 'true' : 'false'; ?>" data-url="<?php echo $escape($base); ?>" data-mid="<?php echo $mid; ?>" data-token="<?php echo $escape($likeToken); ?>" <?php if ($isLiked) echo 'disabled'; ?>>
          <span class="icon-[ph--heart-<?php echo $isLiked ? 'fill' : 'bold'; ?>]"></span><span><?php echo $moment['likes']; ?></span>
        </button>
      <?php endif; ?>
      <?php if ($allowComments): ?>
        <a class="action-btn comment" href="<?php echo $isDetail ? '#comment' : $permalink . '#comment'; ?>" title="评论" aria-label="评论"
          <?php if (!$isDetail): ?>aria-controls="comment" aria-expanded="false" data-mid="<?php echo $mid; ?>"<?php endif; ?>>
          <span class="icon-[ph--chat-circle-bold]"></span><span><?php echo (int) ($counts[$mid] ?? 0); ?></span>
        </a>
      <?php endif; ?>
      <button type="button" class="action-btn share" title="复制链接" aria-label="复制链接" data-url="<?php echo $permalink; ?>"><span class="icon-[ph--link-bold]"></span></button>
      <?php if ($isDetail): ?>
        <button type="button" id="moment-poster-btn" class="action-btn poster" title="生成海报" aria-label="生成海报"><span class="icon-[ph--image-bold]"></span></button>
      <?php endif; ?>
    </div>
  </footer>
</article>

<?php if ($isDetail): ?>
  <?php
  $posterTitle = $title . ($moment['tags'] ? '-' . implode('、', $moment['tags']) : '');
  $posterDate = substr((string) ($moment['time'] ?? ''), 0, 10);
  $posterCover = '';
  foreach ($moment['media'] as $medium) {
      if ($medium['type'] === 'PHOTO') {
          $posterCover = $medium['url'];
          break;
      }
  }
  $posterExcerpt = \Typecho\Common::subStr(clarity_decode_text($body), 0, 180, '…');
  ?>
  <div id="poster-modal" class="poster-modal" role="dialog" aria-modal="true" aria-label="分享海报" hidden
       data-title="<?php echo $escape($posterTitle); ?>" data-excerpt="<?php echo $escape($posterExcerpt); ?>"
       data-cover="<?php echo $escape($posterCover); ?>" data-permalink="<?php echo $permalink; ?>"
       data-author="<?php echo $escape($nickname); ?>" data-avatar="<?php echo $escape($avatar); ?>"
       data-site="<?php echo $escape($this->options->title); ?>" data-date="<?php echo $escape($posterDate); ?>">
    <div class="poster-modal-overlay"></div>
    <div class="poster-modal-content">
      <button type="button" class="poster-close" id="poster-close" aria-label="关闭海报"><span class="icon-[ph--x-bold]"></span></button>
      <div class="poster-preview">
        <img id="poster-preview" class="poster-image" alt="海报预览" hidden />
        <p id="poster-status" class="poster-status" role="status">海报生成中…</p>
      </div>
      <div class="poster-actions">
        <a class="z-btn primary" id="poster-download" download hidden>
          <span class="icon-[ph--download-bold]"></span>保存海报
        </a>
      </div>
    </div>
  </div>
  <script defer src="<?php $this->options->themeUrl('assets/js/moment-poster.js'); ?>?v=<?php echo CLARITY_VERSION; ?>"></script>
<?php endif; ?>
