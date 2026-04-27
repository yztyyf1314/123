<?php
/**
 * 朋友圈访客记录系统 - 后台用户详情
 * 
 * 主要功能：
 * 1. 显示用户详细信息
 * 2. 显示用户发布的内容
 * 3. 显示用户的访问记录
 */

// 引入公共函数库
require_once '../includes/functions.php';

// 检查是否已登录
session_start();
if (!isset($_SESSION['admin_id']) || empty($_SESSION['admin_id'])) {
    redirect('./login.php');
}

// 获取管理员信息
$adminId = $_SESSION['admin_id'];
$adminUsername = $_SESSION['admin_username'];
$adminNickname = $_SESSION['admin_nickname'];

// 获取用户ID
$userId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($userId <= 0) {
    redirect('./users.php');
}

// 获取用户信息
$userInfo = getUserInfo($userId);

if (!$userInfo) {
    redirect('./users.php');
}

// 检查是否是VIP用户
$isVip = isVip($userId);

// 处理操作请求
$message = '';
$success = false;

// 处理VIP状态更新
if (isset($_GET['action'])) {
    if ($_GET['action'] == 'update_vip') {
        $days = isset($_GET['days']) ? intval($_GET['days']) : 30; // 默认30天
        
        if ($days > 0) {
            if (updateUserVip($userId, $days)) {
                $success = true;
                $message = '用户VIP状态更新成功';
                // 重新获取用户信息
                $userInfo = getUserInfo($userId);
                $isVip = isVip($userId);
            } else {
                $message = '用户VIP状态更新失败';
            }
        }
    } elseif ($_GET['action'] == 'remove_vip') {
        // 处理删除VIP时间
        if (removeUserVip($userId)) {
            $success = true;
            $message = '用户VIP时间删除成功';
            // 重新获取用户信息
            $userInfo = getUserInfo($userId);
            $isVip = isVip($userId);
        } else {
            $message = '用户VIP时间删除失败';
        }
    }
}

// 获取用户发布的内容
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$pageSize = 10;
$contentList = getContentList($userId, $page, $pageSize);

// 获取用户访问记录
$visitLogs = getUserVisitLogs($userId, 1, 10);

// 获取系统配置
$siteName = getConfig('site_name') ?: '朋友圈访客记录系统';

/**
 * 获取用户访问记录
 * @param int $userId 用户ID
 * @param int $page 页码
 * @param int $pageSize 每页数量
 * @return array 访问记录
 */
