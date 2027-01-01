<?php
require_once __DIR__ . '/includes/functions.php';

$id = max(0, (int)(isset($_GET['id']) ? $_GET['id'] : 0));
$m = fetch_one('SELECT * FROM council_members WHERE id = ? AND status = 1', [$id]);

if (!$m) {
    http_response_code(404);
    $pageTitle = '成员不存在';
    $pageRobots = 'noindex,follow';
    $showPageBanner = false;
    include __DIR__ . '/includes/header.php';
    echo '<main class="page-main"><div class="container"><div class="alert alert-error">您访问的理事会成员不存在或已隐藏，<a href="' . e(url('/council.php')) . '">返回理事会名单</a>。</div></div></main>';
    include __DIR__ . '/includes/footer.php';
    exit;
}

$rankLabels = [1 => '会长', 2 => '副会长', 3 => '秘书长', 4 => '常务理事', 5 => '理事'];
$rank = (int)$m['rank'];
$rankLabel = isset($rankLabels[$rank]) ? $rankLabels[$rank] : '';
$position = trim((string)$m['position']);
$term = trim((string)$m['term']);
$termPeriod = trim((string)$m['term_period']);
$orgLine = trim($m['org_name'] . ($m['org_title'] !== '' ? ' · ' . $m['org_title'] : ''));
$isLeader = in_array($rank, [1, 2, 3], true);

// 同届成员排序，用于上一位 / 下一位
$siblings = fetch_all(
    'SELECT id, name, position, `rank` FROM council_members WHERE status = 1' . ($term !== '' ? ' AND term = ?' : '') . ' ORDER BY `rank` ASC, sort_order ASC, id ASC',
    $term !== '' ? [$term] : []
);
$prev = null;
$next = null;
foreach ($siblings as $i => $s) {
    if ((int)$s['id'] === (int)$m['id']) {
        $prev = $i > 0 ? $siblings[$i - 1] : null;
        $next = $i < count($siblings) - 1 ? $siblings[$i + 1] : null;
        break;
    }
}

// 侧栏：本届理事会领导（不含本人），没有则取其他成员
$sideMembers = fetch_all(
    'SELECT * FROM council_members WHERE status = 1 AND id <> ?' . ($term !== '' ? ' AND term = ?' : '') . ' ORDER BY (`rank` > 3) ASC, `rank` ASC, sort_order ASC, id ASC LIMIT 5',
    $term !== '' ? [(int)$m['id'], $term] : [(int)$m['id']]
);
$totalMembers = (int)(fetch_one('SELECT COUNT(*) AS n FROM council_members WHERE status = 1' . ($term !== '' ? ' AND term = ?' : ''), $term !== '' ? [$term] : [])['n'] ?? 0);

// 个人简介：只展示后台填写的富文本；未填写则不显示该板块
$bioHtml = trim((string)($m['bio'] ?? ''));
if ($bioHtml !== '') {
    $bioHtml = sanitize_article_html($bioHtml);
    $bioPlain = preg_replace('/\s+/u', '', strip_tags($bioHtml));
    if ($bioPlain === '' && stripos($bioHtml, '<img') === false) $bioHtml = '';
}

$pageTitle = $m['name'] . ($position !== '' ? '（' . $position . '）' : '');
$pageDesc = setting('site_name') . ($term !== '' ? $term . '理事会' : '理事会') . ($position !== '' ? $position . ' ' : '') . $m['name'] . ($orgLine !== '' ? '，' . $orgLine : '');
$pageKeywords = seo_join_keywords([$m['name'], $position, $term !== '' ? $term . '理事会' : '理事会', '理事会成员', $m['org_name'] ?? '', $m['org_title'] ?? ''], site_default_keywords(), 8);
$activeSlug = 'council';
$breadcrumb = [
    ['name' => '协会概况', 'url' => url('/category.php?slug=about')],
    ['name' => '理事会', 'url' => url('/council.php')],
    ['name' => $m['name']],
];
$aboutNav = sub_categories(2);
$latestNotices = category_articles('notice', 5);

