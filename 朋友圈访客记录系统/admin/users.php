<?php
/**
 * 朋友圈访客记录系统 - 后台用户管理
 * 
 * 主要功能：
 * 1. 显示用户列表
 * 2. 管理用户VIP状态
 * 3. 查看用户详情
 */

// 引入公共函数库
require_once '../includes/functions.php';

// 启动会话
session_start();

// 处理操作请求
$message = '';
$success = false;

// 处理VIP状态更新和用户删除
if (isset($_GET['action']) && isset($_GET['user_id'])) {
    $userId = intval($_GET['user_id']);
    
    if ($_GET['action'] == 'update_vip') {
        $days = isset($_GET['days']) ? intval($_GET['days']) : 30; // 默认30天
        
        if ($userId > 0 && $days > 0) {
            if (updateUserVip($userId, $days)) {
                $success = true;
                $message = '用户VIP状态更新成功';
            } else {
                $message = '用户VIP状态更新失败';
            }
        }
    } elseif ($_GET['action'] == 'remove_vip') {
        // 处理删除VIP时间
        if ($userId > 0) {
            if (removeUserVip($userId)) {
                $success = true;
                $message = '用户VIP时间删除成功';
            } else {
                $message = '用户VIP时间删除失败';
            }
        }
    } elseif ($_GET['action'] == 'delete_user') {
        // 处理删除用户
        if ($userId > 0) {
            // 添加确认参数，防止误操作
            if (isset($_GET['confirm']) && $_GET['confirm'] == 'yes') {
                if (deleteUser($userId)) {
                    $success = true;
                    $message = '用户删除成功';
                } else {
                    $message = '用户删除失败';
                }
            } else {
                // 显示确认页面
                $confirmUrl = "./users.php?action=delete_user&user_id={$userId}&confirm=yes";
                echo "<!DOCTYPE html>
<html lang='zh-CN'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>确认删除 - {$siteName}后台管理系统</title>
    <link rel='stylesheet' href='https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/css/bootstrap.min.css'>
</head>
<body>
    <div class='container mt-5'>
        <div class='card'>
            <div class='card-header bg-danger text-white'>
                <h5 class='mb-0'>危险操作确认</h5>
            </div>
            <div class='card-body'>
                <h5 class='card-title'>您确定要删除ID为 {$userId} 的用户吗？</h5>
                <p class='card-text text-danger'>警告：此操作将删除该用户的所有数据，包括发布的内容、访问记录和订单记录，且无法恢复！</p>
                <div class='mt-4'>
                    <a href='{$confirmUrl}' class='btn btn-danger mr-2'>确认删除</a>
                    <a href='./users.php' class='btn btn-secondary'>取消</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>";
                exit;
            }
        }
    }
}

// 获取用户列表
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$pageSize = 20;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

$db = Database::getInstance();
$conn = $db->getConnection();

// 构建查询条件
$where = "1=1";
if (!empty($search)) {
    $search = $db->escapeString($search);
    $where .= " AND (nickname LIKE '%{$search}%' OR openid LIKE '%{$search}%')";
}

// 计算总记录数
$sql = "SELECT COUNT(*) as total FROM users WHERE {$where}";
$result = $conn->query($sql);
$total = 0;
if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $total = $row['total'];
}

// 计算总页数
$totalPages = ceil($total / $pageSize);
if ($page > $totalPages) {
    $page = $totalPages;
}
if ($page < 1) {
    $page = 1;
}

// 获取用户列表
$offset = ($page - 1) * $pageSize;
$sql = "SELECT * FROM users WHERE {$where} ORDER BY created_at DESC LIMIT {$offset}, {$pageSize}";
$result = $conn->query($sql);

$users = [];
while ($row = $result->fetch_assoc()) {
    $users[] = $row;
}

// 引入公共头部
require_once './includes/header.php';
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2"><i class="fas fa-users mr-2 text-primary"></i>用户管理</h1>
</div>

<?php if (!empty($message)): ?>
<div class="alert alert-<?php echo $success ? 'success' : 'danger'; ?> alert-dismissible fade show" role="alert">
    <?php echo $message; ?>
    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
        <span aria-hidden="true">&times;</span>
    </button>
</div>
<?php endif; ?>

<!-- 搜索表单 -->
<div class="card mb-4">
    <div class="card-body">
        <form method="get" action="./users.php" class="form-inline">
            <div class="form-group mb-2">
                <label for="search" class="sr-only">搜索</label>
                <input type="text" class="form-control" id="search" name="search" placeholder="搜索昵称或OpenID" value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <button type="submit" class="btn btn-primary mb-2 ml-2"><i class="fas fa-search mr-1"></i>搜索</button>
            <?php if (!empty($search)): ?>
            <a href="./users.php" class="btn btn-secondary mb-2 ml-2"><i class="fas fa-times mr-1"></i>清除搜索</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- 用户列表 -->
