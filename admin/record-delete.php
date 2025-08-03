<?php
// 引入配置文件
require_once '../config/config.php';

// 引入必要的类
require_once '../classes/Database.php';
require_once '../classes/Session.php';
require_once '../classes/XssRecord.php';
require_once '../classes/Utils.php';

// 初始化会话
Session::init();

// 检查用户是否已登录且是管理员
if(!Session::isLoggedIn() || !Session::isAdmin()) {
    Utils::redirect('../login.php');
}

// 获取记录ID
if(!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    Utils::redirect('records.php');
}

$recordId = (int)$_GET['id'];
$return = isset($_GET['return']) ? $_GET['return'] : 'project';
$projectId = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;

// 获取记录信息
$xssRecordModel = new XssRecord();
$record = $xssRecordModel->getRecordById($recordId);

// 检查记录是否存在
if(!$record) {
    $_SESSION['flash_message'] = '记录不存在';
    $_SESSION['flash_type'] = 'danger';
    Utils::redirect($return == 'records' ? 'records.php' : 'project-view.php?id=' . $projectId);
}

// 如果没有传入项目ID，从记录中获取
if($projectId == 0) {
    $projectId = $record['project_id'];
}

// 删除记录
$result = $xssRecordModel->deleteRecord($recordId);

if($result) {
    $_SESSION['flash_message'] = '记录已成功删除';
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