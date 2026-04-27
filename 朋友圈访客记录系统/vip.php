<?php
/**
 * 朋友圈访客记录系统 - VIP充值页面
 * 
 * 主要功能：
 * 1. 显示VIP套餐列表
 * 2. 提供支付功能
 * 3. 处理支付回调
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

// 检查是否是VIP用户
$isVip = isVip($userId);

// 获取VIP套餐列表
$vipPackages = getVipPackages();

// 获取支付方式
$payType = 2; // 只使用易支付

// 获取套餐ID
$packageId = isset($_GET['package_id']) ? intval($_GET['package_id']) : 0;

// 记录当前访问信息
error_log("访问 VIP 页面 - IP: " . $_SERVER['REMOTE_ADDR'] . ", 参数: " . json_encode($_GET));

// 处理支付请求
$orderNo = '';
$payUrl = '';
$selectedPackage = null;

if ($packageId > 0 && isset($_GET['pay']) && $_GET['pay'] == 1) {
    // 创建订单
    $orderNo = createVipOrder($userId, $packageId, $payType);
    
    if ($orderNo) {
        // 获取套餐信息
        foreach ($vipPackages as $package) {
            if ($package['id'] == $packageId) {
                $selectedPackage = $package;
                break;
            }
        }
        
        // 记录订单创建
        error_log("创建订单成功 - 订单号: {$orderNo}, 套餐ID: {$packageId}");
        
        // 获取套餐信息
        $amount = $selectedPackage['price'];
        $packageName = $selectedPackage['name'];
        error_log("套餐信息 - 名称: {$packageName}, 金额: {$amount}");

        // 获取支付配置
        $epayUrl = getConfig('epay_api_url');
        $epayId = getConfig('epay_pid');
        $epayKey = getConfig('epay_key');
        $notifyUrl = ROOT_URL . '/epay_notify.php';
        $returnUrl = ROOT_URL . '/epay_return.php';
        
        error_log("支付配置 - API URL: " . ($epayUrl ?: '未设置') . 
                ", 商户ID: " . ($epayId ?: '未设置') . 
                ", 密钥: " . ($epayKey ? '已设置' : '未设置'));
        
        // 检查支付配置与订单是否完整
        if (empty($epayUrl) || empty($epayId) || empty($epayKey)) {
            error_log("支付配置不完整: 订单号={$orderNo}");
        }
        
        // 确保API URL格式正确
        if (!empty($epayUrl)) {
            // 删除末尾的斜杠
            $epayUrl = rtrim($epayUrl, '/');
        }
        
        // 直接构建支付参数，不经过pay_epay.php
        $payData = [
            'pid' => $epayId,
            'type' => 'wxpay',
            'out_trade_no' => $orderNo,
            'notify_url' => $notifyUrl,
            'return_url' => $returnUrl,
            'name' => $packageName,
            'money' => $amount,
            'sitename' => getConfig('site_name') ?: '朋友圈访客记录系统'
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
        
        error_log("生成签名: {$paySign}");
        
        // 如果已经生成订单和支付参数，直接使用表单提交方式跳转
        if (!empty($orderNo) && !empty($epayUrl)) {
            error_log("使用表单提交方式直接跳转到支付页面");
            
            // 清除任何输出缓冲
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
        }
    }
}

// 获取系统配置
$siteName = getConfig('site_name') ?: '朋友圈访客记录系统';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
    <title>VIP充值 - <?php echo $siteName; ?></title>
    <link rel="stylesheet" href="./assets/css/weui.min.css">
    <link rel="stylesheet" href="./assets/css/style.css">
    <style>
        .vip-page {
            padding-bottom: 60px;
            background-color: #f8f8f8;
        }
        .page__hd {
            padding: 20px 16px;
            text-align: center;
            background: linear-gradient(135deg, #3e8ee9, #2c66b8);
            color: #fff;
            border-radius: 0 0 15px 15px;
            margin-bottom: 16px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .page__title {
            font-size: 24px;
            margin-bottom: 8px;
        }
        .page__desc {
            opacity: 0.9;
            font-size: 14px;
        }
        .vip-status-card {
            background: #fff;
            border-radius: 12px;
            margin: 0 15px 20px;
            padding: 15px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        .vip-badge {
            background-color: #ffb800;
            color: #fff;
            padding: 2px 10px;
            border-radius: 12px;
            font-weight: bold;
            font-size: 14px;
        }
        .vip-expire-info {
            font-size: 13px;
            color: #999;
            margin-top: 5px;
        }
        .vip-benefits {
            background: #fff;
            border-radius: 12px;
            margin: 0 15px 20px;
            padding: 15px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        .benefits-title {
            font-size: 16px;
            font-weight: bold;
            color: #333;
            margin-bottom: 10px;
        }
        .benefit-item {
            display: flex;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        .benefit-item:last-child {
            border-bottom: none;
        }
        .benefit-icon {
            margin-right: 10px;
            color: #3e8ee9;
            font-size: 20px;
        }
        .benefit-text {
            font-size: 15px;
            color: #333;
        }
        .vip-packages {
            background: #fff;
            border-radius: 12px;
            margin: 0 15px 20px;
            padding: 15px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        .packages-title {
            font-size: 16px;
            font-weight: bold;
            color: #333;
            margin-bottom: 10px;
        }
        .vip-package-item {
            margin-bottom: 10px;
            border: 1px solid #eee;
            border-radius: 8px;
            overflow: hidden;
            transition: all 0.3s;
        }
        .vip-package-item.active {
            border-color: #3e8ee9;
            background-color: rgba(62, 142, 233, 0.05);
        }
        .package-name {
            font-size: 16px;
            font-weight: bold;
            color: #333;
        }
        .package-desc {
            font-size: 13px;
            color: #999;
            margin-top: 4px;
        }
        .package-price {
            font-size: 18px;
            font-weight: bold;
            color: #ff5a00;
        }
        .payment-method {
            background: #fff;
            border-radius: 12px;
            margin: 0 15px 20px;
            padding: 15px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        .method-title {
            font-size: 16px;
            font-weight: bold;
            color: #333;
            margin-bottom: 10px;
        }
        .pay-btn {
            background: linear-gradient(135deg, #3e8ee9, #2c66b8);
            border-radius: 25px;
            height: 50px;
            line-height: 50px;
            font-size: 16px;
            font-weight: bold;
            margin: 20px auto;
            width: 80%;
            max-width: 300px;
            text-align: center;
            display: flex;
            justify-content: center;
            align-items: center;
            box-shadow: 0 4px 12px rgba(45, 120, 200, 0.3);
            transition: all 0.3s;
            cursor: pointer;
            color: #fff;
            text-decoration: none;
        }
        .pay-btn:hover {
            background: linear-gradient(135deg, #4e9ef9, #3c76c8);
            box-shadow: 0 6px 15px rgba(45, 120, 200, 0.4);
            transform: translateY(-2px);
            color: #fff;
            text-decoration: none;
        }
        .pay-btn:active {
            transform: scale(0.98);
            box-shadow: 0 2px 6px rgba(45, 120, 200, 0.2);
        }
        .pay-dialog {
            border-radius: 12px;
            overflow: hidden;
        }
        .pay-dialog .weui-dialog__hd {
            background-color: #3e8ee9;
            color: #fff;
            padding: 15px;
        }
        .pay-dialog .weui-dialog__bd {
            padding: 20px;
        }
        .pay-dialog .weui-dialog__bd p {
            margin-bottom: 10px;
            color: #333;
        }
        .pay-dialog .weui-dialog__ft {
            display: flex;
        }
        .pay-dialog .weui-dialog__btn_primary {
            background-color: #3e8ee9;
            color: #fff;
            flex: 1;
        }
        .weui-icon-success {
            color: #3e8ee9;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="page vip-page">
            <!-- 头部 -->
            <div class="page__hd">
                <h1 class="page__title">VIP会员</h1>
                <p class="page__desc">开通VIP，解锁所有高级功能</p>
            </div>
            
            <!-- 内容区域 -->
            <div class="page__bd">
                <?php if ($isVip): ?>
                <!-- VIP状态提示 -->
                <div class="vip-status-card">
                    <div class="benefits-title">您的VIP状态</div>
                    <div class="weui-cell" style="padding: 10px 0;">
                        <div class="weui-cell__bd">
                            <p style="font-size: 16px; font-weight: bold; color: #333;">您已是VIP用户</p>
                            <p class="vip-expire-info">有效期至：<?php echo date('Y-m-d', strtotime($userInfo['vip_expire_time'])); ?></p>
                        </div>
                        <div class="weui-cell__ft">
                            <span class="vip-badge">VIP</span>
                        </div>
                    </div>
                </div>
                <div class="vip-benefits">
                    <div class="benefits-title">VIP特权</div>
                    <div class="benefit-item">
                        <div class="benefit-icon"><i class="weui-icon-success"></i></div>
                        <div class="benefit-text">发布朋友圈内容</div>
                    </div>
                    <div class="benefit-item">
                        <div class="benefit-icon"><i class="weui-icon-success"></i></div>
                        <div class="benefit-text">查看详细访客记录</div>
                    </div>
                    <div class="benefit-item">
                        <div class="benefit-icon"><i class="weui-icon-success"></i></div>
                        <div class="benefit-text">统计访问时长与互动</div>
                    </div>
                </div>
                <div class="vip-packages">
                    <div class="packages-title">续费VIP</div>
                <?php else: ?>
                <div class="vip-benefits">
                    <div class="benefits-title">VIP特权</div>
                    <div class="benefit-item">
                        <div class="benefit-icon"><i class="weui-icon-success"></i></div>
                        <div class="benefit-text">发布朋友圈内容</div>
                    </div>
                    <div class="benefit-item">
                        <div class="benefit-icon"><i class="weui-icon-success"></i></div>
                        <div class="benefit-text">查看详细访客记录</div>
                    </div>
                    <div class="benefit-item">
                        <div class="benefit-icon"><i class="weui-icon-success"></i></div>
                        <div class="benefit-text">统计访问时长与互动</div>
                    </div>
                </div>
                <div class="vip-packages">
                    <div class="packages-title">选择VIP套餐</div>
                <?php endif; ?>
                
                <?php if (!empty($vipPackages)): ?>
                <!-- VIP套餐列表 -->
                <div id="packageList">
                    <?php foreach ($vipPackages as $package): ?>
                    <label class="weui-cell weui-cell_active weui-check__label vip-package-item <?php echo $packageId == $package['id'] ? 'active' : ''; ?>" for="package_<?php echo $package['id']; ?>">
                        <div class="weui-cell__hd" style="padding-right: 10px;">
                            <input type="radio" class="weui-check" name="package_id" id="package_<?php echo $package['id']; ?>" value="<?php echo $package['id']; ?>" <?php echo $packageId == $package['id'] ? 'checked' : ''; ?>>
                            <i class="weui-icon-checked"></i>
                        </div>
                        <div class="weui-cell__bd">
                            <p class="package-name"><?php echo $package['name']; ?></p>
                            <p class="package-desc"><?php echo $package['days']; ?>天有效期</p>
                        </div>
                        <div class="weui-cell__ft">
                            <span class="package-price">¥<?php echo number_format($package['price'], 2); ?></span>
                        </div>
                    </label>
                    <?php endforeach; ?>
                </div>
                </div>
                
                <!-- 支付按钮 -->
                <a href="javascript:;" class="weui-btn pay-btn" id="payBtn">立即开通VIP</a>
                
                <?php else: ?>
                <div class="vip-packages">
                    <div class="packages-title">套餐列表</div>
                    <div style="padding: 20px 0; text-align: center; color: #999;">
                        暂无可用套餐，请稍后再试
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if ($orderNo && $payUrl): ?>
                <!-- 直接自动跳转到支付页面 -->
                <div style="padding: 15px; background: #e8f5e9; border-radius: 5px; margin: 10px 0; text-align: center;">
                    <p>订单已创建，正在跳转到支付页面...</p>
                    <p>[订单号: <?php echo $orderNo; ?>]</p>
                    <p>[支付URL: <?php echo $payUrl; ?>]</p>
                    <p>如果没有自动跳转，请点击 <a href="<?php echo $payUrl; ?>" style="color: #4CAF50; font-weight: bold;">这里</a> 进行支付</p>
                </div>
                <script>
                    // 使用JavaScript作为备用方案跳转
                    console.log('准备通过JavaScript跳转到: <?php echo $payUrl; ?>');
                    setTimeout(function() {
                        window.location.href = "<?php echo $payUrl; ?>";
                    }, 1500);
                </script>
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
                <a href="./visitors.php" class="weui-tabbar__item">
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
        </div>
    </div>
    
    <!-- 移除Zepto，仅使用原生JavaScript -->
    <script>
    // 确保DOM加载完成后执行
    document.addEventListener('DOMContentLoaded', function() {
        console.log('DOM已加载完成');
        
        // 选择套餐高亮显示
        var packageItems = document.querySelectorAll('.vip-package-item');
        var radioInputs = document.querySelectorAll('input[name="package_id"]');
        
        console.log('找到' + packageItems.length + '个套餐项和' + radioInputs.length + '个单选框');
        
        // 为每个单选框添加change事件
        for(var i = 0; i < radioInputs.length; i++) {
            radioInputs[i].addEventListener('change', function() {
                console.log('单选框状态变化：', this.value);
                // 移除所有active类
                for(var j = 0; j < packageItems.length; j++) {
                    packageItems[j].classList.remove('active');
                }
                // 给当前选中项添加active类
                var parent = this.parentNode;
                while (parent && !parent.classList.contains('vip-package-item')) {
                    parent = parent.parentNode;
                }
                if (parent) {
                    parent.classList.add('active');
                    console.log('已添加active类到父元素');
                }
            });
        }
        
        // 为套餐项添加点击事件
        for(var i = 0; i < packageItems.length; i++) {
            packageItems[i].addEventListener('click', function(e) {
                // 防止事件冒泡导致重复触发
                if (e.target === this || !e.target.matches('input[type="radio"]')) {
                    var radio = this.querySelector('input[type="radio"]');
                    if (radio) {
                        radio.checked = true;
                        console.log('点击套餐项，选中单选框：', radio.value);
                        
                        // 移除所有active类
                        for(var j = 0; j < packageItems.length; j++) {
                            packageItems[j].classList.remove('active');
                        }
                        
                        // 添加active类
                        this.classList.add('active');
                    }
                }
            });
        }
        
        // 自动选中第一个套餐（如果没有选中）
        var checkedInputs = document.querySelectorAll('input[name="package_id"]:checked');
        if(checkedInputs.length === 0 && radioInputs.length > 0) {
            radioInputs[0].checked = true;
            console.log('自动选中第一个套餐：', radioInputs[0].value);
            
            // 添加active类到第一个套餐项
            if(packageItems.length > 0) {
                packageItems[0].classList.add('active');
            }
        }
        
        // 支付按钮点击
        var payBtn = document.getElementById('payBtn');
        if(payBtn) {
            console.log('找到支付按钮');
            
            payBtn.onclick = function(e) {
                console.log('支付按钮被点击');
                e.preventDefault(); // 阻止默认行为
                
                var checkedInput = document.querySelector('input[name="package_id"]:checked');
                console.log('选中的套餐：', checkedInput ? checkedInput.value : '无');
                
                if(checkedInput) {
                    var packageId = checkedInput.value;
                    console.log('已选套餐ID：', packageId);
                    
                    // 直接创建订单并跳转到支付
                    var url = './vip.php?package_id=' + packageId + '&pay=1';
                    console.log('准备跳转到：', url);
                    
                    // 添加加载提示
                    this.textContent = '处理中...';
                    this.disabled = true;
                    
                    // 直接跳转
                    window.location.href = url;
                } else {
                    alert('请选择套餐');
                }
                
                return false; // 阻止事件冒泡
            };
        }
    });
    </script>
</body>
</html>