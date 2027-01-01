<?php
require_once __DIR__ . '/includes/functions.php';

$pageTitle = '入会申请';
$joinSeo = seo_for_category('join');
$pageDesc = $joinSeo['description'];
$pageKeywords = $joinSeo['keywords'];
$activeSlug = 'join';
$breadcrumb = [['name' => '会员服务', 'url' => url('/category.php?slug=member')], ['name' => '入会申请']];

$errors = [];
$success = false;
$appliedId = 0;
$applyNo = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = '页面会话已过期，请刷新页面后重新提交。';
    } else {
        $data = [
            'org_name' => trim($_POST['org_name'] ?? ''),
            'credit_code' => trim($_POST['credit_code'] ?? ''),
            'org_type' => trim($_POST['org_type'] ?? ''),
            'district' => trim($_POST['district'] ?? ''),
            'address' => trim($_POST['address'] ?? ''),
            'legal_person' => trim($_POST['legal_person'] ?? ''),
            'contact_name' => trim($_POST['contact_name'] ?? ''),
            'contact_phone' => trim($_POST['contact_phone'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'business_scope' => trim($_POST['business_scope'] ?? ''),
            'remark' => trim($_POST['remark'] ?? ''),
            'created_at' => date('Y-m-d H:i:s'),
        ];
        $required = ['org_name', 'credit_code', 'org_type', 'district', 'address', 'legal_person', 'contact_name', 'contact_phone'];
        foreach ($required as $f) {
            if ($data[$f] === '') {
                $errors[] = '请填写所有带 * 的必填项。';
                break;
            }
        }
        if ($data['contact_phone'] !== '' && !preg_match('/^[\d\s\-\+]{7,20}$/', $data['contact_phone'])) {
            $errors[] = '联系电话格式不正确。';
        }
        if ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = '电子邮箱格式不正确。';
        }
        if (!$errors) {
            $appliedId = insert_row('join_applications', $data);
            $applyNo = 'JH-' . date('Ymd') . '-' . str_pad($appliedId, 4, '0', STR_PAD_LEFT);
            update_row('join_applications', ['apply_no' => $applyNo], 'id = ?', [$appliedId]);
            $success = true;
        }
    }
}

