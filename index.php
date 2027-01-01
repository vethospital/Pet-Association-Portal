<?php
require_once __DIR__ . '/includes/functions.php';

$pageTitle = '首页';
$pageDesc = setting('site_description', '');
if ($pageDesc === '') {
    $seoDefaults = seo_site_defaults();
    $pageDesc = $seoDefaults['description'];
}
$pageKeywords = seo_clean_keywords(setting('site_keywords', ''));
$showPageBanner = false;
$activeSlug = 'home';

$banners = fetch_all('SELECT * FROM banners WHERE status = 1 ORDER BY sort_order ASC');
$heroSlidesJson = json_encode(array_map(function ($b) {
    return ['title' => $b['title'], 'subtitle' => $b['subtitle'], 'link' => url('/' . $b['link_url']), 'image' => banner_image_url($b['image'] ?? '')];
}, $banners), JSON_UNESCAPED_UNICODE);
$heroImage0 = isset($banners[0]) ? banner_image_url($banners[0]['image'] ?? '') : banner_image_url('');

$noticeList = category_articles('notice', 8);
$newsList = category_articles('news', 8);
$disciplineList = category_articles('discipline', 6);
$policyList = category_articles('policy', 6);
$trainingList = category_articles('training', 5);
$memberMini = fetch_all('SELECT * FROM members WHERE status = 1 ORDER BY RAND() LIMIT 6');
$downloadsMini = fetch_all('SELECT * FROM downloads WHERE status = 1 ORDER BY sort_order ASC LIMIT 5');
$intro = fetch_one('SELECT * FROM articles WHERE category_id = 3 AND status = 1 LIMIT 1');

// 首页板块间图片（后台「首页图片」维护，按位置分组）
$homeImages = [];
foreach (fetch_all('SELECT * FROM home_images WHERE status = 1 ORDER BY sort_order ASC, id ASC') as $homeImgRow) {
    $homeImages[$homeImgRow['slot']][] = $homeImgRow;
}

$councilTerm = setting('council_term', '');
$termText = $councilTerm !== '' ? $councilTerm : '第三届';
$termPeriod = trim((string)setting('council_term_period', ''));
$termTitle = $termText . ($termPeriod !== '' ? '（' . $termPeriod . '）' : '');
$leaders = fetch_all(
    "SELECT * FROM council_members WHERE status = 1 AND `rank` <= 3" . ($councilTerm !== '' ? ' AND term = ?' : '') . " ORDER BY `rank` ASC, sort_order ASC, id ASC LIMIT 6",
    $councilTerm !== '' ? [$councilTerm] : []
);

$memberCount = (int)fetch_one('SELECT COUNT(*) AS n FROM members WHERE status = 1')['n'];
$districtCount = (int)fetch_one('SELECT COUNT(DISTINCT district) AS n FROM members WHERE status = 1')['n'];
$docCount = (int)fetch_one('SELECT COUNT(*) AS n FROM articles WHERE status = 1')['n'];
$downloadCount = (int)fetch_one('SELECT COUNT(*) AS n FROM downloads WHERE status = 1')['n'];

$newsTabs = [
    ['key' => 'news', 'label' => '协会动态', 'url' => url('/category.php?slug=news'), 'items' => $newsList],
    ['key' => 'discipline', 'label' => '行业自律', 'url' => url('/category.php?slug=discipline'), 'items' => $disciplineList],
    ['key' => 'policy', 'label' => '政策法规', 'url' => url('/category.php?slug=policy'), 'items' => $policyList],
    ['key' => 'training', 'label' => '培训交流', 'url' => url('/category.php?slug=training'), 'items' => $trainingList],
];

include __DIR__ . '/includes/header.php';
?>

<!-- 首页通栏焦点 -->
<section class="home-hero" id="heroBanner">
  <div class="hero-bg active" id="heroBgA" style="background-image:url('<?php echo e($heroImage0); ?>')"></div>
  <div class="hero-bg" id="heroBgB"></div>
  <div class="container hero-stage">
    <div class="hero-copy">
      <div class="hero-kicker">行业自律 · 规范执业 · 服务发展</div>
      <h1 class="hero-title" id="heroTitle"><?php echo e(isset($banners[0]) ? $banners[0]['title'] : setting('site_name')); ?></h1>
      <p class="hero-subtitle" id="heroSubtitle"><?php echo e(isset($banners[0]) ? $banners[0]['subtitle'] : setting('site_slogan')); ?></p>
      <div class="hero-actions">
        <a class="hero-btn" id="heroLink" href="<?php echo e(isset($banners[0]) ? url('/' . $banners[0]['link_url']) : url('/category.php?slug=convention')); ?>">查看详情</a>
        <a class="hero-btn ghost" href="<?php echo e(url('/service.php')); ?>">自助服务大厅</a>
      </div>
    </div>
    <div class="hero-dots" id="heroDots"></div>
  </div>
</section>

