<?php
require_once __DIR__ . '/layout.php';

$action = $_GET['action'] ?? 'list';
$id = max(0, (int)($_GET['id'] ?? 0));
$extraHead = $action === 'edit' ? '<link rel="stylesheet" href="' . e(url('/assets/vendor/wangeditor/style.css')) . '">' : '';
admin_header('理事会成员管理', 'council', $extraHead);

$rankLabels = [1 => '会长', 2 => '副会长', 3 => '秘书长', 4 => '常务理事', 5 => '理事'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'delete') {
    if (verify_csrf()) {
        q('DELETE FROM council_members WHERE id = ?', [(int)($_POST['id'] ?? 0)]);
        redirect_with_msg(url('/backend/council.php'), '理事会成员已删除。');
    }
    redirect_with_msg(url('/backend/council.php'), '会话已过期。', 'error');
}

if ($action === 'edit') {
    $row = $id ? fetch_one('SELECT * FROM council_members WHERE id = ?', [$id]) : null;
    $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'save') {
        if (!verify_csrf()) {
            $error = '会话已过期，请刷新后重新提交。';
        } else {
            $name = trim($_POST['name'] ?? '');
            $rank = (int)($_POST['rank'] ?? 5);
            if (!isset($rankLabels[$rank])) $rank = 5;
            $position = trim($_POST['position'] ?? '');
            if ($name === '') $error = '姓名不能为空。';
            if ($error === '') {
                $avatar = $row ? (string)$row['avatar'] : '';
                if (!empty($_POST['avatar_clear'])) $avatar = '';
                if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
                    $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
                    $allow = ['jpg' => IMAGETYPE_JPEG, 'jpeg' => IMAGETYPE_JPEG, 'png' => IMAGETYPE_PNG, 'webp' => IMAGETYPE_WEBP, 'gif' => IMAGETYPE_GIF];
                    $info = @getimagesize($_FILES['avatar']['tmp_name']);
                    $avatarDir = SITE_ROOT . '/uploads/avatars';
                    if (!isset($allow[$ext]) || !$info || $info[2] !== $allow[$ext]) {
                        $error = '头像仅支持 JPG / PNG / WEBP / GIF 图片。';
                    } elseif ($_FILES['avatar']['size'] > 2 * 1024 * 1024) {
                        $error = '头像图片不能超过 2MB。';
                    } elseif (!is_dir($avatarDir) && !@mkdir($avatarDir, 0755, true)) {
                        $error = '头像目录创建失败，请检查 uploads 目录权限。';
                    } else {
                        $fn = 'council_' . date('YmdHis') . '_' . mt_rand(1000, 9999) . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
                        if (@move_uploaded_file($_FILES['avatar']['tmp_name'], $avatarDir . '/' . $fn)) {
                            $avatar = 'uploads/avatars/' . $fn;
                        } else {
                            $error = '头像上传失败，请检查 uploads/avatars 目录权限。';
                        }
                    }
                } elseif (isset($_FILES['avatar']) && $_FILES['avatar']['error'] !== UPLOAD_ERR_NO_FILE) {
                    $error = '头像上传失败（错误码 ' . (int)$_FILES['avatar']['error'] . '），请重试。';
                }
            }
            if ($error === '') {
                $bio = sanitize_article_html(trim((string)($_POST['bio'] ?? '')));
                $bioPlain = preg_replace('/\s+/u', '', strip_tags($bio));
                if ($bioPlain === '' && stripos($bio, '<img') === false) $bio = '';
                $data = [
                    'name' => $name,
                    'avatar' => $avatar,
                    'gender' => trim($_POST['gender'] ?? ''),
                    'position' => $position,
                    'rank' => $rank,
                    'org_name' => trim($_POST['org_name'] ?? ''),
                    'org_title' => trim($_POST['org_title'] ?? ''),
                    'district' => trim($_POST['district'] ?? ''),
                    'term' => trim($_POST['term'] ?? ''),
                    'term_period' => trim($_POST['term_period'] ?? ''),
                    'duty' => trim($_POST['duty'] ?? ''),
                    'bio' => $bio,
                    'sort_order' => (int)($_POST['sort_order'] ?? 0),
                    'status' => (int)($_POST['status'] ?? 1),
                    'updated_at' => date('Y-m-d H:i:s'),
                ];
                if ($row) {
                    update_row('council_members', $data, 'id = ?', [$id]);
                    $savedId = $id;
                    $msg = '理事会成员信息已更新。';
                } else {
                    $data['created_at'] = date('Y-m-d H:i:s');
                    $savedId = insert_row('council_members', $data);
                    $msg = '理事会成员已添加。';
                }
                if ((int)$data['status'] === 1) {
                    $pushRes = baidu_push_page('/council_member.php?id=' . $savedId);
                    if ($pushRes && !empty($pushRes['ok'])) $msg .= ' ' . $pushRes['message'] . '。';
                }
                redirect_with_msg(url('/backend/council.php'), $msg);
            }
        }
    }
    $v = $row ?: [
        'id' => 0, 'name' => '', 'avatar' => '', 'gender' => '', 'position' => '', 'rank' => 5, 'org_name' => '', 'org_title' => '',
        'district' => '', 'term' => '', 'term_period' => '',
        'duty' => '', 'bio' => '', 'sort_order' => 0, 'status' => 1,
    ];
    $orgOptions = fetch_all('SELECT DISTINCT name FROM members ORDER BY name');
    $districtOptions = fetch_all('SELECT DISTINCT district FROM members WHERE district <> "" ORDER BY district');
    $termOptions = fetch_all('SELECT DISTINCT term FROM council_members WHERE term <> "" ORDER BY term');
    ?>
    <div class="admin-card">
      <div class="admin-card-head"><h2><?php echo $row ? '编辑理事会成员' : '新增理事会成员'; ?></h2><a class="card-more" href="<?php echo e(url('/backend/council.php')); ?>">← 返回列表</a></div>
      <div class="admin-card-body">
        <?php if ($error): ?><?php echo admin_toast_html($error, 'error'); ?><?php endif; ?>
        <form method="post" action="" enctype="multipart/form-data">
          <input type="hidden" name="do" value="save"><input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
          <div class="form-grid">
            <div class="form-group"><label>姓名 <span class="req">*</span></label><input class="form-control" name="name" required value="<?php echo e($v['name']); ?>"></div>
            <div class="form-group"><label>性别</label><select class="form-control" name="gender">
              <option value="" <?php echo $v['gender'] === '' ? 'selected' : ''; ?>>未填写</option>
              <option value="男" <?php echo $v['gender'] === '男' ? 'selected' : ''; ?>>男</option>
              <option value="女" <?php echo $v['gender'] === '女' ? 'selected' : ''; ?>>女</option>
            </select></div>
            <div class="form-group"><label>职务层级 <span class="req">*</span></label><select class="form-control" name="rank">
              <?php foreach ($rankLabels as $rk => $rl): ?><option value="<?php echo $rk; ?>" <?php echo (int)$v['rank'] === $rk ? 'selected' : ''; ?>><?php echo e($rl); ?></option><?php endforeach; ?>
            </select><span class="form-hint">决定前台分组：会长/副会长/秘书长进入「理事会领导」栏</span></div>
            <div class="form-group"><label>职务名称</label><input class="form-control" name="position" value="<?php echo e($v['position']); ?>" placeholder="如：会长、副会长、秘书长、理事"></div>
            <div class="form-group full"><label>头像照片</label>
              <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap">
                <img src="<?php echo e(council_avatar_url($v)); ?>" alt="当前头像" style="width:64px;height:64px;border-radius:50%;object-fit:cover;border:1px solid #E5E5E5;background:#F6F6F6">
                <div>
                  <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif">
                  <span class="form-hint">建议 1:1 正方形证件照或工作照，JPG / PNG，不超过 2MB；未上传时显示系统默认头像。</span>
                  <?php if (!empty($v['avatar'])): ?><label style="display:inline-block;font-weight:400;margin-top:4px"><input type="checkbox" name="avatar_clear" value="1"> 清除当前头像，恢复默认头像</label><?php endif; ?>
                </div>
              </div>
            </div>
            <div class="form-group full"><label>所在单位</label><input class="form-control" name="org_name" list="memberOrgs" value="<?php echo e($v['org_name']); ?>" placeholder="可输入或选择会员单位"><span class="form-hint">从会员单位中选择时，单位名称需与「会员单位」名录保持一致</span></div>
            <div class="form-group"><label>单位职务</label><input class="form-control" name="org_title" value="<?php echo e($v['org_title']); ?>" placeholder="如：院长、主任、负责人"></div>
            <div class="form-group"><label>所在区（市、县）</label><input class="form-control" name="district" list="districtList" value="<?php echo e($v['district']); ?>"></div>
            <div class="form-group"><label>届次</label><input class="form-control" name="term" list="termList" value="<?php echo e($v['term']); ?>"></div>
            <div class="form-group"><label>任期</label><input class="form-control" name="term_period" value="<?php echo e($v['term_period']); ?>" placeholder="如：2024年—2029年"></div>
            <div class="form-group full"><label>分管工作</label><textarea class="form-control" name="duty" style="min-height:80px"><?php echo e($v['duty']); ?></textarea><span class="form-hint">展示在名单卡片与个人页「理事会分工」处</span></div>
            <div class="form-group full">
              <label>个人简介</label>
              <div class="rte-wrap" id="bioRteWrap" style="display:none">
                <div id="bioRteToolbar" class="rte-toolbar"></div>
                <div id="bioRteEditor" class="rte-editor" style="height:260px"></div>
              </div>
              <textarea class="form-control" id="bioFallback" name="bio" style="min-height:140px;font-family:Consolas,monospace;font-size:13px;line-height:1.7" placeholder="可填写工作履历、专业背景、履职情况等"><?php echo e($v['bio'] ?? ''); ?></textarea>
              <span class="form-hint">展示在个人详情页「个人简介」，支持标题、加粗、列表、对齐、引用、表格、链接与图片；留空时详情页显示「暂无简介」</span>
            </div>
            <div class="form-group"><label>排序值（同层级内由小到大）</label><input class="form-control" name="sort_order" type="number" value="<?php echo (int)$v['sort_order']; ?>"></div>
            <div class="form-group"><label>状态</label><select class="form-control" name="status"><option value="1" <?php echo (int)$v['status'] === 1 ? 'selected' : ''; ?>>前台公示</option><option value="0" <?php echo (int)$v['status'] === 0 ? 'selected' : ''; ?>>隐藏</option></select></div>
          </div>
          <datalist id="memberOrgs"><?php foreach ($orgOptions as $o): ?><option value="<?php echo e($o['name']); ?>"></option><?php endforeach; ?></datalist>
          <datalist id="districtList"><?php foreach ($districtOptions as $d): ?><option value="<?php echo e($d['district']); ?>"></option><?php endforeach; ?></datalist>
          <datalist id="termList"><?php foreach ($termOptions as $t): ?><option value="<?php echo e($t['term']); ?>"></option><?php endforeach; ?></datalist>
          <div class="form-actions"><button class="btn btn-primary" type="submit">保存</button><a class="btn btn-outline" href="<?php echo e(url('/backend/council.php')); ?>">取消</a></div>
        </form>
      </div>
    </div>
    <script src="<?php echo e(url('/assets/vendor/wangeditor/index.js')); ?>"></script>
    <script>
    (function () {
      var ta = document.getElementById('bioFallback');
      var wrap = document.getElementById('bioRteWrap');
      var form = ta.form;
      if (!window.wangEditor || !window.wangEditor.createEditor) { return; }

      var editor = window.wangEditor.createEditor({
        selector: '#bioRteEditor',
        html: ta.value || '<p><br></p>',
        config: {
          placeholder: '请输入个人简介…',
          MENU_CONF: {
            uploadImage: {
              server: <?php echo json_encode(url('/backend/upload_image.php')); ?>,
              fieldName: 'file',
              maxFileSize: 5 * 1024 * 1024,
              allowedFileTypes: ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],
              headers: { 'X-CSRF-Token': <?php echo json_encode(csrf_token()); ?> },
              customInsert: function (res, insertFn) {
                if (res && res.errno === 0 && res.data && res.data.url) {
                  insertFn(res.data.url, res.data.alt || '', res.data.href || '');
                } else {
                  alert((res && res.message) ? res.message : '图片上传失败，请重试。');
                }
              },
              onError: function (file, err) {
                alert('图片上传失败：' + ((err && err.message) ? err.message : '请检查图片格式和大小'));
              }
            }
          }
        },
        mode: 'default'
      });
      window.wangEditor.createToolbar({ editor: editor, selector: '#bioRteToolbar', mode: 'default' });

      ta.style.display = 'none';
      wrap.style.display = '';
      form.addEventListener('submit', function () {
        var html = editor.getHtml();
        if (editor.getText().trim() === '' && html.indexOf('<img') === -1) {
          ta.value = '';
          return;
        }
        ta.value = html;
      });
    })();
    </script>
    <?php admin_footer(); exit;
}

