<?php
class User {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    // 注册用户
    public function register($username, $email, $password) {
        // 检查用户名是否已存在
        if($this->usernameExists($username)) {
            return ['success' => false, 'message' => '用户名已存在'];
        }
        
        // 检查邮箱是否已存在
        if($this->emailExists($email)) {
            return ['success' => false, 'message' => '邮箱已存在'];
        }
        
        // 使用固定盐值哈希密码
        $hashedPassword = $this->hashPassword($password);
        
        // 插入用户（移除验证令牌，直接激活）
        $this->db->query('INSERT INTO users (username, email, password, status) VALUES (:username, :email, :password, "active")');
        $this->db->bind(':username', $username);
        $this->db->bind(':email', $email);
        $this->db->bind(':password', $hashedPassword);
        
        if($this->db->execute()) {
            return [
                'success' => true, 
                'user_id' => $this->db->lastInsertId()
            ];
        } else {
            return ['success' => false, 'message' => '注册失败，请稍后再试'];
        }
    }
    

    
    // 用户登录
    public function login($username, $password) {
        $this->db->query('SELECT * FROM users WHERE (username = :username OR email = :username) AND status = "active"');
        $this->db->bind(':username', $username);
        
        $row = $this->db->single();
        
        if($row) {
            $hashedPassword = $row['password'];
            $salt = 'xss_platform_salt';
            $inputHashedPassword = md5($salt . $password);
            
            if($inputHashedPassword === $hashedPassword) {
                // 更新最后登录时间
                $this->updateLastLogin($row['id']);
                return $row;
            }
        }
        
        return false;
    }
    
    // 更新最后登录时间
    private function updateLastLogin($userId) {
        $this->db->query('UPDATE users SET last_login = NOW() WHERE id = :id');
        $this->db->bind(':id', $userId);
        $this->db->execute();
    }
    
    // 检查用户名是否存在
    public function usernameExists($username) {
        $this->db->query('SELECT id FROM users WHERE username = :username');
        $this->db->bind(':username', $username);
        
        $this->db->execute();
        
        return $this->db->rowCount() > 0;
    }
    
    // 检查邮箱是否存在
    public function emailExists($email) {
        $this->db->query('SELECT id FROM users WHERE email = :email');
        $this->db->bind(':email', $email);
        
        $this->db->execute();
        
        return $this->db->rowCount() > 0;
    }
    
    // 获取用户信息
    public function getUserById($id) {
        $this->db->query('SELECT id, username, email, is_admin, created_at, last_login, status FROM users WHERE id = :id');
        $this->db->bind(':id', $id);
        
        return $this->db->single();
    }
    
    // 获取所有用户（用于管理员）
    public function getAllUsers($limit = 10, $offset = 0, $search = '') {
        $query = 'SELECT id, username, email, is_admin, created_at, last_login, status FROM users';
        
        if(!empty($search)) {
            $query .= ' WHERE username LIKE :search OR email LIKE :search';
        }
        
        $query .= ' ORDER BY created_at DESC LIMIT :limit OFFSET :offset';
        
        $this->db->query($query);
        
        if(!empty($search)) {
            $this->db->bind(':search', '%' . $search . '%');
        }
        
        $this->db->bind(':limit', $limit, PDO::PARAM_INT);
        $this->db->bind(':offset', $offset, PDO::PARAM_INT);
        
        return $this->db->resultSet();
    }
    
    // 更新用户状态
    public function updateUserStatus($userId, $status) {
        $this->db->query('UPDATE users SET status = :status WHERE id = :id');
        $this->db->bind(':status', $status);
        $this->db->bind(':id', $userId);
        
        return $this->db->execute();
    }
    
    // 删除用户
    public function deleteUser($userId) {
        $this->db->query('DELETE FROM users WHERE id = :id');
        $this->db->bind(':id', $userId);
        
        return $this->db->execute();
    }
    
