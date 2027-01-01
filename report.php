<?php
require_once __DIR__ . '/includes/functions.php';

$pageTitle = '行业违规线索反映';
$reportSeo = seo_for_page('report');
$pageDesc = $reportSeo['description'];
$pageKeywords = $reportSeo['keywords'];
$activeSlug = 'report';
$breadcrumb = [['name' => '行业自律', 'url' => url('/category.php?slug=discipline')], ['name' => '投诉举报']];

$errors = [];
$success = false;
$caseNo = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = '页面会话已过期，请刷新页面后重新提交。';
    } else {
        $anonymous = isset($_POST['is_anonymous']) ? 1 : 0;
        $data = [
            'case_no' => 'TEMP-' . date('YmdHis') . '-' . mt_rand(100, 999),
            'target_org' => trim($_POST['target_org'] ?? ''),
            'target_address' => trim($_POST['target_address'] ?? ''),
            'category' => trim($_POST['category'] ?? ''),
            'content' => trim($_POST['content'] ?? ''),
            'reporter_name' => $anonymous ? '' : trim($_POST['reporter_name'] ?? ''),
            'reporter_phone' => $anonymous ? '' : trim($_POST['reporter_phone'] ?? ''),
            'is_anonymous' => $anonymous,
            'status' => 0,
            'created_at' => date('Y-m-d H:i:s'),
        ];
        if ($data['category'] === '') $errors[] = '请选择问题类别。';
        if (mb_strlen($data['content'], 'UTF-8') < 15) $errors[] = '反映内容请不少于 15 个字，以便核查。';
        if (!$anonymous && $data['reporter_phone'] !== '' && !preg_match('/^[\d\s\-\+]{7,20}$/', $data['reporter_phone'])) {
            $errors[] = '联系电话格式不正确。';
        }
        if (!$errors) {
            $id = insert_row('complaints', $data);
            $caseNo = 'GYCY-' . date('Ym') . '-' . str_pad($id, 4, '0', STR_PAD_LEFT);
            update_row('complaints', ['case_no' => $caseNo], 'id = ?', [$id]);
            $success = true;
        }
    }
}

