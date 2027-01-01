<?php
require_once __DIR__ . '/layout.php';
admin_header('友情链接管理', 'links');

$action = $_GET['action'] ?? 'list';
$id = max(0, (int)($_GET['id'] ?? 0));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'delete') {
    if (verify_csrf()) {
        q('DELETE FROM friend_links WHERE id = ?', [(int)($_POST['id'] ?? 0)]);
        redirect_with_msg(url('/backend/links.php'), '友情链接已删除。');
    }
    redirect_with_msg(url('/backend/links.php'), '会话已过期。', 'error');
}

if ($action === 'edit') {
    $row = $id ? fetch_one('SELECT * FROM friend_links WHERE id = ?', [$id]) : null;
    $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'save') {
        if (!verify_csrf()) {
            $error = '会话已过期，请刷新后重新提交。';
        } else {
            $name = trim($_POST['name'] ?? '');
            $urlVal = trim($_POST['url'] ?? '');
            if ($name === '') $error = '链接名称不能为空。';
            elseif ($urlVal === '') $error = '链接地址不能为空。';
            elseif (!filter_var(preg_match('#^https?://#i', $urlVal) ? $urlVal : 'https://' . $urlVal, FILTER_VALIDATE_URL)) $error = '链接地址格式不正确，请填写完整网址（如 https://www.example.com）。';
            else {
                if (!preg_match('#^https?://#i', $urlVal)) $urlVal = 'https://' . $urlVal;
                $data = [
                    'name' => $name,
                    'url' => $urlVal,
                    'group_name' => trim($_POST['group_name'] ?? '') ?: '友情链接',
                    'sort_order' => (int)($_POST['sort_order'] ?? 0),
                    'status' => (int)($_POST['status'] ?? 1),
                ];
                if ($row) {
                    update_row('friend_links', $data, 'id = ?', [$id]);
                    redirect_with_msg(url('/backend/links.php'), '友情链接已更新。');
                } else {
                    $data['created_at'] = date('Y-m-d H:i:s');
                    insert_row('friend_links', $data);
                    redirect_with_msg(url('/backend/links.php'), '友情链接已添加。');
                }
            }
        }
    }
    $v = $row ?: ['name' => '', 'url' => '', 'group_name' => '友情链接', 'sort_order' => 0, 'status' => 1];
    $groups = fetch_all('SELECT DISTINCT group_name FROM friend_links ORDER BY group_name');
    ?>
    <div class="admin-card">
      <div class="admin-card-head"><h2><?php echo $row ? '编辑友情链接' : '新增友情链接'; ?></h2><a class="card-more" href="<?php echo e(url('/backend/links.php')); ?>">← 返回列表</a></div>
      <div class="admin-card-body">
        <?php if ($error): ?><?php echo admin_toast_html($error, 'error'); ?><?php endif; ?>
        <form method="post" action="">
          <input type="hidden" name="do" value="save"><input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
          <div class="form-grid">
            <div class="form-group"><label>链接名称 <span class="req">*</span></label><input class="form-control" name="name" required value="<?php echo e($v['name']); ?>" placeholder="如：贵阳市农业农村局"></div>
            <div class="form-group"><label>链接地址 <span class="req">*</span></label><input class="form-control" name="url" required value="<?php echo e($v['url']); ?>" placeholder="https://"><span class="form-hint">前台新窗口打开，未填协议时自动补全 https://</span></div>
            <div class="form-group"><label>所属分组</label><input class="form-control" name="group_name" list="linkGroups" value="<?php echo e($v['group_name']); ?>" placeholder="如：国家部委及行业组织"><span class="form-hint">同一分组的链接在页脚同一行展示，分组顺序按该组最小排序值</span></div>
            <div class="form-group"><label>排序值（同组内由小到大）</label><input class="form-control" name="sort_order" type="number" value="<?php echo (int)$v['sort_order']; ?>"></div>
            <div class="form-group"><label>状态</label><select class="form-control" name="status"><option value="1" <?php echo (int)$v['status'] === 1 ? 'selected' : ''; ?>>显示</option><option value="0" <?php echo (int)$v['status'] === 0 ? 'selected' : ''; ?>>隐藏</option></select></div>
          </div>
          <datalist id="linkGroups"><?php foreach ($groups as $g): ?><option value="<?php echo e($g['group_name']); ?>"></option><?php endforeach; ?></datalist>
          <div class="form-actions"><button class="btn btn-primary" type="submit">保存</button><a class="btn btn-outline" href="<?php echo e(url('/backend/links.php')); ?>">取消</a></div>
        </form>
      </div>
    </div>
    <?php admin_footer(); exit;
}

$kw = trim($_GET['kw'] ?? '');
$where = '1=1'; $params = [];
if ($kw !== '') { $where .= ' AND (name LIKE ? OR url LIKE ? OR group_name LIKE ?)'; $like = '%' . $kw . '%'; $params = [$like, $like, $like]; }
$rows = fetch_all("SELECT * FROM friend_links WHERE $where ORDER BY group_name ASC, sort_order ASC, id ASC", $params);
?>
<div class="admin-card">
  <div class="admin-card-head"><h2>友情链接列表（共 <?php echo count($rows); ?> 条）</h2><a class="btn btn-primary btn-sm" href="<?php echo e(url('/backend/links.php?action=edit')); ?>">+ 新增友情链接</a></div>
  <div class="admin-card-body">
    <div class="alert alert-info" style="font-size:12.5px">友情链接展示在官网每个页面页脚顶部，按「分组」成行排列，新窗口打开。建议只收录政府主管部门、行业组织和权威公共服务平台，并定期检查链接有效性。</div>
    <form class="admin-form-inline" style="margin-bottom:14px" method="get"><input class="form-control" style="width:240px" name="kw" value="<?php echo e($kw); ?>" placeholder="名称 / 网址 / 分组"><button class="btn btn-blue btn-sm">筛选</button></form>
    <table class="data-table">
      <thead><tr><th>ID</th><th>链接名称</th><th>链接地址</th><th>分组</th><th>排序</th><th>状态</th><th>操作</th></tr></thead>
      <tbody>
        <?php if (!$rows): ?><tr><td colspan="7" style="text-align:center;color:#999999">暂无友情链接</td></tr><?php endif; ?>
        <?php foreach ($rows as $r): ?>
        <tr>
          <td><?php echo (int)$r['id']; ?></td>
          <td><?php echo e($r['name']); ?></td>
          <td><a href="<?php echo e($r['url']); ?>" target="_blank" rel="noopener noreferrer" style="color:#0F5FA8"><?php echo e($r['url']); ?></a></td>
          <td><?php echo e($r['group_name']); ?></td>
          <td><?php echo (int)$r['sort_order']; ?></td>
          <td><span class="status-pill status-<?php echo (int)$r['status']; ?>"><?php echo (int)$r['status'] ? '显示中' : '已隐藏'; ?></span></td>
          <td>
            <a class="btn btn-outline btn-sm" href="<?php echo e(url('/backend/links.php?action=edit&id=' . $r['id'])); ?>">编辑</a>
            <form method="post" style="display:inline" onsubmit="return confirm('确认删除该友情链接？');"><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>"><input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>"><button class="btn btn-outline btn-sm text-red" type="submit">删除</button></form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php admin_footer(); ?>
