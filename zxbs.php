<?php
require_once __DIR__ . '/includes/functions.php';

$pageTitle = '在线办事';
$activeSlug = 'service';
$breadcrumb = [['name' => '在线办事']];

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
    <!-- 在线办事 -->
		<div class="mainbox container clearFix" style="padding:0px;">
		<iframe id="data_list" name="data_list" frameborder="0" width="1200" scrolling="no" src="https://zwfw.guizhou.gov.cn/eptemp.aspx?t=Znzw.bgt_Html.bgt_html.bgt_bmqjd&istest=1&ocode=009400254&areacode=520100"  style="overflow: hidden; min-height:1350px;"></iframe>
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
