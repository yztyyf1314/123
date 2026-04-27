<?php
/**
 * 数据库配置文件
 */

// 数据库连接信息，代搭建QQ：136866753官方QQ群：906897369
define('DB_HOST', 'localhost'); // 数据库主机
define('DB_USER', 'pyqbygoukai'); // 数据库用户名
define('DB_PASS', 'pyqbygoukai'); // 数据库密码
define('DB_NAME', 'pyqbygoukai'); // 数据库名
define('DB_CHARSET', 'utf8mb4'); // 数据库字符集

/**
 * 数据库连接类
 */
class Database {
    private static $instance = null;
    private $connection;
    
    /**
     * 构造函数 - 创建数据库连接
     */
    private function __construct() {
        $this->connection = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        // 检查连接
        if ($this->connection->connect_error) {
            die("数据库连接失败: " . $this->connection->connect_error);
        }
        
        // 设置字符集
        $this->connection->set_charset(DB_CHARSET);
    }
    
    /**
     * 获取数据库实例（单例模式）
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * 获取数据库连接
     */
    public function getConnection() {
        return $this->connection;
    }
    
    /**
     * 执行SQL查询
     * @param string $sql SQL语句
     * @return mysqli_result|bool 查询结果
     */
    public function query($sql) {
        return $this->connection->query($sql);
    }
    
    /**
     * 获取插入ID
     * @return int 最后插入的ID
     */
    public function getInsertId() {
        return $this->connection->insert_id;
    }
    
    /**
     * 转义字符串
     * @param string $string 需要转义的字符串
     * @return string 转义后的字符串
     */
    public function escapeString($string) {
        return $this->connection->real_escape_string($string);
    }
    
    /**
     * 获取影响的行数
     * @return int 影响的行数
     */
    public function getAffectedRows() {
        return $this->connection->affected_rows;
    }
    
    /**
     * 关闭数据库连接
     */
    public function close() {
        $this->connection->close();
    }
    
    /**
     * 析构函数 - 关闭数据库连接
     */
    public function __destruct() {
        if ($this->connection) {
            $this->connection->close();
        }
    }
}