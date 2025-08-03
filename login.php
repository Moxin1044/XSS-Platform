<?php
// 页面标题
$pageTitle = '用户登录';

// 引入头部
require_once 'includes/header.php';

// 检查用户是否已登录
if(Session::isLoggedIn()) {
    Utils::redirect('dashboard.php');
}

// 处理登录表单提交
$error = '';
$username = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    // 验证CSRF令牌
    if(!isset($_POST['csrf_token']) || !Session::validateCSRFToken($_POST['csrf_token'])) {
        $error = '安全验证失败，请重试';
    } else {
        // 获取表单数据
        $username = Utils::sanitizeInput($_POST['username']);
        $password = $_POST['password'];
        $captchaCode = isset($_POST['captcha']) ? Utils::sanitizeInput($_POST['captcha']) : '';
        
        // 验证验证码
        $captchaModel = new Captcha();
        $captchaValid = $captchaModel->verify($captchaCode);
        
        if(!$captchaValid) {
            $error = '验证码错误';
        } else {
            // 计算密码哈希
            $salt = 'xss_platform_salt';
            $hashedPassword = md5($salt . $password);
            
            try {
                // 直接使用PDO查询用户
                $pdo = new PDO("mysql:host=".DB_HOST.";dbname=".DB_NAME, DB_USER, DB_PASS);
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                
                // 查询特定用户
                $stmt = $pdo->prepare("SELECT * FROM users WHERE (username = ? OR email = ?) AND status = 'active'");
                $stmt->execute([$username, $username]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if($user && $hashedPassword === $user['password']) {
                    // 设置用户登录状态
                    Session::setUserLoggedIn($user);
                    
                    // 更新最后登录时间
                    $updateStmt = $pdo->prepare('UPDATE users SET last_login = NOW() WHERE id = ?');
                    $updateStmt->execute([$user['id']]);
                    
                    // 重定向到仪表板
                    Utils::redirect('dashboard.php');
                    exit; // 确保重定向后不再执行后续代码
                } else {
                    $error = '用户名或密码错误';
                }
                
                // 使用User类的login方法验证用户
                $userModel = new User();
                $user = $userModel->login($username, $password);
                
                if($user) {
                    // 设置用户登录状态
                    Session::setUserLoggedIn($user);
                    
                    // 重定向到仪表板
                    Utils::redirect('dashboard.php');
                } else {
                    $error = '用户名或密码错误';
                }
            } catch (Exception $e) {
                $error = '登录过程中发生错误: ' . $e->getMessage();
                error_log('登录错误: ' . $e->getMessage());
            }
        }
    }
}

// 生成验证码
$captchaModel = new Captcha();
$captcha = $captchaModel->generate();

// 生成CSRF令牌
$csrfToken = Session::getCSRFToken();
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="glass-card fade-in">
                <div class="text-center mb-4">
                    <h2 class="mb-2"><i class="bi bi-box-arrow-in-right me-2"></i>用户登录</h2>
                    <p class="text-muted">登录您的XSS平台账户，开始安全测试</p>
                </div>
                
                <?php if($error): ?>
                    <div class="alert alert-danger d-flex align-items-center" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        <div><?php echo $error; ?></div>
                    </div>
                <?php endif; ?>
                
                <?php if(isset($_GET['expired'])): ?>
                    <div class="alert alert-warning d-flex align-items-center" role="alert">
                        <i class="bi bi-clock-history me-2"></i>
                        <div>您的会话已过期，请重新登录</div>
                    </div>
                <?php endif; ?>
                

                
                <form method="post" action="login.php" class="needs-validation" novalidate>
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    
                    <div class="mb-4">
                        <label for="username" class="form-label">用户名或邮箱</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-person"></i></span>
                            <input type="text" class="form-control" id="username" name="username" value="<?php echo $username; ?>" placeholder="输入用户名或邮箱" required>
                        </div>
                        <div class="invalid-feedback">请输入用户名或邮箱</div>
                    </div>
                    
                    <div class="mb-4">
                        <label for="password" class="form-label">密码</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                            <input type="password" class="form-control" id="password" name="password" placeholder="输入密码" required>
                            <button class="btn btn-outline-secondary" type="button" id="togglePassword" title="显示/隐藏密码">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        <div class="invalid-feedback">请输入密码</div>
                    </div>
                    
                    <?php if($captcha['enabled']): ?>
                    <div class="mb-4">
                        <label for="captcha" class="form-label">验证码</label>
                        <div class="d-flex align-items-center">
                            <div class="input-group me-2">
                                <span class="input-group-text"><i class="bi bi-shield-lock"></i></span>
                                <input type="text" class="form-control" id="captcha" name="captcha" placeholder="输入验证码" required>
                            </div>
                            <div class="d-flex align-items-center">
                                <img src="captcha.php" alt="验证码" class="captcha-image rounded" style="height: 38px;">
                                <button type="button" class="btn btn-link captcha-refresh p-0 ms-2" title="刷新验证码">
                                    <i class="bi bi-arrow-clockwise"></i>
                                </button>
                            </div>
                        </div>
                        <div class="invalid-feedback">请输入验证码</div>
                    </div>
                    <?php endif; ?>
                    
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="remember" name="remember">
                            <label class="form-check-label" for="remember">记住我</label>
                        </div>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="bi bi-box-arrow-in-right me-2"></i>登录
                        </button>
                    </div>
                </form>
                
                <div class="text-center mt-4">
                    <p class="mb-0">还没有账户？ <a href="register.php" class="text-decoration-none">立即注册</a></p>
                </div>
            </div>
            
            <div class="text-center mt-3">
                <a href="index.php" class="text-decoration-none">
                    <i class="bi bi-house me-1"></i> 返回首页
                </a>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // 密码显示/隐藏功能
    const togglePassword = document.querySelector('#togglePassword');
    const password = document.querySelector('#password');
    
    if(togglePassword && password) {
        togglePassword.addEventListener('click', function() {
            const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
            password.setAttribute('type', type);
            this.querySelector('i').classList.toggle('bi-eye');
            this.querySelector('i').classList.toggle('bi-eye-slash');
        });
    }
    
    // 验证码刷新功能
    const captchaRefresh = document.querySelector('.captcha-refresh');
    const captchaImage = document.querySelector('.captcha-image');
    
    if(captchaRefresh && captchaImage) {
        captchaRefresh.addEventListener('click', function() {
            captchaImage.src = 'captcha.php?' + new Date().getTime();
        });
    }
    
    // 表单验证
    const forms = document.querySelectorAll('.needs-validation');
    Array.from(forms).forEach(form => {
        form.addEventListener('submit', event => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });
});
</script>

<?php
// 引入底部
require_once 'includes/footer.php';
?>