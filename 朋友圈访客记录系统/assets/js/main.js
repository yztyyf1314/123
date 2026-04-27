/**
 * 朋友圈访客记录系统 - 主要JavaScript文件
 */

$(function() {
    // 初始化页面
    initPage();
    
    // 绑定事件
    bindEvents();
    
    // 初始化支付相关功能
    initPaymentFeatures();
    
    // 处理iOS安全区域
    handleSafeArea();
});

/**
 * 初始化页面
 */
function initPage() {
    // 设置页面高度
    var windowHeight = $(window).height();
    $('.page').css('min-height', windowHeight + 'px');
    
    // 处理底部导航栏
    if ($('.weui-tabbar').length > 0) {
        $('.page__bd').css('padding-bottom', '60px');
    }
    
    // 初始化图片预览
    initImagePreview();
}

/**
 * 处理iOS安全区域
 */
function handleSafeArea() {
    // 检测是否是iOS设备
    var isIOS = /iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream;
    
    if (isIOS) {
        // 添加安全区域padding
        $('.weui-tabbar').css('padding-bottom', 'calc(8px + env(safe-area-inset-bottom))');
    }
}

/**
 * 绑定事件
 */
function bindEvents() {
    // 返回顶部
    $(window).scroll(function() {
        if ($(this).scrollTop() > 100) {
            $('.back-to-top').fadeIn();
        } else {
            $('.back-to-top').fadeOut();
        }
    });
    
    $('.back-to-top').click(function() {
        $('html, body').animate({scrollTop: 0}, 500);
        return false;
    });
}

/**
 * 初始化图片预览
 */
function initImagePreview() {
    $('.content-image-item img, .moment-image img').on('click', function() {
        var imgUrl = $(this).attr('src');
        
        // 简单的图片预览
        var overlay = $('<div class="image-preview-overlay"></div>');
        var img = $('<img src="' + imgUrl + '" class="image-preview">');
        
        overlay.append(img);
        $('body').append(overlay);
        
        overlay.on('click', function() {
            $(this).remove();
        });
    });
}

/**
 * 初始化支付相关功能
 */
function initPaymentFeatures() {
    // 确保VIP套餐选择可点击
    $('.vip-package-item').on('click', function() {
        $(this).find('input[type="radio"]').prop('checked', true);
    });
    
    // 支付按钮通用点击事件
    $('.weui-btn_primary').not('#payBtn').on('click', function() {
        var href = $(this).attr('href');
        
        // 如果有href属性并且不是javascript:void(0)或javascript:;等
        if (href && href.indexOf('javascript:') === -1) {
            // 显示加载动画
            var $loadingToast = $('<div class="weui-toast"><i class="weui-loading weui-icon_toast"></i><p class="weui-toast__content">请稍候</p></div>');
            $('body').append($loadingToast);
            $loadingToast.fadeIn(100);
            
            // 延迟跳转，提升用户体验
            setTimeout(function() {
                window.location.href = href;
            }, 300);
            
            return false;
        }
    });
    
    // 确保VIP页面的支付按钮有效
    $('#payBtn').on('click', function() {
        var packageId = $('input[name="package_id"]:checked').val();
        
        if (!packageId) {
            // 使用weui的Toast提示
            var $toast = $('<div class="weui-toast" style="opacity: 0;"><i class="weui-icon-warn weui-icon_toast"></i><p class="weui-toast__content">请选择套餐</p></div>');
            $('body').append($toast);
            $toast.animate({opacity: 1}, 100);
            
            setTimeout(function () { 
                $toast.animate({opacity: 0}, 100, function() {
                    $toast.remove();
                });
            }, 2000);
            
            return false;
        }
        
        // 显示加载动画
        var $loadingToast = $('<div class="weui-toast"><i class="weui-loading weui-icon_toast"></i><p class="weui-toast__content">处理中</p></div>');
        $('body').append($loadingToast);
        $loadingToast.fadeIn(100);
        
        // 跳转到支付页面
        setTimeout(function() {
            window.location.href = './vip.php?package_id=' + packageId + '&pay=1';
        }, 500);
        
        return false;
    });
} 