<?php
require_once __DIR__ . '/functions.php';

$pageTitle = isset($pageTitle) ? $pageTitle : setting('site_name');
$pageDesc = isset($pageDesc) ? trim((string)$pageDesc) : '';
$pageKeywords = isset($pageKeywords) ? trim((string)$pageKeywords) : '';
$pageRobots = isset($pageRobots) ? trim((string)$pageRobots) : '';
$activeSlug = isset($activeSlug) ? $activeSlug : '';
$showPageBanner = isset($showPageBanner) ? $showPageBanner : true;
$breadcrumb = isset($breadcrumb) ? $breadcrumb : [];
$navs = nav_categories();
$activeTop = $activeSlug;
if ($activeSlug) {
    $cur = category_by_slug($activeSlug);
    if ($cur && (int)$cur['parent_id'] > 0) {
        $parent = category_by_id($cur['parent_id']);
        if ($parent) $activeTop = $parent['slug'];
    }
}

// SEO：每个页面独立的 description / keywords，缺省时回退全站默认值
$seoOrigin = site_origin();
$seoSiteDefaults = seo_site_defaults();
if ($pageDesc === '') $pageDesc = setting('site_description', '');
if ($pageDesc === '') $pageDesc = $seoSiteDefaults['description'];
$pageDesc = seo_clean_text($pageDesc, 150);
if ($pageDesc === '') $pageDesc = seo_clean_text(setting('site_name') . '官方网站', 150);
$pageKeywords = seo_clean_keywords($pageKeywords !== '' ? $pageKeywords : setting('site_keywords', ''), 120);
if ($pageKeywords === '') $pageKeywords = $seoSiteDefaults['keywords'];

// 社交分享（Open Graph）：页面可自行传入 og 类型 / 图片 / 地址，未传时用全站默认
$pageOgType = isset($pageOgType) ? trim((string)$pageOgType) : 'website';
if ($pageOgType === '') $pageOgType = 'website';
$pageOgTitle = isset($pageOgTitle) && trim((string)$pageOgTitle) !== '' ? trim((string)$pageOgTitle) : $pageTitle;
$pageOgImage = isset($pageOgImage) ? trim((string)$pageOgImage) : '';
if ($pageOgImage === '') $pageOgImage = seo_default_share_image();
$pageUrl = isset($pageUrl) ? trim((string)$pageUrl) : '';
if ($pageUrl === '') {
    $reqUri = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/';
    $pageUrl = $seoOrigin . $reqUri;
}
?>
<!DOCTYPE html>
<html lang="zh-CN" data-theme="<?php echo e(site_theme()); ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="<?php echo e(site_theme_color()); ?>">
  <meta name="description" content="<?php echo e($pageDesc); ?>">
  <meta name="keywords" content="<?php echo e($pageKeywords); ?>">
  <?php if ($pageRobots !== ''): ?><meta name="robots" content="<?php echo e($pageRobots); ?>"><?php endif; ?>
  <?php if (setting('seo_baidu_verify') !== ''): ?><meta name="baidu-site-verification" content="<?php echo e(setting('seo_baidu_verify')); ?>"><?php endif; ?>
  <?php if (setting('seo_bing_verify') !== ''): ?><meta name="msvalidate.01" content="<?php echo e(setting('seo_bing_verify')); ?>"><?php endif; ?>
  <?php if (setting('seo_google_verify') !== ''): ?><meta name="google-site-verification" content="<?php echo e(setting('seo_google_verify')); ?>"><?php endif; ?>
  <title><?php echo e($pageTitle . ' - ' . setting('site_name')); ?></title>
  <meta property="og:site_name" content="<?php echo e(setting('site_name')); ?>">
  <meta property="og:locale" content="zh_CN">
  <meta property="og:type" content="<?php echo e($pageOgType); ?>">
  <meta property="og:title" content="<?php echo e($pageOgTitle); ?>">
  <meta property="og:description" content="<?php echo e($pageDesc); ?>">
  <meta property="og:url" content="<?php echo e($pageUrl); ?>">
  <meta property="og:image" content="<?php echo e($pageOgImage); ?>">
  <?php if ($pageOgType === 'article'): ?>
  <?php if (!empty($pagePublishedAt)): ?><meta property="article:published_time" content="<?php echo e($pagePublishedAt); ?>"><?php endif; ?>
  <?php if (!empty($pageSection)): ?><meta property="article:section" content="<?php echo e($pageSection); ?>"><?php endif; ?>
  <?php endif; ?>
  <meta name="twitter:card" content="summary_large_image">
  <link rel="icon" href="<?php echo e(site_logo_url()); ?>">
  <link rel="stylesheet" href="<?php echo e(asset_url('/assets/css/style.css')); ?>">
  <link rel="stylesheet" href="<?php echo e(asset_url('/assets/css/accessibility.css')); ?>">
