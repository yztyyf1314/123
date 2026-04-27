<?php
/**
 * 微信登录回调处理
 * 适配第三方平台API返回的数据格式，获取用户头像、昵称和OpenID
 */

// 引入公共函数库
require_once './includes/functions.php';

// 检查是否已经启动session
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// 创建日志目录
if (!file_exists('./logs/')) {
    mkdir('./logs/', 0755, true);
}

// 日志文件路径
$logFile = './logs/wechat_callback_' . date('Ymd') . '.log';
safeLogWrite($logFile, "接收微信回调 - " . date('Y-m-d H:i:s') . " - IP: " . $_SERVER['REMOTE_ADDR'] . " - SESSION ID: " . session_id());

// 记录所有GET参数
safeLogWrite($logFile, "接收到的参数: " . json_encode($_GET));

// 检查必要参数
$code = isset($_GET['code']) ? $_GET['code'] : '';
$state = isset($_GET['state']) ? $_GET['state'] : '';

// 检查state值，防止CSRF攻击
$savedState = isset($_SESSION['wx_state']) ? $_SESSION['wx_state'] : '';
if (empty($savedState) || $savedState != $state) {
    safeLogWrite($logFile, "警告: state不匹配，可能是CSRF攻击。收到: $state, 保存的: $savedState");
    header("Location: index.php?error=" . urlencode("登录验证失败，请重试"));
    exit;
}

if (empty($code)) {
    safeLogWrite($logFile, "错误: 缺少code参数");
    header("Location: index.php?error=" . urlencode("授权失败，缺少必要参数"));
    exit;
}

safeLogWrite($logFile, "获取到code: " . $code);

// 第一步：使用code获取access_token和openid
$tokenUrl = "https://api.weixin.qq.com/sns/oauth2/access_token?appid={$appid}&secret={$appsecret}&code={$code}&grant_type=authorization_code";
safeLogWrite($logFile, "请求access_token URL: " . $tokenUrl);

// 获取当前设备的User-Agent
$userAgent = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : 'Mozilla/5.0';
$isAndroid = strpos($userAgent, 'Android') !== false;

safeLogWrite($logFile, "当前设备User-Agent: {$userAgent}");
safeLogWrite($logFile, "是否安卓设备: " . ($isAndroid ? '是' : '否'));

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $tokenUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, FALSE);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
curl_setopt($ch, CURLOPT_USERAGENT, $userAgent); // 设置User-Agent
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true); // 允许自动跟随重定向

// 如果是安卓设备，增加额外的请求头
// 安卓微信浏览器可能需要这些额外的头信息
if ($isAndroid) {
    $headers = [
        'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8',
        'Accept-Language: zh-CN,zh;q=0.8,en;q=0.6',
        'Connection: keep-alive',
        'Cache-Control: max-age=0',
        'Upgrade-Insecure-Requests: 1'
    ];
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
}

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

// 记录HTTP状态码
safeLogWrite($logFile, "HTTP状态码: {$httpCode}");

if ($response === false) {
    safeLogWrite($logFile, "请求用户信息失败: " . $error);
    header("Location: index.php?error=" . urlencode("获取用户信息失败，请重试"));
    exit;
}

safeLogWrite($logFile, "access_token响应: " . $response);

$tokenInfo = json_decode($response, true);
if (!$tokenInfo || !isset($tokenInfo['access_token']) || !isset($tokenInfo['openid'])) {
    safeLogWrite($logFile, "解析access_token失败");
    header("Location: index.php?error=" . urlencode("获取用户信息失败，请重试"));
    exit;
}

$access_token = $tokenInfo['access_token'];
$openid = $tokenInfo['openid'];

// 第二步：使用access_token和openid获取用户信息
$userInfoUrl = "https://api.weixin.qq.com/sns/userinfo?access_token={$access_token}&openid={$openid}&lang=zh_CN";
safeLogWrite($logFile, "请求用户信息 URL: " . $userInfoUrl);

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $userInfoUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, FALSE);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
curl_setopt($ch, CURLOPT_USERAGENT, $userAgent); // 设置User-Agent
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true); // 允许自动跟随重定向

// 如果是安卓设备，增加额外的请求头
if ($isAndroid) {
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
}

$userResponse = curl_exec($ch);
$userHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

// 记录HTTP状态码
safeLogWrite($logFile, "用户信息HTTP状态码: {$userHttpCode}");

if ($userResponse === false) {
    safeLogWrite($logFile, "请求用户信息失败: " . $error);
    header("Location: index.php?error=" . urlencode("获取用户信息失败，请重试"));
    exit;
}

safeLogWrite($logFile, "用户信息响应: " . $userResponse);

