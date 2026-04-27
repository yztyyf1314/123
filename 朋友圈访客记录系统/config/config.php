<?php
/**
 * 系统配置文件
 */

// 定义系统路径
define('ROOT_PATH', dirname(dirname(__FILE__))); // 根目录路径
define('INCLUDE_PATH', ROOT_PATH . '/includes'); // 包含文件路径
define('TEMPLATE_PATH', ROOT_PATH . '/templates'); // 模板文件路径
define('UPLOAD_PATH', ROOT_PATH . '/uploads'); // 上传文件路径
define('ADMIN_PATH', ROOT_PATH . '/admin'); // 后台路径

// 定义URL路径
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$domain = $_SERVER['HTTP_HOST'];
$rootUrl = $protocol . $domain;

define('ROOT_URL', $rootUrl); // 网站根URL
define('ADMIN_URL', ROOT_URL . '/admin'); // 后台URL
define('UPLOAD_URL', ROOT_URL . '/uploads'); // 上传文件URL

// 时区设置
date_default_timezone_set('Asia/Shanghai');

// 错误报告设置
ini_set('display_errors', 1);
error_reporting(E_ALL & ~E_NOTICE);

// 会话设置
session_start();

/**
 * 获取系统配置
 * @param string $key 配置键名
 * @return mixed 配置值
 */
function getConfig($key) {
    require_once ROOT_PATH . '/config/database.php';
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    $key = $db->escapeString($key);
    $sql = "SELECT value FROM configs WHERE `key` = '{$key}' LIMIT 1";
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        return $row['value'];
    }
    
    return null;
}

/**
 * 更新系统配置
 * @param string $key 配置键名
 * @param string $value 配置值
 * @return bool 是否成功
 */
function updateConfig($key, $value) {
    require_once ROOT_PATH . '/config/database.php';
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    $key = $db->escapeString($key);
    $value = $db->escapeString($value);
    
    // 检查配置是否存在
    $sql = "SELECT id FROM configs WHERE `key` = '{$key}' LIMIT 1";
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows > 0) {
        // 更新配置
        $sql = "UPDATE configs SET value = '{$value}' WHERE `key` = '{$key}'";
    } else {
        // 插入配置
        $sql = "INSERT INTO configs (`key`, value) VALUES ('{$key}', '{$value}')";
    }
    
    return $conn->query($sql);
}