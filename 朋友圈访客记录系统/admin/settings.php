<?php
/**
 * 朋友圈访客记录系统 - 后台系统设置
 * 
 * 主要功能：
 * 1. 显示系统配置列表
 * 2. 修改系统配置
 * 3. 支持微信支付和易支付配置
 */

// 引入公共函数库
require_once '../includes/functions.php';

// 启动会话
session_start();

// 处理操作请求
$message = '';
$success = false;

// 处理密码修改
if (isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $logFile = ROOT_PATH . '/logs/password_change_' . date('Ymd') . '.log';
    safeLogWrite($logFile, "收到密码修改请求");
    
    $currentPassword = isset($_POST['current_password']) ? trim($_POST['current_password']) : '';
    $newPassword = isset($_POST['new_password']) ? trim($_POST['new_password']) : '';
    $confirmPassword = isset($_POST['confirm_password']) ? trim($_POST['confirm_password']) : '';
    
    if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
        $message = '请填写所有密码字段';
        safeLogWrite($logFile, "密码字段不完整");
    } elseif ($newPassword !== $confirmPassword) {
        $message = '新密码与确认密码不匹配';
        safeLogWrite($logFile, "新密码与确认密码不匹配");
    } elseif (strlen($newPassword) < 6) {
        $message = '新密码长度不能少于6个字符';
        safeLogWrite($logFile, "新密码长度不足");
    } else {
        // 验证当前密码
        $db = Database::getInstance();
        $conn = $db->getConnection();
        
        // 获取当前登录的管理员ID
        $adminId = $_SESSION['admin_id'] ?? 0;
        
        if ($adminId) {
            $sql = "SELECT password FROM admins WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('i', $adminId);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result && $result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $storedPassword = $row['password'];
                
                // 验证当前密码是否正确（使用MD5哈希）
                if (md5($currentPassword) === $storedPassword) {
                    // 更新密码
                    $hashedPassword = md5($newPassword);
                    $updateSql = "UPDATE admins SET password = ? WHERE id = ?";
                    $updateStmt = $conn->prepare($updateSql);
                    $updateStmt->bind_param('si', $hashedPassword, $adminId);
                    
                    if ($updateStmt->execute()) {
                        $success = true;
                        $message = '密码修改成功';
                        safeLogWrite($logFile, "管理员ID[{$adminId}]密码修改成功");
                    } else {
                        $message = '密码修改失败，系统错误';
                        safeLogWrite($logFile, "密码更新失败: " . $conn->error);
                    }
                    
                    $updateStmt->close();
                } else {
                    $message = '当前密码不正确';
                    safeLogWrite($logFile, "当前密码验证失败");
                }
            } else {
                $message = '无法找到管理员账号信息';
                safeLogWrite($logFile, "找不到管理员账号，ID: {$adminId}");
            }
            
            $stmt->close();
        } else {
            $message = '您未登录或会话已过期';
            safeLogWrite($logFile, "管理员ID不存在，可能未登录");
        }
    }
}

