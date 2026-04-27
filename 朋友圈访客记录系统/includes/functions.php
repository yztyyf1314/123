<?php
/**
 * 公共函数库
 */

// 引入配置文件
require_once dirname(dirname(__FILE__)) . '/config/config.php';
require_once dirname(dirname(__FILE__)) . '/config/database.php';

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}


function getCurrentUserId() {
    return isLoggedIn() ? $_SESSION['user_id'] : null;
}


function getUserInfo($userId) {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    $userId = $db->escapeString($userId);
    $sql = "SELECT * FROM users WHERE id = '{$userId}' LIMIT 1";
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    
    return null;
}



function createOrUpdateUser($openid, $nickname, $avatar) {
    // 日志文件
    $logFile = ROOT_PATH . '/logs/user_' . date('Ymd') . '.log';
    safeLogWrite($logFile, "开始创建/更新用户: openid={$openid}");
    
    if (empty($openid)) {
        safeLogWrite($logFile, "错误: OpenID为空，无法创建/更新用户");
        return false;
    }
    
    try {
        $db = Database::getInstance();
        $conn = $db->getConnection();
        
        if (empty($nickname)) {
            $nickname = '微信用户_'.substr($openid, -6);
            safeLogWrite($logFile, "警告: 昵称为空，使用默认值: {$nickname}");
        }
        
        if (empty($avatar)) {
            $avatar = './assets/images/avatar.jpg';
            safeLogWrite($logFile, "警告: 头像为空，使用默认头像");
        }
        
        $user = getUserByOpenid($openid);
        
        if ($user) {
            safeLogWrite($logFile, "用户已存在，ID: {$user['id']}，更新用户信息");
            $sql = "UPDATE users SET 
                    nickname = '{$nickname}', 
                    avatar = '{$avatar}', 
                    last_login_time = '{$now}' 
                    WHERE openid = '{$openid}'";
            $result = $conn->query($sql);
            
            if (!$result) {
                safeLogWrite($logFile, "更新用户信息失败: " . $conn->error);
                return false;
            }
            
            safeLogWrite($logFile, "成功更新用户信息");
            return $user['id'];
        } else {
            safeLogWrite($logFile, "用户不存在，创建新用户");
            $sql = "INSERT INTO users (openid, nickname, avatar, register_time, last_login_time) 
                    VALUES ('{$openid}', '{$nickname}', '{$avatar}', '{$now}', '{$now}')";
            $result = $conn->query($sql);
            
            if (!$result) {
                safeLogWrite($logFile, "创建新用户失败: " . $conn->error);
                return false;
            }
            
            $newUserId = $conn->insert_id;
            safeLogWrite($logFile, "成功创建新用户，ID: {$newUserId}");
            return $newUserId;
        }
    } catch (Exception $e) {
        safeLogWrite($logFile, "创建/更新用户异常: " . $e->getMessage());
        return false;
    }
}


function isVip($userId) {
    $user = getUserInfo($userId);
    
    if (!$user) {
        return false;
    }
    
    // 检查是否有过期时间且未过期
    return !empty($user['vip_expire_time']) && strtotime($user['vip_expire_time']) > time();
}


function updateUserVip($userId, $days) {
    $db = Database::getInstance();
    
    $userId = $db->escapeString($userId);
    $days = intval($days);
    
    // 获取用户信息
    $user = getUserInfo($userId);
    
    if (!$user) {
        return false;
    }
    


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
    
    // 更新用户VIP状态为非VIP - 只将过期时间设为NULL，因为数据库中没有is_vip字段
    $sql = "UPDATE users SET
vip_expire_time = NULL
WHERE id = '{$userId}'";
    
    // 记录日志
    $logFile = ROOT_PATH . '/logs/vip_' . date('Ymd') . '.log';
    safeLogWrite($logFile, "删除用户VIP状态: 用户ID={$userId}");
    
    return $conn->query($sql);
}

/**
 * 获取内容列表
 * @param int $userId 用户ID
 * @param int $page 页码
 * @param int $pageSize 每页数量
 * @return array 内容列表
 */
