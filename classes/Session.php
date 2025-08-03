<?php
class Session {
    // 初始化会话
    public static function init() {
        // 如果会话尚未启动，则启动会话
        if(session_status() == PHP_SESSION_NONE) {
            // 设置会话名称
            session_name(SESSION_NAME);
            
            // 设置会话cookie参数
            session_set_cookie_params([
                'lifetime' => 86400, // 24小时
                'path' => '/',
                'secure' => isset($_SERVER['HTTPS']),
                'httponly' => false, // 允许JavaScript访问cookie，以便XSS测试脚本能够获取cookie
                'samesite' => 'Lax'
            ]);
            
            session_start();
        }
    }
    
    // 设置会话变量
    public static function set($key, $value) {
        $_SESSION[$key] = $value;
    }
    
    // 获取会话变量
    public static function get($key) {
        return isset($_SESSION[$key]) ? $_SESSION[$key] : null;
    }
    
    // 删除会话变量
    public static function delete($key) {
        if(isset($_SESSION[$key])) {
            unset($_SESSION[$key]);
        }
    }
    
    // 销毁会话
    public static function destroy() {
        // 清除会话数据
        $_SESSION = [];
        
        // 删除会话cookie
        if(ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }
        
        // 销毁会话
        session_destroy();
    }
    
    // 设置用户登录状态
    public static function setUserLoggedIn($user) {
        self::set('user_id', $user['id']);
        self::set('username', $user['username']);
        self::set('is_admin', $user['is_admin']);
        self::set('logged_in', true);
        self::set('login_time', time());
        
        // 生成CSRF令牌
        self::regenerateCSRFToken();
        
        // 设置一个额外的非HttpOnly Cookie，用于XSS测试
        setcookie(
            'xss_test_cookie',
            'user_id=' . $user['id'] . ';username=' . $user['username'],
            time() + 86400, // 24小时
            '/',
            '',
            isset($_SERVER['HTTPS']),
            false // 不设置HttpOnly，允许JavaScript访问
        );
    }
    
    // 检查用户是否已登录
    public static function isLoggedIn() {
        return self::get('logged_in') === true;
    }
    
    // 检查用户是否是管理员
    public static function isAdmin() {
        return self::get('is_admin') == 1;
    }
    
    // 获取当前登录用户ID
    public static function getUserId() {
        return self::get('user_id');
    }
    
    // 获取当前登录用户名
    public static function getUsername() {
        return self::get('username');
    }
    
    // 生成CSRF令牌
    public static function regenerateCSRFToken() {
        $token = bin2hex(random_bytes(32));
        self::set('csrf_token', $token);
        return $token;
    }
    
    // 获取CSRF令牌
    public static function getCSRFToken() {
        $token = self::get('csrf_token');
        
        if(!$token) {
            $token = self::regenerateCSRFToken();
        }
        
        return $token;
    }
    
    // 验证CSRF令牌
    public static function validateCSRFToken($token) {
        return $token === self::getCSRFToken();
    }
    
    // 检查会话是否过期
    public static function checkSessionExpiry() {
        $loginTime = self::get('login_time');
        $currentTime = time();
        $sessionTimeout = 3600; // 1小时超时
        
        if($loginTime && ($currentTime - $loginTime > $sessionTimeout)) {
            self::destroy();
            return true;
        }
        
        return false;
    }
    
    // 更新会话活动时间
    public static function updateActivity() {
        self::set('login_time', time());
    }
}