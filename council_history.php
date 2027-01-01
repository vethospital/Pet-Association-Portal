<?php
require_once __DIR__ . '/includes/functions.php';

$currentTerm = trim((string)setting('council_term', ''));
$defaultPeriod = trim((string)setting('council_term_period', ''));

// 按届次聚合（新届在前），只取前台公示的成员
$memberRows = fetch_all("SELECT * FROM council_members WHERE status = 1 ORDER BY `rank` ASC, sort_order ASC, id ASC");
$termGroups = [];
foreach ($memberRows as $m) {
    $t = trim((string)$m['term']);
    $key = $t !== '' ? $t : '__none__';
    if (!isset($termGroups[$key])) {
        $termGroups[$key] = ['term' => $t, 'period' => '', 'members' => [], 'first_id' => (int)$m['id']];
    }
    if ($termGroups[$key]['period'] === '' && trim((string)$m['term_period']) !== '') {
        $termGroups[$key]['period'] = trim((string)$m['term_period']);
    }
    if ((int)$m['id'] < $termGroups[$key]['first_id']) $termGroups[$key]['first_id'] = (int)$m['id'];
    $termGroups[$key]['members'][] = $m;
}
// 排序：本届置顶，其余届次按任期开始年份倒序（新届在前）
if ($currentTerm === '' && $termGroups) $currentTerm = $termGroups[0]['term'];
usort($termGroups, function ($a, $b) use ($currentTerm) {
    $ac = ($a['term'] !== '' && $a['term'] === $currentTerm) ? 0 : 1;
    $bc = ($b['term'] !== '' && $b['term'] === $currentTerm) ? 0 : 1;
    if ($ac !== $bc) return $ac <=> $bc;
    $ay = preg_match('/(\d{4})/u', (string)$a['period'], $m) ? (int)$m[1] : 0;
    $by = preg_match('/(\d{4})/u', (string)$b['period'], $m) ? (int)$m[1] : 0;
    if ($ay !== $by) return $by <=> $ay;
    return $a['first_id'] <=> $b['first_id'];
});
$termCount = count($termGroups);
$memberCount = count($memberRows);

$rankLabels = [1 => '会长', 2 => '副会长', 3 => '秘书长', 4 => '常务理事', 5 => '理事'];
$latestNotices = category_articles('notice', 5);
$aboutNav = sub_categories(2);

$pageTitle = '历届理事会成员';
$pageDesc = '贵阳市宠物诊疗行业自律协会历届理事会成员名单，按届次展示会长、副会长、秘书长、常务理事及理事信息。';
$pageKeywords = seo_join_keywords(['历届理事会', '理事会成员', '历届会长', '副会长', '秘书长', '理事', '换届'], site_default_keywords(), 8);
$activeSlug = 'council';
$breadcrumb = [
    ['name' => '协会概况', 'url' => url('/category.php?slug=about')],
    ['name' => '理事会', 'url' => url('/council.php')],
    ['name' => '历届理事会'],
];