include __DIR__ . '/includes/header.php';
?>
<main class="page-main">
  <div class="container page-grid">
    <div class="content-panel">
      <div class="panel-head">
        <span>理事会成员</span>
        <?php if ($term !== '' || $termPeriod !== ''): ?><small style="font-size:12px;color:#999999;font-weight:400"><?php echo e($term !== '' ? $term . '理事会' : ''); ?><?php echo ($term !== '' && $termPeriod !== '') ? ' · ' : ''; ?><?php echo $termPeriod !== '' ? '任期 ' . e($termPeriod) : ''; ?></small><?php endif; ?>
      </div>
      <div class="panel-body">
        <section class="member-hero<?php echo $isLeader ? ' lead' : ''; ?>">
          <img class="council-avatar xl<?php echo $rank === 1 ? ' gold' : ''; ?>" src="<?php echo e(council_avatar_url($m)); ?>" alt="<?php echo e($m['name']); ?>" width="132" height="132">
          <div class="member-summary">
            <h1><?php echo e($m['name']); ?><?php if ($position !== ''): ?><span class="member-role<?php echo $isLeader ? '' : ' ghost'; ?>"><?php echo e($position); ?></span><?php endif; ?><?php if ($m['gender'] !== ''): ?><span class="member-gender"><?php echo e($m['gender']); ?></span><?php endif; ?></h1>
            <?php if ($orgLine !== ''): ?><p class="member-org"><?php echo e($orgLine); ?></p><?php endif; ?>
            <div class="member-tags">
              <?php if ($term !== ''): ?><span class="member-tag"><?php echo e($term); ?>理事会</span><?php endif; ?>
              <?php if ($rankLabel !== '' && $rankLabel !== $position): ?><span class="member-tag"><?php echo e($rankLabel); ?></span><?php endif; ?>
              <?php if ($termPeriod !== ''): ?><span class="member-tag">任期 <?php echo e($termPeriod); ?></span><?php endif; ?>
              <?php if ($m['district'] !== ''): ?><span class="member-tag"><?php echo e($m['district']); ?></span><?php endif; ?>
            </div>
          </div>
        </section>

        <?php if ($m['duty'] !== ''): ?>
        <div class="member-duty">
          <b>理事会分工</b>
          <p><?php echo e($m['duty']); ?></p>
        </div>
        <?php endif; ?>

        <section class="member-section">
          <div class="council-section-head"><h3>个人简介</h3><span>由协会秘书处录入</span></div>
          <?php if ($bioHtml !== ''): ?>
          <div class="member-bio article-body"><?php echo $bioHtml; ?></div>
          <?php else: ?>
          <div class="member-bio"><p class="member-bio-empty">暂无简介</p></div>
          <?php endif; ?>
        </section>

        <section class="member-section">
          <div class="council-section-head"><h3>履职信息</h3><span>公示内容，如有调整以协会最新公告为准</span></div>
          <dl class="member-facts">
            <div class="member-fact"><dt>理事会职务</dt><dd><?php echo e($position); ?></dd></div>
            <div class="member-fact"><dt>所在单位</dt><dd><?php echo e($orgLine !== '' ? $orgLine : '—'); ?></dd></div>
            <div class="member-fact"><dt>所在区（市、县）</dt><dd><?php echo e($m['district'] !== '' ? $m['district'] : '—'); ?></dd></div>
            <div class="member-fact"><dt>届次</dt><dd><?php echo e($term !== '' ? $term . '理事会' : '—'); ?></dd></div>
            <div class="member-fact"><dt>任期</dt><dd><?php echo e($termPeriod !== '' ? $termPeriod : '—'); ?></dd></div>
            <div class="member-fact"><dt>理事总数</dt><dd>本届共 <?php echo $totalMembers; ?> 名成员</dd></div>
          </dl>
        </section>

        <div class="member-nav">
          <a class="btn btn-outline btn-sm" href="<?php echo e(url('/council.php')); ?>">← 返回理事会名单</a>
          <div class="member-siblings">
            <?php if ($prev): ?><a href="<?php echo e(url('/council_member.php?id=' . $prev['id'])); ?>">上一位：<?php echo e($prev['name']); ?></a><?php endif; ?>
            <?php if ($next): ?><a href="<?php echo e(url('/council_member.php?id=' . $next['id'])); ?>">下一位：<?php echo e($next['name']); ?></a><?php endif; ?>
          </div>
        </div>

        <p class="council-note">说明：本页信息为协会理事会成员公示内容。如对公示信息有异议，可通过<a class="text-red" href="<?php echo e(url('/contact.php')); ?>">在线咨询</a>或监督热线 <?php echo e(setting('report_phone')); ?> 向协会秘书处反映。</p>
      </div>
    </div>

    <aside>
      <div class="side-nav">
        <div class="side-nav-title">协会概况</div>
        <?php foreach ($aboutNav as $sub): $u = $sub['slug'] === 'council' ? url('/council.php') : url('/category.php?slug=' . $sub['slug']); ?>
          <a href="<?php echo e($u); ?>" class="<?php echo $activeSlug === $sub['slug'] ? 'active' : ''; ?>"><?php echo e($sub['slug'] === 'council' ? '理事会成员' : $sub['name']); ?></a>
        <?php endforeach; ?>
        <a href="<?php echo e(url('/council_history.php')); ?>">历届理事会</a>
      </div>

      <?php if ($sideMembers): ?>
      <div class="gov-card">
        <div class="card-head"><h2 class="card-title"><?php echo e($term !== '' ? $term . '理事会' : '理事会'); ?></h2><a class="card-more" href="<?php echo e(url('/council.php')); ?>">全部 &gt;</a></div>
        <ul class="member-side-list">
          <?php foreach ($sideMembers as $sm): ?>
          <li>
            <a href="<?php echo e(url('/council_member.php?id=' . $sm['id'])); ?>">
              <img class="council-avatar sm" src="<?php echo e(council_avatar_url($sm)); ?>" alt="<?php echo e($sm['name']); ?>" width="34" height="34" loading="lazy">
              <span class="member-side-name"><?php echo e($sm['name']); ?></span>
              <span class="member-side-role"><?php echo e($sm['position']); ?></span>
            </a>
          </li>
          <?php endforeach; ?>
        </ul>
      </div>
      <?php endif; ?>

      <div class="gov-card">
        <div class="card-head"><h2 class="card-title">最新公告</h2></div>
        <ul class="bullet-list">
          <?php foreach ($latestNotices as $a): ?>
          <li><a href="<?php echo e(url('/article.php?id=' . $a['id'])); ?>"><?php echo e($a['title']); ?></a><time><?php echo e(format_date($a['published_at'])); ?></time></li>
          <?php endforeach; ?>
        </ul>
      </div>

      <div class="side-notice">
        <h3>协会监督热线</h3>
        <p><?php echo e(setting('report_phone')); ?>（<?php echo e(setting('office_hours')); ?>）</p>
        <p style="margin-top:8px"><a class="text-red" href="<?php echo e(url('/report.php')); ?>">在线反映行业违规线索 &gt;</a></p>
      </div>
    </aside>
  </div>
</main>
<script type="application/ld+json">
<?php
$personLd = [
    '@context' => 'https://schema.org',
    '@type' => 'Person',
    'name' => $m['name'],
    'image' => council_avatar_url($m),
    'worksFor' => ['@type' => 'Organization', 'name' => $m['org_name'] !== '' ? $m['org_name'] : setting('site_name')],
    'affiliation' => ['@type' => 'Organization', 'name' => setting('site_name')],
    'url' => url('/council_member.php?id=' . $m['id']),
];
if ($position !== '') $personLd['jobTitle'] = $position;
echo json_encode($personLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
