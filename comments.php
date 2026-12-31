<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit; ?>
<?php
if (!function_exists('clarity_comments_known_authors')) {
    function clarity_comments_known_authors(int $cid, int $coid = 0, ?string $author = null): array
    {
        static $known = [];
        if ($cid <= 0) {
            return [];
        }
        if ($coid > 0 && $author !== null) {
            $known[$cid][$coid] = $author;
        }
        return $known[$cid] ?? [];
    }
}

if (!function_exists('clarity_comments_author_map')) {
    function clarity_comments_author_map(int $cid): array
    {
        static $cache = [];
        if ($cid <= 0) {
            return [];
        }
        if (isset($cache[$cid])) {
            return $cache[$cid];
        }
        $map = [];
        try {
            $db = \Typecho\Db::get();
            $rows = $db->fetchAll(
                $db->select('coid', 'author')
                    ->from('table.comments')
                    ->where('cid = ?', $cid)
            );
            foreach ($rows as $row) {
                $coid = (int) ($row['coid'] ?? 0);
                if ($coid > 0) {
                    $map[$coid] = (string) ($row['author'] ?? '');
                }
            }
        } catch (\Throwable $e) {
        }
        $cache[$cid] = $map;
        return $map;
    }
}

if (!function_exists('threadedComments')) {
    function threadedComments($comments, $options)
    {
        $uaInfo = clarity_parse_user_agent((string) $comments->agent);
        $commentClass = 'comment-item';
        if ($comments->levels > 0) {
            $commentClass .= ' comment-child';
        }
        if ($comments->authorId) {
            if ($comments->authorId == $comments->ownerId) {
                $commentClass .= ' comment-by-author';
            } else {
                $commentClass .= ' comment-by-user';
            }
        }
        $cid = isset($comments->cid) ? (int) $comments->cid : 0;
        $coid = isset($comments->coid) ? (int) $comments->coid : 0;
        $knownAuthors = clarity_comments_known_authors($cid, $coid, (string) ($comments->author ?? ''));
        $replyToName = '';
        if ($comments->levels > 0 && !empty($comments->parent)) {
            $parentId = (int) $comments->parent;
            if ($parentId > 0) {
                if (isset($knownAuthors[$parentId])) {
                    $replyToName = (string) $knownAuthors[$parentId];
                } else {
                    $authorMap = clarity_comments_author_map($cid);
                    if (isset($authorMap[$parentId])) {
                        $replyToName = (string) $authorMap[$parentId];
                    }
                }
            }
        }
        $created = isset($comments->created) ? (int) $comments->created : 0;
        $friendlyTime = clarity_friendly_time($created, (string) ($comments->dateWord ?? ''));
        $exactTime = $created > 0
            ? (new \Typecho\Date($created))->format('Y-m-d H:i:s')
            : (string) ($comments->dateWord ?? '');
        ?>
        <li id="<?php $comments->theId(); ?>" class="<?php echo $commentClass; ?>">
            <div class="comment-avatar">
                <?php $comments->gravatar(48, ''); ?>
            </div>
            <div class="comment-body">
                <div class="comment-header">
                    <div class="comment-header-main">
                        <span class="comment-author"><?php $comments->author(); ?></span>
                        <?php if (!empty($uaInfo['os']) || !empty($uaInfo['browser'])): ?>
                          <span class="comment-meta">
                            <?php if (!empty($uaInfo['os'])): ?>
                              <span class="comment-badge">
                                <?php if (!empty($uaInfo['os_icon'])): ?>
                                  <span class="<?php echo $uaInfo['os_icon']; ?>"></span>
                                <?php endif; ?>
                                <span><?php echo htmlspecialchars($uaInfo['os'], ENT_QUOTES, 'UTF-8'); ?></span>
                              </span>
                            <?php endif; ?>
                            <?php if (!empty($uaInfo['browser'])): ?>
                              <span class="comment-badge">
                                <?php if (!empty($uaInfo['browser_icon'])): ?>
                                  <span class="<?php echo $uaInfo['browser_icon']; ?>"></span>
                                <?php endif; ?>
                                <span><?php echo htmlspecialchars($uaInfo['browser'], ENT_QUOTES, 'UTF-8'); ?></span>
                              </span>
                            <?php endif; ?>
                          </span>
                        <?php endif; ?>
                    </div>
                    <time class="comment-time" datetime="<?php $comments->date('c'); ?>" title="<?php echo htmlspecialchars($exactTime, ENT_QUOTES, 'UTF-8'); ?>">
                      <?php echo htmlspecialchars($friendlyTime, ENT_QUOTES, 'UTF-8'); ?>
                    </time>
                </div>
                <div class="comment-content">
                    <?php
                    $commentContent = (string) $comments->content;
                    if ($replyToName !== '') {
                        $mention = '<span class="comment-mention">@' . htmlspecialchars($replyToName, ENT_QUOTES, 'UTF-8') . '</span> ';
                        if (strpos($commentContent, '<p>') === 0) {
                            $commentContent = '<p>' . $mention . substr($commentContent, 3);
                        } else {
                            $commentContent = $mention . $commentContent;
                        }
                    }
                    echo $commentContent;
                    ?>
                </div>
                <div class="comment-footer">
                    <span class="comment-action">
                      <span class="icon-[ph--chat-circle-dots]"></span>
                      <?php $comments->reply(_t('回复')); ?>
                    </span>
                </div>
            </div>
            <?php if ($comments->children): ?>
              <div class="comment-children">
                <?php $comments->threadedComments($options); ?>
              </div>
            <?php endif; ?>
        </li>
        <?php
    }
}
?>

