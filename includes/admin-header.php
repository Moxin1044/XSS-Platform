<?php
// 引入配置文件
// 在Docker环境中使用config.docker.php，否则使用config.php
if (getenv('DB_HOST')) {
    require_once dirname(__DIR__) . '/config/config.docker.php';
} else {
    require_once dirname(__DIR__) . '/config/config.php';
}

// 引入必要的类
require_once dirname(__DIR__) . '/classes/Database.php';
require_once dirname(__DIR__) . '/classes/Session.php';
require_once dirname(__DIR__) . '/classes/User.php';
require_once dirname(__DIR__) . '/classes/Project.php';
require_once dirname(__DIR__) . '/classes/XssRecord.php';
require_once dirname(__DIR__) . '/classes/Setting.php';
require_once dirname(__DIR__) . '/classes/Utils.php';

// 初始化会话
Session::init();

// 检查用户是否已登录且是管理员
if(!Session::isLoggedIn() || !Session::isAdmin()) {
    Utils::redirect('../login.php');
}

// 检查会话是否过期
if(Session::checkSessionExpiry()) {
    Utils::redirect('../login.php?expired=1');
}

// 更新活动时间
Session::updateActivity();

// 获取站点设置
$settingModel = new Setting();
$settings = $settingModel->getAllSettings();

// 获取当前页面
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' : ''; ?><?php echo $settings['site_name'] ?? 'XSS平台'; ?> 管理后台</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.0/font/bootstrap-icons.css" rel="stylesheet">
    <!-- 自定义CSS -->
    <link href="../public/assets/css/bootstrap-custom.css" rel="stylesheet">
    <link href="../public/assets/css/style.css?v=<?php echo time(); ?>" rel="stylesheet">
    <link href="../public/assets/css/admin.css?v=<?php echo time(); ?>" rel="stylesheet">
    <link href="../public/assets/css/page-loader.css" rel="stylesheet">
    <!-- CSRF令牌 -->
    <meta name="csrf-token" content="<?php echo Session::getCSRFToken(); ?>">
    <?php if(isset($extraCss)): ?>
    <?php echo $extraCss; ?>
    <?php endif; ?>
    
    <!-- 页面加载动画脚本 -->
    <script src="../public/assets/js/page-loader.js"></script>
</head>
<body class="bg-light">
    <div class="admin-layout">
        <!-- 侧边栏 -->
        <div class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <div class="sidebar-logo">
                    <i class="bi bi-shield-lock me-2"></i>
                    <span><?php echo $settings['site_name'] ?? 'XSS平台'; ?></span>
                </div>
                <button class="btn btn-link d-md-none sidebar-close" id="closeSidebar">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
            
            <div class="sidebar-user">
                <div class="user-avatar">
                    <i class="bi bi-person-circle"></i>
                </div>
                <div class="user-info">
                    <div class="user-name"><?php echo htmlspecialchars($_SESSION['user_username'] ?? '管理员'); ?></div>
                    <div class="user-role">系统管理员</div>
                </div>
            </div>
            
            <div class="sidebar-divider">
                <span>主导航</span>
            </div>
            
            <ul class="sidebar-nav">
                <li class="sidebar-item <?php echo $currentPage == 'index.php' ? 'active' : ''; ?>">
                    <a href="index.php" class="sidebar-link">
                        <i class="bi bi-speedometer2"></i>
                        <span>仪表板</span>
                    </a>
                </li>
                
                <li class="sidebar-item <?php echo $currentPage == 'users.php' ? 'active' : ''; ?>">
                    <a href="users.php" class="sidebar-link">
                        <i class="bi bi-people"></i>
                        <span>用户管理</span>
                    </a>
                </li>
                
                <li class="sidebar-item <?php echo $currentPage == 'projects.php' ? 'active' : ''; ?>">
                    <a href="projects.php" class="sidebar-link">
                        <i class="bi bi-diagram-3"></i>
                        <span>项目管理</span>
                    </a>
                </li>
                
                <li class="sidebar-item <?php echo $currentPage == 'records.php' ? 'active' : ''; ?>">
                    <a href="records.php" class="sidebar-link">
                        <i class="bi bi-bar-chart"></i>
                        <span>记录管理</span>
                    </a>
                </li>
                
                <div class="sidebar-divider">
                    <span>系统</span>
                </div>
                
                <li class="sidebar-item <?php echo $currentPage == 'domains.php' ? 'active' : ''; ?>">
                    <a href="domains.php" class="sidebar-link">
                        <i class="bi bi-globe"></i>
                        <span>域名过滤</span>
                    </a>
                </li>
                
                <li class="sidebar-item <?php echo $currentPage == 'settings.php' ? 'active' : ''; ?>">
                    <a href="settings.php" class="sidebar-link">
                        <i class="bi bi-gear"></i>
                        <span>系统设置</span>
                    </a>
                </li>
            </ul>
            
            <div class="sidebar-footer">
                <a href="../dashboard.php" class="sidebar-link">
                    <i class="bi bi-house-door"></i>
                    <!-- <span>返回前台</span> -->
                </a>
                <a href="../logout.php" class="sidebar-link text-danger">
                    <i class="bi bi-box-arrow-right"></i>
                    <!-- <span>退出登录</span> -->
                </a>
            </div>
        </div>
        
        <!-- 主内容区 -->
        <div class="main-content">
            <!-- 顶部导航栏 -->
            <nav class="navbar navbar-expand navbar-light bg-white shadow-sm">
                <div class="container-fluid">
                    <button class="btn btn-link sidebar-toggle d-md-none" id="sidebarToggle">
                        <i class="bi bi-list"></i>
                    </button>
                    
                    <div class="navbar-nav me-auto">
                        <span class="nav-item nav-link fw-bold text-primary">
                            <?php echo isset($pageTitle) ? $pageTitle : '管理后台'; ?>
                        </span>
                    </div>
                    
                    <div class="navbar-nav">
                        <div class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-person-circle me-1"></i>
                                <?php echo htmlspecialchars($_SESSION['user_username'] ?? '管理员'); ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                                <li><a class="dropdown-item" href="../profile.php"><i class="bi bi-person me-2"></i>个人资料</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="../logout.php"><i class="bi bi-box-arrow-right me-2"></i>退出登录</a></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </nav>
            
            <!-- 内容区域 -->
            <div class="content-wrapper">
                <?php if(isset($_SESSION['flash_message'])): ?>
                    <div class="alert alert-<?php echo $_SESSION['flash_type'] ?? 'info'; ?> alert-dismissible fade show">
                        <?php echo $_SESSION['flash_message']; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['flash_message'], $_SESSION['flash_type']); ?>
                <?php endif; ?>
