<?php
require_once __DIR__ . '/auth.php';

if (!empty($_SESSION['admin_id'])) {
    header('Location: ' . url('/backend/index.php'));
    exit;
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $admin = fetch_one('SELECT * FROM admins WHERE username = ?', [$username]);
    if (!$admin || !password_verify($password, $admin['password_hash'])) {
        $error = '账号或密码不正确，请重新输入。';
    } elseif ((int)$admin['status'] !== 1) {
        $error = '该账号已被停用，请联系超级管理员。';
    } else {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int)$admin['id'];
        $_SESSION['admin_username'] = $admin['username'];
        q('UPDATE admins SET last_login = NOW() WHERE id = ?', [(int)$admin['id']]);
        $who = trim((string)($admin['realname'] ?? '')) !== '' ? $admin['realname'] : $admin['username'];
        $_SESSION['flash'] = ['msg' => '登录成功，欢迎回来，' . $who . '。', 'type' => 'success'];
        header('Location: ' . url('/backend/index.php'));
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN" data-theme="<?php echo e(site_theme()); ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>管理员登录 - <?php echo e(setting('site_name')); ?></title>
  <link rel="icon" href="<?php echo e(site_logo_url()); ?>">
  <link rel="stylesheet" href="<?php echo e(url('/assets/css/style.css')); ?>">
</head>
<body class="admin-body">
<div class="admin-login-wrap">
  <form class="admin-login-box" method="post" action="">
    <div class="brand">
      <img class="brand-logo" src="<?php echo e(site_logo_url()); ?>" alt="会徽">
      <div class="brand-title"><?php echo e(setting('site_name')); ?></div>
    </div>
    <h2>管理后台登录</h2>
    <?php if ($error): ?><?php echo admin_toast_html($error, 'error'); ?><?php endif; ?>
    <div class="form-group" style="margin-bottom:14px">
      <label>管理员账号</label>
      <input class="form-control" type="text" name="username" required autofocus placeholder="请输入账号" value="<?php echo e($_POST['username'] ?? ''); ?>">
    </div>
    <div class="form-group" style="margin-bottom:20px">
      <label>登录密码</label>
      <input class="form-control" type="password" name="password" required placeholder="请输入密码">
    </div>
    <button class="btn btn-primary" style="width:100%" type="submit">登 录</button>
    <p style="text-align:center;margin-top:16px;font-size:12px;color:#999999"><a href="<?php echo e(url('/index.php')); ?>">← 返回协会官网首页</a></p>
  </form>
</div>
<script>
(function () {
  var toasts = document.querySelectorAll('.admin-toast');
  for (var i = 0; i < toasts.length; i++) {
    (function (el) {
      setTimeout(function () { el.classList.add('hide'); }, 5000);
      setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 5350);
    })(toasts[i]);
  }
})();
</script>
</body>
</html>
