<?php
// 页面标题
$pageTitle = '用户注册';

// 引入头部
require_once 'includes/header.php';

// 检查用户是否已登录
if(Session::isLoggedIn()) {
    Utils::redirect('dashboard.php');
}

// 处理注册表单提交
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
        $captchaCode = isset($_POST['captcha']) ? Utils::sanitizeInput($_POST['captcha']) : '';
        
        // 验证验证码
        $captchaModel = new Captcha();
        $captchaValid = $captchaModel->verify($captchaCode);
        
        if(!$captchaValid) {
            $error = '验证码错误';
        } else if(strlen($username) < 3 || strlen($username) > 50) {
            $error = '用户名长度必须在3-50个字符之间';
        } else if(!Utils::isValidEmail($email)) {
            $error = '请输入有效的邮箱地址';
        } else if(strlen($password) < 6) {
            $error = '密码长度必须至少为6个字符';
        } else if($password !== $confirmPassword) {
            $error = '两次输入的密码不一致';
        } else {
            // 注册用户
            $userModel = new User();
            $result = $userModel->register($username, $email, $password);
            
            if($result['success']) {
                $success = '注册成功！您现在可以登录了。';
                $username = '';
                $email = '';
            } else {
                $error = $result['message'];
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
                    <h2 class="mb-2"><i class="bi bi-person-plus me-2"></i>用户注册</h2>
                    <p class="text-muted">创建您的XSS平台账户，开始安全测试之旅</p>
                </div>
                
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
                
                <form method="post" action="register.php" class="needs-validation" novalidate>
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    
                    <div class="mb-3">
                        <label for="username" class="form-label">用户名</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-person"></i></span>
                            <input type="text" class="form-control" id="username" name="username" value="<?php echo $username; ?>" placeholder="设置用户名" required>
                        </div>
                        <div class="form-text text-muted">用户名长度必须在3-50个字符之间</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="email" class="form-label">邮箱</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                            <input type="email" class="form-control" id="email" name="email" value="<?php echo $email; ?>" placeholder="您的邮箱地址" required>
                        </div>
                        <div class="form-text text-muted">用于账户相关通知</div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="password" class="form-label">密码</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                <input type="password" class="form-control" id="password" name="password" placeholder="设置密码" required>
                                <button class="btn btn-outline-secondary" type="button" id="togglePassword" title="显示/隐藏密码">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            <div class="form-text text-muted">密码长度必须至少为6个字符</div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="confirm_password" class="form-label">确认密码</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder="再次输入密码" required>
                            </div>
                            <div class="form-text text-muted">请再次输入相同的密码</div>
                        </div>
                    </div>
                    
                    <?php if($captcha['enabled']): ?>
                    <div class="mb-3">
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
                    </div>
                    <?php endif; ?>
                    
                    <div class="mb-4">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="agree" name="agree" required>
                            <label class="form-check-label" for="agree">
                                我已阅读并同意 <a href="#" data-bs-toggle="modal" data-bs-target="#termsModal">服务条款</a> 和 <a href="#" data-bs-toggle="modal" data-bs-target="#privacyModal">隐私政策</a>
                            </label>
                            <div class="invalid-feedback">您必须同意服务条款和隐私政策才能继续</div>
                        </div>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="bi bi-person-plus me-2"></i>创建账户
                        </button>
                    </div>
                </form>
                
                <div class="text-center mt-4">
                    <p class="mb-0">已有账户？ <a href="login.php" class="text-decoration-none">立即登录</a></p>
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

<!-- 服务条款模态框 -->
<div class="modal fade" id="termsModal" tabindex="-1" aria-labelledby="termsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="termsModalLabel">服务条款</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="关闭"></button>
            </div>
            <div class="modal-body">
                <h4>XSS平台服务条款</h4>
                <p>欢迎使用XSS平台。请仔细阅读以下条款，使用本平台即表示您同意接受这些条款的约束。</p>
                
                <h5>1. 服务说明</h5>
                <p>XSS平台是一个用于安全测试的工具，仅供安全研究和授权测试使用。</p>
                
                <h5>2. 用户责任</h5>
                <p>用户承诺：</p>
                <ul>
                    <li>仅在获得明确授权的情况下使用本平台进行测试</li>
                    <li>不使用本平台进行任何非法活动</li>
                    <li>不侵犯他人隐私或权利</li>
                    <li>对自己的行为负全部责任</li>
                </ul>
                
                <h5>3. 免责声明</h5>
                <p>本平台不对用户的行为负责，用户应自行承担使用本平台的一切法律责任。</p>
                
                <h5>4. 服务变更、中断或终止</h5>
                <p>本平台有权随时变更、中断或终止部分或全部服务。</p>
                
                <h5>5. 其他条款</h5>
                <p>本平台保留修改服务条款的权利，修改后的服务条款将在平台上公布。</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">关闭</button>
            </div>
        </div>
    </div>
</div>

<!-- 隐私政策模态框 -->
<div class="modal fade" id="privacyModal" tabindex="-1" aria-labelledby="privacyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="privacyModalLabel">隐私政策</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="关闭"></button>
            </div>
            <div class="modal-body">
                <h4>XSS平台隐私政策</h4>
                <p>本隐私政策说明了我们如何收集、使用和保护您的个人信息。</p>
                
                <h5>1. 信息收集</h5>
                <p>我们收集的信息包括：</p>
                <ul>
                    <li>注册信息（用户名、邮箱、密码）</li>
                    <li>使用记录和日志</li>
                    <li>您通过平台收集的数据</li>
                </ul>
                
                <h5>2. 信息使用</h5>
                <p>我们使用收集的信息：</p>
                <ul>
                    <li>提供和维护服务</li>
                    <li>改进和优化平台</li>
                    <li>发送通知和更新</li>
                </ul>
                
                <h5>3. 信息保护</h5>
                <p>我们采取合理措施保护您的信息安全，但无法保证绝对安全。</p>
                
                <h5>4. 信息共享</h5>
                <p>除非法律要求或您授权，我们不会与第三方共享您的个人信息。</p>
                
                <h5>5. Cookie使用</h5>
                <p>我们使用Cookie来改善用户体验和平台功能。</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">关闭</button>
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
    
    // 密码强度检查
    const passwordInput = document.getElementById('password');
    const confirmPasswordInput = document.getElementById('confirm_password');
    
    if(passwordInput) {
        passwordInput.addEventListener('input', function() {
            const password = this.value;
            let strength = 0;
            
            // 检查长度
            if(password.length >= 8) strength += 1;
            
            // 检查是否包含数字
            if(/\d/.test(password)) strength += 1;
            
            // 检查是否包含小写字母
            if(/[a-z]/.test(password)) strength += 1;
            
            // 检查是否包含大写字母
            if(/[A-Z]/.test(password)) strength += 1;
            
            // 检查是否包含特殊字符
            if(/[^A-Za-z0-9]/.test(password)) strength += 1;
            
            // 显示密码强度
            let strengthText = '';
            let strengthClass = '';
            
            switch(strength) {
                case 0:
                case 1:
                    strengthText = '弱';
                    strengthClass = 'text-danger';
                    break;
                case 2:
                case 3:
                    strengthText = '中';
                    strengthClass = 'text-warning';
                    break;
                case 4:
                case 5:
                    strengthText = '强';
                    strengthClass = 'text-success';
                    break;
            }
            
            // 更新密码强度提示
            let strengthFeedback = document.getElementById('password-strength');
            if(!strengthFeedback) {
                strengthFeedback = document.createElement('div');
                strengthFeedback.id = 'password-strength';
                strengthFeedback.className = 'form-text mt-1';
                this.parentNode.parentNode.appendChild(strengthFeedback);
            }
            
            strengthFeedback.className = 'form-text mt-1 ' + strengthClass;
            strengthFeedback.textContent = '密码强度: ' + strengthText;
        });
    }
    
    // 密码匹配检查
    if(confirmPasswordInput && passwordInput) {
        confirmPasswordInput.addEventListener('input', function() {
            const password = passwordInput.value;
            const confirmPassword = this.value;
            
            let matchFeedback = document.getElementById('password-match');
            if(!matchFeedback) {
                matchFeedback = document.createElement('div');
                matchFeedback.id = 'password-match';
                matchFeedback.className = 'form-text mt-1';
                this.parentNode.parentNode.appendChild(matchFeedback);
            }
            
            if(confirmPassword === '') {
                matchFeedback.textContent = '';
            } else if(password === confirmPassword) {
                matchFeedback.className = 'form-text mt-1 text-success';
                matchFeedback.textContent = '密码匹配';
            } else {
                matchFeedback.className = 'form-text mt-1 text-danger';
                matchFeedback.textContent = '密码不匹配';
            }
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