$userInfo = json_decode($userResponse, true);
if (!$userInfo || !isset($userInfo['openid'])) {
    // 记录详细的错误信息
    $errorMsg = "\n原始响应: {$userResponse}";
    if ($isAndroid) {
        $errorMsg .= "\n安卓设备微信浏览器可能需要特殊处理";
        
        // 安卓设备处理特殊情况：尝试直接使用openid和code信息
        if (isset($openid) && !empty($openid)) {
            safeLogWrite($logFile, "安卓设备处理：使用现有openid继续处理");
            // 继续处理，使用默认昵称
            $nickname = '微信用户_'.substr($openid, -6);
            $avatar = './assets/images/avatar.jpg'; // 使用默认头像
        } else {
            safeLogWrite($logFile, "解析用户信息失败: " . $errorMsg);
            header("Location: index.php?error=" . urlencode("获取用户信息失败，请重试"));
            exit;
        }
    } else {
        safeLogWrite($logFile, "解析用户信息失败: " . $errorMsg);
        header("Location: index.php?error=" . urlencode("获取用户信息失败，请重试"));
        exit;
    }
}

// 获取用户信息
$openid = $userInfo['openid'];
$nickname = isset($userInfo['nickname']) ? $userInfo['nickname'] : '微信用户_'.substr($openid, -6);
$avatar = isset($userInfo['headimgurl']) ? $userInfo['headimgurl'] : '';

safeLogWrite($logFile, "成功获取用户信息: 昵称={$nickname}, OpenID={$openid}");

try {
    
    // 连接数据库
    try {
        require_once './config/database.php';
        $db = Database::getInstance();
        $conn = $db->getConnection();
        
        // 安全处理用户数据，防止SQL注入
        $openid = $conn->real_escape_string($openid);
        $nickname = $conn->real_escape_string($nickname);
        $avatar = $conn->real_escape_string($avatar);
        
        // 检查用户是否存在
        $sql = "SELECT id FROM users WHERE openid = '{$openid}' LIMIT 1";
        $result = $conn->query($sql);
        
        if ($result && $result->num_rows > 0) {
            // 用户存在，更新信息
            $row = $result->fetch_assoc();
            $userId = $row['id'];
            
            $sql = "UPDATE users SET 
                    nickname = '{$nickname}', 
                    avatar = '{$avatar}', 
                    updated_at = NOW() 
                    WHERE id = {$userId}";
            
            if ($conn->query($sql) !== TRUE) {
                safeLogWrite($logFile, "更新用户信息失败: " . $conn->error);
            } else {
                safeLogWrite($logFile, "更新用户信息成功: user_id={$userId}");
            }
        } else {
            // 用户不存在，创建新用户
            $sql = "INSERT INTO users (openid, nickname, avatar, created_at, updated_at, status) 
                    VALUES ('{$openid}', '{$nickname}', '{$avatar}', NOW(), NOW(), 1)";
            
            if ($conn->query($sql) !== TRUE) {
                safeLogWrite($logFile, "创建用户失败: " . $conn->error);
                throw new Exception("创建用户失败");
            }
            
            $userId = $conn->insert_id;
            safeLogWrite($logFile, "创建新用户成功: user_id={$userId}");
        }
        
        // 关闭数据库连接
        $conn->close();
        
    } catch (Exception $dbException) {
        safeLogWrite($logFile, "数据库操作失败: " . $dbException->getMessage());
        // 即使数据库操作失败，也继续设置会话，确保基本功能可用
    }
    
    // 设置会话
    $_SESSION['user_id'] = isset($userId) ? $userId : null;
    $_SESSION['openid'] = $openid;
    $_SESSION['nickname'] = $nickname;
    $_SESSION['avatar'] = $avatar;
    $_SESSION['is_logged_in'] = true;
    
    safeLogWrite($logFile, "登录成功，设置会话信息: user_id=" . (isset($userId) ? $userId : 'null') . ", nickname={$nickname}");
    
    // 检查是否有保存的重定向URL
    if (isset($_SESSION['redirect_after_login']) && !empty($_SESSION['redirect_after_login'])) {
        $redirectUrl = $_SESSION['redirect_after_login'];
        unset($_SESSION['redirect_after_login']); // 清除重定向URL
        safeLogWrite($logFile, "检测到保存的重定向URL: {$redirectUrl}");
        header("Location: {$redirectUrl}");
    } else {
        // 没有保存的URL，重定向到首页
        safeLogWrite($logFile, "没有保存的重定向URL，重定向到首页");
        header("Location: moments.php");
    }
    exit;
    
} catch (Exception $e) {
    safeLogWrite($logFile, "错误: " . $e->getMessage());
    
    // 重定向到登录页面，显示错误信息
    header("Location: index.php?error=" . urlencode($e->getMessage()));
    exit;
}
?>
