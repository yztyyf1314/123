<?php
/**
 * 朋友圈访客记录系统 - 个人中心页面
 * 
 * 主要功能：
 * 1. 显示用户个人信息
 * 2. 显示VIP状态
 * 3. 提供VIP套餐购买入口
 */

// 引入公共函数库
require_once './includes/functions.php';

// 检查是否已登录
if (!isLoggedIn()) {
    redirect('./index.php');
}

// 获取用户信息
$userId = getCurrentUserId();
$userInfo = getUserInfo($userId);

// 检查是否是VIP用户
$isVip = isVip($userId);

// 获取VIP套餐列表（如果不是VIP）
$vipPackages = [];
if (!$isVip) {
    $vipPackages = getVipPackages();
}

// 获取系统配置
$siteName = getConfig('site_name') ?: '朋友圈访客记录系统';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
    <title>个人中心 - <?php echo $siteName; ?></title>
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
        .profile-header {
            padding: 30px 15px;
            text-align: center;
            background-color: #07c160;
            color: #fff;
            box-shadow: 0 1px 5px rgba(0,0,0,0.1);
        }
        .profile-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            margin: 0 auto 15px;
            overflow: hidden;
            border: 2px solid rgba(255,255,255,0.8);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .profile-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .profile-nickname {
            font-size: 20px;
            margin: 0 0 10px;
            font-weight: 500;
        }
        .vip-badge {
            background-color: #ffba00;
            color: #fff;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 12px;
            margin-right: 5px;
            box-shadow: 0 1px 3px rgba(255,186,0,0.3);
        }
        .vip-expire {
            font-size: 14px;
            opacity: 0.9;
        }
        .profile-vip {
            margin-bottom: 10px;
        }
        .renew-button {
            display: inline-block;
            background-color: rgba(255,255,255,0.2);
            color: #fff;
            border-radius: 20px;
            padding: 5px 15px;
            font-size: 13px;
            text-decoration: none;
            transition: all 0.2s;
            border: 1px solid rgba(255,255,255,0.3);
        }
        .renew-button:active {
            background-color: rgba(255,255,255,0.3);
        }
        .section-card {
            background-color: #fff;
            margin: 10px 0;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        .section-header {
            padding: 12px 15px;
            font-size: 15px;
            color: #333;
            border-bottom: 1px solid #f2f2f2;
        }
        .info-item {
            padding: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #f2f2f2;
        }
        .info-item:last-child {
            border-bottom: none;
        }
        .info-label {
            color: #333;
            font-size: 15px;
        }
        .info-value {
            color: #999;
            font-size: 14px;
        }
        .package-item {
            padding: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #f2f2f2;
            text-decoration: none;
        }
        .package-info {
            flex: 1;
        }
        .package-name {
            font-size: 15px;
            color: #333;
            margin-bottom: 4px;
        }
        .package-desc {
            font-size: 12px;
            color: #999;
        }
        .package-price {
            color: #07c160;
            font-weight: 500;
            font-size: 16px;
        }
        .logout-button {
            display: block;
            padding: 15px;
            text-align: center;
            color: #ff3b30;
            font-size: 16px;
            text-decoration: none;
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
    </style>
</head>
<body>
    <!-- 头部 -->
    <div class="profile-header">
        <div class="profile-avatar">
            <img src="<?php echo $userInfo['avatar']; ?>" alt="头像">
        </div>
        <h1 class="profile-nickname"><?php echo $userInfo['nickname']; ?></h1>
        <?php if ($isVip): ?>
        <div class="profile-vip">
            <span class="vip-badge">VIP</span>
            <span class="vip-expire">有效期至：<?php echo date('Y-m-d', strtotime($userInfo['vip_expire_time'])); ?></span>
        </div>
        <?php 
        // 检查是否是永久VIP（假设有效期大于10年的为永久VIP）
        $isPermanentVip = strtotime($userInfo['vip_expire_time']) > strtotime('+10 years');
        if (!$isPermanentVip): 
        ?>
        <div class="profile-vip-renew">
            <a href="./vip.php" class="renew-button">续费VIP</a>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </div>
    
    <!-- 账号信息 -->
    <div class="section-card" style="margin: 15px 10px;">
        <div class="section-header">账号信息</div>
        <div class="info-item">
            <div class="info-label">注册时间</div>
            <div class="info-value"><?php echo date('Y-m-d', strtotime($userInfo['register_time'])); ?></div>
        </div>
        <div class="info-item">
            <div class="info-label">最后登录</div>
            <div class="info-value"><?php echo date('Y-m-d H:i', strtotime($userInfo['last_login_time'])); ?></div>
        </div>
        <div class="info-item">
            <div class="info-label">会员状态</div>
            <div class="info-value"><?php echo $isVip ? 'VIP会员' : '普通用户'; ?></div>
        </div>
    </div>
    
    <?php if (!$isVip && !empty($vipPackages)): ?>
    <!-- VIP套餐列表 -->
    <div class="section-card" style="margin: 15px 10px;">
        <div class="section-header">开通VIP</div>
        <?php foreach ($vipPackages as $package): ?>
        <a href="./vip.php?package_id=<?php echo $package['id']; ?>" class="package-item">
            <div class="package-info">
                <div class="package-name"><?php echo $package['name']; ?></div>
                <div class="package-desc"><?php echo $package['days']; ?>天有效期</div>
            </div>
            <div class="package-price">
                ¥<?php echo number_format($package['price'], 2); ?>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
    
    <!-- 操作按钮 -->
    <div class="section-card" style="margin: 15px 10px;">
        <a href="./logout.php" class="logout-button">
            退出登录
        </a>
    </div>
    
    <!-- 底部导航 -->
    <div class="weui-tabbar">
        <a href="./moments.php" class="weui-tabbar__item">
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
        <a href="./profile.php" class="weui-tabbar__item weui-bar__item_on">
            <div class="weui-tabbar__icon">
                <img src="./assets/images/my.jpg" alt="我的">
            </div>
            <p class="weui-tabbar__label">我的</p>
        </a>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</body>
</html>