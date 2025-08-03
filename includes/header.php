<?php
// 启用输出缓冲，解决headers already sent错误
ob_start();

// 引入配置文件
// 在Docker环境中使用config.docker.php，否则使用config.php
if (getenv('DB_HOST')) {
    require_once __DIR__ . '/../config/config.docker.php';
} else {
    require_once __DIR__ . '/../config/config.php';
}

// 引入必要的类
require_once 'classes/Database.php';
require_once 'classes/Session.php';
require_once 'classes/User.php';
require_once 'classes/Setting.php';
require_once 'classes/Utils.php';
require_once 'classes/Captcha.php';
require_once 'classes/Mailer.php';
require_once 'classes/Project.php';
require_once 'classes/XssRecord.php';

// 初始化会话
Session::init();

// 获取站点设置
$settingModel = new Setting();
$settings = $settingModel->getAllSettings();

// 检查会话是否过期
if(Session::isLoggedIn() && Session::checkSessionExpiry()) {
    Utils::redirect('login.php?expired=1');
}

// 更新活动时间
if(Session::isLoggedIn()) {
    Session::updateActivity();
}

// 获取当前页面
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' : ''; ?><?php echo $settings['site_name'] ?? 'XSS平台'; ?></title>
    <!-- CSRF Token -->
    <meta name="csrf-token" content="<?php echo Session::getCSRFToken(); ?>">
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.0/font/bootstrap-icons.css" rel="stylesheet">
    <!-- 自定义CSS -->
    <link href="public/assets/css/bootstrap-custom.css" rel="stylesheet">
    <link href="public/assets/css/style.css" rel="stylesheet">
    <link href="public/assets/css/page-loader.css" rel="stylesheet">
    <?php if(isset($extraCss)): ?>
    <?php echo $extraCss; ?>
    <?php endif; ?>
    
    <!-- 页面加载动画脚本 -->
    <script src="public/assets/js/page-loader.js"></script>
</head>
<body class="bg-light">
    <!-- 导航栏 - 固定在顶部 -->
    <nav class="navbar navbar-expand-lg navbar-dark fixed-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="bi bi-shield-lock-fill me-2"></i><?php echo $settings['site_name'] ?? 'XSS平台'; ?>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <?php if(Session::isLoggedIn()): ?>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $currentPage == 'dashboard.php' ? 'active' : ''; ?>" href="dashboard.php">
                                <i class="bi bi-speedometer2 me-1"></i>仪表板
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $currentPage == 'projects.php' ? 'active' : ''; ?>" href="projects.php">
                                <i class="bi bi-diagram-3 me-1"></i>项目
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $currentPage == 'xss-payloads.php' ? 'active' : ''; ?>" href="xss-payloads.php">
                                <i class="bi bi-code-slash me-1"></i>XSS Payload
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
                <ul class="navbar-nav">
                    <?php if(Session::isLoggedIn()): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-person-circle me-1"></i><?php echo Session::get('username'); ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                                <li>
                                    <a class="dropdown-item" href="profile.php">
                                        <i class="bi bi-person me-2"></i>个人资料
                                    </a>
                                </li>
                                <?php if(Session::isAdmin()): ?>
                                    <li>
                                        <a class="dropdown-item" href="admin/index.php">
                                            <i class="bi bi-gear me-2"></i>管理后台
                                        </a>
                                    </li>
                                <?php endif; ?>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <a class="dropdown-item" href="logout.php">
                                        <i class="bi bi-box-arrow-right me-2"></i>退出
                                    </a>
                                </li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $currentPage == 'login.php' ? 'active' : ''; ?>" href="login.php">
                                <i class="bi bi-box-arrow-in-right me-1"></i>登录
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $currentPage == 'register.php' ? 'active' : ''; ?>" href="register.php">
                                <i class="bi bi-person-plus me-1"></i>注册
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- 主内容区 - 添加顶部内边距，防止被固定导航栏遮挡 -->
    <div class="container" style="padding-top: 70px;">
        <?php if(isset($_SESSION['flash_message'])): ?>
            <div class="alert alert-<?php echo $_SESSION['flash_type'] ?? 'info'; ?> alert-dismissible fade show">
                <?php echo $_SESSION['flash_message']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['flash_message'], $_SESSION['flash_type']); ?>
        <?php endif; ?>