<?php
// 页面标题
$pageTitle = '用户详情';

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

// 获取用户项目
$projectModel = new Project();
$projects = $projectModel->getUserProjects($userId, 5, 0);
$projectCount = $projectModel->getUserProjectCount($userId);

// 获取用户XSS记录
$db = new Database();
$db->query('SELECT COUNT(*) as count FROM xss_records r JOIN projects p ON r.project_id = p.id WHERE p.user_id = :user_id');
$db->bind(':user_id', $userId);
$recordCount = $db->single()['count'];

// 获取最近的XSS记录
$db->query('SELECT r.id, r.ip, r.url, r.created_at, p.name as project_name 
            FROM xss_records r 
            JOIN projects p ON r.project_id = p.id 
            WHERE p.user_id = :user_id 
            ORDER BY r.created_at DESC LIMIT 5');
$db->bind(':user_id', $userId);
$recentRecords = $db->resultSet();
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h2><i class="fas fa-user me-2"></i>用户详情</h2>
    </div>
    <div class="col-md-4 text-end">
        <a href="users.php" class="btn btn-outline-primary me-2">
            <i class="fas fa-arrow-left"></i> 返回
        </a>
        <a href="user-edit.php?id=<?php echo $userId; ?>" class="btn btn-outline-primary">
            <i class="fas fa-edit"></i> 编辑
        </a>
    </div>
</div>

<div class="row">
    <div class="col-md-6 mb-4">
        <div class="glass-card h-100">
            <h3 class="card-title"><i class="fas fa-id-card me-2"></i>基本信息</h3>
            
            <div class="mb-3">
                <label class="form-label">用户ID</label>
                <input type="text" class="form-control" value="<?php echo $user['id']; ?>" readonly>
            </div>
            
            <div class="mb-3">
                <label class="form-label">用户名</label>
                <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['username']); ?>" readonly>
            </div>
            
            <div class="mb-3">
                <label class="form-label">邮箱</label>
                <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" readonly>
            </div>
            
            <div class="mb-3">
                <label class="form-label">状态</label>
                <div>
                    <?php if($user['status'] == 'active'): ?>
                        <span class="badge bg-success">活跃</span>
                    <?php elseif($user['status'] == 'inactive'): ?>
                        <span class="badge bg-warning text-dark">未激活</span>
                    <?php else: ?>
                        <span class="badge bg-danger">已禁用</span>
                    <?php endif; ?>
                    
                    <?php if($user['is_admin']): ?>
                        <span class="badge bg-primary">管理员</span>
                    <?php else: ?>
                        <span class="badge bg-secondary">普通用户</span>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="mb-3">
                <label class="form-label">注册时间</label>
                <input type="text" class="form-control" value="<?php echo Utils::formatDateTime($user['created_at']); ?>" readonly>
            </div>
            
            <div class="mb-3">
                <label class="form-label">上次登录</label>
                <input type="text" class="form-control" value="<?php echo $user['last_login'] ? Utils::formatDateTime($user['last_login']) : '从未登录'; ?>" readonly>
            </div>
            
            <?php if($user['id'] != Session::getUserId()): ?>
                <div class="d-grid gap-2">
                    <?php if($user['status'] != 'banned'): ?>
                        <a href="user-ban.php?id=<?php echo $user['id']; ?>" class="btn btn-danger confirm-action" data-confirm-message="确定要禁用此用户吗？">
                            <i class="fas fa-ban me-2"></i>禁用用户
                        </a>
                    <?php else: ?>
                        <a href="user-unban.php?id=<?php echo $user['id']; ?>" class="btn btn-success confirm-action" data-confirm-message="确定要解除此用户的禁用状态吗？">
                            <i class="fas fa-check me-2"></i>解除禁用
                        </a>
                    <?php endif; ?>
                    
                    <?php if(!$user['is_admin']): ?>
                        <a href="user-make-admin.php?id=<?php echo $user['id']; ?>" class="btn btn-primary confirm-action" data-confirm-message="确定要将此用户设为管理员吗？">
                            <i class="fas fa-user-shield me-2"></i>设为管理员
                        </a>
                    <?php else: ?>
                        <a href="user-remove-admin.php?id=<?php echo $user['id']; ?>" class="btn btn-warning confirm-action" data-confirm-message="确定要移除此用户的管理员权限吗？">
                            <i class="fas fa-user me-2"></i>移除管理员权限
                        </a>
                    <?php endif; ?>
                    
                    <a href="user-delete.php?id=<?php echo $user['id']; ?>" class="btn btn-outline-danger confirm-action" data-confirm-message="确定要删除此用户吗？此操作无法撤销，用户的所有项目和记录都将被删除。">
                        <i class="fas fa-trash me-2"></i>删除用户
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="col-md-6 mb-4">
        <div class="glass-card h-100">
            <h3 class="card-title"><i class="fas fa-chart-pie me-2"></i>用户统计</h3>
            
            <div class="row text-center">
                <div class="col-md-6 mb-3">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-project-diagram"></i>
                        </div>
                        <div class="stat-value"><?php echo $projectCount; ?></div>
                        <div class="stat-label">项目总数</div>
                    </div>
                </div>
                
                <div class="col-md-6 mb-3">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <div class="stat-value"><?php echo $recordCount; ?></div>
                        <div class="stat-label">记录总数</div>
                    </div>
                </div>
            </div>
            
            <div class="mt-3">
                <h4>最近项目</h4>
                <?php if(empty($projects)): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>该用户暂无项目
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>项目名称</th>
                                    <th>创建时间</th>
                                    <th>操作</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($projects as $project): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($project['name']); ?></td>
                                        <td><?php echo Utils::formatDateTime($project['created_at'], 'Y-m-d'); ?></td>
                                        <td>
                                            <a href="project-view.php?id=<?php echo $project['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <?php if($projectCount > 5): ?>
                        <div class="text-center mt-3">
                            <a href="projects.php?user_id=<?php echo $userId; ?>" class="btn btn-outline-primary">
                                <i class="fas fa-list me-2"></i>查看所有项目
                            </a>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
            
            <div class="mt-4">
                <h4>最近记录</h4>
                <?php if(empty($recentRecords)): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>该用户暂无XSS记录
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>项目</th>
                                    <th>IP地址</th>
                                    <th>时间</th>
                                    <th>操作</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($recentRecords as $record): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($record['project_name']); ?></td>
                                        <td><?php echo htmlspecialchars($record['ip']); ?></td>
                                        <td><?php echo Utils::timeAgo($record['created_at']); ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-primary view-record" data-record-id="<?php echo $record['id']; ?>">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <?php if($recordCount > 5): ?>
                        <div class="text-center mt-3">
                            <a href="records.php?user_id=<?php echo $userId; ?>" class="btn btn-outline-primary">
                                <i class="fas fa-list me-2"></i>查看所有记录
                            </a>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- 记录详情模态框 -->
