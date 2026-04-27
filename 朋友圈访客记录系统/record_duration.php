<?php
/**
 * 朋友圈访客记录系统 - 记录访问时长
 * 
 * 主要功能：
 * 1. 接收访问时长数据
 * 2. 更新访问记录
 */

// 引入公共函数库
require_once './includes/functions.php';

// 获取POST数据
$postData = file_get_contents('php://input');
$data = json_decode($postData, true);

// 验证数据
if (!empty($data) && isset($data['content_id']) && isset($data['owner_id']) && isset($data['visitor_id']) && isset($data['duration'])) {
    $contentId = intval($data['content_id']);
    $ownerId = intval($data['owner_id']);
    $visitorId = intval($data['visitor_id']);
    $duration = intval($data['duration']);
    
    // 获取数据库连接
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    // 更新访问记录的时长
    $sql = "UPDATE visit_logs SET duration = '{$duration}' 
            WHERE content_id = '{$contentId}' AND owner_id = '{$ownerId}' AND visitor_id = '{$visitorId}' 
            ORDER BY id DESC LIMIT 1";
    
    $conn->query($sql);
}

// 返回空响应
header('HTTP/1.1 204 No Content');
exit;