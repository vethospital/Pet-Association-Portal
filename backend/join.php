<?php
require_once __DIR__ . '/layout.php';
admin_header('入会申请审核', 'join');

$id = max(0, (int)($_GET['id'] ?? $_POST['id'] ?? 0));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        redirect_with_msg(url('/backend/join.php'), '会话已过期，请刷新重试。', 'error');
    }
    $do = $_POST['do'] ?? '';
    if ($do === 'delete') {
        q('DELETE FROM join_applications WHERE id = ?', [(int)($_POST['id'] ?? 0)]);
        redirect_with_msg(url('/backend/join.php'), '申请记录已删除。');
    }
    if ($do === 'handle') {
        $status = (int)($_POST['status'] ?? 0);
        $note = trim($_POST['admin_note'] ?? '');
        $addMember = isset($_POST['add_member']) && $status === 1;
        $app = fetch_one('SELECT * FROM join_applications WHERE id = ?', [$id]);
        if (!$app) redirect_with_msg(url('/backend/join.php'), '申请不存在。', 'error');
        update_row('join_applications', [
            'status' => $status,
            'admin_note' => $note,
            'handled_at' => date('Y-m-d H:i:s'),
        ], 'id = ?', [$id]);
        if ($addMember && (int)$app['status'] !== 1) {
            insert_row('members', [
                'name' => $app['org_name'],
                'level' => '会员单位',
                'credit_code' => $app['credit_code'],
                'district' => $app['district'],
                'address' => $app['address'],
                'legal_person' => $app['legal_person'],
                'contact_name' => $app['contact_name'],
                'contact_phone' => $app['contact_phone'],
                'business_scope' => $app['business_scope'],
                'credit_rating' => 'A级达标',
                'join_date' => date('Y-m-d'),
                'status' => 1,
                'sort_order' => 99,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }
        redirect_with_msg(url('/backend/join.php'), '审核结果已保存。' . ($addMember ? '已同步收录至会员单位名录。' : ''));
    }
}

$statusFilter = isset($_GET['status']) ? (int)$_GET['status'] : -1;
$where = '1=1'; $params = [];
if ($statusFilter >= 0) { $where .= ' AND status = ?'; $params[] = $statusFilter; }
$rows = fetch_all("SELECT * FROM join_applications WHERE $where ORDER BY status ASC, id DESC", $params);
$counts = [
    '待审核' => (int)fetch_one('SELECT COUNT(*) AS n FROM join_applications WHERE status = 0')['n'],
    '已通过' => (int)fetch_one('SELECT COUNT(*) AS n FROM join_applications WHERE status = 1')['n'],
    '已驳回' => (int)fetch_one('SELECT COUNT(*) AS n FROM join_applications WHERE status = 2')['n'],
];
?>
<div class="admin-card">
  <div class="admin-card-head"><h2>入会申请审核</h2></div>
  <div class="admin-card-body">
    <div class="member-toolbar">
      <a href="<?php echo e(url('/backend/join.php')); ?>" class="<?php echo $statusFilter === -1 ? 'active' : ''; ?>">全部</a>
      <a href="<?php echo e(url('/backend/join.php?status=0')); ?>" class="<?php echo $statusFilter === 0 ? 'active' : ''; ?>">待审核（<?php echo $counts['待审核']; ?>）</a>
      <a href="<?php echo e(url('/backend/join.php?status=1')); ?>" class="<?php echo $statusFilter === 1 ? 'active' : ''; ?>">已通过（<?php echo $counts['已通过']; ?>）</a>
      <a href="<?php echo e(url('/backend/join.php?status=2')); ?>" class="<?php echo $statusFilter === 2 ? 'active' : ''; ?>">已驳回（<?php echo $counts['已驳回']; ?>）</a>
    </div>
    <table class="data-table">
      <thead><tr><th>ID</th><th>申请单位</th><th>区县 / 联系人</th><th>联系电话</th><th>提交时间</th><th>状态</th><th>操作</th></tr></thead>
      <tbody>
        <?php if (!$rows): ?><tr><td colspan="7" style="text-align:center;color:#999999">暂无申请记录</td></tr><?php endif; ?>
        <?php foreach ($rows as $r): ?>
        <tr>
          <td><?php echo (int)$r['id']; ?></td>
          <td>
            <a href="#" onclick="showDetail(<?php echo (int)$r['id']; ?>)"><?php echo e($r['org_name']); ?></a>
            <div id="detail-<?php echo (int)$r['id']; ?>" style="display:none;margin-top:6px;font-size:12px;color:#666666;line-height:1.8">
              信用代码：<?php echo e($r['credit_code']); ?><br>机构类型：<?php echo e($r['org_type']); ?><br>
              地址：<?php echo e($r['address']); ?><br>法定代表人：<?php echo e($r['legal_person']); ?><br>
              诊疗范围：<?php echo e($r['business_scope']); ?><br>说明：<?php echo e($r['remark']); ?><br>
              邮箱：<?php echo e($r['email']); ?><br>审核意见：<?php echo e($r['admin_note']); ?>
            </div>
          </td>
          <td><?php echo e($r['district']); ?> / <?php echo e($r['contact_name']); ?></td>
          <td><?php echo e($r['contact_phone']); ?></td>
          <td><?php echo e(format_date($r['created_at'], true)); ?></td>
          <td><span class="status-pill status-<?php echo (int)$r['status']; ?>"><?php echo ['待审核','已通过','已驳回'][(int)$r['status']]; ?></span></td>
          <td>
            <button class="btn btn-blue btn-sm" type="button" onclick="openHandle(<?php echo (int)$r['id']; ?>,<?php echo (int)$r['status']; ?>)">审核</button>
            <form method="post" style="display:inline" onsubmit="return confirm('确认删除该申请？');"><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>"><input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>"><button class="btn btn-outline btn-sm text-red" type="submit">删除</button></form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- 审核弹窗 -->
<div id="handleModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:100;align-items:center;justify-content:center;padding:20px">
  <div style="background:#fff;width:100%;max-width:460px;padding:24px;box-shadow:0 10px 40px rgba(0,0,0,.25);border-top:3px solid #1F8CEB">
    <h3 style="font-size:16px;color:#0F5FA8;margin-bottom:16px">入会申请审核</h3>
    <form method="post" action="">
      <input type="hidden" name="do" value="handle">
      <input type="hidden" name="id" id="handleId" value="0">
      <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
      <div class="form-group" style="margin-bottom:14px"><label>审核结果</label>
        <select class="form-control" name="status" id="handleStatus">
          <option value="1">审核通过</option><option value="2">驳回申请</option><option value="0">退回待审核</option>
        </select>
      </div>
      <div class="form-group" style="margin-bottom:14px"><label>审核意见</label><textarea class="form-control" name="admin_note" style="min-height:80px" placeholder="填写审核说明"></textarea></div>
      <div class="form-group" style="margin-bottom:14px"><label style="display:flex;align-items:center;gap:8px;font-weight:400"><input type="checkbox" name="add_member" value="1" id="addMember"> 通过时同步收录为会员单位</label></div>
      <div style="display:flex;gap:10px;justify-content:flex-end"><button class="btn btn-primary btn-sm" type="submit">保存审核</button><button class="btn btn-outline btn-sm" type="button" onclick="closeHandle()">取消</button></div>
    </form>
  </div>
</div>
<script>
function showDetail(id){var d=document.getElementById('detail-'+id);d.style.display=d.style.display==='none'?'block':'none';}
function openHandle(id,status){document.getElementById('handleId').value=id;document.getElementById('handleStatus').value=status;document.getElementById('handleModal').style.display='flex';}
function closeHandle(){document.getElementById('handleModal').style.display='none';}
</script>
<?php admin_footer(); ?>
