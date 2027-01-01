<?php
require_once __DIR__ . '/layout.php';
admin_header('资料下载管理', 'downloads');

$action = $_GET['action'] ?? 'list';
$id = max(0, (int)($_GET['id'] ?? 0));
$uploadDir = SITE_ROOT . '/uploads/files';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'delete') {
    if (verify_csrf()) {
        q('DELETE FROM downloads WHERE id = ?', [(int)($_POST['id'] ?? 0)]);
        redirect_with_msg(url('/backend/downloads.php'), '资料已删除。');
    }
    redirect_with_msg(url('/backend/downloads.php'), '会话已过期。', 'error');
}

if ($action === 'edit') {
    $row = $id ? fetch_one('SELECT * FROM downloads WHERE id = ?', [$id]) : null;
    $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'save') {
        if (!verify_csrf()) $error = '会话已过期，请刷新重试。';
        else {
            $title = trim($_POST['title'] ?? '');
            $fileName = $row ? $row['file_name'] : '';
            if (isset($_FILES['upload']) && $_FILES['upload']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['upload']['name'], PATHINFO_EXTENSION));
                $allow = ['doc', 'docx', 'pdf', 'xls', 'xlsx', 'zip', 'txt'];
                if (!in_array($ext, $allow, true)) $error = '仅支持 doc/docx/pdf/xls/xlsx/zip/txt 格式文件。';
                elseif ($_FILES['upload']['size'] > 10 * 1024 * 1024) $error = '文件大小不能超过 10MB。';
                else {
                    $fileName = date('YmdHis') . '_' . preg_replace('/[^A-Za-z0-9_.-]/', '', $_FILES['upload']['name']);
                    move_uploaded_file($_FILES['upload']['tmp_name'], $uploadDir . '/' . $fileName);
                }
            }
            if (!$error && $title === '') $error = '资料标题不能为空。';
            if (!$error && $fileName === '') $error = '请上传附件文件。';
            if (!$error) {
                $data = [
                    'title' => $title,
                    'category' => trim($_POST['category'] ?? '协会文件'),
                    'file_name' => $fileName,
                    'file_size' => trim($_POST['file_size'] ?? '') ?: (is_file($uploadDir . '/' . $fileName) ? round(filesize($uploadDir . '/' . $fileName) / 1024) . ' KB' : ''),
                    'description' => trim($_POST['description'] ?? ''),
                    'sort_order' => (int)($_POST['sort_order'] ?? 0),
                    'status' => (int)($_POST['status'] ?? 1),
                ];
                if ($row) {
                    update_row('downloads', $data, 'id = ?', [$id]);
                    $savedId = $id;
                    $msg = '资料已更新。';
                } else {
                    $data['created_at'] = date('Y-m-d H:i:s');
                    $savedId = insert_row('downloads', $data);
                    $msg = '资料已发布。';
                }
                if ((int)$data['status'] === 1) {
                    $pushRes = baidu_push_page('/download_file.php?id=' . $savedId);
                    if ($pushRes && !empty($pushRes['ok'])) $msg .= ' ' . $pushRes['message'] . '。';
                }
                redirect_with_msg(url('/backend/downloads.php'), $msg);
            }
        }
    }
    $v = $row ?: ['title'=>'','category'=>'协会文件','file_name'=>'','file_size'=>'','description'=>'','sort_order'=>0,'status'=>1];
    ?>
    <div class="admin-card">
      <div class="admin-card-head"><h2><?php echo $row ? '编辑资料' : '新增下载资料'; ?></h2><a class="card-more" href="<?php echo e(url('/backend/downloads.php')); ?>">← 返回列表</a></div>
      <div class="admin-card-body">
        <?php if ($error): ?><?php echo admin_toast_html($error, 'error'); ?><?php endif; ?>
        <form method="post" enctype="multipart/form-data">
          <input type="hidden" name="do" value="save"><input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
          <div class="form-grid">
            <div class="form-group full"><label>资料标题 <span class="req">*</span></label><input class="form-control" name="title" required value="<?php echo e($v['title']); ?>"></div>
            <div class="form-group"><label>资料分类</label><input class="form-control" name="category" value="<?php echo e($v['category']); ?>"></div>
            <div class="form-group"><label>排序值</label><input class="form-control" name="sort_order" type="number" value="<?php echo (int)$v['sort_order']; ?>"></div>
            <div class="form-group full"><label>附件文件 <?php echo $row ? '' : '<span class="req">*</span>'; ?></label>
              <input class="form-control" type="file" name="upload" accept=".doc,.docx,.pdf,.xls,.xlsx,.zip,.txt">
              <?php if ($row): ?><span class="form-hint">当前文件：<?php echo e($row['file_name']); ?>（不重新上传则保留原文件）</span><?php endif; ?>
            </div>
            <div class="form-group"><label>文件大小标注</label><input class="form-control" name="file_size" value="<?php echo e($v['file_size']); ?>" placeholder="如：约 12 KB"></div>
            <div class="form-group"><label>状态</label><select class="form-control" name="status"><option value="1" <?php echo (int)$v['status'] === 1 ? 'selected' : ''; ?>>发布</option><option value="0" <?php echo (int)$v['status'] === 0 ? 'selected' : ''; ?>>下线</option></select></div>
            <div class="form-group full"><label>资料说明</label><textarea class="form-control" name="description" style="min-height:70px"><?php echo e($v['description']); ?></textarea></div>
          </div>
          <div class="form-actions"><button class="btn btn-primary" type="submit">保存资料</button><a class="btn btn-outline" href="<?php echo e(url('/backend/downloads.php')); ?>">取消</a></div>
        </form>
      </div>
    </div>
    <?php admin_footer(); exit;
}

$rows = fetch_all('SELECT * FROM downloads ORDER BY sort_order ASC, id ASC');
?>
<div class="admin-card">
  <div class="admin-card-head"><h2>资料下载列表（共 <?php echo count($rows); ?> 份）</h2><a class="btn btn-primary btn-sm" href="<?php echo e(url('/backend/downloads.php?action=edit')); ?>">+ 上传新资料</a></div>
  <div class="admin-card-body">
    <table class="data-table">
      <thead><tr><th>ID</th><th>资料名称</th><th>分类</th><th>文件</th><th>下载次数</th><th>状态</th><th>操作</th></tr></thead>
      <tbody>
        <?php if (!$rows): ?><tr><td colspan="7" style="text-align:center;color:#999999">暂无资料</td></tr><?php endif; ?>
        <?php foreach ($rows as $r): ?>
        <tr>
          <td><?php echo (int)$r['id']; ?></td>
          <td><?php echo e($r['title']); ?></td>
          <td><?php echo e($r['category']); ?></td>
          <td><a href="<?php echo e(url('/download_file.php?id=' . $r['id'])); ?>" target="_blank"><?php echo e($r['file_name']); ?></a> <span style="color:#999999;font-size:11.5px"><?php echo e($r['file_size']); ?></span></td>
          <td><?php echo (int)$r['downloads']; ?></td>
          <td><span class="status-pill status-<?php echo (int)$r['status']; ?>"><?php echo (int)$r['status'] ? '已发布' : '已下线'; ?></span></td>
          <td>
            <a class="btn btn-outline btn-sm" href="<?php echo e(url('/backend/downloads.php?action=edit&id=' . $r['id'])); ?>">编辑</a>
            <form method="post" style="display:inline" onsubmit="return confirm('确认删除该资料？');"><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>"><input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>"><button class="btn btn-outline btn-sm text-red" type="submit">删除</button></form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php admin_footer(); ?>
