<?php
/**
 * 朋友圈访客记录系统 - 内容详情页面
 * 
 * 主要功能：
 * 1. 显示朋友圈内容详情
 * 2. 记录访问信息
 * 3. 统计访问时长
 */

// 引入公共函数库
require_once './includes/functions.php';

// 检查是否已登录
if (!isLoggedIn()) {
    // 保存当前URL到session，便于登录后重定向回来
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
    redirect('./index.php');
}

// 获取内容ID
$contentId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($contentId <= 0) {
    redirect('./moments.php');
}

// 获取内容详情
$content = getContentDetail($contentId);

if (!$content) {
    redirect('./moments.php');
}

// 获取当前用户ID
$userId = getCurrentUserId();
$ownerId = $content['user_id'];
$userInfo = getUserInfo($ownerId);

// 记录访问信息
if ($userId != $ownerId) {
    recordVisit($contentId, $ownerId, $userId);
}

// 获取系统配置
$siteName = getConfig('site_name') ?: '朋友圈访客记录系统';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
    <title><?php 
        // 生成更有吸引力的标题
        $contentText = strip_tags($content['content']);
        $contentTitle = mb_substr($contentText, 0, 30) . (mb_strlen($contentText) > 30 ? '...' : '');
        echo htmlspecialchars($contentTitle . ' - ' . $siteName); 
    ?></title>
    
    <!-- 分享卡片元数据 -->
    <?php
        // 准备分享内容
        $shareTitle = htmlspecialchars(mb_substr($contentText, 0, 30) . (mb_strlen($contentText) > 30 ? '...' : ''));
        $shareDesc = htmlspecialchars(mb_substr($contentText, 0, 100) . (mb_strlen($contentText) > 100 ? '...' : ''));
        
        // 准备分享图片 - 使用绝对路径确保可访问性
        $shareImage = '';
        if (!empty($content['images'])) {
            $images = json_decode($content['images'], true);
            if (!empty($images[0])) {
                $imagePath = $images[0];
                // 确保图片URL是完整的绝对路径
                if (preg_match('/^https?:\/\//i', $imagePath)) {
                    $shareImage = $imagePath; // 已经是完整URL
                } else {
                    // 处理相对路径
                    $shareImage = 'https://pyq.438fk.cn';
                    if (strpos($imagePath, '/') !== 0) {
                        $shareImage .= '/';
                    }
                    $shareImage .= $imagePath;
                }
            }
        }
        
        // 如果没有图片，使用默认图片
        if (empty($shareImage)) {
            $shareImage = 'https://pyq.438fk.cn/assets/images/default-share.jpg';
        }
        
        // 确保图片是可访问的
        $imageHeaders = @get_headers($shareImage);
        if (!$imageHeaders || strpos($imageHeaders[0], '200') === false) {
            // 图片不可访问，使用备用图片
            $shareImage = 'https://pyq.438fk.cn/assets/images/default-share.jpg';
        }
        
        // 记录分享图片URL到日志文件，便于调试
        $logFile = ROOT_PATH . '/logs/share_' . date('Ymd') . '.log';
        safeLogWrite($logFile, "Share image URL: {$shareImage}");
        
        // 当前页面URL
        $currentUrl = 'https://pyq.438fk.cn' . $_SERVER['REQUEST_URI'];
    ?>
    
    <!-- 微信分享卡片元数据 - 微信优先使用这组标签 -->
    <meta itemprop="name" content="<?php echo $shareTitle; ?>">
    <meta itemprop="description" content="<?php echo $shareDesc; ?>">
    <meta itemprop="image" content="<?php echo $shareImage; ?>">
    
    <!-- 微信特殊元数据 -->
    <meta name="weixin:timeline_title" content="<?php echo $shareTitle; ?>">
    <meta name="weixin:timeline_desc" content="<?php echo $shareDesc; ?>">
    <meta name="weixin:timeline_image" content="<?php echo $shareImage; ?>">
    <meta name="weixin:url" content="<?php echo $currentUrl; ?>">
    <meta name="weixin:share_title" content="<?php echo $shareTitle; ?>">
    <meta name="weixin:share_desc" content="<?php echo $shareDesc; ?>">
    <meta name="weixin:share_image" content="<?php echo $shareImage; ?>">
    
    <!-- Open Graph 元数据（用于 Facebook、微信等平台） -->
    <meta property="og:title" content="<?php echo $shareTitle; ?>">
    <meta property="og:description" content="<?php echo $shareDesc; ?>">
    <meta property="og:image" content="<?php echo $shareImage; ?>">
    <meta property="og:image:width" content="600">
    <meta property="og:image:height" content="400">
    <meta property="og:url" content="<?php echo $currentUrl; ?>">
    <meta property="og:site_name" content="<?php echo $siteName; ?>">
    <meta property="og:type" content="article">
    
    <!-- 微信分享专用标签 -->
    <meta name="description" content="<?php echo $shareDesc; ?>">
    <meta name="keywords" content="朋友圈,分享,<?php echo $siteName; ?>">
    <link rel="image_src" href="<?php echo $shareImage; ?>">
    
    <!-- Twitter 卡片元数据 -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?php echo $shareTitle; ?>">
    <meta name="twitter:description" content="<?php echo $shareDesc; ?>">
    <meta name="twitter:image" content="<?php echo $shareImage; ?>">
    
    <link rel="stylesheet" href="./assets/css/weui.min.css">
    <link rel="stylesheet" href="./assets/css/style.css">
    <style>
        body {
            background-color: #f5f5f5;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            color: #333;
            margin: 0;
            padding: 0;
            padding-bottom: 60px;
        }
        
        /* 分享提示样式 */
        .wechat-share-guide {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.7);
            z-index: 2000;
            display: none;
        }
        
        .guide-content {
            position: absolute;
            top: 20px;
            right: 20px;
            background-color: rgba(255, 255, 255, 0.95);
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
            max-width: 80%;
            animation: pulse 1.5s infinite alternate;
        }
        
        @keyframes pulse {
            0% {
                transform: scale(1);
                box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
            }
            100% {
                transform: scale(1.05);
                box-shadow: 0 2px 15px rgba(0, 0, 0, 0.3);
            }
        }
        
        .guide-arrow {
            position: absolute;
            top: -10px;
            right: 20px;
            width: 0;
            height: 0;
            border-left: 10px solid transparent;
            border-right: 10px solid transparent;
            border-bottom: 10px solid rgba(255, 255, 255, 0.95);
        }
        
        .guide-text {
            font-size: 14px;
            line-height: 1.5;
            color: #333;
            text-align: center;
        }
        
        .guide-icon {
            text-align: center;
            margin-bottom: 10px;
        }
        
        .guide-icon svg {
            width: 24px;
            height: 24px;
            fill: #07c160;
        }
        
        .guide-close {
            position: absolute;
            top: 5px;
            right: 5px;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: #999;
            font-size: 18px;
            font-weight: bold;
            border-radius: 50%;
        }
        
        .guide-close:hover {
            background-color: rgba(0, 0, 0, 0.1);
            color: #666;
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
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .header-back {
            color: #fff;
            font-size: 14px;
            text-decoration: none;
            display: flex;
            align-items: center;
        }
        .header-back:before {
            content: "";
            display: inline-block;
            width: 8px;
            height: 8px;
            border-left: 2px solid #fff;
            border-bottom: 2px solid #fff;
            transform: rotate(45deg);
            margin-right: 6px;
        }
        .header-title {
            flex: 1;
            text-align: center;
            font-size: 17px;
            margin: 0 15px;
            font-weight: normal;
        }
        .content-card {
            margin: 12px;
            background-color: #fff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        .content-header {
            display: flex;
            padding: 15px;
            border-bottom: 1px solid #f2f2f2;
        }
        .user-avatar {
            width: 45px;
            height: 45px;
            border-radius: 6px;
            margin-right: 12px;
            overflow: hidden;
        }
        .user-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .user-info {
            flex: 1;
        }
        .user-name {
            font-size: 16px;
            font-weight: 500;
            margin-bottom: 4px;
            color: #333;
        }
        .post-time {
            font-size: 13px;
            color: #999;
        }
        .content-body {
            padding: 15px;
        }
        .content-text {
            font-size: 16px;
            line-height: 1.6;
            margin-bottom: 15px;
            color: #333;
            word-break: break-word;
        }
        .content-images {
            display: flex;
            flex-wrap: wrap;
            margin: 10px 0;
        }
        .content-images.single {
            display: block;
        }
        .content-images.single img {
            max-width: 100%;
            max-height: 300px;
            object-fit: contain;
            border-radius: 8px;
        }
        .content-images.multiple {
            gap: 5px;
        }
        .content-images.multiple .content-image-item {
            position: relative;
            width: calc(33.33% - 3.33px);
            margin-bottom: 5px;
        }
        .content-images.multiple .content-image-item:before {
            content: "";
            display: block;
            padding-top: 100%;
        }
        .content-images.multiple img {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 4px;
        }
        .content-images.two-images .content-image-item {
            width: calc(50% - 2.5px);
        }
        .content-image-item img {
            width: 100%;
            display: block;
        }
        .content-footer {
            padding: 10px 15px;
            border-top: 1px solid #f2f2f2;
            color: #999;
            font-size: 13px;
            display: flex;
            justify-content: space-between;
        }
        .share-tips {
            margin-top: 20px;
            background-color: #fff;
            border-radius: 8px;
            padding: 15px;
            margin: 10px 12px;
            color: #666;
            font-size: 14px;
            line-height: 1.5;
            display: flex;
            align-items: center;
        }
        .share-tips-icon {
            margin-right: 10px;
            width: 20px;
            height: 20px;
            background-color: #07c160;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 12px;
        }
        .share-tips-text {
            flex: 1;
        }
        .back-button {
            display: block;
            text-align: center;
            margin: 20px 12px;
            padding: 10px;
            background-color: #07c160;
            color: #fff;
            border-radius: 30px;
            text-decoration: none;
            font-size: 15px;
        }
        .image-gallery {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #000;
            z-index: 9999;
            display: none;
            align-items: center;
            justify-content: center;
        }
        .gallery-image {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }
        .action-bar {
            display: flex;
            padding: 10px 15px;
            background-color: #fff;
            border-top: 1px solid #f2f2f2;
        }
        .action-btn {
            display: flex;
            align-items: center;
            color: #666;
            font-size: 14px;
            margin-right: 15px;
            background: none;
            border: none;
            padding: 5px 0;
        }
        .action-btn svg {
            width: 20px;
            height: 20px;
            margin-right: 5px;
            fill: currentColor;
        }
        .like-btn.active {
            color: #f44336;
        }
        .comment-btn.active {
            color: #2196f3;
        }
        .share-btn {
            margin-left: auto;
        }
        /* 分享模态框样式 */
        .share-modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .share-modal-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.6);
        }
        
        .share-modal-content {
            position: relative;
            width: 90%;
            max-width: 320px;
            background-color: #fff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            z-index: 1001;
        }
        
        .share-modal-header {
            padding: 15px;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .share-modal-header h3 {
            margin: 0;
            font-size: 16px;
            font-weight: 500;
        }
        
        .share-modal-close {
            font-size: 22px;
            line-height: 1;
            color: #999;
            cursor: pointer;
        }
        
        .share-modal-body {
            padding: 15px;
        }
        
        .share-preview {
            margin-bottom: 20px;
        }
        
        .share-preview-card {
            border: 1px solid #f0f0f0;
            border-radius: 8px;
            overflow: hidden;
            display: flex;
            background-color: #f9f9f9;
        }
        
        .share-preview-content {
            flex: 1;
            padding: 10px;
        }
        
        .share-preview-content h4 {
            margin: 0 0 5px 0;
            font-size: 14px;
            font-weight: normal;
            color: #333;
            overflow: hidden;
            text-overflow: ellipsis;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
        }
        
        .share-preview-content p {
            margin: 0;
            font-size: 12px;
            color: #999;
            overflow: hidden;
            text-overflow: ellipsis;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
        }
        
        .share-preview-image {
            width: 60px;
            height: 60px;
        }
        
        .share-preview-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .share-options {
            display: flex;
            justify-content: space-around;
        }
        
        .share-option {
            text-align: center;
            padding: 10px;
            cursor: pointer;
        }
        
        .share-option-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            margin: 0 auto 5px;
            background-size: 24px;
            background-position: center;
            background-repeat: no-repeat;
        }
        
        .wechat-icon {
            background-color: #07c160;
            background-image: url('data:image/svg+xml;charset=utf-8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="white"><path d="M8.2,13.3c-0.5,0-0.9-0.4-0.9-0.9c0-0.5,0.4-0.9,0.9-0.9c0.5,0,0.9,0.4,0.9,0.9C9.1,12.9,8.7,13.3,8.2,13.3z M12.2,11.5c0.5,0,0.9,0.4,0.9,0.9c0,0.5-0.4,0.9-0.9,0.9c-0.5,0-0.9-0.4-0.9-0.9C11.3,11.9,11.7,11.5,12.2,11.5z M16.5,16.5c-0.2,0-0.4-0.1-0.6-0.1c-0.2,0-0.4,0-0.6,0.1l-2.6-1.4c0,0-0.1,0-0.1,0c-0.1,0-0.2,0-0.3,0.1c-0.1,0.1-0.1,0.2-0.1,0.3v0.3c0,0.1,0,0.1,0,0.2c0,0.5-0.4,0.9-0.9,0.9c-0.5,0-0.9-0.4-0.9-0.9c0-0.3,0.1-0.5,0.3-0.7c0.2-0.2,0.4-0.3,0.7-0.3c0.1,0,0.1,0,0.2,0h0.3c0.1,0,0.2,0,0.3-0.1c0.1-0.1,0.1-0.2,0.1-0.3v-0.3c0-0.1,0-0.2-0.1-0.3c-0.1-0.1-0.2-0.1-0.3-0.1H8.2c-0.1,0-0.2,0-0.3,0.1C7.8,14.1,7.8,14.2,7.8,14.3v0.3c0,0.1,0,0.2,0.1,0.3c0.1,0.1,0.2,0.1,0.3,0.1h0.3c0.1,0,0.1,0,0.2,0c0.5,0,0.9,0.4,0.9,0.9c0,0.5-0.4,0.9-0.9,0.9c-0.5,0-0.9-0.4-0.9-0.9c0-0.1,0-0.1,0-0.2v-0.3c0-0.1,0-0.2-0.1-0.3c-0.1-0.1-0.2-0.1-0.3-0.1c0,0-0.1,0-0.1,0l-2.6,1.4c-0.2-0.1-0.4-0.1-0.6-0.1c-0.2,0-0.4,0-0.6,0.1C3.1,16.9,2.5,16.5,2,16c-0.5-0.5-0.9-1.1-1.2-1.8C0.3,13.5,0,12.8,0,12c0-0.8,0.2-1.5,0.5-2.2c0.3-0.7,0.7-1.3,1.2-1.8c0.5-0.5,1.1-0.9,1.8-1.2C4.2,6.3,4.9,6.1,5.7,6.1c0.8,0,1.5,0.2,2.2,0.5c0.7,0.3,1.3,0.7,1.8,1.2c0.5,0.5,0.9,1.1,1.2,1.8c0.3,0.7,0.5,1.4,0.5,2.2c0,0.8-0.2,1.5-0.5,2.2c-0.3,0.7-0.7,1.3-1.2,1.8C9.2,16.3,8.6,16.7,7.9,17C7.2,17.3,6.5,17.5,5.7,17.5c-0.8,0-1.5-0.2-2.2-0.5c-0.7-0.3-1.3-0.7-1.8-1.2c-0.5-0.5-0.9-1.1-1.2-1.8C0.2,13.3,0,12.6,0,11.8c0-0.8,0.2-1.5,0.5-2.2c0.3-0.7,0.7-1.3,1.2-1.8c0.5-0.5,1.1-0.9,1.8-1.2c0.7-0.3,1.4-0.5,2.2-0.5c0.8,0,1.5,0.2,2.2,0.5c0.7,0.3,1.3,0.7,1.8,1.2c0.5,0.5,0.9,1.1,1.2,1.8c0.3,0.7,0.5,1.4,0.5,2.2c0,0.8-0.2,1.5-0.5,2.2C10.6,14.7,10.2,15.3,9.7,15.8z"/></svg>');
        }
        
        .timeline-icon {
            background-color: #07c160;
            background-image: url('data:image/svg+xml;charset=utf-8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="white"><path d="M18,16.08C17.24,16.08 16.56,16.38 16.04,16.85L8.91,12.7C8.96,12.47 9,12.24 9,12C9,11.76 8.96,11.53 8.91,11.3L15.96,7.19C16.5,7.69 17.21,8 18,8A3,3 0 0,0 21,5A3,3 0 0,0 18,2A3,3 0 0,0 15,5C15,5.24 15.04,5.47 15.09,5.7L8.04,9.81C7.5,9.31 6.79,9 6,9A3,3 0 0,0 3,12A3,3 0 0,0 6,15C6.79,15 7.5,14.69 8.04,14.19L15.16,18.34C15.11,18.55 15.08,18.77 15.08,19C15.08,20.61 16.39,21.91 18,21.91C19.61,21.91 20.92,20.61 20.92,19A2.92,2.92 0 0,0 18,16.08Z" /></svg>');
        }
        
        .copy-icon {
            background-color: #2196F3;
            background-image: url('data:image/svg+xml;charset=utf-8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="white"><path d="M19,21H8V7H19M19,5H8A2,2 0 0,0 6,7V21A2,2 0 0,0 8,23H19A2,2 0 0,0 21,21V7A2,2 0 0,0 19,5M16,1H4A2,2 0 0,0 2,3V17H4V3H16V1Z" /></svg>');
        }
        
        .share-option-name {
            font-size: 12px;
            color: #666;
        }
        
        .share-modal-footer {
            padding: 10px 15px 15px;
            text-align: center;
        }
        
        .share-tip {
            margin: 0;
            font-size: 12px;
            color: #999;
        }
        
        /* 微信分享引导样式 */
        .wechat-share-guide {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 1000;
        }
        
        .guide-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.7);
        }
        
        .guide-content {
            position: absolute;
            top: 10px;
            right: 10px;
            background-color: rgba(255, 255, 255, 0.9);
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
            max-width: 220px;
        }
        
        .guide-arrow {
            position: absolute;
            top: -10px;
            right: 20px;
            width: 0;
            height: 0;
            border-left: 10px solid transparent;
            border-right: 10px solid transparent;
            border-bottom: 10px solid rgba(255, 255, 255, 0.9);
        }
        
        .guide-text {
            font-size: 14px;
            line-height: 1.5;
            color: #333;
        }
        
        /* 顶部分享提示条样式 */
        .share-banner {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            background-color: rgba(0, 0, 0, 0.8);
            color: #fff;
            padding: 12px 15px;
            font-size: 14px;
            text-align: center;
            z-index: 2000;
            transform: translateY(-100%);
            transition: transform 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .share-banner.active {
            transform: translateY(0);
        }
        .share-banner-icon {
            display: inline-block;
            width: 20px;
            height: 20px;
            background-color: #fff;
            border-radius: 50%;
            color: #000;
            line-height: 20px;
            text-align: center;
            margin-right: 8px;
            font-weight: bold;
        }
        .share-banner-close {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            width: 16px;
            height: 16px;
            opacity: 0.8;
        }
        .share-banner-close:before,
        .share-banner-close:after {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            width: 100%;
            height: 2px;
            background-color: #fff;
        }
        .share-banner-close:before {
            transform: rotate(45deg);
        }
        .share-banner-close:after {
            transform: rotate(-45deg);
        }
    </style>
    <!-- 微信分享脚本初始化 -->
    <script>
    // 定义分享信息
    window.SHARE_DATA = {
        title: '<?php echo $shareTitle; ?>',
        desc: '<?php echo $shareDesc; ?>',
        link: '<?php echo $currentUrl; ?>',
        imgUrl: '<?php echo $shareImage; ?>',
        type: 'link',
        dataUrl: '',
        success: function() {},
        cancel: function() {}
    };
    </script>
</head>
<body>

    
    <!-- 头部 -->
    <div class="header">
        <a href="./moments.php" class="header-back">返回</a>
        <div class="header-title">朋友圈详情</div>
        <div style="width: 36px;"></div> <!-- 保持居中的占位元素 -->
    </div>
    
    <!-- 内容卡片 -->
    <div class="content-card">
        <!-- 用户信息 -->
        <div class="content-header">
            <div class="user-avatar">
                <img src="<?php echo $userInfo['avatar']; ?>" alt="头像">
            </div>
            <div class="user-info">
                <div class="user-name"><?php echo $userInfo['nickname']; ?></div>
                <div class="post-time"><?php echo date('Y-m-d H:i', strtotime($content['created_at'])); ?></div>
            </div>
        </div>
        
        <!-- 内容主体 -->
        <div class="content-body">
            <!-- 文字内容 -->
            <?php if (!empty($content['content'])): ?>
            <div class="content-text">
                <?php echo nl2br(htmlspecialchars($content['content'])); ?>
            </div>
            <?php endif; ?>
            
            <!-- 图片内容 -->
            <?php if (!empty($content['image_list'])): ?>
            <?php $imageCount = count($content['image_list']); ?>
            <div class="content-images <?php echo $imageCount === 1 ? 'single' : ($imageCount === 2 ? 'multiple two-images' : 'multiple'); ?>">
                <?php foreach ($content['image_list'] as $index => $image): ?>
                <div class="content-image-item" data-index="<?php echo $index; ?>">
                    <img src="<?php echo $image; ?>" alt="朋友圈图片">
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- 底部数据 -->
        <div class="content-footer">
            <div>浏览 <?php echo isset($content['visitors_count']) ? $content['visitors_count'] : 0; ?> 次</div>
            <div><?php echo date('Y-m-d H:i', strtotime($content['created_at'])); ?></div>
        </div>
        
        <!-- 操作区域 -->
        <div class="action-bar">
            <button class="action-btn like-btn" id="likeBtn">
                <svg viewBox="0 0 24 24">
                    <path d="M12,21.35L10.55,20.03C5.4,15.36 2,12.27 2,8.5C2,5.41 4.42,3 7.5,3C9.24,3 10.91,3.81 12,5.08C13.09,3.81 14.76,3 16.5,3C19.58,3 22,5.41 22,8.5C22,12.27 18.6,15.36 13.45,20.03L12,21.35Z" />
                </svg>
                <span>赞</span>
            </button>
            <button class="action-btn comment-btn" id="commentBtn">
                <svg viewBox="0 0 24 24">
                    <path d="M20,2H4A2,2 0 0,0 2,4V22L6,18H20A2,2 0 0,0 22,16V4A2,2 0 0,0 20,2M20,16H6L4,18V4H20V16Z" />
                </svg>
                <span>评论</span>
            </button>
            <button class="action-btn share-btn" id="shareBtn">
                <svg viewBox="0 0 24 24">
                    <path d="M18,16.08C17.24,16.08 16.56,16.38 16.04,16.85L8.91,12.7C8.96,12.47 9,12.24 9,12C9,11.76 8.96,11.53 8.91,11.3L15.96,7.19C16.5,7.69 17.21,8 18,8A3,3 0 0,0 21,5A3,3 0 0,0 18,2A3,3 0 0,0 15,5C15,5.24 15.04,5.47 15.09,5.7L8.04,9.81C7.5,9.31 6.79,9 6,9A3,3 0 0,0 3,12A3,3 0 0,0 6,15C6.79,15 7.5,14.69 8.04,14.19L15.16,18.34C15.11,18.55 15.08,18.77 15.08,19C15.08,20.61 16.39,21.91 18,21.91C19.61,21.91 20.92,20.61 20.92,19A2.92,2.92 0 0,0 18,16.08Z" />
                </svg>
                <span>分享</span>
            </button>
        </div>
    </div>
    

    
    <!-- 返回按钮 -->
    <a href="./moments.php" class="back-button">返回朋友圈</a>
    
    <!-- 图片查看器 -->
    <div class="image-gallery">
        <img src="" alt="查看大图" class="gallery-image">
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
    $(function() {
        // 记录访问时长
        var startTime = new Date().getTime();
        var contentId = <?php echo $contentId; ?>;
        var ownerId = <?php echo $ownerId; ?>;
        var visitorId = <?php echo $userId; ?>;
        

        
        // 页面关闭或跳转时记录访问时长
        window.addEventListener('beforeunload', function() {
            if (visitorId != ownerId) {
                var endTime = new Date().getTime();
                var duration = Math.floor((endTime - startTime) / 1000);
                
                // 发送访问时长
                navigator.sendBeacon('./record_duration.php', JSON.stringify({
                    content_id: contentId,
                    owner_id: ownerId,
                    visitor_id: visitorId,
                    duration: duration
                }));
            }
        });
        
        // 图片点击查看大图
        $('.content-image-item').on('click', function() {
            var $this = $(this);
            var imgSrc = $this.find('img').attr('src');
            var $gallery = $('.image-gallery');
            var $galleryImg = $gallery.find('.gallery-image');
            
            $galleryImg.attr('src', imgSrc);
            $gallery.css('display', 'flex');
        });
        
        // 点击大图关闭
        $('.image-gallery').on('click', function() {
            $(this).hide();
        });
        
        // 点赞功能
        $('#likeBtn').on('click', function() {
            $(this).toggleClass('active');
            if ($(this).hasClass('active')) {
                $(this).find('span').text('已赞');
            } else {
                $(this).find('span').text('赞');
            }
        });
        
        // 评论功能（模拟）
        $('#commentBtn').on('click', function() {
            alert('评论功能暂未开放');
        });
        
        // 分享功能
        $('#shareBtn').on('click', function() {
            // 检查是否在微信浏览器中
            var isWechat = /MicroMessenger/i.test(navigator.userAgent);
            
            if (isWechat) {
                // 在微信中显示分享引导
                showWechatShareGuide();
            } else if (navigator.share) {
                // 使用Web Share API
                try {
                    // 尝试分享文件（如果支持）
                    if (navigator.canShare && navigator.canShare({ files: [] })) {
                        // 先下载图片
                        fetch('<?php echo $shareImage; ?>')
                            .then(response => response.blob())
                            .then(blob => {
                                const file = new File([blob], 'share-image.jpg', { type: 'image/jpeg' });
                                navigator.share({
                                    title: '<?php echo $shareTitle; ?>',
                                    text: '<?php echo $shareDesc; ?>',
                                    url: window.location.href,
                                    files: [file]
                                }).catch(error => {
                                    console.error('Error sharing with file:', error);
                                    // 回退到普通分享
                                    navigator.share({
                                        title: '<?php echo $shareTitle; ?>',
                                        text: '<?php echo $shareDesc; ?>',
                                        url: window.location.href
                                    }).catch(console.error);
                                });
                            })
                            .catch(error => {
                                console.error('Error fetching image:', error);
                                // 回退到普通分享
                                navigator.share({
                                    title: '<?php echo $shareTitle; ?>',
                                    text: '<?php echo $shareDesc; ?>',
                                    url: window.location.href
                                }).catch(console.error);
                            });
                    } else {
                        // 不支持文件分享，使用普通分享
                        navigator.share({
                            title: '<?php echo $shareTitle; ?>',
                            text: '<?php echo $shareDesc; ?>',
                            url: window.location.href
                        }).catch(console.error);
                    }
                } catch (error) {
                    console.error('Share error:', error);
                    // 出错时使用普通分享
                    navigator.share({
                        title: '<?php echo $shareTitle; ?>',
                        text: '<?php echo $shareDesc; ?>',
                        url: window.location.href
                    }).catch(console.error);
                }
            } else {
                // 复制链接到剪贴板
                copyToClipboard(window.location.href);
                alert('链接已复制到剪贴板，您可以粘贴分享给好友');
            }
        });
        
        // 显示微信分享引导
        function showWechatShareGuide() {
            // 如果已经存在则移除
            $('.wechat-share-guide').remove();
            
            // 创建分享引导HTML
            var guideHtml = `
                <div class="wechat-share-guide">
                    <div class="guide-content">
                        <div class="guide-arrow"></div>
                        <div class="guide-close">×</div>
                        <div class="guide-icon">
                            <svg viewBox="0 0 24 24">
                                <path d="M12,2A10,10 0 0,0 2,12A10,10 0 0,0 12,22A10,10 0 0,0 22,12A10,10 0 0,0 12,2M12,8.39C13.57,9.4 15.42,10 17.42,10C18.2,10 18.95,9.91 19.67,9.74C19.88,10.45 20,11.21 20,12C20,16.41 16.41,20 12,20C9,20 6.39,18.34 5,15.89L6.61,14V16H13.5C14.33,16 15,15.33 15,14.5C15,13.67 14.33,13 13.5,13H7.59L12,8.39M8.5,5A1.5,1.5 0 0,1 10,6.5A1.5,1.5 0 0,1 8.5,8A1.5,1.5 0 0,1 7,6.5A1.5,1.5 0 0,1 8.5,5Z"></path>
                            </svg>
                        </div>
                        <div class="guide-text">点击右上角<strong>「...」</strong>按钮<br>选择<strong>「分享到朋友圈」</strong>或<strong>「发送给朋友」</strong></div>
                    </div>
                </div>
            `;
            
            // 添加到页面
            $('body').append(guideHtml);
            
            // 显示引导
            $('.wechat-share-guide').fadeIn(300);
            
            // 点击关闭或背景关闭引导
            $('.wechat-share-guide, .guide-close').on('click', function(e) {
                if (e.target === this || $(this).hasClass('guide-close')) {
                    $('.wechat-share-guide').fadeOut(300, function() {
                        $(this).remove();
                    });
                }
            });
        }
        
        // 复制文本到剪贴板
        function copyToClipboard(text) {
            var textArea = document.createElement("textarea");
            textArea.value = text;
            textArea.style.position = "fixed";  // 避免滚动到底部
            document.body.appendChild(textArea);
            textArea.focus();
            textArea.select();
            
            try {
                document.execCommand('copy');
            } catch (err) {
                console.error('无法复制内容: ', err);
            }
            
            document.body.removeChild(textArea);
        }
    });
    </script>
</body>
</html>