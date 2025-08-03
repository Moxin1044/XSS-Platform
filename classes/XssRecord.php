<?php
class XssRecord {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    // 添加XSS记录
    public function addRecord($projectId, $data) {
        // 检查域名是否被过滤
        if(isset($data['url']) && $this->isDomainBlocked($data['url'])) {
            return ['success' => false, 'message' => '该域名已被过滤'];
        }
        
        $this->db->query('INSERT INTO xss_records (project_id, ip, user_agent, referer, cookies, dom, url, 
                          local_storage, session_storage, form_data, type, screen_info, window_info, page_title) 
                          VALUES (:project_id, :ip, :user_agent, :referer, :cookies, :dom, :url,
                          :local_storage, :session_storage, :form_data, :type, :screen_info, :window_info, :page_title)');
        
        $this->db->bind(':project_id', $projectId);
        $this->db->bind(':ip', $data['ip']);
        $this->db->bind(':user_agent', $data['user_agent'] ?? null);
        $this->db->bind(':referer', $data['referer'] ?? null);
        $this->db->bind(':cookies', $data['cookies'] ?? null);
        $this->db->bind(':dom', $data['dom'] ?? null);
        $this->db->bind(':url', $data['url']);
        $this->db->bind(':local_storage', $data['local_storage'] ?? null);
        $this->db->bind(':session_storage', $data['session_storage'] ?? null);
        $this->db->bind(':form_data', $data['form_data'] ?? null);
        $this->db->bind(':type', $data['type'] ?? 'pageview');
        $this->db->bind(':screen_info', $data['screen_info'] ?? null);
        $this->db->bind(':window_info', $data['window_info'] ?? null);
        $this->db->bind(':page_title', $data['page_title'] ?? null);
        
        if($this->db->execute()) {
            $recordId = $this->db->lastInsertId();
            
            // 检查是否需要发送通知
            $this->checkAndSendNotification($projectId, $recordId);
            
            return ['success' => true, 'record_id' => $recordId];
        } else {
            return ['success' => false, 'message' => '添加记录失败'];
        }
    }
    
    // 检查域名是否被过滤
    private function isDomainBlocked($url) {
        if(empty($url)) {
            return false;
        }
        
        $parsedUrl = parse_url($url);
        $domain = isset($parsedUrl['host']) ? $parsedUrl['host'] : '';
        
        if(empty($domain)) {
            return false;
        }
        
        $this->db->query('SELECT id FROM domain_filters WHERE domain = :domain AND is_blocked = 1');
        $this->db->bind(':domain', $domain);
        
        $this->db->execute();
        
        return $this->db->rowCount() > 0;
    }
    
