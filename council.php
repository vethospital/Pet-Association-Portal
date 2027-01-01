<?php
require_once __DIR__ . '/includes/functions.php';

$kw = isset($_GET['kw']) ? trim($_GET['kw']) : '';

// 本页只展示本届理事会；历届成员统一在「历届成员」页面按届次查看
$terms = fetch_all("SELECT term, term_period, COUNT(*) AS n FROM council_members WHERE status = 1 AND term <> '' GROUP BY term, term_period ORDER BY term_period DESC, MIN(id) ASC");
$termNames = array_column($terms, 'term');
$defaultTerm = trim((string)setting('council_term', ''));
if ($defaultTerm !== '' && in_array($defaultTerm, $termNames, true)) {
    $term = $defaultTerm;
} else {
    $term = $termNames ? $termNames[0] : '';
}
$termPeriod = '';
foreach ($terms as $t) {
    if ($t['term'] === $term) { $termPeriod = $t['term_period']; break; }
}
if ($termPeriod === '') $termPeriod = setting('council_term_period', '');

// 本届理事构成统计（不受关键词影响）
$rankLabels = [1 => '会长', 2 => '副会长', 3 => '秘书长', 4 => '常务理事', 5 => '理事'];
$counts = array_fill_keys(array_keys($rankLabels), 0);
$cRows = fetch_all("SELECT `rank`, COUNT(*) AS n FROM council_members WHERE status = 1 AND term = ? GROUP BY `rank`", [$term]);
foreach ($cRows as $r) {
    $rk = (int)$r['rank'];
    if (isset($counts[$rk])) $counts[$rk] = (int)$r['n'];
}
$totalMembers = array_sum($counts);

// 成员列表
$where = 'status = 1 AND term = ?';
$params = [$term];
if ($kw !== '') {
    $where .= ' AND (name LIKE ? OR org_name LIKE ? OR district LIKE ? OR position LIKE ?)';
    $like = '%' . $kw . '%';
    array_push($params, $like, $like, $like, $like);
}
$rows = fetch_all(
    "SELECT * FROM council_members WHERE $where ORDER BY `rank` ASC, sort_order ASC, id ASC",
    $params
);
$byRank = [];
foreach ($rows as $m) { $byRank[(int)$m['rank']][] = $m; }
$leadership = array_merge($byRank[1] ?? [], $byRank[2] ?? [], $byRank[3] ?? []);
$standing = $byRank[4] ?? [];
$directors = $byRank[5] ?? [];
$shownCount = count($rows);

// 理事会工作规则等文件
$ruleArticles = category_articles('council', 6, 0, false);
$latestNotices = category_articles('notice', 5);

$pageTitle = '理事会';
$councilSeo = seo_for_category('council');
$pageDesc = $councilSeo['description'];
$pageKeywords = $councilSeo['keywords'];
$activeSlug = 'council';
$breadcrumb = [['name' => '协会概况', 'url' => url('/category.php?slug=about')], ['name' => '理事会']];

// 协会概况侧栏导航
$aboutNav = sub_categories(2);

function council_avatar_class($rank)
{
    return (int)$rank === 1 ? 'council-avatar gold' : 'council-avatar';
}

function council_role_class($rank)
{
    return in_array((int)$rank, [1, 2, 3], true) ? 'council-role' : 'council-role ghost';
}