function getUserVisitLogs($userId, $page = 1, $pageSize = 10) {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    $userId = $db->escapeString($userId);
    $offset = ($page - 1) * $pageSize;
    $pageSize = intval($pageSize);
    
    $sql = "SELECT v.*, c.content, u.nickname as owner_nickname 
            FROM visit_logs v 
            LEFT JOIN contents c ON v.content_id = c.id 
            LEFT JOIN users u ON v.owner_id = u.id 
            WHERE v.visitor_id = '{$userId}' 
            ORDER BY v.visit_time DESC 
            LIMIT {$offset}, {$pageSize}";
    $result = $conn->query($sql);
    
    $logs = [];
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $logs[] = $row;
        }
    }
    
    return $logs;
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>用户详情 - <?php echo $siteName; ?>后台管理系统</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@5.15.3/css/all.min.css">
    <style>
        .sidebar {
            position: fixed;
            top: 0;
            bottom: 0;
            left: 0;
            z-index: 100;
            padding: 48px 0 0;
            box-shadow: inset -1px 0 0 rgba(0, 0, 0, .1);
            background-color: #343a40;
        }
        .sidebar-sticky {
            position: relative;
            top: 0;
            height: calc(100vh - 48px);
            padding-top: .5rem;
            overflow-x: hidden;
            overflow-y: auto;
        }
        .sidebar .nav-link {
            font-weight: 500;
            color: #fff;
            padding: .75rem 1rem;
        }
        .sidebar .nav-link:hover {
            color: #fff;
            background-color: rgba(255, 255, 255, .1);
        }
        .sidebar .nav-link.active {
            color: #fff;
            background-color: rgba(255, 255, 255, .2);
        }
        .sidebar .nav-link i {
            margin-right: 8px;
        }
        .navbar-brand {
            padding-top: .75rem;
            padding-bottom: .75rem;
            font-size: 1rem;
            background-color: rgba(0, 0, 0, .25);
            box-shadow: inset -1px 0 0 rgba(0, 0, 0, .25);
        }
        .avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
        }
        .content-thumb {
            max-width: 100px;
            max-height: 100px;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-dark sticky-top bg-dark flex-md-nowrap p-0 shadow">
        <a class="navbar-brand col-md-3 col-lg-2 mr-0 px-3" href="./index.php"><?php echo $siteName; ?>后台</a>
        <button class="navbar-toggler position-absolute d-md-none collapsed" type="button" data-toggle="collapse" data-target="#sidebarMenu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <ul class="navbar-nav px-3 ml-auto">
            <li class="nav-item text-nowrap">
                <a class="nav-link" href="./logout.php">退出登录</a>
            </li>
        </ul>
    </nav>

    <div class="container-fluid">
        <div class="row">
            <nav id="sidebarMenu" class="col-md-3 col-lg-2 d-md-block bg-dark sidebar collapse">
                <div class="sidebar-sticky pt-3">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="./index.php">
                                <i class="fas fa-tachometer-alt"></i> 控制台
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="./users.php">
                                <i class="fas fa-users"></i> 用户管理
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="./contents.php">
                                <i class="fas fa-file-alt"></i> 内容管理
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="./orders.php">
                                <i class="fas fa-shopping-cart"></i> 订单管理
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="./packages.php">
                                <i class="fas fa-box"></i> 套餐管理
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="./tutorials.php">
                                <i class="fas fa-book"></i> 教程管理
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="./settings.php">
                                <i class="fas fa-cog"></i> 系统设置
                            </a>
                        </li>

                    </ul>
                </div>
            </nav>

            <main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">用户详情</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group mr-2">
                            <a href="./users.php" class="btn btn-sm btn-outline-secondary">返回用户列表</a>
                        </div>
                    </div>
                </div>

                <?php if (!empty($message)): ?>
                <div class="alert alert-<?php echo $success ? 'success' : 'danger'; ?> alert-dismissible fade show" role="alert">
                    <?php echo $message; ?>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <?php endif; ?>

                <!-- 用户基本信息 -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">基本信息</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-2 text-center">
                                <img src="<?php echo $userInfo['avatar']; ?>" alt="头像" class="avatar mb-3">
                            </div>
                            <div class="col-md-10">
                                <div class="row">
                                    <div class="col-md-6">
                                        <p><strong>用户ID：</strong> <?php echo $userInfo['id']; ?></p>
                                        <p><strong>昵称：</strong> <?php echo htmlspecialchars($userInfo['nickname']); ?></p>
                                        <p><strong>OpenID：</strong> <?php echo $userInfo['openid']; ?></p>
                                        <p><strong>注册时间：</strong> <?php echo date('Y-m-d H:i:s', strtotime($userInfo['register_time'])); ?></p>
                                    </div>
                                    <div class="col-md-6">
                                        <p>
                                            <strong>VIP状态：</strong> 
                                            <?php if ($isVip): ?>
                                            <span class="badge badge-success">VIP</span>
                                            <?php else: ?>
                                            <span class="badge badge-secondary">普通用户</span>
                                            <?php endif; ?>
                                        </p>
                                        <p>
                                            <strong>VIP到期时间：</strong> 
                                            <?php if (!empty($userInfo['vip_expire_time'])): ?>
                                            <?php echo date('Y-m-d H:i:s', strtotime($userInfo['vip_expire_time'])); ?>
                                            <?php else: ?>
                                            -
                                            <?php endif; ?>
                                        </p>
                                        <p><strong>最后登录时间：</strong> <?php echo date('Y-m-d H:i:s', strtotime($userInfo['last_login_time'])); ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <div class="btn-group">
                            <a href="./user_detail.php?id=<?php echo $userId; ?>&action=update_vip&days=30" class="btn btn-primary">增加30天VIP</a>
                            <a href="./user_detail.php?id=<?php echo $userId; ?>&action=update_vip&days=90" class="btn btn-primary">增加90天VIP</a>
                            <a href="./user_detail.php?id=<?php echo $userId; ?>&action=update_vip&days=365" class="btn btn-primary">增加365天VIP</a>
                            <?php if (!empty($userInfo['vip_expire_time'])): ?>
                            <a href="./user_detail.php?id=<?php echo $userId; ?>&action=remove_vip" class="btn btn-danger">删除VIP时间</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- 用户发布的内容 -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">发布的内容</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($contentList)): ?>
                        <p class="text-center">该用户暂未发布任何内容</p>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>内容</th>
                                        <th>图片</th>
                                        <th>发布时间</th>
                                        <th>查看次数</th>
                                        <th>操作</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($contentList as $content): ?>
                                    <tr>
                                        <td><?php echo $content['id']; ?></td>
                                        <td><?php echo mb_substr(strip_tags($content['content']), 0, 50); ?>...</td>
                                        <td>
                                            <?php if (!empty($content['image_list'])): ?>
                                            <img src="<?php echo $content['image_list'][0]; ?>" alt="缩略图" class="content-thumb">
                                            <?php else: ?>
                                            无图片
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo date('Y-m-d H:i', strtotime($content['created_at'])); ?></td>
                                        <td><?php echo $content['view_count']; ?></td>
                                        <td>
                                            <a href="./content_detail.php?id=<?php echo $content['id']; ?>" class="btn btn-sm btn-info">查看</a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- 用户访问记录 -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">访问记录</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($visitLogs)): ?>
                        <p class="text-center">该用户暂无访问记录</p>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>访问内容</th>
                                        <th>内容所有者</th>
                                        <th>访问时间</th>
                                        <th>停留时长</th>
                                        <th>IP地址</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($visitLogs as $log): ?>
                                    <tr>
                                        <td><?php echo $log['id']; ?></td>
                                        <td><?php echo mb_substr(strip_tags($log['content']), 0, 50); ?>...</td>
                                        <td><?php echo htmlspecialchars($log['owner_nickname']); ?></td>
                                        <td><?php echo date('Y-m-d H:i:s', strtotime($log['visit_time'])); ?></td>
                                        <td><?php echo $log['duration']; ?>秒</td>
                                        <td><?php echo $log['ip']; ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/jquery@3.5.1/dist/jquery.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>