<?php
$commentMoment = clarity_get('commentMoment');
if ($commentMoment === null) {
    $this->comments()->to($comments);
} elseif ($commentMoment) {
    require_once __DIR__ . '/inc/moment-comments.php';
    $comments = ClarityMomentComments::alloc([
        'parentId' => $this->cid,
        // Typecho 1.2 passes a row. 1.3 passes the archive widget itself.
        'parentContent' => version_compare(\Typecho\Common::VERSION, '1.3.0', '<') ? $this->row : $this,
        'respondId' => $this->respondId,
        'commentPage' => max(0, (int) $this->request->get('moment_page', 0)),
        'allowComment' => $this->allow('comment'),
        'moment' => $commentMoment,
    ]);
} else {
    // One movable native form for the list, including Typecho's anti-spam input.
    $comments = null;
}
$commentFormPosition = (string) clarity_opt('comment_form_position', 'before');
if ($commentFormPosition !== 'before' && $commentFormPosition !== 'after') {
    $commentFormPosition = 'before';
}

ob_start();
?>

<?php if ($this->allow('comment')): ?>
  <div class="comment-respond" id="<?php echo htmlspecialchars($this->respondId, ENT_QUOTES, 'UTF-8'); ?>">
    <div class="respond-title" id="comments">
      <?php _e('发表评论'); ?>
      <a
        rel="nofollow"
        id="cancel-comment-reply-link"
        href="#comment"
        style="display:none"
        onclick="return TypechoComment.cancelReply();"
      ><?php _e('取消回复'); ?></a>
    </div>
    <form method="post" action="<?php $this->commentUrl(); ?>" class="comment-form">
      <?php if ($commentMoment !== null): ?>
        <input type="hidden" name="enhancement_moment" value="<?php echo (int) ($commentMoment['mid'] ?? 0); ?>" />
      <?php endif; ?>
      <?php if ($this->user->hasLogin()): ?>
        <p class="logged-in">
          <?php _e('登录身份: '); ?><a href="<?php $this->options->profileUrl(); ?>"><?php $this->user->screenName(); ?></a>
          <a href="<?php $this->options->logoutUrl(); ?>"><?php _e('退出'); ?></a>
        </p>
      <?php else: ?>
        <div class="comment-fields">
          <input type="text" name="author" class="comment-input" placeholder="<?php _e('昵称'); ?>" value="<?php $this->remember('author'); ?>" required />
          <input type="email" name="mail" class="comment-input" placeholder="<?php _e('邮箱'); ?>" value="<?php $this->remember('mail'); ?>" required />
          <input type="url" name="url" class="comment-input" placeholder="<?php _e('网址'); ?>" value="<?php $this->remember('url'); ?>" />
        </div>
      <?php endif; ?>
      <textarea name="text" class="comment-textarea" placeholder="<?php _e('写下你的评论...'); ?>" required></textarea>
      <div class="comment-actions">
        <button type="submit" class="z-btn primary">
          <span class="icon-[ph--paper-plane-right-bold]"></span>
          <span><?php _e('提交评论'); ?></span>
        </button>
      </div>
    </form>
  </div>
<?php else: ?>
  <p class="comments-closed"><?php _e('评论已关闭'); ?></p>
<?php endif; ?>

<?php $commentFormHtml = (string) ob_get_clean(); ?>

<?php if ($commentFormPosition === 'before'): ?>
  <?php echo $commentFormHtml; ?>
<?php endif; ?>

<?php if ($commentMoment !== null): ?><div class="moment-thread"><?php endif; ?>
<?php if ($comments && $comments->have()): ?>
  <?php $comments->listComments(); ?>
  <?php if ($commentMoment): ?>
    <?php $comments->momentPageNav(); ?>
  <?php else: ?>
    <?php $comments->pageNav('&laquo;', '&raquo;'); ?>
  <?php endif; ?>
<?php endif; ?>
<?php if ($commentMoment !== null): ?></div><?php endif; ?>

<?php if ($commentFormPosition === 'after'): ?>
  <?php echo $commentFormHtml; ?>
<?php endif; ?>
