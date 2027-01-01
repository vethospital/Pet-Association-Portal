<?php
require_once __DIR__ . '/includes/functions.php';

$pageTitle = '资料下载';
$dlSeo = seo_for_category('download');
$pageDesc = $dlSeo['description'];
$pageKeywords = $dlSeo['keywords'];
$activeSlug = 'download';
$breadcrumb = [['name' => '资料下载']];

$catFilter = isset($_GET['cat']) ? trim($_GET['cat']) : '';
$where = 'status = 1';
$params = [];
if ($catFilter !== '') {
    $where .= ' AND category = ?';
    $params[] = $catFilter;
}
$items = fetch_all("SELECT * FROM downloads WHERE $where ORDER BY sort_order ASC, id ASC", $params);
$cats = fetch_all('SELECT DISTINCT category FROM downloads WHERE status = 1 ORDER BY category');
$latestNotices = category_articles('notice', 5);

include __DIR__ . '/includes/header.php';
?>
<main class="page-main">
  <div class="container page-grid">
    <div class="content-panel">
      <div class="panel-head"><span>资料下载中心</span><small style="font-size:12px;color:#999999;font-weight:400">共 <?php echo count($items); ?> 份</small></div>
      <div class="panel-body">
        <div class="member-toolbar">
          <a href="<?php echo e(url('/download.php')); ?>" class="<?php echo $catFilter === '' ? 'active' : ''; ?>">全部资料</a>
          <?php foreach ($cats as $c): ?>
            <a href="<?php echo e(url('/download.php?cat=' . rawurlencode($c['category']))); ?>" class="<?php echo $catFilter === $c['category'] ? 'active' : ''; ?>"><?php echo e($c['category']); ?></a>
          <?php endforeach; ?>
        </div>

        <?php if (!$items): ?>
          <div class="alert alert-info">暂无符合条件的资料。</div>
        <?php else: ?>
          <div class="download-list">
            <?php foreach ($items as $d): ?>
            <div class="download-item">
              <div class="file-icon">DOC</div>
              <div class="download-info">
                <h3><?php echo e($d['title']); ?></h3>
                <p><?php echo e($d['description']); ?></p>
                <div class="download-meta">分类：<?php echo e($d['category']); ?> &nbsp;|&nbsp; 大小：<?php echo e($d['file_size']); ?> &nbsp;|&nbsp; 下载次数：<?php echo e((int)$d['downloads']); ?> &nbsp;|&nbsp; 发布日期：<?php echo e(format_date($d['created_at'])); ?></div>
              </div>
              <a class="download-btn" href="<?php echo e(url('/download_file.php?id=' . $d['id'])); ?>">立即下载</a>
            </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <aside>
      <div class="side-nav">
        <div class="side-nav-title">网站栏目</div>
        <?php foreach (nav_categories() as $n): ?>
          <?php
            $u = url('/category.php?slug=' . $n['slug']);
            if ($n['slug'] === 'home') $u = url('/index.php');
            if ($n['slug'] === 'member') $u = url('/members.php');
            if ($n['slug'] === 'download') $u = url('/download.php');
            if ($n['slug'] === 'contact') $u = url('/contact.php');
          ?>
          <a href="<?php echo e($u); ?>" class="<?php echo $activeSlug === $n['slug'] ? 'active' : ''; ?>"><?php echo e($n['name']); ?></a>
        <?php endforeach; ?>
      </div>
      <div class="side-notice">
        <h3>下载提示</h3>
        <p>下载文档为 Word 兼容格式（.doc），可使用 Microsoft Word 或 WPS 打开编辑，请按协会正式通知要求填报并报送。</p>
      </div>
      <div class="gov-card">
        <div class="card-head"><h2 class="card-title">最新公告</h2></div>
        <ul class="bullet-list">
          <?php foreach ($latestNotices as $a): ?>
          <li><a href="<?php echo e(url('/article.php?id=' . $a['id'])); ?>"><?php echo e($a['title']); ?></a><time><?php echo e(format_date($a['published_at'])); ?></time></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </aside>
  </div>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
