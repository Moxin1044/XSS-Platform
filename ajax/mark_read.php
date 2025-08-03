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

// 检查是否为AJAX请求
if(!Utils::isAjaxRequest()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => '禁止访问']);
    exit;
}

// 检查用户是否已登录
if(!Session::isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => '未授权']);
    exit;
}

// 验证CSRF令牌
if(!isset($_POST['csrf_token']) || !Session::validateCSRFToken($_POST['csrf_token'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => '安全验证失败']);
    exit;
}

// 获取记录ID
if(!isset($_POST['id']) || !is_numeric($_POST['id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => '无效的记录ID']);
    exit;
}

$recordId = (int)$_POST['id'];
$userId = Session::getUserId();

// 获取记录信息
$xssRecordModel = new XssRecord();
$db = new Database();
$db->query('SELECT p.user_id FROM xss_records r JOIN projects p ON r.project_id = p.id WHERE r.id = :id');
$db->bind(':id', $recordId);
$record = $db->single();

// 检查记录是否存在且属于当前用户
if(!$record || $record['user_id'] != $userId) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => '无权访问此记录']);
    exit;
}

// 标记记录为已读
$result = $xssRecordModel->markAsRead($recordId);

if($result) {
    echo json_encode(['success' => true]);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => '标记失败，请稍后再试']);
}