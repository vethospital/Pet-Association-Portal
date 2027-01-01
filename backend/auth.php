<?php
require_once __DIR__ . '/../includes/functions.php';

function admin_required()
{
    if (empty($_SESSION['admin_id'])) {
        header('Location: ' . url('/backend/login.php'));
        exit;
    }
}

function admin_toast_html($msg, $type = 'success')
{
    $isErr = $type === 'error';
    return '<div class="admin-toast admin-toast-' . ($isErr ? 'error' : 'success') . '" data-toast="1" role="status" aria-live="polite">'
        . '<span class="toast-ico">' . ($isErr ? '!' : '✓') . '</span>'
        . '<span>' . e($msg) . '</span></div>';
}

function current_admin()
{
    if (empty($_SESSION['admin_id'])) return null;
    return fetch_one('SELECT id, username, realname, role, status FROM admins WHERE id = ?', [(int)$_SESSION['admin_id']]);
}
