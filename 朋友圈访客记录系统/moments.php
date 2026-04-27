<?php
/**
 * 朋友圈访客记录系统 - 我的朋友圈页面
 * 
 * 主要功能：
 * 1. 显示用户发布的朋友圈内容列表
 * 2. 提供发布新内容的入口
 * 3. 显示内容的访问统计
 */

// 引入公共函数库 - 确保在所有代码之前引入
 require_once './includes/functions.php';

// 检查是否已经启动session
if (session_status() == PHP_SESSION_NONE) {
    // 检查是否通过URL传递了会话ID
    if (isset($_GET[session_name()])) {
        // 从URL获取会话ID并设置
        $sessionId = $_GET[session_name()];
        session_id($sessionId);
    }
    session_start();
}

// 微信浏览器会话恢复机制
// 如果存在身份恢复参数且会话中没有用户ID
if (isset($_GET['auth_user']) && isset($_GET['auth_key']) && !isset($_SESSION['user_id'])) {
    $authUser = $_GET['auth_user'];
    $authKey = $_GET['auth_key'];
    $sessionId = session_id();
    
    // 记录恢复尝试
    $msg = "尝试恢复微信浏览器会话 - " . date('Y-m-d H:i:s') . " - AuthUser: {$authUser}";
    
    // 函数库已在文件开头引入
    
    // 获取用户信息
    $userInfo = getUserInfo($authUser);
    
    if ($userInfo && isset($userInfo['openid'])) {
        // 验证身份恢复令牌
        $expectedKey = md5($authUser . $userInfo['openid'] . $sessionId);
        
        if ($authKey === $expectedKey || md5(md5($authUser . $userInfo['openid']) . $sessionId) === $authKey) {
            // 身份验证成功，恢复会话
            $_SESSION['user_id'] = $authUser;
            $_SESSION['username'] = $userInfo['nickname'];
            $_SESSION['openid'] = $userInfo['openid'];
            $_SESSION['avatar'] = $userInfo['avatar'];
            $_SESSION['is_logged_in'] = true;
            
            // 处理VIP信息
            if (isset($userInfo['vip_expire_time']) && $userInfo['vip_expire_time'] && strtotime($userInfo['vip_expire_time']) > time()) {
                $_SESSION['is_vip'] = true;
                $_SESSION['vip_expire'] = $userInfo['vip_expire_time'];
            } else {
                $_SESSION['is_vip'] = false;
                $_SESSION['vip_expire'] = null;
            }
            
            safeLogWrite('./logs/moments_' . date('Ymd') . '.log', "{$msg} - 恢复成功");
            
            // 重定向到干净URL，移除所有参数
            header('Location: ./moments.php');
            exit;
        } else {
            safeLogWrite('./logs/moments_' . date('Ymd') . '.log', "{$msg} - 验证失败 - 预期令牌: {$expectedKey}");
        }
    } else {
        safeLogWrite('./logs/moments_' . date('Ymd') . '.log', "{$msg} - 用户信息不存在");
    }
}

// 日志文件路径
$logFile = './logs/moments_' . date('Ymd') . '.log';

// 确保目录存在
if (!file_exists('./logs/')) {
    mkdir('./logs/', 0755, true);
}

// 记录进入页面的信息 - PHP 7.4兼容性写法
$requestInfo = array(
    'UA' => isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : 'unknown',
    'SESSION_ID' => session_id(),
    'GET' => $_GET,
    'SESSION' => isset($_SESSION) ? array_keys($_SESSION) : array()
);

// 检查是否需要添加微信浏览器会话恢复脚本
$needWxRecoveryScript = true;

// 判断是否为微信浏览器
function isWechatBrowser() {
    return isset($_SERVER['HTTP_USER_AGENT']) && strpos($_SERVER['HTTP_USER_AGENT'], 'MicroMessenger') !== false;
}

