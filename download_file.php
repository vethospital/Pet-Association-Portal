<?php
require_once __DIR__ . '/includes/functions.php';

$id = max(0, (int)(isset($_GET['id']) ? $_GET['id'] : 0));
$item = fetch_one('SELECT * FROM downloads WHERE id = ? AND status = 1', [$id]);
if (!$item) {
    http_response_code(404);
    exit('资料不存在或已下线。');
}
$file = SITE_ROOT . '/uploads/files/' . basename($item['file_name']);
if (!is_file($file)) {
    http_response_code(404);
    exit('文件尚未上传，请联系协会秘书处。');
}

q('UPDATE downloads SET downloads = downloads + 1 WHERE id = ?', [$id]);

$downloadName = $item['title'] . '.doc';
header('Content-Type: application/msword; charset=utf-8');
header('Content-Disposition: attachment; filename="' . rawurlencode($item['file_name']) . '"; filename*=UTF-8\'\'' . rawurlencode($downloadName));
header('Content-Length: ' . filesize($file));
header('Cache-Control: no-store');
readfile($file);
exit;