$categories = ['诊疗规范', '收费与明码标价', '执业资质', '医疗废物处置', '疫病防控', '服务态度', '虚假宣传', '其他自律问题'];
include __DIR__ . '/includes/header.php';
?>
<main class="page-main">
  <div class="container page-grid">
    <div class="content-panel">
      <div class="panel-head"><span>行业违规线索反映 / 投诉举报</span></div>
      <div class="panel-body">
        <?php if ($success): ?>
          <div class="alert alert-success">
            <strong>线索已登记！</strong> 受理编号：<strong><?php echo e($caseNo); ?></strong><br>
            协会秘书处将按《贵阳市宠物诊疗行业自律公约》开展核查，必要时组织专业委员会调解或移交有关主管部门。请妥善保存受理编号，可在自助服务大厅实时查询办理进展。
          </div>
          <a class="btn btn-primary" href="<?php echo e(url('/service.php?type=report&no=' . rawurlencode($caseNo))); ?>">查询办理进度</a>
          <a class="btn btn-outline" href="<?php echo e(url('/report.php')); ?>">继续反映其他线索</a>
          <a class="btn btn-outline" href="<?php echo e(url('/index.php')); ?>">返回首页</a>
        <?php else: ?>
          <?php if ($errors): ?>
            <div class="alert alert-error"><?php foreach ($errors as $err) echo '<div>' . e($err) . '</div>'; ?></div>
          <?php endif; ?>

          <div class="form-intro">
            <strong>受理范围：</strong>会员单位涉嫌违反行业自律公约、诊疗服务规范、明码标价、医疗废物处置及诚信经营等行业自律问题。<br>
            <strong>特别提示：</strong>如涉及无证行医、使用假劣兽药、重大动物疫情、价格违法等涉嫌违法行为，请同时向农业农村、市场监管等主管部门反映；协会行业自律核查不替代行政执法与司法程序。
          </div>

          <form method="post" action="<?php echo e(url('/report.php')); ?>" data-validate>
            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
            <div class="form-grid">
              <div class="form-group">
                <label>被反映机构名称 <span class="req">*</span></label>
                <input class="form-control" type="text" name="target_org" required maxlength="150" placeholder="请填写机构全称" value="<?php echo e($_POST['target_org'] ?? ''); ?>">
              </div>
              <div class="form-group">
                <label>问题类别 <span class="req">*</span></label>
                <select class="form-control" name="category" required>
                  <option value="">请选择</option>
                  <?php foreach ($categories as $c): ?>
                    <option value="<?php echo e($c); ?>" <?php echo (($_POST['category'] ?? '') === $c) ? 'selected' : ''; ?>><?php echo e($c); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group full">
                <label>机构地址</label>
                <input class="form-control" type="text" name="target_address" maxlength="255" placeholder="区（市、县）、街道及门牌号" value="<?php echo e($_POST['target_address'] ?? ''); ?>">
              </div>
              <div class="form-group full">
                <label>具体情况说明 <span class="req">*</span></label>
                <textarea class="form-control" name="content" required style="min-height:140px" placeholder="请客观描述时间、地点、具体情形及相关凭证情况，不少于15字"><?php echo e($_POST['content'] ?? ''); ?></textarea>
                <span class="form-hint">请勿上传或填写与事项无关的个人信息；内容应真实、客观。</span>
              </div>
              <div class="form-group">
                <label>反映人姓名</label>
                <input class="form-control" type="text" name="reporter_name" maxlength="50" value="<?php echo e($_POST['reporter_name'] ?? ''); ?>">
              </div>
              <div class="form-group">
                <label>联系电话</label>
                <input class="form-control" type="text" name="reporter_phone" maxlength="50" placeholder="便于核实与反馈" value="<?php echo e($_POST['reporter_phone'] ?? ''); ?>">
              </div>
              <div class="form-group full">
                <label style="display:flex;align-items:center;gap:8px;font-weight:400;cursor:pointer">
                  <input type="checkbox" name="is_anonymous" value="1" <?php echo isset($_POST['is_anonymous']) ? 'checked' : ''; ?>>
                  匿名反映（勾选后不登记姓名与联系电话）
                </label>
              </div>
            </div>
            <div class="form-actions">
              <button class="btn btn-primary" type="submit">提交线索</button>
              <button class="btn btn-outline" type="reset">重置</button>
              <span class="form-hint">协会对反映人信息予以保密，依规开展核查并反馈办理结果。</span>
            </div>
          </form>
        <?php endif; ?>
      </div>
    </div>

    <aside>
      <div class="side-nav">
        <div class="side-nav-title">行业自律导航</div>
        <?php foreach (sub_categories(9) as $sub): ?>
          <?php $u = $sub['slug'] === 'report' ? url('/report.php') : url('/category.php?slug=' . $sub['slug']); ?>
          <a href="<?php echo e($u); ?>" class="<?php echo $activeSlug === $sub['slug'] ? 'active' : ''; ?>"><?php echo e($sub['name']); ?></a>
        <?php endforeach; ?>
      </div>
      <div class="side-service">
        <h3>自律监督热线</h3>
        <p>如需电话咨询或反映情况，请在工作时间拨打：</p>
        <div class="hotline"><?php echo e(setting('report_phone')); ?></div>
        <p>办公时间：<?php echo e(setting('office_hours')); ?></p>
      </div>
      <div class="gov-card">
        <div class="card-head"><h2 class="card-title">办理说明</h2></div>
        <div class="card-body" style="font-size:12.5px;color:#555555;line-height:2">
          1. 秘书处登记并生成受理编号；<br>
          2. 开展核查、约谈或组织专业委员会调解；<br>
          3. 依自律公约提出整改要求或处理意见；<br>
          4. 涉嫌违法的移交有关主管部门。
        </div>
      </div>
    </aside>
  </div>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
