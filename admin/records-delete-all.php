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
$return = isset($_GET['return']) ? $_GET['return'] : 'project';

// 获取项目信息
$projectModel = new Project();
$project = $projectModel->getProjectById($projectId);

// 检查项目是否存在
if(!$project) {
    $_SESSION['flash_message'] = '项目不存在';
    $_SESSION['flash_type'] = 'danger';
    Utils::redirect('projects.php');
}

// 删除所有记录
$xssRecordModel = new XssRecord();
$result = $xssRecordModel->deleteAllRecords($projectId);

if($result) {
    $_SESSION['flash_message'] = '所有记录已成功删除';
    $_SESSION['flash_type'] = 'success';
} else {
    $_SESSION['flash_message'] = '删除记录失败，请稍后再试';
    $_SESSION['flash_type'] = 'danger';
}

// 重定向回项目详情页或记录列表
if($return == 'records') {
    Utils::redirect('records.php');
} else {
    Utils::redirect('project-view.php?id=' . $projectId);
}