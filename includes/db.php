<?php
require_once __DIR__ . '/config.php';

/**
 * PDO 数据库连接单例
 */
function db()
{
    static $pdo = null;
    if ($pdo === null) {
        $port = defined('DB_PORT') ? DB_PORT : '3306';
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . $port . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            http_response_code(500);
            exit('数据库连接失败，请联系网站管理员。');
        }
    }
    return $pdo;
}

function q($sql, $params = [])
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function fetch_all($sql, $params = [])
{
    return q($sql, $params)->fetchAll();
}

function fetch_one($sql, $params = [])
{
    return q($sql, $params)->fetch();
}

function insert_row($table, $data)
{
    $fields = array_keys($data);
    $placeholders = array_fill(0, count($fields), '?');
    $sql = 'INSERT INTO `' . $table . '` (`' . implode('`,`', $fields) . '`) VALUES (' . implode(',', $placeholders) . ')';
    q($sql, array_values($data));
    return (int)db()->lastInsertId();
}

function update_row($table, $data, $where, $whereParams = [])
{
    $sets = [];
    foreach (array_keys($data) as $f) {
        $sets[] = '`' . $f . '` = ?';
    }
    $sql = 'UPDATE `' . $table . '` SET ' . implode(',', $sets) . ' WHERE ' . $where;
    return q($sql, array_merge(array_values($data), $whereParams))->rowCount();
}
