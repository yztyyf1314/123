<?php
/**
 * 朋友圈访客记录系统 - 微信支付回调处理
 * 
 * 主要功能：
 * 1. 接收微信支付回调
 * 2. 验证支付结果
 * 3. 更新订单状态
 */

// 引入公共函数库
require_once './includes/functions.php';

// 获取微信支付配置
$wechatAppId = getConfig('wechat_appid');
$wechatMchId = getConfig('wechat_mchid');
$wechatKey = getConfig('wechat_key');

// 接收微信支付回调数据
$xmlData = file_get_contents('php://input');

// 记录回调日志
$logFile = ROOT_PATH . '/logs/wechat_pay_' . date('Ymd') . '.log';
$logDir = dirname($logFile);
if (!is_dir($logDir)) {
    mkdir($logDir, 0777, true);
}
file_put_contents($logFile, date('Y-m-d H:i:s') . " 接收回调：\n" . $xmlData . "\n\n", FILE_APPEND);

// 解析XML数据
function parseXML($xmlData) {
    $xml = simplexml_load_string($xmlData, 'SimpleXMLElement', LIBXML_NOCDATA);
    $data = [];
    foreach ($xml as $key => $value) {
        $data[$key] = (string)$value;
    }
    return $data;
}

// 生成签名
function generateSign($data, $key) {
    ksort($data);
    $string = '';
    foreach ($data as $k => $v) {
        if ($k != 'sign' && $v != '' && !is_array($v)) {
            $string .= $k . '=' . $v . '&';
        }
    }
    $string .= 'key=' . $key;
    return strtoupper(md5($string));
}

// 返回结果给微信
function returnResult($code = 'SUCCESS', $msg = 'OK') {
    $returnData = [
        'return_code' => $code,
        'return_msg' => $msg
    ];
    $returnXml = '<xml>';
    foreach ($returnData as $key => $value) {
        $returnXml .= '<' . $key . '><![CDATA[' . $value . ']]></' . $key . '>';
    }
    $returnXml .= '</xml>';
    echo $returnXml;
    exit;
}

// 处理回调
if (!empty($xmlData)) {
    $data = parseXML($xmlData);
    
    // 验证签名
    if (isset($data['sign'])) {
        $sign = $data['sign'];
        $generatedSign = generateSign($data, $wechatKey);
        
        if ($sign == $generatedSign) {
            // 验证支付结果
            if (isset($data['result_code']) && $data['result_code'] == 'SUCCESS') {
                // 获取订单信息
                $orderNo = $data['out_trade_no'];
                $transactionId = $data['transaction_id'];
                
                // 处理订单支付成功
                $result = handleOrderPaid($orderNo, $transactionId);
                
                if ($result) {
                    // 处理成功
                    returnResult('SUCCESS', 'OK');
                } else {
                    // 处理失败
                    returnResult('FAIL', '订单处理失败');
                }
            } else {
                // 支付失败
                returnResult('FAIL', '支付结果不成功');
            }
        } else {
            // 签名验证失败
            returnResult('FAIL', '签名验证失败');
        }
    } else {
        // 缺少签名
        returnResult('FAIL', '缺少签名');
    }
} else {
    // 没有接收到数据
    returnResult('FAIL', '没有接收到数据');
}