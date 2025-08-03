<?php
// 页面标题
$pageTitle = '仪表板';

// 引入头部
require_once 'includes/header.php';

// 检查用户是否已登录
if(!Session::isLoggedIn()) {
    Utils::redirect('login.php');
}

// 获取用户信息
$userId = Session::getUserId();
$userModel = new User();
$user = $userModel->getUserById($userId);

// 获取用户项目
$projectModel = new Project();
$recentProjects = $projectModel->getUserProjects($userId, 5, 0);
$projectCount = $projectModel->getUserProjectCount($userId);

// 获取最近的XSS记录
$xssRecordModel = new XssRecord();
$recentRecords = [];
$recordCount = 0;
$unreadCount = 0;

// 如果有项目，获取最近记录
if(!empty($recentProjects)) {
    foreach($recentProjects as $project) {
        $projectRecords = $xssRecordModel->getProjectRecords($project['id'], 3, 0);
        foreach($projectRecords as $record) {
            $record['project_name'] = $project['name'];
            $recentRecords[] = $record;
        }
    }
    
    // 按时间排序
    usort($recentRecords, function($a, $b) {
        return strtotime($b['created_at']) - strtotime($a['created_at']);
    });
    
    // 只保留最近5条
    $recentRecords = array_slice($recentRecords, 0, 5);
    
    // 获取总记录数和未读数
    $db = new Database();
    $db->query('SELECT COUNT(*) as total FROM xss_records r JOIN projects p ON r.project_id = p.id WHERE p.user_id = :user_id');
    $db->bind(':user_id', $userId);
    $result = $db->single();
    $recordCount = $result['total'];
    
    $db->query('SELECT COUNT(*) as unread FROM xss_records r JOIN projects p ON r.project_id = p.id WHERE p.user_id = :user_id AND r.is_read = 0');
    $db->bind(':user_id', $userId);
    $result = $db->single();
    $unreadCount = $result['unread'];
}
?>