<div class="modal fade" id="recordModal" tabindex="-1" aria-labelledby="recordModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="recordModalLabel">
                    <i class="bi bi-file-earmark-text me-2"></i>记录详情
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="关闭"></button>
            </div>
            <div class="modal-body">
                <ul class="nav nav-tabs mb-3" id="recordTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="basic-tab" data-bs-toggle="tab" data-bs-target="#basic-tab-pane" type="button" role="tab" aria-controls="basic-tab-pane" aria-selected="true">
                            <i class="bi bi-info-circle me-1"></i>基本信息
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="cookies-tab" data-bs-toggle="tab" data-bs-target="#cookies-tab-pane" type="button" role="tab" aria-controls="cookies-tab-pane" aria-selected="false">
                            <i class="bi bi-cookie me-1"></i>Cookies
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="storage-tab" data-bs-toggle="tab" data-bs-target="#storage-tab-pane" type="button" role="tab" aria-controls="storage-tab-pane" aria-selected="false">
                            <i class="bi bi-database me-1"></i>存储
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="dom-tab" data-bs-toggle="tab" data-bs-target="#dom-tab-pane" type="button" role="tab" aria-controls="dom-tab-pane" aria-selected="false">
                            <i class="bi bi-code me-1"></i>DOM
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="form-tab" data-bs-toggle="tab" data-bs-target="#form-tab-pane" type="button" role="tab" aria-controls="form-tab-pane" aria-selected="false">
                            <i class="bi bi-input-cursor-text me-1"></i>表单数据
                        </button>
                    </li>
                </ul>
                
                <div class="tab-content" id="recordTabsContent">
                    <!-- 基本信息 -->
                    <div class="tab-pane fade show active" id="basic-tab-pane" role="tabpanel" aria-labelledby="basic-tab" tabindex="0">
                        <div class="card mb-3">
                            <div class="card-header bg-light">
                                <i class="bi bi-globe me-2"></i>请求信息
                            </div>
                            <div class="card-body">
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <div class="mb-2">
                                            <strong>IP地址：</strong>
                                            <span id="recordIp" class="badge bg-secondary"></span>
                                        </div>
                                        <div>
                                            <strong>时间：</strong>
                                            <span id="recordTime"></span>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-2">
                                            <strong>项目：</strong>
                                            <span id="recordProject"></span>
                                        </div>
                                        <div>
                                            <strong>状态：</strong>
                                            <span id="recordStatus"></span>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <strong>URL：</strong>
                                    <div id="recordUrl" class="text-break border rounded p-2 bg-light" style="max-height: 100px; overflow-y: auto;"></div>
                                </div>
                                
                                <div class="mb-3">
                                    <strong>来源：</strong>
                                    <div id="recordReferer" class="text-break border rounded p-2 bg-light" style="max-height: 100px; overflow-y: auto;"></div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="card">
                            <div class="card-header bg-light">
                                <i class="bi bi-laptop me-2"></i>客户端信息
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <strong>User Agent：</strong>
                                    <div id="recordUserAgent" class="text-break border rounded p-2 bg-light" style="max-height: 100px; overflow-y: auto;"></div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <strong>浏览器：</strong>
                                        <span id="recordBrowser"></span>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <strong>操作系统：</strong>
                                        <span id="recordOS"></span>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <strong>屏幕分辨率：</strong>
                                        <span id="recordScreenSize"></span>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <strong>语言：</strong>
                                        <span id="recordLanguage"></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Cookies -->
                    <div class="tab-pane fade" id="cookies-tab-pane" role="tabpanel" aria-labelledby="cookies-tab" tabindex="0">
                        <div class="alert alert-info d-flex align-items-center mb-3">
                            <i class="bi bi-info-circle-fill me-2"></i>
                            <div>显示从目标网站收集的Cookie信息</div>
                        </div>
                        
                        <div id="cookiesSection">
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th>名称</th>
                                            <th>值</th>
                                        </tr>
                                    </thead>
                                    <tbody id="recordCookies">
                                        <tr>
                                            <td colspan="2" class="text-center">加载中...</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    
                    <!-- 存储 -->
                    <div class="tab-pane fade" id="storage-tab-pane" role="tabpanel" aria-labelledby="storage-tab" tabindex="0">
                        <ul class="nav nav-pills mb-3" id="storageSubTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" id="localStorage-subtab" data-bs-toggle="pill" data-bs-target="#localStorage-content" type="button" role="tab" aria-controls="localStorage-content" aria-selected="true">Local Storage</button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="sessionStorage-subtab" data-bs-toggle="pill" data-bs-target="#sessionStorage-content" type="button" role="tab" aria-controls="sessionStorage-content" aria-selected="false">Session Storage</button>
                            </li>
                        </ul>
                        
                        <div class="tab-content" id="storageSubTabsContent">
                            <div class="tab-pane fade show active" id="localStorage-content" role="tabpanel" aria-labelledby="localStorage-subtab" tabindex="0">
                                <div class="text-center py-4">
                                    <div class="alert alert-info d-flex align-items-center mb-4">
                                        <i class="bi bi-info-circle-fill me-2"></i>
                                        <div>Local Storage数据可能较大，为避免浏览器卡顿，请直接下载查看</div>
                                    </div>
                                    <img src="public/assets/img/storage-icon.svg" alt="存储数据" class="mb-3" style="max-width: 100px; opacity: 0.7;">
                                    <p class="text-muted mb-4">Local Storage数据已准备好，点击下方按钮下载</p>
                                    <button type="button" class="btn btn-primary" id="downloadLocalStorageBtn">
                                        <i class="bi bi-download me-2"></i> 下载Local Storage数据
                                    </button>
                                </div>
                                <div id="recordLocalStorage" class="d-none" data-raw="{}"></div>
                            </div>
                            
                            <div class="tab-pane fade" id="sessionStorage-content" role="tabpanel" aria-labelledby="sessionStorage-subtab" tabindex="0">
                                <div class="text-center py-4">
                                    <div class="alert alert-info d-flex align-items-center mb-4">
                                        <i class="bi bi-info-circle-fill me-2"></i>
                                        <div>Session Storage数据可能较大，为避免浏览器卡顿，请直接下载查看</div>
                                    </div>
                                    <img src="public/assets/img/storage-icon.svg" alt="存储数据" class="mb-3" style="max-width: 100px; opacity: 0.7;">
                                    <p class="text-muted mb-4">Session Storage数据已准备好，点击下方按钮下载</p>
                                    <button type="button" class="btn btn-primary" id="downloadSessionStorageBtn">
                                        <i class="bi bi-download me-2"></i> 下载Session Storage数据
                                    </button>
                                </div>
                                <div id="recordSessionStorage" class="d-none" data-raw="{}"></div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- DOM -->
                    <div class="tab-pane fade" id="dom-tab-pane" role="tabpanel" aria-labelledby="dom-tab" tabindex="0">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="alert alert-warning d-flex align-items-center mb-0 flex-grow-1 me-2">
                                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                                <div>DOM内容通常较大，为避免XSS风险，请使用下载按钮查看完整内容</div>
                            </div>
                            <button type="button" class="btn btn-sm btn-primary" id="downloadDomBtn">
                                <i class="bi bi-download me-1"></i> 下载DOM数据
                            </button>
                        </div>
                        
                        <div class="border rounded p-3 bg-light">
                            <pre id="recordDomPreview" style="max-height: 300px; overflow-y: auto;">加载中...</pre>
                        </div>
                        <div id="recordDom" class="d-none"></div>
                    </div>
                    
                    <!-- 表单数据 -->
                    <div class="tab-pane fade" id="form-tab-pane" role="tabpanel" aria-labelledby="form-tab" tabindex="0">
                        <div class="alert alert-info d-flex align-items-center mb-3">
                            <i class="bi bi-info-circle-fill me-2"></i>
                            <div>显示从目标网站收集的表单数据</div>
                        </div>
                        
                        <div id="formDataSection">
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th>表单ID/名称</th>
                                            <th>字段</th>
                                            <th>值</th>
                                        </tr>
                                    </thead>
                                    <tbody id="recordFormData">
                                        <tr>
                                            <td colspan="3" class="text-center">加载中...</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle me-1"></i>关闭
                </button>
                <button type="button" class="btn btn-success" id="modalMarkAsRead" data-record-id="">
                    <i class="bi bi-check-circle me-1"></i>标记为已读
                </button>
            </div>
        </div>
    </div>
</div>


<?php
// 引入底部
require_once '../includes/admin-footer.php';
?>