// 判断是否为iOS设备
function isIOSDevice() {
    return isset($_SERVER['HTTP_USER_AGENT']) && preg_match('/(iPhone|iPad|iPod|iOS)/i', $_SERVER['HTTP_USER_AGENT']);
}

// 记录浏览器类型
$isWechat = isWechatBrowser();
$isIOS = isIOSDevice();
safeLogWrite($logFile, "浏览器类型检测: 微信=" . ($isWechat ? '是' : '否') . ", iOS=" . ($isIOS ? '是' : '否'));
safeLogWrite($logFile, "访问朋友圈页面 - " . date('Y-m-d H:i:s') . " - IP: " . $_SERVER['REMOTE_ADDR'] . " - 详细信息: " . json_encode($requestInfo, JSON_UNESCAPED_UNICODE));

// 检查用户是否已登录，否则重定向到登录页面
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_logged_in']) || $_SESSION['is_logged_in'] !== true) {
    // 用户未登录，检查是否是微信浏览器需要恢复会话
    safeLogWrite($logFile, "用户未登录，检查是否可以恢复会话 - 微信: " . ($isWechat ? '是' : '否') . ", iOS: " . ($isIOS ? '是' : '否'));
    
    // 返回一个启用本地存储恢复的页面
    if ($isWechat && $isIOS) {
        echo "<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>恢复登录状态</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            text-align: center;
            margin: 30px 0;
        }
        .loading {
            display: inline-block;
            width: 30px;
            height: 30px;
            border: 3px solid #f3f3f3;
            border-radius: 50%;
            border-top: 3px solid #3498db;
            animation: spin 1s linear infinite;
            margin: 20px auto;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background-color: #3498db;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <h2>正在恢复会话...</h2>
    <div class='loading'></div>
    <p id='message'>正在检查您的登录状态</p>
    
    <script>
    // 检查是否有存储的会话数据
    window.onload = function() {
        // 检查本地存储中的登录状态
        var isLoggedIn = localStorage.getItem('wx_is_logged_in');
        var sessionId = localStorage.getItem('wxSessionId');
        var userId = localStorage.getItem('wx_user_id');
        var username = localStorage.getItem('wx_username');
        var openid = localStorage.getItem('wx_openid');
        
        document.getElementById('message').innerText = '检测到会话数据，正在恢复...';        
        
        if (isLoggedIn && userId && openid) {
            // 有存储的登录数据，用GET请求恢复会话
            var url = './restore_session.php?user_id=' + encodeURIComponent(userId) + 
                      '&username=' + encodeURIComponent(username) + 
                      '&openid=' + encodeURIComponent(openid) + 
                      '&sid=' + encodeURIComponent(sessionId);
                      
            // 重定向到恢复脚本
            window.location.href = url;
        } else {
            // 没有存储的数据，显示登录选项
            document.getElementById('message').innerText = '未检测到登录数据，请重新登录';
            var loginBtn = document.createElement('a');
            loginBtn.href = './index.php';
            loginBtn.className = 'btn';
            loginBtn.innerText = '点击登录';
            document.body.appendChild(loginBtn);
        }
    };
    </script>
</body>
</html>";
        exit;
    } else {
        // 其他浏览器直接重定向到登录页面
        safeLogWrite($logFile, "非微信浏览器或非iOS设备，直接重定向到登录页面");
        header('Location: ./index.php');
        exit;
    }
}

// 检查是否是临时用户（登录过程中数据库操作失败的情况）
$isTempUser = isset($_SESSION['is_temp_user']) && $_SESSION['is_temp_user'] === true;
if ($isTempUser) {
    safeLogWrite($logFile, "临时用户访问 - TempID: " . $_SESSION['user_id']);
}

// 记录登录成功的用户信息
safeLogWrite($logFile, "已登录用户访问 - 用户ID: " . $_SESSION['user_id'] . " - 用户名: " . (isset($_SESSION['username']) ? $_SESSION['username'] : '未知用户名'));

// 引入公共函数库
require_once './includes/functions.php';

