<?php
require_once __DIR__ . '/layout.php';

$groups = [
    'basic' => [
        'label' => '基础信息',
        'intro' => '协会名称、简称、宗旨标语与登记信息，用于官网头部、页脚与全站标题。',
        'keys'  => ['site_logo', 'site_name', 'site_short', 'site_slogan', 'established', 'supervisor', 'credit_code', 'home_notice_tip'],
    ],
    'contact' => [
        'label' => '联系方式与备案',
        'intro' => '办公地址、电话、邮箱、工作时间、监督热线与备案信息，用于页脚、联系页与监督服务卡片。',
        'keys'  => ['office_address', 'office_phone', 'office_fax', 'office_email', 'office_hours', 'report_phone', 'icp_no', 'police_no', 'police_code', 'copyright'],
    ],
    'council' => [
        'label' => '理事会信息',
        'intro' => '理事会届次、任期与组成说明，用于协会概况、理事会页面与首页协会简介。',
        'keys'  => ['council_term', 'council_term_period', 'council_intro'],
    ],
    'theme' => [
        'label' => '主题配色',
        'intro' => '选择官网前台与后台的主色调，保存后全站同步切换。',
        'keys'  => ['site_theme'],
    ],
    'system' => [
        'label' => '系统参数',
        'intro' => '前台地址模式与搜索引擎站长验证码。各页面的关键词与描述由「SEO 设置」独立维护。',
        'keys'  => ['rewrite_mode', 'seo_baidu_verify', 'seo_bing_verify', 'seo_google_verify'],
    ],
];

$tab = isset($_GET['tab']) ? (string)$_GET['tab'] : 'basic';
if (!isset($groups[$tab])) $tab = 'basic';

// POST 处理先于页面输出，保证跳转提示正常
$logoError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) redirect_with_msg(url('/backend/settings.php?tab=' . $tab), '会话已过期，请重试。', 'error');

    // 站点 LOGO 上传 / 恢复默认（仅基础信息标签）
    if ($tab === 'basic') {
        $logoDir = SITE_ROOT . '/uploads/logo';
        $curLogo = trim((string)setting('site_logo', ''));
        $removeCurLogo = function () use ($curLogo) {
            if ($curLogo !== '' && strpos($curLogo, 'uploads/logo/') === 0 && is_file(SITE_ROOT . '/' . $curLogo)) {
                @unlink(SITE_ROOT . '/' . $curLogo);
            }
        };
        if (!empty($_POST['site_logo_reset'])) {
            $removeCurLogo();
            setting_save('site_logo', '');
            $curLogo = '';
        }
        if (isset($_FILES['site_logo_file']) && $_FILES['site_logo_file']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['site_logo_file']['name'], PATHINFO_EXTENSION));
            $allow = ['jpg' => IMAGETYPE_JPEG, 'jpeg' => IMAGETYPE_JPEG, 'png' => IMAGETYPE_PNG, 'webp' => IMAGETYPE_WEBP, 'gif' => IMAGETYPE_GIF, 'svg' => 'svg'];
            $info = @getimagesize($_FILES['site_logo_file']['tmp_name']);
            if ($ext === 'svg') {
                $svg = (string)@file_get_contents($_FILES['site_logo_file']['tmp_name']);
                $valid = $svg !== '' && stripos($svg, '<svg') !== false && !preg_match('~<script|onload\s*=|javascript:~i', $svg);
                if (!$valid) $logoError = 'SVG 文件内容不合法，请更换文件。';
            } elseif (!isset($allow[$ext]) || !$info || $info[2] !== $allow[$ext]) {
                $logoError = 'LOGO 仅支持 JPG / PNG / WEBP / GIF / SVG 格式。';
            }
            if ($logoError === '' && $_FILES['site_logo_file']['size'] > 2 * 1024 * 1024) {
                $logoError = 'LOGO 文件不能超过 2MB。';
            } elseif ($logoError === '' && !is_dir($logoDir) && !@mkdir($logoDir, 0755, true)) {
                $logoError = '上传目录创建失败，请检查 uploads 目录权限。';
            } elseif ($logoError === '') {
                $fn = 'logo_' . date('YmdHis') . '_' . mt_rand(1000, 9999) . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
                if (@move_uploaded_file($_FILES['site_logo_file']['tmp_name'], $logoDir . '/' . $fn)) {
                    $removeCurLogo();
                    setting_save('site_logo', 'uploads/logo/' . $fn);
                    $curLogo = 'uploads/logo/' . $fn;
                } else {
                    $logoError = 'LOGO 上传失败，请检查 uploads/logo 目录权限。';
                }
            }
        } elseif (isset($_FILES['site_logo_file']) && $_FILES['site_logo_file']['error'] !== UPLOAD_ERR_NO_FILE) {
            $logoError = 'LOGO 上传失败（错误码 ' . (int)$_FILES['site_logo_file']['error'] . '），请重试。';
        }
    }

    $allowed = $groups[$tab]['keys'];
    foreach (($_POST['settings'] ?? []) as $key => $value) {
        if ($key === 'site_logo' || !in_array($key, $allowed, true)) continue;
        $val = trim((string)$value);
        if ($key === 'site_theme') {
            $themes = site_themes();
            if (!isset($themes[$val])) continue;
        }
        q('UPDATE settings SET setting_value = ? WHERE setting_key = ?', [$val, $key]);
    }
    if ($logoError === '') {
        redirect_with_msg(url('/backend/settings.php?tab=' . $tab), $groups[$tab]['label'] . '已保存并同步至前台。');
    }
}