// 处理配置更新
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['action'])) {
    // 记录提交的数据到日志
    $logFile = ROOT_PATH . '/logs/settings_' . date('Ymd') . '.log';
    safeLogWrite($logFile, "接收到表单提交数据: " . json_encode($_POST, JSON_UNESCAPED_UNICODE));
    
    // 基本设置
    $siteName = isset($_POST['site_name']) ? trim($_POST['site_name']) : '';
    $siteDescription = isset($_POST['site_description']) ? trim($_POST['site_description']) : '';
    
    // 强制付费模式设置
    $enableForcePay = isset($_POST['enable_force_pay']) ? '1' : '0';
    
    // 支付方式
    $payType = isset($_POST['pay_type']) ? intval($_POST['pay_type']) : 2; // 默认为易支付
    
    // 微信配置 - 更详细的获取和记录
    $wxAppid = isset($_POST['wx_appid']) ? trim($_POST['wx_appid']) : 'wxeb84f3752ba1fa5c';
    $wxSecret = isset($_POST['wx_secret']) ? trim($_POST['wx_secret']) : 'b20c0b69161c2cb2604191e4c8d43d7c';
    $wechatCallbackApi = isset($_POST['wechat_callback_api']) ? trim($_POST['wechat_callback_api']) : 'https://自己的回调地址-狗凯-之家源码网里自行搭建/api.php';
    
    // 易支付配置
    $epayPid = isset($_POST['epay_pid']) ? trim($_POST['epay_pid']) : '';
    $epayKey = isset($_POST['epay_key']) ? trim($_POST['epay_key']) : '';
    $epayApiUrl = isset($_POST['epay_api_url']) ? trim($_POST['epay_api_url']) : '';
    
    // 更新配置
    $configs = [
        'site_name' => $siteName,
        'site_description' => $siteDescription,
        'enable_force_pay' => $enableForcePay,
        'wx_appid' => $wxAppid,
        'wx_secret' => $wxSecret,
        'wechat_callback_api' => $wechatCallbackApi,
        'pay_type' => $payType,
        'epay_pid' => $epayPid,
        'epay_key' => $epayKey,
        'epay_api_url' => $epayApiUrl
    ];
    
    // 记录日志
    safeLogWrite($logFile, "即将更新配置: " . json_encode($configs, JSON_UNESCAPED_UNICODE));
    
    $updateSuccess = true;
    foreach ($configs as $key => $value) {
        safeLogWrite($logFile, "更新配置 [{$key}] = [{$value}]");
        if (!updateConfig($key, $value)) {
            $updateSuccess = false;
            safeLogWrite($logFile, "更新失败: {$key}");
            break;
        }
    }
    
    if ($updateSuccess) {
        $success = true;
        $message = '系统配置更新成功';
        safeLogWrite($logFile, "所有配置更新成功");
        
        // 添加验证代码，确认配置是否成功保存
        if ($success) {
            // 再次从数据库获取配置，验证保存是否成功
            $db = Database::getInstance();
            $conn = $db->getConnection();
            
            $sql = "SELECT * FROM configs WHERE `key` IN ('login_interface', 'wx_official_appid', 'wx_official_secret')";
            $result = $conn->query($sql);
            
            if ($result && $result->num_rows > 0) {
                $verifyConfigs = [];
                while ($row = $result->fetch_assoc()) {
                    $verifyConfigs[$row['key']] = $row['value'];
                }
                
                $logFile = ROOT_PATH . '/logs/settings_verify_' . date('Ymd') . '.log';
                safeLogWrite($logFile, "验证配置保存结果: " . json_encode($verifyConfigs, JSON_UNESCAPED_UNICODE));
                
                // 添加到消息中
                $message .= "<br><strong>验证结果:</strong><br>";
                $message .= "登录接口类型: " . (isset($verifyConfigs['login_interface']) ? $verifyConfigs['login_interface'] : '未设置') . "<br>";
                $message .= "官方AppID: " . (isset($verifyConfigs['wx_official_appid']) ? $verifyConfigs['wx_official_appid'] : '未设置') . "<br>";
                $message .= "官方Secret: " . (isset($verifyConfigs['wx_official_secret']) ? (empty($verifyConfigs['wx_official_secret']) ? '未设置' : '已设置') : '未设置') . "<br>";
            }
        }
    } else {
        $message = '系统配置更新失败，请查看日志';
        safeLogWrite($logFile, "配置更新失败");
    }
}

// 获取系统配置
$db = Database::getInstance();
$conn = $db->getConnection();

$sql = "SELECT * FROM configs";
$result = $conn->query($sql);

$configs = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $configs[$row['key']] = $row['value'];
    }
}

// 获取系统配置值
function getConfigValue($key, $default = '') {
    global $configs;
    return isset($configs[$key]) ? $configs[$key] : $default;
}

// 获取网站名称
$siteName = getConfigValue('site_name', '朋友圈访客记录系统');

// 引入公共头部
require_once './includes/header.php';
?>

