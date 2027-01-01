<?php
require_once __DIR__ . '/includes/functions.php';

$pageTitle = '网站地图';
$sitemapSeo = seo_for_page('sitemap');
$pageDesc = $sitemapSeo['description'];
$pageKeywords = $sitemapSeo['keywords'];
$activeSlug = '';
$breadcrumb = [['name' => '网站地图']];

/**
 * 网站地图栏目链接（与顶部导航、页面入口保持一致）
 */
function sitemap_category_url($slug)
{
    switch ($slug) {
        case 'home': return url('/index.php');
        case 'member': return url('/members.php');
        case 'download': return url('/download.php');
        case 'contact': return url('/contact.php');
        case 'join': return url('/join.php');
        case 'council': return url('/council.php');
        case 'member_list': return url('/members.php');
    }
    return url('/category.php?slug=' . $slug);
}

// 全部启用栏目：顶级栏目 + 子栏目
$allCats = fetch_all('SELECT * FROM categories WHERE status = 1 ORDER BY sort_order ASC, id ASC');
$topCats = [];
$childMap = [];
foreach ($allCats as $c) {
    if ((int)$c['parent_id'] === 0) $topCats[] = $c;
    else $childMap[(int)$c['parent_id']][] = $c;
}

// 全部已发布文章（按栏目分组）
$articlesByCat = [];
$articleRows = fetch_all('SELECT id, title, category_id, published_at, created_at FROM articles WHERE status = 1 ORDER BY published_at DESC, id DESC');
foreach ($articleRows as $a) {
    $articlesByCat[(int)$a['category_id']][] = $a;
}
$totalArticles = count($articleRows);

// 理事会成员（按届分组，新届在前）
$memberRows = fetch_all("SELECT id, name, `rank`, term FROM council_members WHERE status = 1 ORDER BY term ASC, `rank` ASC, sort_order ASC, id ASC");
$memberGroups = [];
foreach ($memberRows as $m) {
    $t = trim((string)$m['term']);
    $key = $t !== '' ? $t : '理事会成员';
    $memberGroups[$key][] = $m;
}
uksort($memberGroups, function ($a, $b) {
    $ay = preg_match('/(\d{4})/u', $a, $ma) ? (int)$ma[1] : 0;
    $by = preg_match('/(\d{4})/u', $b, $mb) ? (int)$mb[1] : 0;
    return $by <=> $ay;
});
$latestNotices = category_articles('notice', 6);

// 资料下载列表（资料下载栏目内容存于 downloads 表）
try {
    $downloadRows = fetch_all('SELECT id, title, category FROM downloads WHERE status = 1 ORDER BY sort_order ASC, id ASC');
} catch (Throwable $e) {
    $downloadRows = [];
}

// 常用入口
$quickLinks = [
    ['首页', url('/index.php')],
    ['会员单位', url('/members.php')],
    ['单位会员入会申请', url('/join.php')],
    ['行业违规线索反映', url('/report.php')],
    ['自助服务大厅', url('/service.php')],
    ['资料下载', url('/download.php')],
    ['历届理事会', url('/council_history.php')],
    ['联系我们', url('/contact.php')],
    ['站内搜索', url('/search.php')],
];