// 获取用户信息
$userId = getCurrentUserId();
$userInfo = getUserInfo($userId);

// 检查是否是VIP用户
$isVip = isVip($userId);

// 获取内容列表
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$pageSize = 10;
$contentList = getContentList($userId, $page, $pageSize);

// 检查是否开启强制付费模式
$enableForcePay = getConfig('enable_force_pay', '0') == '1';

// 记录用户已查看朋友圈
$_SESSION['has_viewed_moments'] = true;

// 当强制付费模式开启且用户非VIP时，直接跳转到SVIP页面
if ($enableForcePay && !$isVip) {
    // 强制付费模式开启，用户不是VIP，重定向到SVIP页面
    header('Location: ./svip.php');
    exit;
}

// 获取系统配置
$siteName = getConfig('site_name') ?: '朋友圈访客记录系统';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <?php if ($needWxRecoveryScript): ?>
    <script>
    // 检查localStorage是否存在会话的关键信息
    if (!document.cookie.includes('PHPSESSID') && localStorage.getItem('wx_session_id') && localStorage.getItem('wx_user_id')) {
        // 如果没有会话但localStorage中有数据，尝试恢复
        var sessionId = localStorage.getItem('wx_session_id');
        var userId = localStorage.getItem('wx_user_id');
        var token = localStorage.getItem('wx_session_token');
        
        if (sessionId && userId && token) {
            // 重定向到带有会话参数的URL
            var recoveryUrl = './moments.php?PHPSESSID=' + encodeURIComponent(sessionId) + 
                          '&auth_user=' + encodeURIComponent(userId) + 
                          '&auth_key=' + encodeURIComponent(token) + 
                          '&recovery=js';
            window.location.href = recoveryUrl;
        }
    }
    </script>
    <?php endif; ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
    <title>我的朋友圈 - <?php echo $siteName; ?></title>
    <link rel="stylesheet" href="./assets/css/weui.min.css">
    <link rel="stylesheet" href="./assets/css/style.css">
    <style>
        body {
            background-color: #f5f5f5;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            color: #333;
            margin: 0;
            padding: 0;
            padding-bottom: 50px;
        }
        .header {
            position: sticky;
            top: 0;
            z-index: 100;
            background-color: #07c160;
            color: #fff;
            text-align: center;
            padding: 15px;
            font-size: 18px;
            font-weight: normal;
            box-shadow: 0 1px 5px rgba(0,0,0,0.1);
        }
        .float-publish-btn {
            position: fixed;
            right: 20px;
            bottom: 80px;
            width: 50px;
            height: 50px;
            background-color: #07c160;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 3px 10px rgba(0,0,0,0.2);
            z-index: 100;
            transition: all 0.2s;
            text-decoration: none;
        }
        .float-publish-btn:active {
            transform: scale(0.95);
            background-color: #06ad56;
        }
        .float-publish-btn::before {
            content: '+';
            color: #fff;
            font-size: 30px;
            font-weight: 300;
        }
        .vip-notice {
            background-color: #fff;
            margin: 10px;
            padding: 12px 15px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        .vip-notice__text {
            color: #666;
            font-size: 14px;
        }
        .vip-notice__btn {
            background-color: #07c160;
            color: #fff;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 13px;
            text-decoration: none;
        }
        .content-list {
            margin: 0;
            padding: 0;
        }
        .content-item {
            background-color: #fff;
            margin: 10px 0;
            padding: 15px;
            border-top: 1px solid #eee;
            border-bottom: 1px solid #eee;
        }
        .content-text {
            font-size: 16px;
            line-height: 1.5;
            margin-bottom: 10px;
            word-break: break-all;
        }
        .content-meta {
            color: #999;
            font-size: 13px;
            display: flex;
            align-items: center;
        }
        .content-meta__time {
            margin-right: 15px;
        }
        .content-images {
            display: flex;
            flex-wrap: wrap;
            margin-top: 10px;
            margin-bottom: 10px;
            gap: 5px;
        }
        .content-images.single img {
            width: 150px;
            height: 150px;
            border-radius: 4px;
            object-fit: cover;
        }
        .content-images.multiple img {
            width: calc(33.33% - 5px);
            height: 0;
            padding-bottom: calc(33.33% - 5px);
            border-radius: 4px;
            object-fit: cover;
            position: relative;
        }
        .content-images.multiple > div {
            width: calc(33.33% - 5px);
            height: 0;
            padding-bottom: calc(33.33% - 5px);
            position: relative;
        }
        .content-images.multiple > div > img {
            position: absolute;
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 4px;
        }
        .empty-content {
            padding: 40px 20px;
            text-align: center;
            background-color: #fff;
            margin: 10px 0;
        }
        .empty-content__icon {
            width: 60px;
            height: 60px;
            margin: 0 auto 15px;
            opacity: 0.3;
        }
        .empty-content__text {
            color: #999;
            font-size: 15px;
            line-height: 1.6;
        }
        .empty-content__text p {
            margin: 5px 0;
        }
        .empty-content__arrow {
            position: relative;
            display: inline-block;
            width: 20px;
            height: 20px;
            margin-top: 15px;
            transform: rotate(45deg);
            border-right: 2px solid #999;
            border-bottom: 2px solid #999;
        }
        .weui-tabbar {
            position: fixed;
            bottom: 0;
            width: 100%;
            background-color: #fff;
            border-top: 1px solid #eee;
            padding-bottom: env(safe-area-inset-bottom);
        }
        .weui-tabbar__item.weui-bar__item_on .weui-tabbar__label {
            color: #07c160;
        }
        /* 支付成功提示框样式 */
        .pay-success-toast {
            position: fixed;
            bottom: 140px;  /* 位置调整到靠近加号按钮上方 */
            right: 60px;    /* 位置调整到加号按钮上方 */
            transform: translateX(0);
            background-color: rgba(0, 0, 0, 0.7);
            color: white;
            padding: 15px 20px;
            border-radius: 8px;
            z-index: 9999;
            text-align: center;
            max-width: 200px;
            font-size: 15px;
            line-height: 1.5;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
            opacity: 0;
            transition: opacity 0.3s ease;
            pointer-events: none;
        }
        .pay-success-toast.show {
            opacity: 1;
        }
        .pay-success-toast:after {
            content: '';
            position: absolute;
            bottom: -8px;
            right: 20px;
            width: 0;
            height: 0;
            border-left: 8px solid transparent;
            border-right: 8px solid transparent;
            border-top: 8px solid rgba(0, 0, 0, 0.7);
        }
    </style>
</head>
<body>
    <!-- 头部 -->
    <div class="header">
        我的朋友圈
    </div>
    
    <!-- 非VIP提示 -->
    <?php if (!$isVip): ?>
    <div class="vip-notice">
        <div class="vip-notice__text">您还不是VIP用户，无法发布内容</div>
        <a href="./vip.php" class="vip-notice__btn">开通VIP</a>
    </div>
    <?php endif; ?>
    
    <!-- 支付成功提示框 -->
    <?php if (isset($_GET['pay_success']) && $_GET['pay_success'] == 1): ?>
    <div class="pay-success-toast">
        <p>支付成功！</p>
    </div>
    <?php endif; ?>
    
    <!-- 内容列表 -->
    <div class="content-list">
        <?php if (empty($contentList)): ?>
        <!-- 空内容提示 -->
        <div class="empty-content">
            <div class="empty-content__icon">
                <svg viewBox="0 0 24 24" fill="#999">
                    <path d="M19,5V19H5V5H19M19,3H5C3.9,3 3,3.9 3,5V19C3,20.1 3.9,21 5,21H19C20.1,21 21,20.1 21,19V5C21,3.9 20.1,3 19,3M12,10V12H7V14H12V16L15,13L12,10Z"/>
                </svg>
            </div>
            <div class="empty-content__text">
                <p>这里空空如也</p>
                <?php if ($isVip): ?>
                <p>点击右下角 + 发布您的第一条内容</p>
                <div class="empty-content__arrow"></div>
                <?php else: ?>
                <p>开通VIP后即可发布内容</p>
                <?php endif; ?>
            </div>
        </div>
        <?php else: ?>
        <!-- 内容项 -->
        <?php foreach ($contentList as $item): ?>
        <div class="content-item">
            <a href="./content.php?id=<?php echo $item['id']; ?>" style="text-decoration: none; color: inherit;">
                <!-- 文本内容 -->
                <?php if (!empty($item['content'])): ?>
                <div class="content-text"><?php echo nl2br(htmlspecialchars($item['content'])); ?></div>
                <?php endif; ?>
                
                <!-- 图片内容 -->
                <?php if (!empty($item['image_list'])): ?>
                <div class="content-images <?php echo count($item['image_list']) == 1 ? 'single' : 'multiple'; ?>">
                    <?php foreach ($item['image_list'] as $index => $image): ?>
                    <?php if (count($item['image_list']) == 1): ?>
                    <img src="<?php echo $image; ?>" alt="照片">
                    <?php else: ?>
                    <div><img src="<?php echo $image; ?>" alt="照片"></div>
                    <?php endif; ?>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                
                <!-- 元信息 -->
                <div class="content-meta">
                    <span class="content-meta__time"><?php echo date('Y-m-d', strtotime($item['created_at'])); ?></span>
                    <span class="content-meta__views">浏览 <?php echo isset($item['visitors_count']) ? $item['visitors_count'] : 0; ?> 次</span>
                </div>
            </a>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>
    
    <!-- 发布按钮 -->
    <?php if ($isVip): ?>
    <a href="./post.php" class="float-publish-btn"></a>
    <?php endif; ?>
    
    <!-- 底部导航 -->
    <div class="weui-tabbar">
        <a href="./moments.php" class="weui-tabbar__item weui-bar__item_on">
            <div class="weui-tabbar__icon">
                <img src="./assets/images/pyq.jpg" alt="朋友圈">
            </div>
            <p class="weui-tabbar__label">我的朋友圈</p>
        </a>
        <a href="./visitors.php" class="weui-tabbar__item">
            <div class="weui-tabbar__icon">
                <img src="./assets/images/fk.jpg" alt="访客">
            </div>
            <p class="weui-tabbar__label">谁看过我</p>
        </a>
        <a href="./tutorial.php" class="weui-tabbar__item">
            <div class="weui-tabbar__icon">
                <img src="./assets/images/jc.jpg" alt="教程">
            </div>
            <p class="weui-tabbar__label">使用教程</p>
        </a>
        <a href="./profile.php" class="weui-tabbar__item">
            <div class="weui-tabbar__icon">
                <img src="./assets/images/my.jpg" alt="我的">
            </div>
            <p class="weui-tabbar__label">我的</p>
        </a>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        // 处理支付成功提示
        $(document).ready(function() {
            // 检查URL中是否有支付成功参数
            var urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('pay_success') == '1') {
                var toast = $('.pay-success-toast');
                
                // 更新提示文本并指向加号按钮
                toast.html('<p>支付成功，点击右下角加号发布你的朋友圈吧</p>');
                
                // 显示提示
                setTimeout(function() {
                    toast.addClass('show');
                    
                    // 2秒后自动关闭
                    setTimeout(function() {
                        toast.removeClass('show');
                        
                        // 提示消失后移除URL参数
                        if (history.pushState) {
                            var newurl = window.location.protocol + "//" + 
                                window.location.host + 
                                window.location.pathname;
                            window.history.pushState({path:newurl}, '', newurl);
                        }
                    }, 2000);
                }, 500);
            }
        });
    </script>
</body>
</html>