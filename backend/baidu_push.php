<?php
require_once __DIR__ . '/layout.php';

$tab = isset($_GET['tab']) ? (string)$_GET['tab'] : 'push';
if (!in_array($tab, ['push', 'config', 'sitemap', 'logs'], true)) $tab = 'push';

// POST 处理先于页面输出，保证跳转提示正常
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) redirect_with_msg(url('/backend/baidu_push.php?tab=' . $tab), '会话已过期，请重试。', 'error');
    $do = $_POST['do'] ?? '';

    if ($do === 'save') {
        setting_save('baidu_push_enabled', isset($_POST['enabled']) ? '1' : '0');
        $site = trim($_POST['site'] ?? '');
        if ($site !== '' && !preg_match('~^https?://~i', $site)) $site = 'http://' . $site;
        $site = rtrim($site, '/');
        setting_save('baidu_push_site', $site);
        setting_save('baidu_push_token', trim($_POST['token'] ?? ''));
        setting_save('baidu_push_type', ($_POST['type'] ?? '') === 'daily' ? 'daily' : 'normal');
        baidu_sync_robots($site);
        redirect_with_msg(url('/backend/baidu_push.php?tab=config'), '百度推送设置已保存，robots.txt 中的 Sitemap 地址已同步。');
    }

    if ($do === 'push') {
        $lines = preg_split('/\r\n|\r|\n/', (string)($_POST['urls_text'] ?? ''));
        $urls = array_values(array_filter(array_map('trim', $lines), 'strlen'));
        if (count($urls) > 10000) {
            redirect_with_msg(url('/backend/baidu_push.php?tab=push'), '单次操作最多 10000 条 URL，请分批提交。', 'error');
        }
        $res = baidu_push_urls($urls, ['type' => $_POST['type'] ?? '', 'mode' => 'manual']);
        setting_save('baidu_push_last', json_encode([
            'time' => date('Y-m-d H:i:s'),
            'mode' => 'manual',
            'count' => count($urls),
            'success' => $res['success'],
            'remain' => $res['remain'],
            'ok' => $res['ok'],
            'message' => $res['message'],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        redirect_with_msg(url('/backend/baidu_push.php?tab=push'), $res['message'] . '。', $res['ok'] ? 'success' : 'error');
    }

    if ($do === 'clear_logs') {
        baidu_clear_logs();
        redirect_with_msg(url('/backend/baidu_push.php?tab=logs'), '推送记录已清空。');
    }

    if ($do === 'save_robots') {
        $text = str_replace(["\r\n", "\r"], "\n", (string)($_POST['robots_text'] ?? ''));
        $text = str_replace("\xEF\xBB\xBF", '', $text);
        @file_put_contents(SITE_ROOT . '/robots.txt', $text, LOCK_EX);
        baidu_sync_robots(trim((string)setting('baidu_push_site', '')));
        redirect_with_msg(url('/backend/baidu_push.php?tab=sitemap'), 'robots.txt 已保存，Sitemap 地址已同步。');
    }
}

admin_header('百度推送', 'baidu_push');

$cfg = baidu_push_config();
$last = baidu_push_last();
$entries = site_url_list();
$allUrls = array_column($entries, 'loc');
$groups = ['article' => [], 'download' => [], 'council' => [], 'page' => []];
foreach ($allUrls as $u) {
    if (preg_match('~/(article/\d+\.html|article\.php\?id=\d+)~', $u)) $groups['article'][] = $u;
    elseif (preg_match('~/(download/\d+\.html|download_file\.php\?id=\d+)~', $u)) $groups['download'][] = $u;
    elseif (preg_match('~/(council/\d+\.html|council_member\.php\?id=\d+)~', $u)) $groups['council'][] = $u;
    else $groups['page'][] = $u;
}
$totalUrls = count($allUrls);
$logs = baidu_get_logs();
$smUrl = $cfg['site'] . '/sitemap.xml';
$robotsFile = SITE_ROOT . '/robots.txt';
$robotsText = is_file($robotsFile) ? (string)file_get_contents($robotsFile) : '';
$robotsOk = preg_match('/^\s*Sitemap\s*:\s*\S+/mi', $robotsText) === 1;
$tabs = ['push' => '手动推送', 'config' => '推送配置', 'sitemap' => 'Sitemap 地图', 'logs' => '推送记录'];
?>
<div class="admin-card" style="margin-bottom:16px">
  <div class="admin-card-head">
    <h2>百度搜索资源平台 · 主动推送</h2>
    <span style="font-size:12px;color:#999">接口：data.zz.baidu.com/urls</span>
  </div>
  <div class="admin-card-body" style="padding-bottom:0">
    <div class="alert alert-info" style="font-size:12.5px;line-height:1.8">
      通过百度搜索资源平台「普通收录 / 快速收录」API 主动提交链接，缩短收录时间。配置：登录 <a href="https://ziyuan.baidu.com/" target="_blank" rel="noopener" style="color:#0F5FA8;text-decoration:underline">百度搜索资源平台</a> → 资源提交 → 普通收录 → API 提交，复制 Token；站点地址须与平台已验证的站点一致（如 <code>http://dian.ying</code>）。<br>
      开启「内容发布自动推送」后，后台保存文章、资料、理事会成员时自动推送对应页面；也可在「手动推送」里按范围批量提交。
    </div>
    <nav class="admin-tabs" aria-label="百度推送功能切换">
      <?php foreach ($tabs as $tk => $tname): ?>
      <a class="admin-tab<?php echo $tab === $tk ? ' active' : ''; ?>" href="<?php echo e(url('/backend/baidu_push.php?tab=' . $tk)); ?>"><?php echo e($tname); ?></a>
      <?php endforeach; ?>
    </nav>
  </div>
</div>

<?php if ($tab === 'push'): ?>
<div class="admin-card">
  <div class="admin-card-head">
    <h2>手动推送 URL</h2>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
      <button type="button" class="btn btn-outline btn-sm bd-fill" data-scope="all">填入全站链接（<?php echo $totalUrls; ?>）</button>
      <button type="button" class="btn btn-outline btn-sm bd-fill" data-scope="article">仅文章（<?php echo count($groups['article']); ?>）</button>
      <button type="button" class="btn btn-outline btn-sm bd-fill" data-scope="download">资料下载（<?php echo count($groups['download']); ?>）</button>
      <button type="button" class="btn btn-outline btn-sm bd-fill" data-scope="council">理事会成员（<?php echo count($groups['council']); ?>）</button>
      <button type="button" class="btn btn-outline btn-sm bd-fill" data-scope="page">首页与栏目（<?php echo count($groups['page']); ?>）</button>
    </div>
  </div>
  <div class="admin-card-body">
    <form method="post" id="bdPushForm">
      <input type="hidden" name="do" value="push">
      <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
      <div class="form-group full">
        <label>待推送 URL（每行一条完整地址）</label>
        <textarea class="form-control" id="bdUrls" name="urls_text" rows="10" style="height:280px;font-family:Consolas,Monaco,monospace;font-size:12.5px;line-height:1.65" placeholder="每行一个完整 URL，例如：<?php echo e($cfg['site']); ?>/article.php?id=1"><?php echo e(implode("\n", $allUrls)); ?></textarea>
        <span class="form-hint">当前共 <b id="bdUrlCount"><?php echo $totalUrls; ?></b> 条 URL（单次最多 2000 条/批，超过自动分批提交）。推送类型以「推送配置」中保存的为准：<?php echo $cfg['type'] === 'daily' ? '快速收录' : '普通收录'; ?>。</span>
      </div>
      <div class="form-actions">
        <button class="btn btn-primary" type="submit" id="bdPushBtn" <?php echo $cfg['ready'] ? '' : 'disabled'; ?>>立即推送到百度</button>
        <a class="btn btn-outline" href="<?php echo e(url('/backend/baidu_push.php?tab=config')); ?>">修改接口配置</a>
        <?php if (!$cfg['ready']): ?><span class="form-hint">请先到「推送配置」填写并保存站点地址与 Token。</span><?php endif; ?>
      </div>
    </form>
    <?php if ($last): ?>
    <div class="alert <?php echo !empty($last['ok']) ? 'alert-success' : 'alert-error'; ?>" style="margin:16px 0 0;font-size:12.5px">
      最近一次推送：<?php echo e($last['time'] ?? ''); ?> ·
      <?php echo ($last['mode'] ?? '') === 'auto' ? '自动推送' : '手动推送'; ?> ·
      提交 <?php echo (int)($last['count'] ?? 0); ?> 条 / 成功 <?php echo (int)($last['success'] ?? 0); ?> 条 ·
      <?php echo e($last['message'] ?? ''); ?>
    </div>
    <?php endif; ?>
  </div>
</div>

<?php elseif ($tab === 'config'): ?>
<div class="admin-card">
  <div class="admin-card-head"><h2>推送接口配置</h2></div>
  <div class="admin-card-body">
    <form method="post">
      <input type="hidden" name="do" value="save">
      <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
      <div class="form-grid">
        <div class="form-group">
          <label>自动推送开关</label>
          <label style="display:flex;align-items:center;gap:8px;font-weight:400;height:38px"><input type="checkbox" name="enabled" value="1" <?php echo $cfg['enabled'] ? 'checked' : ''; ?>> 开启内容发布自动推送</label>
          <span class="form-hint">开启后，后台保存/上架文章、资料、理事会成员时自动推送对应页面；手动推送不受此开关限制。</span>
        </div>
        <div class="form-group">
          <label>推送类型</label>
          <select class="form-control" name="type">
            <option value="normal"<?php echo $cfg['type'] === 'normal' ? ' selected' : ''; ?>>普通收录（主动推送）</option>
            <option value="daily"<?php echo $cfg['type'] === 'daily' ? ' selected' : ''; ?>>快速收录（type=daily，需已开通权益）</option>
          </select>
          <span class="form-hint">未开通快速收录权益的站点请选择「普通收录」。</span>
        </div>
        <div class="form-group">
          <label>站点地址（site）</label>
          <input class="form-control" name="site" value="<?php echo e($cfg['site']); ?>" placeholder="http://dian.ying">
          <span class="form-hint">必须与百度搜索资源平台已验证的站点地址一致（含 http/https 与 www），推送链接也以该地址为前缀。</span>
        </div>
        <div class="form-group">
          <label>准入密钥 Token</label>
          <input class="form-control" name="token" value="<?php echo e($cfg['token']); ?>" placeholder="在资源平台「普通收录 → API 提交」中获取" autocomplete="off">
          <span class="form-hint">Token 仅保存在本站设置中，用于调用 <code>http://data.zz.baidu.com/urls</code> 接口。</span>
        </div>
      </div>
      <div class="form-actions"><button class="btn btn-primary" type="submit">保存设置</button></div>
    </form>
  </div>
</div>

<?php elseif ($tab === 'sitemap'): ?>
<div class="admin-card">
  <div class="admin-card-head">
    <h2>Sitemap 站点地图</h2>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
      <a class="btn btn-outline btn-sm" href="<?php echo e($smUrl); ?>" target="_blank" rel="noopener">查看 sitemap.xml ↗</a>
      <a class="btn btn-outline btn-sm" href="<?php echo e($cfg['site'] . '/robots.txt'); ?>" target="_blank" rel="noopener">查看 robots.txt ↗</a>
    </div>
  </div>
  <div class="admin-card-body">
    <table class="data-table" style="margin-bottom:16px">
      <tbody>
        <tr><th style="width:160px">Sitemap 地址</th><td><a href="<?php echo e($smUrl); ?>" target="_blank" rel="noopener" style="color:#0F5FA8"><?php echo e($smUrl); ?></a></td></tr>
        <tr><th>收录链接总数</th><td><b><?php echo $totalUrls; ?></b> 条</td></tr>
        <tr><th>链接构成</th><td>
          首页与栏目 <?php echo count($groups['page']); ?> 条 ·
          文章 <?php echo count($groups['article']); ?> 条 ·
          资料下载 <?php echo count($groups['download']); ?> 条 ·
          理事会成员 <?php echo count($groups['council']); ?> 条
        </td></tr>
        <tr><th>robots.txt</th><td>
          <?php if ($robotsOk): ?><span style="color:#04809B">已包含 Sitemap 地址</span>
          <?php elseif (is_file($robotsFile)): ?><span style="color:#8A4B0F">文件存在但未写入 Sitemap，保存一次推送配置即可自动同步</span>
          <?php else: ?><span style="color:#8A4B0F">尚未生成，保存一次推送配置即可自动创建</span><?php endif; ?>
        </td></tr>
      </tbody>
    </table>
    <p class="form-hint" style="line-height:1.8;margin:0 0 18px">
      sitemap.xml 与 sitemap.php 均由站内内容实时生成（伪静态 <code>/sitemap.xml</code>），新增或修改文章、资料、成员后自动更新，无需手动重建。<br>
      可在百度搜索资源平台「资源提交 → Sitemap」提交 <b><?php echo e($smUrl); ?></b>，或在「普通收录 → API 提交」使用上方手动推送。
    </p>
    <form method="post">
      <input type="hidden" name="do" value="save_robots">
      <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
      <div class="form-group">
        <label for="robotsText">robots.txt 内容</label>
        <textarea class="form-control" id="robotsText" name="robots_text" rows="7" style="font-family:Consolas,Monaco,monospace;font-size:12.5px;line-height:1.7"><?php echo e($robotsText); ?></textarea>
        <span class="form-hint">保存后自动追加/同步 <code>Sitemap: <?php echo e($smUrl); ?></code>；建议保留 <code>Disallow: /backend/</code> 与 <code>Disallow: /includes/</code>。</span>
      </div>
      <div class="form-actions"><button class="btn btn-primary" type="submit">保存 robots.txt</button></div>
    </form>
  </div>
</div>

<?php else: ?>
<div class="admin-card">
  <div class="admin-card-head">
    <h2>推送记录（最多保留 50 条）</h2>
    <form method="post" onsubmit="return confirm('确认清空全部推送记录？');" style="margin:0">
      <input type="hidden" name="do" value="clear_logs">
      <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
      <button class="btn btn-outline btn-sm" type="submit" <?php echo $logs ? '' : 'disabled'; ?>>清空记录</button>
    </form>
  </div>
  <div class="admin-card-body">
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>时间</th><th>方式</th><th>提交数</th><th>成功数</th><th>剩余配额</th><th>结果</th><th style="width:36%">说明</th></tr></thead>
        <tbody>
          <?php if (!$logs): ?>
          <tr><td colspan="7" style="text-align:center;color:#999;padding:28px">暂无推送记录</td></tr>
          <?php else: foreach ($logs as $lg): ?>
          <tr>
            <td style="white-space:nowrap"><?php echo e($lg['time'] ?? ''); ?></td>
            <td style="white-space:nowrap"><?php echo ($lg['mode'] ?? '') === 'auto' ? '自动推送' : '手动推送'; ?><?php echo ($lg['type'] ?? '') === 'daily' ? '<br><small style="color:#999">快速收录</small>' : ''; ?></td>
            <td><?php echo (int)($lg['count'] ?? 0); ?></td>
            <td><?php echo (int)($lg['success'] ?? 0); ?></td>
            <td><?php echo isset($lg['remain']) && $lg['remain'] !== null ? (int)$lg['remain'] : '-'; ?></td>
            <td><span class="badge" style="padding:2px 10px;border-radius:10px;font-size:12px;<?php echo !empty($lg['ok']) ? 'background:#E9F4FE;color:#0F5FA8' : 'background:#FEF2F2;color:#A32121'; ?>"><?php echo !empty($lg['ok']) ? '成功' : '失败'; ?></span></td>
            <td style="white-space:normal;word-break:break-all"><?php echo e($lg['message'] ?? ''); ?></td>
          </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php endif; ?>

<script>
(function () {
  var GROUPS = <?php echo json_encode($groups, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
  var ta = document.getElementById('bdUrls');
  var cnt = document.getElementById('bdUrlCount');
  function updateCount() {
    if (!ta || !cnt) return;
    var n = ta.value.split(/\r?\n/).filter(function (s) { return s.trim() !== ''; }).length;
    cnt.textContent = n;
  }
  var fills = document.querySelectorAll('.bd-fill');
  for (var i = 0; i < fills.length; i++) {
    fills[i].addEventListener('click', function () {
      var scope = this.getAttribute('data-scope');
      if (ta && GROUPS[scope]) {
        ta.value = GROUPS[scope].join('\n');
        updateCount();
        ta.focus();
      }
    });
  }
  if (ta) ta.addEventListener('input', updateCount);
  var form = document.getElementById('bdPushForm');
  if (form) {
    form.addEventListener('submit', function (e) {
      var n = ta ? ta.value.split(/\r?\n/).filter(function (s) { return s.trim() !== ''; }).length : 0;
      if (!n) { e.preventDefault(); alert('请先填写至少一条 URL。'); return; }
      if (!confirm('确认推送 ' + n + ' 条 URL 到百度？将消耗百度当日收录配额。')) e.preventDefault();
    });
  }
})();
</script>
<?php admin_footer(); ?>