include __DIR__ . '/includes/header.php';
?>
<main class="page-main">
  <div class="container page-grid">
    <div class="content-panel">
      <div class="panel-head">
        <span><?php echo e($term !== '' ? $term . '理事会' : '理事会'); ?></span>
        <small style="font-size:12px;color:#999999;font-weight:400">共 <?php echo $totalMembers; ?> 名成员</small>
      </div>
      <div class="panel-body">
        <div class="council-overview">
          <div class="council-overview-main">
            <h3><?php echo e($term !== '' ? $term . '理事会组成' : '理事会组成'); ?></h3>
            <p><?php echo e(setting('council_intro', '理事会由会员大会选举产生，是会员大会的执行机构，对会员大会负责。')); ?></p>
            <p class="council-period">任期：<strong><?php echo e($termPeriod); ?></strong>　理事总数：<strong><?php echo $totalMembers; ?></strong> 名</p>
          </div>
          <div class="council-stats">
            <?php foreach ($rankLabels as $rk => $label): ?>
            <div class="council-stat"><strong><?php echo (int)$counts[$rk]; ?></strong><span><?php echo e($label); ?></span></div>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="member-toolbar council-toolbar">
          <a href="#leadership">理事会领导</a>
          <a href="#standing">常务理事</a>
          <a href="#directors">理事</a>
          <a href="#rules">职责与工作规则</a>
          <a href="<?php echo e(url('/council_history.php')); ?>">历届成员</a>
          <form class="council-search" method="get" action="<?php echo e(url('/council.php')); ?>">
            <input class="form-control" type="text" name="kw" value="<?php echo e($kw); ?>" placeholder="姓名 / 单位 / 区县" aria-label="检索理事成员">
            <button class="btn btn-primary btn-sm" type="submit">检索</button>
          </form>
        </div>

        <?php if ($kw !== ''): ?>
          <div class="alert alert-info" style="font-size:12.5px">
            检索「<?php echo e($kw); ?>」共找到 <strong><?php echo $shownCount; ?></strong> 名成员，
            <a class="text-red" href="<?php echo e(url('/council.php')); ?>">清除检索条件</a>
          </div>
        <?php endif; ?>

        <?php if (!$rows): ?>
          <div class="alert alert-info">未查询到符合条件的本届理事会成员，请调整检索条件；历届成员请查看<a class="text-red" href="<?php echo e(url('/council_history.php')); ?>">历届理事会</a>。</div>
        <?php else: ?>

          <!-- 理事会领导 -->
          <?php if ($leadership): ?>
          <section class="council-section" id="leadership">
            <div class="council-section-head"><h3>理事会领导</h3><span>会长、副会长、秘书长</span></div>
            <div class="council-lead-grid">
              <?php foreach ($leadership as $m): ?>
              <a class="council-card<?php echo (int)$m['rank'] === 1 ? ' lead' : ''; ?>" href="<?php echo e(url('/council_member.php?id=' . $m['id'])); ?>">
                <div class="council-card-top">
                  <img class="<?php echo council_avatar_class($m['rank']); ?>" src="<?php echo e(council_avatar_url($m)); ?>" alt="<?php echo e($m['name']); ?>" width="48" height="48" loading="lazy">
                  <div class="council-id">
                    <h3><?php echo e($m['name']); ?><span class="<?php echo council_role_class($m['rank']); ?>"><?php echo e($m['position']); ?></span></h3>
                    <p class="council-org"><?php echo e($m['org_name']); ?><?php echo $m['org_title'] !== '' ? ' · ' . e($m['org_title']) : ''; ?></p>
                    <p class="council-meta"><?php echo e(implode('　', array_filter([$m['gender'], $m['district']], 'strlen'))); ?></p>
                  </div>
                </div>
                <?php if ($m['duty'] !== ''): ?>
                <p class="council-duty"><b>分工</b><?php echo e($m['duty']); ?></p>
                <?php endif; ?>
              </a>
              <?php endforeach; ?>
            </div>
          </section>
          <?php endif; ?>

          <!-- 常务理事 -->
          <?php if ($standing): ?>
          <section class="council-section" id="standing">
            <div class="council-section-head"><h3>常务理事</h3><span>共 <?php echo count($standing); ?> 名</span></div>
            <div class="council-grid">
              <?php foreach ($standing as $m): ?>
              <a class="council-mini" href="<?php echo e(url('/council_member.php?id=' . $m['id'])); ?>">
                <img class="council-avatar sm" src="<?php echo e(council_avatar_url($m)); ?>" alt="<?php echo e($m['name']); ?>" width="40" height="40" loading="lazy">
                <div>
                  <h3><?php echo e($m['name']); ?><span class="<?php echo council_role_class($m['rank']); ?>"><?php echo e($m['position']); ?></span></h3>
                  <p class="council-org"><?php echo e($m['org_name']); ?><?php echo $m['org_title'] !== '' ? ' · ' . e($m['org_title']) : ''; ?></p>
                  <p class="council-meta"><?php echo e(implode('　', array_filter([$m['gender'], $m['district']], 'strlen'))); ?></p>
                  <?php if ($m['duty'] !== ''): ?>
                  <p class="council-duty-mini"><?php echo e($m['duty']); ?></p>
                  <?php endif; ?>
                </div>
              </a>
              <?php endforeach; ?>
            </div>
          </section>
          <?php endif; ?>

          <!-- 理事 -->
          <?php if ($directors): ?>
          <section class="council-section" id="directors">
            <div class="council-section-head"><h3>理事</h3><span>共 <?php echo count($directors); ?> 名</span></div>
            <div class="council-grid">
              <?php foreach ($directors as $m): ?>
              <a class="council-mini" href="<?php echo e(url('/council_member.php?id=' . $m['id'])); ?>">
                <img class="council-avatar sm" src="<?php echo e(council_avatar_url($m)); ?>" alt="<?php echo e($m['name']); ?>" width="40" height="40" loading="lazy">
                <div>
                  <h3><?php echo e($m['name']); ?><span class="<?php echo council_role_class($m['rank']); ?>"><?php echo e($m['position']); ?></span></h3>
                  <p class="council-org"><?php echo e($m['org_name']); ?><?php echo $m['org_title'] !== '' ? ' · ' . e($m['org_title']) : ''; ?></p>
                  <p class="council-meta"><?php echo e(implode('　', array_filter([$m['gender'], $m['district']], 'strlen'))); ?></p>
                  <?php if ($m['duty'] !== ''): ?>
                  <p class="council-duty-mini"><?php echo e($m['duty']); ?></p>
                  <?php endif; ?>
                </div>
              </a>
              <?php endforeach; ?>
            </div>
          </section>
          <?php endif; ?>

        <?php endif; ?>

        <!-- 职责与工作规则 -->
        <section class="council-section" id="rules">
          <div class="council-section-head"><h3>理事会职责与议事规则</h3><span>依据协会章程及《理事会工作规则》</span></div>
          <div class="council-rules">
            <div>
              <h3>主要职责</h3>
              <p>执行会员大会决议；选举和罢免会长、副会长；聘任或解聘秘书长；审议年度工作报告、财务报告与工作计划；决定会员的吸收或除名；审议行业自律公约及重要规范文件。</p>
              <p class="muted">理事会会议须有三分之二以上理事出席方可召开，决议须经到会理事三分之二以上表决通过方能生效。理事会建立履职记录与公示制度，重大决议通过协会官网向社会公开。</p>
            </div>
            <div>
              <h3>工作规则与文件</h3>
              <?php if ($ruleArticles): ?>
              <ul class="council-rules-list">
                <?php foreach ($ruleArticles as $a): ?>
                <li><a href="<?php echo e(url('/article.php?id=' . $a['id'])); ?>"><?php echo e($a['title']); ?></a><time><?php echo e(format_date($a['published_at'])); ?></time></li>
                <?php endforeach; ?>
              </ul>
              <?php else: ?>
              <p class="muted">相关文件暂未公开。</p>
              <?php endif; ?>
            </div>
          </div>
          <p class="council-note">说明：理事名单经会员大会选举产生。因会员单位变更、理事请辞等原因需调整的，由理事会按章程规定办理，并在本页面适时更新。如对公示信息有异议，可通过<a class="text-red" href="<?php echo e(url('/contact.php')); ?>">在线咨询</a>或监督热线 <?php echo e(setting('report_phone')); ?> 向协会秘书处反映。</p>
        </section>
      </div>
    </div>

    <aside>
      <div class="side-nav">
        <div class="side-nav-title">协会概况</div>
        <?php foreach ($aboutNav as $sub): $u = $sub['slug'] === 'council' ? url('/council.php') : url('/category.php?slug=' . $sub['slug']); ?>
          <a href="<?php echo e($u); ?>" class="<?php echo $activeSlug === $sub['slug'] ? 'active' : ''; ?>"><?php echo e($sub['slug'] === 'council' ? '理事会成员' : $sub['name']); ?></a>
        <?php endforeach; ?>
      </div>

      <div class="gov-card">
        <div class="card-head"><h2 class="card-title">工作规则</h2></div>
        <ul class="bullet-list">
          <?php foreach ($ruleArticles as $a): ?>
          <li><a href="<?php echo e(url('/article.php?id=' . $a['id'])); ?>"><?php echo e($a['title']); ?></a><time><?php echo e(format_date($a['published_at'])); ?></time></li>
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
