<?php
require_once __DIR__ . '/layout.php';
admin_header('会员单位管理', 'members');

$action = $_GET['action'] ?? 'list';
$id = max(0, (int)($_GET['id'] ?? 0));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'delete') {
    if (verify_csrf()) {
        q('DELETE FROM members WHERE id = ?', [(int)($_POST['id'] ?? 0)]);
        redirect_with_msg(url('/backend/members.php'), '会员单位已删除。');
    }
    redirect_with_msg(url('/backend/members.php'), '会话已过期。', 'error');
}

if ($action === 'edit') {
    $row = $id ? fetch_one('SELECT * FROM members WHERE id = ?', [$id]) : null;
    $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'save') {
        if (!verify_csrf()) {
            $error = '会话已过期，请刷新后重新提交。';
        } else {
            $name = trim($_POST['name'] ?? '');
            if ($name === '') $error = '单位名称不能为空。';
            else {
                $data = [
                    'name' => $name,
                    'level' => trim($_POST['level'] ?? '会员单位'),
                    'credit_code' => trim($_POST['credit_code'] ?? ''),
                    'district' => trim($_POST['district'] ?? ''),
                    'address' => trim($_POST['address'] ?? ''),
                    'legal_person' => trim($_POST['legal_person'] ?? ''),
                    'contact_name' => trim($_POST['contact_name'] ?? ''),
                    'contact_phone' => trim($_POST['contact_phone'] ?? ''),
                    'business_scope' => trim($_POST['business_scope'] ?? ''),
                    'credit_rating' => trim($_POST['credit_rating'] ?? 'A级达标'),
                    'join_date' => trim($_POST['join_date'] ?? '') ?: date('Y-m-d'),
                    'status' => (int)($_POST['status'] ?? 1),
                    'sort_order' => (int)($_POST['sort_order'] ?? 0),
                ];
                if ($row) {
                    update_row('members', $data, 'id = ?', [$id]);
                    redirect_with_msg(url('/backend/members.php'), '会员信息已更新。');
                } else {
                    $data['created_at'] = date('Y-m-d H:i:s');
                    insert_row('members', $data);
                    redirect_with_msg(url('/backend/members.php'), '会员单位已添加。');
                }
            }
        }
    }
    $v = $row ?: ['name'=>'','level'=>'会员单位','credit_code'=>'','district'=>'','address'=>'','legal_person'=>'','contact_name'=>'','contact_phone'=>'','business_scope'=>'','credit_rating'=>'A级达标','join_date'=>date('Y-m-d'),'status'=>1,'sort_order'=>0];
    ?>
    <div class="admin-card">
      <div class="admin-card-head"><h2><?php echo $row ? '编辑会员单位' : '新增会员单位'; ?></h2><a class="card-more" href="<?php echo e(url('/backend/members.php')); ?>">← 返回列表</a></div>
      <div class="admin-card-body">
        <?php if ($error): ?><?php echo admin_toast_html($error, 'error'); ?><?php endif; ?>
        <form method="post" action="">
          <input type="hidden" name="do" value="save"><input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
          <div class="form-grid">
            <div class="form-group full"><label>单位名称 <span class="req">*</span></label><input class="form-control" name="name" required value="<?php echo e($v['name']); ?>"></div>
            <div class="form-group"><label>会员等级</label><select class="form-control" name="level">
              <?php foreach (['副会长单位','理事单位','会员单位'] as $lv): ?><option value="<?php echo e($lv); ?>" <?php echo $v['level'] === $lv ? 'selected' : ''; ?>><?php echo e($lv); ?></option><?php endforeach; ?>
            </select></div>
            <div class="form-group"><label>自律信用等级</label><select class="form-control" name="credit_rating">
              <?php foreach (['AAA级守信','AA级自律','A级达标','整改中'] as $cr): ?><option value="<?php echo e($cr); ?>" <?php echo $v['credit_rating'] === $cr ? 'selected' : ''; ?>><?php echo e($cr); ?></option><?php endforeach; ?>
            </select></div>
            <div class="form-group"><label>统一社会信用代码</label><input class="form-control" name="credit_code" value="<?php echo e($v['credit_code']); ?>"></div>
            <div class="form-group"><label>所在区（市、县）</label><input class="form-control" name="district" value="<?php echo e($v['district']); ?>"></div>
            <div class="form-group full"><label>详细地址</label><input class="form-control" name="address" value="<?php echo e($v['address']); ?>"></div>
            <div class="form-group"><label>法定代表人</label><input class="form-control" name="legal_person" value="<?php echo e($v['legal_person']); ?>"></div>
            <div class="form-group"><label>联系人</label><input class="form-control" name="contact_name" value="<?php echo e($v['contact_name']); ?>"></div>
            <div class="form-group"><label>联系电话</label><input class="form-control" name="contact_phone" value="<?php echo e($v['contact_phone']); ?>"></div>
            <div class="form-group"><label>入会日期</label><input class="form-control" name="join_date" type="date" value="<?php echo e($v['join_date']); ?>"></div>
            <div class="form-group full"><label>诊疗范围</label><input class="form-control" name="business_scope" value="<?php echo e($v['business_scope']); ?>"></div>
            <div class="form-group"><label>排序值</label><input class="form-control" name="sort_order" type="number" value="<?php echo (int)$v['sort_order']; ?>"></div>
            <div class="form-group"><label>状态</label><select class="form-control" name="status"><option value="1" <?php echo (int)$v['status'] === 1 ? 'selected' : ''; ?>>公示中</option><option value="0" <?php echo (int)$v['status'] === 0 ? 'selected' : ''; ?>>已停用</option></select></div>
          </div>
          <div class="form-actions"><button class="btn btn-primary" type="submit">保存</button><a class="btn btn-outline" href="<?php echo e(url('/backend/members.php')); ?>">取消</a></div>
        </form>
      </div>
    </div>
    <?php admin_footer(); exit;
}

