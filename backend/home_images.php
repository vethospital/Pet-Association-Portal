<?php
require_once __DIR__ . '/layout.php';

$action = $_GET['action'] ?? 'list';
$id = max(0, (int)($_GET['id'] ?? 0));
$slotLabels = home_image_slots();
$error = '';
$row = null;

// 列表页删除（先处理再输出页面，保证跳转正常）
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'delete') {
    if (verify_csrf()) {
        $del = fetch_one('SELECT * FROM home_images WHERE id = ?', [(int)($_POST['id'] ?? 0)]);
        q('DELETE FROM home_images WHERE id = ?', [(int)($_POST['id'] ?? 0)]);
        if ($del && strpos((string)$del['image'], 'uploads/home/') === 0) {
            $still = fetch_one('SELECT COUNT(*) AS n FROM home_images WHERE image = ?', [$del['image']]);
            if ((int)$still['n'] === 0) {
                $file = SITE_ROOT . '/' . $del['image'];
                if (is_file($file)) @unlink($file);
            }
        }
        redirect_with_msg(url('/backend/home_images.php'), '首页图片已删除。');
    }
    redirect_with_msg(url('/backend/home_images.php'), '会话已过期。', 'error');
}

if ($action === 'edit') {
    $row = $id ? fetch_one('SELECT * FROM home_images WHERE id = ?', [$id]) : null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'save') {
        if (!verify_csrf()) {
            $error = '会话已过期，请刷新后重新提交。';
        } else {
            $title = trim($_POST['title'] ?? '');
            $link = trim($_POST['link_url'] ?? '');
            $slot = trim($_POST['slot'] ?? 'a');
            if (!isset($slotLabels[$slot])) $slot = 'a';
            if (mb_strlen($title, 'utf-8') > 150) $error = '图片说明不能超过 150 个字。';
            if ($error === '' && $link !== '' && (preg_match('~\s~', $link) || preg_match('~^(javascript|data|vbscript):~i', $link))) {
                $error = '跳转链接格式不正确，请填写 http(s):// 开头的网址或站内路径。';
            }
            $image = $row ? (string)$row['image'] : '';
            if ($error === '') {
                if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                    $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
                    $allow = ['jpg' => IMAGETYPE_JPEG, 'jpeg' => IMAGETYPE_JPEG, 'png' => IMAGETYPE_PNG, 'webp' => IMAGETYPE_WEBP, 'gif' => IMAGETYPE_GIF];
                    $info = @getimagesize($_FILES['image']['tmp_name']);
                    $imgDir = SITE_ROOT . '/uploads/home';
                    if (!isset($allow[$ext]) || !$info || $info[2] !== $allow[$ext]) {
                        $error = '图片仅支持 JPG / PNG / WEBP / GIF 格式。';
                    } elseif ($_FILES['image']['size'] > 5 * 1024 * 1024) {
                        $error = '图片大小不能超过 5MB。';
                    } elseif (!is_dir($imgDir) && !@mkdir($imgDir, 0755, true)) {
                        $error = '图片目录创建失败，请检查 uploads 目录权限。';
                    } else {
                        $fn = 'home_' . date('YmdHis') . '_' . mt_rand(1000, 9999) . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
                        if (@move_uploaded_file($_FILES['image']['tmp_name'], $imgDir . '/' . $fn)) {
                            $old = $image;
                            $image = 'uploads/home/' . $fn;
                            if ($old !== '' && strpos($old, 'uploads/home/') === 0) {
                                $still = fetch_one('SELECT COUNT(*) AS n FROM home_images WHERE image = ? AND id <> ?', [$old, $id]);
                                if ((int)$still['n'] === 0 && is_file(SITE_ROOT . '/' . $old)) @unlink(SITE_ROOT . '/' . $old);
                            }
                        } else {
                            $error = '图片上传失败，请检查 uploads/home 目录权限。';
                        }
                    }
                } elseif (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
                    $error = '图片上传失败（错误码 ' . (int)$_FILES['image']['error'] . '），请重试。';
                }
            }
            if ($error === '' && $image === '') {
                $error = '请上传图片。';
            }
            if ($error === '') {
                $data = [
                    'title' => $title,
                    'image' => $image,
                    'link_url' => $link,
                    'slot' => $slot,
                    'sort_order' => (int)($_POST['sort_order'] ?? 0),
                    'status' => (int)($_POST['status'] ?? 1),
                    'updated_at' => date('Y-m-d H:i:s'),
                ];
                if ($row) {
                    update_row('home_images', $data, 'id = ?', [$id]);
                    redirect_with_msg(url('/backend/home_images.php'), '首页图片已更新。');
                } else {
                    $data['created_at'] = date('Y-m-d H:i:s');
                    insert_row('home_images', $data);
                    redirect_with_msg(url('/backend/home_images.php'), '首页图片已添加。');
                }
            }
        }
    }
    $v = $row ?: ['id' => 0, 'title' => '', 'image' => '', 'link_url' => '', 'slot' => 'a', 'sort_order' => 0, 'status' => 1];
    admin_header('首页图片管理', 'home_images');
    ?>
    <div class="admin-card">
      <div class="admin-card-head"><h2><?php echo $row ? '编辑首页图片' : '新增首页图片'; ?></h2><a class="card-more" href="<?php echo e(url('/backend/home_images.php')); ?>">← 返回列表</a></div>
      <div class="admin-card-body">
        <?php if ($error): ?><?php echo admin_toast_html($error, 'error'); ?><?php endif; ?>
        <form method="post" action="" enctype="multipart/form-data">
          <input type="hidden" name="do" value="save"><input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
          <div class="form-grid">
            <div class="form-group full"><label>图片 <?php echo $row ? '' : '<span class="req">*</span>'; ?></label>
              <?php if (!empty($v['image'])): ?>
              <div style="margin-bottom:8px;padding:8px;border:1px solid #E5E5E5;border-radius:6px;background:#FAFAFA">
                <img src="<?php echo e(home_image_src($v['image'])); ?>" alt="" style="display:block;max-width:100%;max-height:110px;border-radius:4px">
              </div>
              <?php endif; ?>
              <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif" <?php echo $row ? '' : 'required'; ?>>
              <span class="form-hint"><?php echo $row ? '不选择新文件则保留当前图片；' : ''; ?>支持 JPG / PNG / WEBP / GIF，不超过 5MB。参照政务站尺寸：通栏位建议 1200×100，三列位建议 380×80，两列位建议 575×51，多张并列时按对应比例等比裁切铺满。</span>
            </div>
            <div class="form-group"><label>显示位置</label><select class="form-control" name="slot">
              <?php foreach ($slotLabels as $sk => $sl): ?><option value="<?php echo e($sk); ?>" <?php echo $v['slot'] === $sk ? 'selected' : ''; ?>><?php echo e($sl); ?></option><?php endforeach; ?>
            </select><span class="form-hint">首页依次展示：通栏一 → 通栏二 → 三列区（要闻公告下方）→ 两列区（会员单位下方）。同一位置放 1 张为通栏大图；2 张自动两列；3 张自动三列；超过 3 张按三列换行</span></div>
            <div class="form-group"><label>排序值（同一位置内由小到大）</label><input class="form-control" name="sort_order" type="number" value="<?php echo (int)$v['sort_order']; ?>"></div>
            <div class="form-group full"><label>图片说明</label><input class="form-control" name="title" value="<?php echo e($v['title']); ?>" placeholder="用于无障碍朗读与鼠标悬停提示，不显示在画面上"><span class="form-hint">不填时前台按「行业宣传图片」处理</span></div>
            <div class="form-group full"><label>跳转链接</label><input class="form-control" name="link_url" value="<?php echo e($v['link_url']); ?>" placeholder="如 https://nyncj.guiyang.gov.cn/ 或 article.php?id=12 或 /join.html"><span class="form-hint">站内路径填相对地址或 / 开头的路径，会自动带伪静态；站外链接请填完整 http(s):// 地址并在新窗口打开；留空则图片不可点击</span></div>
            <div class="form-group"><label>状态</label><select class="form-control" name="status">
              <option value="1" <?php echo (int)$v['status'] === 1 ? 'selected' : ''; ?>>显示</option>
              <option value="0" <?php echo (int)$v['status'] === 0 ? 'selected' : ''; ?>>隐藏</option>
            </select></div>
          </div>
          <div class="form-actions"><button class="btn btn-primary" type="submit">保存</button><a class="btn btn-outline" href="<?php echo e(url('/backend/home_images.php')); ?>">取消</a></div>
        </form>
      </div>
    </div>
    <?php admin_footer(); exit;
}

