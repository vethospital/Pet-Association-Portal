<?php
require_once __DIR__ . '/layout.php';

$siteDefaults = seo_site_defaults();

// 独立 PHP 页面路径映射（与顶部导航、伪静态一致）
$catPath = function ($slug) {
    $map = [
        'join' => '/join.php',
        'member_list' => '/members.php',
        'council' => '/council.php',
        'download' => '/download.php',
        'contact' => '/contact.php',
    ];
    return url(isset($map[$slug]) ? $map[$slug] : '/category.php?slug=' . $slug);
};

// 页面清单：首页 → 栏目页（顶级 + 子级）→ 独立功能页
$allCats = fetch_all('SELECT * FROM categories WHERE slug <> ? ORDER BY sort_order ASC, id ASC', ['home']);
$catChildren = [];
$catTops = [];
foreach ($allCats as $c) {
    if ((int)$c['parent_id'] === 0) $catTops[] = $c;
    else $catChildren[(int)$c['parent_id']][] = $c;
}
$pageDefs = [];
$pageDefs['index'] = ['name' => '首页', 'path' => url('/'), 'type' => 'index'];
$addCat = function ($c) use (&$pageDefs, $catPath) {
    $pageDefs['cat-' . $c['slug']] = [
        'name' => $c['name'],
        'path' => $catPath($c['slug']),
        'type' => 'category',
        'cat' => $c,
    ];
};
foreach ($catTops as $top) {
    $addCat($top);
    if (!empty($catChildren[(int)$top['id']])) {
        foreach ($catChildren[(int)$top['id']] as $child) $addCat($child);
    }
}
foreach (seo_extra_pages() as $key => $ep) {
    $pageDefs['page-' . $key] = [
        'name' => $ep['name'],
        'path' => url('/' . $key . '.php'),
        'type' => 'page',
        'key' => $key,
    ];
}

$tab = isset($_GET['tab']) ? (string)$_GET['tab'] : 'index';
if (!isset($pageDefs[$tab])) $tab = 'index';

// POST 处理先于页面输出，保证跳转提示正常
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postTab = isset($_POST['tab']) ? (string)$_POST['tab'] : 'index';
    if (!verify_csrf()) redirect_with_msg(url('/backend/seo.php?tab=' . rawurlencode($postTab)), '会话已过期，请重试。', 'error');
    if (!isset($pageDefs[$postTab])) redirect_with_msg(url('/backend/seo.php'), '页面不存在。', 'error');
    $def = $pageDefs[$postTab];
    $desc = seo_clean_text($_POST['description'] ?? '', 200);
    $kw = seo_clean_keywords($_POST['keywords'] ?? '', 160);
    if ($def['type'] === 'index') {
        setting_save('site_description', $desc);
        setting_save('site_keywords', $kw);
    } elseif ($def['type'] === 'category') {
        q('UPDATE categories SET description = ?, keywords = ? WHERE id = ?', [$desc, $kw, (int)$def['cat']['id']]);
    } else {
        setting_save('seo_page_' . $def['key'] . '_description', $desc);
        setting_save('seo_page_' . $def['key'] . '_keywords', $kw);
    }
    redirect_with_msg(url('/backend/seo.php?tab=' . rawurlencode($postTab)), $def['name'] . ' SEO 已保存。');
}

admin_header('SEO 设置', 'seo');

// 当前页面的已填值与默认值（留空时前台实际使用默认值）
$def = $pageDefs[$tab];
$curDesc = '';
$curKw = '';
$defDesc = '';
$defKw = '';
$note = '';
if ($def['type'] === 'index') {
    $curDesc = (string)setting('site_description', '');
    $curKw = (string)setting('site_keywords', '');
    $defDesc = $siteDefaults['description'];
    $defKw = $siteDefaults['keywords'];
    $note = '首页默认描述与关键词，同时作为全站未单独设置页面的兜底值。';
} elseif ($def['type'] === 'category') {
    $c = $def['cat'];
    $curDesc = (string)$c['description'];
    $curKw = (string)$c['keywords'];
    $auto = seo_category_fallback($c);
    $defDesc = $auto['description'];
    $defKw = $auto['keywords'];
    $note = '留空时描述取上级栏目说明或站点标语，关键词由「栏目名 + 上级栏目 + 子栏目 + 全站默认关键词」拼接。';
} else {
    $curDesc = (string)setting('seo_page_' . $def['key'] . '_description', '');
    $curKw = (string)setting('seo_page_' . $def['key'] . '_keywords', '');
    $auto = seo_page_defaults($def['key']);
    $defDesc = $auto['description'];
    $defKw = $auto['keywords'];
    $note = '留空时使用页面默认描述与关键词（灰色提示）。';
}
?>
<div class="admin-card" style="margin-bottom:16px">
  <div class="admin-card-head">
    <h2>SEO 设置</h2>
    <span style="font-size:12px;color:#999">页面标题 / 描述 / 关键词</span>
  </div>
  <div class="admin-card-body" style="padding-bottom:0">
    <div class="alert alert-info" style="font-size:12.5px;line-height:1.8">
      为每个页面单独设置搜索关键词（keywords）与页面描述（description），保存后前台对应页面的 meta 标签实时生效。输入框留空时使用灰色提示的默认值。文章详情页自动读取文章标题、摘要与关键词生成，可在文章编辑页单独设置关键词。
    </div>
    <nav class="admin-tabs compact" aria-label="SEO 页面切换">
      <?php foreach ($pageDefs as $tk => $pd): ?>
      <a class="admin-tab<?php echo $tab === $tk ? ' active' : ''; ?>" href="<?php echo e(url('/backend/seo.php?tab=' . rawurlencode($tk))); ?>"><?php echo e($pd['name']); ?></a>
      <?php endforeach; ?>
    </nav>
  </div>
