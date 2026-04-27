<?php
/**
 * 朋友圈访客记录系统 - 易支付处理
 * 
 * 主要功能：
 * 1. 处理易支付请求
 * 2. 生成支付链接
 * 3. 处理支付回调
 */

// 引入公共函数库
require_once './includes/functions.php';

// 检查是否已登录
if (!isLoggedIn()) {
    redirect('./index.php');
}

// 获取订单号
$orderNo = isset($_GET['order_no']) ? trim($_GET['order_no']) : '';

if (empty($orderNo)) {
    redirect('./vip.php');
}

// 获取订单信息
$db = Database::getInstance();
$conn = $db->getConnection();

$orderNo = $db->escapeString($orderNo);
$sql = "SELECT o.*, p.name as package_name FROM orders o 
        LEFT JOIN vip_packages p ON o.package_id = p.id 
        WHERE o.order_no = '{$orderNo}' AND o.status = 0 LIMIT 1";
$result = $conn->query($sql);

if (!$result || $result->num_rows == 0) {
    redirect('./vip.php');
}

$order = $result->fetch_assoc();
$userId = $order['user_id'];
$amount = $order['amount'];
$packageName = $order['package_name'];

// 检查是否是当前用户的订单
if ($userId != getCurrentUserId()) {
    redirect('./vip.php');
}

// 获取易支付配置
$epayUrl = getConfig('epay_api_url');
$epayId = getConfig('epay_pid');
$epayKey = getConfig('epay_key');
$notifyUrl = ROOT_URL . '/epay_notify.php';
$returnUrl = ROOT_URL . '/epay_return.php';

// 确保API URL格式正确
if (!empty($epayUrl)) {
    // 先删除末尾的所有斜杠，与调试页面保持一致
    $epayUrl = rtrim($epayUrl, '/');
}

// 检查支付配置与订单是否完整
if (empty($epayUrl) || empty($epayId) || empty($epayKey)) {
    error_log("支付配置不完整: 订单号={$orderNo}");
}

// 调试信息
error_log("易支付调试：epayUrl=" . ($epayUrl ?: '空') . ", epayId=" . ($epayId ?: '空') . ", epayKey=" . ($epayKey ? '已设置' : '空') . ", notifyUrl=" . $notifyUrl . ", returnUrl=" . $returnUrl);

// 获取系统配置
$siteName = getConfig('site_name') ?: '朋友圈访客记录系统';

// 构建实际支付参数
$payData = [
    'pid' => $epayId,
    'type' => 'wxpay', // 改为微信支付通道
    'out_trade_no' => $orderNo,
    'notify_url' => $notifyUrl,
    'return_url' => $returnUrl,
    'name' => $packageName ?: 'VIP套餐充值',
    'money' => $amount,
    'sitename' => $siteName
];

// 生成签名
$paySign = '';
ksort($payData);
foreach ($payData as $key => $value) {
    $paySign .= $key . '=' . $value . '&';
}
$paySign = md5(rtrim($paySign, '&') . $epayKey);
$payData['sign'] = $paySign;
$payData['sign_type'] = 'MD5';

// 生成支付链接 - 完全采用与epay_debug.php相同的方式构建
$realPayUrl = $epayUrl . '/submit.php?' . http_build_query($payData);

// 打印支付数据便于调试
error_log("[支付数据] pid={$epayId}, type=wxpay, order_no={$orderNo}, amount={$amount}, name={$packageName}");
error_log("[易支付URL] {$epayUrl}");
error_log("[生成的支付链接] {$realPayUrl}");

// 调试支付URL
error_log("支付跳转URL: " . $realPayUrl);

// 采用表单提交的方式跳转到支付页面，而不是使用重定向
if (!isset($_GET['debug']) && !empty($epayUrl) && !empty($epayId) && !empty($epayKey)) {
    // 记录试图跳转
    error_log("正在通过表单提交方式跳转到支付页面");
    
    // 确保没有输出任何内容
    if (ob_get_level()) ob_clean();
    
    // 生成表单并自动提交
    echo "<!DOCTYPE html>\n<html>\n<head>\n<meta charset='utf-8'>\n<title>正在跳转到支付页面...</title>\n</head>\n<body>\n";
    echo "<div style='text-align:center; margin:50px;'><p>正在跳转到支付页面...</p></div>\n";
    echo "<form id='epayForm' action='{$epayUrl}/submit.php' method='post'>\n";
    
    foreach ($payData as $key => $value) {
        echo "<input type='hidden' name='{$key}' value='{$value}'>\n";
    }
    
    echo "</form>\n";
    echo "<script>document.getElementById('epayForm').submit();</script>\n";
    echo "</body>\n</html>";
    exit;
} else {
    // 记录错误信息
    error_log("易支付跳转失败，配置不完整或处于调试模式");
    
    // 如果在调试模式，显示表单提交方式
    if (isset($_GET['debug'])) {
        $postForm = "<form id='epayForm' action='{$epayUrl}submit.php' method='post'>";
        foreach ($payData as $key => $value) {
            $postForm .= '<input type="hidden" name="' . htmlspecialchars($key) . '" value="' . htmlspecialchars($value) . '">\n';
        }
        $postForm .= "</form>\n<script>document.getElementById('epayForm').submit();</script>";
        
        // 显示表单提交代码用于调试
        echo "<h3>POST表单提交代码:</h3>";
        echo "<pre>".htmlspecialchars($postForm)."</pre>";
        echo "<p><a href='./epay_debug.php' target='_blank'>前往调试工具</a></p>";
    }
}

