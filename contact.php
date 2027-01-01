<?php
require_once __DIR__ . '/includes/functions.php';

$pageTitle = '联系我们';
$contactSeo = seo_for_category('contact');
$pageDesc = $contactSeo['description'];
$pageKeywords = $contactSeo['keywords'];
$activeSlug = 'contact';
$breadcrumb = [['name' => '联系我们']];

$errors = [];
$success = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = '页面会话已过期，请刷新页面后重新提交。';
    } else {
        $data = [
            'name' => trim($_POST['name'] ?? ''),
            'phone' => trim($_POST['phone'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'org_name' => trim($_POST['org_name'] ?? ''),
            'content' => trim($_POST['content'] ?? ''),
            'created_at' => date('Y-m-d H:i:s'),
        ];
        if ($data['name'] === '') $errors[] = '请填写您的姓名。';
        if (mb_strlen($data['content'], 'UTF-8') < 10) $errors[] = '咨询内容请不少于 10 个字。';
        if ($data['phone'] !== '' && !preg_match('/^[\d\s\-\+]{7,20}$/', $data['phone'])) $errors[] = '联系电话格式不正确。';
        if ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors[] = '电子邮箱格式不正确。';
        if (!$errors) {
            insert_row('messages', $data);
            $success = true;
        }
    }
}
include __DIR__ . '/includes/header.php';
?>
<main class="page-main">
  <div class="container page-grid">
    <div class="content-panel">
      <div class="panel-head"><span>联系方式与在线咨询</span></div>
      <div class="panel-body">
        <div class="contact-grid">
          <div class="contact-box">
            <h3>协会办公信息</h3>
            <p><strong>办公地址：</strong><?php echo e(setting('office_address')); ?></p>
            <p><strong>联系电话：</strong><?php echo e(setting('office_phone')); ?></p>
            <p><strong>传　　真：</strong><?php echo e(setting('office_fax')); ?></p>
            <p><strong>电子邮箱：</strong><?php echo e(setting('office_email')); ?></p>
          </div>
          <div class="contact-box">
            <h3>办事与监督</h3>
            <p><strong>办公时间：</strong><?php echo e(setting('office_hours')); ?></p>
            <p><strong>自律监督热线：</strong><?php echo e(setting('report_phone')); ?></p>
            <p><strong>指导关系：</strong><?php echo e(setting('supervisor')); ?></p>
            <p><strong>成立时间：</strong><?php echo e(setting('established')); ?></p>
          </div>
        </div>

        <div class="map-placeholder">
          <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
          <strong><?php echo e(setting('site_name')); ?>秘书处</strong>
          <span><?php echo e(setting('office_address')); ?></span>
        </div>

        <h3 style="font-size:17px;color:#0F5FA8;margin:28px 0 14px;padding-left:12px;border-left:4px solid #1F8CEB">在线咨询留言</h3>
        <?php if ($success): ?>
          <div class="alert alert-success">留言已提交，协会秘书处将尽快通过电话或邮件与您联系。咨询类问题一般于 3 个工作日内回复。</div>
          <a class="btn btn-outline" href="<?php echo e(url('/contact.php')); ?>">继续留言</a>
        <?php else: ?>
          <?php if ($errors): ?><div class="alert alert-error"><?php foreach ($errors as $err) echo '<div>' . e($err) . '</div>'; ?></div><?php endif; ?>
          <form method="post" action="<?php echo e(url('/contact.php')); ?>" data-validate>
            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
            <div class="form-grid">
              <div class="form-group">
                <label>姓名 <span class="req">*</span></label>
                <input class="form-control" type="text" name="name" required maxlength="50" value="<?php echo e($_POST['name'] ?? ''); ?>">
              </div>
              <div class="form-group">
                <label>联系电话</label>
                <input class="form-control" type="text" name="phone" maxlength="50" value="<?php echo e($_POST['phone'] ?? ''); ?>">
              </div>
              <div class="form-group">
                <label>电子邮箱</label>
                <input class="form-control" type="email" name="email" maxlength="100" value="<?php echo e($_POST['email'] ?? ''); ?>">
              </div>
              <div class="form-group">
                <label>所在单位</label>
                <input class="form-control" type="text" name="org_name" maxlength="150" value="<?php echo e($_POST['org_name'] ?? ''); ?>">
              </div>
              <div class="form-group full">
                <label>咨询内容 <span class="req">*</span></label>
                <textarea class="form-control" name="content" required placeholder="请简要说明需咨询或办理的事项"><?php echo e($_POST['content'] ?? ''); ?></textarea>
              </div>
            </div>
            <div class="form-actions">
              <button class="btn btn-primary" type="submit">提交留言</button>
              <button class="btn btn-outline" type="reset">重置</button>
            </div>
          </form>
        <?php endif; ?>
      </div>
    </div>

    <aside>
      <div class="side-nav">
        <div class="side-nav-title">快速办事</div>
        <a href="<?php echo e(url('/join.php')); ?>">单位会员入会申请</a>
        <a href="<?php echo e(url('/report.php')); ?>">行业违规线索反映</a>
        <a href="<?php echo e(url('/download.php')); ?>">资料与表格下载</a>
        <a href="<?php echo e(url('/members.php')); ?>">会员单位名录</a>
        <a href="<?php echo e(url('/category.php?slug=charter')); ?>">协会章程</a>
        <a href="<?php echo e(url('/category.php?slug=convention')); ?>">自律公约</a>
      </div>
      <div class="side-service">
        <h3>监督服务热线</h3>
        <div class="hotline"><?php echo e(setting('report_phone')); ?></div>
        <p><?php echo e(setting('office_hours')); ?></p>
      </div>
    </aside>
  </div>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
