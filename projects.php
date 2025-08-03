<?php
// 页面标题
$pageTitle = '我的项目';

// 引入头部
require_once 'includes/header.php';

// 检查用户是否已登录
if(!Session::isLoggedIn()) {
    Utils::redirect('login.php');
}

// 获取用户ID
$userId = Session::getUserId();

// 处理搜索
$search = isset($_GET['search']) ? Utils::sanitizeInput($_GET['search']) : '';

// 处理分页
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

// 获取项目列表
$projectModel = new Project();
$projects = $projectModel->getUserProjects($userId, $perPage, $offset, $search);
$totalProjects = $projectModel->getUserProjectCount($userId, $search);

// 计算总页数
$totalPages = ceil($totalProjects / $perPage);
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h2><i class="fas fa-project-diagram me-2"></i>我的项目</h2>
    </div>
    <div class="col-md-4 text-end">
        <a href="project-create.php" class="btn btn-primary">
            <i class="fas fa-plus me-2"></i>创建新项目
        </a>
    </div>
</div>

<div class="glass-card mb-4">
    <div class="row">
        <div class="col-md-8">
            <form action="projects.php" method="get" class="d-flex">
                <div class="input-group">
                    <input type="text" class="form-control" placeholder="搜索项目..." name="search" value="<?php echo $search; ?>">
                    <button class="btn btn-primary" type="submit">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
            </form>
        </div>
        <div class="col-md-4 text-end">
            <span class="text-muted">共 <?php echo $totalProjects; ?> 个项目</span>
        </div>
    </div>
</div>

<?php if(empty($projects)): ?>
    <div class="alert alert-info">
        <?php if($search): ?>
            <i class="fas fa-info-circle me-2"></i>没有找到匹配的项目
        <?php else: ?>
            <i class="fas fa-info-circle me-2"></i>您还没有创建任何项目
        <?php endif; ?>
    </div>
    
    <?php if(!$search): ?>
        <div class="text-center mt-4">
            <a href="project-create.php" class="btn btn-lg btn-primary">
                <i class="fas fa-plus me-2"></i>创建第一个项目
            </a>
        </div>
    <?php endif; ?>
<?php else: ?>
    <div class="row">
        <?php foreach($projects as $project): ?>
            <div class="col-md-6 col-lg-4 mb-4">
                <div class="card project-card h-100">
                    <div class="card-header">
                        <h5 class="mb-0"><?php echo htmlspecialchars($project['name']); ?></h5>
                    </div>
                    <div class="card-body">
                        <p class="card-text">
                            <?php echo !empty($project['description']) ? htmlspecialchars($project['description']) : '无描述'; ?>
                        </p>
                        
                        <?php
                        // 获取项目统计信息
                        $stats = $projectModel->getProjectStats($project['id']);
                        ?>
                        
                        <div class="row text-center mt-3">
                            <div class="col-4">
                                <h5><?php echo $stats['total_records']; ?></h5>
                                <small class="text-muted">总记录</small>
                            </div>
                            <div class="col-4">
                                <h5><?php echo $stats['unique_ips']; ?></h5>
                                <small class="text-muted">独立IP</small>
                            </div>
                            <div class="col-4">
                                <h5><?php echo $stats['unread']; ?></h5>
                                <small class="text-muted">未读</small>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <div class="d-flex justify-content-between align-items-center">
                            <small class="text-muted">创建于 <?php echo Utils::formatDateTime($project['created_at'], 'Y-m-d'); ?></small>
                            <div>
                                <a href="project-view.php?id=<?php echo $project['id']; ?>" class="btn btn-sm btn-primary">
                                    <i class="fas fa-eye"></i> 查看
                                </a>
                                <a href="project-edit.php?id=<?php echo $project['id']; ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="project-delete.php?id=<?php echo $project['id']; ?>" class="btn btn-sm btn-outline-danger confirm-delete">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    
    <?php if($totalPages > 1): ?>
        <div class="d-flex justify-content-center mt-4">
            <?php echo Utils::generatePagination($page, $totalPages, 'projects.php?page=%d' . ($search ? '&search=' . urlencode($search) : '')); ?>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php
// 引入底部
require_once 'includes/footer.php';
?>