admin_header('首页图片管理', 'home_images');
$slotOrder = array_flip(array_keys($slotLabels));
$rows = fetch_all('SELECT * FROM home_images ORDER BY sort_order ASC, id ASC');
usort($rows, function ($a, $b) use ($slotOrder) {
    $sa = $slotOrder[$a['slot']] ?? 99;
    $sb = $slotOrder[$b['slot']] ?? 99;
    if ($sa !== $sb) return $sa <=> $sb;
    if ((int)$a['sort_order'] !== (int)$b['sort_order']) return (int)$a['sort_order'] <=> (int)$b['sort_order'];
    return (int)$a['id'] <=> (int)$b['id'];
});
$slotShort = ['a' => '通栏一', 'b' => '通栏二', 'c' => '三列区', 'd' => '两列区'];
$slotFilter = isset($_GET['slot']) ? (string)$_GET['slot'] : '';
if (!isset($slotLabels[$slotFilter])) $slotFilter = '';
$slotCounts = array_fill_keys(array_keys($slotLabels), 0);
foreach ($rows as $r) {
    if (isset($slotCounts[$r['slot']])) $slotCounts[$r['slot']]++;
}
$totalRows = count($rows);
if ($slotFilter !== '') {
    $rows = array_values(array_filter($rows, function ($r) use ($slotFilter) {
        return $r['slot'] === $slotFilter;
    }));
}
?>
<div class="admin-card">
  <div class="admin-card-head"><h2>首页板块间图片</h2><a class="btn btn-primary btn-sm" href="<?php echo e(url('/backend/home_images.php?action=edit')); ?>">+ 新增图片</a></div>
  <div class="admin-card-body">
    <div class="alert alert-info" style="font-size:12.5px;margin-bottom:14px">这里的图片显示在首页各板块之间，排布与政务网站一致：要闻公告下方依次为「通栏一（1 张）→ 通栏二（1 张）→ 三列区（3 张）」，会员单位下方为「两列区（2 张）」。同一位置放 1 张为通栏大图，2 张自动两列，3 张及以上自动三列换行；设为「隐藏」或删除后前台立即不显示。</div>
    <nav class="admin-tabs" style="margin-bottom:14px" aria-label="按显示位置筛选">
      <a class="admin-tab<?php echo $slotFilter === '' ? ' active' : ''; ?>" href="<?php echo e(url('/backend/home_images.php')); ?>">全部（<?php echo $totalRows; ?>）</a>
      <?php foreach ($slotLabels as $sk => $sl): ?>
      <a class="admin-tab<?php echo $slotFilter === $sk ? ' active' : ''; ?>" href="<?php echo e(url('/backend/home_images.php?slot=' . $sk)); ?>"><?php echo e($slotShort[$sk] ?? $sl); ?>（<?php echo $slotCounts[$sk]; ?>）</a>
      <?php endforeach; ?>
    </nav>
    <table class="data-table">
      <thead><tr><th>ID</th><th>预览</th><th>图片说明</th><th>显示位置</th><th>跳转链接</th><th>排序</th><th>状态</th><th style="width:118px">操作</th></tr></thead>
      <tbody>
        <?php if (!$rows): ?>
        <tr><td colspan="8" style="text-align:center;color:#999999;padding:26px 0"><?php echo $slotFilter !== '' ? '该位置暂无图片，可切换上方标签查看其他位置。' : '暂无图片，点击右上角「+ 新增图片」添加。'; ?></td></tr>
        <?php endif; ?>
        <?php foreach ($rows as $r): ?>
        <tr>
          <td><?php echo (int)$r['id']; ?></td>
          <td><img src="<?php echo e(home_image_src($r['image'])); ?>" alt="" style="display:block;width:132px;height:42px;object-fit:cover;border-radius:4px;border:1px solid #E5E5E5;background:#F6F6F6"></td>
          <td><strong><?php echo e($r['title'] !== '' ? truncate_text($r['title'], 28) : '—'); ?></strong></td>
          <td title="<?php echo e($slotLabels[$r['slot']] ?? $r['slot']); ?>"><?php echo e($slotShort[$r['slot']] ?? ($slotLabels[$r['slot']] ?? $r['slot'])); ?></td>
          <td style="max-width:220px;word-break:break-all"><?php echo $r['link_url'] !== '' ? e($r['link_url']) : '<span style="color:#999999">不可点击</span>'; ?></td>
          <td><?php echo (int)$r['sort_order']; ?></td>
          <td><span class="status-pill status-<?php echo (int)$r['status']; ?>"><?php echo (int)$r['status'] ? '显示' : '隐藏'; ?></span></td>
          <td style="white-space:nowrap">
            <a class="btn btn-outline btn-sm" href="<?php echo e(url('/backend/home_images.php?action=edit&id=' . $r['id'])); ?>">编辑</a>
            <form method="post" style="display:inline" onsubmit="return confirm('确认删除该图片？');"><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>"><input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>"><button class="btn btn-outline btn-sm text-red" type="submit">删除</button></form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php admin_footer(); ?>