$kw = trim($_GET['kw'] ?? '');
$rankFilter = (int)($_GET['rank'] ?? 0);
$termCounts = [];
foreach (fetch_all("SELECT term, COUNT(*) AS n FROM council_members WHERE term <> '' GROUP BY term") as $tr) {
    $termCounts[$tr['term']] = (int)$tr['n'];
}
$terms = array_keys($termCounts);
usort($terms, function ($a, $b) {
    return strcmp($b, $a);
});
$termFilter = trim((string)($_GET['term'] ?? ''));
if ($termFilter !== '' && !isset($termCounts[$termFilter])) $termFilter = '';
$where = '1=1'; $params = [];
if ($kw !== '') { $where .= ' AND (name LIKE ? OR org_name LIKE ? OR district LIKE ?)'; $like = '%' . $kw . '%'; $params = [$like, $like, $like]; }
if (isset($rankLabels[$rankFilter])) { $where .= ' AND `rank` = ?'; $params[] = $rankFilter; }
if ($termFilter !== '') { $where .= ' AND term = ?'; $params[] = $termFilter; }
$rows = fetch_all("SELECT * FROM council_members WHERE $where ORDER BY term DESC, `rank` ASC, sort_order ASC, id ASC", $params);
$qs = [];
if ($kw !== '') $qs[] = 'kw=' . rawurlencode($kw);
if ($rankFilter) $qs[] = 'rank=' . $rankFilter;
$baseUrl = url('/backend/council.php') . ($qs ? '?' . implode('&', $qs) : '');
$termUrl = function ($t) use ($kw, $rankFilter) {
    $q = [];
    if ($kw !== '') $q['kw'] = $kw;
    if ($rankFilter) $q['rank'] = $rankFilter;
    if ($t !== '') $q['term'] = $t;
    return url('/backend/council.php') . ($q ? '?' . http_build_query($q) : '');
};
?>
<div class="admin-card">
  <div class="admin-card-head"><h2>理事会成员名单（共 <?php echo count($rows); ?> 人）</h2><a class="btn btn-primary btn-sm" href="<?php echo e(url('/backend/council.php?action=edit')); ?>">+ 新增理事会成员</a></div>
  <div class="admin-card-body">
    <div class="alert alert-info" style="font-size:12.5px">前台「协会概况 → 理事会」按职务层级分组展示：会长 / 副会长 / 秘书长 进入「理事会领导」，常务理事、理事分别成组。调整届次或任期可同步修改「协会信息设置」中的理事会届次与任期。</div>
    <nav class="admin-tabs" style="margin-bottom:14px" aria-label="按届次筛选">
      <a class="admin-tab<?php echo $termFilter === '' ? ' active' : ''; ?>" href="<?php echo e($termUrl('')); ?>">全部届次（<?php echo array_sum($termCounts); ?>）</a>
      <?php foreach ($terms as $t): ?>
      <a class="admin-tab<?php echo $termFilter === $t ? ' active' : ''; ?>" href="<?php echo e($termUrl($t)); ?>"><?php echo e($t); ?>（<?php echo $termCounts[$t]; ?>）</a>
      <?php endforeach; ?>
    </nav>
    <form class="admin-form-inline" style="margin-bottom:14px" method="get">
      <?php if ($termFilter !== ''): ?><input type="hidden" name="term" value="<?php echo e($termFilter); ?>"><?php endif; ?>
      <input class="form-control" style="width:220px" name="kw" value="<?php echo e($kw); ?>" placeholder="姓名 / 单位 / 区县">
      <select class="form-control" style="width:130px" name="rank">
        <option value="0">全部职务</option>
        <?php foreach ($rankLabels as $rk => $rl): ?><option value="<?php echo $rk; ?>" <?php echo $rankFilter === $rk ? 'selected' : ''; ?>><?php echo e($rl); ?></option><?php endforeach; ?>
      </select>
      <button class="btn btn-blue btn-sm">筛选</button>
    </form>
    <table class="data-table">
      <thead><tr><th>ID</th><th>姓名</th><th>职务</th><th>所在单位</th><th>区县</th><th>届次 / 任期</th><th>排序</th><th>状态</th><th>操作</th></tr></thead>
      <tbody>
        <?php if (!$rows): ?><tr><td colspan="9" style="text-align:center;color:#999999">暂无数据</td></tr><?php endif; ?>
        <?php foreach ($rows as $r): ?>
        <tr>
          <td><?php echo (int)$r['id']; ?></td>
          <td><img src="<?php echo e(council_avatar_url($r)); ?>" alt="" style="width:30px;height:30px;border-radius:50%;object-fit:cover;vertical-align:middle;margin-right:6px;background:#F6F6F6"><span style="vertical-align:middle"><?php echo e($r['name']); ?></span><span style="color:#999999;font-size:11.5px"> <?php echo e($r['gender']); ?></span></td>
          <td><?php echo e($r['position']); ?></td>
          <td><?php echo e($r['org_name']); ?><?php echo $r['org_title'] !== '' ? '<span style="color:#999999;font-size:11.5px"> · ' . e($r['org_title']) . '</span>' : ''; ?></td>
          <td><?php echo e($r['district']); ?></td>
          <td><?php echo e($r['term']); ?><span style="color:#999999;font-size:11.5px"> <?php echo e($r['term_period']); ?></span></td>
          <td><?php echo (int)$r['sort_order']; ?></td>
          <td><span class="status-pill status-<?php echo (int)$r['status']; ?>"><?php echo (int)$r['status'] ? '公示中' : '已隐藏'; ?></span></td>
          <td>
            <a class="btn btn-outline btn-sm" href="<?php echo e(url('/backend/council.php?action=edit&id=' . $r['id'])); ?>">编辑</a>
            <a class="btn btn-outline btn-sm" href="<?php echo e(url('/council_member.php?id=' . $r['id'])); ?>" target="_blank" rel="noopener">查看</a>
            <form method="post" style="display:inline" onsubmit="return confirm('确认删除该理事会成员？');"><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>"><input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>"><button class="btn btn-outline btn-sm text-red" type="submit">删除</button></form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php admin_footer(); ?>
