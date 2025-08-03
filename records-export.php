<?php
// 引入配置文件
require_once 'config/config.php';

// 引入必要的类
require_once 'classes/Database.php';
require_once 'classes/Session.php';
require_once 'classes/Project.php';
require_once 'classes/XssRecord.php';
require_once 'classes/Utils.php';

// 初始化会话
Session::init();

// 检查用户是否已登录
if(!Session::isLoggedIn()) {
    Utils::redirect('login.php');
}

// 获取用户ID
$userId = Session::getUserId();

// 获取项目ID
if(!isset($_GET['project_id']) || !is_numeric($_GET['project_id'])) {
    Utils::redirect('projects.php');
}

$projectId = (int)$_GET['project_id'];

// 检查项目是否属于当前用户
$projectModel = new Project();
$project = $projectModel->getProjectById($projectId);

if(!$project || $project['user_id'] != $userId) {
    Utils::redirect('projects.php');
}

// 获取所有记录
$xssRecordModel = new XssRecord();
$records = $xssRecordModel->getProjectRecords($projectId, 10000, 0); // 获取最多10000条记录

// 如果没有记录，返回项目页面
if(empty($records)) {
    $_SESSION['flash_message'] = '没有可导出的记录';
    $_SESSION['flash_type'] = 'info';
    Utils::redirect('project-view.php?id=' . $projectId);
}

// 设置CSV文件头
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="xss_records_' . $projectId . '_' . date('Y-m-d') . '.csv"');

// 创建文件句柄
$output = fopen('php://output', 'w');

// 添加BOM以支持中文
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// 添加CSV头行
fputcsv($output, ['ID', 'IP地址', 'URL', '来源', 'User Agent', 'Cookies', '时间']);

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

// 关闭文件句柄
fclose($output);
exit;