<!-- 快捷服务条 -->
<section class="home-quick">
  <div class="container">
    <div class="qb-band">
      <a class="qb-item" href="<?php echo e(url('/join.php')); ?>">
        <span class="qb-icon"><svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/></svg></span>
        <span class="qb-text"><strong>入会申请</strong><em>单位会员在线申报</em></span>
      </a>
      <a class="qb-item blue" href="<?php echo e(url('/report.php')); ?>">
        <span class="qb-icon"><svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M12 8v5M12 16h.01"/></svg></span>
        <span class="qb-text"><strong>线索反映</strong><em>行业违规实名或匿名</em></span>
      </a>
      <a class="qb-item" href="<?php echo e(url('/service.php')); ?>">
        <span class="qb-icon"><svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.3-4.3"/></svg></span>
        <span class="qb-text"><strong>进度查询</strong><em>凭编号查询办理进展</em></span>
      </a>
      <a class="qb-item blue" href="<?php echo e(url('/download.php')); ?>">
        <span class="qb-icon"><svg viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M7 10l5 5 5-5M12 15V3"/></svg></span>
        <span class="qb-text"><strong>资料下载</strong><em>公约、表格与规范</em></span>
      </a>
      <a class="qb-item" href="<?php echo e(url('/contact.php')); ?>">
        <span class="qb-icon"><svg viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg></span>
        <span class="qb-text"><strong>在线咨询</strong><em>留言咨询与回复</em></span>
      </a>
    </div>
  </div>
</section>

