<?php
/**
 * 简单测试登录文件
 * 访问此文件将自动登录数据库中的第一个用户账号
 * 兼容低版本PHP
 */

// 引入公共函数库
require_once './includes/functions.php';

// 设置日志文件
$logFile = './logs/simple_login_' . date('Ymd') . '.log';
safeLogWrite($logFile, "访问简单登录页面 - IP: " . $_SERVER['REMOTE_ADDR']);

// 连接数据库
$db = Database::getInstance();
$conn = $db->getConnection();

if (!$conn) {
    die("数据库连接失败");
}

// 获取第一个用户
$sql = "SELECT * FROM users ORDER BY id ASC LIMIT 1";
$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    $user = $result->fetch_assoc();
    
    // 设置会话
    $_SESSION['user_id'] = $user['id'];
    if (isset($user['openid'])) {
        $_SESSION['openid'] = $user['openid'];
    } else {
        $_SESSION['openid'] = '';
    }
    
    if (isset($user['nickname'])) {
        $_SESSION['nickname'] = $user['nickname'];
    } else {
        $_SESSION['nickname'] = 'Test User';
    }
    
    if (isset($user['username']) && !empty($user['username'])) {
        $_SESSION['username'] = $user['username'];
    } else if (isset($user['nickname']) && !empty($user['nickname'])) {
        $_SESSION['username'] = $user['nickname'];
    } else {
        $_SESSION['username'] = 'Test User';
    }
    
    if (isset($user['avatar'])) {
        $_SESSION['avatar'] = $user['avatar'];
    } else {
        $_SESSION['avatar'] = './assets/images/avatar.jpg';
    }
    
    $_SESSION['is_logged_in'] = true;
    
    // 记录成功信息
    safeLogWrite($logFile, "测试登录成功 - 用户ID: " . $user['id']);
    
    // 简单输出
    echo "<h1>测试登录成功</h1>";
    echo "<p>用户ID: " . $user['id'] . "</p>";
    
    // 用户昵称
    echo "<p>昵称: ";
    if (isset($user['nickname'])) {
        echo $user['nickname'];
    } else {
        echo "未设置";
    }
    echo "</p>";
    
    // 跳转链接
    echo "<p><a href='./moments.php'>进入朋友圈</a> | ";
    echo "<a href='./vip.php'>开通VIP</a> | ";
    echo "<a href='./profile.php'>个人中心</a></p>";
    
    // 自动跳转
    echo "<script>setTimeout(function() { window.location.href = './moments.php'; }, 2000);</script>";
} else {
    // 获取用户失败
    safeLogWrite($logFile, "获取用户失败 - 未找到用户");
    echo "<h1>测试登录失败</h1>";
    echo "<p>未找到任何用户账号，请确保数据库中存在用户记录。</p>";
    echo "<p><a href='./index.php'>返回首页</a></p>";
}
?>