</div>

<div class="admin-card">
  <div class="admin-card-head">
    <h2><?php echo e($def['name']); ?> <span style="font-weight:400;font-size:12.5px;color:#999"><?php echo e($def['path']); ?></span></h2>
    <a class="btn btn-outline btn-sm" href="<?php echo e($def['path']); ?>" target="_blank" rel="noopener">查看页面 ↗</a>
  </div>
  <div class="admin-card-body">
    <form method="post">
      <input type="hidden" name="tab" value="<?php echo e($tab); ?>">
      <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
      <div class="form-grid">
        <div class="form-group full">
          <label for="seo_keywords">Keywords（页面关键词）</label>
          <input class="form-control" id="seo_keywords" name="keywords" value="<?php echo e($curKw); ?>" placeholder="<?php echo e($defKw); ?>">
          <span class="form-hint">多个关键词用英文逗号分隔，建议 4–8 个；留空使用灰色提示的默认关键词。</span>
        </div>
        <div class="form-group full">
          <label for="seo_description">Description（页面描述）</label>
          <textarea class="form-control" id="seo_description" name="description" style="min-height:90px" placeholder="<?php echo e($defDesc); ?>"><?php echo e($curDesc); ?></textarea>
          <span class="form-hint">当前 <?php echo mb_strlen($curDesc !== '' ? $curDesc : $defDesc, 'UTF-8'); ?> 字（<?php echo $curDesc !== '' ? '已填写' : '留空，使用默认值'; ?>），建议 80–160 字；<?php echo e($note); ?></span>
        </div>
      </div>
      <div class="form-actions"><button class="btn btn-primary" type="submit">保存设置</button></div>
    </form>
    <p class="form-hint" style="margin-top:14px;line-height:1.8">
      页面标题格式为「页面名称 - <?php echo e(setting('site_name')); ?>」，由系统自动生成。站长验证码、伪静态等系统参数在 <a href="<?php echo e(url('/backend/settings.php?tab=system')); ?>" style="color:#0F5FA8">协会信息设置 → 系统参数</a> 维护；robots.txt 在 <a href="<?php echo e(url('/backend/baidu_push.php?tab=sitemap')); ?>" style="color:#0F5FA8">百度推送 → Sitemap 地图</a> 维护。
    </p>
  </div>
</div>

<?php
// 社交分享（Open Graph）预览：与 includes/header.php 实际输出保持一致
$ogTitleMap = ['report' => '行业违规线索反映'];
if ($def['type'] === 'index') {
    $ogTitle = '首页';
    $ogPath = '/';
} elseif ($def['type'] === 'category') {
    $ogTitle = $def['cat']['name'];
    $slug = $def['cat']['slug'];
    $pretty = ['join' => '/join.html', 'member_list' => '/members.html', 'council' => '/council.html', 'download' => '/download.html', 'contact' => '/contact.html'];
    $ogPath = isset($pretty[$slug]) ? $pretty[$slug] : '/category/' . $slug . '.html';
} else {
    $ogTitle = isset($ogTitleMap[$def['key']]) ? $ogTitleMap[$def['key']] : $def['name'];
    $ogPath = '/' . $def['key'] . '.html';
}
$effDesc = $curDesc !== '' ? $curDesc : $defDesc;
$effDesc = seo_clean_text($effDesc, 150);
$ogUrl = site_origin() . $ogPath;
$ogImage = seo_default_share_image();
?>
<div class="admin-card" style="margin-top:16px">
  <div class="admin-card-head">
    <h2>社交分享（Open Graph）</h2>
    <span style="font-size:12px;color:#999">分享到微信、QQ、微博等平台时显示的卡片</span>
  </div>
  <div class="admin-card-body">
    <div class="og-share-wrap">
      <div class="og-share-card">
        <div class="og-share-thumb" style="background-image:url('<?php echo e($ogImage); ?>')"></div>
        <div class="og-share-body">
          <div class="og-share-site"><?php echo e(setting('site_name')); ?></div>
          <div class="og-share-title"><?php echo e($ogTitle); ?></div>
          <div class="og-share-desc"><?php echo e($effDesc); ?></div>
        </div>
      </div>
      <table class="og-tag-table">
        <tbody>
          <tr><th>og:site_name</th><td><?php echo e(setting('site_name')); ?></td></tr>
          <tr><th>og:locale</th><td>zh_CN</td></tr>
          <tr><th>og:type</th><td>website</td></tr>
          <tr><th>og:title</th><td><?php echo e($ogTitle); ?></td></tr>
          <tr><th>og:description</th><td><?php echo e($effDesc); ?></td></tr>
          <tr><th>og:url</th><td><code><?php echo e($ogUrl); ?></code></td></tr>
          <tr><th>og:image</th><td><code><?php echo e($ogImage); ?></code></td></tr>
          <tr><th>twitter:card</th><td>summary_large_image</td></tr>
        </tbody>
      </table>
    </div>
    <p class="form-hint" style="margin-top:12px;line-height:1.8">
      以上标签由 <code>includes/header.php</code> 自动输出：描述取本页 Description（留空用默认值），分享图默认使用 <code>assets/images/og-default.png</code>。文章详情页会额外输出 <code>article:published_time</code> 与 <code>article:section</code>，并优先取正文首张图片作为分享图。
    </p>
  </div>
</div>
<?php admin_footer(); ?>
