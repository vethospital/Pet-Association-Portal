<?php
require_once __DIR__ . '/auth.php';

function admin_header($title, $active = 'dashboard', $extraHead = '')
{
    admin_required();
    $menu = [
        '概览' => [
            ['dashboard', '工作台', url('/backend/index.php')],
        ],
        '内容管理' => [
            ['articles', '公文与信息', url('/backend/articles.php')],
            ['categories', '栏目管理', url('/backend/categories.php')],
            ['council', '理事会成员', url('/backend/council.php')],
            ['banners', '首页焦点', url('/backend/banners.php')],
            ['home_images', '首页图片', url('/backend/home_images.php')],
            ['links', '友情链接', url('/backend/links.php')],
            ['downloads', '资料下载', url('/backend/downloads.php')],
        ],
        '会员与服务' => [
            ['members', '会员单位', url('/backend/members.php')],
            ['join', '入会申请', url('/backend/join.php')],
            ['complaints', '投诉举报', url('/backend/complaints.php')],
            ['messages', '在线咨询', url('/backend/messages.php')],
        ],
        '系统' => [
            ['settings', '协会信息设置', url('/backend/settings.php')],
            ['seo', 'SEO 设置', url('/backend/seo.php')],
            ['baidu_push', '百度推送', url('/backend/baidu_push.php')],
            ['admins', '管理员账号', url('/backend/admins.php')],
        ],
    ];
    $flash = flash_message();
    ?>
<!DOCTYPE html>
<html lang="zh-CN" data-theme="<?php echo e(site_theme()); ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo e($title); ?> - 协会后台管理</title>
  <link rel="icon" href="<?php echo e(site_logo_url()); ?>">
  <link rel="stylesheet" href="<?php echo e(url('/assets/css/style.css')); ?>">
  <?php echo $extraHead; ?>
</head>
<body class="admin-body">
<div class="admin-layout">
  <aside class="admin-side">
    <div class="admin-side-brand">
      <img src="<?php echo e(site_logo_url()); ?>" alt="会徽">
      <strong>贵阳市宠物诊疗行业<br>自律协会 · 管理后台</strong>
    </div>
    <nav class="admin-side-nav">
      <?php foreach ($menu as $group => $items): ?>
        <div class="group-label"><?php echo e($group); ?></div>
        <?php foreach ($items as $it): ?>
          <a href="<?php echo e($it[2]); ?>" class="<?php echo $active === $it[0] ? 'active' : ''; ?>"><?php echo e($it[1]); ?></a>
        <?php endforeach; ?>
      <?php endforeach; ?>
    </nav>
  </aside>
  <div class="admin-main">
    <div class="admin-top">
      <strong><?php echo e($title); ?></strong>
      <div>
        <span style="font-size:12.5px;color:#666666;margin-right:10px">当前账号：<?php echo e(current_admin()['realname'] ?: current_admin()['username']); ?></span>
        <a href="<?php echo e(url('/index.php')); ?>" target="_blank">查看官网</a>
        <a href="<?php echo e(url('/backend/logout.php')); ?>">退出登录</a>
      </div>
    </div>
    <div class="admin-content">
      <?php if ($flash): echo admin_toast_html($flash['msg'], $flash['type'] === 'error' ? 'error' : 'success'); endif; ?>
<?php
}

function admin_footer()
{
    ?>
    </div>
  </div>
</div>
<script src="<?php echo e(url('/assets/js/main.js')); ?>"></script>
<script>
(function () {
  function dismiss(el, ms) {
    setTimeout(function () { el.classList.add('hide'); }, ms);
    setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, ms + 350);
  }
  var toasts = document.querySelectorAll('.admin-toast');
  for (var i = 0; i < toasts.length; i++) {
    dismiss(toasts[i], toasts[i].classList.contains('admin-toast-error') ? 5000 : 3000);
  }
})();
</script>
</body>
</html>
<?php
}
