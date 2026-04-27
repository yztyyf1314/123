<?php
/**
 * 朋友圈访客记录系统 - 发布内容接口
 */

// 错误报告
ini_set('display_errors', 1);
error_reporting(E_ALL);

// 引入公共函数库
require_once '../includes/functions.php';

// 调试输出
$debug = false; // 设置为true开启调试
function debug_log($message) {
    global $debug;
    if ($debug) {
        error_log($message);
    }
}

debug_log('API调用开始: ' . date('Y-m-d H:i:s'));
debug_log('POST数据: ' . print_r($_POST, true));
debug_log('FILES数据: ' . print_r($_FILES, true));

// 检查是否已登录
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => '请先登录']);
    exit;
}

// 检查是否是VIP用户
$userId = getCurrentUserId();
debug_log('当前用户ID: ' . $userId);

if (!isVip($userId)) {
    echo json_encode(['success' => false, 'message' => '只有VIP用户才能发布内容']);
    exit;
}

// 获取内容
$content = isset($_POST['content']) ? trim($_POST['content']) : '';
debug_log('内容: ' . $content);

// 处理图片上传
$images = [];
if (!empty($_FILES['images'])) {
    $uploadDir = '../uploads/' . date('Ym') . '/';
    debug_log('上传目录: ' . $uploadDir);
    
    // 创建上传目录
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
        debug_log('创建上传目录: ' . $uploadDir);
    }
    
    // 检查目录权限
    if (!is_writable($uploadDir)) {
        chmod($uploadDir, 0777);
        debug_log('修改目录权限: ' . $uploadDir);
    }
    
    // 处理多张图片上传
    $fileCount = count($_FILES['images']['name']);
    debug_log('图片数量: ' . $fileCount);
    
    for ($i = 0; $i < $fileCount; $i++) {
        debug_log('处理图片 #' . ($i+1));
        debug_log('文件名: ' . $_FILES['images']['name'][$i]);
        debug_log('错误码: ' . $_FILES['images']['error'][$i]);
        
        if ($_FILES['images']['error'][$i] === UPLOAD_ERR_OK) {
            $tmpName = $_FILES['images']['tmp_name'][$i];
            $fileName = $_FILES['images']['name'][$i];
            $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            
            // 检查文件类型
            $allowedExts = ['jpg', 'jpeg', 'png', 'gif'];
            debug_log('文件扩展名: ' . $fileExt);
            
            if (in_array($fileExt, $allowedExts)) {
                // 生成唯一文件名
                $newFileName = date('YmdHis') . '_' . mt_rand(1000, 9999) . '.' . $fileExt;
                $filePath = $uploadDir . $newFileName;
                debug_log('新文件路径: ' . $filePath);
                
                // 移动上传的文件
                if (move_uploaded_file($tmpName, $filePath)) {
                    // 构建图片URL
                    $imageUrl = str_replace('../', './', $uploadDir) . $newFileName;
                    $images[] = $imageUrl;
                    debug_log('图片上传成功: ' . $imageUrl);
                } else {
                    debug_log('图片上传失败: ' . $filePath);
                    debug_log('错误信息: ' . error_get_last()['message']);
                }
            } else {
                debug_log('不允许的文件类型: ' . $fileExt);
            }
        } else {
            debug_log('上传错误码: ' . $_FILES['images']['error'][$i]);
        }
    }
}

// 验证内容
if (empty($content) && empty($images)) {
    echo json_encode(['success' => false, 'message' => '请输入内容或上传图片']);
    exit;
}

// 创建内容
debug_log('准备创建内容');
$contentId = createContent($userId, $content, $images);
debug_log('创建内容结果: ' . ($contentId ? $contentId : 'false'));

if ($contentId) {
    echo json_encode(['success' => true, 'message' => '发布成功', 'content_id' => $contentId]);
    debug_log('发布成功，内容ID: ' . $contentId);
} else {
    echo json_encode(['success' => false, 'message' => '发布失败，请重试']);
    debug_log('发布失败');
} 