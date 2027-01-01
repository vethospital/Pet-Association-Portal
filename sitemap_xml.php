<?php
/**
 * XML 站点地图：/sitemap.xml（伪静态到本文件）
 * 页面清单由 site_url_list() 统一生成（与后台百度推送共用）
 */
require_once __DIR__ . '/includes/functions.php';

header('Content-Type: application/xml; charset=UTF-8');

$scheme = 'http';
if ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)) {
    $scheme = 'https';
}
$host = isset($_SERVER['HTTP_HOST']) && $_SERVER['HTTP_HOST'] !== '' ? $_SERVER['HTTP_HOST'] : 'localhost';
$basePath = rtrim(BASE_URL, '/');
$origin = $scheme . '://' . $host . $basePath;

$entries = site_url_list($origin);

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($entries as $e) {
    echo "  <url>\n";
    echo '    <loc>' . htmlspecialchars($e['loc'], ENT_QUOTES | ENT_XML1, 'UTF-8') . "</loc>\n";
    if (!empty($e['lastmod'])) echo '    <lastmod>' . $e['lastmod'] . "</lastmod>\n";
    echo '    <changefreq>' . $e['freq'] . "</changefreq>\n";
    echo '    <priority>' . $e['priority'] . "</priority>\n";
    echo "  </url>\n";
}
echo '</urlset>' . "\n";