<div class="container-fluid py-4">
    <!-- 欢迎横幅 -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="glass-card">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h2 class="mb-2">
                            <i class="bi bi-speedometer2 me-2"></i>欢迎回来，<?php echo htmlspecialchars($user['username']); ?>
                        </h2>
                        <p class="text-muted mb-0">这是您的XSS平台仪表板，您可以在这里管理项目和查看最新记录。上次登录时间: <?php echo Utils::formatDateTime($user['last_login'], 'Y-m-d H:i'); ?></p>
                    </div>
                    <div class="col-md-4 text-md-end mt-3 mt-md-0">
                        <a href="project-create.php" class="btn btn-primary">
                            <i class="bi bi-plus-circle me-2"></i>创建新项目
                        </a>
                        <a href="xss-payloads.php" class="btn btn-outline-primary ms-2">
                            <i class="bi bi-code-slash me-2"></i>XSS Payload
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 统计卡片 -->
    <div class="row mb-4">
        <div class="col-md-3 col-sm-6 mb-4 mb-md-0">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="bi bi-diagram-3"></i>
                </div>
                <div class="stat-value"><?php echo $projectCount; ?></div>
                <div class="stat-label">项目总数</div>
                <div class="progress mt-2" style="height: 5px;">
                    <div class="progress-bar" role="progressbar" style="width: <?php echo min($projectCount * 10, 100); ?>%"></div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 col-sm-6 mb-4 mb-md-0">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="bi bi-graph-up"></i>
                </div>
                <div class="stat-value"><?php echo $recordCount; ?></div>
                <div class="stat-label">记录总数</div>
                <div class="progress mt-2" style="height: 5px;">
                    <div class="progress-bar" role="progressbar" style="width: <?php echo min($recordCount, 100); ?>%"></div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 col-sm-6 mb-4 mb-md-0">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="bi bi-bell"></i>
                </div>
                <div class="stat-value"><?php echo $unreadCount; ?></div>
                <div class="stat-label">未读记录</div>
                <div class="progress mt-2" style="height: 5px;">
                    <div class="progress-bar bg-warning" role="progressbar" style="width: <?php echo min($unreadCount * 5, 100); ?>%"></div>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 col-sm-6 mb-4 mb-md-0">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="bi bi-calendar3"></i>
                </div>
                <div class="stat-value"><?php echo date('Y-m-d'); ?></div>
                <div class="stat-label">今日日期</div>
                <div class="progress mt-2" style="height: 5px;">
                    <div class="progress-bar bg-info" role="progressbar" style="width: 100%"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- 项目和记录 -->
    <div class="row">
        <div class="col-lg-6 mb-4">
            <div class="glass-card h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h3 class="mb-0">
                        <i class="bi bi-diagram-3 me-2"></i>最近项目
                    </h3>
                    <a href="projects.php" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-list me-1"></i> 查看全部
                    </a>
                </div>
                
                <?php if(empty($recentProjects)): ?>
                    <div class="alert alert-info d-flex align-items-center" role="alert">
                        <i class="bi bi-info-circle-fill me-2"></i>
                        <div>您还没有创建任何项目</div>
                    </div>
                    <div class="text-center py-4">
                        <img src="public/assets/img/empty-project.svg" alt="暂无项目" class="mb-3" style="max-width: 150px; opacity: 0.7;">
                        <p class="text-muted mb-4">创建您的第一个XSS测试项目，开始收集数据</p>
                        <a href="project-create.php" class="btn btn-primary">
                            <i class="bi bi-plus-circle me-2"></i>创建第一个项目
                        </a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>项目名称</th>
                                    <th>创建时间</th>
                                    <th>操作</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($recentProjects as $project): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="project-icon me-2 rounded-circle bg-primary bg-opacity-10 p-2">
                                                    <i class="bi bi-diagram-3 text-primary"></i>
                                                </div>
                                                <div>
                                                    <div class="fw-medium"><?php echo htmlspecialchars($project['name']); ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?php echo Utils::formatDateTime($project['created_at'], 'Y-m-d'); ?></td>
                                        <td>
                                            <div class="btn-group">
                                                <a href="project-view.php?id=<?php echo $project['id']; ?>" class="btn btn-sm btn-outline-primary" title="查看项目">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                                <a href="project-edit.php?id=<?php echo $project['id']; ?>" class="btn btn-sm btn-outline-secondary" title="编辑项目">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="col-lg-6 mb-4">
            <div class="glass-card h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h3 class="mb-0">
                        <i class="bi bi-graph-up me-2"></i>最近记录
                        <?php if($unreadCount > 0): ?>
                            <span class="badge bg-warning text-dark ms-2"><?php echo $unreadCount; ?> 未读</span>
                        <?php endif; ?>
                    </h3>
                    <?php if(!empty($recentRecords)): ?>
                        <div>
                            <button class="btn btn-sm btn-outline-success mark-all-read">
                                <i class="bi bi-check-all me-1"></i> 全部标为已读
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
                
                <?php if(empty($recentRecords)): ?>
                    <div class="alert alert-info d-flex align-items-center" role="alert">
                        <i class="bi bi-info-circle-fill me-2"></i>
                        <div>暂无XSS记录</div>
                    </div>
                    <div class="text-center py-4">
                        <img src="public/assets/img/empty-records.svg" alt="暂无记录" class="mb-3" style="max-width: 150px; opacity: 0.7;">
                        <p class="text-muted mb-4">创建项目并部署XSS脚本后，这里将显示收集到的记录</p>
                        <a href="xss-payloads.php" class="btn btn-primary">
                            <i class="bi bi-code-slash me-2"></i>查看XSS Payload
                        </a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>项目</th>
                                    <th>IP地址</th>
                                    <th>浏览器</th>
                                    <th>时间</th>
                                    <th>操作</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($recentRecords as $record): ?>
                                    <tr class="<?php echo $record['is_read'] ? '' : 'table-warning'; ?>">
                                        <td><?php echo htmlspecialchars($record['project_name']); ?></td>
                                        <td>
                                            <span class="d-flex align-items-center">
                                                <i class="bi bi-globe me-1"></i>
                                                <?php echo htmlspecialchars($record['ip']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php 
                                                $ua = $record['user_agent'] ?? '';
                                                $browser = '';
                                                $icon = 'bi-globe';
                                                
                                                if(strpos($ua, 'Chrome') !== false) {
                                                    $browser = 'Chrome';
                                                    $icon = 'bi-browser-chrome';
                                                } elseif(strpos($ua, 'Firefox') !== false) {
                                                    $browser = 'Firefox';
                                                    $icon = 'bi-browser-firefox';
                                                } elseif(strpos($ua, 'Safari') !== false) {
                                                    $browser = 'Safari';
                                                    $icon = 'bi-browser-safari';
                                                } elseif(strpos($ua, 'Edge') !== false) {
                                                    $browser = 'Edge';
                                                    $icon = 'bi-browser-edge';
                                                } elseif(strpos($ua, 'MSIE') !== false || strpos($ua, 'Trident') !== false) {
                                                    $browser = 'IE';
                                                    $icon = 'bi-browser-internet-explorer';
                                                }
                                            ?>
                                            <span class="d-flex align-items-center" title="<?php echo htmlspecialchars($ua); ?>">
                                                <i class="bi <?php echo $icon; ?> me-1"></i>
                                                <?php echo $browser ?: '未知'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span title="<?php echo Utils::formatDateTime($record['created_at'], 'Y-m-d H:i:s'); ?>">
                                                <?php echo Utils::timeAgo($record['created_at']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-primary view-record" data-record-id="<?php echo $record['id']; ?>" title="查看详情">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                            <?php if(!$record['is_read']): ?>
                                                <button class="btn btn-sm btn-outline-success mark-read" data-record-id="<?php echo $record['id']; ?>" title="标记为已读">
                                                    <i class="bi bi-check"></i>
                                                </button>
                                            <?php endif; ?>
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

    <!-- 快速指南 -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="glass-card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h3 class="mb-0">
                        <i class="bi bi-lightbulb me-2"></i>快速指南
                    </h3>
                </div>
                
                <div class="row">
                    <div class="col-lg-4 col-md-6 mb-4">
                        <div class="card h-100 border-0 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="rounded-circle bg-primary bg-opacity-10 p-3 me-3">
                                        <i class="bi bi-plus-circle text-primary fs-4"></i>
                                    </div>
                                    <h5 class="card-title mb-0">创建项目</h5>
                                </div>
                                <p class="card-text text-muted">创建一个新的XSS项目，获取专属的JS脚本链接，用于收集数据。</p>
                                <div class="mt-3">
                                    <a href="project-create.php" class="btn btn-sm btn-primary">
                                        <i class="bi bi-plus-circle me-2"></i>创建项目
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-4 col-md-6 mb-4">
                        <div class="card h-100 border-0 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="rounded-circle bg-success bg-opacity-10 p-3 me-3">
                                        <i class="bi bi-code-slash text-success fs-4"></i>
                                    </div>
                                    <h5 class="card-title mb-0">部署脚本</h5>
                                </div>
                                <p class="card-text text-muted">将生成的JS脚本嵌入到目标网站中，开始收集访问者的数据信息。</p>
                                <div class="mt-3">
                                    <a href="xss-payloads.php" class="btn btn-sm btn-success">
                                        <i class="bi bi-code-slash me-2"></i>XSS Payload
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-4 col-md-6 mb-4">
                        <div class="card h-100 border-0 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="rounded-circle bg-info bg-opacity-10 p-3 me-3">
                                        <i class="bi bi-graph-up text-info fs-4"></i>
                                    </div>
                                    <h5 class="card-title mb-0">分析数据</h5>
                                </div>
                                <p class="card-text text-muted">查看收集到的数据，分析访问者信息，包括Cookie、DOM和表单数据等。</p>
                                <div class="mt-3">
                                    <a href="projects.php" class="btn btn-sm btn-info text-white">
                                        <i class="bi bi-bar-chart me-2"></i>查看数据
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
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

<script>
// 记录详情查看功能
document.addEventListener('DOMContentLoaded', function() {
    // 查看记录详情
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
    
    // 标记所有为已读
    const markAllReadButton = document.querySelector('.mark-all-read');
    if(markAllReadButton) {
        markAllReadButton.addEventListener('click', function() {
            markAllAsRead();
        });
    }
    
    // 单独标记为已读按钮
    const markReadButtons = document.querySelectorAll('.mark-read');
    if(markReadButtons.length > 0) {
        markReadButtons.forEach(button => {
            button.addEventListener('click', function(e) {
                e.stopPropagation();
                const recordId = this.getAttribute('data-record-id');
                markAsRead(recordId);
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
                    if(modalMarkAsRead) {
                        modalMarkAsRead.setAttribute('data-record-id', recordId);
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
                        try {
                            const lsData = JSON.parse(record.local_storage || '{}');
                            recordLocalStorage.setAttribute('data-raw', record.local_storage || '{}');
                            
                            let lsHtml = '';
                            if(Object.keys(lsData).length > 0) {
                                for(const [key, value] of Object.entries(lsData)) {
                                    lsHtml += `<tr>
                                        <td>${escapeHtml(key)}</td>
                                        <td>${escapeHtml(typeof value === 'object' ? JSON.stringify(value) : value)}</td>
                                    </tr>`;
                                }
                            } else {
                                lsHtml = '<tr><td colspan="2" class="text-center">无Local Storage数据</td></tr>';
                            }
                            recordLocalStorage.innerHTML = lsHtml;
                        } catch(e) {
                            recordLocalStorage.innerHTML = '<tr><td colspan="2" class="text-center">Local Storage数据解析错误</td></tr>';
                        }
                    }
                    
                    // Session Storage
                    const recordSessionStorage = document.getElementById('recordSessionStorage');
                    if(recordSessionStorage) {
                        try {
                            const ssData = JSON.parse(record.session_storage || '{}');
                            recordSessionStorage.setAttribute('data-raw', record.session_storage || '{}');
                            
                            let ssHtml = '';
                            if(Object.keys(ssData).length > 0) {
                                for(const [key, value] of Object.entries(ssData)) {
                                    ssHtml += `<tr>
                                        <td>${escapeHtml(key)}</td>
                                        <td>${escapeHtml(typeof value === 'object' ? JSON.stringify(value) : value)}</td>
                                    </tr>`;
                                }
                            } else {
                                ssHtml = '<tr><td colspan="2" class="text-center">无Session Storage数据</td></tr>';
                            }
                            recordSessionStorage.innerHTML = ssHtml;
                        } catch(e) {
                            recordSessionStorage.innerHTML = '<tr><td colspan="2" class="text-center">Session Storage数据解析错误</td></tr>';
                        }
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
        fetch('ajax/mark_read.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: 'id=' + recordId + '&csrf_token=<?php echo Session::getCSRFToken(); ?>'
        })
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                // 更新UI
                const recordRow = document.querySelector(`.view-record[data-record-id="${recordId}"]`).closest('tr');
                if(recordRow) {
                    recordRow.classList.remove('table-warning');
                }
                
                const markReadBtn = document.querySelector(`.mark-read[data-record-id="${recordId}"]`);
                if(markReadBtn) {
                    markReadBtn.remove();
                }
                
                // 更新模态框状态
                const recordStatus = document.getElementById('recordStatus');
                if(recordStatus) {
                    recordStatus.innerHTML = '<span class="badge bg-success">已读</span>';
                }
                
                // 更新未读数量
                updateUnreadCount(-1);
                
                // 隐藏模态框中的标记为已读按钮
                if(modalMarkAsRead) {
                    modalMarkAsRead.style.display = 'none';
                }
            } else {
                alert('标记为已读失败: ' + (data.message || '未知错误'));
            }
        })
        .catch(error => {
            console.error('标记为已读出错:', error);
            alert('标记为已读出错，请稍后再试');
        });
    }
    
    // 标记所有为已读
    function markAllAsRead() {
        // 获取所有项目ID
        const projectIds = [];
        <?php foreach($recentProjects as $project): ?>
        projectIds.push(<?php echo $project['id']; ?>);
        <?php endforeach; ?>
        
        if (projectIds.length === 0) {
            alert('没有可标记的项目');
            return;
        }
        
        // 使用第一个项目ID作为默认值
        const projectId = projectIds[0];
        
        fetch('ajax/mark_all_read.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: 'project_id=' + projectId + '&csrf_token=<?php echo Session::getCSRFToken(); ?>'
        })
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                // 更新UI
                const recordRows = document.querySelectorAll('tr.table-warning');
                recordRows.forEach(row => {
                    row.classList.remove('table-warning');
                });
                
                const markReadBtns = document.querySelectorAll('.mark-read');
                markReadBtns.forEach(btn => {
                    btn.remove();
                });
                
                // 更新未读数量
                const unreadBadge = document.querySelector('.badge.bg-warning.text-dark');
                if(unreadBadge) {
                    unreadBadge.remove();
                }
                
                // 隐藏"全部标为已读"按钮
                const markAllReadBtn = document.querySelector('.mark-all-read');
                if(markAllReadBtn) {
                    markAllReadBtn.style.display = 'none';
                }
                
                // 更新模态框状态
                const recordStatus = document.getElementById('recordStatus');
                if(recordStatus) {
                    recordStatus.innerHTML = '<span class="badge bg-success">已读</span>';
                }
                
                // 隐藏模态框中的标记为已读按钮
                if(modalMarkAsRead) {
                    modalMarkAsRead.style.display = 'none';
                }
            } else {
                alert('标记全部为已读失败: ' + (data.message || '未知错误'));
            }
        })
        .catch(error => {
            console.error('标记全部为已读出错:', error);
            alert('标记全部为已读出错，请稍后再试');
        });
    }
    
    // 更新未读数量
    function updateUnreadCount(delta) {
        const unreadBadge = document.querySelector('.badge.bg-warning.text-dark');
        if(unreadBadge) {
            const currentCount = parseInt(unreadBadge.textContent);
            const newCount = currentCount + delta;
            
            if(newCount <= 0) {
                unreadBadge.remove();
                
                // 隐藏"全部标为已读"按钮
                const markAllReadBtn = document.querySelector('.mark-all-read');
                if(markAllReadBtn) {
                    markAllReadBtn.style.display = 'none';
                }
            } else {
                unreadBadge.textContent = newCount + ' 未读';
            }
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
