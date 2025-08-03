<?php
// 页面标题
$pageTitle = '添加用户';

// 引入头部
require_once '../includes/admin-header.php';

// 处理表单提交
$error = '';
$success = '';
$username = '';
$email = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    // 验证CSRF令牌
    if(!isset($_POST['csrf_token']) || !Session::validateCSRFToken($_POST['csrf_token'])) {
        $error = '安全验证失败，请重试';
    } else {
        // 获取表单数据
        $username = Utils::sanitizeInput($_POST['username']);
        $email = Utils::sanitizeInput($_POST['email']);
        $password = $_POST['password'];
        $confirmPassword = $_POST['confirm_password'];
        $status = Utils::sanitizeInput($_POST['status']);
        $isAdmin = isset($_POST['is_admin']) ? 1 : 0;

        
        // 验证数据
        if(empty($username)) {
            $error = '用户名不能为空';
        } else if(strlen($username) < 3 || strlen($username) > 50) {
            $error = '用户名长度必须在3-50个字符之间';
        } else if(!Utils::isValidEmail($email)) {
            $error = '请输入有效的邮箱地址';
        } else if(strlen($password) < 6) {
            $error = '密码长度必须至少为6个字符';
        } else if($password !== $confirmPassword) {
            $error = '两次输入的密码不一致';
        } else if(!in_array($status, ['active', 'inactive', 'banned'])) {
            $error = '无效的状态值';
        } else {
            // 创建用户
            $userModel = new User();
            $result = $userModel->adminCreateUser($username, $email, $password, $status, $isAdmin);
            
            if($result['success']) {
                $success = '用户创建成功';
                $username = '';
                $email = '';
            } else {
                $error = $result['message'];
            }
        }
    }
}

// 生成CSRF令牌
$csrfToken = Session::getCSRFToken();
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h2><i class="fas fa-user-plus me-2"></i>添加用户</h2>
    </div>
    <div class="col-md-4 text-end">
        <a href="users.php" class="btn btn-outline-primary">
            <i class="fas fa-arrow-left me-2"></i>返回用户列表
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
    
    <form method="post" action="user-create.php" class="needs-validation" novalidate>
        <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
        
        <div class="mb-3">
            <label for="username" class="form-label">用户名 <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="username" name="username" value="<?php echo htmlspecialchars($username); ?>" required>
            <div class="invalid-feedback">请输入用户名</div>
            <div class="form-text">用户名长度必须在3-50个字符之间</div>
        </div>
        
        <div class="mb-3">
            <label for="email" class="form-label">邮箱 <span class="text-danger">*</span></label>
            <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required>
            <div class="invalid-feedback">请输入有效的邮箱地址</div>
        </div>
        
        <div class="mb-3">
            <label for="password" class="form-label">密码 <span class="text-danger">*</span></label>
            <input type="password" class="form-control" id="password" name="password" required>
            <div class="invalid-feedback">请输入密码</div>
            <div class="form-text">密码长度必须至少为6个字符</div>
        </div>
        
        <div class="mb-3">
            <label for="confirm_password" class="form-label">确认密码 <span class="text-danger">*</span></label>
            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
            <div class="invalid-feedback">请确认密码</div>
        </div>
        
        <div class="mb-3">
            <label for="status" class="form-label">状态 <span class="text-danger">*</span></label>
            <select class="form-select" id="status" name="status" required>
                <option value="active" selected>活跃</option>
                <option value="inactive">未激活</option>
                <option value="banned">已禁用</option>
            </select>
            <div class="invalid-feedback">请选择用户状态</div>
        </div>
        

        
        <div class="mb-3 form-check">
            <input type="checkbox" class="form-check-input" id="is_admin" name="is_admin">
            <label class="form-check-label" for="is_admin">管理员权限</label>
        </div>
        
        <div class="d-grid gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-user-plus me-2"></i>创建用户
            </button>
        </div>
    </form>
</div>

<?php
// 引入底部
require_once '../includes/admin-footer.php';
?>