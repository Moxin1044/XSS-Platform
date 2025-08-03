<?php
// 页面标题
$pageTitle = '编辑项目';

// 引入头部
require_once 'includes/header.php';

// 检查用户是否已登录
if(!Session::isLoggedIn()) {
    Utils::redirect('login.php');
}

// 获取用户ID
$userId = Session::getUserId();

// 获取项目ID
if(!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    Utils::redirect('projects.php');
}

$projectId = (int)$_GET['id'];

// 获取项目信息
$projectModel = new Project();
$project = $projectModel->getProjectById($projectId);

// 检查项目是否存在且属于当前用户
if(!$project || $project['user_id'] != $userId) {
    Utils::redirect('projects.php');
}

// 处理表单提交
$error = '';
$success = '';
$name = $project['name'];
$description = $project['description'];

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
            // 更新项目
            $result = $projectModel->updateProject($projectId, $name, $description);
            
            if($result) {
                // 重定向到项目详情页
                Utils::redirect('project-view.php?id=' . $projectId . '&updated=1');
            } else {
                $error = '更新项目失败，请稍后再试';
            }
        }
    }
}

// 生成CSRF令牌
$csrfToken = Session::getCSRFToken();
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h2><i class="fas fa-edit me-2"></i>编辑项目</h2>
    </div>
    <div class="col-md-4 text-end">
        <a href="project-view.php?id=<?php echo $projectId; ?>" class="btn btn-outline-primary">
            <i class="fas fa-arrow-left me-2"></i>返回项目详情
        </a>
    </div>
</div>

<div class="glass-card">
    <?php if($error): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <form method="post" action="project-edit.php?id=<?php echo $projectId; ?>" class="needs-validation" novalidate>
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
                <i class="fas fa-save me-2"></i>保存修改
            </button>
        </div>
    </form>
</div>

<?php
// 引入底部
require_once 'includes/footer.php';
?>