    // 检查并发送通知
    private function checkAndSendNotification($projectId, $recordId) {
        // 获取通知设置
        $this->db->query('SELECT setting_value FROM settings WHERE setting_key = "notification_enabled"');
        $setting = $this->db->single();
        
        if(!$setting || $setting['setting_value'] != '1') {
            return false;
        }
        
        // 获取项目信息
        $this->db->query('SELECT p.name, p.user_id, u.email, u.username FROM projects p 
                          JOIN users u ON p.user_id = u.id 
                          WHERE p.id = :project_id');
        $this->db->bind(':project_id', $projectId);
        
        $project = $this->db->single();
        
        if(!$project) {
            return false;
        }
        
        // 获取记录信息
        $this->db->query('SELECT ip, url, created_at FROM xss_records WHERE id = :id');
        $this->db->bind(':id', $recordId);
        
        $record = $this->db->single();
        
        if(!$record) {
            return false;
        }
        
        // 发送邮件通知
        $subject = '【XSS平台】您的项目"' . $project['name'] . '"有新的XSS记录';
        $message = "尊敬的" . $project['username'] . "：\n\n";
        $message .= "您的XSS项目\"" . $project['name'] . "\"收到了新的记录。\n\n";
        $message .= "记录详情：\n";
        $message .= "IP地址：" . $record['ip'] . "\n";
        $message .= "URL：" . $record['url'] . "\n";
        $message .= "时间：" . $record['created_at'] . "\n\n";
        $message .= "请登录平台查看详细信息。\n\n";
        $message .= "XSS平台团队";
        
        // 这里需要调用邮件发送类，暂时省略
        // Mailer::send($project['email'], $subject, $message);
        
        return true;
    }
    
    // 获取项目的XSS记录
    public function getProjectRecords($projectId, $limit = 10, $offset = 0) {
        $this->db->query('SELECT * FROM xss_records WHERE project_id = :project_id ORDER BY created_at DESC LIMIT :limit OFFSET :offset');
        $this->db->bind(':project_id', $projectId);
        $this->db->bind(':limit', $limit, PDO::PARAM_INT);
        $this->db->bind(':offset', $offset, PDO::PARAM_INT);
        
        return $this->db->resultSet();
    }
    
    // 获取项目记录总数
    public function getProjectRecordCount($projectId) {
        $this->db->query('SELECT COUNT(*) as count FROM xss_records WHERE project_id = :project_id');
        $this->db->bind(':project_id', $projectId);
        
        $result = $this->db->single();
        return $result['count'];
    }
    
    // 获取记录详情
    public function getRecordById($id) {
        $this->db->query('SELECT * FROM xss_records WHERE id = :id');
        $this->db->bind(':id', $id);
        
        return $this->db->single();
    }
    
    // 标记记录为已读
    public function markAsRead($id) {
        $this->db->query('UPDATE xss_records SET is_read = 1 WHERE id = :id');
        $this->db->bind(':id', $id);
        
        return $this->db->execute();
    }
    
    // 标记项目所有记录为已读
    public function markAllAsRead($projectId) {
        $this->db->query('UPDATE xss_records SET is_read = 1 WHERE project_id = :project_id');
        $this->db->bind(':project_id', $projectId);
        
        return $this->db->execute();
    }
    
    // 删除记录
    public function deleteRecord($id) {
        $this->db->query('DELETE FROM xss_records WHERE id = :id');
        $this->db->bind(':id', $id);
        
        return $this->db->execute();
    }
    
    // 删除项目所有记录
    public function deleteAllRecords($projectId) {
        $this->db->query('DELETE FROM xss_records WHERE project_id = :project_id');
        $this->db->bind(':project_id', $projectId);
        
        return $this->db->execute();
    }
    
    // 获取所有XSS记录（管理员用）
    public function getAllRecords($limit = 10, $offset = 0, $search = '', $userId = 0, $projectId = 0) {
        $conditions = [];
        $params = [];
        
        // 构建查询条件
        if(!empty($search)) {
            $conditions[] = '(r.ip LIKE :search OR r.url LIKE :search)';
            $params[':search'] = '%' . $search . '%';
        }
        
        if($userId > 0) {
            $conditions[] = 'p.user_id = :user_id';
            $params[':user_id'] = $userId;
        }
        
        if($projectId > 0) {
            $conditions[] = 'r.project_id = :project_id';
            $params[':project_id'] = $projectId;
        }
        
        // 构建WHERE子句
        $whereClause = !empty($conditions) ? ' WHERE ' . implode(' AND ', $conditions) : '';
        
        // 构建完整查询
        $query = 'SELECT r.*, p.name as project_name, u.username 
                  FROM xss_records r 
                  JOIN projects p ON r.project_id = p.id 
                  JOIN users u ON p.user_id = u.id' . 
                  $whereClause . 
                  ' ORDER BY r.created_at DESC LIMIT :limit OFFSET :offset';
        
        $this->db->query($query);
        
        // 绑定参数
        foreach($params as $param => $value) {
            $this->db->bind($param, $value);
        }
        
        $this->db->bind(':limit', $limit, PDO::PARAM_INT);
        $this->db->bind(':offset', $offset, PDO::PARAM_INT);
        
        return $this->db->resultSet();
    }
    
    // 获取所有记录总数（管理员用）
    public function getAllRecordCount($search = '', $userId = 0, $projectId = 0) {
        $conditions = [];
        $params = [];
        
        // 构建查询条件
        if(!empty($search)) {
            $conditions[] = '(r.ip LIKE :search OR r.url LIKE :search)';
            $params[':search'] = '%' . $search . '%';
        }
        
        if($userId > 0) {
            $conditions[] = 'p.user_id = :user_id';
            $params[':user_id'] = $userId;
        }
        
        if($projectId > 0) {
            $conditions[] = 'r.project_id = :project_id';
            $params[':project_id'] = $projectId;
        }
        
        // 构建WHERE子句
        $whereClause = !empty($conditions) ? ' WHERE ' . implode(' AND ', $conditions) : '';
        
        // 构建完整查询
        $query = 'SELECT COUNT(*) as count 
                  FROM xss_records r 
                  JOIN projects p ON r.project_id = p.id 
                  JOIN users u ON p.user_id = u.id' . 
                  $whereClause;
        
        $this->db->query($query);
        
        // 绑定参数
        foreach($params as $param => $value) {
            $this->db->bind($param, $value);
        }
        
        $result = $this->db->single();
        return $result['count'];
    }
}
