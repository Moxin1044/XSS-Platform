<?php
// 引入配置文件
require_once '../../config/config.php';

// 引入必要的类
require_once '../../classes/Database.php';
require_once '../../classes/Session.php';
require_once '../../classes/Project.php';
require_once '../../classes/XssRecord.php';
require_once '../../classes/Utils.php';

// 初始化会话
Session::init();

// 检查是否为AJAX请求
if(!Utils::isAjaxRequest()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => '禁止访问']);
    exit;
}

// 检查用户是否已登录且是管理员
if(!Session::isLoggedIn() || !Session::isAdmin()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => '未授权']);
    exit;
}

// 获取记录ID
if(!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => '无效的记录ID']);
    exit;
}

$recordId = (int)$_GET['id'];

// 获取记录信息（管理员可以查看任何记录）
$xssRecordModel = new XssRecord();
$record = $xssRecordModel->getRecordById($recordId);

// 如果使用XssRecord类的方法失败，尝试直接使用Database类
if(!$record) {
    error_log("使用XssRecord::getRecordById($recordId)失败，尝试直接使用Database");
    
    $db = new Database();
    $db->query('SELECT r.*, p.user_id, p.name as project_name, u.username FROM xss_records r 
                JOIN projects p ON r.project_id = p.id 
                JOIN users u ON p.user_id = u.id 
                WHERE r.id = :id');
    $db->bind(':id', $recordId);
    $record = $db->single();
    
    if(!$record) {
        error_log("Database::single()也失败了，记录不存在");
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => '记录不存在']);
        exit;
    }
}

// 获取项目和用户信息
if(!isset($record['project_name']) || !isset($record['username'])) {
    error_log("记录中缺少project_name或username，尝试获取这些信息");
    
    $db = new Database();
    $db->query('SELECT p.name as project_name, u.username 
                FROM projects p 
                JOIN users u ON p.user_id = u.id 
                WHERE p.id = :project_id');
    $db->bind(':project_id', $record['project_id']);
    $projectInfo = $db->single();
    
    if($projectInfo) {
        $record['project_name'] = $projectInfo['project_name'];
        $record['username'] = $projectInfo['username'];
    }
}

// 返回记录详情（包含项目名称和用户名）
echo json_encode([
    'success' => true,
    'data' => [
        'id' => $record['id'],
        'project_id' => $record['project_id'],
        'project_name' => isset($record['project_name']) ? $record['project_name'] : '',
        'user_id' => isset($record['user_id']) ? $record['user_id'] : '',
        'username' => isset($record['username']) ? $record['username'] : '',
        'ip' => $record['ip'],
        'url' => $record['url'],
        'referer' => $record['referer'],
        'user_agent' => $record['user_agent'],
        'cookies' => $record['cookies'],
        'dom' => $record['dom'],
        'local_storage' => $record['local_storage'],
        'session_storage' => $record['session_storage'],
        'form_data' => $record['form_data'],
        'screen_info' => $record['screen_info'],
        'window_info' => $record['window_info'],
        'page_title' => $record['page_title'],
        'created_at' => $record['created_at'],
        'is_read' => $record['is_read']
    ]
]);