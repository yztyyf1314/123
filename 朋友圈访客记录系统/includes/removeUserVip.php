<?php
/**
 * 删除用户VIP时间函数
 * 该函数将被包含到functions.php中
 */

/**
 * 删除用户VIP状态
 * @param int $userId 用户ID
 * @return bool 是否成功
 */
function removeUserVip($userId) {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    $userId = $db->escapeString($userId);
    
    // 获取用户信息
    $user = getUserInfo($userId);
    
    if (!$user) {
        return false;
    }
    
    // 更新用户VIP状态为非VIP
    $sql = "UPDATE users SET 
            is_vip = 0, 
            vip_expire_time = NULL 
            WHERE id = '{$userId}'";
    
    return $conn->query($sql);
}