<style>
    .settings-card {
        border-radius: 10px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        margin-bottom: 20px;
        transition: all 0.3s ease;
    }
    
    .settings-card:hover {
        box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
        transform: translateY(-2px);
    }
    
    .settings-card .card-header {
        background: linear-gradient(135deg, #007bff, #0056b3);
        color: white;
        border-radius: 10px 10px 0 0;
        font-weight: 600;
    }
    
    .nav-tabs .nav-link {
        border: 1px solid transparent;
        border-top-left-radius: .25rem;
        border-top-right-radius: .25rem;
        font-weight: 500;
        color: #495057;
        transition: all 0.2s ease;
    }
    
    .nav-tabs .nav-link:hover {
        background-color: rgba(0, 123, 255, 0.1);
        border-color: transparent;
        transform: translateY(-1px);
    }
    
    .nav-tabs .nav-link.active {
        color: #007bff;
        background: linear-gradient(to bottom, rgba(0, 123, 255, 0.1), #fff);
        border-color: #dee2e6 #dee2e6 #fff;
        border-top: 2px solid #007bff;
        margin-top: -1px;
    }
    
    .nav-tabs .nav-link i {
        margin-right: 8px;
    }
    
    .form-group label {
        font-weight: 500;
        color: #495057;
    }
    
    .form-control:focus {
        border-color: #80bdff;
        box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
    }
    
    .btn-save {
        background: linear-gradient(135deg, #28a745, #218838);
        border: none;
        border-radius: 50px;
        padding: 8px 25px;
        font-weight: 500;
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
        box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
    }
    
    .btn-save:hover {
        background: linear-gradient(135deg, #218838, #1e7e34);
        transform: translateY(-3px);
        box-shadow: 0 6px 18px rgba(40, 167, 69, 0.35);
    }
    
    .btn-save:active {
        transform: translateY(-1px);
        box-shadow: 0 3px 10px rgba(40, 167, 69, 0.3);
    }
    
    .btn-save::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
        transition: all 0.6s ease;
    }
    
    .btn-save:hover::before {
        left: 100%;
    }
    
    .btn-password {
        background: linear-gradient(135deg, #17a2b8, #138496);
        border: none;
        border-radius: 50px;
        padding: 8px 25px;
        font-weight: 500;
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
        box-shadow: 0 4px 15px rgba(23, 162, 184, 0.3);
    }
    
    .btn-password:hover {
        background: linear-gradient(135deg, #138496, #117a8b);
        transform: translateY(-3px);
        box-shadow: 0 6px 18px rgba(23, 162, 184, 0.35);
    }
    
    .btn-password:active {
        transform: translateY(-1px);
        box-shadow: 0 3px 10px rgba(23, 162, 184, 0.3);
    }
    
    .btn-password::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
        transition: all 0.6s ease;
    }
    
    .btn-password:hover::before {
        left: 100%;
    }
    
    .btn-icon {
        transition: all 0.3s ease;
    }
    
    .btn:hover .btn-icon {
        transform: rotate(20deg);
    }
    
    .settings-container {
        background-color: #f8f9fa;
        border-radius: 10px;
        padding: 30px;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        margin-bottom: 30px;
    }
    
    .password-form {
        background-color: #f8f9fa;
        border-radius: 10px;
        padding: 25px;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
    }
    
    .password-form h4 {
        color: #17a2b8;
        border-bottom: 2px solid #17a2b8;
        padding-bottom: 10px;
        margin-bottom: 20px;
    }
</style>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-4">
    <h1 class="h2"><i class="fas fa-cog mr-2 text-primary"></i>系统设置</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.location.reload()">
            <i class="fas fa-sync-alt mr-1"></i> 刷新页面
        </button>
    </div>
</div>

<?php if (!empty($message)): ?>
<div class="alert alert-<?php echo $success ? 'success' : 'danger'; ?> alert-dismissible fade show shadow-sm" role="alert">
    <div class="d-flex align-items-center">
        <i class="fas fa-<?php echo $success ? 'check-circle' : 'exclamation-circle'; ?> mr-2" style="font-size: 1.25rem;"></i>
        <strong><?php echo $message; ?></strong>
    </div>
    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
        <span aria-hidden="true">&times;</span>
    </button>
</div>

<!-- 显示当前微信配置值，帮助调试 -->
<?php if ($success): ?>
<div class="alert alert-info alert-dismissible fade show shadow-sm" role="alert">
    <div class="d-flex">
        <div class="mr-3">
            <i class="fab fa-weixin text-success" style="font-size: 2rem;"></i>
        </div>
        <div>
            <h5 class="alert-heading">当前微信配置信息</h5>
            <ul class="mb-0 pl-3">
                <li><strong>AppID:</strong> <?php echo htmlspecialchars(getConfigValue('wx_appid')); ?></li>
                <li><strong>Secret:</strong> <?php echo htmlspecialchars(getConfigValue('wx_secret')) ? '<span class="text-success"><i class="fas fa-check-circle mr-1"></i>已设置</span>' : '<span class="text-danger"><i class="fas fa-times-circle mr-1"></i>未设置</span>'; ?></li>
                <li><strong>回调接口:</strong> <?php echo htmlspecialchars(getConfigValue('wechat_callback_api')); ?></li>
            </ul>
        </div>
    </div>
    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
        <span aria-hidden="true">&times;</span>
    </button>
</div>
<?php endif; ?>
<?php endif; ?>

<!-- 系统设置表单 -->
<div class="card settings-card">
    <div class="card-header">
        <i class="fas fa-sliders-h mr-2"></i>系统参数配置
    </div>
    <div class="card-body">
        <form method="post" action="./settings.php">
            <ul class="nav nav-tabs" id="settingsTabs" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active" id="basic-tab" data-toggle="tab" href="#basic" role="tab" aria-controls="basic" aria-selected="true">
                        <i class="fas fa-cogs mr-1"></i>基本设置
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="wechat-tab" data-toggle="tab" href="#wechat" role="tab" aria-controls="wechat" aria-selected="false">
                        <i class="fab fa-weixin mr-1"></i>微信配置
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="epay-tab" data-toggle="tab" href="#epay" role="tab" aria-controls="epay" aria-selected="false">
                        <i class="fas fa-credit-card mr-1"></i>易支付配置
                    </a>
                </li>
            </ul>
            
            <div class="tab-content p-4 border border-top-0 rounded-bottom bg-white shadow-sm" id="settingsTabsContent">
                <!-- 基本设置 -->
                <div class="tab-pane fade show active" id="basic" role="tabpanel" aria-labelledby="basic-tab">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="site_name"><i class="fas fa-globe mr-1 text-primary"></i> 网站名称</label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text"><i class="fas fa-tag"></i></span>
                                    </div>
                                    <input type="text" class="form-control" id="site_name" name="site_name" value="<?php echo htmlspecialchars(getConfigValue('site_name')); ?>" required placeholder="输入网站名称">
                                </div>
                                <small class="form-text text-muted">网站名称将显示在浏览器标题栏和系统各个页面中</small>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="form-group">
                                <label><i class="fas fa-credit-card mr-1 text-primary"></i> 支付方式</label>
                                <div class="card bg-light">
                                    <div class="card-body py-2">
                                        <div class="custom-control custom-radio">
                                            <input type="radio" id="pay_type_2" name="pay_type" class="custom-control-input" value="2" <?php echo getConfigValue('pay_type', '2') == '2' ? 'checked' : ''; ?>>
                                            <label class="custom-control-label" for="pay_type_2">
                                                <i class="fas fa-credit-card mr-1 text-success"></i> 易支付
                                            </label>
                                            <small class="form-text text-muted">推荐使用易支付进行交易处理</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="site_description"><i class="fas fa-align-left mr-1 text-primary"></i> 网站描述</label>
                        <textarea class="form-control" id="site_description" name="site_description" rows="3" placeholder="输入网站简介或描述信息"><?php echo htmlspecialchars(getConfigValue('site_description')); ?></textarea>
                        <small class="form-text text-muted">网站描述将用于搜索引擎优化和分享链接展示</small>
                    </div>
                    
                    <div class="card bg-light mb-4">
                        <div class="card-header bg-primary text-white">
                            <i class="fas fa-lock mr-2"></i> 访问模式配置
                        </div>
                        <div class="card-body">
                            <div class="form-group">
                                <div class="custom-control custom-switch">
                                    <input type="checkbox" class="custom-control-input" id="enable_force_pay" name="enable_force_pay" value="1" <?php echo getConfigValue('enable_force_pay', '0') == '1' ? 'checked' : ''; ?>>
                                    <label class="custom-control-label" for="enable_force_pay">开启强制付费模式</label>
                                </div>
                                <small class="form-text text-muted">开启后用户必须付费才能使用系统功能，不允许免费访问</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="alert alert-info">
                        <div class="d-flex">
                            <div class="mr-3">
                                <i class="fas fa-info-circle text-info" style="font-size: 1.5rem;"></i>
                            </div>
                            <div>
                                <h5 class="alert-heading">基本设置提示</h5>
                                <p class="mb-0">这里的设置将影响整个系统的运行。请确保填写正确的信息，并在修改后测试系统功能。</p>
                            </div>
                        </div>
                    </div>
                </div>
                                
                                <!-- 微信配置 -->
                                <div class="tab-pane fade" id="wechat" role="tabpanel" aria-labelledby="wechat-tab">
                                    <div class="card mb-4 border-0 shadow-sm">
                                        <div class="card-header bg-success text-white">
                                            <div class="d-flex align-items-center">
                                                <i class="fab fa-weixin mr-2" style="font-size: 1.5rem;"></i>
                                                <h5 class="mb-0">微信登录配置</h5>
                                            </div>
                                        </div>
                                        <div class="card-body">
                                            <div class="alert alert-info bg-light border-left border-info" style="border-left-width: 4px !important;">
                                                <div class="d-flex">
                                                    <div class="mr-3">
                                                        <i class="fas fa-info-circle text-info" style="font-size: 1.5rem;"></i>
                                                    </div>
                                                    <div>
                                                        <h5 class="alert-heading">微信第三方登录接口信息</h5>
                                                        <p class="mb-1"><i class="fas fa-link mr-1"></i> <strong>接口地址：</strong>https://自己的回调地址-狗凯-之家源码网里自行搭建/api.php</p>
                                                        <p class="mb-0"><i class="fas fa-key mr-1"></i> <strong>默认AppID：</strong>wxeb84f3752ba1fa5c</p>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="row mt-4">
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label for="wx_appid"><i class="fas fa-id-card mr-1 text-success"></i> 微信AppID</label>
                                                        <div class="input-group">
                                                            <div class="input-group-prepend">
                                                                <span class="input-group-text bg-light"><i class="fab fa-weixin text-success"></i></span>
                                                            </div>
                                                            <input type="text" class="form-control" id="wx_appid" name="wx_appid" value="<?php echo htmlspecialchars(getConfigValue('wx_appid', 'wxeb84f3752ba1fa5c')); ?>" placeholder="输入微信AppID">
                                                        </div>
                                                        <small class="form-text text-muted">微信应用的唯一标识（默认：wxeb84f3752ba1fa5c）</small>
                                                    </div>
                                                </div>
                                                
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label for="wx_secret"><i class="fas fa-key mr-1 text-success"></i> 微信Secret</label>
                                                        <div class="input-group">
                                                            <div class="input-group-prepend">
                                                                <span class="input-group-text bg-light"><i class="fas fa-lock text-success"></i></span>
                                                            </div>
                                                            <input type="text" class="form-control" id="wx_secret" name="wx_secret" value="<?php echo htmlspecialchars(getConfigValue('wx_secret', 'b20c0b69161c2cb2604191e4c8d43d7c')); ?>" placeholder="输入微信Secret">
                                                        </div>
                                                        <small class="form-text text-muted">微信应用密钥（默认：b20c0b69161c2cb2604191e4c8d43d7c）</small>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="form-group">
                                                <label for="wechat_callback_api"><i class="fas fa-link mr-1 text-success"></i> 微信接口地址</label>
                                                <div class="input-group">
                                                    <div class="input-group-prepend">
                                                        <span class="input-group-text bg-light"><i class="fas fa-globe text-success"></i></span>
                                                    </div>
                                                    <input type="text" class="form-control" id="wechat_callback_api" name="wechat_callback_api" value="<?php echo htmlspecialchars(getConfigValue('wechat_callback_api', 'https://自己的回调地址-狗凯-之家源码网里自行搭建/api.php')); ?>" placeholder="输入微信接口地址">
                                                </div>
                                                <small class="form-text text-muted">微信接口回调地址（默认：https://自己的回调地址-狗凯-之家源码网里自行搭建/api.php）</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
<!-- 易支付配置 -->
<div class="tab-pane fade" id="epay" role="tabpanel" aria-selected="false">
    <div class="card mb-4 border-0 shadow-sm">
        <div class="card-header bg-primary text-white">
            <div class="d-flex align-items-center">
                <i class="fas fa-credit-card mr-2" style="font-size: 1.5rem;"></i>
                <h5 class="mb-0">易支付接口配置</h5>
            </div>
        </div>
        <div class="card-body">
            <div class="alert alert-info bg-light border-left border-primary" style="border-left-width: 4px !important;">
                <div class="d-flex">
                    <div class="mr-3">
                        <i class="fas fa-info-circle text-primary" style="font-size: 1.5rem;"></i>
                    </div>
                    <div>
                        <h5 class="alert-heading">易支付配置说明</h5>
                        <p class="mb-0">正确配置易支付参数可以实现自动充值功能。请确保填写的商户号、密钥和接口地址正确无误。</p>
                    </div>
                </div>
            </div>
            
            <div class="row mt-4">
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="epay_pid"><i class="fas fa-id-badge mr-1 text-primary"></i> 易支付商户号</label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-light"><i class="fas fa-store text-primary"></i></span>
                            </div>
                            <input type="text" class="form-control" id="epay_pid" name="epay_pid" value="<?php echo htmlspecialchars(getConfigValue('epay_pid')); ?>" placeholder="输入商户号">
                        </div>
                        <small class="form-text text-muted">商户号是您在易支付平台的账户ID</small>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="epay_key"><i class="fas fa-key mr-1 text-primary"></i> 易支付密钥</label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-light"><i class="fas fa-lock text-primary"></i></span>
                            </div>
                            <input type="text" class="form-control" id="epay_key" name="epay_key" value="<?php echo htmlspecialchars(getConfigValue('epay_key')); ?>" placeholder="输入密钥">
                        </div>
                        <small class="form-text text-muted">易支付密钥用于签名交易请求，请妥善保管</small>
                    </div>
                </div>
            </div>
            
            <div class="form-group">
                <label for="epay_api_url"><i class="fas fa-link mr-1 text-primary"></i> 易支付接口地址</label>
                <div class="input-group">
                    <div class="input-group-prepend">
                        <span class="input-group-text bg-light"><i class="fas fa-globe text-primary"></i></span>
                    </div>
                    <input type="text" class="form-control" id="epay_api_url" name="epay_api_url" value="<?php echo htmlspecialchars(getConfigValue('epay_api_url')); ?>" placeholder="例如：https://pay.bygoukai.com/">
                </div>
                <small class="form-text text-muted"><i class="fas fa-exclamation-circle text-warning mr-1"></i> 请输入完整的接口地址，包括http://或https://，结尾需要带/</small>
            </div>
        </div>
    </div>
</div>
            
            <div class="mt-4 mb-5 text-center">
                <button type="submit" class="btn btn-save btn-lg px-5 py-3">
                    <i class="fas fa-save mr-2 btn-icon"></i> 保存所有设置
                </button>
            </div>
        </form>
        
        <!-- 独立的密码修改表单 -->
        <form method="post" action="./settings.php" class="password-form mt-5">
            <h4 class="mb-4"><i class="fas fa-lock text-info mr-2"></i>修改管理员密码</h4>
            <input type="hidden" name="action" value="change_password">
            
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="current_password"><i class="fas fa-unlock-alt mr-1 text-primary"></i> 当前密码</label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-light"><i class="fas fa-key text-primary"></i></span>
                            </div>
                            <input type="password" class="form-control" id="current_password" name="current_password" placeholder="请输入当前密码" required>
                        </div>
                        <small class="form-text text-muted">请输入当前管理员账号的密码</small>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="new_password"><i class="fas fa-lock mr-1 text-primary"></i> 新密码</label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-light"><i class="fas fa-key text-primary"></i></span>
                            </div>
                            <input type="password" class="form-control" id="new_password" name="new_password" placeholder="请输入新密码" required>
                        </div>
                        <small class="form-text text-muted">新密码长度不能少于6个字符</small>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="confirm_password"><i class="fas fa-check-circle mr-1 text-primary"></i> 确认新密码</label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-light"><i class="fas fa-key text-primary"></i></span>
                            </div>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="请再次输入新密码" required>
                        </div>
                        <small class="form-text text-muted">请再次输入新密码以确认</small>
                    </div>
                </div>
            </div>
            
            <div class="mt-4 mb-3 text-center">
                <button type="submit" class="btn btn-password btn-lg px-5 py-3">
                    <i class="fas fa-key mr-2 btn-icon"></i> 修改密码
                </button>
            </div>
        </form>
    </div>
</div>

<?php
// 引入公共底部
require_once './includes/footer.php';
?>

<script>
$(document).ready(function() {
    // 强制付费模式已简化，不需要额外的JavaScript控制
    
    // 切换微信接口类型时显示/隐藏相应配置
    $('#login_interface').change(function() {
        var value = $(this).val();
        
        if (value == 'official') {
            // 显示官方配置，隐藏第三方配置
            $('.official-api-config').removeClass('d-none').show();
            $('.third-party-config').addClass('d-none').hide();
        } else {
            // 显示第三方配置，隐藏官方配置
            $('.official-api-config').addClass('d-none').hide();
            $('.third-party-config').removeClass('d-none').show();
        }
    });
    
    // 页面加载时也执行一次
    $('#login_interface').trigger('change');
    
    // 为密码表单添加确认提示
    $('.password-form').on('submit', function(e) {
        return confirm('确定要修改管理员密码吗？修改后需要使用新密码重新登录。');
    });
    
    // 表单提交前确认
    $('form:not(.password-form)').on('submit', function(e) {
        return confirm('确定要保存这些设置吗？更改系统设置可能会影响系统运行。');
    });
});
</script>