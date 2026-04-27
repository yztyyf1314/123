<?php
/**
 * 会话恢复脚本 - 专门用于iOS微信浏览器的会话恢复
 * 处理从localStorage保存的用户数据，重建会话状态
 */

// 必须在session_start前设置会话参数
ini_set('session.cookie_path', '/');
ini_set('session.cookie_lifetime', '86400'); // 24小时
ini_set('session.gc_maxlifetime', '86400');  // 24小时
ini_set('session.use_cookies', '1');
ini_set('session.use_only_cookies', '0'); // 允许URL传递会话ID
ini_set('session.use_trans_sid', '1'); // 开启URL重写

// 引入公共函数库
require_once './includes/functions.php';

// 确保日志目录存在
if (!file_exists('./logs/')) {
    mkdir('./logs/', 0755, true);
}

// 日志文件路径
$logFile = './logs/restore_session_' . date('Ymd') . '.log';

// 检查是否有指定会话ID
if (isset($_GET['sid'])) {
    // 使用传入的会话ID
    $sid = $_GET['sid'];
    session_id($sid);
    safeLogWrite($logFile, "使用传入的会话ID: " . $sid);
}

// 启动会话
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// 记录请求信息
$requestInfo = [
    'SERVER' => [
        'REMOTE_ADDR' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        'HTTP_USER_AGENT' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
        'REQUEST_URI' => $_SERVER['REQUEST_URI'] ?? 'unknown',
    ],
    'GET' => $_GET,
    'SESSION_ID' => session_id(),
    'SESSION' => $_SESSION
];
safeLogWrite($logFile, "会话恢复请求 - " . date('Y-m-d H:i:s') . " - 详细信息: " . json_encode($requestInfo, JSON_UNESCAPED_UNICODE));

// 检查是否有必要的参数
if (!isset($_GET['user_id']) || !isset($_GET['openid'])) {
    safeLogWrite($logFile, "缺少必要参数，无法恢复会话");
    header('Location: ./index.php?error=' . urlencode('缺少必要参数，无法恢复会话'));
    exit;
}

// 从请求参数获取用户信息
$userId = $_GET['user_id'];
$username = $_GET['username'] ?? '';
$openid = $_GET['openid'];
$avatar = $_GET['avatar'] ?? './assets/images/avatar.jpg';

// 记录恢复的用户信息
safeLogWrite($logFile, "尝试恢复用户信息 - 用户ID: " . $userId . ", OpenID: " . $openid);

// 验证用户信息有效性
if (function_exists('getUserInfo') && $userId && is_numeric($userId)) {
    $userInfo = getUserInfo($userId);
    if ($userInfo && isset($userInfo['openid']) && $userInfo['openid'] === $openid) {
        // 数据库验证成功，使用数据库中的用户信息
        safeLogWrite($logFile, "数据库验证成功，使用数据库数据");
        $username = $userInfo['nickname'] ?? $username;
        $avatar = $userInfo['avatar'] ?? $avatar;
        
        // 恢复会话变量
        $_SESSION['user_id'] = $userId;
        $_SESSION['openid'] = $openid;
        $_SESSION['username'] = $username;
        $_SESSION['avatar'] = $avatar;
        $_SESSION['is_logged_in'] = true;
        
        // 检查VIP状态
        if (isset($userInfo['is_vip']) && $userInfo['is_vip'] == 1 && 
            isset($userInfo['vip_expire_time']) && strtotime($userInfo['vip_expire_time']) > time()) {
            $_SESSION['is_vip'] = true;
            $_SESSION['vip_expire'] = $userInfo['vip_expire_time'];
        } else {
            $_SESSION['is_vip'] = false;
            $_SESSION['vip_expire'] = null;
        }
        
        safeLogWrite($logFile, "会话恢复成功 - 用户ID: " . $userId . ", 用户名: " . $username);
    } else {
        // 数据库验证失败，但仍使用传入的参数恢复基本会话
        safeLogWrite($logFile, "数据库验证失败，使用传入的参数恢复基本会话");
        $_SESSION['user_id'] = $userId;
        $_SESSION['openid'] = $openid;
        $_SESSION['username'] = $username ?: 'user_' . substr($openid, -6);
        $_SESSION['avatar'] = $avatar;
        $_SESSION['is_logged_in'] = true;
        $_SESSION['is_temp_user'] = true;
    }
} else {
    // 无法验证，直接使用传入的参数
    safeLogWrite($logFile, "无法进行数据库验证，直接使用传入的参数");
    $_SESSION['user_id'] = $userId;
    $_SESSION['openid'] = $openid;
    $_SESSION['username'] = $username ?: 'user_' . substr($openid, -6);
    $_SESSION['avatar'] = $avatar;
    $_SESSION['is_logged_in'] = true;
    $_SESSION['is_temp_user'] = true;
}

// 记录会话状态
safeLogWrite($logFile, "会话状态: " . json_encode($_SESSION, JSON_UNESCAPED_UNICODE));

// 重定向到朋友圈页面
header('Location: ./moments.php');
exit;
?>