function getContentList($userId, $page = 1, $pageSize = 10) {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    $offset = ($page - 1) * $pageSize;
    $pageSize = intval($pageSize);
    
    $sql = "SELECT * FROM contents 
            ORDER BY created_at DESC 
            LIMIT {$offset}, {$pageSize}";
    $result = $conn->query($sql);
    
    $contents = [];
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            // 处理图片JSON
            if (!empty($row['images'])) {
                $row['image_list'] = json_decode($row['images'], true);
            } else {
                $row['image_list'] = [];
            }
            $contents[] = $row;
        }
    }
    
    return $contents;
}

/**
 * 获取内容详情
 * @param int $contentId 内容ID
 * @return array|null 内容详情
 */
function getContentDetail($contentId) {
    $db = Database::getInstance();
    
    $contentId = $db->escapeString($contentId);
    $sql = "SELECT * FROM contents WHERE id = '{$contentId}' AND status = 1 LIMIT 1";
    $result = $conn->query($sql);
    
        $content = $result->fetch_assoc();
        
        // 处理图片JSON
        if (!empty($content['images'])) {
            $content['image_list'] = json_decode($content['images'], true);
        } else {
            $content['image_list'] = [];
        }
        
        return $content;
    }
    
    return null;
}

/**
 * 创建内容
 * @param int $userId 用户ID
 * @param string $content 文字内容
 * @param array $images 图片数组
 * @return int|bool 内容ID或false
 */
function createContent($userId, $content, $images = []) {
    // 检查用户是否是VIP
    if (!isVip($userId)) {
        return false;
    }
    
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    $userId = $db->escapeString($userId);
    $imagesJson = !empty($images) ? json_encode($images) : '';
    
    // 记录日志
    $logFile = ROOT_PATH . '/logs/content_' . date('Ymd') . '.log';
    safeLogWrite($logFile, "尝试创建内容: 用户ID={$userId}, 内容长度=" . strlen($content) . ", 图片数量=" . count($images));
    
    // 使用正确的字段名与数据库表结构匹配
    $sql = "INSERT INTO contents (user_id, content, images, created_at, updated_at) 
            VALUES ('{$userId}', '{$content}', '{$imagesJson}', NOW(), NOW())";
    
    if ($conn->query($sql)) {
        return $conn->insert_id;
    }
    
    return false;
}

/**
 * 更新内容
 * @param int $contentId 内容ID
 * @param int $userId 用户ID
 * @param string $content 文字内容
 * @param array $images 图片数组
 * @return bool 是否成功
 */
function updateContent($contentId, $userId, $content, $images = []) {
    $db = Database::getInstance();
    
    $contentId = $db->escapeString($contentId);
    $content = $db->escapeString($content);
    $imagesJson = !empty($images) ? json_encode($images) : '';
    $imagesJson = $db->escapeString($imagesJson);
    $now = date('Y-m-d H:i:s');
    
    // 检查内容是否属于该用户
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows > 0) {
        $sql = "UPDATE contents SET 
                content = '{$content}', 
                images = '{$imagesJson}', 
                update_time = '{$now}' 
                WHERE id = '{$contentId}' AND user_id = '{$userId}'";
        
        return $conn->query($sql);
    }
    
    return false;
}

/**
 * 删除内容
 * @param int $contentId 内容ID
 * @param int $userId 用户ID
 * @return bool 是否成功
 */
function deleteContent($contentId, $userId) {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    $contentId = $db->escapeString($contentId);
    $userId = $db->escapeString($userId);
    
    // 检查内容是否属于该用户
    $sql = "SELECT id FROM contents WHERE id = '{$contentId}' AND user_id = '{$userId}' LIMIT 1";
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows > 0) {
        $sql = "UPDATE contents SET status = 0 WHERE id = '{$contentId}' AND user_id = '{$userId}'";
        return $conn->query($sql);
    }
    
    return false;
}

/**
 * 记录访问日志
 * @param int $contentId 内容ID
 * @param int $ownerId 内容所有者ID
 * @param int $visitorId 访问者ID
 * @param int $duration 访问时长（秒）
 * @return bool 是否成功
 */
