<?php
/**
 * 微信登录接口
 * 
 * 本接口为远程调用API，用于构建微信授权URL并重定向到微信授权页面
 * 
 * 参数说明：
 * - appid: 微信公众号的AppID
 * - redirect_uri: 授权后重定向的回调链接地址
 * - state: 重定向后会带上state参数，开发者可以用来标识请求
 * - scope: 应用授权作用域，snsapi_base或snsapi_userinfo（默认）
 * - debug: 调试模式，1开启，0关闭
 */

// 记录请求日志
$logDir = './logs';
if (!is_dir($logDir)) {
    mkdir($logDir, 0777, true);
}

$logFile = $logDir . '/api_' . date('Ymd') . '.log';
$requestParams = json_encode($_GET, JSON_UNESCAPED_UNICODE);
file_put_contents($logFile, date('Y-m-d H:i:s') . " 接收请求参数: {$requestParams}\n", FILE_APPEND);

// 检查必要参数
$appid = isset($_GET['appid']) ? trim($_GET['appid']) : '';
$redirectUri = isset($_GET['redirect_uri']) ? trim($_GET['redirect_uri']) : '';
$state = isset($_GET['state']) ? trim($_GET['state']) : '';
$scope = isset($_GET['scope']) ? trim($_GET['scope']) : 'snsapi_userinfo'; // 默认使用snsapi_userinfo
$debug = isset($_GET['debug']) ? (int)$_GET['debug'] : 0;

file_put_contents($logFile, date('Y-m-d H:i:s') . " 处理参数: appid={$appid}, redirect_uri={$redirectUri}, state={$state}, scope={$scope}\n", FILE_APPEND);

// 参数验证
$errors = [];
if (empty($appid)) {
    $errors[] = 'appid不能为空，错误码：10012';
}
if (empty($redirectUri)) {
    $errors[] = 'redirect_uri不能为空，错误码：10013';
}

// 验证scope是否有效
if (!in_array($scope, ['snsapi_base', 'snsapi_userinfo'])) {
    file_put_contents($logFile, date('Y-m-d H:i:s') . " 警告: 无效的scope值: {$scope}，使用默认值snsapi_userinfo\n", FILE_APPEND);
    $scope = 'snsapi_userinfo';
}

// 如果有错误，返回错误信息
if (!empty($errors)) {
    $errorMsg = implode('; ', $errors);
    file_put_contents($logFile, date('Y-m-d H:i:s') . " 参数错误: {$errorMsg}\n", FILE_APPEND);
    
    if ($debug) {
        echo "错误：{$errorMsg}";
        exit;
    }
    
    // 构建带错误参数的跳转
    $redirectUriWithError = $redirectUri . (strpos($redirectUri, '?') !== false ? '&' : '?') . 
                           "error_code=10012&error_msg=" . urlencode($errorMsg);
    
    header("Location: {$redirectUriWithError}");
    exit;
}

// 构建微信授权URL
file_put_contents($logFile, date('Y-m-d H:i:s') . " 开始构建微信授权URL，使用scope: {$scope}\n", FILE_APPEND);

$wxAuthUrl = "https://open.weixin.qq.com/connect/oauth2/authorize" .
            "?appid=" . urlencode($appid) .
            "&redirect_uri=" . urlencode($redirectUri) .
            "&response_type=code" .
            "&scope=" . urlencode($scope) .
            "&state=" . urlencode($state) .
            "#wechat_redirect";

file_put_contents($logFile, date('Y-m-d H:i:s') . " 生成的微信授权URL: {$wxAuthUrl}\n", FILE_APPEND);
file_put_contents($logFile, date('Y-m-d H:i:s') . " 重定向到微信授权URL\n", FILE_APPEND);

// 重定向到微信授权页面
header("Location: {$wxAuthUrl}");
exit; 