    // 更新用户信息
    public function updateUser($userId, $data) {
        $query = 'UPDATE users SET ';
        $params = [];
        
        foreach($data as $key => $value) {
            if($key != 'id') {
                $params[] = "$key = :$key";
            }
        }
        
        $query .= implode(', ', $params);
        $query .= ' WHERE id = :id';
        
        $this->db->query($query);
        
        foreach($data as $key => $value) {
            $this->db->bind(":$key", $value);
        }
        
        $this->db->bind(':id', $userId);
        
        return $this->db->execute();
    }
    
    // 更新密码
    public function updatePassword($userId, $newPassword) {
        $hashedPassword = $this->hashPassword($newPassword);
        
        $this->db->query('UPDATE users SET password = :password WHERE id = :id');
        $this->db->bind(':password', $hashedPassword);
        $this->db->bind(':id', $userId);
        
        return $this->db->execute();
    }
    

    
    // 使用固定盐值哈希密码
    public function hashPassword($password) {
        // 使用固定盐值 'xss_platform_salt'
        $salt = 'xss_platform_salt';
        return md5($salt . $password);
    }
    
    // 验证密码
    public function verifyPassword($password, $hashedPassword) {
        $salt = 'xss_platform_salt';
        return md5($salt . $password) === $hashedPassword;
    }
    
    // 获取用户列表（管理员用）
    public function getUsers($limit = 10, $offset = 0, $search = '') {
        $query = 'SELECT * FROM users';
        
        if(!empty($search)) {
            $query .= ' WHERE username LIKE :search OR email LIKE :search';
        }
        
        $query .= ' ORDER BY created_at DESC LIMIT :limit OFFSET :offset';
        
        $this->db->query($query);
        
        if(!empty($search)) {
            $this->db->bind(':search', '%' . $search . '%');
        }
        
        $this->db->bind(':limit', $limit, PDO::PARAM_INT);
        $this->db->bind(':offset', $offset, PDO::PARAM_INT);
        
        return $this->db->resultSet();
    }
    
    // 获取用户总数（管理员用）
    public function getUserCount($search = '') {
        $query = 'SELECT COUNT(*) as count FROM users';
        
        if(!empty($search)) {
            $query .= ' WHERE username LIKE :search OR email LIKE :search';
        }
        
        $this->db->query($query);
        
        if(!empty($search)) {
            $this->db->bind(':search', '%' . $search . '%');
        }
        
        $result = $this->db->single();
        return $result['count'];
    }
    

    
    // 检查用户名或邮箱是否已被其他用户使用
    public function checkUsernameOrEmailExists($username, $email, $userId) {
        $this->db->query('SELECT id FROM users WHERE (username = :username OR email = :email) AND id != :id');
        $this->db->bind(':username', $username);
        $this->db->bind(':email', $email);
        $this->db->bind(':id', $userId);
        $this->db->execute();
        
        return $this->db->rowCount() > 0;
    }
    
    // 获取用户密码
    public function getUserPassword($userId) {
        $this->db->query('SELECT password FROM users WHERE id = :id');
        $this->db->bind(':id', $userId);
        $result = $this->db->single();
        
        return $result ? $result['password'] : false;
    }
    
    // 管理员创建用户
    public function adminCreateUser($username, $email, $password, $status = 'active', $isAdmin = 0) {
        // 检查用户名是否已存在
        if($this->usernameExists($username)) {
            return ['success' => false, 'message' => '用户名已存在'];
        }
        
        // 检查邮箱是否已存在
        if($this->emailExists($email)) {
            return ['success' => false, 'message' => '邮箱已存在'];
        }
        
        // 使用固定盐值哈希密码
        $hashedPassword = $this->hashPassword($password);
        
        // 插入用户
        $this->db->query('INSERT INTO users (username, email, password, status, is_admin) VALUES (:username, :email, :password, :status, :is_admin)');
        $this->db->bind(':username', $username);
        $this->db->bind(':email', $email);
        $this->db->bind(':password', $hashedPassword);
        $this->db->bind(':status', $status);
        $this->db->bind(':is_admin', $isAdmin);
        
        if($this->db->execute()) {
            return [
                'success' => true, 
                'user_id' => $this->db->lastInsertId()
            ];
        } else {
            return ['success' => false, 'message' => '创建用户失败，请稍后再试'];
        }
    }
}
