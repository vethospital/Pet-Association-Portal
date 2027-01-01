<?php
require_once __DIR__ . '/layout.php';
admin_header('在线咨询留言', 'messages');

$id = max(0, (int)($_GET['id'] ?? $_POST['id'] ?? 0));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) redirect_with_msg(url('/backend/messages.php'), '会话已过期。', 'error');
    $do = $_POST['do'] ?? '';
    if ($do === 'delete') {
        q('DELETE FROM messages WHERE id = ?', [(int)($_POST['id'] ?? 0)]);
        redirect_with_msg(url('/backend/messages.php'), '留言已删除。');
    }
    if ($do === 'reply') {
        $reply = trim($_POST['reply'] ?? '');
        update_row('messages', [
            'reply' => $reply,
            'status' => $reply !== '' ? 1 : 0,
            'replied_at' => date('Y-m-d H:i:s'),
        ], 'id = ?', [$id]);
        redirect_with_msg(url('/backend/messages.php'), '回复已保存。');
    }
}
$rows = fetch_all('SELECT * FROM messages ORDER BY status ASC, id DESC');
?>
<div class="admin-card">
  <div class="admin-card-head"><h2>在线咨询留言（共 <?php echo count($rows); ?> 条）</h2></div>
  <div class="admin-card-body">
    <table class="data-table">
      <thead><tr><th>ID</th><th>咨询人</th><th>联系方式</th><th>咨询内容</th><th>提交时间</th><th>状态</th><th>操作</th></tr></thead>
      <tbody>
        <?php if (!$rows): ?><tr><td colspan="7" style="text-align:center;color:#999999">暂无留言</td></tr><?php endif; ?>
        <?php foreach ($rows as $r): ?>
        <tr>
          <td><?php echo (int)$r['id']; ?></td>
          <td><?php echo e($r['name']); ?><?php if ($r['org_name']): ?><br><span style="font-size:11.5px;color:#999999"><?php echo e($r['org_name']); ?></span><?php endif; ?></td>
          <td><?php echo e($r['phone']); ?><br><?php echo e($r['email']); ?></td>
          <td style="max-width:300px">
            <?php echo e(truncate_text($r['content'], 80)); ?>
            <?php if ($r['reply']): ?><div style="margin-top:6px;font-size:12px;color:#0498BE">回复：<?php echo e($r['reply']); ?></div><?php endif; ?>
          </td>
          <td><?php echo e(format_date($r['created_at'], true)); ?></td>
          <td><span class="status-pill status-<?php echo (int)$r['status']; ?>"><?php echo (int)$r['status'] ? '已回复' : '待回复'; ?></span></td>
          <td>
            <button class="btn btn-blue btn-sm" type="button" onclick="openReply(<?php echo (int)$r['id']; ?>)">回复</button>
            <form method="post" style="display:inline" onsubmit="return confirm('确认删除该留言？');"><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>"><input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>"><button class="btn btn-outline btn-sm text-red" type="submit">删除</button></form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div id="rModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:100;align-items:center;justify-content:center;padding:20px">
  <div style="background:#fff;width:100%;max-width:460px;padding:24px;box-shadow:0 10px 40px rgba(0,0,0,.25);border-top:3px solid #1F8CEB">
    <h3 style="font-size:16px;color:#0F5FA8;margin-bottom:16px">回复留言</h3>
    <form method="post" action="">
      <input type="hidden" name="do" value="reply"><input type="hidden" name="id" id="rId" value="0">
      <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
      <div class="form-group"><label>回复内容</label><textarea class="form-control" name="reply" style="min-height:120px" placeholder="填写回复内容"></textarea></div>
      <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:14px"><button class="btn btn-primary btn-sm" type="submit">保存回复</button><button class="btn btn-outline btn-sm" type="button" onclick="document.getElementById('rModal').style.display='none'">取消</button></div>
    </form>
  </div>
</div>
<script>function openReply(id){document.getElementById('rId').value=id;document.getElementById('rModal').style.display='flex';}</script>
<?php admin_footer(); ?>
