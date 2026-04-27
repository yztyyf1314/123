<?php
/**
 * 朋友圈访客记录系统 - 发布内容页面
 * 
 * 主要功能：
 * 1. 提供内容发布表单
 * 2. 处理内容发布请求
 * 3. 支持图片上传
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
if (!isVip($userId)) {
    // 设置提示消息
    $_SESSION['flash_message'] = array(
        'type' => 'error',
        'message' => '发布朋友圈需要开通VIP会员，请先开通VIP。'
    );
    // 重定向到VIP开通页面
    redirect('./vip.php');
}

// 获取系统配置
$siteName = getConfig('site_name') ?: '朋友圈访客记录系统';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
    <title>发布内容 - <?php echo $siteName; ?></title>
    <link rel="stylesheet" href="./assets/css/weui.min.css">
    <link rel="stylesheet" href="./assets/css/style.css">
    <style>
        .page {
            background: #f5f5f5;
            min-height: 100vh;
        }
        .navbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 44px;
            background: #07c160;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 15px;
            z-index: 100;
        }
        .navbar__cancel {
            color: #fff;
            font-size: 16px;
            text-decoration: none;
        }
        .navbar__title {
            font-size: 17px;
            font-weight: 500;
        }
        .navbar__publish {
            color: #fff;
            font-size: 16px;
            background: none;
            border: none;
            padding: 5px 0;
        }
        .navbar__publish.disabled {
            opacity: 0.5;
            pointer-events: none;
        }
        .content-area {
            margin-top: 44px;
            padding: 15px;
            background: #fff;
        }
        .content-input {
            width: 100%;
            min-height: 150px;
            border: none;
            font-size: 16px;
            line-height: 1.6;
            padding: 0;
            resize: none;
        }
        .content-input::placeholder {
            color: #999;
        }
        .image-uploader {
            padding: 15px;
            background: #fff;
        }
        .image-list {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-bottom: 10px;
        }
        .image-item {
            position: relative;
            padding-bottom: 100%;
            background: #f7f7f7;
            border-radius: 8px;
            overflow: hidden;
        }
        .image-item img {
            position: absolute;
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .image-item__delete {
            position: absolute;
            top: 5px;
            right: 5px;
            width: 20px;
            height: 20px;
            background: rgba(0,0,0,0.5);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 16px;
            line-height: 1;
        }
        .image-uploader__btn {
            width: 100%;
            padding-bottom: 100%;
            background: #f7f7f7;
            border: 1px dashed #ddd;
            border-radius: 8px;
            position: relative;
            cursor: pointer;
        }
        .image-uploader__btn::before,
        .image-uploader__btn::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: #ddd;
        }
        .image-uploader__btn::before {
            width: 2px;
            height: 20px;
        }
        .image-uploader__btn::after {
            width: 20px;
            height: 2px;
        }
        .image-counter {
            text-align: right;
            color: #999;
            font-size: 14px;
            margin-top: 5px;
        }
        #imageInput {
            display: none;
        }
    </style>
</head>
<body>
    <div class="page">
        <!-- 顶部导航栏 -->
        <div class="navbar">
            <a href="./moments.php" class="navbar__cancel">取消</a>
            <span class="navbar__title">发布内容</span>
            <button class="navbar__publish" id="publishBtn">发布</button>
        </div>

        <!-- 表单 -->
        <form id="postForm" action="./api/publish.php" method="post" enctype="multipart/form-data" style="display:none;">
            <input type="hidden" name="content" id="hiddenContent">
            <!-- 图片将通过JavaScript动态添加 -->
        </form>

        <!-- 内容输入区域 -->
        <div class="content-area">
            <textarea class="content-input" id="contentInput" placeholder="分享你的精彩瞬间..." maxlength="1000"></textarea>
        </div>

        <!-- 图片上传区域 -->
        <div class="image-uploader">
            <div class="image-list" id="imageList">
                <div class="image-item image-uploader__btn" id="uploadBtn"></div>
            </div>
            <!-- 文件输入框放在外面，避免事件冲突 -->
            <input type="file" id="imageInput" accept="image/*" multiple style="display:none;">
            <div class="image-counter">
                <span id="imageCount">0</span>/9
            </div>
        </div>
    </div>

    <!-- 先加载jQuery，确保可用 -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        // 使用纯JavaScript确保jQuery加载成功后再执行
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof jQuery === 'undefined') {
                // 如果jQuery未加载，使用原生JavaScript
                console.log("jQuery未加载，使用原生JS");
                
                // 获取DOM元素
                var contentInput = document.getElementById('contentInput');
                var imageInput = document.getElementById('imageInput');
                var imageList = document.getElementById('imageList');
                var uploadBtn = document.getElementById('uploadBtn');
                var publishBtn = document.getElementById('publishBtn');
                var imageCount = document.getElementById('imageCount');
                var images = [];

                // 默认禁用发布按钮
                publishBtn.classList.add('disabled');

                // 监听内容输入
                contentInput.addEventListener('input', checkPublishState);

                // 监听图片上传按钮点击
                uploadBtn.addEventListener('click', function(e) {
                    // 清除之前的事件，避免重复绑定
                    e.preventDefault();
                    e.stopPropagation();
                    // 直接触发文件选择
                    imageInput.click();
                });

                // 监听图片选择
                imageInput.addEventListener('change', function(e) {
                    var files = e.target.files;
                    if (files && files.length > 0) {
                        var remainingSlots = 9 - images.length;
                        var filesToAdd = Math.min(files.length, remainingSlots);

                        for (var i = 0; i < filesToAdd; i++) {
                            var file = files[i];
                            var reader = new FileReader();

                            reader.onload = function(e) {
                                var imageUrl = e.target.result;
                                addImagePreview(imageUrl);
                                images.push(file);
                                updateImageCounter();
                                checkPublishState();
                            };

                            reader.readAsDataURL(file);
                        }
                    }
                    this.value = '';
                });

                // 添加图片预览
                function addImagePreview(imageUrl) {
                    var imageItem = document.createElement('div');
                    imageItem.className = 'image-item';
                    imageList.insertBefore(imageItem, uploadBtn);
                    
                    var img = document.createElement('img');
                    img.src = imageUrl;
                    imageItem.appendChild(img);
                    
                    var deleteBtn = document.createElement('div');
                    deleteBtn.className = 'image-item__delete';
                    deleteBtn.textContent = '×';
                    imageItem.appendChild(deleteBtn);
                    
                    deleteBtn.addEventListener('click', function() {
                        var items = imageList.querySelectorAll('.image-item');
                        for (var i = 0; i < items.length; i++) {
                            if (items[i] === imageItem) {
                                images.splice(i, 1);
                                break;
                            }
                        }
                        imageItem.remove();
                        updateImageCounter();
                        checkPublishState();
                    });

                    if (images.length >= 9) {
                        uploadBtn.style.display = 'none';
                    }
                }

                // 更新图片计数
                function updateImageCounter() {
                    imageCount.textContent = images.length;
                }

                // 检查发布按钮状态
                function checkPublishState() {
                    var hasContent = contentInput.value.trim().length > 0;
                    var hasImages = images.length > 0;
                    
                    if (hasContent || hasImages) {
                        publishBtn.classList.remove('disabled');
                    } else {
                        publishBtn.classList.add('disabled');
                    }
                }

                // 发布按钮点击事件
                publishBtn.addEventListener('click', function() {
                    var hasContent = contentInput.value.trim().length > 0;
                    var hasImages = images.length > 0;
                    
                    if (!hasContent && !hasImages) {
                        alert('请输入内容或上传图片');
                        return;
                    }
                    
                    var content = contentInput.value.trim();
                    
                    // 准备表单提交
                    document.getElementById('hiddenContent').value = content;
                    document.getElementById('postForm').submit();
                });
            } else {
                // 使用jQuery
                console.log("jQuery已加载，使用jQuery");
                
                // 获取DOM元素
                var $contentInput = $('#contentInput');
                var $imageInput = $('#imageInput');
                var $imageList = $('#imageList');
                var $uploadBtn = $('#uploadBtn');
                var $publishBtn = $('#publishBtn');
                var $imageCount = $('#imageCount');
                var images = [];

                // 默认禁用发布按钮
                $publishBtn.addClass('disabled');

                // 监听内容输入
                $contentInput.on('input', function() {
                    checkPublishState();
                });

                // 监听图片上传按钮点击
                $uploadBtn.on('click', function(e) {
                    // 清除之前的事件，避免重复绑定
                    e.preventDefault();
                    e.stopPropagation();
                    // 直接触发文件选择
                    $imageInput[0].click();
                });

                // 监听图片选择
                $imageInput.on('change', function(e) {
                    var files = e.target.files;
                    if (files && files.length > 0) {
                        var remainingSlots = 9 - images.length;
                        var filesToAdd = Math.min(files.length, remainingSlots);

                        for (var i = 0; i < filesToAdd; i++) {
                            var file = files[i];
                            var reader = new FileReader();

                            reader.onload = function(e) {
                                var imageUrl = e.target.result;
                                addImagePreview(imageUrl);
                                images.push(file);
                                updateImageCounter();
                                checkPublishState();
                            };

                            reader.readAsDataURL(file);
                        }
                    }
                    this.value = '';
                });

                // 添加图片预览
                function addImagePreview(imageUrl) {
                    var $imageItem = $('<div class="image-item">').insertBefore($uploadBtn);
                    $('<img>').attr('src', imageUrl).appendTo($imageItem);
                    $('<div class="image-item__delete">×</div>')
                        .appendTo($imageItem)
                        .on('click', function() {
                            var index = $imageItem.index();
                            images.splice(index, 1);
                            $imageItem.remove();
                            updateImageCounter();
                            checkPublishState();
                        });

                    if (images.length >= 9) {
                        $uploadBtn.hide();
                    }
                }

                // 更新图片计数
                function updateImageCounter() {
                    $imageCount.text(images.length);
                }

                // 检查发布按钮状态
                function checkPublishState() {
                    var hasContent = $contentInput.val().trim().length > 0;
                    var hasImages = images.length > 0;
                    
                    if (hasContent || hasImages) {
                        $publishBtn.removeClass('disabled');
                    } else {
                        $publishBtn.addClass('disabled');
                    }
                }

                // 发布按钮点击事件
                $publishBtn.on('click', function() {
                    var hasContent = $contentInput.val().trim().length > 0;
                    var hasImages = images.length > 0;
                    
                    if (!hasContent && !hasImages) {
                        alert('请输入内容或上传图片');
                        return;
                    }
                    
                    var content = $contentInput.val().trim();
                    
                    // 准备表单数据
                    var formData = new FormData();
                    formData.append('content', content);
                    
                    for (var i = 0; i < images.length; i++) {
                        formData.append('images[' + i + ']', images[i]);
                    }
                    
                    // 显示加载提示
                    var loadingToast = '<div class="weui-toast"><i class="weui-loading weui-icon_toast"></i><p class="weui-toast__content">发布中</p></div>';
                    $('body').append(loadingToast);
                    
                    // 发送AJAX请求
                    $.ajax({
                        url: './api/publish.php',
                        type: 'POST',
                        data: formData,
                        processData: false,
                        contentType: false,
                        success: function(response) {
                            $('.weui-toast').remove();
                            try {
                                if (typeof response === 'string') {
                                    response = JSON.parse(response);
                                }
                                
                                if (response.success) {
                                    window.location.href = './moments.php';
                                } else {
                                    alert(response.message || '发布失败，请重试');
                                }
                            } catch (e) {
                                alert('响应解析错误，请重试');
                                // 备用方案：直接提交表单
                                $('#hiddenContent').val(content);
                                $('#postForm').submit();
                            }
                        },
                        error: function() {
                            $('.weui-toast').remove();
                            alert('网络错误，正在尝试普通表单提交...');
                            $('#hiddenContent').val(content);
                            $('#postForm').submit();
                        }
                    });
                });
            }
        });
    </script>
</body>
</html>