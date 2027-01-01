<?php
require_once __DIR__ . '/layout.php';

$action = $_GET['action'] ?? 'list';
$id = max(0, (int)($_GET['id'] ?? 0));
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) redirect_with_msg(url('/backend/banners.php'), '会话已过期。', 'error');
    $do = $_POST['do'] ?? '';
    if ($do === 'delete') {
        $del = fetch_one('SELECT * FROM banners WHERE id = ?', [(int)($_POST['id'] ?? 0)]);
        q('DELETE FROM banners WHERE id = ?', [(int)($_POST['id'] ?? 0)]);
        if ($del && strpos((string)$del['image'], 'uploads/banners/') === 0) {
            $still = fetch_one('SELECT COUNT(*) AS n FROM banners WHERE image = ?', [$del['image']]);
            if ((int)$still['n'] === 0) {
                $file = SITE_ROOT . '/' . $del['image'];
                if (is_file($file)) @unlink($file);
            }
        }
        redirect_with_msg(url('/backend/banners.php'), '焦点内容已删除。');
    }
    if ($do === 'save') {
        $data = [
            'title' => trim($_POST['title'] ?? ''),
            'subtitle' => trim($_POST['subtitle'] ?? ''),
            'link_url' => trim($_POST['link_url'] ?? ''),
            'sort_order' => (int)($_POST['sort_order'] ?? 0),
            'status' => (int)($_POST['status'] ?? 1),
        ];
        $row = $id ? fetch_one('SELECT * FROM banners WHERE id = ?', [$id]) : null;
        $image = $row ? (string)$row['image'] : '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $allow = ['jpg' => IMAGETYPE_JPEG, 'jpeg' => IMAGETYPE_JPEG, 'png' => IMAGETYPE_PNG, 'webp' => IMAGETYPE_WEBP, 'gif' => IMAGETYPE_GIF, 'svg' => 'svg'];
            $info = @getimagesize($_FILES['image']['tmp_name']);
            $imgDir = SITE_ROOT . '/uploads/banners';
            if ($ext === 'svg') {
                $svg = (string)@file_get_contents($_FILES['image']['tmp_name']);
                $valid = $svg !== '' && stripos($svg, '<svg') !== false && !preg_match('~<script|onload\s*=|javascript:~i', $svg);
                if (!$valid) $error = 'SVG 图片内容不合法，请更换文件。';
            } elseif (!isset($allow[$ext]) || !$info || $info[2] !== $allow[$ext]) {
                $error = '图片仅支持 JPG / PNG / WEBP / GIF / SVG 格式。';
            }
            if ($error === '' && $_FILES['image']['size'] > 5 * 1024 * 1024) {
                $error = '图片大小不能超过 5MB。';
            } elseif ($error === '' && !is_dir($imgDir) && !@mkdir($imgDir, 0755, true)) {
                $error = '图片目录创建失败，请检查 uploads 目录权限。';
            } elseif ($error === '') {
                $fn = 'banner_' . date('YmdHis') . '_' . mt_rand(1000, 9999) . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
                if (@move_uploaded_file($_FILES['image']['tmp_name'], $imgDir . '/' . $fn)) {
                    $old = $image;
                    $image = 'uploads/banners/' . $fn;
                    if ($old !== '' && strpos($old, 'uploads/banners/') === 0) {
                        $still = fetch_one('SELECT COUNT(*) AS n FROM banners WHERE image = ? AND id <> ?', [$old, $id]);
                        if ((int)$still['n'] === 0 && is_file(SITE_ROOT . '/' . $old)) @unlink(SITE_ROOT . '/' . $old);
                    }
                } else {
                    $error = '图片上传失败，请检查 uploads/banners 目录权限。';
                }
            }
        } elseif (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $error = '图片上传失败（错误码 ' . (int)$_FILES['image']['error'] . '），请重试。';
        }
        if ($error === '' && $image === '') $error = '请上传焦点图片。';
        if ($error !== '') {
            if ($id) {
                // 保存失败时回显表单并提示错误
                $v = array_merge($row ?: [], $data, ['image' => $image]);
                $action = 'edit';
            }
        } else {
            $data['image'] = $image;
            if ($id) { update_row('banners', $data, 'id = ?', [$id]); redirect_with_msg(url('/backend/banners.php'), '焦点内容已更新。'); }
            else { insert_row('banners', $data); redirect_with_msg(url('/backend/banners.php'), '焦点内容已添加。'); }
        }
    }
}