<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>头像</th>
                        <th>昵称</th>
                        <th>OpenID</th>
                        <th>VIP状态</th>
                        <th>VIP到期时间</th>
                        <th>注册时间</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="8" class="text-center">暂无用户数据</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?php echo $user['id']; ?></td>
                        <td>
                            <?php if (!empty($user['avatar'])): ?>
                            <img src="<?php echo $user['avatar']; ?>" class="rounded-circle" width="40" height="40" alt="用户头像">
                            <?php else: ?>
                            <img src="../assets/images/default-avatar.png" class="rounded-circle" width="40" height="40" alt="默认头像">
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($user['nickname']); ?></td>
                        <td><?php echo $user['openid']; ?></td>
                        <td>
                            <?php if (!empty($user['vip_expire_time']) && strtotime($user['vip_expire_time']) > time()): ?>
                            <span class="badge badge-success">VIP</span>
                            <?php else: ?>
                            <span class="badge badge-secondary">普通用户</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!empty($user['vip_expire_time']) && strtotime($user['vip_expire_time']) > time()): ?>
                            <?php echo date('Y-m-d', strtotime($user['vip_expire_time'])); ?>
                            <?php else: ?>
                            -
                            <?php endif; ?>
                        </td>
                        <td><?php echo date('Y-m-d H:i:s', strtotime($user['created_at'])); ?></td>
                        <td>
                            <div class="btn-group">
                                <button type="button" class="btn btn-sm btn-primary dropdown-toggle" data-toggle="dropdown">
                                    <i class="fas fa-cog mr-1"></i>操作
                                </button>
                                <div class="dropdown-menu dropdown-menu-right">
                                    <a class="dropdown-item" href="./user_detail.php?id=<?php echo $user['id']; ?>">
                                        <i class="fas fa-eye mr-1"></i>查看详情
                                    </a>
                                    <a class="dropdown-item" href="./users.php?action=update_vip&user_id=<?php echo $user['id']; ?>&days=30">
                                        <i class="fas fa-plus-circle mr-1"></i>增加30天VIP
                                    </a>
                                    <a class="dropdown-item" href="./users.php?action=update_vip&user_id=<?php echo $user['id']; ?>&days=90">
                                        <i class="fas fa-plus-circle mr-1"></i>增加90天VIP
                                    </a>
                                    <a class="dropdown-item" href="./users.php?action=update_vip&user_id=<?php echo $user['id']; ?>&days=365">
                                        <i class="fas fa-plus-circle mr-1"></i>增加365天VIP
                                    </a>
                                    <div class="dropdown-divider"></div>
                                    <?php if (!empty($user['vip_expire_time']) && strtotime($user['vip_expire_time']) > time()): ?>
                                    <a class="dropdown-item text-warning" href="./users.php?action=remove_vip&user_id=<?php echo $user['id']; ?>">
                                        <i class="fas fa-minus-circle mr-1"></i>删除VIP时间
                                    </a>
                                    <?php endif; ?>
                                    <a class="dropdown-item text-danger" href="javascript:confirmDelete(<?php echo $user['id']; ?>);">
                                        <i class="fas fa-trash-alt mr-1"></i>删除用户
                                    </a>
                                </div>
                            </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- 分页 -->
            <?php if ($totalPages > 1): ?>
            <nav aria-label="Page navigation">
                <ul class="pagination justify-content-center mt-4">
                    <?php if ($page > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="./users.php?page=<?php echo $page - 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">
                            <i class="fas fa-chevron-left mr-1"></i>上一页
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php
                    $startPage = max(1, $page - 2);
                    $endPage = min($totalPages, $startPage + 4);
                    if ($endPage - $startPage < 4) {
                        $startPage = max(1, $endPage - 4);
                    }
                    for ($i = $startPage; $i <= $endPage; $i++):
                    ?>
                    <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                        <a class="page-link" href="./users.php?page=<?php echo $i; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    </li>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                    <li class="page-item">
                        <a class="page-link" href="./users.php?page=<?php echo $page + 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">
                            下一页<i class="fas fa-chevron-right ml-1"></i>
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
            </nav>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
// 引入公共底部
require_once './includes/footer.php';
?>

<script>
function confirmDelete(userId) {
    if (confirm('确定要删除这个用户吗？删除后无法恢复！')) {
        window.location.href = './users.php?action=delete_user&user_id=' + userId;
    }
}
</script>
