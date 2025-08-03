<?php
// 页面标题
$pageTitle = '域名过滤';

// 引入头部
require_once '../includes/admin-header.php';

// 获取域名列表
$db = new Database();
$db->query('SELECT * FROM domain_filters ORDER BY id DESC');
$domains = $db->resultSet();

// 处理表单提交
$error = '';
$success = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    // 验证CSRF令牌
    if(!isset($_POST['csrf_token']) || !Session::validateCSRFToken($_POST['csrf_token'])) {
        $error = '安全验证失败，请重试';
    } else {
        // 获取表单数据
        $domain = Utils::sanitizeInput($_POST['domain']);
        $action = Utils::sanitizeInput($_POST['action']);
        
        // 验证数据
        if(empty($domain)) {
            $error = '域名不能为空';
        } else if(!in_array($action, ['allow', 'block'])) {
            $error = '无效的操作类型';
        } else {
            // 检查域名是否已存在
            $db->query('SELECT id FROM domain_filters WHERE domain = :domain');
            $db->bind(':domain', $domain);
            $db->execute();
            
            if($db->rowCount() > 0) {
                $error = '该域名已存在于过滤列表中';
            } else {
                // 添加域名
                $is_blocked = ($action == 'block') ? 1 : 0;
                $db->query('INSERT INTO domain_filters (domain, is_blocked) VALUES (:domain, :is_blocked)');
                $db->bind(':domain', $domain);
                $db->bind(':is_blocked', $is_blocked);
                
                if($db->execute()) {
                    $success = '域名已成功添加到过滤列表';
                    // 重新获取域名列表
                    $db->query('SELECT * FROM domain_filters ORDER BY id DESC');
                    $domains = $db->resultSet();
                } else {
                    $error = '添加域名失败，请稍后再试';
                }
            }
        }
    }
}

// 生成CSRF令牌
$csrfToken = Session::getCSRFToken();
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h2><i class="fas fa-globe me-2"></i>域名过滤</h2>
        <p>管理允许或阻止的域名，控制XSS记录的来源</p>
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
    <div class="col-md-5 mb-4">
        <div class="glass-card h-100">
            <h3 class="card-title"><i class="fas fa-plus-circle me-2"></i>添加域名</h3>
            
            <form method="post" action="domains.php" class="needs-validation" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                
                <div class="mb-3">
                    <label for="domain" class="form-label">域名 <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="domain" name="domain" placeholder="example.com" required>
                    <div class="invalid-feedback">请输入域名</div>
                    <div class="form-text">输入不带http://或https://的域名，例如：example.com</div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">操作类型 <span class="text-danger">*</span></label>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="action" id="action_allow" value="allow" checked>
                        <label class="form-check-label" for="action_allow">
                            <i class="fas fa-check-circle text-success me-1"></i>允许 - 只接受来自此域名的记录
                        </label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="action" id="action_block" value="block">
                        <label class="form-check-label" for="action_block">
                            <i class="fas fa-ban text-danger me-1"></i>阻止 - 拒绝来自此域名的记录
                        </label>
                    </div>
                </div>
                
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>添加域名
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <div class="col-md-7 mb-4">
        <div class="glass-card h-100">
            <h3 class="card-title"><i class="fas fa-list me-2"></i>域名列表</h3>
            
            <?php if(empty($domains)): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>暂无域名过滤规则
                </div>
                <p>当没有设置任何域名过滤规则时，系统将接受所有域名的XSS记录。</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>域名</th>
                                <th>操作类型</th>
                                <th>添加时间</th>
                                <th>操作</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($domains as $domain): ?>
                                <tr>
                                    <td><?php echo $domain['id']; ?></td>
                                    <td><?php echo htmlspecialchars($domain['domain']); ?></td>
                                    <td>
                                        <?php if($domain['is_blocked'] == 0): ?>
                                            <span class="badge bg-success">允许</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">阻止</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo Utils::formatDateTime($domain['created_at']); ?></td>
                                    <td>
                                        <a href="domain-delete.php?id=<?php echo $domain['id']; ?>" class="btn btn-sm btn-outline-danger confirm-action" data-confirm-message="确定要删除此域名过滤规则吗？">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="alert alert-info mt-3">
                    <i class="fas fa-info-circle me-2"></i>域名过滤规则说明：
                    <ul class="mb-0">
                        <li>当存在"允许"规则时，系统只接受来自允许域名的XSS记录，其他域名的记录将被拒绝。</li>
                        <li>当不存在"允许"规则，只有"阻止"规则时，系统将接受除阻止域名外的所有域名的XSS记录。</li>
                        <li>当同时存在"允许"和"阻止"规则时，"允许"规则优先级更高。</li>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
// 引入底部
require_once '../includes/admin-footer.php';
?>