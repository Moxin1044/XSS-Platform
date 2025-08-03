<?php
// 引入配置文件
require_once '../config/config.php';

// 引入必要的类
require_once '../classes/Database.php';
require_once '../classes/Session.php';
require_once '../classes/Project.php';
require_once '../classes/XssRecord.php';
require_once '../classes/Utils.php';

// 初始化会话
Session::init();

// 暂时禁用AJAX请求检查，仅检查登录状态
// if(!Utils::isAjaxRequest()) {
//     http_response_code(403);
//     echo json_encode(['success' => false, 'message' => '禁止访问']);
//     exit;
// }

// 检查用户是否已登录
if(!Session::isLoggedIn()) {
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
$userId = Session::getUserId();

// 获取记录信息
$xssRecordModel = new XssRecord();
$db = new Database();
$db->query('SELECT r.*, p.user_id FROM xss_records r JOIN projects p ON r.project_id = p.id WHERE r.id = :id');
$db->bind(':id', $recordId);
$record = $db->single();

// 检查记录是否存在且属于当前用户
if(!$record || $record['user_id'] != $userId) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => '无权访问此记录']);
    exit;
}

// 获取项目名称
$db->query('SELECT name FROM projects WHERE id = :project_id');
$db->bind(':project_id', $record['project_id']);
$project = $db->single();
$projectName = $project ? $project['name'] : '未知项目';

// 解析屏幕信息
$screenSize = '';
if(!empty($record['screen_info'])) {
    try {
        $screenInfo = json_decode($record['screen_info'], true);
        if(isset($screenInfo['width']) && isset($screenInfo['height'])) {
            $screenSize = $screenInfo['width'] . 'x' . $screenInfo['height'];
        }
    } catch(Exception $e) {
        $screenSize = '未知';
    }
}

// 解析语言信息
$language = '';
if(!empty($record['language'])) {
    $language = $record['language'];
} else {
    $language = '未知';
}

// 返回记录详情
echo json_encode([
    'success' => true,
    'record' => [
        'id' => $record['id'],
        'ip' => $record['ip'],
        'url' => $record['url'],
        'referer' => $record['referer'],
        'user_agent' => $record['user_agent'],
        'cookies' => $record['cookies'],
        'dom' => $record['dom'],
        'local_storage' => $record['local_storage'],
        'session_storage' => $record['session_storage'],
        'form_data' => $record['form_data'],
        'screen_size' => $screenSize,
        'language' => $language,
        'project_name' => $projectName,
        'created_at' => $record['created_at'],
        'is_read' => (bool)$record['is_read']
    ]
]);
