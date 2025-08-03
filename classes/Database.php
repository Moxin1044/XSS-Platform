<?php
/**
 * 数据库连接和操作类
 */
class Database {
    private $host = DB_HOST;
    private $user = DB_USER;
    private $pass = DB_PASS;
    private $dbname = DB_NAME;
    
    private $dbh; // 数据库连接句柄
    private $stmt; // 预处理语句
    private $error; // 错误信息
    
    /**
     * 构造函数，创建数据库连接
     */
    public function __construct() {
        // 设置DSN
        $dsn = 'mysql:host=' . $this->host . ';dbname=' . $this->dbname . ';charset=utf8mb4';
        
        // 设置PDO选项
        $options = array(
            PDO::ATTR_PERSISTENT => false, // 禁用持久连接
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, // 抛出异常
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, // 返回关联数组
            PDO::ATTR_EMULATE_PREPARES => false // 使用真正的预处理语句
        );
        
        // 创建PDO实例
        try {
            $this->dbh = new PDO($dsn, $this->user, $this->pass, $options);
        } catch(PDOException $e) {
            $this->error = $e->getMessage();
            error_log('数据库连接错误: ' . $this->error);
            die('数据库连接失败，请检查配置');
        }
    }
    
    /**
     * 准备SQL语句
     * @param string $sql SQL语句
     */
    public function query($sql) {
        $this->stmt = $this->dbh->prepare($sql);
    }
    
    /**
     * 绑定参数
     * @param string $param 参数名
     * @param mixed $value 参数值
     * @param mixed $type 参数类型（可选）
     */
    public function bind($param, $value, $type = null) {
        if(is_null($type)) {
            switch(true) {
                case is_int($value):
                    $type = PDO::PARAM_INT;
                    break;
                case is_bool($value):
                    $type = PDO::PARAM_BOOL;
                    break;
                case is_null($value):
                    $type = PDO::PARAM_NULL;
                    break;
                default:
                    $type = PDO::PARAM_STR;
            }
        }
        
        try {
            $this->stmt->bindValue($param, $value, $type);
            // 记录绑定的参数（仅用于调试）
            error_log("参数绑定: $param = $value (类型: $type)");
        } catch(PDOException $e) {
            $this->error = $e->getMessage();
            error_log('参数绑定错误: ' . $this->error);
        }
    }
    
    /**
     * 执行预处理语句
     * @return bool 执行结果
     */
    public function execute() {
        try {
            // 记录执行的SQL语句（仅用于调试）
            error_log("执行SQL: " . $this->stmt->queryString);
            $result = $this->stmt->execute();
            if(!$result) {
                error_log("SQL执行失败，但未抛出异常");
            }
            return $result;
        } catch(PDOException $e) {
            $this->error = $e->getMessage();
            error_log('SQL执行错误: ' . $this->error);
            return false;
        }
    }
    
    /**
     * 获取所有结果
     * @return array 结果集
     */
    public function resultSet() {
        if(!$this->execute()) {
            error_log("resultSet: execute()返回false");
            return [];
        }
        $results = $this->stmt->fetchAll();
        error_log("resultSet: 找到 " . count($results) . " 条记录");
        return $results;
    }
    
    /**
     * 获取单条结果
     * @return array|bool 结果数组或false
     */
    public function single() {
        if(!$this->execute()) {
            error_log("single: execute()返回false");
            return false;
        }
        $result = $this->stmt->fetch();
        error_log("single: " . ($result ? "找到记录" : "未找到记录"));
        return $result;
    }
    
    /**
     * 获取受影响的行数
     * @return int 行数
     */
    public function rowCount() {
        return $this->stmt->rowCount();
    }
    
    /**
     * 获取最后插入的ID
     * @return string 最后插入的ID
     */
    public function lastInsertId() {
        return $this->dbh->lastInsertId();
    }
    
    /**
     * 开始事务
     */
    public function beginTransaction() {
        return $this->dbh->beginTransaction();
    }
    
    /**
     * 提交事务
     */
    public function commit() {
        return $this->dbh->commit();
    }
    
    /**
     * 回滚事务
     */
    public function rollBack() {
        return $this->dbh->rollBack();
    }
    
    /**
     * 获取错误信息
     * @return string 错误信息
     */
    public function getError() {
        return $this->error;
    }
}