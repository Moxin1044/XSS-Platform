<?php
// 引入配置文件
require_once '../config/config.php';

// 引入必要的类
require_once '../classes/Database.php';
require_once '../classes/Session.php';
require_once '../classes/User.php';
require_once '../classes/Utils.php';

// 初始化会话
Session::init();

// 检查用户是否已登录且是管理员
if(!Session::isLoggedIn() || !Session::isAdmin()) {
    Utils::redirect('../login.php');
}

// 获取用户ID
if(!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    Utils::redirect('users.php');
}

$userId = (int)$_GET['id'];

// 获取用户信息
$userModel = new User();
$user = $userModel->getUserById($userId);

// 检查用户是否存在
if(!$user) {
    $_SESSION['flash_message'] = '用户不存在';
    $_SESSION['flash_type'] = 'danger';
    Utils::redirect('users.php');
}

// 解除用户禁用
$data = [
    'status' => 'active'
];

$result = $userModel->updateUser($userId, $data);

if($result) {
    $_SESSION['flash_message'] = '用户已成功解除禁用';
    $_SESSION['flash_type'] = 'success';
} else {
    $_SESSION['flash_message'] = '解除用户禁用失败，请稍后再试';
    $_SESSION['flash_type'] = 'danger';
}

// 重定向回用户详情页
Utils::redirect('user-view.php?id=' . $userId);