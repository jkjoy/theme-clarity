<?php
/**
 * 文章归档
 *
 * @package custom
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

clarity_set('showAside', true);
clarity_set('pageTitle', '归档');
clarity_set('isLinksPage', false);
?>
<?php $this->need('header.php'); ?>
<?php
$siteStart = trim((string) clarity_opt('site_start_time', ''));
$ownerBirthday = trim((string) clarity_opt('owner_birthday', ''));
$archivesYears = clarity_bool(clarity_opt('archives_years', '1')) ? 'true' : 'false';

$groups = [];
try {
    $db = \Typecho\Db::get();
    $rows = $db->fetchAll(
        $db->select('cid', 'title', 'slug', 'created', 'type')
            ->from('table.contents')
            ->where('table.contents.type = ?', 'post')
            ->where('table.contents.status = ?', 'publish')
            ->where('table.contents.created < ?', $this->options->time)
            ->where("table.contents.password IS NULL OR table.contents.password = ''")
            ->order('table.contents.created', \Typecho\Db::SORT_DESC)
    );

    clarity_site_post_stats([
        'count' => count($rows),
        'latest' => !empty($rows) ? (int) ($rows[0]['created'] ?? 0) : 0,
    ]);

    if (!empty($rows)) {
        $cids = [];
        foreach ($rows as $row) {
            $cid = (int) ($row['cid'] ?? 0);
            if ($cid > 0) {
                $cids[] = $cid;
            }
        }

        // Batch fetch first category slug per post only when post routes actually use {category}/{directory}
        $categoryMap = [];
        if (!empty($cids) && clarity_post_route_needs_category()) {
            try {
                $catRows = $db->fetchAll(
                    $db->select('table.relationships.cid', 'table.metas.slug')
                        ->from('table.relationships')
                        ->join('table.metas', 'table.relationships.mid = table.metas.mid')
                        ->where('table.metas.type = ?', 'category')
                        ->where('table.relationships.cid IN ?', $cids)
                        ->order('table.metas.order', \Typecho\Db::SORT_ASC)
                );
                foreach ($catRows as $catRow) {
                    $cid = (int) ($catRow['cid'] ?? 0);
                    if ($cid > 0 && !isset($categoryMap[$cid])) {
                        $categoryMap[$cid] = (string) ($catRow['slug'] ?? '');
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        // Batch fetch custom cover & summary fields without loading full post bodies
        $coverMap = [];
        $summaryMap = [];
        if (!empty($cids)) {
            try {
                $fieldRows = $db->fetchAll(
                    $db->select('cid', 'name', 'str_value')
                        ->from('table.fields')
                        ->where('cid IN ?', $cids)
                        ->where('name IN ?', ['cover', 'summary'])
                );
                foreach ($fieldRows as $fieldRow) {
                    $cid = (int) ($fieldRow['cid'] ?? 0);
                    $name = (string) ($fieldRow['name'] ?? '');
                    $val = trim((string) ($fieldRow['str_value'] ?? ''));
                    if ($cid <= 0 || $val === '') {
                        continue;
                    }
                    if ($name === 'cover') {
                        $coverMap[$cid] = clarity_safe_url($val, '');
                    } elseif ($name === 'summary') {
                        $summaryMap[$cid] = \Typecho\Common::subStr(clarity_decode_text($val), 0, 120, '...');
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        $indexBase = (string) ($this->options->index ?? '');
        foreach ($rows as $row) {
            $cid = (int) ($row['cid'] ?? 0);
            $created = (int) ($row['created'] ?? 0);
            if ($cid <= 0 || $created <= 0) {
                continue;
            }

            $routeRow = $row;
            $catSlug = $categoryMap[$cid] ?? '';
            $routeRow['category'] = $catSlug;
            $routeRow['directory'] = $catSlug;
            $routeRow['year'] = date('Y', $created);
            $routeRow['month'] = date('m', $created);
            $routeRow['day'] = date('d', $created);
            $permalink = \Typecho\Router::url('post', $routeRow, $indexBase);

            $year = date('Y', $created);
            $month = date('n', $created);
            if (!isset($groups[$year])) {
                $groups[$year] = ['year' => $year, 'months' => []];
            }
            if (!isset($groups[$year]['months'][$month])) {
                $groups[$year]['months'][$month] = [];
            }
            $groups[$year]['months'][$month][] = [
                'title' => (string) ($row['title'] ?? ''),
                'permalink' => clarity_safe_url($permalink, '#'),
                'created' => $created,
                'excerpt' => $summaryMap[$cid] ?? '',
                'cover' => $coverMap[$cid] ?? '',
            ];
        }
    }
} catch (\Throwable $e) {
}

if (!empty($groups)) {
    krsort($groups, SORT_NUMERIC);
    foreach ($groups as &$yearGroup) {
        if (isset($yearGroup['months']) && is_array($yearGroup['months'])) {
            krsort($yearGroup['months'], SORT_NUMERIC);
        }
    }
    unset($yearGroup);
}
?>

<div class="archive proper-height">
  <div class="toolbar">
    <div></div>
    <div class="order-toggle">
      <div class="dropdown dropdown-end">
        <div tabindex="0" role="button" class="dropdown-trigger">
          <span class="icon-[ph--folder-bold]"></span>
          <span>全部分类</span>
          <span class="icon-[ph--caret-down-bold]" style="font-size:0.75em;"></span>
        </div>
        <ul tabindex="0" class="dropdown-content menu bg-base-100 rounded-box z-[9999] w-48 p-2 shadow-lg">
          <li><a href="<?php echo htmlspecialchars((string) $this->options->siteUrl, ENT_QUOTES, 'UTF-8'); ?>" class="active"><span class="icon-[ph--squares-four-bold]"></span>全部分类</a></li>
          <?php $this->widget('Widget_Metas_Category_List')->to($categories); ?>
          <?php while ($categories->next()): ?>
            <li class="cat-level level-<?php echo (int) $categories->levels; ?>">
              <a href="<?php echo htmlspecialchars((string) $categories->permalink, ENT_QUOTES, 'UTF-8'); ?>">
                <?php if ($categories->levels > 0): ?>
                  <span class="cat-indent">
                    <?php for ($i = 0; $i < $categories->levels; $i++): ?>
                      <span class="cat-indent-line"></span>
                    <?php endfor; ?>
                    <span class="cat-indent-corner">└</span>
                  </span>
                <?php endif; ?>
                <span class="icon-[ph--folder]"></span>
                <span><?php echo clarity_display_text((string) $categories->name); ?></span>
              </a>
            </li>
          <?php endwhile; ?>
        </ul>
      </div>
    </div>
  </div>

  <?php if (!empty($groups)): ?>
    <?php foreach ($groups as $year => $group): ?>
      <?php $monthsCount = isset($group['months']) ? count($group['months']) : 0; ?>
      <section class="archive-group">
        <div class="archive-title">
          <h2 class="archive-year">
            <?php echo htmlspecialchars((string) $year, ENT_QUOTES, 'UTF-8'); ?>
          </h2>

          <div class="archive-age" data-year="<?php echo htmlspecialchars((string) $year, ENT_QUOTES, 'UTF-8'); ?>" data-start-year="<?php echo htmlspecialchars((string) $siteStart, ENT_QUOTES, 'UTF-8'); ?>" data-owner-birthday="<?php echo htmlspecialchars((string) $ownerBirthday, ENT_QUOTES, 'UTF-8'); ?>" data-archives-years="<?php echo $archivesYears; ?>">
            <span class="age-num">-</span>
            <span class="age-label">岁</span>
          </div>

          <div class="archive-info">
            <span><?php echo $monthsCount; ?>月</span>
          </div>
        </div>

        <menu class="archive-list">
          <?php foreach ($group['months'] as $month => $posts): ?>
            <?php foreach ($posts as $index => $post): ?>
              <?php
              $delay = $index * 0.03;
              $created = $post['created'] ?? 0;
              $timeText = $created ? date('m/d', $created) : '';
              $cover = $post['cover'] ?? '';
              $excerpt = $post['excerpt'] ?? '';
              $postTitle = clarity_display_text((string) ($post['title'] ?? ''));
              ?>
              <li class="article-item" style="--delay: <?php echo $delay; ?>s">
                <time><?php echo htmlspecialchars((string) $timeText, ENT_QUOTES, 'UTF-8'); ?></time>
                <a href="<?php echo htmlspecialchars((string) $post['permalink'], ENT_QUOTES, 'UTF-8'); ?>" class="article-link gradient-card" title="<?php echo htmlspecialchars((string) ($excerpt !== '' ? $excerpt : $post['title']), ENT_QUOTES, 'UTF-8'); ?>">
                  <span class="article-title"><?php echo $postTitle; ?></span>
                  <?php if ($cover !== ''): ?>
                    <img src="<?php echo htmlspecialchars((string) $cover, ENT_QUOTES, 'UTF-8'); ?>" class="article-cover" loading="lazy" alt="<?php echo $postTitle; ?>" />
                  <?php endif; ?>
                </a>
              </li>
            <?php endforeach; ?>
          <?php endforeach; ?>
        </menu>
      </section>
    <?php endforeach; ?>
  <?php else: ?>
    <div class="empty-state">
      <span class="icon-[ph--calendar-blank-bold]"></span>
      <p>暂无归档</p>
    </div>
  <?php endif; ?>

  <script>
    (function () {
      document.querySelectorAll('.archive-age').forEach((el) => {
        const currentYear = parseInt(el.dataset.year, 10);
        const useSiteStartTime = el.dataset.archivesYears === 'true';
        const startStr = useSiteStartTime ? el.dataset.startYear : el.dataset.ownerBirthday;

        if (startStr && startStr.length >= 4) {
          const startYear = parseInt(startStr.substring(0, 4), 10);
          const age = currentYear - startYear;
          el.querySelector('.age-num').textContent = age < 0 ? 0 : age;
        } else {
          el.style.display = 'none';
        }
      });
    })();
  </script>
</div>

<?php $this->need('footer.php'); ?>
