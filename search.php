<?php
require_once __DIR__ . '/includes/functions.php';

$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$pageTitle = '站内检索';
$searchSeo = seo_for_page('search');
$pageDesc = $searchSeo['description'];
$pageKeywords = $searchSeo['keywords'];
$pageRobots = 'noindex,follow';
$activeSlug = '';
$breadcrumb = [['name' => '站内检索']];
$showPageBanner = true;

$perPage = 15;
$page = max(1, (int)(isset($_GET['page']) ? $_GET['page'] : 1));
$offset = ($page - 1) * $perPage;
$articles = [];
$members = [];
$total = 0;

if ($q !== '') {
    $like = '%' . $q . '%';
    $total = (int)fetch_one(
        'SELECT COUNT(*) AS n FROM articles WHERE status = 1 AND (title LIKE ? OR summary LIKE ? OR content LIKE ?)',
        [$like, $like, $like]
    )['n'];
    $articles = fetch_all(
        "SELECT a.*, c.name AS category_name FROM articles a LEFT JOIN categories c ON c.id = a.category_id
         WHERE a.status = 1 AND (a.title LIKE ? OR a.summary LIKE ? OR a.content LIKE ?)
         ORDER BY a.published_at DESC LIMIT $perPage OFFSET $offset",
        [$like, $like, $like]
    );
    if ($page === 1) {
        $members = fetch_all(
            'SELECT id, name, level, district, credit_rating FROM members WHERE status = 1 AND (name LIKE ? OR address LIKE ? OR business_scope LIKE ?) LIMIT 6',
            [$like, $like, $like]
        );
    }
}
include __DIR__ . '/includes/header.php';
?>
<main class="page-main">
  <div class="container page-grid">
    <div class="content-panel">
      <div class="panel-head"><span>检索结果</span></div>
      <div class="panel-body">
        <form class="member-toolbar" method="get" action="<?php echo e(url('/search.php')); ?>">
          <input class="form-control" style="flex:1;min-width:200px" type="text" name="q" value="<?php echo e($q); ?>" placeholder="请输入标题、公文内容或会员单位关键词">
          <button class="btn btn-primary btn-sm" type="submit">检索</button>
        </form>

        <?php if ($q === ''): ?>
          <div class="alert alert-info">请输入关键词进行站内检索，例如「自律公约」「医疗废物」「入会」「信用评价」等。</div>
        <?php else: ?>
          <p style="font-size:13px;color:var(--text-muted);margin-bottom:14px">关键词「<strong class="text-red"><?php echo e($q); ?></strong>」共检索到 <strong><?php echo $total; ?></strong> 条信息。</p>

          <?php if ($members): ?>
            <div style="margin-bottom:22px">
              <h3 style="font-size:15px;color:var(--brand-ink-dark);margin-bottom:10px">相关会员单位</h3>
              <ul class="bullet-list" style="border:1px solid #EEEEEE">
                <?php foreach ($members as $m): ?>
                <li><a href="<?php echo e(url('/members.php?kw=' . rawurlencode($q))); ?>"><?php echo e($m['name']); ?></a><time><?php echo e($m['district'] . ' · ' . $m['credit_rating']); ?></time></li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php endif; ?>

          <?php if (!$articles): ?>
            <div class="alert alert-info">未检索到相关信息，请尝试更换关键词。</div>
          <?php else: ?>
            <?php foreach ($articles as $a): ?>
            <div class="list-item">
              <div>
                <a class="list-item-title" href="<?php echo e(url('/article.php?id=' . $a['id'])); ?>"><?php echo e($a['title']); ?></a>
                <div class="list-item-summary">[<?php echo e($a['category_name']); ?>] <?php echo e(truncate_text($a['summary'], 100)); ?></div>
              </div>
              <time class="list-item-date"><?php echo e(format_date($a['published_at'])); ?></time>
            </div>
            <?php endforeach; ?>
            <?php echo pagination($total, $page, $perPage, url('/search.php?q=' . rawurlencode($q))); ?>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>

    <aside>
      <div class="gov-card">
        <div class="card-head"><h2 class="card-title">热门检索词</h2></div>
        <div class="card-body" style="display:flex;flex-wrap:wrap;gap:8px">
          <?php foreach (['自律公约', '诊疗规范', '医疗废物', '信用评价', '入会申请', '继续教育', '动物防疫法'] as $hot): ?>
            <a href="<?php echo e(url('/search.php?q=' . rawurlencode($hot))); ?>" style="padding:4px 10px;border:1px solid #E5E5E5;background:#FAFAFA;font-size:12.5px;border-radius:2px"><?php echo e($hot); ?></a>
          <?php endforeach; ?>
        </div>
      </div>
    </aside>
  </div>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
