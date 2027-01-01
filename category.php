<?php
require_once __DIR__ . '/includes/functions.php';

$slug = isset($_GET['slug']) ? trim($_GET['slug']) : 'about';
$cat = category_by_slug($slug);
if (!$cat) {
    http_response_code(404);
    $pageTitle = '栏目不存在';
    $pageRobots = 'noindex,follow';
    $showPageBanner = false;
    include __DIR__ . '/includes/header.php';
    echo '<main class="page-main"><div class="container"><div class="alert alert-error">您访问的栏目不存在或已下线，<a href="' . e(url('/index.php')) . '">返回首页</a>。</div></div></main>';
    include __DIR__ . '/includes/footer.php';
    exit;
}
if ($slug === 'join') { header('Location: ' . url('/join.php')); exit; }
if ($slug === 'member_list') { header('Location: ' . url('/members.php')); exit; }
if ($slug === 'council') { header('Location: ' . url('/council.php')); exit; }

$top = top_category($cat);
$activeSlug = $cat['slug'];
$pageTitle = $cat['name'];
// 栏目页独立 description / keywords：优先用栏目自身字段，留空时自动生成（与后台占位符一致）
$catSeo = seo_category_fallback($cat, $top);
$pageDesc = $catSeo['description'];
$pageKeywords = seo_join_keywords([$cat['keywords'] ?? '', $catSeo['keywords']], [], 8);
$breadcrumb = [];
if ($top && (int)$top['id'] !== (int)$cat['id']) {
    $breadcrumb[] = ['name' => $top['name'], 'url' => url('/category.php?slug=' . $top['slug'])];
    $breadcrumb[] = ['name' => $cat['name']];
} else {
    $breadcrumb[] = ['name' => $cat['name']];
}

$perPage = 15;
$page = max(1, (int)(isset($_GET['page']) ? $_GET['page'] : 1));
if ($page > 1) {
    $pageTitle .= '（第 ' . $page . ' 页）';
    $pageDesc = trim($pageDesc) . '（第 ' . $page . ' 页）';
}
$offset = ($page - 1) * $perPage;
$articles = category_articles($cat['slug'], $perPage, $offset, true);
$total = count_category_articles($cat['slug'], true);
$baseUrl = url('/category.php?slug=' . $cat['slug']);

// 侧栏栏目导航
$sideNavCat = $top ?: $cat;
$navLinks = [];
if ((int)$sideNavCat['parent_id'] === 0 && $sideNavCat['slug'] !== 'about') {
    $navLinks[] = ['name' => '全部' . $sideNavCat['name'], 'slug' => $sideNavCat['slug'], 'url' => url('/category.php?slug=' . $sideNavCat['slug'])];
}
foreach (sub_categories($sideNavCat['id']) as $sub) {
    $u = url('/category.php?slug=' . $sub['slug']);
    if ($sub['slug'] === 'join') $u = url('/join.php');
    if ($sub['slug'] === 'member_list') $u = url('/members.php');
    if ($sub['slug'] === 'council') $u = url('/council.php');
    $navLinks[] = ['name' => $sub['slug'] === 'council' ? '理事会成员' : $sub['name'], 'slug' => $sub['slug'], 'url' => $u];
}
$latestNotices = category_articles('notice', 5, 0, false);

include __DIR__ . '/includes/header.php';
?>
<main class="page-main">
  <div class="container page-grid">
    <div class="content-panel">
      <div class="panel-head"><span><?php echo e($pageTitle); ?></span><small style="font-size:12px;color:#999999;font-weight:400">共 <?php echo $total; ?> 条信息</small></div>
      <div class="panel-body">
        <?php if ($navLinks): ?>
        <div class="member-toolbar">
          <a href="<?php echo e(url('/category.php?slug=' . $sideNavCat['slug'])); ?>" class="<?php echo $slug === $sideNavCat['slug'] ? 'active' : ''; ?>">全部</a>
          <?php foreach ($navLinks as $nl): if ($nl['slug'] === $sideNavCat['slug']) continue; ?>
            <a href="<?php echo e($nl['url']); ?>" class="<?php echo $slug === $nl['slug'] ? 'active' : ''; ?>"><?php echo e($nl['name']); ?></a>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php if (!$articles): ?>
          <div class="alert alert-info">本栏目暂无公开信息。</div>
        <?php else: ?>
          <div class="list-items">
            <?php foreach ($articles as $a): ?>
            <div class="list-item">
              <div>
                <a class="list-item-title" href="<?php echo e(url('/article.php?id=' . $a['id'])); ?>">
                  <?php if ($a['is_top']): ?><span class="tag-top">置顶</span><?php endif; ?><?php echo e($a['title']); ?>
                </a>
                <div class="list-item-summary"><?php echo e(truncate_text($a['summary'], 100)); ?></div>
              </div>
              <time class="list-item-date"><?php echo e(format_date($a['published_at'])); ?></time>
            </div>
            <?php endforeach; ?>
          </div>
          <?php echo pagination($total, $page, $perPage, $baseUrl); ?>
        <?php endif; ?>
      </div>
    </div>

    <aside>
      <div class="side-nav">
        <div class="side-nav-title"><?php echo e($sideNavCat['name']); ?>导航</div>
        <?php if ((int)$sideNavCat['parent_id'] === 0 && count($navLinks) > 1): ?>
          <?php foreach ($navLinks as $nl): ?>
            <a href="<?php echo e($nl['url']); ?>" class="<?php echo $slug === $nl['slug'] ? 'active' : ''; ?>"><?php echo e($nl['name']); ?></a>
          <?php endforeach; ?>
        <?php else: ?>
          <?php foreach (nav_categories() as $n): ?>
            <?php
              $u = url('/category.php?slug=' . $n['slug']);
              if ($n['slug'] === 'home') $u = url('/index.php');
              if ($n['slug'] === 'member') $u = url('/members.php');
              if ($n['slug'] === 'download') $u = url('/download.php');
              if ($n['slug'] === 'contact') $u = url('/contact.php');
            ?>
            <a href="<?php echo e($u); ?>" class="<?php echo $activeTop === $n['slug'] ? 'active' : ''; ?>"><?php echo e($n['name']); ?></a>
          <?php endforeach; ?>
        <?php endif; ?>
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
