<?php
require_once __DIR__ . '/includes/functions.php';

$pageTitle = '会员单位';
$memberSeo = seo_for_category('member_list');
$pageDesc = $memberSeo['description'];
$pageKeywords = $memberSeo['keywords'];
$activeSlug = 'member_list';
$breadcrumb = [['name' => '会员服务', 'url' => url('/category.php?slug=member')], ['name' => '会员单位']];

$level = isset($_GET['level']) ? trim($_GET['level']) : '';
$district = isset($_GET['district']) ? trim($_GET['district']) : '';
$kw = isset($_GET['kw']) ? trim($_GET['kw']) : '';

$where = ['status = 1'];
$params = [];
if ($level !== '' && in_array($level, ['副会长单位', '理事单位', '会员单位'], true)) {
    $where[] = 'level = ?';
    $params[] = $level;
}
if ($district !== '') {
    $where[] = 'district = ?';
    $params[] = $district;
}
if ($kw !== '') {
    $where[] = '(name LIKE ? OR address LIKE ? OR business_scope LIKE ?)';
    $like = '%' . $kw . '%';
    $params[] = $like; $params[] = $like; $params[] = $like;
}
$sqlWhere = implode(' AND ', $where);

$perPage = 12;
$page = max(1, (int)(isset($_GET['page']) ? $_GET['page'] : 1));
$total = (int)fetch_one("SELECT COUNT(*) AS n FROM members WHERE $sqlWhere", $params)['n'];
$offset = ($page - 1) * $perPage;
$members = fetch_all(
    "SELECT * FROM members WHERE $sqlWhere ORDER BY FIELD(level,'副会长单位','理事单位','会员单位'), sort_order ASC, id ASC LIMIT $perPage OFFSET $offset",
    $params
);
$districts = fetch_all('SELECT DISTINCT district FROM members WHERE status = 1 ORDER BY district');
$qs = [];
if ($level) $qs[] = 'level=' . rawurlencode($level);
if ($district) $qs[] = 'district=' . rawurlencode($district);
if ($kw) $qs[] = 'kw=' . rawurlencode($kw);
$baseUrl = url('/members.php') . ($qs ? '?' . implode('&', $qs) : '');

$latestNotices = category_articles('notice', 5);
include __DIR__ . '/includes/header.php';
?>
<main class="page-main">
  <div class="container page-grid">
    <div class="content-panel">
      <div class="panel-head"><span>会员单位名录</span><small style="font-size:12px;color:#999999;font-weight:400">共 <?php echo $total; ?> 家</small></div>
      <div class="panel-body">
        <div class="alert alert-info" style="font-size:12.5px">
          以下会员单位及自律信用等级依据《会员单位自律信用评价办法（试行）》评定并公示，信息供社会公众参考与监督。如发现会员单位存在违反自律公约情形，欢迎通过<a class="text-red" href="<?php echo e(url('/report.php')); ?>">行业违规线索反映</a>渠道提交。
        </div>

        <form class="member-toolbar" method="get" action="<?php echo e(url('/members.php')); ?>">
          <a href="<?php echo e(url('/members.php')); ?>" class="<?php echo $level === '' ? 'active' : ''; ?>">全部单位</a>
          <?php foreach (['副会长单位', '理事单位', '会员单位'] as $lv): ?>
            <a href="<?php echo e(url('/members.php?level=' . rawurlencode($lv))); ?>" class="<?php echo $level === $lv ? 'active' : ''; ?>"><?php echo e($lv); ?></a>
          <?php endforeach; ?>
          <select name="district" class="form-control" style="width:auto;min-width:120px;padding:5px 8px;font-size:12.5px">
            <option value="">全部区（市、县）</option>
            <?php foreach ($districts as $d): ?>
              <option value="<?php echo e($d['district']); ?>" <?php echo $district === $d['district'] ? 'selected' : ''; ?>><?php echo e($d['district']); ?></option>
            <?php endforeach; ?>
          </select>
          <input class="form-control" style="width:180px;padding:5px 8px;font-size:12.5px" type="text" name="kw" value="<?php echo e($kw); ?>" placeholder="单位名称 / 地址关键词">
          <button class="btn btn-primary btn-sm" type="submit">筛选</button>
        </form>

        <?php if (!$members): ?>
          <div class="alert alert-info">未查询到符合条件的会员单位。</div>
        <?php else: ?>
          <div class="member-cards">
            <?php foreach ($members as $m): ?>
            <div class="member-card">
              <h3><?php echo e($m['name']); ?></h3>
              <div class="member-badges">
                <span class="badge-level"><?php echo e($m['level']); ?></span>
                <span class="badge-level" style="border-color:#BDE9F4;color:#0498BE;background:#EAF9FD"><?php echo e($m['credit_rating']); ?></span>
                <span class="badge-level" style="border-color:#BFE0FB;color:#0F5FA8;background:#F4FAFF"><?php echo e($m['district']); ?></span>
              </div>
              <dl>
                <dt>地址</dt><dd><?php echo e($m['address']); ?></dd>
                <dt>诊疗范围</dt><dd><?php echo e($m['business_scope']); ?></dd>
                <dt>入会时间</dt><dd><?php echo e($m['join_date']); ?></dd>
              </dl>
            </div>
            <?php endforeach; ?>
          </div>
          <?php echo pagination($total, $page, $perPage, $baseUrl); ?>
        <?php endif; ?>
      </div>
    </div>

    <aside>
      <div class="side-nav">
        <div class="side-nav-title">会员服务导航</div>
        <?php foreach (sub_categories(14) as $sub): ?>
          <?php
            $u = url('/category.php?slug=' . $sub['slug']);
            if ($sub['slug'] === 'join') $u = url('/join.php');
            if ($sub['slug'] === 'member_list') $u = url('/members.php');
          ?>
          <a href="<?php echo e($u); ?>" class="<?php echo $activeSlug === $sub['slug'] ? 'active' : ''; ?>"><?php echo e($sub['name']); ?></a>
        <?php endforeach; ?>
      </div>

      <div class="gov-card">
        <div class="card-head"><h2 class="card-title">信用等级说明</h2></div>
        <div class="card-body" style="font-size:12.5px;color:#555555;line-height:1.9">
          <p><strong>AAA级守信</strong>：评价90分及以上，自律管理规范。</p>
          <p><strong>AA级自律</strong>：评价80—89分，总体规范。</p>
          <p><strong>A级达标</strong>：评价70—79分，持续提升。</p>
          <p style="margin-top:8px"><a class="text-red" href="<?php echo e(url('/category.php?slug=credit')); ?>">查看评价办法 &gt;</a></p>
        </div>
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