<?php
$foundingDate = '';
if (preg_match('/^(\d{4})\s*年\s*(\d{1,2})\s*月/u', (string)setting('established'), $fdm)) {
    $foundingDate = $fdm[1] . '-' . str_pad($fdm[2], 2, '0', STR_PAD_LEFT);
}
$seoLd = [
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'Organization',
            'name' => setting('site_name'),
            'alternateName' => setting('site_short'),
            'url' => $seoOrigin . '/',
            'logo' => site_logo_url(true),
            'telephone' => setting('office_phone'),
            'email' => setting('office_email'),
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => setting('office_address'),
                'addressCountry' => 'CN',
            ],
        ],
        [
            '@type' => 'WebSite',
            'name' => setting('site_name'),
            'url' => $seoOrigin . '/',
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => $seoOrigin . url('/search.php') . '?q={search_term_string}',
                'query-input' => 'required name=search_term_string',
            ],
        ],
    ],
];
if ($foundingDate !== '') $seoLd['@graph'][0]['foundingDate'] = $foundingDate;
?>
  <script type="application/ld+json"><?php echo json_encode($seoLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?></script>
</head>
<body>
<!-- 顶部政务服务条 -->
<div class="gov-topbar">
  <div class="container">
    <div class="topbar-left">
      <span class="dot"></span>
      <span><?php echo e(setting('site_name')); ?> - <?php echo e(setting('supervisor')); ?></span>
    </div>
    <div class="topbar-right">
      <a href="#" style="color:#FFE0A3;font-weight:600"><?php echo e(gov_date_text()); ?></a>
      <a href="#" id="bfEntry" role="button" aria-label="打开无障碍浏览工具栏">无障碍浏览</a>
    </div>
  </div>
</div>

<!-- 主头部 -->
<header class="site-header">
  <div class="container header-inner">
    <a class="brand" href="<?php echo e(url('/index.php')); ?>">
      <img class="brand-logo" src="<?php echo e(site_logo_url()); ?>" alt="<?php echo e(setting('site_name')); ?>会徽">
      <div class="brand-text">
        <div class="brand-title"><?php echo e(setting('site_name')); ?></div>
        <div class="brand-en">Guiyang Pet Clinical Industry Self-Discipline Association</div>
        <div class="brand-slogan"><?php echo e(setting('site_slogan')); ?></div>
      </div>
    </a>
    <div class="header-tools">
      <form class="header-search" action="<?php echo e(url('/search.php')); ?>" method="get" role="search">
        <input type="text" name="q" placeholder="请输入关键词检索" aria-label="站内搜索" value="<?php echo e(isset($_GET['q']) ? $_GET['q'] : ''); ?>">
        <button type="submit">搜 索</button>
      </form>
      <div class="header-hotline">行业自律监督热线：<strong><?php echo e(setting('report_phone')); ?></strong></div>
    </div>
  </div>
</header>

<!-- 主导航 -->
<nav class="main-nav" id="mainNav" aria-label="主导航">
  <button class="nav-toggle" type="button" id="navToggle">
    <span>导航菜单</span><span>☰</span>
  </button>
  <div class="container">
    <ul class="nav-menu">
      <?php foreach ($navs as $nav):
        $subs = sub_categories($nav['id']);
        $isActive = ($activeTop === $nav['slug']);
      ?>
      <li class="nav-item<?php echo $subs ? ' has-sub' : ''; ?><?php echo $isActive ? ' active' : ''; ?>">
        <?php if ($nav['slug'] === 'home'): ?>
          <a href="<?php echo e(url('/index.php')); ?>"><?php echo e($nav['name']); ?></a>
        <?php elseif ($nav['slug'] === 'member'): ?>
          <a href="<?php echo e(url('/members.php')); ?>"><?php echo e($nav['name']); ?></a>
        <?php elseif ($nav['slug'] === 'download'): ?>
          <a href="<?php echo e(url('/download.php')); ?>"><?php echo e($nav['name']); ?></a>
        <?php elseif ($nav['slug'] === 'contact'): ?>
          <a href="<?php echo e(url('/contact.php')); ?>"><?php echo e($nav['name']); ?></a>
        <?php else: ?>
          <a href="<?php echo e(url('/category.php?slug=' . $nav['slug'])); ?>"><?php echo e($nav['name']); ?></a>
        <?php endif; ?>
        <?php if ($subs): ?>
        <ul class="nav-sub">
          <?php foreach ($subs as $sub): ?>
            <?php
              $subUrl = url('/category.php?slug=' . $sub['slug']);
              if ($sub['slug'] === 'join') $subUrl = url('/join.php');
              if ($sub['slug'] === 'member_list') $subUrl = url('/members.php');
              if ($sub['slug'] === 'council') $subUrl = url('/council.php');
            ?>
            <li><a href="<?php echo e($subUrl); ?>"><?php echo e($sub['name']); ?></a></li>
			
            
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>
		
      </li>
      <?php endforeach; ?>
	   <li class="nav-item<?php echo $subs ? ' has-sub' : ''; ?><?php echo $isActive ? ' active' : ''; ?>">
	  <a href="<?php echo e(url('/zxbs.php')); ?>">在线办事</a>
	   </li>
    </ul>
  </div>
</nav>

<?php if ($showPageBanner): ?>
<!-- 内页通栏 -->
<div class="page-banner">
  <div class="container page-banner-inner">
    <div class="breadcrumb">
      <a href="<?php echo e(url('/index.php')); ?>">首页</a>
      <?php foreach ($breadcrumb as $bc): ?>
        <span class="sep">&gt;</span>
        <?php if (!empty($bc['url'])): ?>
          <a href="<?php echo e($bc['url']); ?>"><?php echo e($bc['name']); ?></a>
        <?php else: ?>
          <span><?php echo e($bc['name']); ?></span>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
    <h1><?php echo e($pageTitle); ?></h1>
    <div class="page-desc"><?php echo e($pageDesc); ?></div>
  </div>
</div>
<?php endif; ?>
