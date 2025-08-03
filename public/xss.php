<?php
// 设置允许跨域请求
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// 如果是OPTIONS请求，直接返回
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// 引入必要文件
// 在Docker环境中使用config.docker.php，否则使用config.php
if (getenv('DB_HOST')) {
    require_once __DIR__ . '/../config/config.docker.php';
} else {
    require_once __DIR__ . '/../config/config.php';
}
require_once '../classes/Database.php';
require_once '../classes/Project.php';
require_once '../classes/XssRecord.php';
require_once '../classes/Utils.php';

// 获取请求内容
$requestBody = file_get_contents('php://input');
$data = json_decode($requestBody, true);

// 检查请求是否有效
if (!$data || !isset($data['token'])) {
    header('HTTP/1.1 400 Bad Request');
    echo json_encode(['error' => '无效的请求']);
    exit;
}

// 获取项目token
$token = $data['token'];

// 实例化项目类
$projectModel = new Project();
$project = $projectModel->getProjectByToken($token);

// 检查项目是否存在
if (!$project) {
    header('HTTP/1.1 404 Not Found');
    echo json_encode(['error' => '项目不存在']);
    exit;
}

// 准备记录数据
$recordData = [
    'ip' => Utils::getClientIP(),
    'url' => isset($data['basic']['url']) ? $data['basic']['url'] : '',
    'referer' => isset($data['basic']['referer']) ? $data['basic']['referer'] : '',
    'user_agent' => isset($data['basic']['user_agent']) ? $data['basic']['user_agent'] : '',
    'cookies' => isset($data['cookies']) ? $data['cookies'] : '',
    'dom' => isset($data['dom']) ? $data['dom'] : '',
    'local_storage' => isset($data['localStorage']) ? json_encode($data['localStorage']) : '',
    'session_storage' => isset($data['sessionStorage']) ? json_encode($data['sessionStorage']) : '',
    'form_data' => isset($data['form_data']) ? json_encode($data['form_data']) : '',
    'type' => isset($data['type']) ? $data['type'] : 'pageview',
    'screen_info' => isset($data['basic']['screen']) ? json_encode($data['basic']['screen']) : '',
    'window_info' => isset($data['basic']['window']) ? json_encode($data['basic']['window']) : '',
    'page_title' => isset($data['basic']['title']) ? $data['basic']['title'] : ''
];

// 显示所有错误（仅用于调试）
ini_set('display_errors', 1);
error_reporting(E_ALL);

// 添加记录
try {
    $xssRecordModel = new XssRecord();
    
    // 记录请求数据（仅用于调试）
    error_log('XSS请求数据: ' . json_encode($recordData));
    
    // 检查数据库表结构
    $db = new Database();
    $db->query("DESCRIBE xss_records");
    $columns = $db->resultSet();
    error_log('XSS记录表结构: ' . json_encode($columns));
    
    // 检查项目ID是否有效
    if (!is_numeric($project['id']) || $project['id'] <= 0) {
        throw new Exception('无效的项目ID: ' . $project['id']);
    }
    
    // 检查URL是否为空
    if (empty($recordData['url'])) {
        throw new Exception('URL不能为空');
    }
    
    // 直接执行SQL语句，不使用XssRecord类
    $db->query('INSERT INTO xss_records (project_id, ip, user_agent, referer, cookies, dom, url, 
                local_storage, session_storage, form_data, type, screen_info, window_info, page_title) 
                VALUES (:project_id, :ip, :user_agent, :referer, :cookies, :dom, :url,
                :local_storage, :session_storage, :form_data, :type, :screen_info, :window_info, :page_title)');
    
    $db->bind(':project_id', $project['id']);
    $db->bind(':ip', $recordData['ip']);
    $db->bind(':user_agent', $recordData['user_agent'] ?? null);
    $db->bind(':referer', $recordData['referer'] ?? null);
    $db->bind(':cookies', $recordData['cookies'] ?? null);
    $db->bind(':dom', $recordData['dom'] ?? null);
    $db->bind(':url', $recordData['url']);
    $db->bind(':local_storage', $recordData['local_storage'] ?? null);
    $db->bind(':session_storage', $recordData['session_storage'] ?? null);
    $db->bind(':form_data', $recordData['form_data'] ?? null);
    $db->bind(':type', $recordData['type'] ?? 'pageview');
    $db->bind(':screen_info', $recordData['screen_info'] ?? null);
    $db->bind(':window_info', $recordData['window_info'] ?? null);
    $db->bind(':page_title', $recordData['page_title'] ?? null);
    
    if($db->execute()) {
        $recordId = $db->lastInsertId();
        echo json_encode(['success' => true, 'message' => '记录已添加', 'record_id' => $recordId]);
    } else {
        // 记录错误详情
        $error = $db->getError();
        error_log('XSS记录添加失败: ' . $error);
        
        header('HTTP/1.1 500 Internal Server Error');
        echo json_encode([
            'error' => '添加记录失败', 
            'message' => $error,
            'debug_info' => '数据库错误'
        ]);
    }
} catch (Exception $e) {
    // 记录错误
    error_log('XSS记录添加异常: ' . $e->getMessage());
    error_log('错误堆栈: ' . $e->getTraceAsString());
    
    // 返回错误信息
    header('HTTP/1.1 500 Internal Server Error');
    echo json_encode([
        'error' => '服务器内部错误',
        'message' => $e->getMessage(),
        'debug_info' => '请检查服务器错误日志'
    ]);
}