<main class="home-main">
  <div class="container">
 <?php echo home_image_strip_html($homeImages['a'] ?? []); ?>
    <!-- 第一行：要闻 + 通知公告 -->
    <div class="home-row home-row-a">
      <section class="gov-card news-card" data-tab-group>
        <div class="card-head">
          <div class="card-tabs">
            <?php foreach ($newsTabs as $i => $tab): ?>
            <button class="card-tab<?php echo $i === 0 ? ' active' : ''; ?>" type="button" data-tab="<?php echo e($tab['key']); ?>" data-more="<?php echo e($tab['url']); ?>"><?php echo e($tab['label']); ?></button>
            <?php endforeach; ?>
          </div>
          <a class="card-more" href="<?php echo e($newsTabs[0]['url']); ?>">更多 &gt;</a>
        </div>
        <?php foreach ($newsTabs as $i => $tab): ?>
        <div class="tab-panel<?php echo $i === 0 ? ' active' : ''; ?>" data-panel="<?php echo e($tab['key']); ?>">
          <?php if (!empty($tab['items'])): $feat = $tab['items'][0]; $restItems = array_slice($tab['items'], 1); ?>
          <div class="news-feature">
            <a class="news-feature-title" href="<?php echo e(url('/article.php?id=' . $feat['id'])); ?>"><?php echo e($feat['title']); ?></a>
            <p><?php echo e(truncate_text($feat['summary'], 96)); ?></p>
            <div class="news-feature-meta">
              <span class="news-feature-cat"><?php echo e($tab['label']); ?></span>
              <time><?php echo e(format_date($feat['published_at'])); ?></time>
            </div>
          </div>
          <?php if ($restItems): ?>
          <ul class="bullet-list">
            <?php foreach ($restItems as $a): ?>
            <li><a href="<?php echo e(url('/article.php?id=' . $a['id'])); ?>" title="<?php echo e($a['title']); ?>"><?php echo e($a['title']); ?></a><time><?php echo e(format_date($a['published_at'])); ?></time></li>
            <?php endforeach; ?>
          </ul>
          <?php endif; ?>
          <?php else: ?>
          <div class="empty-tip">暂无内容</div>
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
      </section>

      <section class="gov-card notice-card">
        <div class="card-head">
          <h2 class="card-title">通知公告</h2>
          <a class="card-more" href="<?php echo e(url('/category.php?slug=notice')); ?>">更多 &gt;</a>
        </div>
        <ul class="notice-list">
          <?php foreach ($noticeList as $a): ?>
          <li>
            <a href="<?php echo e(url('/article.php?id=' . $a['id'])); ?>" title="<?php echo e($a['title']); ?>"><?php if ($a['is_top']): ?><span class="tag-top-inline">置顶</span><?php endif; ?><?php echo e($a['title']); ?></a>
            <time><?php echo e(date('m-d', strtotime($a['published_at']))); ?></time>
          </li>
          <?php endforeach; ?>
        </ul>
      </section>
    </div>

    <?php foreach (['b', 'c'] as $stripSlot): ?>
    <?php echo home_image_strip_html($homeImages[$stripSlot] ?? []); ?>
    <?php endforeach; ?>

    <!-- 第二行：会员单位 + 资料下载 -->
    <div class="home-row home-row-b">
      <section class="gov-card member-card">
        <div class="card-head">
          <h2 class="card-title">会员单位公示 <small>MEMBERS</small></h2>
          <div class="card-head-right">
            <span class="member-count">在册 <b><?php echo $memberCount; ?></b> 家 · 覆盖 <b><?php echo $districtCount; ?></b> 个区县</span>
            <a class="card-more" href="<?php echo e(url('/members.php')); ?>">查看全部会员 &gt;</a>
          </div>
        </div>
        <div class="member-mini-grid">
          <?php foreach ($memberMini as $m): ?>
          <div class="member-mini">
            <div class="member-mini-name"><?php echo e($m['name']); ?></div>
            <div class="member-mini-meta"><span class="badge-level"><?php echo e($m['level']); ?></span><span class="badge-credit"><?php echo e($m['credit_rating']); ?></span></div>
          </div>
          <?php endforeach; ?>
        </div>
      </section>

      <section class="gov-card download-card">
        <div class="card-head"><h2 class="card-title">资料下载</h2><a class="card-more" href="<?php echo e(url('/download.php')); ?>">更多 &gt;</a></div>
        <ul class="bullet-list">
          <?php foreach ($downloadsMini as $d): ?>
          <li><a href="<?php echo e(url('/download_file.php?id=' . $d['id'])); ?>"><?php echo e($d['title']); ?></a><time><?php echo e(format_date($d['created_at'])); ?></time></li>
          <?php endforeach; ?>
        </ul>
      </section>
    </div>

    <?php echo home_image_strip_html($homeImages['d'] ?? []); ?>

    <!-- 第三行：协会领导 / 监督服务 / 协会简介 -->
    <div class="home-row home-row-c">
      <?php if ($leaders): ?>
      <section class="gov-card leaders-card">
        <div class="card-head"><h2 class="card-title">协会领导</h2><a class="card-more" href="<?php echo e(url('/council.php')); ?>">全部理事 &gt;</a></div>
        <ul class="leader-list">
          <?php foreach ($leaders as $ld): ?>
          <li>
            <a class="leader-link" href="<?php echo e(url('/council_member.php?id=' . $ld['id'])); ?>">
              <img class="council-avatar sm<?php echo (int)$ld['rank'] === 1 ? ' gold' : ''; ?>" src="<?php echo e(council_avatar_url($ld)); ?>" alt="<?php echo e($ld['name']); ?>" width="34" height="34" loading="lazy">
              <div>
                <strong><?php echo e($ld['name']); ?><em><?php echo e($ld['position']); ?></em></strong>
                <span><?php echo e($ld['org_name']); ?></span>
              </div>
            </a>
          </li>
          <?php endforeach; ?>
        </ul>
      </section>
      <?php endif; ?>

      <section class="gov-card hotline-card">
        <div class="card-head"><h2 class="card-title">行业自律监督服务</h2></div>
        <div class="hotline-body">
          <p>受理行业违规线索反映、会员服务争议咨询，维护诊疗秩序与消费者权益。</p>
          <div class="hotline-row">
            <span>监督热线</span>
            <strong><?php echo e(setting('report_phone')); ?></strong>
          </div>
          <?php
          $hoursText = setting('office_hours');
          $hoursHtml = e($hoursText);
          if (preg_match('/^(.+?)(（.+）)$/u', $hoursText, $mh)) {
              $hoursHtml = e($mh[1]) . '<span class="nowrap">' . e($mh[2]) . '</span>';
          }
          ?>
          <p class="hotline-hours">工作时间：<?php echo $hoursHtml; ?></p>
          <div class="hotline-scope"><span>诊疗规范</span><span>明码标价</span><span>收费争议</span><span>虚假宣传</span></div>
          <div class="hotline-flow" aria-label="线索受理流程">
            <div class="hf-step"><span>1</span><em>提交线索</em></div>
            <i class="hf-arrow" aria-hidden="true"></i>
            <div class="hf-step"><span>2</span><em>受理核实</em></div>
            <i class="hf-arrow" aria-hidden="true"></i>
            <div class="hf-step"><span>3</span><em>反馈结果</em></div>
          </div>
          <div class="hotline-links">
            <a href="<?php echo e(url('/report.php')); ?>">在线反映线索 &gt;</a>
            <a href="<?php echo e(url('/contact.php')); ?>">在线咨询 &gt;</a>
          </div>
        </div>
      </section>

      <section class="gov-card about-card">
        <div class="card-head"><h2 class="card-title">协会简介</h2><a class="card-more" href="<?php echo e(url('/category.php?slug=intro')); ?>">详情 &gt;</a></div>
        <div class="about-body">
          <p><?php echo e(truncate_text($intro ? $intro['summary'] : '', 150)); ?></p>
          <dl class="about-facts">
            <div><dt>成立时间</dt><dd><?php echo e(setting('established', '2021年9月')); ?></dd></div>
            <div><dt>现任届次</dt><dd title="<?php echo e($termTitle); ?>"><?php echo e($termText); ?></dd></div>
            <div><dt>会员单位</dt><dd><?php echo $memberCount; ?> 家</dd></div>
            <div><dt>覆盖区县</dt><dd><?php echo $districtCount; ?> 个</dd></div>
          </dl>
          <div class="about-tags"><span>行业自律</span><span>会员服务</span><span>培训交流</span><span>权益维护</span></div>
          <div class="side-about-stats">
            <span><b><?php echo $docCount; ?></b> 篇公开信息</span>
            <span><b><?php echo $downloadCount; ?></b> 份规范资料</span>
          </div>
        </div>
      </section>
    </div>
  </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
