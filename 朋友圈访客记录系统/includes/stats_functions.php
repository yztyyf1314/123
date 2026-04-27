<?php
/**
 * 统计相关函数库
 */

/**
 * 获取每日销售金额
 * @param int $days 天数
 * @return array 每日销售金额数组
 */
function getDailySales($days = 7) {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    $result = [];
    
    // 获取最近n天的日期
    for ($i = $days - 1; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-{$i} days"));
        $nextDate = date('Y-m-d', strtotime("-{$i} days +1 day"));
        
        // 查询当天销售额
        $sql = "SELECT SUM(amount) as daily_sales FROM orders 
               WHERE status = 1 AND pay_time >= '{$date} 00:00:00' AND pay_time < '{$nextDate} 00:00:00'";
        $query = $conn->query($sql);
        
        if ($query && $row = $query->fetch_assoc()) {
            $amount = $row['daily_sales'] ? floatval($row['daily_sales']) : 0;
            $result[] = [
                'date' => $date,
                'amount' => $amount
            ];
        } else {
            $result[] = [
                'date' => $date,
                'amount' => 0
            ];
        }
    }
    
    return $result;
}

/**
 * 获取每日新增用户数
 * @param int $days 天数
 * @return array 每日新增用户数组
 */
function getDailyNewUsers($days = 7) {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    $result = [];
    
    // 获取最近n天的日期
    for ($i = $days - 1; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-{$i} days"));
        $nextDate = date('Y-m-d', strtotime("-{$i} days +1 day"));
        
        // 查询当天新增用户数
        $sql = "SELECT COUNT(*) as daily_users FROM users 
               WHERE created_at >= '{$date} 00:00:00' AND created_at < '{$nextDate} 00:00:00'";
        $query = $conn->query($sql);
        
        if ($query && $row = $query->fetch_assoc()) {
            $result[] = [
                'date' => $date,
                'count' => intval($row['daily_users'])
            ];
        } else {
            $result[] = [
                'date' => $date,
                'count' => 0
            ];
        }
    }
    
    return $result;
}

/**
 * 获取每日新增VIP用户数
 * @param int $days 天数
 * @return array 每日新增VIP用户数组
 */
function getDailyNewVipUsers($days = 7) {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    $result = [];
    
    // 获取最近n天的日期
    for ($i = $days - 1; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-{$i} days"));
        $nextDate = date('Y-m-d', strtotime("-{$i} days +1 day"));
        
        // 查询当天新增VIP用户数（通过订单支付时间判断）
        $sql = "SELECT COUNT(DISTINCT user_id) as daily_vip_users FROM orders 
               WHERE status = 1 AND pay_time >= '{$date} 00:00:00' AND pay_time < '{$nextDate} 00:00:00'";
        $query = $conn->query($sql);
        
        if ($query && $row = $query->fetch_assoc()) {
            $result[] = [
                'date' => $date,
                'count' => intval($row['daily_vip_users'])
            ];
        } else {
            $result[] = [
                'date' => $date,
                'count' => 0
            ];
        }
    }
    
    return $result;
}

/**
 * 获取每日新增订单数
 * @param int $days 天数
 * @return array 每日新增订单数组
 */
function getDailyNewOrders($days = 7) {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    $result = [];
    
    // 获取最近n天的日期
    for ($i = $days - 1; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-{$i} days"));
        $nextDate = date('Y-m-d', strtotime("-{$i} days +1 day"));
        
        // 查询当天新增订单数
        $sql = "SELECT COUNT(*) as daily_orders FROM orders 
               WHERE status = 1 AND pay_time >= '{$date} 00:00:00' AND pay_time < '{$nextDate} 00:00:00'";
        $query = $conn->query($sql);
        
        if ($query && $row = $query->fetch_assoc()) {
            $result[] = [
                'date' => $date,
                'count' => intval($row['daily_orders'])
            ];
        } else {
            $result[] = [
                'date' => $date,
                'count' => 0
            ];
        }
    }
    
    return $result;
}