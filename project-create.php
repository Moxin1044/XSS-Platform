<?php
// 页面标题
$pageTitle = '创建项目';

// 引入头部
require_once 'includes/header.php';

// 检查用户是否已登录
if(!Session::isLoggedIn()) {
    Utils::redirect('login.php');
}

// 获取当前用户信息
$userModel = new User();
$currentUser = $userModel->getUserById(Session::getUserId());

// 获取系统设置
$settingModel = new Setting();
$settings = $settingModel->getAllSettings();

// 检查用户状态（移除邮箱验证检查，因为is_verified列已删除）
if($currentUser['status'] != 'active') {
    $_SESSION['flash_message'] = '您的账户尚未激活，请联系管理员';
    $_SESSION['flash_type'] = 'warning';
    Utils::redirect('dashboard.php');
}

// 处理表单提交
$error = '';
$success = '';
$name = '';
$description = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    // 验证CSRF令牌
    if(!isset($_POST['csrf_token']) || !Session::validateCSRFToken($_POST['csrf_token'])) {
        $error = '安全验证失败，请重试';
    } else {
        // 获取表单数据
        $name = Utils::sanitizeInput($_POST['name']);
        $description = Utils::sanitizeInput($_POST['description']);
        
        // 验证数据
        if(empty($name)) {
            $error = '项目名称不能为空';
        } else if(strlen($name) > 100) {
            $error = '项目名称不能超过100个字符';
        } else {
            // 创建项目
            $projectModel = new Project();
            $result = $projectModel->create($currentUser['id'], $name, $description);
            
            if($result['success']) {
                $success = '项目创建成功';
                $name = '';
                $description = '';
                
                // 重定向到项目详情页
                Utils::redirect('project-view.php?id=' . $result['project_id']);
            } else {
                $error = $result['message'];
            }
        }
    }
}

// 生成CSRF令牌
$csrfToken = Session::getCSRFToken();
?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="glass-card fade-in">
                <h2 class="card-title"><i class="fas fa-plus-circle me-2"></i>创建新项目</h2>
                
                <?php if($error): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <?php if($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                    </div>
                <?php endif; ?>
                
                <form method="post" action="project-create.php" class="needs-validation" novalidate>
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    
                    <div class="mb-3">
                        <label for="name" class="form-label">项目名称 <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="name" name="name" value="<?php echo htmlspecialchars($name); ?>" required>
                        <div class="invalid-feedback">请输入项目名称</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">项目描述</label>
                        <textarea class="form-control" id="description" name="description" rows="3"><?php echo htmlspecialchars($description); ?></textarea>
                        <div class="form-text">可选，简要描述项目用途</div>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-plus-circle me-2"></i>创建项目
                        </button>
                        <a href="projects.php" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-2"></i>返回项目列表
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
// 引入底部
require_once 'includes/footer.php';
?>