function recordVisit($contentId, $ownerId, $visitorId, $duration = 0) {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    $contentId = $db->escapeString($contentId);
    $ownerId = $db->escapeString($ownerId);
    $now = date('Y-m-d H:i:s');
    $ip = getClientIp();
    $userAgent = isset($_SERVER['HTTP_USER_AGENT']) ? $db->escapeString($_SERVER['HTTP_USER_AGENT']) : '';

    // 记录访问日志 - 根据数据库表结构调整字段
    $sql = "INSERT INTO visitors (content_id, user_id, visitor_id, ip, user_agent, visit_time, device) 
            VALUES ('{$contentId}', '{$ownerId}', '{$visitorId}', '{$ip}', '{$userAgent}', '{$now}', '{$device}')";
    
    $result = $conn->query($sql);
    
    // 更新内容的访问计数
    if ($result) {
        $updateSql = "UPDATE contents SET visitors_count = visitors_count + 1 WHERE id = '{$contentId}'";
        $conn->query($updateSql);
    }
    
    return $result;
}

/**
 * 获取访客列表
 * @param int $userId 用户ID
 * @param int $page 页码
 * @param int $pageSize 每页数量
 * @return array 访客列表
 */
function getVisitorList($userId, $page = 1, $pageSize = 10) {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    $userId = $db->escapeString($userId);
    $offset = ($page - 1) * $pageSize;
    $pageSize = intval($pageSize);
    
    $sql = "SELECT v.*, u.nickname, u.avatar, c.content, c.images 
            FROM visitors v 
            LEFT JOIN users u ON v.visitor_id = u.id 
            LEFT JOIN contents c ON v.content_id = c.id 
            WHERE v.user_id = '{$userId}' 
            ORDER BY v.visit_time DESC 
            LIMIT {$offset}, {$pageSize}";
    $result = $conn->query($sql);
    
    $visitors = [];
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            // 处理图片JSON
            if (!empty($row['images'])) {
                $row['image_list'] = json_decode($row['images'], true);
                if (!empty($row['image_list'])) {
                    $row['first_image'] = $row['image_list'][0];
                }
            }
            $visitors[] = $row;
        }
    }
    
    return $visitors;
}

/**
 * 获取访客统计
 * @param int $userId 用户ID
 * @return array 访客统计
 */
function getVisitorStats($userId) {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    $userId = $db->escapeString($userId);
    
    // 总访问次数
    $sql = "SELECT COUNT(*) as total FROM visitors WHERE user_id = '{$userId}'";
    $result = $conn->query($sql);
    $totalVisits = 0;
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $totalVisits = $row['total'];
    }
    
    // 独立访客数
    $sql = "SELECT COUNT(DISTINCT visitor_id) as unique_visitors FROM visitors WHERE user_id = '{$userId}'";
    $result = $conn->query($sql);
    $uniqueVisitors = 0;
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $uniqueVisitors = $row['unique_visitors'];
    }
    
    // 今日访问次数
    $today = date('Y-m-d');
    $sql = "SELECT COUNT(*) as today_visits FROM visitors WHERE user_id = '{$userId}' AND DATE(visit_time) = '{$today}'";
    $result = $conn->query($sql);
    $todayVisits = 0;
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $todayVisits = $row['today_visits'];
    }
    
    return [
        'total_visits' => $totalVisits,
        'unique_visitors' => $uniqueVisitors,
        'today_visits' => $todayVisits
    ];
}

/**
 * 获取使用教程列表
 * @return array 教程列表
 */
function getTutorialList() {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    $sql = "SELECT * FROM tutorials WHERE status = 1 ORDER BY sort ASC";
    $result = $conn->query($sql);
    
    $tutorials = [];
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $tutorials[] = $row;
        }
    }
    
    return $tutorials;
}

/**
 * 获取VIP套餐列表
 * @return array 套餐列表
 */
function getVipPackages() {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    $sql = "SELECT * FROM vip_packages WHERE status = 1 ORDER BY id ASC";
    $result = $conn->query($sql);
    
    $packages = [];
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $packages[] = $row;
        }
    }
    
    return $packages;
}

