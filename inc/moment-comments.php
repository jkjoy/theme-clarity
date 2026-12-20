<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/** Use Typecho's threaded renderer and pagination, scoped to one public moment. */
class ClarityMomentComments extends \Widget\Comments\Archive
{
    public function select(...$fields): \Typecho\Db\Query
    {
        $moment = $this->parameter->moment;
        return Enhancement_MomentCommentHelper::withMapping(parent::select(...$fields))
            ->where('table.moments_comments.mid = ?', $moment['mid'])
            ->where('table.moments_comments.moment_created = ?', $moment['created'])
            ->where('table.comments.status = ?', 'approved');
    }

    public function momentPageNav(): void
    {
        if (!$this->options->commentsPageBreak) {
            return;
        }
        // Typecho counts top-level threads for pagination, not individual replies.
        ob_start();
        $this->num('%d');
        $total = (int) ob_get_clean();
        $size = max(1, (int) $this->options->commentsPageSize);
        if ($total > $size) {
            $pattern = clarity_member_append_query($this->parameter->moment['url'], ['moment_page' => '{page}']);
            $page = $this->parameter->commentPage ?: ($this->options->commentsPageDisplay === 'last' ? (int) ceil($total / $size) : 1);
            $nav = new \Typecho\Widget\Helper\PageNavigator\Box($total, $page, $size, htmlspecialchars($pattern, ENT_QUOTES, 'UTF-8'));
            $nav->setAnchor('comments');
            echo '<ol class="page-navigator">';
            $nav->render('&laquo;', '&raquo;');
            echo '</ol>';
        }
    }
}
