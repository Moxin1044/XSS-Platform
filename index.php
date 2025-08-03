<?php
// 引入配置文件
// 在Docker环境中使用config.docker.php，否则使用config.php
if (getenv('DB_HOST')) {
    require_once __DIR__ . '/config/config.docker.php';
} else {
    require_once __DIR__ . '/config/config.php';
}

// 引入必要的类
require_once 'classes/Session.php';
require_once 'classes/Utils.php';

// 初始化会话
Session::init();

// 如果用户已登录，重定向到仪表板
if(Session::isLoggedIn()) {
    Utils::redirect('dashboard.php');
} else {
    // 否则重定向到登录页面
    Utils::redirect('login.php');
}