/**
 * 创建VIP订单
 * @param int $userId 用户ID
 * @param int $packageId 套餐ID
 * @param int $payType 支付类型：1-微信支付，2-易支付
 * @return string|bool 订单号或false
 */
function createVipOrder($userId, $packageId, $payType = 1) {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    $packageId = $db->escapeString($packageId);
    $payType = intval($payType);
    
    // 获取套餐信息
    $sql = "SELECT * FROM vip_packages WHERE id = '{$packageId}' AND status = 1 LIMIT 1";
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows > 0) {
        $package = $result->fetch_assoc();
        $amount = $package['price'];
        
        // 生成订单号
        $orderNo = date('YmdHis') . rand(1000, 9999) . $userId;
        $now = date('Y-m-d H:i:s');
        
        // 创建订单
                $sql = "INSERT INTO orders (order_no, user_id, package_id, amount, pay_type, status, created_at) 
        VALUES ('{$orderNo}', '{$userId}', '{$packageId}', {$amount}, '{$payType}', 0, '{$now}')";
        
        if ($conn->query($sql)) {
            return $orderNo;
        }
    }
    
    return false;
}

/**
 * 处理订单支付成功
 * @param string $orderNo 订单号
 * @param string $transactionId 支付平台交易号
 * @return bool 是否成功
 */
function handleOrderPaid($orderNo, $transactionId) {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    $orderNo = $db->escapeString($orderNo);
    $transactionId = $db->escapeString($transactionId);
    $now = date('Y-m-d H:i:s');
    
    // 获取订单信息
    $sql = "SELECT o.*, p.duration 
            FROM orders o 
            LEFT JOIN vip_packages p ON o.package_id = p.id 
            WHERE o.order_no = '{$orderNo}' 
            LIMIT 1";
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows > 0) {
        $order = $result->fetch_assoc();
        $userId = $order['user_id'];
        $days = $order['duration'];
        
        // 记录日志
        $logFile = ROOT_PATH . '/logs/order_' . date('Ymd') . '.log';
        safeLogWrite($logFile, "处理订单支付成功: 订单号={$orderNo}, 用户ID={$userId}, 天数={$days}, 订单状态={$order['status']}");
        
        // 更新订单状态
        $sql = "UPDATE orders SET 
                status = 1, 
                pay_time = '{$now}', 
                transaction_id = '{$transactionId}' 
                WHERE order_no = '{$orderNo}'";
        $conn->query($sql);
        
        // 更新用户VIP状态
        return updateUserVip($userId, $days);
    }
    
    return false;
}

/**
 * 生成随机字符串
 * @param int $length 长度
 * @return string 随机字符串
 */
function generateRandomString($length = 16) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, strlen($characters) - 1)];
    }
    return $randomString;
}

/**
 * 获取客户端IP
 * @return string IP地址
 */
function getClientIp() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        $ip = $_SERVER['REMOTE_ADDR'];
    }
    return $ip;
}

/**
 * 重定向
 * @param string $url 目标URL
 */
function redirect($url) {
    header("Location: {$url}");
    exit;
}

/**
 * 输出JSON响应
 * @param array $data 数据
 * @param int $code 状态码
 * @param string $message 消息
 */
function jsonResponse($data = [], $code = 0, $message = 'success') {
    header('Content-Type: application/json');
    echo json_encode([
        'code' => $code,
        'message' => $message,
        'data' => $data
    ]);
    exit;
}

/**
 * 安全地写入日志文件
 * @param string $logFile 日志文件路径
 * @param string $message 日志消息
 * @param bool $append 是否追加模式
 * @return bool 是否成功
 */
