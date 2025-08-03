<?php
// 引入配置文件
require_once '../config/config.php';

// 引入必要的类
require_once '../classes/Database.php';
require_once '../classes/Session.php';
require_once '../classes/Utils.php';

// 初始化会话
Session::init();

// 检查用户是否已登录且是管理员
if(!Session::isLoggedIn() || !Session::isAdmin()) {
    Utils::redirect('../login.php');
}

// 获取域名ID
if(!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    Utils::redirect('domains.php');
}

$domainId = (int)$_GET['id'];

// 删除域名
$db = new Database();
$db->query('DELETE FROM domain_filters WHERE id = :id');
$db->bind(':id', $domainId);
$result = $db->execute();

if($result) {
    $_SESSION['flash_message'] = '域名过滤规则已成功删除';
    $_SESSION['flash_type'] = 'success';
} else {
    $_SESSION['flash_message'] = '删除域名过滤规则失败，请稍后再试';
    $_SESSION['flash_type'] = 'danger';
}

// 重定向回域名列表
Utils::redirect('domains.php');