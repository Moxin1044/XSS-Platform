<?php
// 页面标题
$pageTitle = '记录管理';

// 添加强制刷新浏览器缓存的头部
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

// 引入头部
require_once '../includes/admin-header.php';

// 处理搜索和筛选
$search = isset($_GET['search']) ? Utils::sanitizeInput($_GET['search']) : '';
$userId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
$projectId = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;

// 处理分页
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 15;
$offset = ($page - 1) * $perPage;

// 获取记录列表
$xssRecordModel = new XssRecord();
$records = $xssRecordModel->getAllRecords($perPage, $offset, $search, $userId, $projectId);
$totalRecords = $xssRecordModel->getAllRecordCount($search, $userId, $projectId);

// 计算总页数
$totalPages = ceil($totalRecords / $perPage);

// 获取用户列表（用于筛选）
$userModel = new User();
$users = $userModel->getUsers(1000, 0);

// 获取项目列表（用于筛选）
$projectModel = new Project();
$projects = $projectModel->getAllProjects(1000, 0);
?>

<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="bi bi-bar-chart-line me-2"></i>记录管理</h5>
        <div class="badge bg-primary bg-opacity-10 text-primary p-2">
            <i class="bi bi-database-fill me-1"></i>
            共 <?php echo $totalRecords; ?> 条记录
        </div>
    </div>
    <div class="card-body">
        <div class="row mb-4">
            <div class="col-lg-4 col-md-6 mb-3 mb-md-0">
                <form action="records.php" method="get">
                    <?php if($userId): ?>
                        <input type="hidden" name="user_id" value="<?php echo $userId; ?>">
                    <?php endif; ?>
                    <?php if($projectId): ?>
                        <input type="hidden" name="project_id" value="<?php echo $projectId; ?>">
                    <?php endif; ?>
                    <div class="input-group">
                        <span class="input-group-text bg-light">
                            <i class="bi bi-search"></i>
                        </span>
                        <input type="text" class="form-control" placeholder="搜索IP地址或URL..." name="search" value="<?php echo $search; ?>">
                        <button class="btn btn-primary" type="submit">搜索</button>
                        <?php if($search): ?>
                            <a href="<?php echo ($userId || $projectId) ? 'records.php?' . ($userId ? 'user_id='.$userId.'&' : '') . ($projectId ? 'project_id='.$projectId : '') : 'records.php'; ?>" class="btn btn-outline-secondary">清除</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
            
            <div class="col-lg-8 col-md-12">
                <div class="row">
                    <div class="col-md-6 mb-3 mb-md-0">
                        <form action="records.php" method="get" id="userFilterForm">
                            <?php if($search): ?>
                                <input type="hidden" name="search" value="<?php echo $search; ?>">
                            <?php endif; ?>
                            <?php if($projectId): ?>
                                <input type="hidden" name="project_id" value="<?php echo $projectId; ?>">
                            <?php endif; ?>
                            <div class="input-group">
                                <span class="input-group-text bg-light">
                                    <i class="bi bi-person-fill"></i>
                                </span>
                                <select class="form-select" name="user_id" id="userFilter">
                                    <option value="0">所有用户</option>
                                    <?php foreach($users as $user): ?>
                                        <option value="<?php echo $user['id']; ?>" <?php echo $userId == $user['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($user['username']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="btn btn-outline-primary" type="submit">
                                    <i class="bi bi-funnel"></i>
                                </button>
                            </div>
                        </form>
                    </div>
                    
                    <div class="col-md-6">
                        <form action="records.php" method="get" id="projectFilterForm">
                            <?php if($search): ?>
                                <input type="hidden" name="search" value="<?php echo $search; ?>">
                            <?php endif; ?>
                            <?php if($userId): ?>
                                <input type="hidden" name="user_id" value="<?php echo $userId; ?>">
                            <?php endif; ?>
                            <div class="input-group">
                                <span class="input-group-text bg-light">
                                    <i class="bi bi-folder-fill"></i>
                                </span>
                                <select class="form-select" name="project_id" id="projectFilter">
                                    <option value="0">所有项目</option>
                                    <?php foreach($projects as $project): ?>
                                        <option value="<?php echo $project['id']; ?>" <?php echo $projectId == $project['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($project['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="btn btn-outline-primary" type="submit">
                                    <i class="bi bi-funnel"></i>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        
        <?php if(!empty($search) || $userId || $projectId): ?>
            <div class="mb-3">
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <span class="text-muted me-2">当前筛选:</span>
                    <?php if(!empty($search)): ?>
                        <span class="badge bg-light text-dark border d-flex align-items-center p-2">
                            <i class="bi bi-search me-1"></i>
                            搜索: <?php echo htmlspecialchars($search); ?>
                            <a href="<?php echo ($userId || $projectId) ? 'records.php?' . ($userId ? 'user_id='.$userId.'&' : '') . ($projectId ? 'project_id='.$projectId : '') : 'records.php'; ?>" class="ms-2 text-decoration-none">
                                <i class="bi bi-x-circle"></i>
                            </a>
                        </span>
                    <?php endif; ?>
                    
                    <?php if($userId): ?>
                        <span class="badge bg-light text-dark border d-flex align-items-center p-2">
                            <i class="bi bi-person me-1"></i>
                            用户: <?php 
                                foreach($users as $user) {
                                    if($user['id'] == $userId) {
                                        echo htmlspecialchars($user['username']);
                                        break;
                                    }
                                }
                            ?>
                            <a href="<?php echo ($search || $projectId) ? 'records.php?' . ($search ? 'search='.urlencode($search).'&' : '') . ($projectId ? 'project_id='.$projectId : '') : 'records.php'; ?>" class="ms-2 text-decoration-none">
                                <i class="bi bi-x-circle"></i>
                            </a>
                        </span>
                    <?php endif; ?>
                    
                    <?php if($projectId): ?>
                        <span class="badge bg-light text-dark border d-flex align-items-center p-2">
                            <i class="bi bi-folder me-1"></i>
                            项目: <?php 
                                foreach($projects as $project) {
                                    if($project['id'] == $projectId) {
                                        echo htmlspecialchars($project['name']);
                                        break;
                                    }
                                }
                            ?>
                            <a href="<?php echo ($search || $userId) ? 'records.php?' . ($search ? 'search='.urlencode($search).'&' : '') . ($userId ? 'user_id='.$userId : '') : 'records.php'; ?>" class="ms-2 text-decoration-none">
                                <i class="bi bi-x-circle"></i>
                            </a>
                        </span>
                    <?php endif; ?>
                    
                    <a href="records.php" class="btn btn-sm btn-outline-secondary ms-auto">
                        <i class="bi bi-x me-1"></i>清除所有筛选
                    </a>
                </div>
            </div>
        <?php endif; ?>
        
        <?php if(empty($records)): ?>
            <div class="alert alert-info d-flex align-items-center">
                <i class="bi bi-info-circle-fill me-2"></i>
                <div>
                    <?php if($search || $userId || $projectId): ?>
                        没有找到匹配的记录
                    <?php else: ?>
                        暂无XSS记录
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover table-striped">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 60px">ID</th>
                            <th>项目</th>
                            <th>用户</th>
                            <th>IP地址</th>
                            <th>URL</th>
                            <th>时间</th>
                            <th class="text-end" style="width: 120px">操作</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($records as $record): ?>
                            <tr>
                                <td><?php echo $record['id']; ?></td>
                                <td>
                                    <a href="project-view.php?id=<?php echo $record['project_id']; ?>" class="d-flex align-items-center text-decoration-none">
                                        <div class="avatar-xs bg-primary bg-opacity-10 rounded-circle p-1 me-2">
                                            <i class="bi bi-folder-fill text-primary small"></i>
                                        </div>
                                        <span class="text-truncate" style="max-width: 150px;" title="<?php echo htmlspecialchars($record['project_name']); ?>">
                                            <?php echo htmlspecialchars($record['project_name']); ?>
                                        </span>
                                    </a>
                                </td>
                                <td>
                                    <a href="user-view.php?id=<?php echo $record['user_id']; ?>" class="d-flex align-items-center text-decoration-none">
                                        <div class="avatar-xs bg-secondary bg-opacity-10 rounded-circle p-1 me-2">
                                            <i class="bi bi-person-fill text-secondary small"></i>
                                        </div>
                                        <span><?php echo htmlspecialchars($record['username']); ?></span>
                                    </a>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <i class="bi bi-globe me-2 text-muted"></i>
                                        <span><?php echo htmlspecialchars($record['ip']); ?></span>
                                    </div>
                                </td>
                                <td>
                                    <div class="text-truncate" style="max-width: 200px;" title="<?php echo htmlspecialchars($record['url']); ?>">
                                        <i class="bi bi-link-45deg me-1 text-muted"></i>
                                        <?php echo htmlspecialchars($record['url']); ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center" title="<?php echo Utils::formatDateTime($record['created_at'], 'Y-m-d H:i:s'); ?>">
                                        <i class="bi bi-clock me-2 text-muted"></i>
                                        <?php echo Utils::timeAgo($record['created_at']); ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex justify-content-end gap-2">
                                        <button class="btn btn-sm btn-outline-primary view-record" data-record-id="<?php echo $record['id']; ?>" data-bs-toggle="tooltip" title="查看详情">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                                <i class="bi bi-three-dots"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end">
                                                <li>
                                                    <button class="dropdown-item view-record" data-record-id="<?php echo $record['id']; ?>">
                                                        <i class="bi bi-eye me-2"></i>查看详情
                                                    </button>
                                                </li>
                                                <li><hr class="dropdown-divider"></li>
                                                <li>
                                                    <a class="dropdown-item text-danger confirm-action" href="record-delete.php?id=<?php echo $record['id']; ?>&return=records" data-confirm-message="确定要删除此记录吗？">
                                                        <i class="bi bi-trash me-2"></i>删除记录
                                                    </a>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if($totalPages > 1): ?>
                <div class="d-flex justify-content-between align-items-center mt-4">
                    <div class="text-muted small">
                        显示 <?php echo ($page - 1) * $perPage + 1; ?> - <?php echo min($page * $perPage, $totalRecords); ?> 条，共 <?php echo $totalRecords; ?> 条
                    </div>
                    <nav aria-label="Page navigation">
                        <?php 
                            $queryParams = [];
                            if($search) $queryParams[] = 'search=' . urlencode($search);
                            if($userId) $queryParams[] = 'user_id=' . $userId;
                            if($projectId) $queryParams[] = 'project_id=' . $projectId;
                            $queryString = !empty($queryParams) ? '&' . implode('&', $queryParams) : '';
                            
                            echo Utils::generatePagination($page, $totalPages, 'records.php?page=%d' . $queryString); 
                        ?>
                    </nav>
                </div>
            <?php endif; ?>
            
            <?php if($projectId): ?>
                <div class="card bg-light mt-4">
                    <div class="card-body">
                        <h6 class="card-subtitle mb-3">
                            <i class="bi bi-tools me-2"></i>批量操作
                        </h6>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="records-export.php?project_id=<?php echo $projectId; ?>" class="btn btn-outline-primary">
                                <i class="bi bi-download me-2"></i>导出记录
                            </a>
                            <a href="records-delete-all.php?project_id=<?php echo $projectId; ?>&return=records" class="btn btn-outline-danger confirm-action" data-confirm-message="确定要删除此项目的所有记录吗？此操作无法撤销。">
                                <i class="bi bi-trash me-2"></i>删除所有记录
                            </a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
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
document.addEventListener('DOMContentLoaded', function() {
    // 初始化工具提示
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
    
    // 用户筛选自动提交
    document.getElementById('userFilter')?.addEventListener('change', function() {
        document.getElementById('userFilterForm').submit();
    });
    
    // 项目筛选自动提交
    document.getElementById('projectFilter')?.addEventListener('change', function() {
        document.getElementById('projectFilterForm').submit();
    });
    
    // 查看记录详情
    const viewRecordButtons = document.querySelectorAll('.view-record');
    const recordModal = document.getElementById('recordModal');
    
    if(viewRecordButtons.length > 0) {
        viewRecordButtons.forEach(button => {
            button.addEventListener('click', function() {
                const recordId = this.getAttribute('data-record-id');
                fetchRecordDetails(recordId);
            });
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