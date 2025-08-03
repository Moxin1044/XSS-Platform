<?php
// 页面标题
$pageTitle = '用户管理';

// 引入头部
require_once '../includes/admin-header.php';

// 处理搜索
$search = isset($_GET['search']) ? Utils::sanitizeInput($_GET['search']) : '';

// 处理分页
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

// 获取用户列表
$userModel = new User();
$users = $userModel->getUsers($perPage, $offset, $search);
$totalUsers = $userModel->getUserCount($search);

// 计算总页数
$totalPages = ceil($totalUsers / $perPage);
?>

<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="bi bi-people me-2"></i>用户管理</h5>
        <a href="user-create.php" class="btn btn-primary">
            <i class="bi bi-person-plus me-2"></i>添加用户
        </a>
    </div>
    <div class="card-body">
        <div class="row mb-4">
            <div class="col-md-8">
                <form action="users.php" method="get">
                    <div class="input-group">
                        <span class="input-group-text bg-light">
                            <i class="bi bi-search"></i>
                        </span>
                        <input type="text" class="form-control" placeholder="搜索用户名或邮箱..." name="search" value="<?php echo $search; ?>">
                        <button class="btn btn-primary" type="submit">搜索</button>
                        <?php if($search): ?>
                            <a href="users.php" class="btn btn-outline-secondary">清除</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
            <div class="col-md-4">
                <div class="d-flex justify-content-md-end align-items-center h-100">
                    <div class="badge bg-primary bg-opacity-10 text-primary p-2">
                        <i class="bi bi-people-fill me-1"></i>
                        共 <?php echo $totalUsers; ?> 个用户
                    </div>
                </div>
            </div>
        </div>
        
        <?php if(empty($users)): ?>
            <div class="alert alert-info d-flex align-items-center">
                <i class="bi bi-info-circle-fill me-2"></i>
                <div>
                    <?php if($search): ?>
                        没有找到匹配的用户 "<?php echo htmlspecialchars($search); ?>"
                    <?php else: ?>
                        暂无用户
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover table-striped">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>用户信息</th>
                            <th>状态</th>
                            <th>角色</th>
                            <th>注册时间</th>
                            <th class="text-end">操作</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($users as $user): ?>
                            <tr>
                                <td><?php echo $user['id']; ?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="avatar-sm bg-<?php echo $user['is_admin'] ? 'primary' : 'secondary'; ?> bg-opacity-10 rounded-circle p-2 me-3">
                                            <i class="bi bi-person-fill text-<?php echo $user['is_admin'] ? 'primary' : 'secondary'; ?>"></i>
                                        </div>
                                        <div>
                                            <div class="fw-medium"><?php echo htmlspecialchars($user['username']); ?></div>
                                            <div class="small text-muted"><?php echo htmlspecialchars($user['email']); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php if($user['status'] == 'active'): ?>
                                        <span class="badge bg-success">活跃</span>
                                    <?php elseif($user['status'] == 'inactive'): ?>
                                        <span class="badge bg-warning text-dark">未激活</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">已禁用</span>
                                    <?php endif; ?>
                                    

                                </td>
                                <td>
                                    <?php if($user['is_admin']): ?>
                                        <span class="badge bg-primary">管理员</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">普通用户</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <i class="bi bi-calendar-event me-2 text-muted"></i>
                                        <?php echo Utils::formatDateTime($user['created_at'], 'Y-m-d H:i'); ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex justify-content-end gap-2">
                                        <div class="btn-group">
                                            <a href="user-view.php?id=<?php echo $user['id']; ?>" class="btn btn-sm btn-outline-primary" data-bs-toggle="tooltip" title="查看详情">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <a href="user-edit.php?id=<?php echo $user['id']; ?>" class="btn btn-sm btn-outline-primary" data-bs-toggle="tooltip" title="编辑用户">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <button type="button" class="btn btn-sm btn-outline-primary dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" aria-expanded="false">
                                                <span class="visually-hidden">更多操作</span>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end">
                                                <?php if($user['id'] != Session::getUserId()): ?>
                                                    <?php if($user['status'] != 'banned'): ?>
                                                        <li>
                                                            <a class="dropdown-item text-danger confirm-action" href="user-ban.php?id=<?php echo $user['id']; ?>" data-confirm-message="确定要禁用此用户吗？">
                                                                <i class="bi bi-slash-circle me-2"></i>禁用用户
                                                            </a>
                                                        </li>
                                                    <?php else: ?>
                                                        <li>
                                                            <a class="dropdown-item text-success confirm-action" href="user-unban.php?id=<?php echo $user['id']; ?>" data-confirm-message="确定要解除此用户的禁用状态吗？">
                                                                <i class="bi bi-check-circle me-2"></i>解除禁用
                                                            </a>
                                                        </li>
                                                    <?php endif; ?>
                                                    <li><hr class="dropdown-divider"></li>
                                                    <li>
                                                        <a class="dropdown-item text-danger confirm-action" href="user-delete.php?id=<?php echo $user['id']; ?>" data-confirm-message="确定要删除此用户吗？此操作无法撤销，用户的所有项目和记录都将被删除。">
                                                            <i class="bi bi-trash me-2"></i>删除用户
                                                        </a>
                                                    </li>
                                                <?php endif; ?>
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
                        显示 <?php echo ($page - 1) * $perPage + 1; ?> - <?php echo min($page * $perPage, $totalUsers); ?> 条，共 <?php echo $totalUsers; ?> 条
                    </div>
                    <nav aria-label="Page navigation">
                        <?php echo Utils::generatePagination($page, $totalPages, 'users.php?page=%d' . ($search ? '&search=' . urlencode($search) : '')); ?>
                    </nav>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php
// 引入底部
require_once '../includes/admin-footer.php';
?>