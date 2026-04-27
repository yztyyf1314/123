<?php
/**
 * 朋友圈访客记录系统 - 后台公共头部
 * 包含导航栏和顶部栏
 */

// 检查是否已登录
if (!isset($_SESSION['admin_id']) || empty($_SESSION['admin_id'])) {
    header('Location: ./login.php');
    exit;
}

// 获取管理员信息
$adminId = $_SESSION['admin_id'];
$adminUsername = $_SESSION['admin_username'];
$adminNickname = $_SESSION['admin_nickname'];

// 获取系统配置
$siteName = getConfig('site_name') ?: '朋友圈访客记录系统';

// 获取当前页面
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>后台管理 - <?php echo $siteName; ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@5.15.3/css/all.min.css">
    <style>
        /* 全局样式 */
        body {
            font-family: 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background-color: #f8f9fa;
        }
        
        /* 顶部导航栏样式 */
        .navbar-brand {
            font-weight: 600;
            letter-spacing: 0.5px;
        }
        
        .navbar-dark .navbar-brand {
            color: #fff;
            padding: 0.75rem 1rem;
            background-color: rgba(255, 255, 255, 0.1);
            border-radius: 0.25rem;
            margin: 0.5rem;
            transition: all 0.3s ease;
        }
        
        .navbar-dark .navbar-brand:hover {
            background-color: rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
        }
        
        .navbar-dark {
            background: linear-gradient(135deg, #343a40 0%, #212529 100%);
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        }
        
        .navbar-nav .nav-link {
            padding: 0.5rem 1rem;
            color: rgba(255, 255, 255, 0.8) !important;
            transition: all 0.2s ease;
        }
        
        .navbar-nav .nav-link:hover {
            color: #fff !important;
        }
        
        .navbar-toggler {
            border: none;
            padding: 0.5rem;
        }
        
        .navbar-toggler:focus {
            outline: none;
            box-shadow: none;
        }
        
        /* 侧边栏样式 */
        .sidebar {
            position: fixed;
            top: 0;
            bottom: 0;
            left: 0;
            z-index: 100;
            padding: 48px 0 0;
            box-shadow: inset -1px 0 0 rgba(0, 0, 0, .1);
            background: linear-gradient(180deg, #343a40 0%, #212529 100%);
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
            color: rgba(255, 255, 255, 0.75);
            padding: .75rem 1.5rem;
            border-radius: 0;
            border-left: 3px solid transparent;
            transition: all 0.2s ease-in-out;
            margin: 0.2rem 0;
        }
        
        .sidebar .nav-link:hover {
            color: #fff;
            background-color: rgba(255, 255, 255, 0.1);
            border-left: 3px solid #007bff;
            transform: translateX(5px);
        }
        
        .sidebar .nav-link.active {
            color: #fff;
            background-color: rgba(0, 123, 255, 0.2);
            border-left: 3px solid #007bff;
        }
        
        .sidebar .nav-link i {
            margin-right: 0.75rem;
            color: rgba(255, 255, 255, 0.5);
            width: 20px;
            text-align: center;
            transition: all 0.2s ease;
        }
        
        .sidebar .nav-link:hover i,
        .sidebar .nav-link.active i {
            color: #007bff;
        }
        
        .sidebar-heading {
            font-size: .75rem;
            text-transform: uppercase;
            color: rgba(255, 255, 255, 0.5);
            padding: 1rem 1.5rem 0.5rem;
            font-weight: 600;
        }
        
        /* 主内容区样式 */
        [role="main"] {
            padding-top: 48px;
        }
        
        @media (min-width: 768px) {
            [role="main"] {
                padding-top: 48px;
            }
        }
        
        /* 页面标题样式 */
        .page-header {
            margin-bottom: 1.5rem;
            border-bottom: 1px solid #dee2e6;
            padding-bottom: 1rem;
        }
        
        .page-header h1 {
            font-weight: 600;
            color: #343a40;
            display: flex;
            align-items: center;
        }
        
        .page-header h1 i {
            margin-right: 0.75rem;
            color: #007bff;
        }
        
        /* 卡片样式 */
        .card {
            border: none;
            border-radius: 0.5rem;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
            transition: all 0.3s ease;
            margin-bottom: 1.5rem;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
        }
        
        .card-header {
            background-color: #f8f9fa;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            font-weight: 600;
            padding: 1rem 1.25rem;
        }
        
        .card-header i {
            margin-right: 0.5rem;
            color: #007bff;
        }
        
        /* 表格样式 */
        .table-container {
            background-color: #fff;
            border-radius: 0.5rem;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
            padding: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .table {
            margin-bottom: 0;
        }
        
        .table th {
            border-top: none;
            background-color: #f8f9fa;
            font-weight: 600;
            color: #495057;
        }
        
        .table td {
            vertical-align: middle;
        }
        
        /* 按钮样式 */
        .btn {
            border-radius: 0.25rem;
            font-weight: 500;
            padding: 0.375rem 1rem;
            transition: all 0.2s ease;
        }
        
        .btn-primary {
            background-color: #007bff;
            border-color: #007bff;
        }
        
        .btn-primary:hover {
            background-color: #0069d9;
            border-color: #0062cc;
            transform: translateY(-2px);
            box-shadow: 0 0.5rem 1rem rgba(0, 123, 255, 0.15);
        }
        
        .btn-outline-primary {
            color: #007bff;
            border-color: #007bff;
        }
        
        .btn-outline-primary:hover {
            background-color: #007bff;
            border-color: #007bff;
            transform: translateY(-2px);
            box-shadow: 0 0.5rem 1rem rgba(0, 123, 255, 0.15);
        }
        
        /* 统计卡片样式 */
        .stats-card {
            border-radius: 0.5rem;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            background-color: #fff;
            transition: all 0.3s ease;
        }
        
        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
        }
        
        .stats-card-value {
            font-size: 2.5rem;
            font-weight: 700;
            color: #343a40;
            margin-bottom: 0.5rem;
        }
        
        .stats-card-title {
            font-size: 1rem;
            color: #6c757d;
            margin-bottom: 0;
        }
        
        .stats-card i {
            font-size: 2.5rem;
            opacity: 0.2;
            position: absolute;
            top: 1rem;
            right: 1rem;
            color: #343a40;
        }
        
        /* 表单样式 */
        .form-control {
            border-radius: 0.25rem;
            padding: 0.5rem 0.75rem;
            border: 1px solid #ced4da;
            transition: all 0.2s ease;
        }
        
        .form-control:focus {
            border-color: #80bdff;
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
        }
        
        .form-group label {
            font-weight: 500;
            color: #495057;
            margin-bottom: 0.5rem;
        }
        
        /* 分页样式 */
        .pagination {
            margin-bottom: 0;
        }
        
        .page-link {
            color: #007bff;
            border: 1px solid #dee2e6;
            transition: all 0.2s ease;
        }
        
        .page-link:hover {
            background-color: #e9ecef;
            border-color: #dee2e6;
            color: #0056b3;
        }
        
        .page-item.active .page-link {
            background-color: #007bff;
            border-color: #007bff;
        }
        
        /* 徽章样式 */
        .badge {
            font-weight: 500;
            padding: 0.35em 0.65em;
            border-radius: 0.25rem;
        }
        
        /* 提示框样式 */
        .alert {
            border: none;
            border-radius: 0.5rem;
            padding: 1rem 1.25rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        }
        
        .alert-dismissible .close {
            padding: 1rem 1.25rem;
        }
        
        /* 下拉菜单样式 */
        .dropdown-menu {
            border: none;
            border-radius: 0.5rem;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
            padding: 0.5rem 0;
        }
        
        .dropdown-item {
            padding: 0.5rem 1.5rem;
            transition: all 0.2s ease;
        }
        
        .dropdown-item:hover {
            background-color: #f8f9fa;
            color: #16181b;
        }
        
        .dropdown-item i {
            margin-right: 0.5rem;
            width: 20px;
            text-align: center;
            color: #6c757d;
        }
        
        .dropdown-divider {
            margin: 0.5rem 0;
        }
        
        /* 标题样式 */
        h2 {
            font-weight: 600;
            color: #343a40;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #007bff;
            display: inline-block;
        }
        
        /* 统计数值样式 */
        .today-stats-value {
            font-size: 2.5rem;
            font-weight: bold;
            color: #495057;
            text-align: center;
            padding: 1rem 0;
        }
        
        /* 卡片计数器样式 */
        .card-counter {
            padding: 1.5rem;
            border-radius: 0.5rem;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
            margin-bottom: 1.5rem;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .card-counter:hover {
            transform: translateY(-5px);
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
        }
        
        .card-counter i {
            font-size: 4rem;
            opacity: 0.2;
            position: absolute;
            bottom: -0.5rem;
            right: 0.5rem;
        }
        
        .card-counter .count-numbers {
            position: absolute;
            right: 1.5rem;
            top: 1.5rem;
            font-size: 2rem;
            font-weight: bold;
        }
        
        .card-counter .count-name {
            position: absolute;
            right: 1.5rem;
            bottom: 1.5rem;
            font-size: 1rem;
            text-transform: uppercase;
            opacity: 0.8;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-dark sticky-top bg-dark flex-md-nowrap p-0 shadow">
        <a class="navbar-brand col-md-3 col-lg-2 mr-0 px-3" href="./">
            <i class="fas fa-chart-line mr-2"></i><?php echo $siteName; ?>
        </a>
        <button class="navbar-toggler position-absolute d-md-none collapsed" type="button" data-toggle="collapse" data-target="#sidebarMenu" aria-controls="sidebarMenu" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <ul class="navbar-nav px-3 ml-auto d-flex flex-row">
            <li class="nav-item mr-3">
                <a class="nav-link" href="../index.php" target="_blank">
                    <i class="fas fa-external-link-alt mr-1"></i>访问前台
                </a>
            </li>
            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    <i class="fas fa-user-circle mr-1"></i><?php echo $adminNickname; ?>
                </a>
                <div class="dropdown-menu dropdown-menu-right" aria-labelledby="userDropdown">
                    <a class="dropdown-item" href="./settings.php">
                        <i class="fas fa-cog"></i>系统设置
                    </a>
                    <div class="dropdown-divider"></div>
                    <a class="dropdown-item" href="./logout.php">
                        <i class="fas fa-sign-out-alt"></i>退出登录
                    </a>
                </div>
            </li>
        </ul>
    </nav>

    <div class="container-fluid">
        <div class="row">
            <nav id="sidebarMenu" class="col-md-3 col-lg-2 d-md-block bg-dark sidebar collapse">
                <div class="sidebar-sticky pt-3">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link <?php echo $currentPage == 'index.php' ? 'active' : ''; ?>" href="./index.php">
                                <i class="fas fa-tachometer-alt"></i>控制台
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $currentPage == 'users.php' ? 'active' : ''; ?>" href="./users.php">
                                <i class="fas fa-users"></i>用户管理
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $currentPage == 'contents.php' || $currentPage == 'content_detail.php' ? 'active' : ''; ?>" href="./contents.php">
                                <i class="fas fa-file-alt"></i>内容管理
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $currentPage == 'orders.php' ? 'active' : ''; ?>" href="./orders.php">
                                <i class="fas fa-shopping-cart"></i>订单管理
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $currentPage == 'packages.php' ? 'active' : ''; ?>" href="./packages.php">
                                <i class="fas fa-box"></i>套餐管理
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $currentPage == 'tutorials.php' ? 'active' : ''; ?>" href="./tutorials.php">
                                <i class="fas fa-book"></i>教程管理
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $currentPage == 'settings.php' ? 'active' : ''; ?>" href="./settings.php">
                                <i class="fas fa-cog"></i>系统设置
                            </a>
                        </li>
                    </ul>
                    
                    <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-muted">
                        <span>系统信息</span>
                    </h6>
                    <ul class="nav flex-column mb-2">
                        <li class="nav-item">
                            <div class="nav-link">
                                <i class="fas fa-clock"></i>
                                <small><?php echo date('Y-m-d H:i'); ?></small>
                            </div>
                        </li>
                        <li class="nav-item">
                            <div class="nav-link">
                                <i class="fas fa-server"></i>
                                <small>PHP v<?php echo phpversion(); ?></small>
                            </div>
                        </li>
                    </ul>
                </div>
            </nav>

            <main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-md-4">
