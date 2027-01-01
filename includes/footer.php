<?php
require_once __DIR__ . '/functions.php';

// 友情链接（后台上传维护；表不存在时静默降级，不影响页面渲染）
$linkGroups = [];
try {
    foreach (fetch_all('SELECT * FROM friend_links WHERE status = 1 ORDER BY sort_order ASC, id ASC') as $lk) {
        $g = trim($lk['group_name']) !== '' ? trim($lk['group_name']) : '友情链接';
        $linkGroups[$g][] = $lk;
    }
} catch (Throwable $e) {
    $linkGroups = [];
}

// 页脚备案信息：ICP 备案号 + 公安备案号（链接到公安备案查询）
$icpNo = trim((string)setting('icp_no', ''));
$policeNo = trim((string)setting('police_no', ''));
$policeCode = preg_replace('/\D+/', '', (string)setting('police_code', ''));
if ($policeNo === '' && $policeCode !== '') $policeNo = '贵公网安备 ' . $policeCode . '号';
$policeHref = 'https://beian.mps.gov.cn/#/query/webSearch?code=' . rawurlencode($policeCode);
?>
<div id="backTop" title="返回顶部" style="display:none;position:fixed;right:22px;bottom:28px;z-index:99;width:40px;height:40px;line-height:40px;text-align:center;background:var(--brand);color:#fff;cursor:pointer;border-radius:2px;box-shadow:0 3px 12px rgba(0,0,0,.2);font-size:18px;">↑</div>

<footer class="site-footer">
  <?php if ($linkGroups): ?>
  <div class="footer-links">
    <div class="container">
      <div class="footer-links-title"><span>友情链接</span><small>FRIENDLY LINKS</small></div>
      <div class="footer-links-groups">
        <?php foreach ($linkGroups as $groupName => $items): ?>
        <div class="fl-group">
          <span class="fl-label"><?php echo e($groupName); ?></span>
          <div class="fl-items">
            <?php foreach ($items as $lk): ?>
            <a href="<?php echo e($lk['url']); ?>" target="_blank" rel="noopener noreferrer"><?php echo e($lk['name']); ?></a>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <div class="footer-main">
    <div class="container">
      <div class="footer-grid">
        <div class="footer-about">
          <div class="footer-brand">
            <img src="<?php echo e(site_logo_url()); ?>" alt="协会会徽">
            <div class="footer-brand-txt">
              <h2><?php echo e(setting('site_name')); ?></h2>
              <p class="footer-brand-en">Guiyang Pet Clinical Industry Self-Discipline Association</p>
              <p class="footer-brand-desc"><?php echo e(setting('site_slogan')); ?></p>
            </div>
          </div>
          <div class="footer-hotline">
            <div class="footer-hotline-txt">
              <span>行业自律监督热线</span>
              <strong><?php echo e(setting('report_phone')); ?></strong>
            </div>
          </div> 
          <p class="footer-tip">
            <span>建议您使用 Microsoft Edge、Firefox、360 极速版等主流浏览器浏览本网站</span>
            <span>技术支持：<a href="<?php echo e(url('https://cloud.ackpet.com/')); ?>">贵州多彩云计算机系统有限公司</a></span>
          </p>
        </div>
        <div class="footer-col">
          <h3>办事服务</h3>
          <ul>
            <li><a href="<?php echo e(url('/service.php')); ?>">自助服务大厅</a></li>
            <li><a href="<?php echo e(url('/join.php')); ?>">单位会员入会申请</a></li>
            <li><a href="<?php echo e(url('/report.php')); ?>">行业违规线索反映</a></li>
            <li><a href="<?php echo e(url('/download.php')); ?>">资料下载</a></li>
          </ul>
        </div>
        <div class="footer-col footer-contact">
          <h3>联系方式</h3>
          <p><em>地址</em><?php echo e(setting('office_address')); ?></p>
          <p><em>电话</em><?php echo e(setting('office_phone')); ?></p>
          <p><em>邮箱</em><?php echo e(setting('office_email')); ?></p>
          <p><em>时间</em><?php echo e(setting('office_hours')); ?></p>
        </div>
      </div>
    </div>
  </div>

  <div class="footer-bottom">
    <div class="container footer-bottom-inner">
      <p class="fb-copy">
        <span><?php echo e(setting('copyright')); ?></span>
        <?php if ($icpNo !== ''): ?>
        <span class="fb-sep">|</span><a href="https://beian.miit.gov.cn/" target="_blank" rel="noopener noreferrer" data-external-skip><?php echo e($icpNo); ?></a>
        <?php endif; ?>
        <?php if ($policeNo !== ''): ?>
        <span class="fb-sep">|</span><a class="fb-police" href="<?php echo e($policeHref); ?>" target="_blank" rel="noopener noreferrer" data-external-skip title="全国互联网安全管理服务平台"><svg class="fb-police-ico" viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path d="M12 2 4 5v6c0 5 3.4 9.4 8 11 4.6-1.6 8-6 8-11V5l-8-3z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><path d="M8.5 12.2l2.4 2.4 4.6-4.8" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg><?php echo e($policeNo); ?></a>
        <?php endif; ?>
		<span class="fb-sep">|</span>统一社会信用代码：<?php echo e(setting('credit_code')); ?>
      </p>
      <p class="fb-links">
        <a href="<?php echo e(url('/index.php')); ?>">网站首页</a>
        <a href="<?php echo e(url('/sitemap.php')); ?>">网站地图</a>
        <a href="<?php echo e(url('/category.php?slug=policy')); ?>">政策法规</a> 
        <a href="<?php echo e(BASE_URL . '/sitemap.xml'); ?>" target="_blank" rel="noopener">XML 地图</a>
 
      </p>
    </div>
  </div>
</footer>

<script>
window.HERO_SLIDES = <?php echo isset($heroSlidesJson) ? $heroSlidesJson : '[]'; ?>;
</script>
<script src="<?php echo e(asset_url('/assets/js/main.js')); ?>"></script>
<script src="<?php echo e(asset_url('/assets/js/accessibility.js')); ?>"></script>
</body>
</html>
