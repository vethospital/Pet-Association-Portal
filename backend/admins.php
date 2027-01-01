<?php
require_once __DIR__ . '/layout.php';
admin_header('管理员账号', 'admins');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) redirect_with_msg(url('/backend/admins.php'), '会话已过期。', 'error');
    $do = $_POST['do'] ?? '';
    if ($do === 'save') {
        $username = preg_replace('/[^A-Za-z0-9_]/', '', trim($_POST['username'] ?? ''));
        $realname = trim($_POST['realname'] ?? '');
        $password = $_POST['password'] ?? '';
        $id = (int)($_POST['id'] ?? 0);
        if ($username === '' || ($id === 0 && $password === '')) {
            redirect_with_msg(url('/backend/admins.php'), '账号与初始密码不能为空。', 'error');
        }
        try {
            if ($id) {
                $data = ['username' => $username, 'realname' => $realname, 'role' => $_POST['role'] ?? 'editor', 'status' => (int)($_POST['status'] ?? 1)];
                if ($password !== '') $data['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
                update_row('admins', $data, 'id = ?', [$id]);
            } else {
                insert_row('admins', [
                    'username' => $username,
                    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                    'realname' => $realname,
                    'role' => $_POST['role'] ?? 'editor',
                    'status' => (int)($_POST['status'] ?? 1),
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            }
            redirect_with_msg(url('/backend/admins.php'), '管理员账号已保存。');
        } catch (PDOException $ex) {
            redirect_with_msg(url('/backend/admins.php'), '登录账号已存在。', 'error');
        }
    }
    if ($do === 'delete') {
        $did = (int)($_POST['id'] ?? 0);
        if ($did === (int)$_SESSION['admin_id']) redirect_with_msg(url('/backend/admins.php'), '不能删除当前登录账号。', 'error');
        q('DELETE FROM admins WHERE id = ?', [$did]);
        redirect_with_msg(url('/backend/admins.php'), '账号已删除。');
    }
}
$rows = fetch_all('SELECT * FROM admins ORDER BY id ASC');
?>
<div class="admin-card">
  <div class="admin-card-head"><h2>管理员账号</h2></div>
  <div class="admin-card-body">
    <table class="data-table" style="margin-bottom:22px">
      <thead><tr><th>ID</th><th>登录账号</th><th>姓名</th><th>角色</th><th>最近登录</th><th>状态</th><th>操作</th></tr></thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
        <tr>
          <td><?php echo (int)$r['id']; ?></td>
          <td><?php echo e($r['username']); ?></td>
          <td><?php echo e($r['realname']); ?></td>
          <td><?php echo e($r['role']); ?></td>
          <td><?php echo e($r['last_login'] ? format_date($r['last_login'], true) : '未登录'); ?></td>
          <td><span class="status-pill status-<?php echo (int)$r['status']; ?>"><?php echo (int)$r['status'] ? '启用' : '停用'; ?></span></td>
          <td>
            <button class="btn btn-outline btn-sm" type="button" onclick="fillForm(<?php echo (int)$r['id']; ?>,'<?php echo e($r['username']); ?>','<?php echo e($r['realname']); ?>','<?php echo e($r['role']); ?>',<?php echo (int)$r['status']; ?>)">编辑</button>
            <form method="post" style="display:inline" onsubmit="return confirm('确认删除该账号？');"><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>"><input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>"><button class="btn btn-outline btn-sm text-red" type="submit">删除</button></form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <h3 style="font-size:15px;color:#0F5FA8;margin-bottom:12px" id="formTitle">新增 / 编辑管理员</h3>
    <form method="post" style="max-width:620px">
      <input type="hidden" name="do" value="save"><input type="hidden" name="id" id="aId" value="0">
      <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
      <div class="form-grid">
        <div class="form-group"><label>登录账号 <span class="req">*</span></label><input class="form-control" name="username" id="aUsername" required></div>
        <div class="form-group"><label>姓名</label><input class="form-control" name="realname" id="aRealname"></div>
        <div class="form-group"><label>密码（编辑时不填则保持不变）</label><input class="form-control" type="password" name="password" id="aPassword"></div>
        <div class="form-group"><label>角色</label><select class="form-control" name="role" id="aRole"><option value="superadmin">超级管理员</option><option value="admin">管理员</option><option value="editor">编辑</option></select></div>
        <div class="form-group"><label>状态</label><select class="form-control" name="status" id="aStatus"><option value="1">启用</option><option value="0">停用</option></select></div>
      </div>
      <div class="form-actions"><button class="btn btn-primary" type="submit">保存账号</button><button class="btn btn-outline" type="button" onclick="resetForm()">重置</button></div>
    </form>
  </div>
</div>
<script>
function fillForm(id,u,r,role,st){
  document.getElementById('aId').value=id;document.getElementById('aUsername').value=u;
  document.getElementById('aRealname').value=r;document.getElementById('aRole').value=role;
  document.getElementById('aStatus').value=st;document.getElementById('aPassword').value='';
  document.getElementById('formTitle').textContent='编辑管理员：'+u;
}
function resetForm(){document.getElementById('aId').value=0;document.getElementById('formTitle').textContent='新增 / 编辑管理员';document.getElementById('aUsername').value='';document.getElementById('aRealname').value='';document.getElementById('aPassword').value='';}
</script>
<?php admin_footer(); ?>
