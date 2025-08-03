<?php
// 页面标题
$pageTitle = '项目管理';

// 引入头部
require_once '../includes/admin-header.php';

// 处理搜索和筛选
$search = isset($_GET['search']) ? Utils::sanitizeInput($_GET['search']) : '';
$userId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;

// 处理分页
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

// 获取项目列表
$projectModel = new Project();
$projects = $projectModel->getAllProjects($perPage, $offset, $search, $userId);
$totalProjects = $projectModel->getProjectCount($search, $userId);

// 计算总页数
$totalPages = ceil($totalProjects / $perPage);

// 获取用户列表（用于筛选）
$userModel = new User();
$users = $userModel->getUsers(1000, 0);
?>

<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="bi bi-diagram-3 me-2"></i>项目管理</h5>
        <div class="badge bg-primary bg-opacity-10 text-primary p-2">
            <i class="bi bi-folder-fill me-1"></i>
            共 <?php echo $totalProjects; ?> 个项目
        </div>
    </div>
    <div class="card-body">
        <div class="row mb-4">
            <div class="col-lg-5 col-md-6 mb-3 mb-md-0">
                <form action="projects.php" method="get">
                    <?php if($userId): ?>
                        <input type="hidden" name="user_id" value="<?php echo $userId; ?>">
                    <?php endif; ?>
                    <div class="input-group">
                        <span class="input-group-text bg-light">
                            <i class="bi bi-search"></i>
                        </span>
                        <input type="text" class="form-control" placeholder="搜索项目名称..." name="search" value="<?php echo $search; ?>">
                        <button class="btn btn-primary" type="submit">搜索</button>
                        <?php if($search): ?>
                            <a href="<?php echo $userId ? 'projects.php?user_id='.$userId : 'projects.php'; ?>" class="btn btn-outline-secondary">清除</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
            <div class="col-lg-4 col-md-6">
                <form action="projects.php" method="get" id="userFilterForm">
                    <?php if($search): ?>
                        <input type="hidden" name="search" value="<?php echo $search; ?>">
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
                            <i class="bi bi-funnel"></i> 筛选
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <?php if(empty($projects)): ?>
            <div class="alert alert-info d-flex align-items-center">
                <i class="bi bi-info-circle-fill me-2"></i>
                <div>
                    <?php if($search || $userId): ?>
                        没有找到匹配的项目 <?php echo $search ? '"'.htmlspecialchars($search).'"' : ''; ?>
                        <?php if($userId): ?>
                            (用户筛选: <?php 
                                foreach($users as $user) {
                                    if($user['id'] == $userId) {
                                        echo htmlspecialchars($user['username']);
                                        break;
                                    }
                                }
                            ?>)
                        <?php endif; ?>
                    <?php else: ?>
                        暂无项目
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover table-striped">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 60px">ID</th>
                            <th>项目信息</th>
                            <th>所有者</th>
                            <th style="width: 100px">记录数</th>
                            <th>创建时间</th>
                            <th class="text-end" style="width: 120px">操作</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($projects as $project): ?>
                            <tr>
                                <td><?php echo $project['id']; ?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="avatar-sm bg-primary bg-opacity-10 rounded-circle p-2 me-3">
                                            <i class="bi bi-folder-fill text-primary"></i>
                                        </div>
                                        <div>
                                            <div class="fw-medium"><?php echo htmlspecialchars($project['name']); ?></div>
                                            <div class="small text-muted">
                                                <?php 
                                                    $token = substr($project['token'], 0, 8) . '...';
                                                    echo "Token: " . $token;
                                                ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <a href="user-view.php?id=<?php echo $project['user_id']; ?>" class="d-flex align-items-center text-decoration-none">
                                        <div class="avatar-xs bg-secondary bg-opacity-10 rounded-circle p-1 me-2">
                                            <i class="bi bi-person-fill text-secondary small"></i>
                                        </div>
                                        <span><?php echo htmlspecialchars($project['username']); ?></span>
                                    </a>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <span class="badge bg-<?php echo $project['record_count'] > 0 ? 'success' : 'secondary'; ?> rounded-pill me-2">
                                            <?php echo $project['record_count']; ?>
                                        </span>
                                        <?php if($project['record_count'] > 0): ?>
                                            <i class="bi bi-activity text-success"></i>
                                        <?php else: ?>
                                            <i class="bi bi-dash-circle text-muted"></i>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <i class="bi bi-calendar-event me-2 text-muted"></i>
                                        <?php echo Utils::formatDateTime($project['created_at'], 'Y-m-d H:i'); ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex justify-content-end gap-2">
                                        <a href="project-view.php?id=<?php echo $project['id']; ?>" class="btn btn-sm btn-outline-primary" data-bs-toggle="tooltip" title="查看详情">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                                <i class="bi bi-three-dots"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end">
                                                <li>
                                                    <a class="dropdown-item" href="project-view.php?id=<?php echo $project['id']; ?>">
                                                        <i class="bi bi-eye me-2"></i>查看详情
                                                    </a>
                                                </li>
                                                <li><hr class="dropdown-divider"></li>
                                                <li>
                                                    <a class="dropdown-item text-danger confirm-action" href="project-delete.php?id=<?php echo $project['id']; ?>" data-confirm-message="确定要删除此项目吗？此操作无法撤销，项目的所有记录都将被删除。">
                                                        <i class="bi bi-trash me-2"></i>删除项目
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
                        显示 <?php echo ($page - 1) * $perPage + 1; ?> - <?php echo min($page * $perPage, $totalProjects); ?> 条，共 <?php echo $totalProjects; ?> 条
                    </div>
                    <nav aria-label="Page navigation">
                        <?php 
                            $queryParams = [];
                            if($search) $queryParams[] = 'search=' . urlencode($search);
                            if($userId) $queryParams[] = 'user_id=' . $userId;
                            $queryString = !empty($queryParams) ? '&' . implode('&', $queryParams) : '';
                            
                            echo Utils::generatePagination($page, $totalPages, 'projects.php?page=%d' . $queryString); 
                        ?>
                    </nav>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<script>
// 用户筛选自动提交
document.getElementById('userFilter').addEventListener('change', function() {
    document.getElementById('userFilterForm').submit();
});

// 初始化工具提示
document.addEventListener('DOMContentLoaded', function() {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});
</script>

<?php
// 引入底部
require_once '../includes/admin-footer.php';
?>