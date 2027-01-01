<?php
/**
 * 富文本编辑器图片上传接口（需管理员登录）
 * 返回 wangEditor 约定的 JSON：{ errno: 0, data: { url, alt, href } }
 */
require_once __DIR__ . '/auth.php';

header('Content-Type: application/json; charset=utf-8');

function rte_json($errno, $message = '', $data = null)
{
    echo json_encode(['errno' => $errno, 'message' => $message, 'data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (empty($_SESSION['admin_id'])) {
    rte_json(1, '登录已失效，请重新登录后再上传。');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    rte_json(1, '请求方式不正确。');
}
$token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if ($token === '' || !hash_equals((string)($_SESSION['csrf_token'] ?? ''), $token)) {
    rte_json(1, '页面已过期，请刷新后重试。');
}
if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    rte_json(1, '图片上传失败，请重试。');
}

$file = $_FILES['file'];
if ($file['size'] <= 0 || $file['size'] > 5 * 1024 * 1024) {
    rte_json(1, '图片大小不能超过 5MB。');
}
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$allow = ['jpg' => IMAGETYPE_JPEG, 'jpeg' => IMAGETYPE_JPEG, 'png' => IMAGETYPE_PNG, 'gif' => IMAGETYPE_GIF, 'webp' => IMAGETYPE_WEBP];
$info = @getimagesize($file['tmp_name']);
if (!isset($allow[$ext]) || !$info || $info[2] !== $allow[$ext]) {
    rte_json(1, '仅支持 JPG / PNG / GIF / WEBP 格式的图片。');
}

$dir = SITE_ROOT . '/uploads/editor';
if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
    rte_json(1, '上传目录创建失败，请检查 uploads 目录权限。');
}
$name = 'img_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
if (!@move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
    rte_json(1, '图片保存失败，请检查 uploads/editor 目录权限。');
}

rte_json(0, '', ['url' => url('/uploads/editor/' . $name), 'alt' => '', 'href' => '']);
