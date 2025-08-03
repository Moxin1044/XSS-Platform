<?php
// 页面标题
$pageTitle = '项目详情';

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

// 获取项目统计信息
$stats = $projectModel->getProjectStats($projectId);

// 处理分页
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

// 获取XSS记录
$xssRecordModel = new XssRecord();
$records = $xssRecordModel->getProjectRecords($projectId, $perPage, $offset);
$totalRecords = $xssRecordModel->getProjectRecordCount($projectId);

// 计算总页数
$totalPages = ceil($totalRecords / $perPage);

// 获取站点URL
$settingModel = new Setting();
$siteUrl = $settingModel->getSetting('site_url');
if(!$siteUrl) {
    $siteUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]";
}

// 构建JS路径
$jsUrl = $siteUrl . $project['js_path'];

// 生成CSRF令牌
$csrfToken = Session::getCSRFToken();
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h2><i class="fas fa-project-diagram me-2"></i><?php echo htmlspecialchars($project['name']); ?></h2>
        <?php if(!empty($project['description'])): ?>
            <p class="text-muted"><?php echo htmlspecialchars($project['description']); ?></p>
        <?php endif; ?>
    </div>
    <div class="col-md-4 text-end">
        <a href="projects.php" class="btn btn-outline-primary me-2">
            <i class="fas fa-arrow-left"></i> 返回
        </a>
        <a href="project-edit.php?id=<?php echo $projectId; ?>" class="btn btn-outline-primary me-2">
            <i class="fas fa-edit"></i> 编辑
        </a>
        <a href="project-delete.php?id=<?php echo $projectId; ?>" class="btn btn-outline-danger confirm-delete">
            <i class="fas fa-trash"></i> 删除
        </a>
    </div>
</div>

