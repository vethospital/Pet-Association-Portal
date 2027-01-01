<?php
require_once __DIR__ . '/layout.php';
admin_header('投诉举报与线索办理', 'complaints');

$id = max(0, (int)($_GET['id'] ?? $_POST['id'] ?? 0));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) redirect_with_msg(url('/backend/complaints.php'), '会话已过期。', 'error');
    $do = $_POST['do'] ?? '';
    if ($do === 'delete') {
        q('DELETE FROM complaints WHERE id = ?', [(int)($_POST['id'] ?? 0)]);
        redirect_with_msg(url('/backend/complaints.php'), '线索记录已删除。');
    }
    if ($do === 'handle') {
        $status = (int)($_POST['status'] ?? 0);
        update_row('complaints', [
            'status' => $status,
            'handle_result' => trim($_POST['handle_result'] ?? ''),
            'handled_at' => date('Y-m-d H:i:s'),
        ], 'id = ?', [$id]);
        redirect_with_msg(url('/backend/complaints.php'), '办理状态已更新。');
    }
}

$statusFilter = isset($_GET['status']) ? (int)$_GET['status'] : -1;
$where = '1=1'; $params = [];
if ($statusFilter >= 0) { $where .= ' AND status = ?'; $params[] = $statusFilter; }
$rows = fetch_all("SELECT * FROM complaints WHERE $where ORDER BY status ASC, id DESC", $params);
$counts = [
    '待受理' => (int)fetch_one('SELECT COUNT(*) AS n FROM complaints WHERE status = 0')['n'],
    '核查中' => (int)fetch_one('SELECT COUNT(*) AS n FROM complaints WHERE status = 1')['n'],
    '已办结' => (int)fetch_one('SELECT COUNT(*) AS n FROM complaints WHERE status = 2')['n'],
];
?>
<div class="admin-card">
  <div class="admin-card-head"><h2>投诉举报与行业线索</h2></div>
  <div class="admin-card-body">
    <div class="member-toolbar">
      <a href="<?php echo e(url('/backend/complaints.php')); ?>" class="<?php echo $statusFilter === -1 ? 'active' : ''; ?>">全部</a>
      <a href="<?php echo e(url('/backend/complaints.php?status=0')); ?>" class="<?php echo $statusFilter === 0 ? 'active' : ''; ?>">待受理（<?php echo $counts['待受理']; ?>）</a>
      <a href="<?php echo e(url('/backend/complaints.php?status=1')); ?>" class="<?php echo $statusFilter === 1 ? 'active' : ''; ?>">核查中（<?php echo $counts['核查中']; ?>）</a>
      <a href="<?php echo e(url('/backend/complaints.php?status=2')); ?>" class="<?php echo $statusFilter === 2 ? 'active' : ''; ?>">已办结（<?php echo $counts['已办结']; ?>）</a>
    </div>
    <table class="data-table">
      <thead><tr><th>受理编号</th><th>被反映单位 / 类别</th><th>反映内容</th><th>反映人</th><th>提交时间</th><th>状态</th><th>操作</th></tr></thead>
      <tbody>
        <?php if (!$rows): ?><tr><td colspan="7" style="text-align:center;color:#999999">暂无线索记录</td></tr><?php endif; ?>
        <?php foreach ($rows as $r): ?>
        <tr>
          <td><strong><?php echo e($r['case_no']); ?></strong></td>
          <td><?php echo e($r['target_org']); ?><br><span style="font-size:11.5px;color:#999999"><?php echo e($r['category']); ?> · <?php echo e($r['target_address']); ?></span></td>
          <td style="max-width:320px">
            <?php echo e(truncate_text($r['content'], 90)); ?>
            <div id="c-detail-<?php echo (int)$r['id']; ?>" style="display:none;margin-top:6px;font-size:12px;color:#666666;line-height:1.8"><strong>完整内容：</strong><?php echo e($r['content']); ?><br><strong>处理结果：</strong><?php echo e($r['handle_result'] ?: '暂无'); ?></div>
            <a href="#" style="font-size:12px" onclick="toggleC(<?php echo (int)$r['id']; ?>)">展开/收起</a>
          </td>
          <td><?php echo $r['is_anonymous'] ? '匿名' : e($r['reporter_name'] . ' ' . $r['reporter_phone']); ?></td>
          <td><?php echo e(format_date($r['created_at'], true)); ?></td>
          <td><span class="status-pill status-<?php echo (int)$r['status']; ?>"><?php echo ['待受理','核查中','已办结'][(int)$r['status']]; ?></span></td>
          <td>
            <button class="btn btn-blue btn-sm" type="button" onclick="openC(<?php echo (int)$r['id']; ?>,<?php echo (int)$r['status']; ?>)">办理</button>
            <form method="post" style="display:inline" onsubmit="return confirm('确认删除该线索？');"><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>"><input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>"><button class="btn btn-outline btn-sm text-red" type="submit">删除</button></form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div id="cModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:100;align-items:center;justify-content:center;padding:20px">
  <div style="background:#fff;width:100%;max-width:460px;padding:24px;box-shadow:0 10px 40px rgba(0,0,0,.25);border-top:3px solid #1F8CEB">
    <h3 style="font-size:16px;color:#0F5FA8;margin-bottom:16px">线索办理</h3>
    <form method="post" action="">
      <input type="hidden" name="do" value="handle"><input type="hidden" name="id" id="cId" value="0">
      <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
      <div class="form-group" style="margin-bottom:14px"><label>办理状态</label><select class="form-control" name="status" id="cStatus">
        <option value="0">待受理</option><option value="1">核查中</option><option value="2">已办结</option>
      </select></div>
      <div class="form-group" style="margin-bottom:14px"><label>核查与处理结果</label><textarea class="form-control" name="handle_result" style="min-height:110px" placeholder="填写核查情况、整改要求或移交说明"></textarea></div>
      <div style="display:flex;gap:10px;justify-content:flex-end"><button class="btn btn-primary btn-sm" type="submit">保存</button><button class="btn btn-outline btn-sm" type="button" onclick="closeC()">取消</button></div>
    </form>
  </div>
</div>
<script>
function toggleC(id){var el=document.getElementById('c-detail-'+id);el.style.display=el.style.display==='none'?'block':'none';}
function openC(id,st){document.getElementById('cId').value=id;document.getElementById('cStatus').value=st;document.getElementById('cModal').style.display='flex';}
function closeC(){document.getElementById('cModal').style.display='none';}
</script>
<?php admin_footer(); ?>
