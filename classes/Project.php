<?php
class Project {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    // 创建新项目
    public function create($userId, $name, $description = '') {
        // 生成唯一token
        $token = $this->generateUniqueToken();
        $jsPath = '/js/xss/' . $token . '.js';
        
        $this->db->query('INSERT INTO projects (user_id, name, description, js_path, token) VALUES (:user_id, :name, :description, :js_path, :token)');
        $this->db->bind(':user_id', $userId);
        $this->db->bind(':name', $name);
        $this->db->bind(':description', $description);
        $this->db->bind(':js_path', $jsPath);
        $this->db->bind(':token', $token);
        
        if($this->db->execute()) {
            // 确保JS文件可以被访问
            $jsFullPath = dirname(__DIR__) . $jsPath;
            $jsDir = dirname($jsFullPath);
            
            // 确保目录存在
            if (!is_dir($jsDir)) {
                mkdir($jsDir, 0755, true);
            }
            
            // 读取基础XSS脚本
            $baseScriptPath = dirname(__DIR__) . '/public/assets/js/xss-base.js';
            $baseScript = file_get_contents($baseScriptPath);
            
            // 获取站点URL
            $db = new Database();
            $db->query('SELECT setting_value FROM settings WHERE setting_key = "site_url"');
            $result = $db->single();
            $siteUrl = $result ? $result['setting_value'] : '';
            
            if(!$siteUrl) {
                $siteUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]";
            }
            
            // 构建XSS处理器URL
            $endpointUrl = $siteUrl . '/public/xss.php';
            
            // 替换占位符
            $script = str_replace('{{ENDPOINT_URL}}', $endpointUrl, $baseScript);
            $script = str_replace('{{PROJECT_TOKEN}}', $token, $script);
            
            // 写入JS文件
            file_put_contents($jsFullPath, $script);
            
            return [
                'success' => true,
                'project_id' => $this->db->lastInsertId(),
                'token' => $token,
                'js_path' => $jsPath
            ];
        } else {
            return ['success' => false, 'message' => '创建项目失败，请稍后再试'];
        }
    }
    
    // 生成唯一token
    private function generateUniqueToken() {
        $token = bin2hex(random_bytes(16)); // 32个字符的随机字符串
        
        // 检查token是否已存在
        $this->db->query('SELECT id FROM projects WHERE token = :token');
        $this->db->bind(':token', $token);
        $this->db->execute();
        
        // 如果已存在，重新生成
        if($this->db->rowCount() > 0) {
            return $this->generateUniqueToken();
        }
        
        return $token;
    }
    
    // 获取用户的所有项目
    public function getUserProjects($userId, $limit = 10, $offset = 0, $search = '') {
        $query = 'SELECT * FROM projects WHERE user_id = :user_id';
        
        if(!empty($search)) {
            $query .= ' AND (name LIKE :search OR description LIKE :search)';
        }
        
        $query .= ' ORDER BY created_at DESC LIMIT :limit OFFSET :offset';
        
        $this->db->query($query);
        $this->db->bind(':user_id', $userId);
        
        if(!empty($search)) {
            $this->db->bind(':search', '%' . $search . '%');
        }
        
        $this->db->bind(':limit', $limit, PDO::PARAM_INT);
        $this->db->bind(':offset', $offset, PDO::PARAM_INT);
        
        return $this->db->resultSet();
    }
    
    // 获取用户项目总数
    public function getUserProjectCount($userId, $search = '') {
        $query = 'SELECT COUNT(*) as count FROM projects WHERE user_id = :user_id';
        
        if(!empty($search)) {
            $query .= ' AND (name LIKE :search OR description LIKE :search)';
        }
        
        $this->db->query($query);
        $this->db->bind(':user_id', $userId);
        
        if(!empty($search)) {
            $this->db->bind(':search', '%' . $search . '%');
        }
        
        $result = $this->db->single();
        return $result['count'];
    }
    
    // 获取所有项目（管理员用）
    public function getAllProjects($limit = 10, $offset = 0, $search = '', $userId = 0) {
        $query = 'SELECT p.*, u.username, (SELECT COUNT(*) FROM xss_records WHERE project_id = p.id) as record_count FROM projects p JOIN users u ON p.user_id = u.id';
        
        $conditions = [];
        if(!empty($search)) {
            $conditions[] = '(p.name LIKE :search OR p.description LIKE :search OR u.username LIKE :search)';
        }
        
        if($userId > 0) {
            $conditions[] = 'p.user_id = :user_id';
        }
        
        if(!empty($conditions)) {
            $query .= ' WHERE ' . implode(' AND ', $conditions);
        }
        
        $query .= ' ORDER BY p.created_at DESC LIMIT :limit OFFSET :offset';
        
        $this->db->query($query);
        
        if(!empty($search)) {
            $this->db->bind(':search', '%' . $search . '%');
        }
        
        if($userId > 0) {
            $this->db->bind(':user_id', $userId);
        }
        
        $this->db->bind(':limit', $limit, PDO::PARAM_INT);
        $this->db->bind(':offset', $offset, PDO::PARAM_INT);
        
        return $this->db->resultSet();
    }
    
    // 获取项目总数（管理员用）
    public function getProjectCount($search = '', $userId = 0) {
        $query = 'SELECT COUNT(*) as count FROM projects p JOIN users u ON p.user_id = u.id';
        
        $conditions = [];
        if(!empty($search)) {
            $conditions[] = '(p.name LIKE :search OR p.description LIKE :search OR u.username LIKE :search)';
        }
        
        if($userId > 0) {
            $conditions[] = 'p.user_id = :user_id';
        }
        
        if(!empty($conditions)) {
            $query .= ' WHERE ' . implode(' AND ', $conditions);
        }
        
        $this->db->query($query);
        
        if(!empty($search)) {
            $this->db->bind(':search', '%' . $search . '%');
        }
        
        if($userId > 0) {
            $this->db->bind(':user_id', $userId);
        }
        
        $result = $this->db->single();
        return $result['count'];
    }
    
    // 获取项目详情
    public function getProjectById($id) {
        $this->db->query('SELECT * FROM projects WHERE id = :id');
        $this->db->bind(':id', $id);
        
        return $this->db->single();
    }
    
    // 获取项目详情（通过token）
    public function getProjectByToken($token) {
        $this->db->query('SELECT * FROM projects WHERE token = :token');
        $this->db->bind(':token', $token);
        
        return $this->db->single();
    }
    
    // 更新项目
    public function updateProject($id, $name, $description) {
        $this->db->query('UPDATE projects SET name = :name, description = :description WHERE id = :id');
        $this->db->bind(':name', $name);
        $this->db->bind(':description', $description);
        $this->db->bind(':id', $id);
        
        return $this->db->execute();
    }
    
    // 删除项目
    public function deleteProject($id) {
        $this->db->query('DELETE FROM projects WHERE id = :id');
        $this->db->bind(':id', $id);
        
        return $this->db->execute();
    }
    
    // 检查项目是否属于用户
    public function isProjectOwner($projectId, $userId) {
        $this->db->query('SELECT id FROM projects WHERE id = :project_id AND user_id = :user_id');
        $this->db->bind(':project_id', $projectId);
        $this->db->bind(':user_id', $userId);
        
        $this->db->execute();
        
        return $this->db->rowCount() > 0;
    }
    
    // 获取项目统计信息
    public function getProjectStats($projectId) {
        $this->db->query('SELECT COUNT(*) as total_records, COUNT(DISTINCT ip) as unique_ips FROM xss_records WHERE project_id = :project_id');
        $this->db->bind(':project_id', $projectId);
        
        $stats = $this->db->single();
        
        // 获取最近记录时间
        $this->db->query('SELECT created_at FROM xss_records WHERE project_id = :project_id ORDER BY created_at DESC LIMIT 1');
        $this->db->bind(':project_id', $projectId);
        
        $lastRecord = $this->db->single();
        
        if($lastRecord) {
            $stats['last_record'] = $lastRecord['created_at'];
        } else {
            $stats['last_record'] = null;
        }
        
        // 获取未读记录数
        $this->db->query('SELECT COUNT(*) as unread FROM xss_records WHERE project_id = :project_id AND is_read = 0');
        $this->db->bind(':project_id', $projectId);
        
        $unread = $this->db->single();
        $stats['unread'] = $unread['unread'];
        
        return $stats;
    }
}