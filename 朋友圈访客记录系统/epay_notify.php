<?php
/**
 * 朋友圈访客记录系统 - 易支付回调处理
 * 
 * 主要功能：
 * 1. 接收易支付回调
 * 2. 验证支付结果
 * 3. 更新订单状态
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

// 记录回调日志
$logFile = ROOT_PATH . '/logs/epay_' . date('Ymd') . '.log';
$logDir = dirname($logFile);
if (!is_dir($logDir)) {
    mkdir($logDir, 0777, true);
}
file_put_contents($logFile, date('Y-m-d H:i:s') . " 接收回调：\n" . json_encode($_GET) . "\n\n", FILE_APPEND);

// 生成签名
function generateEpaySign($params, $key) {
    ksort($params);
    $string = '';
    foreach ($params as $k => $v) {
        if ($k != 'sign' && $k != 'sign_type' && $v != '' && !is_array($v)) {
            $string .= $k . '=' . $v . '&';
        }
    }
    $string = rtrim($string, '&');
    return md5($string . $key);
}

// 验证签名
$params = $_GET;
unset($params['sign']);
unset($params['sign_type']);
$generatedSign = generateEpaySign($params, $epayKey);

// 处理回调
if ($sign == $generatedSign) {
    // 验证支付结果
    if ($status == 'TRADE_SUCCESS') {
        // 处理订单支付成功
        $result = handleOrderPaid($orderNo, $tradeNo);
        
        if ($result) {
            // 处理成功
            echo 'success';
        } else {
            // 处理失败
            echo 'fail';
        }
    } else {
        // 支付失败
        echo 'fail';
    }
} else {
    // 签名验证失败
    echo 'sign fail';
}