<?php
// 页面标题
$pageTitle = '管理后台';

// 引入头部
require_once '../includes/admin-header.php';

// 获取统计数据
$userModel = new User();
$projectModel = new Project();
$settingModel = new Setting();

$userCount = $userModel->getUserCount();

$db = new Database();
$db->query('SELECT COUNT(*) as count FROM projects');
$projectCount = $db->single()['count'];

$db->query('SELECT COUNT(*) as count FROM xss_records');
$recordCount = $db->single()['count'];



$db->query('SELECT COUNT(*) as count FROM users WHERE status = "banned"');
$bannedCount = $db->single()['count'];

// 获取最近注册的用户
$db->query('SELECT id, username, email, created_at FROM users ORDER BY created_at DESC LIMIT 5');
$recentUsers = $db->resultSet();

// 获取最近的XSS记录
$db->query('SELECT r.id, r.ip, r.url, r.created_at, p.name as project_name, u.username 
            FROM xss_records r 
            JOIN projects p ON r.project_id = p.id 
            JOIN users u ON p.user_id = u.id 
            ORDER BY r.created_at DESC LIMIT 5');
$recentRecords = $db->resultSet();
?>

<div class="card mb-4">
    <div class="card-body">
        <div class="d-flex align-items-center mb-3">
            <div class="avatar-lg bg-primary bg-opacity-10 rounded-circle p-3 me-3">
                <i class="bi bi-person-check fs-2 text-primary"></i>
            </div>
            <div>
                <h4 class="mb-1">欢迎回来，<?php echo htmlspecialchars($_SESSION['user_username'] ?? '管理员'); ?></h4>
                <p class="text-muted mb-0">
                    <i class="bi bi-clock me-1"></i>
                    <?php echo date('Y年m月d日 H:i'); ?> | 
                    <span class="badge bg-success">管理员</span>
                </p>
            </div>
        </div>
        <p class="mb-0">欢迎来到XSS平台管理后台，您可以在这里管理用户、项目和系统设置。</p>
    </div>
</div>

<div class="stats-row">
    <div class="stat-card">
        <div class="stat-icon bg-primary">
            <i class="bi bi-people"></i>
        </div>
        <div class="stat-info">
            <div class="stat-value"><?php echo $userCount; ?></div>
            <div class="stat-label">用户总数</div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon bg-success">
            <i class="bi bi-diagram-3"></i>
        </div>
        <div class="stat-info">
            <div class="stat-value"><?php echo $projectCount; ?></div>
            <div class="stat-label">项目总数</div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon bg-warning">
            <i class="bi bi-bar-chart"></i>
        </div>
        <div class="stat-info">
            <div class="stat-value"><?php echo $recordCount; ?></div>
            <div class="stat-label">记录总数</div>
        </div>
    </div>
    

</div>

<!-- 系统状态图表已移除 -->

<div class="row">
    <div class="col-md-6 mb-4">
        <div class="card h-100">
            <div class="card-header">
                <h5><i class="bi bi-people me-2"></i>最近注册用户</h5>
                <a href="users.php" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-list"></i> 查看全部
                </a>
            </div>
            <div class="card-body p-0">
                <?php if(empty($recentUsers)): ?>
                    <div class="alert alert-info m-3">
                        <i class="bi bi-info-circle me-2"></i>暂无用户注册
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>用户名</th>
                                    <th>邮箱</th>
                                    <th>注册时间</th>
                                    <th>操作</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($recentUsers as $user): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avatar-sm bg-light rounded-circle p-2 me-2">
                                                    <i class="bi bi-person text-primary"></i>
                                                </div>
                                                <?php echo htmlspecialchars($user['username']); ?>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                                        <td><?php echo Utils::formatDateTime($user['created_at'], 'Y-m-d'); ?></td>
                                        <td>
                                            <a href="user-view.php?id=<?php echo $user['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-6 mb-4">
        <div class="card h-100">
            <div class="card-header">
                <h5><i class="bi bi-bar-chart me-2"></i>最近XSS记录</h5>
                <a href="records.php" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-list"></i> 查看全部
                </a>
            </div>
            <div class="card-body p-0">
                <?php if(empty($recentRecords)): ?>
                    <div class="alert alert-info m-3">
                        <i class="bi bi-info-circle me-2"></i>暂无XSS记录
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>项目</th>
                                    <th>用户</th>
                                    <th>IP地址</th>
                                    <th>时间</th>
                                    <th>操作</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($recentRecords as $record): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($record['project_name']); ?></td>
                                        <td><?php echo htmlspecialchars($record['username']); ?></td>
                                        <td>
                                            <span class="badge bg-secondary"><?php echo htmlspecialchars($record['ip']); ?></span>
                                        </td>
                                        <td><?php echo Utils::timeAgo($record['created_at']); ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-primary view-record" data-record-id="<?php echo $record['id']; ?>">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- 快速操作卡片 -->
<div class="row">
    <div class="col-md-12 mb-4">
        <div class="card">
            <div class="card-header">
                <h5><i class="bi bi-lightning-charge me-2"></i>快速操作</h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3 col-sm-6">
                        <div class="d-grid">
                            <a href="users.php" class="btn btn-outline-primary p-3">
                                <i class="bi bi-people fs-3 d-block mb-2"></i>
                                用户管理
                            </a>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="d-grid">
                            <a href="projects.php" class="btn btn-outline-success p-3">
                                <i class="bi bi-diagram-3 fs-3 d-block mb-2"></i>
                                项目管理
                            </a>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="d-grid">
                            <a href="records.php" class="btn btn-outline-info p-3">
                                <i class="bi bi-bar-chart fs-3 d-block mb-2"></i>
                                记录管理
                            </a>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <div class="d-grid">
                            <a href="settings.php" class="btn btn-outline-secondary p-3">
                                <i class="bi bi-gear fs-3 d-block mb-2"></i>
                                系统设置
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 系统活动时间轴已移除 -->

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


<!-- 记录详情脚本 -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    
    // 记录详情查看功能
    const viewRecordButtons = document.querySelectorAll('.view-record');
    const recordModal = document.getElementById('recordModal');
    const modalMarkAsRead = document.getElementById('modalMarkAsRead');
    
    if(viewRecordButtons.length > 0) {
        viewRecordButtons.forEach(button => {
            button.addEventListener('click', function() {
                const recordId = this.getAttribute('data-record-id');
                fetchRecordDetails(recordId);
            });
        });
    }

    // 标记为已读
    if(modalMarkAsRead) {
        modalMarkAsRead.addEventListener('click', function() {
            const recordId = this.getAttribute('data-record-id');
            markAsRead(recordId);
        });
    }
    
    // 下载按钮
    const downloadDomBtn = document.getElementById('downloadDomBtn');
    const downloadLocalStorageBtn = document.getElementById('downloadLocalStorageBtn');
    const downloadSessionStorageBtn = document.getElementById('downloadSessionStorageBtn');
    
    if(downloadDomBtn) {
        downloadDomBtn.addEventListener('click', function() {
            try {
                const domContent = document.getElementById('recordDom').textContent;
                downloadData('dom_content.html', domContent);
            } catch(e) {
                console.error('下载DOM数据出错:', e);
                alert('下载DOM数据出错，请稍后再试');
            }
        });
    }
    
    if(downloadLocalStorageBtn) {
        downloadLocalStorageBtn.addEventListener('click', function() {
            try {
                const lsContent = document.getElementById('recordLocalStorage').getAttribute('data-raw') || '{}';
                downloadData('local_storage.json', lsContent);
            } catch(e) {
                console.error('下载Local Storage数据出错:', e);
                alert('下载Local Storage数据出错，请稍后再试');
            }
        });
    }
    
    if(downloadSessionStorageBtn) {
        downloadSessionStorageBtn.addEventListener('click', function() {
            try {
                const ssContent = document.getElementById('recordSessionStorage').getAttribute('data-raw') || '{}';
                downloadData('session_storage.json', ssContent);
            } catch(e) {
                console.error('下载Session Storage数据出错:', e);
                alert('下载Session Storage数据出错，请稍后再试');
            }
        });
    }
    
    // 获取记录详情
    function fetchRecordDetails(recordId) {
        resetModal();
        fetch('ajax/get_record.php?id=' + recordId, {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('网络响应错误，状态码: ' + response.status);
            }
            return response.json();
        })
        .then(data => {
            if(data.success) {
                const record = data.record;
                
                try {
                    // 更新模态框标题
                    const recordModalLabel = document.getElementById('recordModalLabel');
                    if(recordModalLabel) {
                        recordModalLabel.innerHTML = `<i class="bi bi-file-earmark-text me-2"></i>记录详情 #${record.id}`;
                    }

                    // 设置标记为已读按钮的记录ID
                    if(modalMarkAsRead) {
                        modalMarkAsRead.setAttribute('data-record-id', recordId);
                        
                        // 根据记录状态显示或隐藏标记为已读按钮
                        if(record.is_read) {
                            modalMarkAsRead.style.display = 'none';
                        } else {
                            modalMarkAsRead.style.display = 'block';
                        }
                    }
                    
                    // 基本信息
                    const recordIp = document.getElementById('recordIp');
                    if(recordIp) recordIp.textContent = record.ip || 'N/A';
                    
                    const recordTime = document.getElementById('recordTime');
                    if(recordTime) recordTime.textContent = record.created_at || 'N/A';
                    
                    const recordProject = document.getElementById('recordProject');
                    if(recordProject) recordProject.textContent = record.project_name || 'N/A';
                    
                    const recordStatus = document.getElementById('recordStatus');
                    if(recordStatus) {
                        recordStatus.innerHTML = record.is_read ? 
                            '<span class="badge bg-success">已读</span>' : 
                            '<span class="badge bg-warning text-dark">未读</span>';
                    }
                    
                    const recordUrl = document.getElementById('recordUrl');
                    if(recordUrl) recordUrl.textContent = record.url || 'N/A';
                    
                    const recordReferer = document.getElementById('recordReferer');
                    if(recordReferer) recordReferer.textContent = record.referer || 'N/A';
                    
                    const recordUserAgent = document.getElementById('recordUserAgent');
                    if(recordUserAgent) recordUserAgent.textContent = record.user_agent || 'N/A';
                    
                    // 直接使用后端提供的数据
                    const browser = record.browser_info || 'Unknown';
                    const os = record.os_info || 'Unknown';
                    
                    const recordBrowser = document.getElementById('recordBrowser');
                    if(recordBrowser) recordBrowser.textContent = browser;
                    
                    const recordOS = document.getElementById('recordOS');
                    if(recordOS) recordOS.textContent = os;
                    
                    const recordScreenSize = document.getElementById('recordScreenSize');
                    if(recordScreenSize) recordScreenSize.textContent = record.screen_size || 'N/A';
                    
                    const recordLanguage = document.getElementById('recordLanguage');
                    if(recordLanguage) recordLanguage.textContent = record.language || 'N/A';
                    
                    // Cookies - 直接显示原始内容
                    const recordCookies = document.getElementById('recordCookies');
                    if(recordCookies) {
                        if(record.cookies && record.cookies.trim() !== '') {
                            recordCookies.innerHTML = `<tr>
                                <td colspan="2">
                                    <pre class="mb-0" style="white-space: pre-wrap; word-break: break-all;">${escapeHtml(record.cookies)}</pre>
                                </td>
                            </tr>`;
                        } else {
                            recordCookies.innerHTML = '<tr><td colspan="2" class="text-center">无Cookie数据</td></tr>';
                        }
                    }
                    
                    // DOM
                    const recordDom = document.getElementById('recordDom');
                    if(recordDom) recordDom.textContent = record.dom || '';
                    
                    const recordDomPreview = document.getElementById('recordDomPreview');
                    if(recordDomPreview) {
                        recordDomPreview.textContent = (record.dom || '').substring(0, 500) + 
                            ((record.dom || '').length > 500 ? '...(内容过长，请下载完整数据)' : '');
                    }
                    
                    // Local Storage
                    const recordLocalStorage = document.getElementById('recordLocalStorage');
                    if(recordLocalStorage) {
                        recordLocalStorage.setAttribute('data-raw', record.local_storage || '{}');
                    }
                    
                    // Session Storage
                    const recordSessionStorage = document.getElementById('recordSessionStorage');
                    if(recordSessionStorage) {
                        recordSessionStorage.setAttribute('data-raw', record.session_storage || '{}');
                    }
                    
                    // 表单数据
                    const recordFormData = document.getElementById('recordFormData');
                    if(recordFormData) {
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
                        recordFormData.innerHTML = formHtml;
                    }
                    
                    // 显示模态框
                    const bsModal = new bootstrap.Modal(recordModal);
                    bsModal.show();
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

    // 标记为已读
    function markAsRead(recordId) {
        fetch('../ajax/mark_read.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: 'record_id=' + recordId
        })
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                // 隐藏按钮
                const modalMarkAsRead = document.getElementById('modalMarkAsRead');
                if(modalMarkAsRead) modalMarkAsRead.style.display = 'none';

                // 更新状态显示
                const recordStatus = document.getElementById('recordStatus');
                if(recordStatus) {
                    recordStatus.innerHTML = '<span class="badge bg-success">已读</span>';
                }
            } else {
                alert('标记已读失败: ' + (data.message || '未知错误'));
            }
        })
        .catch(error => {
            console.error('标记已读出错:', error);
            alert('标记已读出错，请稍后再试');
        });
    }

    // 重置模态框内容
    function resetModal() {
        document.getElementById('recordModalLabel').innerHTML = '<i class="bi bi-file-earmark-text me-2"></i>记录详情';
        ['recordIp', 'recordTime', 'recordProject', 'recordUrl', 'recordReferer', 'recordUserAgent', 'recordBrowser', 'recordOS', 'recordScreenSize', 'recordLanguage'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.textContent = '加载中...';
        });
        document.getElementById('recordStatus').innerHTML = '加载中...';
        document.getElementById('recordCookies').innerHTML = '<tr><td colspan="2" class="text-center">加载中...</td></tr>';
        document.getElementById('recordDomPreview').textContent = '加载中...';
        document.getElementById('recordDom').textContent = '';
        document.getElementById('recordLocalStorage').setAttribute('data-raw', '{}');
        document.getElementById('recordSessionStorage').setAttribute('data-raw', '{}');
        document.getElementById('recordFormData').innerHTML = '<tr><td colspan="3" class="text-center">加载中...</td></tr>';

        // 确保第一个标签页是激活的
        const firstTab = document.querySelector('#recordTabs button');
        if (firstTab) {
            new bootstrap.Tab(firstTab).show();
        }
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
            .replace(/&/g, "&")
            .replace(/</g, "<")
            .replace(/>/g, ">")
            .replace(/"/g, """)
            .replace(/'/g, "&#039;");
    }
});
</script>

<?php
// 引入底部
require_once '../includes/admin-footer.php';
?>