<?php
/**
 * 朋友圈访客记录系统 - 创建订单
 * 
 * 主要功能：
 * 1. 处理VIP套餐购买请求
 * 2. 创建支付订单
 * 3. 重定向到支付页面
 */

// 引入公共函数库
require_once './includes/functions.php';

// 检查用户登录状态
if (!isLoggedIn()) {
    redirect('./index.php');
    exit;
}

// 获取当前用户ID
$userId = getCurrentUserId();

// 获取套餐ID
$packageId = isset($_POST['package_id']) ? intval($_POST['package_id']) : 0;
if ($packageId <= 0) {
    redirect('./svip.php?error=invalid_package');
    exit;
}

// 获取套餐信息
$db = Database::getInstance();
$conn = $db->getConnection();

$packageId = $db->escapeString($packageId);
$sql = "SELECT * FROM vip_packages WHERE id = {$packageId} AND status = 1 LIMIT 1";
$result = $conn->query($sql);

if (!$result || $result->num_rows == 0) {
    redirect('./svip.php?error=package_not_found');
    exit;
}

$package = $result->fetch_assoc();
$packagePrice = $package['price'];
$packageName = $package['name'];

// 生成订单号
$orderNo = date('YmdHis') . rand(10000, 99999);

// 创建订单
$userId = $db->escapeString($userId);
$packageId = $db->escapeString($packageId);
$orderNo = $db->escapeString($orderNo);
$amount = $db->escapeString($packagePrice);
$createTime = date('Y-m-d H:i:s');

$sql = "INSERT INTO orders (order_no, user_id, package_id, amount, pay_type, status, create_time) 
        VALUES ('{$orderNo}', {$userId}, {$packageId}, {$amount}, 2, 0, '{$createTime}')";

if (!$conn->query($sql)) {
    error_log("创建订单失败: " . $conn->error);
    redirect('./svip.php?error=create_order_failed');
    exit;
}

// 记录日志
safeLogWrite('./logs/payment_' . date('Ymd') . '.log', "创建订单成功 - 用户ID: {$userId}, 订单号: {$orderNo}, 套餐: {$packageName}, 金额: {$amount}");

// 重定向到支付页面
redirect('./pay_epay.php?order_no=' . $orderNo);
exit;
?>
