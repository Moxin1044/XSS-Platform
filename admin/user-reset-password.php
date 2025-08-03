<?php
// 引入配置文件
require_once '../config/config.php';

// 引入必要的类
require_once '../classes/Database.php';
require_once '../classes/Session.php';
require_once '../classes/User.php';
require_once '../classes/Mailer.php';
require_once '../classes/Utils.php';

// 初始化会话
Session::init();

// 检查用户是否已登录且是管理员
if(!Session::isLoggedIn() || !Session::isAdmin()) {
    Utils::redirect('../login.php');
}

// 验证CSRF令牌
if(!isset($_POST['csrf_token']) || !Session::validateCSRFToken($_POST['csrf_token'])) {
    $_SESSION['flash_message'] = '安全验证失败，请重试';
    $_SESSION['flash_type'] = 'danger';
    Utils::redirect('users.php');
}

// 获取用户ID
if(!isset($_POST['user_id']) || !is_numeric($_POST['user_id'])) {
    Utils::redirect('users.php');
}

$userId = (int)$_POST['user_id'];

// 获取用户信息
$userModel = new User();
$user = $userModel->getUserById($userId);

// 检查用户是否存在
if(!$user) {
    $_SESSION['flash_message'] = '用户不存在';
    $_SESSION['flash_type'] = 'danger';
    Utils::redirect('users.php');
}

// 生成随机密码
$newPassword = Utils::generateRandomString(10);

// 更新用户密码
$result = $userModel->updatePassword($userId, $newPassword);

if($result) {
    // 发送密码重置邮件
    $mailerResult = Mailer::sendPasswordResetNotification($user['email'], $user['username'], $newPassword);
    
    if($mailerResult['success']) {
        $_SESSION['flash_message'] = '密码已重置，新密码已发送到用户邮箱';
        $_SESSION['flash_type'] = 'success';
    } else {
        $_SESSION['flash_message'] = '密码已重置，但发送邮件失败。新密码为：' . $newPassword;
        $_SESSION['flash_type'] = 'warning';
    }
} else {
    $_SESSION['flash_message'] = '重置密码失败，请稍后再试';
    $_SESSION['flash_type'] = 'danger';
}

// 重定向回用户详情页
Utils::redirect('user-view.php?id=' . $userId);