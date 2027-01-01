<?php
require_once __DIR__ . '/layout.php';
admin_header('栏目管理', 'categories');

$action = $_GET['action'] ?? 'list';
$id = max(0, (int)($_GET['id'] ?? 0));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) redirect_with_msg(url('/backend/categories.php'), '会话已过期。', 'error');
    $do = $_POST['do'] ?? '';
    if ($do === 'delete') {
        $cid = (int)($_POST['id'] ?? 0);
        if (fetch_one('SELECT COUNT(*) AS n FROM articles WHERE category_id = ?', [$cid])['n'] > 0) {
            redirect_with_msg(url('/backend/categories.php'), '该栏目下仍有信息，请先迁移或删除信息后再删除栏目。', 'error');
        }
        q('DELETE FROM categories WHERE id = ?', [$cid]);
        q('DELETE FROM categories WHERE parent_id = ?', [$cid]);
        redirect_with_msg(url('/backend/categories.php'), '栏目已删除。');
    }
    if ($do === 'save') {
        $name = trim($_POST['name'] ?? '');
        $slug = preg_replace('/[^a-z0-9_]/', '', strtolower(trim($_POST['slug'] ?? '')));
        if ($name === '' || $slug === '') redirect_with_msg(url('/backend/categories.php?action=edit&id=' . $id), '栏目名称和标识不能为空。', 'error');
        $data = [
            'name' => $name,
            'slug' => $slug,
            'parent_id' => (int)($_POST['parent_id'] ?? 0),
            'sort_order' => (int)($_POST['sort_order'] ?? 0),
            'is_nav' => isset($_POST['is_nav']) ? 1 : 0,
            'description' => trim($_POST['description'] ?? ''),
            'keywords' => seo_clean_keywords($_POST['keywords'] ?? ''),
            'status' => (int)($_POST['status'] ?? 1),
        ];
        try {
            if ($id) {
                update_row('categories', $data, 'id = ?', [$id]);
                redirect_with_msg(url('/backend/categories.php'), '栏目已更新。');
            } else {
                insert_row('categories', $data);
                redirect_with_msg(url('/backend/categories.php'), '栏目已新增。');
            }
        } catch (PDOException $ex) {
            redirect_with_msg(url('/backend/categories.php?action=edit&id=' . $id), '栏目标识已存在，请更换。', 'error');
        }
    }
}

if ($action === 'edit') {
    $row = $id ? fetch_one('SELECT * FROM categories WHERE id = ?', [$id]) : null;
    $tops = fetch_all('SELECT * FROM categories WHERE parent_id = 0 ORDER BY sort_order ASC');
    $v = $row ?: ['name'=>'','slug'=>'','parent_id'=>0,'sort_order'=>0,'is_nav'=>1,'description'=>'','keywords'=>'','status'=>1];
    ?>
    <div class="admin-card">
      <div class="admin-card-head"><h2><?php echo $row ? '编辑栏目' : '新增栏目'; ?></h2><a class="card-more" href="<?php echo e(url('/backend/categories.php')); ?>">← 返回列表</a></div>
      <div class="admin-card-body">
        <form method="post">
          <input type="hidden" name="do" value="save"><input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
          <div class="form-grid">
            <div class="form-group"><label>栏目名称 <span class="req">*</span></label><input class="form-control" name="name" required value="<?php echo e($v['name']); ?>"></div>
            <div class="form-group"><label>栏目标识（英文/下划线） <span class="req">*</span></label><input class="form-control" name="slug" required value="<?php echo e($v['slug']); ?>"></div>
            <div class="form-group"><label>上级栏目</label><select class="form-control" name="parent_id"><option value="0">一级栏目</option>
              <?php foreach ($tops as $t): if ($row && (int)$t['id'] === $id) continue; ?>
                <option value="<?php echo (int)$t['id']; ?>" <?php echo (int)$v['parent_id'] === (int)$t['id'] ? 'selected' : ''; ?>><?php echo e($t['name']); ?></option>
              <?php endforeach; ?>
            </select></div>
            <div class="form-group"><label>排序值</label><input class="form-control" name="sort_order" type="number" value="<?php echo (int)$v['sort_order']; ?>"></div>
            <div class="form-group full"><label>栏目说明（页面 description）</label><input class="form-control" name="description" value="<?php echo e($v['description']); ?>"></div>
            <div class="form-group full"><label>SEO 关键词（页面 keywords）</label><input class="form-control" name="keywords" value="<?php echo e($v['keywords'] ?? ''); ?>" placeholder="如：通知公告,协会文件,行业通知"><span class="form-hint">多个关键词用逗号分隔；留空时自动用「栏目名 + 上级栏目 + 子栏目 + 全站默认关键词」生成。</span></div>
            <div class="form-group"><label style="display:flex;align-items:center;gap:8px;font-weight:400"><input type="checkbox" name="is_nav" value="1" <?php echo (int)$v['is_nav'] ? 'checked' : ''; ?>> 显示在主导航</label></div>
            <div class="form-group"><label>状态</label><select class="form-control" name="status"><option value="1" <?php echo (int)$v['status'] === 1 ? 'selected' : ''; ?>>启用</option><option value="0" <?php echo (int)$v['status'] === 0 ? 'selected' : ''; ?>>停用</option></select></div>
          </div>
          <div class="form-actions"><button class="btn btn-primary" type="submit">保存栏目</button><a class="btn btn-outline" href="<?php echo e(url('/backend/categories.php')); ?>">取消</a></div>
        </form>
      </div>
    </div>
    <?php admin_footer(); exit;
}

$rows = fetch_all('SELECT c.*, (SELECT COUNT(*) FROM articles a WHERE a.category_id = c.id) AS article_count FROM categories c ORDER BY c.parent_id, c.sort_order, c.id');
?>
<div class="admin-card">
  <div class="admin-card-head"><h2>栏目设置</h2><a class="btn btn-primary btn-sm" href="<?php echo e(url('/backend/categories.php?action=edit')); ?>">+ 新增栏目</a></div>
  <div class="admin-card-body">
    <table class="data-table">
      <thead><tr><th>ID</th><th>栏目名称</th><th>标识</th><th>上级</th><th>导航</th><th>信息数</th><th>排序</th><th>操作</th></tr></thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
        <tr>
          <td><?php echo (int)$r['id']; ?></td>
          <td><?php echo (int)$r['parent_id'] ? '└ ' : ''; ?><strong><?php echo e($r['name']); ?></strong></td>
          <td><?php echo e($r['slug']); ?></td>
          <td><?php echo (int)$r['parent_id'] ? e(category_by_id($r['parent_id'])['name'] ?? '') : '一级栏目'; ?></td>
          <td><?php echo (int)$r['is_nav'] ? '是' : '否'; ?></td>
          <td><?php echo (int)$r['article_count']; ?></td>
          <td><?php echo (int)$r['sort_order']; ?></td>
          <td>
            <a class="btn btn-outline btn-sm" href="<?php echo e(url('/backend/categories.php?action=edit&id=' . $r['id'])); ?>">编辑</a>
            <form method="post" style="display:inline" onsubmit="return confirm('确认删除该栏目？');"><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>"><input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>"><button class="btn btn-outline btn-sm text-red" type="submit">删除</button></form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php admin_footer(); ?>
