<?php
require_once __DIR__ . '/includes/functions.php';

$pageTitle = '自助服务大厅';
$pageDesc = '单位会员入会申请、行业违规线索反映与办理进度自助查询';
$pageKeywords = seo_join_keywords(['自助服务', '办事大厅', '入会申请', '办理进度查询', '违规线索反映'], site_default_keywords(), 8);
$activeSlug = 'service';
$breadcrumb = [['name' => '自助服务大厅']];

include __DIR__ . '/includes/header.php';

$type = isset($_POST['type']) ? $_POST['type'] : (isset($_GET['type']) ? $_GET['type'] : 'join');
if (!in_array($type, ['join', 'report'], true)) $type = 'join';
$no = strtoupper(trim(isset($_POST['no']) ? $_POST['no'] : (isset($_GET['no']) ? $_GET['no'] : '')));
$last4 = trim($_POST['last4'] ?? '');
$result = null;
$error = '';
$searched = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $no !== '') {
    $searched = true;
    $last4 = preg_replace('/\D/', '', $last4);
    if ($type === 'join') {
        if (!preg_match('/^JH-\d{8}-\d{4}$/', $no) || $last4 === '' || strlen($last4) !== 4) {
            $error = '请输入完整的申请编号（JH-YYYYMMDD-XXXX）及预留手机号后四位。';
        } else {
            $row = fetch_one('SELECT * FROM join_applications WHERE apply_no = ?', [$no]);
            $phoneDigits = preg_replace('/\D/', '', $row['contact_phone'] ?? '');
            if (!$row || substr($phoneDigits, -4) !== $last4) {
                $error = '未查询到匹配的入会申请记录，请核对申请编号与联系电话后四位。';
            } else {
                $result = [
                    'title' => $row['org_name'],
                    'subtitle' => '申请编号：' . $row['apply_no'] . ' · 所在区（市、县）：' . $row['district'],
                    'created_at' => $row['created_at'],
                    'status' => (int)$row['status'],
                    'status_text' => ['待审核', '审核通过', '已驳回'][(int)$row['status']],
                    'note' => $row['admin_note'] ?: ($row['status'] == 0 ? '秘书处正在核验申报材料，请留意电话通知。' : ''),
                    'handled_at' => $row['handled_at'],
                    'steps' => ['在线提交申请', '秘书处审核', '审核结果反馈'],
                ];
            }
        }
    } else {
        if (!preg_match('/^GYCY-\d{6}-\d{4}$/', $no)) {
            $error = '请输入完整的受理编号（GYCY-YYYYMM-XXXX）。';
        } else {
            $row = fetch_one('SELECT * FROM complaints WHERE case_no = ?', [$no]);
            $phoneDigits = preg_replace('/\D/', '', $row['reporter_phone'] ?? '');
            $needPhone = (int)($row['is_anonymous'] ?? 0) === 0 && $phoneDigits !== '';
            if (!$row || ($needPhone && ($last4 === '' || substr($phoneDigits, -4) !== $last4))) {
                $error = '未查询到匹配的线索办理记录，请核对受理编号' . ($needPhone ? '与联系电话后四位' : '') . '。';
            } else {
                $anonymous = (int)$row['is_anonymous'] === 1;
                $result = [
                    'title' => $anonymous ? '匿名反映线索' : $row['target_org'],
                    'subtitle' => '受理编号：' . $row['case_no'] . ($anonymous ? ' · 匿名反映' : ' · 问题类别：' . $row['category']),
                    'created_at' => $row['created_at'],
                    'status' => (int)$row['status'],
                    'status_text' => ['待受理', '核查中', '已办结'][(int)$row['status']],
                    'note' => $row['handle_result'] ?: ($row['status'] == 0 ? '线索已登记，秘书处将按程序开展核查。' : '协会正在核查处理中。'),
                    'handled_at' => $row['handled_at'],
                    'steps' => ['线索登记受理', '核查与调解', '办理结果反馈'],
                ];
            }
        }
    }
}
?>
<main class="page-main">
  <div class="container">
    <!-- 自助办事项目 -->
    <section class="self-service">
      <div class="self-service-head">
        <h2>网上办事 · 自助办理</h2>
        <p>依法依规在线申报、全程留痕、进度可查，协会秘书处按工作日受理办理</p>
      </div>
      <div class="self-service-grid">
        <article class="self-card red">
          <div class="self-card-head">
            <span class="self-icon"><svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/></svg></span>
            <div><h3>单位会员入会申请</h3><p>面向依法取得《动物诊疗许可证》的宠物诊疗机构</p></div>
          </div>
          <ul class="self-meta">
            <li><span>办理材料</span>单位基本信息、统一社会信用代码、法定代表人及联系人信息</li>
            <li><span>办理流程</span>在线填报 → 材料核验 → 理事会审议 → 入会登记</li>
            <li><span>办结时限</span>5 个工作日内完成初审并电话反馈</li>
          </ul>
          <div class="self-actions">
            <a class="btn btn-primary" href="<?php echo e(url('/join.php')); ?>">立即在线申报</a>
            <a class="btn btn-outline" href="<?php echo e(url('/download_file.php?id=2')); ?>">下载申请表</a>
          </div>
        </article>

        <article class="self-card blue">
          <div class="self-card-head">
            <span class="self-icon"><svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M12 8v5M12 16h.01"/></svg></span>
            <div><h3>行业违规线索反映</h3><p>受理违反自律公约、诊疗规范、明码标价等自律问题</p></div>
          </div>
          <ul class="self-meta">
            <li><span>受理范围</span>诊疗规范、收费公示、执业资质、医疗废物、服务争议等</li>
            <li><span>办理流程</span>在线登记 → 生成受理编号 → 核查调解 → 结果反馈</li>
            <li><span>隐私保障</span>支持匿名反映，反映人信息严格保密</li>
          </ul>
          <div class="self-actions">
            <a class="btn btn-blue" href="<?php echo e(url('/report.php')); ?>">在线反映线索</a>
            <a class="btn btn-outline" href="<?php echo e(url('/category.php?slug=convention')); ?>">查看自律公约</a>
          </div>
        </article>
      </div>
    </section>

    <!-- 进度查询 -->
    <section class="gov-card progress-panel" id="progress">
      <div class="card-head">
        <h2 class="card-title">办理进度自助查询 <small>PROGRESS</small></h2>
        <span class="card-more">凭受理编号实时查询办理状态</span>
      </div>
      <div class="progress-body">
        <div class="progress-tabs">
          <button type="button" class="card-tab <?php echo $type === 'join' ? 'active' : ''; ?>" data-ptype="join">入会申请进度</button>
          <button type="button" class="card-tab <?php echo $type === 'report' ? 'active' : ''; ?>" data-ptype="report">线索举报进度</button>
        </div>

        <form class="progress-form" method="post" action="<?php echo e(url('/service.php')); ?>#progress">
          <input type="hidden" name="type" id="queryType" value="<?php echo e($type); ?>">
          <div class="form-group">
            <label><?php echo $type === 'join' ? '申请编号' : '受理编号'; ?> <span class="req">*</span></label>
            <input class="form-control" name="no" id="queryNo" required value="<?php echo e($no); ?>" placeholder="<?php echo $type === 'join' ? '如 JH-20261227-0001' : '如 GYCY-202612-0001'; ?>">
          </div>
          <div class="form-group">
            <label>联系电话后四位 <span id="phoneTip"><?php echo $type === 'join' ? '*' : '（匿名反映可不填）'; ?></span></label>
            <input class="form-control" name="last4" maxlength="4" inputmode="numeric" <?php echo $type === 'join' ? 'required' : ''; ?> value="<?php echo e($last4); ?>" placeholder="请输入4位数字">
          </div>
          <div class="form-group progress-submit">
            <button class="btn btn-primary" type="submit">查询进度</button>
          </div>
        </form>
        <p class="progress-hint">编号在提交成功页面显示，请妥善保存；为保障信息安全，查询需核验预留联系方式。匿名线索凭受理编号即可查询办理状态。</p>

        <?php if ($error): ?>
          <div class="alert alert-error" style="margin-top:16px"><?php echo e($error); ?></div>
        <?php endif; ?>

        <?php if ($result): ?>
          <div class="progress-result">
            <div class="progress-result-head">
              <div>
                <h3><?php echo e($result['title']); ?></h3>
                <p><?php echo e($result['subtitle']); ?></p>
              </div>
              <span class="status-pill status-<?php echo $result['status']; ?>"><?php echo e($result['status_text']); ?></span>
            </div>
            <div class="timeline">
              <?php foreach ($result['steps'] as $i => $step):
                $active = $i <= $result['status'];
              ?>
                <div class="timeline-step <?php echo $active ? 'done' : ''; ?>">
                  <span class="timeline-dot"><?php echo $active ? '✓' : ($i + 1); ?></span>
                  <div><strong><?php echo e($step); ?></strong><small><?php echo $i === 0 ? format_date($result['created_at'], true) : ($active && $result['handled_at'] ? format_date($result['handled_at'], true) : '待办理'); ?></small></div>
                </div>
              <?php endforeach; ?>
            </div>
            <?php if ($result['note']): ?>
              <div class="progress-note"><strong>办理意见 / 处理结果：</strong><?php echo e($result['note']); ?></div>
            <?php endif; ?>
          </div>
        <?php elseif ($searched && !$error): ?>
          <div class="alert alert-info" style="margin-top:16px">未查询到相关记录。</div>
        <?php endif; ?>
      </div>
    </section>

    <div class="gov-card" style="margin-top:24px">
      <div class="card-head"><h2 class="card-title">办事须知</h2></div>
      <div class="card-body" style="font-size:13px;color:#555555;line-height:2">
        <p>一、本平台为行业协会自律服务窗口，在线申报与线索反映不收取任何费用，请勿向任何个人账户转账。</p>
        <p>二、涉嫌无证行医、使用假劣兽药、价格违法、重大动物疫情等违法违规行为，请同时向农业农村、市场监管等有关主管部门反映，协会自律核查不替代行政执法与司法程序。</p>
        <p>三、反映情况应客观真实，不得捏造事实、恶意诋毁他人；协会对反映人信息依法保密。</p>
        <p>四、办公咨询：<?php echo e(setting('office_phone')); ?>，自律监督热线：<?php echo e(setting('report_phone')); ?>，办公时间：<?php echo e(setting('office_hours')); ?>。</p>
      </div>
    </div>
  </div>
</main>
<script>
(function(){
  var tabs=document.querySelectorAll('[data-ptype]');
  var typeInput=document.getElementById('queryType');
  var noInput=document.getElementById('queryNo');
  var last4=document.querySelector('input[name="last4"]');
  var tip=document.getElementById('phoneTip');
  tabs.forEach(function(t){
    t.addEventListener('click',function(){
      var tp=t.getAttribute('data-ptype');
      tabs.forEach(function(x){x.classList.toggle('active',x===t);});
      typeInput.value=tp;
      noInput.placeholder=tp==='join'?'如 JH-20261227-0001':'如 GYCY-202612-0001';
      noInput.value='';
      last4.value='';
      last4.required=(tp==='join');
      tip.textContent=tp==='join'?'*':'（匿名反映可不填）';
      document.querySelector('.progress-form label').firstChild.textContent=tp==='join'?'申请编号 ':'受理编号 ';
    });
  });
})();
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
