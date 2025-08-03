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

// 检查用户是否已登录且是管理员
if(!Session::isLoggedIn() || !Session::isAdmin()) {
    Utils::redirect('../login.php');
}

// 获取项目ID
if(!isset($_GET['project_id']) || !is_numeric($_GET['project_id'])) {
    Utils::redirect('projects.php');
}

$projectId = (int)$_GET['project_id'];

// 获取项目信息
$projectModel = new Project();
$project = $projectModel->getProjectById($projectId);

// 检查项目是否存在
if(!$project) {
    $_SESSION['flash_message'] = '项目不存在';
    $_SESSION['flash_type'] = 'danger';
    Utils::redirect('projects.php');
}

// 获取项目记录
$xssRecordModel = new XssRecord();
$records = $xssRecordModel->getProjectRecords($projectId, 10000, 0); // 获取所有记录

// 设置CSV文件头
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="xss_records_' . $projectId . '_' . date('Y-m-d') . '.csv"');

// 创建CSV输出流
$output = fopen('php://output', 'w');

// 添加BOM头，解决中文乱码问题
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// 添加CSV头行
fputcsv($output, ['ID', 'IP地址', 'URL', '来源', 'User Agent', 'Cookies', '创建时间']);

// 添加数据行
foreach($records as $record) {
    fputcsv($output, [
        $record['id'],
        $record['ip'],
        $record['url'],
        $record['referer'],
        $record['user_agent'],
        $record['cookies'],
        $record['created_at']
    ]);
}

// 关闭输出流
fclose($output);
exit;