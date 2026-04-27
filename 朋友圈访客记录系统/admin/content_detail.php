<?php
/**
 * 朋友圈访客记录系统 - 后台内容详情
 * 
 * 主要功能：
 * 1. 显示内容详细信息
 * 2. 显示内容访问记录
 * 3. 提供内容管理功能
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

// 获取内容ID
$contentId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($contentId <= 0) {
    redirect('./contents.php');
}

// 获取内容信息
$db = Database::getInstance();
$conn = $db->getConnection();

$contentId = $db->escapeString($contentId);
$sql = "SELECT c.*, u.nickname, u.avatar 
        FROM contents c 
        LEFT JOIN users u ON c.user_id = u.id 
        WHERE c.id = '{$contentId}' AND c.status = 1 
        LIMIT 1";
$result = $conn->query($sql);

if (!$result || $result->num_rows == 0) {
    redirect('./contents.php');
}

$content = $result->fetch_assoc();

// 处理图片JSON
if (!empty($content['images'])) {
    $content['image_list'] = json_decode($content['images'], true);
} else {
    $content['image_list'] = [];
}

// 处理操作请求
$message = '';
$success = false;

// 处理内容删除
if (isset($_GET['action']) && $_GET['action'] == 'delete') {
    $sql = "UPDATE contents SET status = 0 WHERE id = '{$contentId}'";
    
    if ($conn->query($sql)) {
        $success = true;
        $message = '内容删除成功';
        redirect('./contents.php?message=' . urlencode($message) . '&success=1');
    } else {
        $message = '内容删除失败';
    }
}

// 获取访问记录
$sql = "SELECT v.*, u.nickname, u.avatar 
        FROM visitors v 
        LEFT JOIN users u ON v.visitor_id = u.id 
        WHERE v.content_id = '{$contentId}' 
        ORDER BY v.visit_time DESC 
        LIMIT 50";
$result = $conn->query($sql);

$visitLogs = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $visitLogs[] = $row;
    }
}

// 获取系统配置
$siteName = getConfig('site_name') ?: '朋友圈访客记录系统';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>内容详情 - <?php echo $siteName; ?>后台管理系统</title>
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
        .avatar-sm {
            width: 40px;
            height: 40px;
            border-radius: 50%;
        }
        .content-image {
            max-width: 100%;
            max-height: 300px;
            margin-bottom: 10px;
        }
        .content-text {
            white-space: pre-wrap;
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
                            <a class="nav-link" href="./users.php">
                                <i class="fas fa-users"></i> 用户管理
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="./contents.php">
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
                    <h1 class="h2">内容详情</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group mr-2">
                            <a href="./contents.php" class="btn btn-sm btn-outline-secondary">返回内容列表</a>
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

                <!-- 内容基本信息 -->
                <div class="card mb-4">
                    <div class="card-header">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0">内容信息</h5>
                            <div>
                                <a href="./content_detail.php?id=<?php echo $contentId; ?>&action=delete" class="btn btn-sm btn-danger" onclick="return confirm('确定要删除这条内容吗？');">删除内容</a>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <p><strong>内容ID：</strong> <?php echo $content['id']; ?></p>
                                <p>
                                    <strong>发布用户：</strong> 
                                    <a href="./user_detail.php?id=<?php echo $content['user_id']; ?>">
                                        <?php if (!empty($content['avatar'])): ?>
                                        <?php 
                                            $avatar_url = $content['avatar'];
                                            if (strpos($avatar_url, 'http') !== 0) {
                                                if (strpos($avatar_url, './') === 0) {
                                                    $avatar_url = '../' . substr($avatar_url, 2);
                                                } else if (strpos($avatar_url, '/') === 0) {
                                                    $avatar_url = '..' . $avatar_url;
                                                } else {
                                                    $avatar_url = '../' . $avatar_url;
                                                }
                                            }
                                        ?>
                                        <img src="<?php echo $avatar_url; ?>" alt="头像" class="avatar-sm">
                                        <?php endif; ?>
                                        <?php echo !empty($content['nickname']) ? htmlspecialchars($content['nickname']) : '用户ID:'.$content['user_id']; ?>
                                    </a>
                                </p>
                                <p><strong>发布时间：</strong> <?php echo date('Y-m-d H:i:s', strtotime($content['created_at'])); ?></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>访问次数：</strong> <?php 
                                    $visit_sql = "SELECT COUNT(*) as count FROM visitors WHERE content_id = '{$contentId}'";
                                    $visit_result = $conn->query($visit_sql);
                                    echo ($visit_result && $visit_result->num_rows > 0) ? $visit_result->fetch_assoc()['count'] : 0;
                                ?></p>
                                <p><strong>状态：</strong> <?php echo $content['status'] == 1 ? '<span class="text-success">正常</span>' : '<span class="text-danger">已删除</span>'; ?></p>
                                <p><strong>更新时间：</strong> <?php echo date('Y-m-d H:i:s', strtotime($content['updated_at'])); ?></p>
                            </div>
                        </div>
                        
                        <div class="content-detail">
                            <h5>内容文本：</h5>
                            <div class="content-text p-3 bg-light rounded mb-4">
                                <?php echo nl2br(htmlspecialchars($content['content'])); ?>
                            </div>
                            
                            <?php if (!empty($content['image_list'])): ?>
                            <h5>图片内容：</h5>
                            <div class="row">
                                <?php foreach ($content['image_list'] as $image): ?>
                                <?php 
                                    // 确保图片URL是完整路径
                                    $img_url = $image;
                                    if (strpos($img_url, 'http') !== 0) {
                                        if (strpos($img_url, './') === 0) {
                                            $img_url = '../' . substr($img_url, 2);
                                        } else if (strpos($img_url, '/') === 0) {
                                            $img_url = '..' . $img_url;
                                        } else {
                                            $img_url = '../' . $img_url;
                                        }
                                    }
                                ?>
                                <div class="col-md-4 mb-3">
                                    <img src="<?php echo $img_url; ?>" alt="内容图片" class="content-image img-thumbnail">
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- 访问记录 -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">访问记录</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($visitLogs)): ?>
                        <p class="text-center">暂无访问记录</p>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>访问者</th>
                                        <th>访问时间</th>
                                        <th>停留时长</th>
                                        <th>IP地址</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($visitLogs as $log): ?>
                                    <tr>
                                        <td>
                                            <a href="./user_detail.php?id=<?php echo $log['visitor_id']; ?>">
                                                <?php if (!empty($log['avatar'])): ?>
                                                <?php 
                                                    $avatar_url = $log['avatar'];
                                                    if (strpos($avatar_url, 'http') !== 0) {
                                                        if (strpos($avatar_url, './') === 0) {
                                                            $avatar_url = '../' . substr($avatar_url, 2);
                                                        } else if (strpos($avatar_url, '/') === 0) {
                                                            $avatar_url = '..' . $avatar_url;
                                                        } else {
                                                            $avatar_url = '../' . $avatar_url;
                                                        }
                                                    }
                                                ?>
                                                <img src="<?php echo $avatar_url; ?>" alt="头像" class="avatar-sm mr-2">
                                                <?php endif; ?>
                                                <?php echo !empty($log['nickname']) ? htmlspecialchars($log['nickname']) : '用户ID:'.$log['visitor_id']; ?>
                                            </a>
                                        </td>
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