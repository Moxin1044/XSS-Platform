<?php
// 页面标题
$pageTitle = '项目详情';

// 引入头部
require_once '../includes/admin-header.php';

// 获取项目ID
if(!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    Utils::redirect('projects.php');
}

$projectId = (int)$_GET['id'];

// 获取项目信息
$projectModel = new Project();
$project = $projectModel->getProjectById($projectId);

// 检查项目是否存在
if(!$project) {
    $_SESSION['flash_message'] = '项目不存在';
    $_SESSION['flash_type'] = 'danger';
    Utils::redirect('projects.php');
}

// 获取项目所有者信息
$userModel = new User();
$owner = $userModel->getUserById($project['user_id']);

// 获取项目记录
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

$xssRecordModel = new XssRecord();
$records = $xssRecordModel->getProjectRecords($projectId, $perPage, $offset);
$totalRecords = $xssRecordModel->getProjectRecordCount($projectId);

// 计算总页数
$totalPages = ceil($totalRecords / $perPage);
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h2><i class="fas fa-project-diagram me-2"></i>项目详情</h2>
    </div>
    <div class="col-md-4 text-end">
        <a href="projects.php" class="btn btn-outline-primary">
            <i class="fas fa-arrow-left me-2"></i>返回项目列表
        </a>
    </div>
</div>

<div class="row">
    <div class="col-md-5 mb-4">
        <div class="glass-card h-100">
            <h3 class="card-title"><i class="fas fa-info-circle me-2"></i>基本信息</h3>
            
            <div class="mb-3">
                <label class="form-label">项目ID</label>
                <input type="text" class="form-control" value="<?php echo $project['id']; ?>" readonly>
            </div>
            
            <div class="mb-3">
                <label class="form-label">项目名称</label>
                <input type="text" class="form-control" value="<?php echo htmlspecialchars($project['name']); ?>" readonly>
            </div>
            
            <div class="mb-3">
                <label class="form-label">项目描述</label>
                <textarea class="form-control" rows="3" readonly><?php echo htmlspecialchars($project['description']); ?></textarea>
            </div>
            
            <div class="mb-3">
                <label class="form-label">所有者</label>
                <div class="input-group">
                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($owner['username']); ?>" readonly>
                    <a href="user-view.php?id=<?php echo $owner['id']; ?>" class="btn btn-outline-primary">
                        <i class="fas fa-user"></i>
                    </a>
                </div>
            </div>
            
            <div class="mb-3">
                <label class="form-label">创建时间</label>
                <input type="text" class="form-control" value="<?php echo Utils::formatDateTime($project['created_at']); ?>" readonly>
            </div>
            
            <div class="mb-3">
                <label class="form-label">XSS脚本URL</label>
                <div class="input-group">
                    <input type="text" class="form-control" value="<?php echo APP_URL; ?>/public/js/xss/generate.php?token=<?php echo $project['token']; ?>" id="xssUrl" readonly>
                    <button class="btn btn-outline-primary copy-to-clipboard" data-clipboard-target="#xssUrl">
                        <i class="fas fa-copy"></i>
                    </button>
                </div>
            </div>
            
            <div class="mb-3">
                <label class="form-label">XSS脚本代码</label>
                <div class="form-control bg-light" style="height: auto;">
                    <pre class="mb-0"><code><script src="<?php echo APP_URL; ?>/public/js/xss/generate.php?token=<?php echo $project['token']; ?>"></script></code></pre>
                </div>
                <button class="btn btn-sm btn-outline-primary mt-2 copy-to-clipboard" data-clipboard-text='<script src="<?php echo APP_URL; ?>/public/js/xss/generate.php?token=<?php echo $project['token']; ?>"></script>'>
                    <i class="fas fa-copy me-2"></i>复制代码
                </button>
            </div>
            
            <div class="d-grid gap-2">
                <a href="project-delete.php?id=<?php echo $project['id']; ?>" class="btn btn-danger confirm-action" data-confirm-message="确定要删除此项目吗？此操作无法撤销，项目的所有记录都将被删除。">
                    <i class="fas fa-trash me-2"></i>删除项目
                </a>
            </div>
        </div>
    </div>
    
    <div class="col-md-7 mb-4">
        <div class="glass-card h-100">
            <h3 class="card-title">
                <i class="fas fa-chart-bar me-2"></i>XSS记录
                <span class="badge bg-primary ms-2"><?php echo $totalRecords; ?></span>
            </h3>
            
            <?php if(empty($records)): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>该项目暂无XSS记录
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>IP地址</th>
                                <th>URL</th>
                                <th>时间</th>
                                <th>操作</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($records as $record): ?>
                                <tr>
                                    <td><?php echo $record['id']; ?></td>
                                    <td><?php echo htmlspecialchars($record['ip']); ?></td>
                                    <td>
                                        <?php 
                                            $url = htmlspecialchars($record['url']);
                                            echo strlen($url) > 30 ? substr($url, 0, 30) . '...' : $url;
                                        ?>
                                    </td>
                                    <td><?php echo Utils::timeAgo($record['created_at']); ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-primary view-record" data-record-id="<?php echo $record['id']; ?>">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <a href="record-delete.php?id=<?php echo $record['id']; ?>&project_id=<?php echo $projectId; ?>" class="btn btn-sm btn-outline-danger confirm-action" data-confirm-message="确定要删除此记录吗？">
                                            <i class="fas fa-trash"></i>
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
                
                <div class="mt-3">
                    <a href="records-export.php?project_id=<?php echo $projectId; ?>" class="btn btn-outline-primary">
                        <i class="fas fa-download me-2"></i>导出记录
                    </a>
                    <a href="records-delete-all.php?project_id=<?php echo $projectId; ?>" class="btn btn-outline-danger confirm-action" data-confirm-message="确定要删除此项目的所有记录吗？此操作无法撤销。">
                        <i class="fas fa-trash-alt me-2"></i>删除所有记录
                    </a>
                </div>
            <?php endif; ?>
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


<script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // 查看记录详情
    $('.view-record').on('click', function() {
        var recordId = $(this).data('record-id');
        fetchRecordDetails(recordId);
    });
    
    // 模态框中的标记为已读按钮
    $('#modalMarkAsRead').on('click', function() {
        var recordId = $(this).data('record-id');
        
        $.ajax({
            url: '../ajax/mark_read.php',
            type: 'POST',
            data: {
                id: recordId,
                csrf_token: '<?php echo Session::getCSRFToken(); ?>'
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
    
    // 获取记录详情
    function fetchRecordDetails(recordId) {
        fetch('../ajax/get_record.php?id=' + recordId, {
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
                    
                    // Local Storage
                    $('#recordLocalStorage').attr('data-raw', record.local_storage || '{}');
                    
                    // Session Storage
                    $('#recordSessionStorage').attr('data-raw', record.session_storage || '{}');
                    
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