include __DIR__ . '/includes/header.php';
?>
<main class="page-main">
  <div class="container page-grid">
    <div class="content-panel">
      <div class="panel-head">
        <span>网站地图</span>
        <small style="font-size:12px;color:#999999;font-weight:400">共 <?php echo count($topCats); ?> 个栏目 · <?php echo $totalArticles; ?> 篇文章 · <?php echo count($memberRows); ?> 名理事会成员</small>
      </div>
      <div class="panel-body">
        <section class="sitemap-group">
          <div class="sitemap-title">办事服务与常用入口</div>
          <div class="sitemap-quick">
            <?php foreach ($quickLinks as $ql): ?>
            <a href="<?php echo e($ql[1]); ?>"><?php echo e($ql[0]); ?></a>
            <?php endforeach; ?>
          </div>
        </section>

        <?php foreach ($topCats as $top): if ($top['slug'] === 'home') continue; $subs = $childMap[(int)$top['id']] ?? []; $topArticles = $articlesByCat[(int)$top['id']] ?? []; ?>
        <section class="sitemap-group">
          <div class="sitemap-title"><a href="<?php echo e(sitemap_category_url($top['slug'])); ?>"><?php echo e($top['name']); ?></a></div>
          <?php if (!$subs): ?>
            <?php if ($top['slug'] === 'download' && $downloadRows): ?>
            <ul class="sitemap-articles">
              <?php foreach ($downloadRows as $d): ?>
              <li><a href="<?php echo e(url('/download_file.php?id=' . $d['id'])); ?>"><?php echo e($d['title']); ?></a><time><?php echo e($d['category']); ?></time></li>
              <?php endforeach; ?>
            </ul>
            <?php elseif ($topArticles): ?>
            <ul class="sitemap-articles">
              <?php foreach ($topArticles as $a): ?>
              <li><a href="<?php echo e(url('/article.php?id=' . $a['id'])); ?>"><?php echo e($a['title']); ?></a><time><?php echo e(format_date($a['published_at'] ?: $a['created_at'])); ?></time></li>
              <?php endforeach; ?>
            </ul>
            <?php elseif ($top['slug'] === 'contact'): ?>
            <p class="sitemap-empty">本栏目为独立页面，<a href="<?php echo e(sitemap_category_url($top['slug'])); ?>">查看协会联系方式</a>。</p>
            <?php else: ?>
            <p class="sitemap-empty">暂无内容，请<a href="<?php echo e(sitemap_category_url($top['slug'])); ?>">进入栏目</a>查看。</p>
            <?php endif; ?>
          <?php else: ?>
            <?php if ($topArticles): ?>
            <ul class="sitemap-articles sitemap-articles-top">
              <?php foreach ($topArticles as $a): ?>
              <li><a href="<?php echo e(url('/article.php?id=' . $a['id'])); ?>"><?php echo e($a['title']); ?></a><time><?php echo e(format_date($a['published_at'] ?: $a['created_at'])); ?></time></li>
              <?php endforeach; ?>
            </ul>
            <?php endif; ?>
            <?php foreach ($subs as $sub): $subArticles = $articlesByCat[(int)$sub['id']] ?? []; $isPageSub = in_array($sub['slug'], ['join', 'member_list'], true); ?>
            <div class="sitemap-sub">
              <div class="sitemap-sub-head"><a href="<?php echo e(sitemap_category_url($sub['slug'])); ?>"><?php echo e($sub['name']); ?></a><small><?php echo $isPageSub ? '在线页面' : count($subArticles) . ' 篇'; ?></small></div>
              <?php if ($subArticles): ?>
              <ul class="sitemap-articles">
                <?php foreach ($subArticles as $a): ?>
                <li><a href="<?php echo e(url('/article.php?id=' . $a['id'])); ?>"><?php echo e($a['title']); ?></a><time><?php echo e(format_date($a['published_at'] ?: $a['created_at'])); ?></time></li>
                <?php endforeach; ?>
              </ul>
              <?php elseif ($isPageSub): ?>
              <p class="sitemap-empty">本栏目为在线办理页面，<a href="<?php echo e(sitemap_category_url($sub['slug'])); ?>">前往查看</a>。</p>
              <?php else: ?>
              <p class="sitemap-empty">暂无文章，请<a href="<?php echo e(sitemap_category_url($sub['slug'])); ?>">进入栏目</a>查看。</p>
              <?php endif; ?>
            </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </section>
        <?php endforeach; ?>

        <?php if ($memberGroups): ?>
        <section class="sitemap-group">
          <div class="sitemap-title"><a href="<?php echo e(url('/council.php')); ?>">理事会成员</a></div>
          <?php foreach ($memberGroups as $term => $list): ?>
          <div class="sitemap-sub">
            <div class="sitemap-sub-head"><a href="<?php echo e(url('/council_history.php')); ?>"><?php echo e($term); ?>理事会</a><small><?php echo count($list); ?> 人</small></div>
            <div class="sitemap-members">
              <?php foreach ($list as $m): ?>
              <a href="<?php echo e(url('/council_member.php?id=' . $m['id'])); ?>"><?php echo e($m['name']); ?></a>
              <?php endforeach; ?>
            </div>
          </div>
          <?php endforeach; ?>
        </section>
        <?php endif; ?>

        <p class="sitemap-xml">本页栏目与文章同步生成 XML 站点地图：<a href="<?php echo e(BASE_URL . '/sitemap.xml'); ?>" target="_blank" rel="noopener">sitemap.xml</a>，供搜索引擎抓取收录。</p>
      </div>
    </div>

    <aside>
      <div class="side-nav">
        <div class="side-nav-title">快捷入口</div>
        <a href="<?php echo e(url('/index.php')); ?>">网站首页</a>
        <a href="<?php echo e(url('/members.php')); ?>">会员单位</a>
        <a href="<?php echo e(url('/join.php')); ?>">入会申请</a>
        <a href="<?php echo e(url('/report.php')); ?>">违规线索反映</a>
        <a href="<?php echo e(url('/service.php')); ?>">自助服务大厅</a>
        <a href="<?php echo e(url('/download.php')); ?>">资料下载</a>
        <a href="<?php echo e(url('/contact.php')); ?>">联系我们</a>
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
