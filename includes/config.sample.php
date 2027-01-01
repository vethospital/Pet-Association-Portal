<?php
/**
 * 贵阳市宠物诊疗行业自律协会 官网配置模板
 * 部署时复制为 includes/config.php 并填写实际数据库信息；
 * 使用 install.php 安装时会自动生成该文件，无需手动复制。
 */
date_default_timezone_set('Asia/Shanghai');

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'your_database');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'your_db_password');
define('DB_CHARSET', 'utf8mb4');

define('SITE_ROOT', dirname(__DIR__));
define('BASE_URL', ''); // 站点部署在根目录，如需子目录可填写如 /xiehui
define('ADMIN_PATH', BASE_URL . '/backend');

// 宝塔伪静态规则所在目录：前台伪静态地址按这里的 rewrite 规则自动生成（换服务器时改这一行即可）
define('REWRITE_RULE_DIR', 'D:/BtSoft/nginx/conf/rewrite/' . basename(SITE_ROOT));

// 会话安全设置
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
