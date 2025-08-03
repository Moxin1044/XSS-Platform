<?php
// 页面标题
$pageTitle = '编辑用户';

// 引入头部
require_once '../includes/admin-header.php';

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

// 处理表单提交
$error = '';
$success = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    // 验证CSRF令牌
    if(!isset($_POST['csrf_token']) || !Session::validateCSRFToken($_POST['csrf_token'])) {
        $error = '安全验证失败，请重试';
    } else {
        // 获取表单数据
        $username = Utils::sanitizeInput($_POST['username']);
        $email = Utils::sanitizeInput($_POST['email']);
        $status = Utils::sanitizeInput($_POST['status']);
        $isAdmin = isset($_POST['is_admin']) ? 1 : 0;

        
        // 验证数据
        if(empty($username)) {
            $error = '用户名不能为空';
        } else if(strlen($username) < 3 || strlen($username) > 50) {
            $error = '用户名长度必须在3-50个字符之间';
        } else if(!Utils::isValidEmail($email)) {
            $error = '请输入有效的邮箱地址';
        } else if(!in_array($status, ['active', 'inactive', 'banned'])) {
            $error = '无效的状态值';
        } else {
            // 检查用户名和邮箱是否已被其他用户使用
            if($userModel->checkUsernameOrEmailExists($username, $email, $userId)) {
                $error = '用户名或邮箱已被使用';
            } else {
                // 更新用户信息
                $data = [
                    'username' => $username,
                    'email' => $email,
                    'status' => $status,
                    'is_admin' => $isAdmin,

                ];
                
                $result = $userModel->updateUser($userId, $data);
                
                if($result) {
                    $success = '用户信息更新成功';
                    // 重新获取用户信息
                    $user = $userModel->getUserById($userId);
                } else {
                    $error = '更新用户信息失败，请稍后再试';
                }
            }
        }
    }
}

// 生成CSRF令牌
$csrfToken = Session::getCSRFToken();
?>

<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">
            <i class="bi bi-person-gear me-2"></i>编辑用户
        </h5>
        <a href="user-view.php?id=<?php echo $userId; ?>" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-arrow-left me-2"></i>返回用户详情
        </a>
    </div>
    <div class="card-body">
        <?php if($error): ?>
            <div class="alert alert-danger d-flex align-items-center" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <div><?php echo $error; ?></div>
            </div>
        <?php endif; ?>
        
        <?php if($success): ?>
            <div class="alert alert-success d-flex align-items-center" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i>
                <div><?php echo $success; ?></div>
            </div>
        <?php endif; ?>
        
        <form method="post" action="user-edit.php?id=<?php echo $userId; ?>" class="needs-validation" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
            
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="username" class="form-label">
                            <i class="bi bi-person me-1 text-primary"></i>用户名 <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-person"></i></span>
                            <input type="text" class="form-control" id="username" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required>
                            <div class="invalid-feedback">请输入用户名</div>
                        </div>
                        <small class="text-muted">用户名长度必须在3-50个字符之间</small>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="email" class="form-label">
                            <i class="bi bi-envelope me-1 text-primary"></i>邮箱 <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                            <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                            <div class="invalid-feedback">请输入有效的邮箱地址</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row g-3 mt-2">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="status" class="form-label">
                            <i class="bi bi-toggle-on me-1 text-primary"></i>状态 <span class="text-danger">*</span>
                        </label>
                        <select class="form-select" id="status" name="status" required>
                            <option value="active" <?php echo $user['status'] == 'active' ? 'selected' : ''; ?>>活跃</option>
                            <option value="inactive" <?php echo $user['status'] == 'inactive' ? 'selected' : ''; ?>>未激活</option>
                            <option value="banned" <?php echo $user['status'] == 'banned' ? 'selected' : ''; ?>>已禁用</option>
                        </select>
                        <div class="invalid-feedback">请选择用户状态</div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label d-block">
                            <i class="bi bi-shield-lock me-1 text-primary"></i>用户权限
                        </label>

                        <div class="form-check form-switch">
                            <input type="checkbox" class="form-check-input" id="is_admin" name="is_admin" <?php echo $user['is_admin'] ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="is_admin">管理员权限</label>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row mt-4">
                <div class="col-12">
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-2"></i>保存修改
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header bg-warning bg-opacity-10 text-warning">
        <h5 class="mb-0">
            <i class="bi bi-key me-2"></i>密码管理
        </h5>
    </div>
    <div class="card-body">
        <div class="alert alert-warning d-flex align-items-center">
            <i class="bi bi-info-circle-fill me-2"></i>
            <div>您可以为此用户重置密码。新密码将通过邮件发送给用户。</div>
        </div>
        
        <form method="post" action="user-reset-password.php" class="needs-validation" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
            <input type="hidden" name="user_id" value="<?php echo $userId; ?>">
            
            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-warning">
                    <i class="bi bi-key-fill me-2"></i>重置密码
                </button>
            </div>
        </form>
    </div>
</div>

<?php
// 引入底部
require_once '../includes/admin-footer.php';
?>