function safeLogWrite($logFile, $message, $append = true) {
    try {
        // 确保日志目录存在
        $logDir = dirname($logFile);
        if (!is_dir($logDir)) {
            $mkdirResult = @mkdir($logDir, 0777, true);
            
            // 如果创建失败，尝试记录到系统临时目录
            if (!$mkdirResult) {
                $tempDir = sys_get_temp_dir();
                $logBasename = basename($logFile);
                $logFile = $tempDir . DIRECTORY_SEPARATOR . $logBasename;
                
                // 在标准错误日志中记录这个变更
                error_log("无法创建日志目录 {$logDir}，使用临时目录: {$logFile}");
            }
        }
        
        // 如果目录存在但不可写
        if (is_dir($logDir) && !is_writable($logDir)) {
            $tempDir = sys_get_temp_dir();
            $logBasename = basename($logFile);
            $logFile = $tempDir . DIRECTORY_SEPARATOR . $logBasename;
            
            // 在标准错误日志中记录这个变更
            error_log("日志目录 {$logDir} 不可写，使用临时目录: {$logFile}");
        }
        
        // 写入时间和IP信息
        $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : 'unknown';
        $logLine = date('Y-m-d H:i:s') . " [{$ip}] " . $message . "\n";
        
        // 尝试写入日志
        $result = @file_put_contents($logFile, $logLine, $append ? FILE_APPEND : 0);
        
        if ($result === false) {
            // 如果仍然失败，记录到标准错误日志
            error_log("写入日志失败: {$logFile}");
            error_log("日志内容: {$logLine}");
            return false;
        }
        
        return true;
    } catch (Exception $e) {
        // 如果发生错误，尝试记录到系统错误日志
        error_log("日志写入异常: " . $e->getMessage());
        return false;
    }
}

/**
 * 获取网站基础URL
 * @return string 网站基础URL，包括协议和域名，不包括尾部斜杠
 */
function getBaseUrl() {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
    $host = $_SERVER['HTTP_HOST'];
    
    // 微信官方接口要求完整域名，不包含任何路径
    if (isset($_SESSION['wx_api_type']) && $_SESSION['wx_api_type'] == 'official') {
        return $protocol . $host;
    }
    
    // 对于第三方接口，保留路径
    $scriptDir = dirname($_SERVER['SCRIPT_NAME']);
    
    // 如果脚本在根目录下，则去掉路径中的反斜杠或斜杠
    if ($scriptDir == '/' || $scriptDir == '\\') {
        $scriptDir = '';
    }
    
    return $protocol . $host . $scriptDir;
}

/**
 * 获取微信登录回调URL
 * @return string 回调URL
 */
function getWechatCallbackUrl() {
    // 获取网站基础URL
    $baseUrl = getBaseUrl();
    
    // 构建回调URL
    return $baseUrl . "/wechat_callback.php";
}

/**
 * 删除用户
 * @param int $userId 用户ID
 * @return bool 是否成功
 */
function deleteUser($userId) {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    $userId = $db->escapeString($userId);
    
    // 开始事务
    $conn->begin_transaction();
    
    try {
        // 1. 删除用户发布的内容
        $sql = "DELETE FROM contents WHERE user_id = '{$userId}'";
        $conn->query($sql);
        
        // 2. 删除用户的访问记录
        $sql = "DELETE FROM visit_logs WHERE visitor_id = '{$userId}' OR owner_id = '{$userId}'";
        $conn->query($sql);
        
        // 3. 删除用户的订单记录
        $sql = "DELETE FROM orders WHERE user_id = '{$userId}'";
        $conn->query($sql);
        
        // 4. 删除用户本身
        $sql = "DELETE FROM users WHERE id = '{$userId}'";
        $result = $conn->query($sql);
        
        if ($result) {
            // 提交事务
            $conn->commit();
            
            // 记录日志
            $logFile = ROOT_PATH . '/logs/user_' . date('Ymd') . '.log';
            safeLogWrite($logFile, "删除用户成功: 用户ID={$userId}");
            
            return true;
        } else {
            // 回滚事务
            $conn->rollback();
            
            // 记录日志
            $logFile = ROOT_PATH . '/logs/user_' . date('Ymd') . '.log';
            safeLogWrite($logFile, "删除用户失败: 用户ID={$userId}, 错误: " . $conn->error);
            
            return false;
        }
    } catch (Exception $e) {
        // 回滚事务
        $conn->rollback();
        
        // 记录日志
        $logFile = ROOT_PATH . '/logs/user_' . date('Ymd') . '.log';
        safeLogWrite($logFile, "删除用户异常: 用户ID={$userId}, 错误: " . $e->getMessage());
        
        return false;
    }
}