$kw = trim($_GET['kw'] ?? '');
$where = '1=1'; $params = [];
if ($kw !== '') { $where .= ' AND (name LIKE ? OR district LIKE ? OR credit_code LIKE ?)'; $like = '%'.$kw.'%'; $params = [$like,$like,$like]; }
$perPage = 20;
$page = max(1, (int)($_GET['page'] ?? 1));
$total = (int)fetch_one("SELECT COUNT(*) AS n FROM members WHERE $where", $params)['n'];
$offset = ($page - 1) * $perPage;
$rows = fetch_all("SELECT * FROM members WHERE $where ORDER BY FIELD(level,'副会长单位','理事单位','会员单位'), sort_order ASC, id ASC LIMIT $perPage OFFSET $offset", $params);
?>
<div class="admin-card">
  <div class="admin-card-head"><h2>会员单位名录（共 <?php echo $total; ?> 家）</h2><a class="btn btn-primary btn-sm" href="<?php echo e(url('/backend/members.php?action=edit')); ?>">+ 新增会员单位</a></div>
  <div class="admin-card-body">
    <form class="admin-form-inline" style="margin-bottom:14px" method="get"><input class="form-control" style="width:230px" name="kw" value="<?php echo e($kw); ?>" placeholder="名称 / 区县 / 信用代码"><button class="btn btn-blue btn-sm">筛选</button></form>
    <table class="data-table">
      <thead><tr><th>ID</th><th>单位名称</th><th>等级</th><th>区县</th><th>信用等级</th><th>入会日期</th><th>操作</th></tr></thead>
      <tbody>
        <?php if (!$rows): ?><tr><td colspan="7" style="text-align:center;color:#999999">暂无数据</td></tr><?php endif; ?>
        <?php foreach ($rows as $r): ?>
        <tr>
          <td><?php echo (int)$r['id']; ?></td>
          <td><?php echo e($r['name']); ?></td>
          <td><?php echo e($r['level']); ?></td>
          <td><?php echo e($r['district']); ?></td>
          <td><?php echo e($r['credit_rating']); ?></td>
          <td><?php echo e($r['join_date']); ?></td>
          <td>
            <a class="btn btn-outline btn-sm" href="<?php echo e(url('/backend/members.php?action=edit&id=' . $r['id'])); ?>">编辑</a>
            <form method="post" style="display:inline" onsubmit="return confirm('确认删除该会员单位？');"><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>"><input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>"><button class="btn btn-outline btn-sm text-red" type="submit">删除</button></form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php echo pagination($total, $page, $perPage, url('/backend/members.php') . ($kw ? '?kw=' . rawurlencode($kw) : '')); ?>
  </div>
</div>
<?php admin_footer(); ?>
