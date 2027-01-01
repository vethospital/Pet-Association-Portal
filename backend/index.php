<?php
require_once __DIR__ . '/layout.php';

admin_header('工作台', 'dashboard');

$stats = [
    ['公开信息', (int)fetch_one('SELECT COUNT(*) AS n FROM articles WHERE status = 1')['n'], url('/backend/articles.php')],
    ['会员单位', (int)fetch_one('SELECT COUNT(*) AS n FROM members WHERE status = 1')['n'], url('/backend/members.php')],
    ['待审入会', (int)fetch_one('SELECT COUNT(*) AS n FROM join_applications WHERE status = 0')['n'], url('/backend/join.php')],
    ['待办线索', (int)fetch_one('SELECT COUNT(*) AS n FROM complaints WHERE status < 2')['n'], url('/backend/complaints.php')],
];
$latestJoin = fetch_all('SELECT * FROM join_applications ORDER BY id DESC LIMIT 5');
$latestComplaints = fetch_all('SELECT * FROM complaints ORDER BY id DESC LIMIT 5');
$latestMessages = fetch_all('SELECT * FROM messages ORDER BY id DESC LIMIT 5');
?>
<div class="admin-stat-grid">
  <?php foreach ($stats as $s): ?>
    <a href="<?php echo e($s[2]); ?>" style="color:inherit"><div class="admin-stat"><div class="n"><?php echo $s[1]; ?></div><div class="l"><?php echo e($s[0]); ?></div></div></a>
  <?php endforeach; ?>
</div>

<div style="display:grid;grid-template-columns:repeat(2,1fr);gap:18px">
  <div class="admin-card">
    <div class="admin-card-head"><h2>最新入会申请</h2><a class="card-more" href="<?php echo e(url('/backend/join.php')); ?>">查看全部 &gt;</a></div>
    <div class="admin-card-body" style="padding:0">
      <table class="data-table">
        <thead><tr><th>申请单位</th><th>区（市、县）</th><th>提交时间</th><th>状态</th></tr></thead>
        <tbody>
          <?php if (!$latestJoin): ?><tr><td colspan="4" style="text-align:center;color:#999999">暂无数据</td></tr><?php endif; ?>
          <?php foreach ($latestJoin as $r): ?>
          <tr>
            <td><a href="<?php echo e(url('/backend/join.php')); ?>"><?php echo e($r['org_name']); ?></a></td>
            <td><?php echo e($r['district']); ?></td>
            <td><?php echo e(format_date($r['created_at'], true)); ?></td>
            <td><span class="status-pill status-<?php echo (int)$r['status']; ?>"><?php echo ['待审核','已通过','已驳回'][(int)$r['status']]; ?></span></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="admin-card">
    <div class="admin-card-head"><h2>最新线索与投诉</h2><a class="card-more" href="<?php echo e(url('/backend/complaints.php')); ?>">查看全部 &gt;</a></div>
    <div class="admin-card-body" style="padding:0">
      <table class="data-table">
        <thead><tr><th>受理编号</th><th>问题类别</th><th>时间</th><th>状态</th></tr></thead>
        <tbody>
          <?php if (!$latestComplaints): ?><tr><td colspan="4" style="text-align:center;color:#999999">暂无数据</td></tr><?php endif; ?>
          <?php foreach ($latestComplaints as $r): ?>
          <tr>
            <td><a href="<?php echo e(url('/backend/complaints.php')); ?>"><?php echo e($r['case_no']); ?></a></td>
            <td><?php echo e($r['category']); ?></td>
            <td><?php echo e(format_date($r['created_at'])); ?></td>
            <td><span class="status-pill status-<?php echo (int)$r['status']; ?>"><?php echo ['待受理','核查中','已办结'][(int)$r['status']]; ?></span></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="admin-card" style="margin-top:18px">
  <div class="admin-card-head"><h2>最新在线咨询</h2><a class="card-more" href="<?php echo e(url('/backend/messages.php')); ?>">查看全部 &gt;</a></div>
  <div class="admin-card-body" style="padding:0">
    <table class="data-table">
      <thead><tr><th>姓名</th><th>联系电话</th><th>咨询内容</th><th>提交时间</th><th>状态</th></tr></thead>
      <tbody>
        <?php if (!$latestMessages): ?><tr><td colspan="5" style="text-align:center;color:#999999">暂无数据</td></tr><?php endif; ?>
        <?php foreach ($latestMessages as $r): ?>
        <tr>
          <td><?php echo e($r['name'] ?: '匿名'); ?></td>
          <td><?php echo e($r['phone']); ?></td>
          <td><?php echo e(truncate_text($r['content'], 70)); ?></td>
          <td><?php echo e(format_date($r['created_at'], true)); ?></td>
          <td><span class="status-pill status-<?php echo (int)$r['status']; ?>"><?php echo (int)$r['status'] ? '已回复' : '待回复'; ?></span></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php admin_footer(); ?>