admin_header('协会信息设置', 'settings');

$all = [];
foreach (fetch_all('SELECT * FROM settings') as $r) $all[$r['setting_key']] = $r;
$fullKeys = ['site_logo', 'site_theme', 'site_name', 'site_slogan', 'office_address', 'office_hours', 'copyright', 'police_no', 'police_code', 'credit_code', 'supervisor', 'home_notice_tip', 'council_intro'];
$textKeys = ['home_notice_tip', 'council_intro'];
?>
<div class="admin-card" style="margin-bottom:16px">
  <div class="admin-card-head">
    <h2>协会信息设置</h2>
    <span style="font-size:12px;color:#999">修改后实时同步至官网前台</span>
  </div>
  <div class="admin-card-body" style="padding-bottom:0">
    <div class="alert alert-info" style="font-size:12.5px;line-height:1.8">
      正式上线前请核对办公地址、电话、邮箱、统一社会信用代码及备案号等登记信息。各页面关键词与描述请前往 <a href="<?php echo e(url('/backend/seo.php')); ?>" style="color:#0F5FA8;text-decoration:underline">SEO 设置</a>；站长验证码在「系统参数」；百度推送在 <a href="<?php echo e(url('/backend/baidu_push.php')); ?>" style="color:#0F5FA8;text-decoration:underline">百度推送</a> 页面维护。
    </div>
    <nav class="admin-tabs" aria-label="协会信息设置分类">
      <?php foreach ($groups as $gk => $g): ?>
      <a class="admin-tab<?php echo $tab === $gk ? ' active' : ''; ?>" href="<?php echo e(url('/backend/settings.php?tab=' . $gk)); ?>"><?php echo e($g['label']); ?></a>
      <?php endforeach; ?>
    </nav>
  </div>
</div>