$districts = ['南明区','云岩区','观山湖区','花溪区','白云区','乌当区','清镇市','修文县','开阳县','息烽县'];
$latestNotices = category_articles('notice', 5);
include __DIR__ . '/includes/header.php';
?>
<main class="page-main">
  <div class="container page-grid">
    <div class="content-panel">
      <div class="panel-head"><span>单位会员入会申请</span></div>
      <div class="panel-body">
        <?php if ($success): ?>
          <div class="alert alert-success">
            <strong>申请已提交！</strong> 申请编号：<strong><?php echo e($applyNo); ?></strong><br>
            协会秘书处将在 5 个工作日内对申请材料进行初审，并通过预留电话与您联系。请妥善保存申请编号，可在自助服务大厅查询办理进度。
          </div>
          <a class="btn btn-primary" href="<?php echo e(url('/service.php?type=join&no=' . rawurlencode($applyNo))); ?>">查询办理进度</a>
          <a class="btn btn-outline" href="<?php echo e(url('/join.php')); ?>">继续填报其他申请</a>
          <a class="btn btn-outline" href="<?php echo e(url('/index.php')); ?>">返回首页</a>
        <?php else: ?>
          <?php if ($errors): ?>
            <div class="alert alert-error"><?php foreach ($errors as $err) echo '<div>' . e($err) . '</div>'; ?></div>
          <?php endif; ?>

          <div class="form-intro">
            <strong>入会条件：</strong>依法在贵阳市登记注册并取得《动物诊疗许可证》的宠物诊疗机构，承认协会章程、愿意履行《贵阳市宠物诊疗行业自律公约》，均可申请成为单位会员。<br>
            可先下载<a class="text-red" href="<?php echo e(url('/download_file.php?id=2')); ?>">《入会申请表》</a>准备材料，再在线填报；纸质材料可送交协会秘书处。
          </div>

          <form method="post" action="<?php echo e(url('/join.php')); ?>" data-validate>
            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
            <div class="form-grid">
              <div class="form-group full">
                <label>申请单位全称 <span class="req">*</span></label>
                <input class="form-control" type="text" name="org_name" required maxlength="150" placeholder="请填写与营业执照、动物诊疗许可证一致的名称" value="<?php echo e($_POST['org_name'] ?? ''); ?>">
              </div>
              <div class="form-group">
                <label>统一社会信用代码 <span class="req">*</span></label>
                <input class="form-control" type="text" name="credit_code" required maxlength="30" placeholder="18位统一社会信用代码" value="<?php echo e($_POST['credit_code'] ?? ''); ?>">
              </div>
              <div class="form-group">
                <label>机构类型 <span class="req">*</span></label>
                <select class="form-control" name="org_type" required>
                  <option value="">请选择</option>
                  <?php foreach (['宠物医院', '动物诊疗中心', '宠物诊所', '动物诊疗所', '相关企事业单位'] as $t): ?>
                    <option value="<?php echo e($t); ?>" <?php echo (($_POST['org_type'] ?? '') === $t) ? 'selected' : ''; ?>><?php echo e($t); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group">
                <label>所在区（市、县） <span class="req">*</span></label>
                <select class="form-control" name="district" required>
                  <option value="">请选择</option>
                  <?php foreach ($districts as $d): ?>
                    <option value="<?php echo e($d); ?>" <?php echo (($_POST['district'] ?? '') === $d) ? 'selected' : ''; ?>><?php echo e($d); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group">
                <label>法定代表人 <span class="req">*</span></label>
                <input class="form-control" type="text" name="legal_person" required maxlength="50" value="<?php echo e($_POST['legal_person'] ?? ''); ?>">
              </div>
              <div class="form-group full">
                <label>详细地址 <span class="req">*</span></label>
                <input class="form-control" type="text" name="address" required maxlength="255" placeholder="街道、门牌号等完整地址" value="<?php echo e($_POST['address'] ?? ''); ?>">
              </div>
              <div class="form-group">
                <label>联系人 <span class="req">*</span></label>
                <input class="form-control" type="text" name="contact_name" required maxlength="50" value="<?php echo e($_POST['contact_name'] ?? ''); ?>">
              </div>
              <div class="form-group">
                <label>联系电话 <span class="req">*</span></label>
                <input class="form-control" type="text" name="contact_phone" required maxlength="50" placeholder="手机或座机" value="<?php echo e($_POST['contact_phone'] ?? ''); ?>">
              </div>
              <div class="form-group">
                <label>电子邮箱</label>
                <input class="form-control" type="email" name="email" maxlength="100" value="<?php echo e($_POST['email'] ?? ''); ?>">
              </div>
              <div class="form-group">
                <label>诊疗范围</label>
                <input class="form-control" type="text" name="business_scope" maxlength="255" placeholder="如：动物诊疗、免疫接种、外科手术" value="<?php echo e($_POST['business_scope'] ?? ''); ?>">
              </div>
              <div class="form-group full">
                <label>补充说明</label>
                <textarea class="form-control" name="remark" placeholder="可填写执业兽医人数、申请意向、需咨询事项等"><?php echo e($_POST['remark'] ?? ''); ?></textarea>
              </div>
            </div>
            <div class="form-actions">
              <button class="btn btn-primary" type="submit">提交入会申请</button>
              <button class="btn btn-outline" type="reset">重置表单</button>
              <span class="form-hint">带 * 为必填项，提交即表示同意遵守协会章程与自律公约。</span>
            </div>
          </form>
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
        <div class="card-head"><h2 class="card-title">办理流程</h2></div>
        <div class="card-body" style="font-size:12.5px;color:#555555;line-height:2">
          1. 在线填报申请信息或提交纸质申请表；<br>
          2. 秘书处核验《动物诊疗许可证》等材料；<br>
          3. 理事会审议并公示拟入会名单；<br>
          4. 办理入会登记、领取会员证书。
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
