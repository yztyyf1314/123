<?php
/**
 * 朋友圈访客记录系统 - 使用教程页面
 * 
 * 主要功能：
 * 1. 显示系统使用教程
 * 2. 帮助用户了解如何使用系统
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

// 获取教程列表
$tutorialList = getTutorialList();

// 获取系统配置
$siteName = getConfig('site_name') ?: '朋友圈访客记录系统';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
    <title>使用教程 - <?php echo $siteName; ?></title>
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
        .tutorial-list {
            margin: 10px 0;
        }
        .tutorial-item {
            background-color: #fff;
            margin-bottom: 10px;
            padding: 15px;
            border-radius: 0;
        }
        .tutorial-title {
            font-size: 17px;
            font-weight: 500;
            color: #333;
            margin-bottom: 10px;
            padding-bottom: 8px;
            border-bottom: 1px solid #f2f2f2;
        }
        .tutorial-content {
            color: #666;
            font-size: 15px;
            line-height: 1.6;
        }
        .tutorial-content p {
            margin: 10px 0;
        }
        .tutorial-content img {
            max-width: 100%;
            height: auto;
            margin: 5px 0;
            border-radius: 4px;
        }
        .empty-tutorial {
            background-color: #fff;
            padding: 30px 20px;
            text-align: center;
            color: #999;
            font-size: 14px;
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
    <div class="header">
        使用教程
    </div>
    
    <!-- 教程列表 -->
    <div class="tutorial-list">
        <?php if (empty($tutorialList)): ?>
        <div class="empty-tutorial">
            管理员尚未添加使用教程
        </div>
        <?php else: ?>
        <?php foreach ($tutorialList as $tutorial): ?>
        <div class="tutorial-item">
            <h3 class="tutorial-title"><?php echo $tutorial['title']; ?></h3>
            <div class="tutorial-content">
                <?php echo $tutorial['content']; ?>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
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
        <a href="./tutorial.php" class="weui-tabbar__item weui-bar__item_on">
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
</body>
</html>