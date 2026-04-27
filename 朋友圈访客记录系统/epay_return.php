<?php
/**
 * 朋友圈访客记录系统 - 易支付同步回调处理
 * 
 * 主要功能：
 * 1. 接收易支付同步回调
 * 2. 显示支付结果
 */

// 引入公共函数库
require_once './includes/functions.php';

// 获取易支付配置
$epayUrl = getConfig('epay_api_url');
$epayId = getConfig('epay_pid');
$epayKey = getConfig('epay_key');

// 接收易支付回调数据
$orderNo = isset($_GET['out_trade_no']) ? trim($_GET['out_trade_no']) : '';
$tradeNo = isset($_GET['trade_no']) ? trim($_GET['trade_no']) : '';
$status = isset($_GET['trade_status']) ? trim($_GET['trade_status']) : '';
$sign = isset($_GET['sign']) ? trim($_GET['sign']) : '';

// 获取系统配置
$siteName = getConfig('site_name') ?: '朋友圈访客记录系统';

// 检查订单状态
$orderStatus = false;
if (!empty($orderNo)) {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    $orderNo = $db->escapeString($orderNo);
    $sql = "SELECT status FROM orders WHERE order_no = '{$orderNo}' LIMIT 1";
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $orderStatus = ($row['status'] == 1);
    }
}

// 直接跳转到朋友圈页面
header("Location: ./moments.php?pay_success=1");
exit;
?>