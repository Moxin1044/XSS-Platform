<?php
// 页面标题
$pageTitle = '系统设置';

// 引入头部
require_once '../includes/admin-header.php';

// 获取所有设置
$settingModel = new Setting();
$settings = $settingModel->getAllSettings();

// 处理表单提交
$error = '';
$success = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    // 验证CSRF令牌
    if(!isset($_POST['csrf_token']) || !Session::validateCSRFToken($_POST['csrf_token'])) {
        $error = '安全验证失败，请重试';
    } else {
        // 获取表单数据
        $siteSettings = [
            'site_name' => Utils::sanitizeInput($_POST['site_name']),
            'site_url' => Utils::sanitizeInput($_POST['site_url']),
            'admin_email' => Utils::sanitizeInput($_POST['admin_email'])
        ];
        
        $featureSettings = [
            'captcha_enabled' => isset($_POST['captcha_enabled']) ? '1' : '0'
        ];
        
        // 更新设置
        $allSettings = array_merge($siteSettings, $featureSettings);
        $result = $settingModel->updateSettings($allSettings);
        
        if($result) {
            $success = '设置已成功保存';
            // 重新获取设置
            $settings = $settingModel->getAllSettings();
        } else {
            $error = '保存设置失败，请稍后再试';
        }
    }
}

// 生成CSRF令牌
$csrfToken = Session::getCSRFToken();
?>

<div class="card mb-4">
    <div class="card-header bg-primary bg-opacity-10">
        <h5 class="mb-0">
            <i class="bi bi-gear-fill me-2 text-primary"></i>系统设置
        </h5>
    </div>
    <div class="card-body">
        <?php if($error): ?>
            <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <div><?php echo $error; ?></div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="关闭"></button>
            </div>
        <?php endif; ?>
        
        <?php if($success): ?>
            <div class="alert alert-success alert-dismissible fade show d-flex align-items-center">
                <i class="bi bi-check-circle-fill me-2"></i>
                <div><?php echo $success; ?></div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="关闭"></button>
            </div>
        <?php endif; ?>
        
        <form method="post" action="settings.php" class="needs-validation" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
            
            <ul class="nav nav-tabs mb-4" id="settingsTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="site-tab" data-bs-toggle="tab" data-bs-target="#site" type="button" role="tab" aria-controls="site" aria-selected="true">
                        <i class="bi bi-globe me-2"></i>站点设置
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="features-tab" data-bs-toggle="tab" data-bs-target="#features" type="button" role="tab" aria-controls="features" aria-selected="false">
                        <i class="bi bi-toggles me-2"></i>功能设置
                    </button>
                </li>
            </ul>
            
            <div class="tab-content" id="settingsTabsContent">
                <!-- 站点设置 -->
                <div class="tab-pane fade show active" id="site" role="tabpanel" aria-labelledby="site-tab">
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-body">
                            <h5 class="card-title mb-4">
                                <i class="bi bi-globe2 me-2 text-primary"></i>基本信息
                            </h5>
                            
                            <div class="mb-3">
                                <label for="site_name" class="form-label">站点名称</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-tag"></i></span>
                                    <input type="text" class="form-control" id="site_name" name="site_name" value="<?php echo htmlspecialchars($settings['site_name'] ?? 'XSS平台'); ?>" required>
                                    <div class="invalid-feedback">请输入站点名称</div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="site_url" class="form-label">站点URL</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-link-45deg"></i></span>
                                    <input type="url" class="form-control" id="site_url" name="site_url" value="<?php echo htmlspecialchars($settings['site_url'] ?? ''); ?>" required>
                                    <div class="invalid-feedback">请输入有效的URL</div>
                                </div>
                                <div class="form-text">包含http://或https://的完整URL，末尾不要加斜杠</div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- 邮件设置已移除 -->
                
                <!-- 功能设置 -->
                <div class="tab-pane fade" id="features" role="tabpanel" aria-labelledby="features-tab">
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-body">
                            <h5 class="card-title mb-4">
                                <i class="bi bi-toggles2 me-2 text-primary"></i>功能开关
                            </h5>
                            
                            <div class="list-group">
                                <div class="list-group-item d-flex justify-content-between align-items-center p-3">
                                    <div>
                                        <h6 class="mb-1">验证码保护</h6>
                                        <p class="text-muted small mb-0">在登录、注册和找回密码页面显示验证码</p>
                                    </div>
                                    <div class="form-check form-switch">
                                        <input type="checkbox" class="form-check-input" id="captcha_enabled" name="captcha_enabled" <?php echo ($settings['captcha_enabled'] ?? '1') == '1' ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="captcha_enabled"></label>
                                    </div>
                                </div>
                                
                                <!-- 邮箱验证和邮件通知功能已移除 -->
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="d-flex justify-content-between mt-4">
                <button type="reset" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-counterclockwise me-2"></i>重置
                </button>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-2"></i>保存设置
                </button>
            </div>
        </form>
    </div>
</div>

<!-- 邮件相关JavaScript代码已移除 -->

<?php
// 引入底部
require_once '../includes/admin-footer.php';
?>