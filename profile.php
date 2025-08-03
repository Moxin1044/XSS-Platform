<?php
// 页面标题
$pageTitle = '个人资料';

// 引入头部
require_once 'includes/header.php';

// 检查用户是否已登录
if(!Session::isLoggedIn()) {
    Utils::redirect('login.php');
}

// 获取用户ID
$userId = Session::getUserId();

// 获取用户信息
$userModel = new User();
$user = $userModel->getUserById($userId);

// 处理表单提交
$error = '';
$success = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    // 验证CSRF令牌
    if(!isset($_POST['csrf_token']) || !Session::validateCSRFToken($_POST['csrf_token'])) {
        $error = '安全验证失败，请重试';
    } else {
        // 确定表单类型
        if(isset($_POST['update_profile'])) {
            // 更新个人资料
            $username = Utils::sanitizeInput($_POST['username']);
            $email = Utils::sanitizeInput($_POST['email']);
            
            // 验证数据
            if(empty($username)) {
                $error = '用户名不能为空';
            } else if(strlen($username) < 3 || strlen($username) > 50) {
                $error = '用户名长度必须在3-50个字符之间';
            } else if(!Utils::isValidEmail($email)) {
                $error = '请输入有效的邮箱地址';
            } else {
                // 检查用户名和邮箱是否已被其他用户使用
                if($userModel->checkUsernameOrEmailExists($username, $email, $userId)) {
                    $error = '用户名或邮箱已被使用';
                } else {
                    // 更新用户信息
                    $data = [
                        'username' => $username,
                        'email' => $email
                    ];
                    
                    $result = $userModel->updateUser($userId, $data);
                    
                    if($result) {
                        $success = '个人资料更新成功';
                        // 更新会话中的用户名
                        Session::set('username', $username);
                        // 重新获取用户信息
                        $user = $userModel->getUserById($userId);
                    } else {
                        $error = '更新个人资料失败，请稍后再试';
                    }
                }
            }
        } else if(isset($_POST['change_password'])) {
            // 修改密码
            $currentPassword = $_POST['current_password'];
            $newPassword = $_POST['new_password'];
            $confirmPassword = $_POST['confirm_password'];
            
            // 验证数据
            if(empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
                $error = '所有密码字段都不能为空';
            } else if(strlen($newPassword) < 6) {
                $error = '新密码长度必须至少为6个字符';
            } else if($newPassword !== $confirmPassword) {
                $error = '两次输入的新密码不一致';
            } else {
                // 验证当前密码
                $userPassword = $userModel->getUserPassword($userId);
                
                if(!$userPassword || !$userModel->verifyPassword($currentPassword, $userPassword)) {
                    $error = '当前密码不正确';
                } else {
                    // 更新密码
                    $result = $userModel->updatePassword($userId, $newPassword);
                    
                    if($result) {
                        $success = '密码修改成功';
                    } else {
                        $error = '修改密码失败，请稍后再试';
                    }
                }
            }
        }
    }
}

// 生成CSRF令牌
$csrfToken = Session::getCSRFToken();
?>

<div class="row mb-4">
    <div class="col-md-12">
        <h2><i class="fas fa-user-circle me-2"></i>个人资料</h2>
    </div>
</div>

<?php if($error): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if($success): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-md-6 mb-4">
        <div class="glass-card">
            <h3 class="card-title"><i class="fas fa-id-card me-2"></i>基本信息</h3>
            
            <form method="post" action="profile.php" class="needs-validation" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="update_profile" value="1">
                
                <div class="mb-3">
                    <label for="username" class="form-label">用户名</label>
                    <input type="text" class="form-control" id="username" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required>
                    <div class="invalid-feedback">请输入用户名</div>
                </div>
                
                <div class="mb-3">
                    <label for="email" class="form-label">邮箱</label>
                    <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    <div class="invalid-feedback">请输入有效的邮箱地址</div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">注册时间</label>
                    <input type="text" class="form-control" value="<?php echo Utils::formatDateTime($user['created_at']); ?>" readonly>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">上次登录</label>
                    <input type="text" class="form-control" value="<?php echo $user['last_login'] ? Utils::formatDateTime($user['last_login']) : '从未登录'; ?>" readonly>
                </div>
                
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>保存修改
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <div class="col-md-6 mb-4">
        <div class="glass-card">
            <h3 class="card-title"><i class="fas fa-key me-2"></i>修改密码</h3>
            
            <form method="post" action="profile.php" class="needs-validation" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                <input type="hidden" name="change_password" value="1">
                
                <div class="mb-3">
                    <label for="current_password" class="form-label">当前密码</label>
                    <input type="password" class="form-control" id="current_password" name="current_password" required>
                    <div class="invalid-feedback">请输入当前密码</div>
                </div>
                
                <div class="mb-3">
                    <label for="new_password" class="form-label">新密码</label>
                    <input type="password" class="form-control" id="new_password" name="new_password" required>
                    <div class="invalid-feedback">请输入新密码</div>
                    <div class="form-text">密码长度必须至少为6个字符</div>
                </div>
                
                <div class="mb-3">
                    <label for="confirm_password" class="form-label">确认新密码</label>
                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                    <div class="invalid-feedback">请确认新密码</div>
                </div>
                
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-key me-2"></i>修改密码
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="glass-card">
            <h3 class="card-title"><i class="fas fa-shield-alt me-2"></i>账户安全</h3>
            

            
            <div class="mb-3">
                <label class="form-label">账户状态</label>
                <?php if($user['status'] == 'active'): ?>
                    <div class="alert alert-success mb-0">
                        <i class="fas fa-check-circle me-2"></i>您的账户处于活跃状态
                    </div>
                <?php elseif($user['status'] == 'inactive'): ?>
                    <div class="alert alert-warning mb-0">
                        <i class="fas fa-exclamation-circle me-2"></i>您的账户处于非活跃状态，请验证邮箱激活账户
                    </div>
                <?php else: ?>
                    <div class="alert alert-danger mb-0">
                        <i class="fas fa-ban me-2"></i>您的账户已被禁用，请联系管理员
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
// 引入底部
require_once 'includes/footer.php';
?>