<?php
/**
 * 朋友圈访客记录系统 - 谁看过我页面
 * 
 * 主要功能：
 * 1. 显示访问用户朋友圈的访客列表
 * 2. 显示访问统计信息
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

// 获取访客列表
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$pageSize = 10;
$visitorList = getVisitorList($userId, $page, $pageSize);

// 获取访客统计
$visitorStats = getVisitorStats($userId);

// 获取系统配置
$siteName = getConfig('site_name') ?: '朋友圈访客记录系统';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
    <title>谁看过我 - <?php echo $siteName; ?></title>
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
        .stats-card {
            background-color: #fff;
            border-radius: 8px;
            margin: 10px;
            padding: 15px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        .stats-title {
            color: #666;
            font-size: 14px;
            margin-bottom: 15px;
            font-weight: normal;
        }
        .stats-container {
            display: flex;
            justify-content: space-around;
            text-align: center;
        }
        .stats-item {
            flex: 1;
        }
        .stats-value {
            font-size: 20px;
            font-weight: 500;
            color: #07c160;
            margin-bottom: 5px;
        }
        .stats-label {
            font-size: 12px;
            color: #999;
        }
        .visitor-list {
            margin: 10px 0;
        }
        .visitor-item {
            background-color: #fff;
            padding: 15px;
            display: flex;
            align-items: flex-start;
            margin-bottom: 1px;
            border-bottom: 1px solid #f5f5f5;
        }
        .visitor-avatar {
            width: 45px;
            height: 45px;
            margin-right: 12px;
            border-radius: 4px;
            overflow: hidden;
        }
        .visitor-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .visitor-info {
            flex: 1;
        }
        .visitor-name {
            font-size: 16px;
            margin-bottom: 4px;
        }
        .visitor-meta {
            color: #999;
            font-size: 12px;
            line-height: 1.5;
        }
        .visitor-content {
            color: #666;
            font-size: 13px;
            margin-top: 5px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .visitor-thumb {
            width: 50px;
            height: 50px;
            margin-left: 10px;
            flex-shrink: 0;
        }
        .visitor-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 4px;
        }
        .section-title {
            padding: 15px 15px 10px;
            color: #666;
            font-size: 14px;
            font-weight: normal;
        }
        .empty-visitors {
            text-align: center;
            padding: 30px 20px;
            background-color: #fff;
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
        谁看过我
    </div>
    
    <!-- 统计信息 -->
    <div class="stats-card">
        <h3 class="stats-title">访问统计</h3>
        <div class="stats-container">
            <div class="stats-item">
                <div class="stats-value"><?php echo $visitorStats['total_visits']; ?></div>
                <div class="stats-label">总访问</div>
            </div>
            <div class="stats-item">
                <div class="stats-value"><?php echo $visitorStats['unique_visitors']; ?></div>
                <div class="stats-label">独立访客</div>
            </div>
            <div class="stats-item">
                <div class="stats-value"><?php echo $visitorStats['today_visits']; ?></div>
                <div class="stats-label">今日访问</div>
            </div>
        </div>
    </div>
    
    <!-- 访客列表 -->
    <h3 class="section-title">访客列表</h3>
    <div class="visitor-list">
        <?php if (empty($visitorList)): ?>
        <div class="empty-visitors">
            暂无访客记录
        </div>
        <?php else: ?>
        <?php foreach ($visitorList as $visitor): ?>
        <div class="visitor-item">
            <div class="visitor-avatar">
                <img src="<?php echo $visitor['avatar']; ?>" alt="头像">
            </div>
            <div class="visitor-info">
                <div class="visitor-name"><?php echo $visitor['nickname']; ?></div>
                <div class="visitor-meta">
                    访问时间：<?php echo date('Y-m-d H:i', strtotime($visitor['visit_time'])); ?>
                    <?php if (isset($visitor['duration'])): ?>
                    · 停留：<?php echo $visitor['duration']; ?>秒
                    <?php endif; ?>
                </div>
                <?php if (!empty($visitor['content'])): ?>
                <div class="visitor-content">
                    查看内容：<?php echo mb_substr(strip_tags($visitor['content']), 0, 20); ?>...
                </div>
                <?php endif; ?>
            </div>
            <?php if (!empty($visitor['first_image'])): ?>
            <div class="visitor-thumb">
                <img src="<?php echo $visitor['first_image']; ?>" alt="内容缩略图">
            </div>
            <?php endif; ?>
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
        <a href="./visitors.php" class="weui-tabbar__item weui-bar__item_on">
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
</body>
</html>