include __DIR__ . '/includes/header.php';
?>
<main class="page-main">
  <div class="container page-grid">
    <div class="content-panel">
      <div class="panel-head">
        <span>历届理事会成员</span>
        <small style="font-size:12px;color:#999999;font-weight:400">共 <?php echo $termCount; ?> 届 · <?php echo $memberCount; ?> 名成员</small>
      </div>
      <div class="panel-body">
        <div class="council-overview">
          <div class="council-overview-main">
            <h3>历届理事会沿革</h3>
            <p><?php echo e(setting('council_intro', '理事会由会员大会选举产生，是会员大会的执行机构，对会员大会负责。')); ?></p>
            <p class="council-period">现任届次：<strong><?php echo e($currentTerm !== '' ? $currentTerm . '理事会' : '—'); ?></strong><?php if ($defaultPeriod !== ''): ?>　任期：<strong><?php echo e($defaultPeriod); ?></strong><?php endif; ?></p>
          </div>
          <div class="council-stats">
            <?php foreach ($rankLabels as $rk => $label): ?>
            <div class="council-stat"><strong><?php echo array_sum(array_map(function ($g) use ($rk) { return count(array_filter($g['members'], function ($m) use ($rk) { return (int)$m['rank'] === $rk; })); }, $termGroups)); ?></strong><span>历届<?php echo e($label); ?></span></div>
            <?php endforeach; ?>
          </div>
        </div>

        <?php if (!$termGroups): ?>
          <div class="alert alert-info">暂无理事会成员信息。</div>
        <?php else: ?>
        <div class="member-toolbar history-tabs" role="tablist" aria-label="按届次查看理事会成员">
          <?php foreach ($termGroups as $i => $g): $tid = 'term-' . ($i + 1); ?>
          <a href="#<?php echo $tid; ?>" role="tab" id="tab-<?php echo $tid; ?>" aria-controls="panel-<?php echo $tid; ?>" aria-selected="<?php echo $i === 0 ? 'true' : 'false'; ?>" class="<?php echo $i === 0 ? 'active' : ''; ?>" data-history-tab="<?php echo $tid; ?>"><?php echo e($g['term'] !== '' ? $g['term'] . '理事会' : '未标注届次'); ?>（<?php echo count($g['members']); ?>人）</a>
          <?php endforeach; ?>
        </div>

        <?php foreach ($termGroups as $i => $g):
            $tid = 'term-' . ($i + 1);
            $isCurrent = $g['term'] !== '' && $g['term'] === $currentTerm;
            $byRank = [];
            foreach ($g['members'] as $m) { $byRank[(int)$m['rank']][] = $m; }
            $leadership = array_merge($byRank[1] ?? [], $byRank[2] ?? [], $byRank[3] ?? []);
            $standing = $byRank[4] ?? [];
            $directors = $byRank[5] ?? [];
        ?>
        <section class="council-section history-term history-panel<?php echo $i === 0 ? ' active' : ''; ?>" id="panel-<?php echo $tid; ?>" data-history-panel="<?php echo $tid; ?>" role="tabpanel" aria-labelledby="tab-<?php echo $tid; ?>">
          <div class="council-section-head history-head">
            <h3><?php echo e($g['term'] !== '' ? $g['term'] . '理事会' : '未标注届次'); ?><?php if ($isCurrent): ?><em class="history-current">本届</em><?php endif; ?></h3>
            <span><?php if ($g['period'] !== ''): ?>任期 <?php echo e($g['period']); ?> · <?php endif; ?>共 <?php echo count($g['members']); ?> 名成员</span>
          </div>

          <?php if ($leadership): ?>
          <div class="council-lead-grid history-lead-grid">
            <?php foreach ($leadership as $m): ?>
            <a class="council-card<?php echo (int)$m['rank'] === 1 ? ' lead' : ''; ?>" href="<?php echo e(url('/council_member.php?id=' . $m['id'])); ?>">
              <div class="council-card-top">
                <img class="<?php echo (int)$m['rank'] === 1 ? 'council-avatar gold' : 'council-avatar'; ?>" src="<?php echo e(council_avatar_url($m)); ?>" alt="<?php echo e($m['name']); ?>" width="48" height="48" loading="lazy">
                <div class="council-id">
                  <h3><?php echo e($m['name']); ?><?php if ($m['position'] !== ''): ?><span class="<?php echo (int)$m['rank'] <= 3 ? 'council-role' : 'council-role ghost'; ?>"><?php echo e($m['position']); ?></span><?php endif; ?></h3>
                  <p class="council-org"><?php echo e($m['org_name']); ?><?php echo $m['org_title'] !== '' ? ' · ' . e($m['org_title']) : ''; ?></p>
                  <p class="council-meta"><?php echo e(implode('　', array_filter([$m['gender'], $m['district']], 'strlen'))); ?></p>
                </div>
              </div>
            </a>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>

          <?php if ($standing): ?>
          <div class="history-subhead"><span>常务理事</span><em><?php echo count($standing); ?> 人</em></div>
          <div class="council-grid history-grid">
            <?php foreach ($standing as $m): ?>
            <a class="council-mini" href="<?php echo e(url('/council_member.php?id=' . $m['id'])); ?>">
              <img class="council-avatar sm" src="<?php echo e(council_avatar_url($m)); ?>" alt="<?php echo e($m['name']); ?>" width="40" height="40" loading="lazy">
              <div>
                <h3><?php echo e($m['name']); ?><?php if ($m['position'] !== ''): ?><span class="council-role ghost"><?php echo e($m['position']); ?></span><?php endif; ?></h3>
                <p class="council-org"><?php echo e($m['org_name']); ?><?php echo $m['org_title'] !== '' ? ' · ' . e($m['org_title']) : ''; ?></p>
                <p class="council-meta"><?php echo e(implode('　', array_filter([$m['gender'], $m['district']], 'strlen'))); ?></p>
              </div>
            </a>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>

          <?php if ($directors): ?>
          <div class="history-subhead"><span>理事</span><em><?php echo count($directors); ?> 人</em></div>
          <div class="council-grid history-grid">
            <?php foreach ($directors as $m): ?>
            <a class="council-mini" href="<?php echo e(url('/council_member.php?id=' . $m['id'])); ?>">
              <img class="council-avatar sm" src="<?php echo e(council_avatar_url($m)); ?>" alt="<?php echo e($m['name']); ?>" width="40" height="40" loading="lazy">
              <div>
                <h3><?php echo e($m['name']); ?><?php if ($m['position'] !== ''): ?><span class="council-role ghost"><?php echo e($m['position']); ?></span><?php endif; ?></h3>
                <p class="council-org"><?php echo e($m['org_name']); ?><?php echo $m['org_title'] !== '' ? ' · ' . e($m['org_title']) : ''; ?></p>
                <p class="council-meta"><?php echo e(implode('　', array_filter([$m['gender'], $m['district']], 'strlen'))); ?></p>
              </div>
            </a>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </section>
        <?php endforeach; ?>
        <?php endif; ?>

        <p class="council-note">说明：本页按届次集中展示协会历届理事会成员，点击成员可查看个人主页。历届名单以会员大会选举结果及协会公告为准；如对公示信息有异议，可通过<a class="text-red" href="<?php echo e(url('/contact.php')); ?>">在线咨询</a>或监督热线 <?php echo e(setting('report_phone')); ?> 向协会秘书处反映。</p>
      </div>
    </div>

    <aside>
      <div class="side-nav">
        <div class="side-nav-title">协会概况</div>
        <?php foreach ($aboutNav as $sub): $u = $sub['slug'] === 'council' ? url('/council.php') : url('/category.php?slug=' . $sub['slug']); ?>
          <a href="<?php echo e($u); ?>"><?php echo e($sub['slug'] === 'council' ? '理事会成员' : $sub['name']); ?></a>
        <?php endforeach; ?>
        <a href="<?php echo e(url('/council_history.php')); ?>" class="active">历届理事会</a>
      </div>

      <div class="gov-card">
        <div class="card-head"><h2 class="card-title">历届届次</h2><a class="card-more" href="<?php echo e(url('/council.php')); ?>">本届 &gt;</a></div>
        <ul class="bullet-list">
          <?php foreach ($termGroups as $i => $g): ?>
          <li><a href="#term-<?php echo $i + 1; ?>" data-history-target="term-<?php echo $i + 1; ?>"><?php echo e($g['term'] !== '' ? $g['term'] . '理事会' : '未标注届次'); ?><?php if ($g['period'] !== ''): ?>（<?php echo e($g['period']); ?>）<?php endif; ?></a><time><?php echo count($g['members']); ?> 人</time></li>
          <?php endforeach; ?>
        </ul>
      </div>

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
<?php include __DIR__ . '/includes/footer.php'; ?>