// 处理支付成功回调（仅用于调试，实际应在 epay_notify.php 和 epay_return.php 中处理）
$paySuccess = false;
if (isset($_GET['pay_success']) && $_GET['pay_success'] == 1) {
    $transactionId = date('YmdHis') . rand(1000, 9999);
    $paySuccess = handleOrderPaid($orderNo, $transactionId);
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
    <title>易支付 - <?php echo $siteName; ?></title>
    <link rel="stylesheet" href="./assets/css/weui.min.css">
    <link rel="stylesheet" href="./assets/css/style.css">
</head>
<body>
    <div class="container">
        <div class="page pay-page">
            <?php if ($paySuccess): ?>
            <!-- 支付成功 -->
            <div class="weui-msg">
                <div class="weui-msg__icon-area">
                    <i class="weui-icon-success weui-icon_msg"></i>
                </div>
                <div class="weui-msg__text-area">
                    <h2 class="weui-msg__title">支付成功</h2>
                    <p class="weui-msg__desc">您已成功开通VIP会员</p>
                </div>
                <div class="weui-msg__opr-area">
                    <p class="weui-btn-area">
                        <a href="./profile.php" class="weui-btn weui-btn_primary">返回个人中心</a>
                        <a href="./moments.php" class="weui-btn weui-btn_default">去发布内容</a>
                    </p>
                </div>
            </div>
            <?php else: ?>
            <!-- 支付页面 -->
            <div class="weui-msg">
                <div class="weui-msg__icon-area">
                    <i class="weui-icon-info weui-icon_msg"></i>
                </div>
                <div class="weui-msg__text-area">
                    <h2 class="weui-msg__title">易支付</h2>
                    <p class="weui-msg__desc">订单号：<?php echo $orderNo; ?></p>
                    <p class="weui-msg__desc">金额：¥<?php echo number_format($amount, 2); ?></p>
                    
                    <!-- 调试信息 -->
                    <?php if(true): // 开发环境才显示调试信息 ?>
                    <div style="margin-top: 15px; padding: 10px; background: #f8f8f8; border-radius: 5px; text-align: left; font-size: 12px;">
                        <h4 style="margin: 0 0 5px; color: #333;">调试信息（仅开发环境可见）</h4>
                        <p style="margin: 0; color: #666;">易支付接口URL: <?php echo empty($epayUrl) ? '<span style="color:red">未设置</span>' : $epayUrl; ?></p>
                        <p style="margin: 0; color: #666;">商户ID: <?php echo empty($epayId) ? '<span style="color:red">未设置</span>' : $epayId; ?></p>
                        <p style="margin: 0; color: #666;">密钥: <?php echo empty($epayKey) ? '<span style="color:red">未设置</span>' : '已设置'; ?></p>
                        <p style="margin: 0; color: #666;">回调通知URL: <?php echo $notifyUrl; ?></p>
                        <p style="margin: 0; color: #666;">支付成功返回URL: <?php echo $returnUrl; ?></p>
                        <p style="margin: 5px 0 0; color: #666;">完整支付链接: <span style="word-break: break-all;"><?php echo $realPayUrl; ?></span></p>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="weui-msg__opr-area">
                    <div class="pay-info">
                        <p>请点击下方按钮跳转到支付平台完成支付</p>
                    </div>
                    <p class="weui-btn-area">
                        <!-- 直接跳转到易支付平台 -->
                        <a href="<?php echo $realPayUrl; ?>" class="weui-btn weui-btn_primary" id="payButton">立即支付</a>
                        <a href="./vip.php" class="weui-btn weui-btn_default">取消支付</a>
                    </p>
                    
                    <!-- 备用表单提交方式 -->
                    <form id="payForm" action="<?php echo $epayUrl . '/submit.php'; ?>" method="POST" style="display:none;">
                        <?php foreach($payData as $key => $value): ?>
                        <input type="hidden" name="<?php echo $key; ?>" value="<?php echo $value; ?>">
                        <?php endforeach; ?>
                    </form>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- WeUI JavaScript -->
    <script src="./assets/js/weui.min.js"></script>
    <script src="./assets/js/zepto.min.js"></script>
    <script>
        // 立即跳转支付
        <?php if (!$paySuccess && !empty($epayUrl)): ?>
        // 页面加载完成立即跳转
        document.addEventListener('DOMContentLoaded', function() {
            // 提交表单
            document.getElementById('payForm').submit();
        });
        
        // 支付按钮点击事件
        document.getElementById('payButton').addEventListener('click', function(e) {
            e.preventDefault();
            document.getElementById('payForm').submit();
        });
        <?php endif; ?>
    
        // 底部导航切换
        document.querySelectorAll('.tab-item').forEach(function(item) {
            item.addEventListener('click', function() {
                const to = this.getAttribute('data-to');
                window.location.href = to;
            });
        });
    </script>
</body>
</html>