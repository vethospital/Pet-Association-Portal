<?php
require_once __DIR__ . '/includes/functions.php';

$id = max(0, (int)(isset($_GET['id']) ? $_GET['id'] : 0));
$article = fetch_one(
    'SELECT a.*, c.name AS category_name, c.slug AS category_slug, c.parent_id AS category_parent
     FROM articles a LEFT JOIN categories c ON c.id = a.category_id
     WHERE a.id = ? AND a.status = 1',
    [$id]
);
if (!$article) {
    http_response_code(404);
    $pageTitle = '内容不存在';
    $pageRobots = 'noindex,follow';
    $showPageBanner = false;
    include __DIR__ . '/includes/header.php';
    echo '<main class="page-main"><div class="container"><div class="alert alert-error">您访问的公文或信息不存在，<a href="' . e(url('/index.php')) . '">返回首页</a>。</div></div></main>';
    include __DIR__ . '/includes/footer.php';
    exit;
}

q('UPDATE articles SET views = views + 1 WHERE id = ?', [$id]);
$cat = category_by_id($article['category_id']);
$top = top_category($cat);
$activeSlug = $article['category_slug'];
$pageTitle = $article['title'];
// 文章页独立 description / keywords：优先用文章自身字段，留空时自动生成（与后台占位符一致）
$articleSeo = seo_article_fallback($article, $cat, $top);
$pageDesc = $articleSeo['description'];
$pageKeywords = seo_join_keywords([$article['keywords'] ?? '', $articleSeo['keywords']], [], 8);
// 社交分享信息（Open Graph）
$pageOgType = 'article';
$pageOgTitle = $article['title'];
$pageOgImage = seo_first_image($article['content']);
$pageUrl = seo_abs_url(url('/article.php?id=' . $id));
$pagePublishedAt = !empty($article['published_at']) ? date('c', strtotime($article['published_at'])) : '';
$pageSection = $article['category_name'];

$breadcrumb = [];
if ($top && (int)$top['id'] !== (int)$cat['id']) {
    $breadcrumb[] = ['name' => $top['name'], 'url' => url('/category.php?slug=' . $top['slug'])];
}
$breadcrumb[] = ['name' => $cat['name'], 'url' => url('/category.php?slug=' . $cat['slug'])];

$related = fetch_all(
    'SELECT id, title, published_at FROM articles WHERE category_id = ? AND id <> ? AND status = 1 ORDER BY published_at DESC LIMIT 6',
    [(int)$article['category_id'], $id]
);
$prev = fetch_one('SELECT id, title FROM articles WHERE category_id = ? AND id < ? AND status = 1 ORDER BY id DESC LIMIT 1', [(int)$article['category_id'], $id]);
$next = fetch_one('SELECT id, title FROM articles WHERE category_id = ? AND id > ? AND status = 1 ORDER BY id ASC LIMIT 1', [(int)$article['category_id'], $id]);
$latestNotices = category_articles('notice', 5);

include __DIR__ . '/includes/header.php';
?>
<main class="page-main">
  <div class="container page-grid">
    <div class="content-panel">
      <div class="panel-head"><span><?php echo e($cat['name']); ?></span></div>
      <div class="panel-body">
        <div class="article-head">
          <h1><?php echo e($article['title']); ?></h1>
          <?php if ($article['subtitle']): ?><div class="subtitle"><?php echo e($article['subtitle']); ?></div><?php endif; ?>
          <div class="article-meta">
            <span>发布日期：<?php echo e(format_date($article['published_at'], true)); ?></span>
            <span>来源：<?php echo e($article['source'] ?: '协会秘书处'); ?></span>
            <?php if ($article['author']): ?><span>拟稿：<?php echo e($article['author']); ?></span><?php endif; ?>
            <span>浏览量：<?php echo e((int)$article['views']); ?></span>
          </div>
        </div>
        <div class="article-body">
          <?php echo $article['content']; ?>
        </div>
        <div class="article-footer">
          <span>主办单位：<?php echo e(setting('site_name')); ?></span>
          <a class="btn btn-outline btn-sm" href="javascript:window.print();">打印本页</a>
        </div>
        <?php if ($prev || $next): ?>
        <div class="article-nav">
          <?php if ($prev): ?><div><span>上一篇：</span><a href="<?php echo e(url('/article.php?id=' . $prev['id'])); ?>"><?php echo e($prev['title']); ?></a></div><?php endif; ?>
          <?php if ($next): ?><div><span>下一篇：</span><a href="<?php echo e(url('/article.php?id=' . $next['id'])); ?>"><?php echo e($next['title']); ?></a></div><?php endif; ?>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <aside>
      <div class="side-nav">
        <div class="side-nav-title"><?php echo e($top ? $top['name'] : $cat['name']); ?>导航</div>
        <?php
          $side = $top ?: $cat;
          $links = [];
          if ($side['slug'] === 'about' || $side['slug'] === 'discipline' || $side['slug'] === 'member') {
              foreach (sub_categories($side['id']) as $sub) {
                  $u = url('/category.php?slug=' . $sub['slug']);
                  if ($sub['slug'] === 'join') $u = url('/join.php');
                  if ($sub['slug'] === 'member_list') $u = url('/members.php');
                  if ($sub['slug'] === 'council') $u = url('/council.php');
                  $links[] = ['name' => $sub['slug'] === 'council' ? '理事会成员' : $sub['name'], 'url' => $u, 'slug' => $sub['slug']];
              }
          } else {
              foreach (nav_categories() as $n) {
                  $u = url('/category.php?slug=' . $n['slug']);
                  if ($n['slug'] === 'home') $u = url('/index.php');
                  if ($n['slug'] === 'member') $u = url('/members.php');
                  if ($n['slug'] === 'download') $u = url('/download.php');
                  if ($n['slug'] === 'contact') $u = url('/contact.php');
                  $links[] = ['name' => $n['name'], 'url' => $u, 'slug' => $n['slug']];
              }
          }
        ?>
        <?php foreach ($links as $l): ?>
          <a href="<?php echo e($l['url']); ?>" class="<?php echo $l['slug'] === $activeSlug ? 'active' : ''; ?>"><?php echo e($l['name']); ?></a>
        <?php endforeach; ?>
      </div>

      <?php if ($related): ?>
      <div class="gov-card">
        <div class="card-head"><h2 class="card-title">相关公文</h2></div>
        <ul class="bullet-list">
          <?php foreach ($related as $r): ?>
          <li><a href="<?php echo e(url('/article.php?id=' . $r['id'])); ?>"><?php echo e($r['title']); ?></a><time><?php echo e(format_date($r['published_at'])); ?></time></li>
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
    </aside>
  </div>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
