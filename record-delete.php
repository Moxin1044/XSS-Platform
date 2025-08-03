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

// 获取记录ID和项目ID
if(!isset($_GET['id']) || !is_numeric($_GET['id']) || !isset($_GET['project_id']) || !is_numeric($_GET['project_id'])) {
    Utils::redirect('projects.php');
}

$recordId = (int)$_GET['id'];
$projectId = (int)$_GET['project_id'];

// 检查项目是否属于当前用户
$projectModel = new Project();
if(!$projectModel->isProjectOwner($projectId, $userId)) {
    Utils::redirect('projects.php');
}

// 删除记录
$xssRecordModel = new XssRecord();
$result = $xssRecordModel->deleteRecord($recordId);

if($result) {
    // 设置成功消息
    $_SESSION['flash_message'] = '记录已成功删除';
    $_SESSION['flash_type'] = 'success';
} else {
    // 设置错误消息
    $_SESSION['flash_message'] = '删除记录失败，请稍后再试';
    $_SESSION['flash_type'] = 'danger';
}

// 重定向回项目详情页
Utils::redirect('project-view.php?id=' . $projectId);