<?php if(isset($_GET['created'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fas fa-check-circle me-2"></i>项目创建成功！现在您可以使用下面的JS链接开始收集数据。
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if(isset($_GET['updated'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fas fa-check-circle me-2"></i>项目更新成功！
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-md-6 mb-4">
        <div class="glass-card h-100">
            <h3 class="card-title"><i class="fas fa-code me-2"></i>JS脚本链接</h3>
            <p>将以下脚本标签添加到目标网站的HTML中：</p>
            
            <div class="bg-light p-3 rounded mb-3">
                <code>&lt;script src="<?php echo htmlspecialchars($jsUrl); ?>"&gt;&lt;/script&gt;</code>
                <button class="btn btn-sm btn-outline-primary float-end copy-to-clipboard" data-clipboard-text="<script src=&quot;<?php echo $jsUrl; ?>&quot;></script>">
                    <i class="fas fa-copy"></i> 复制
                </button>
            </div>
            
            <p>或者直接访问JS文件：</p>
            
            <div class="input-group mb-3">
                <input type="text" class="form-control" value="<?php echo htmlspecialchars($jsUrl); ?>" readonly>
                <button class="btn btn-outline-primary copy-to-clipboard" data-clipboard-text="<?php echo $jsUrl; ?>">
                    <i class="fas fa-copy"></i> 复制
                </button>
            </div>
            
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-2"></i>当目标网站加载此脚本时，将自动收集访问者信息并发送到XSS平台。
            </div>
        </div>
    </div>
    
    <div class="col-md-6 mb-4">
        <div class="glass-card h-100">
            <h3 class="card-title"><i class="fas fa-chart-pie me-2"></i>项目统计</h3>
            
            <div class="row mb-3">
                <div class="col-12">
                    <ul class="list-group">
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span><i class="fas fa-chart-line me-2"></i>总记录数</span>
                            <span class="badge bg-primary rounded-pill"><?php echo $stats['total_records']; ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span><i class="fas fa-globe me-2"></i>独立IP数</span>
                            <span class="badge bg-info rounded-pill"><?php echo $stats['unique_ips']; ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span><i class="fas fa-bell me-2"></i>未读记录</span>
                            <span class="badge bg-warning text-dark rounded-pill"><?php echo $stats['unread']; ?></span>
                        </li>
                    </ul>
                </div>
            </div>
            
            <div class="mt-3">
                <p><strong>创建时间：</strong> <?php echo Utils::formatDateTime($project['created_at']); ?></p>
                <p><strong>最后记录：</strong> <?php echo $stats['last_record'] ? Utils::formatDateTime($stats['last_record']) : '暂无记录'; ?></p>
            </div>
            
            <?php if($stats['unread'] > 0): ?>
                <div class="d-grid gap-2 mt-3">
                    <button id="markAllAsRead" class="btn btn-outline-primary" data-project-id="<?php echo $projectId; ?>" data-csrf-token="<?php echo $csrfToken; ?>">
                        <i class="fas fa-check-double me-2"></i>标记所有记录为已读
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="glass-card">
    <h3 class="card-title"><i class="fas fa-list me-2"></i>XSS记录</h3>
    
    <?php if(empty($records)): ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle me-2"></i>暂无XSS记录
        </div>
        <p>当目标网站加载您的JS脚本时，这里将显示收集到的记录。</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>IP地址</th>
                        <th>URL</th>
                        <th>时间</th>
                        <th>状态</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($records as $record): ?>
                        <tr class="<?php echo $record['is_read'] ? '' : 'table-warning'; ?>">
                            <td><?php echo $record['id']; ?></td>
                            <td><?php echo htmlspecialchars($record['ip']); ?></td>
                            <td><?php echo Utils::truncateText(htmlspecialchars($record['url']), 50); ?></td>
                            <td><?php echo Utils::timeAgo($record['created_at']); ?></td>
                            <td>
                                <?php if($record['is_read']): ?>
                                    <span class="badge bg-success">已读</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark">未读</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-outline-primary view-record" data-record-id="<?php echo $record['id']; ?>">
                                    <i class="fas fa-eye"></i> 查看
                                </button>
                                <?php if(!$record['is_read']): ?>
                                    <button class="btn btn-sm btn-outline-success mark-as-read" data-record-id="<?php echo $record['id']; ?>">
                                        <i class="fas fa-check"></i> 标为已读
                                    </button>
                                <?php endif; ?>
                                <a href="record-delete.php?id=<?php echo $record['id']; ?>&project_id=<?php echo $projectId; ?>" class="btn btn-sm btn-outline-danger confirm-delete">
                                    <i class="fas fa-trash"></i> 删除
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <?php if($totalPages > 1): ?>
            <div class="d-flex justify-content-center mt-4">
                <?php echo Utils::generatePagination($page, $totalPages, 'project-view.php?id=' . $projectId . '&page=%d'); ?>
            </div>
        <?php endif; ?>
        
        <div class="d-grid gap-2 mt-3">
            <a href="records-export.php?project_id=<?php echo $projectId; ?>" class="btn btn-outline-primary">
                <i class="fas fa-download me-2"></i>导出所有记录
            </a>
            <a href="records-delete-all.php?project_id=<?php echo $projectId; ?>" class="btn btn-outline-danger confirm-delete">
                <i class="fas fa-trash-alt me-2"></i>删除所有记录
            </a>
        </div>
    <?php endif; ?>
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


<script>
document.addEventListener('DOMContentLoaded', function() {
    // 查看记录详情
    $('.view-record').on('click', function() {
        var recordId = $(this).data('record-id');
        fetchRecordDetails(recordId);
    });
    
    // 标记所有记录为已读
    $('#markAllAsRead').on('click', function() {
        var projectId = $(this).data('project-id');
        var csrfToken = $(this).data('csrf-token');
        
        $.ajax({
            url: 'ajax/mark_all_read.php',
            type: 'POST',
            data: {
                project_id: projectId,
                csrf_token: csrfToken
            },
            dataType: 'json',
            success: function(response) {
                if(response.success) {
                    // 刷新页面
                    location.reload();
                } else {
                    alert('标记失败: ' + response.message);
                }
            },
            error: function() {
                alert('标记时发生错误');
            }
        });
    });
    
    // 模态框中的标记为已读按钮
    $('#modalMarkAsRead').on('click', function() {
        var recordId = $(this).data('record-id');
        
        $.ajax({
            url: 'ajax/mark_read.php',
            type: 'POST',
            data: {
                id: recordId,
                csrf_token: '<?php echo $csrfToken; ?>'
            },
            dataType: 'json',
            success: function(response) {
                if(response.success) {
                    // 关闭模态框并刷新页面
                    $('#recordModal').modal('hide');
                    location.reload();
                } else {
                    alert('标记失败: ' + response.message);
                }
            },
            error: function() {
                alert('标记时发生错误');
            }
        });
    });
    
    // 单独标记为已读按钮
    $('.mark-as-read').on('click', function(e) {
        e.stopPropagation();
        var recordId = $(this).data('record-id');
        
        $.ajax({
            url: 'ajax/mark_read.php',
            type: 'POST',
            data: {
                id: recordId,
                csrf_token: '<?php echo $csrfToken; ?>'
            },
            dataType: 'json',
            success: function(response) {
                if(response.success) {
                    // 刷新页面
                    location.reload();
                } else {
                    alert('标记失败: ' + response.message);
                }
            },
            error: function() {
                alert('标记时发生错误');
            }
        });
    });
    
    // 获取记录详情
    function fetchRecordDetails(recordId) {
        console.log('获取记录详情，ID:', recordId);
        
        fetch('ajax/get_record.php?id=' + recordId, {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => {
            console.log('响应状态:', response.status);
            if (!response.ok) {
                throw new Error('网络响应错误，状态码: ' + response.status);
            }
            return response.json();
        })
        .then(data => {
            console.log('获取到的数据:', data);
            
            if(data.success) {
                const record = data.record;
                
                try {
                    // 设置标记为已读按钮的记录ID
                    $('#modalMarkAsRead').attr('data-record-id', recordId);
                    
                    // 基本信息
                    $('#recordIp').text(record.ip || 'N/A');
                    $('#recordTime').text(record.created_at || 'N/A');
                    $('#recordProject').text(record.project_name || 'N/A');
                    $('#recordStatus').html(record.is_read ? 
                        '<span class="badge bg-success">已读</span>' : 
                        '<span class="badge bg-warning text-dark">未读</span>');
                    $('#recordUrl').text(record.url || 'N/A');
                    $('#recordReferer').text(record.referer || 'N/A');
                    $('#recordUserAgent').text(record.user_agent || 'N/A');
                    
                    // 解析UA
                    let browser = 'Unknown';
                    let os = 'Unknown';
                    const ua = record.user_agent || '';
                    
                    if(ua.includes('Chrome')) browser = 'Chrome';
                    else if(ua.includes('Firefox')) browser = 'Firefox';
                    else if(ua.includes('Safari')) browser = 'Safari';
                    else if(ua.includes('Edge')) browser = 'Edge';
                    else if(ua.includes('MSIE') || ua.includes('Trident')) browser = 'Internet Explorer';
                    
                    if(ua.includes('Windows')) os = 'Windows';
                    else if(ua.includes('Mac OS')) os = 'macOS';
                    else if(ua.includes('Linux')) os = 'Linux';
                    else if(ua.includes('Android')) os = 'Android';
                    else if(ua.includes('iPhone') || ua.includes('iPad')) os = 'iOS';
                    
                    $('#recordBrowser').text(browser);
                    $('#recordOS').text(os);
                    $('#recordScreenSize').text(record.screen_size || 'N/A');
                    $('#recordLanguage').text(record.language || 'N/A');
                    
                    // Cookies - 直接显示原始内容
                    if(record.cookies && record.cookies.trim() !== '') {
                        $('#recordCookies').html(`<tr>
                            <td colspan="2">
                                <pre class="mb-0" style="white-space: pre-wrap; word-break: break-all;">${escapeHtml(record.cookies)}</pre>
                            </td>
                        </tr>`);
                    } else {
                        $('#recordCookies').html('<tr><td colspan="2" class="text-center">无Cookie数据</td></tr>');
                    }
                    
                    // DOM
                    $('#recordDom').text(record.dom || '');
                    $('#recordDomPreview').text((record.dom || '').substring(0, 500) + 
                        ((record.dom || '').length > 500 ? '...(内容过长，请下载完整数据)' : ''));
                    
                    // Local Storage
                    try {
                        $('#recordLocalStorage').attr('data-raw', record.local_storage || '{}');
                    } catch(e) {
                        console.error('Local Storage数据解析错误:', e);
                    }
                    
                    // Session Storage
                    try {
                        $('#recordSessionStorage').attr('data-raw', record.session_storage || '{}');
                    } catch(e) {
                        console.error('Session Storage数据解析错误:', e);
                    }
                    
                    // 表单数据
                    let formHtml = '';
                    try {
                        const forms = JSON.parse(record.form_data || '[]');
                        
                        if(forms.length > 0) {
                            for(const form of forms) {
                                const formId = form.id || form.name || '未命名表单';
                                
                                for(const [field, value] of Object.entries(form.fields || {})) {
                                    formHtml += `<tr>
                                        <td>${escapeHtml(formId)}</td>
                                        <td>${escapeHtml(field)}</td>
                                        <td>${escapeHtml(value)}</td>
                                    </tr>`;
                                }
                            }
                        } else {
                            formHtml = '<tr><td colspan="3" class="text-center">无表单数据</td></tr>';
                        }
                    } catch(e) {
                        formHtml = '<tr><td colspan="3" class="text-center">表单数据解析错误</td></tr>';
                    }
                    $('#recordFormData').html(formHtml);
                    
                    // 显示模态框
                    const bsModal = new bootstrap.Modal(document.getElementById('recordModal'));
                    bsModal.show();
                    
                    // 设置下载按钮事件
                    $('#downloadDomBtn').off('click').on('click', function() {
                        downloadData('dom_content.html', record.dom || '');
                    });
                    
                    $('#downloadLocalStorageBtn').off('click').on('click', function() {
                        downloadData('local_storage.json', record.local_storage || '{}');
                    });
                    
                    $('#downloadSessionStorageBtn').off('click').on('click', function() {
                        downloadData('session_storage.json', record.session_storage || '{}');
                    });
                    
                } catch(e) {
                    console.error('模态框数据填充出错:', e);
                    alert('加载记录详情出错，请稍后再试');
                }
            } else {
                alert('获取记录详情失败: ' + (data.message || '未知错误'));
            }
        })
        .catch(error => {
            console.error('获取记录详情出错:', error);
            alert('获取记录详情出错，请稍后再试');
        });
    }
    
    // 下载数据
    function downloadData(filename, content) {
        const blob = new Blob([content], { type: 'text/plain' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
    }
    
    // HTML转义函数
    function escapeHtml(unsafe) {
        if(unsafe === null || unsafe === undefined) return '';
        return String(unsafe)
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }
});
</script>


<?php
// 引入底部
require_once 'includes/footer.php';
?>