if ($action === 'edit') {
    if (!isset($v)) $v = $id ? fetch_one('SELECT * FROM banners WHERE id = ?', [$id]) : ['title'=>'','subtitle'=>'','image'=>'','link_url'=>'','sort_order'=>1,'status'=>1];
    admin_header($id ? '编辑焦点内容' : '新增焦点内容', 'banners');
    ?>
    <div class="admin-card">
      <div class="admin-card-head"><h2><?php echo $id ? '编辑焦点内容' : '新增焦点内容'; ?></h2><a class="card-more" href="<?php echo e(url('/backend/banners.php')); ?>">← 返回列表</a></div>
      <div class="admin-card-body">
        <?php if ($error): ?><?php echo admin_toast_html($error, 'error'); ?><?php endif; ?>
        <form method="post" action="" enctype="multipart/form-data">
          <input type="hidden" name="do" value="save"><input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
          <div class="form-grid">
            <div class="form-group full"><label>焦点图片 <?php echo $id ? '' : '<span class="req">*</span>'; ?></label>
              <?php if (!empty($v['image'])): ?>
              <div style="margin-bottom:8px;padding:8px;border:1px solid #E5E5E5;border-radius:6px;background:#FAFAFA">
                <img src="<?php echo e(banner_image_url($v['image'])); ?>" alt="" style="display:block;width:100%;max-width:520px;border-radius:4px">
              </div>
              <?php endif; ?>
              <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif,image/svg+xml" <?php echo $id ? '' : 'required'; ?>>
              <span class="form-hint"><?php echo $id ? '不选择新文件则保留当前图片；' : ''; ?>支持 JPG / PNG / WEBP / GIF / SVG，不超过 5MB。建议尺寸 1600×400（约 4:1），文字位于左侧，主体景物尽量放在画面中部偏右，前台自动裁切铺满。</span>
            </div>
            <div class="form-group full"><label>主标题 <span class="req">*</span></label><input class="form-control" name="title" required value="<?php echo e($v['title']); ?>"></div>
            <div class="form-group full"><label>副标题</label><textarea class="form-control" name="subtitle" style="min-height:70px"><?php echo e($v['subtitle']); ?></textarea></div>
            <div class="form-group"><label>跳转链接（站内相对路径）</label><input class="form-control" name="link_url" value="<?php echo e($v['link_url']); ?>" placeholder="如 article.php?id=5"></div>
            <div class="form-group"><label>排序值</label><input class="form-control" name="sort_order" type="number" value="<?php echo (int)$v['sort_order']; ?>"></div>
            <div class="form-group"><label>状态</label><select class="form-control" name="status"><option value="1" <?php echo (int)$v['status'] === 1 ? 'selected' : ''; ?>>启用</option><option value="0" <?php echo (int)$v['status'] === 0 ? 'selected' : ''; ?>>停用</option></select></div>
          </div>
          <div class="form-actions"><button class="btn btn-primary" type="submit">保存</button><a class="btn btn-outline" href="<?php echo e(url('/backend/banners.php')); ?>">取消</a></div>
        </form>
      </div>
    </div>
    <?php admin_footer(); exit;
}
$rows = fetch_all('SELECT * FROM banners ORDER BY sort_order ASC, id ASC');
admin_header('首页焦点管理', 'banners');
?>
<div class="admin-card">
  <div class="admin-card-head"><h2>首页焦点轮播</h2><a class="btn btn-primary btn-sm" href="<?php echo e(url('/backend/banners.php?action=edit')); ?>">+ 新增焦点</a></div>
  <div class="admin-card-body">
    <table class="data-table">
      <thead><tr><th>ID</th><th>图片</th><th>主标题</th><th>副标题</th><th>跳转链接</th><th>排序</th><th>状态</th><th>操作</th></tr></thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
        <tr>
          <td><?php echo (int)$r['id']; ?></td>
          <td><?php if (!empty($r['image'])): ?><img src="<?php echo e(banner_image_url($r['image'])); ?>" alt="" style="display:block;width:120px;height:30px;object-fit:cover;border-radius:3px;border:1px solid #E5E5E5"><?php endif; ?></td>
          <td><strong><?php echo e($r['title']); ?></strong></td>
          <td><?php echo e(truncate_text($r['subtitle'], 60)); ?></td>
          <td><?php echo e($r['link_url']); ?></td>
          <td><?php echo (int)$r['sort_order']; ?></td>
          <td><span class="status-pill status-<?php echo (int)$r['status']; ?>"><?php echo (int)$r['status'] ? '启用' : '停用'; ?></span></td>
          <td>
            <a class="btn btn-outline btn-sm" href="<?php echo e(url('/backend/banners.php?action=edit&id=' . $r['id'])); ?>">编辑</a>
            <form method="post" style="display:inline" onsubmit="return confirm('确认删除？');"><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>"><input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>"><button class="btn btn-outline btn-sm text-red" type="submit">删除</button></form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php admin_footer(); ?>