<div class="admin-card">
  <div class="admin-card-head">
    <h2><?php echo e($groups[$tab]['label']); ?></h2>
    <span style="font-size:12px;color:#999"><?php echo e($groups[$tab]['intro']); ?></span>
  </div>
  <div class="admin-card-body">
    <?php if ($logoError !== ''): ?><?php echo admin_toast_html($logoError, 'error'); ?><?php endif; ?>
    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
      <div class="form-grid">
        <?php foreach ($groups[$tab]['keys'] as $key):
          if (!isset($all[$key])) continue;
          $r = $all[$key];
          $label = $r['setting_label'] !== '' ? $r['setting_label'] : $key;
          $val = (string)$r['setting_value'];
        ?>
        <div class="form-group<?php echo in_array($key, $fullKeys, true) ? ' full' : ''; ?>">
          <label for="set_<?php echo e($key); ?>"><?php echo e($label); ?></label>
          <?php if ($key === 'site_theme'):
            $curTheme = site_theme();
          ?>
            <div class="theme-options">
              <?php foreach (site_themes() as $tk => $t): ?>
              <label class="theme-option<?php echo $tk === $curTheme ? ' on' : ''; ?>">
                <input type="radio" name="settings[site_theme]" value="<?php echo e($tk); ?>"<?php echo $tk === $curTheme ? ' checked' : ''; ?>>
                <span class="theme-preview" style="background:<?php echo e($t['bg']); ?>;border-color:#E3E6EB">
                  <span class="theme-bar" style="background:<?php echo e($t['primary']); ?>"></span>
                  <span class="theme-line" style="background:<?php echo e($t['text']); ?>"></span>
                  <span class="theme-line short" style="background:<?php echo e($t['text']); ?>"></span>
                  <span class="theme-foot">
                    <span class="theme-btn" style="background:<?php echo e($t['primary']); ?>"></span>
                    <span class="theme-accent" style="background:<?php echo e($t['accent']); ?>"></span>
                  </span>
                </span>
                <span class="theme-info">
                  <strong><?php echo e($t['name']); ?></strong>
                  <small><?php echo e($t['desc']); ?></small>
                  <span class="theme-tags"><?php foreach ($t['tags'] as $tg): ?><i><?php echo e($tg); ?></i><?php endforeach; ?></span>
                </span>
              </label>
              <?php endforeach; ?>
            </div>
            <span class="form-hint">选中后点击下方「保存设置」即可生效：官网前台所有页面（页头、按钮、链接、卡片、表单、页脚）与后台界面同步切换配色；默认「经典商务蓝」。</span>
          <?php elseif ($key === 'site_logo'): ?>
            <div class="logo-upload">
              <div class="logo-preview"><img src="<?php echo e(site_logo_url()); ?>" alt="站点 LOGO 预览"></div>
              <div class="logo-upload-main">
                <input class="form-control" type="file" id="set_site_logo" name="site_logo_file" accept=".jpg,.jpeg,.png,.webp,.gif,.svg,image/*">
                <label class="logo-reset"><input type="checkbox" name="site_logo_reset" value="1"> 恢复默认会徽（logo.svg）</label>
                <span class="form-hint">支持 JPG / PNG / WEBP / GIF / SVG，不超过 2MB，建议正方形（≥ 128×128，透明底更佳）。上传后同步替换官网页头、页脚、浏览器图标、后台侧栏与登录页 LOGO、结构化数据中的 logo。<?php echo $val !== '' ? '当前使用上传的 LOGO：' . e($val) : '当前使用默认会徽 logo.svg。'; ?></span>
              </div>
            </div>
          <?php elseif ($key === 'rewrite_mode'): ?>
            <select class="form-control" id="set_<?php echo e($key); ?>" name="settings[rewrite_mode]">
              <option value="1" <?php echo $val === '1' ? 'selected' : ''; ?>>开启（前台使用 .html 伪静态地址）</option>
              <option value="0" <?php echo $val === '0' ? 'selected' : ''; ?>>关闭（前台使用 .php 动态地址）</option>
            </select>
            <span class="form-hint">开启后文章为 /article/编号.html，栏目为 /category/栏目.html，旧 .php 地址自动 301 跳转；需服务器已配置伪静态规则（已预置）。</span>
          <?php elseif (in_array($key, $textKeys, true)): ?>
            <textarea class="form-control" id="set_<?php echo e($key); ?>" name="settings[<?php echo e($key); ?>]" style="min-height:84px"><?php echo e($val); ?></textarea>
          <?php else: ?>
            <input class="form-control" id="set_<?php echo e($key); ?>" name="settings[<?php echo e($key); ?>]" value="<?php echo e($val); ?>">
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
      <?php if ($tab === 'system'): ?>
      <p class="form-hint" style="margin-top:12px;line-height:1.8">
        其他系统配置：<a href="<?php echo e(url('/backend/seo.php')); ?>" style="color:#0F5FA8">SEO 设置</a>（各页面关键词与描述）·
        <a href="<?php echo e(url('/backend/baidu_push.php')); ?>" style="color:#0F5FA8">百度推送</a>（主动推送配置、手动推送、Sitemap、推送记录）·
        <a href="<?php echo e(url('/backend/admins.php')); ?>" style="color:#0F5FA8">管理员账号</a>
      </p>
      <?php endif; ?>
      <div class="form-actions"><button class="btn btn-primary" type="submit">保存设置</button></div>
    </form>
  </div>
</div>
<?php if ($tab === 'theme'): ?>
<script>
(function () {
  Array.prototype.forEach.call(document.querySelectorAll('.theme-option input'), function (r) {
    r.addEventListener('change', function () {
      Array.prototype.forEach.call(document.querySelectorAll('.theme-option'), function (o) {
        o.classList.toggle('on', o.querySelector('input').checked);
      });
    });
  });
})();
</script>
<?php endif; ?>
<?php admin_footer(); ?>
