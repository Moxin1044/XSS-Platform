<?php
// 安装向导
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 检查是否已安装
if (file_exists('install.lock')) {
    die('<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>系统已安装 - XSS平台</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f5f5f5; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .container { background: white; padding: 40px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); text-align: center; }
        h1 { color: #e74c3c; margin-bottom: 20px; }
        p { color: #666; margin-bottom: 30px; }
        a { color: #3498db; text-decoration: none; font-weight: bold; }
        a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="container">
        <h1>系统已安装</h1>
        <p>系统检测到已存在安装记录，如需重新安装请删除 install.lock 文件。</p>
        <a href="index.php">返回首页</a>
    </div>
</body>
</html>');
}

// 系统要求
$minPhpVersion = '7.2.0';
$requiredExtensions = ['mysqli', 'mbstring', 'openssl', 'curl', 'gd'];

// 检测系统环境
$phpVersion = phpversion();
$extensions = get_loaded_extensions();
$errors = [];
$warnings = [];

// 检查PHP版本
if (version_compare($phpVersion, $minPhpVersion, '<')) {
    $errors[] = "PHP版本过低，需要 {$minPhpVersion} 或更高版本，当前版本: {$phpVersion}";
}

// 检查扩展
foreach ($requiredExtensions as $ext) {
    if (!in_array($ext, $extensions)) {
        $errors[] = "缺少必需的PHP扩展: {$ext}";
    }
}

// 检查目录权限
$dirs = ['config', 'uploads', 'logs'];
foreach ($dirs as $dir) {
    if (!is_dir($dir)) {
        if (!mkdir($dir, 0755, true)) {
            $errors[] = "无法创建目录: {$dir}";
        }
    } elseif (!is_writable($dir)) {
        $errors[] = "目录不可写: {$dir}";
    }
}

// 处理安装请求
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $step = $_POST['step'] ?? 1;
    
    if ($step == 2) {
        // 保存数据库配置
        $dbHost = $_POST['db_host'] ?? (getenv('DB_HOST') ?: 'db');
        $dbPort = $_POST['db_port'] ?? (getenv('DB_PORT') ?: 3306);
        $dbUser = $_POST['db_user'] ?? (getenv('DB_USER') ?: 'xss');
        $dbPass = $_POST['db_pass'] ?? (getenv('DB_PASS') ?: '12345678');
        $dbName = $_POST['db_name'] ?? (getenv('DB_NAME') ?: 'xss_platform');
        
        // 测试数据库连接
        $conn = new mysqli($dbHost, $dbUser, $dbPass, '', $dbPort);
        if ($conn->connect_error) {
            $errors[] = "数据库连接失败: " . $conn->connect_error;
        } else {
            // 检查数据库是否存在
            $result = $conn->query("SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = '$dbName'");
            if ($result->num_rows > 0) {
                $warnings[] = "数据库已存在，将被覆盖";
            }
            $conn->close();
        }
    }
    
    if ($step == 3 && empty($errors)) {
        // 执行安装
        $dbHost = $_POST['db_host'];
        $dbPort = $_POST['db_port'];
        $dbUser = $_POST['db_user'];
        $dbPass = $_POST['db_pass'];
        $dbName = $_POST['db_name'];
        
        $adminUser = $_POST['admin_user'] ?? 'admin';
        $adminEmail = $_POST['admin_email'] ?? 'admin@example.com';
        $adminPass = $_POST['admin_pass'] ?? 'admin123';
        $siteName = $_POST['site_name'] ?? 'XSS Platform';
        $siteUrl = $_POST['site_url'] ?? (isset($_SERVER['HTTPS']) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'];
        
        try {
            // 创建配置文件
            $configContent = "<?php
// 数据库配置
define('DB_HOST', '$dbHost');
define('DB_PORT', $dbPort);
define('DB_USER', '$dbUser');
define('DB_PASS', '$dbPass');
define('DB_NAME', '$dbName');

// 安全密钥
if (!defined('SECRET_KEY')) {
    define('SECRET_KEY', bin2hex(random_bytes(32)));
}

// 其他配置
define('SITE_NAME', '$siteName');
define('SITE_URL', '$siteUrl');
?>";
            
            if (!file_put_contents('config/config.php', $configContent)) {
                throw new Exception("无法写入配置文件");
            }
            
            // 连接数据库
            $conn = new mysqli($dbHost, $dbUser, $dbPass, '', $dbPort);
            if ($conn->connect_error) {
                throw new Exception("数据库连接失败: " . $conn->connect_error);
            }
            
            // 创建数据库
            $conn->query("CREATE DATABASE IF NOT EXISTS $dbName DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $conn->select_db($dbName);
            
            // 读取并执行SQL文件
            $sql = file_get_contents('database.sql');
            $queries = explode(';', $sql);
            foreach ($queries as $query) {
                $query = trim($query);
                if (!empty($query)) {
                    if (!$conn->query($query)) {
                        throw new Exception("执行SQL失败: " . $conn->error);
                    }
                }
            }
            
            // 创建管理员账户（使用与database.sql兼容的MD5+salt方式）
            $salt = 'xss_platform_salt';
            $passwordHash = md5($salt . $adminPass);
            
            $stmt = $conn->prepare("INSERT IGNORE INTO users (username, password, email, is_admin, status) VALUES (?, ?, ?, 1, 'active')");
            $stmt->bind_param("sss", $adminUser, $passwordHash, $adminEmail);
            $stmt->execute();
            $stmt->close();
            
            // 初始化设置
            $settings = [
                'site_name' => $siteName,
                'site_url' => $siteUrl,
                'admin_email' => $adminEmail,
                'smtp_host' => '',
                'smtp_port' => '587',
                'smtp_username' => '',
                'smtp_password' => '',
                'smtp_from' => '',
                'smtp_from_name' => $siteName,
                'captcha_enabled' => '1',
                'new_record_notification' => '0'
            ];
            
            $stmt = $conn->prepare("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES (?, ?)");
            foreach ($settings as $key => $value) {
                $stmt->bind_param("ss", $key, $value);
                $stmt->execute();
            }
            $stmt->close();
            
            $conn->close();
            
            // 创建安装锁文件
            file_put_contents('install.lock', date('Y-m-d H:i:s'));
            
            // 显示成功页面
            header('Location: install.php?success=1');
            exit;
            
        } catch (Exception $e) {
            $errors[] = "安装失败: " . $e->getMessage();
        }
    }
}

// 显示安装界面
$step = $_POST['step'] ?? 1;
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>XSS平台安装向导</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Arial, sans-serif; background: #f5f5f5; line-height: 1.6; }
        .container { max-width: 600px; margin: 50px auto; padding: 20px; }
        .card { background: white; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); padding: 30px; margin-bottom: 20px; }
        h1 { color: #2c3e50; margin-bottom: 30px; text-align: center; }
        h2 { color: #34495e; margin-bottom: 20px; }
        .step { display: none; }
        .step.active { display: block; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; color: #555; }
        input[type="text"], input[type="password"], input[type="email"], input[type="number"] {
            width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;
        }
        button { background: #3498db; color: white; padding: 12px 24px; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; }
        button:hover { background: #2980b9; }
        .error { background: #e74c3c; color: white; padding: 15px; border-radius: 4px; margin-bottom: 20px; }
        .warning { background: #f39c12; color: white; padding: 15px; border-radius: 4px; margin-bottom: 20px; }
        .success { background: #2ecc71; color: white; padding: 15px; border-radius: 4px; margin-bottom: 20px; }
        .check-item { margin-bottom: 10px; padding: 10px; border-radius: 4px; }
        .check-item.success { background: #d5f4e6; border-left: 4px solid #2ecc71; }
        .check-item.error { background: #fadbd8; border-left: 4px solid #e74c3c; }
        .check-item.warning { background: #fef9e7; border-left: 4px solid #f39c12; }
        .progress-bar { display: flex; margin-bottom: 30px; }
        .progress-step { flex: 1; text-align: center; padding: 10px; background: #ecf0f1; margin: 0 5px; border-radius: 4px; }
        .progress-step.active { background: #3498db; color: white; }
    </style>
</head>
<body>
    <div class="container">
        <h1>XSS平台安装向导</h1>
        
        <?php if (isset($_GET['success'])): ?>
            <div class="card">
                <div class="success">
                    <h2>安装成功！</h2>
                    <p>系统已成功安装，现在您可以开始使用XSS平台了。</p>
                </div>
                <div style="text-align: center;">
                    <a href="index.php" style="background: #3498db; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px;">访问首页</a>
                    <a href="admin/" style="background: #2c3e50; color: white; padding: 12px 24px; text-decoration: none; border-radius: 4px; margin-left: 10px;">进入后台</a>
                </div>
            </div>
        <?php else: ?>
            <div class="progress-bar">
                <div class="progress-step <?php echo $step == 1 ? 'active' : ''; ?>">环境检测</div>
                <div class="progress-step <?php echo $step == 2 ? 'active' : ''; ?>">数据库配置</div>
                <div class="progress-step <?php echo $step == 3 ? 'active' : ''; ?>">系统设置</div>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="error">
                    <strong>发现以下问题：</strong>
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if (!empty($warnings)): ?>
                <div class="warning">
                    <strong>警告：</strong>
                    <ul>
                        <?php foreach ($warnings as $warning): ?>
                            <li><?php echo htmlspecialchars($warning); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="card">
                <form method="post">
                    <input type="hidden" name="step" value="<?php echo $step + 1; ?>">

                    <?php if ($step == 1): ?>
                        <div class="step active">
                            <h2>环境检测</h2>
                            <div class="check-item <?php echo version_compare($phpVersion, $minPhpVersion, '>=') ? 'success' : 'error'; ?>">
                                PHP版本: <?php echo $phpVersion; ?> (需要 <?php echo $minPhpVersion; ?>+)
                            </div>
                            <?php foreach ($requiredExtensions as $ext): ?>
                                <div class="check-item <?php echo in_array($ext, $extensions) ? 'success' : 'error'; ?>">
                                    PHP扩展: <?php echo $ext; ?> <?php echo in_array($ext, $extensions) ? '已安装' : '未安装'; ?>
                                </div>
                            <?php endforeach; ?>
                            <?php foreach ($dirs as $dir): ?>
                                <div class="check-item <?php echo is_dir($dir) && is_writable($dir) ? 'success' : 'error'; ?>">
                                    目录权限: <?php echo $dir; ?> <?php echo is_dir($dir) && is_writable($dir) ? '可写' : '不可写'; ?>
                                </div>
                            <?php endforeach; ?>
                            
                            <?php if (empty($errors)): ?>
                                <button type="submit">下一步</button>
                            <?php else: ?>
                                <p style="color: #e74c3c; margin-top: 20px;">请解决以上问题后刷新页面继续安装。</p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($step == 2): ?>
                        <div class="step active">
                            <h2>数据库配置</h2>
                            <div class="form-group">
                                <label>数据库主机</label>
                                <input type="text" name="db_host" value="<?php echo htmlspecialchars($_POST['db_host'] ?? (getenv('DB_HOST') ?: 'db')); ?>" required>
                            </div>
                            <div class="form-group">
                                <label>数据库端口</label>
                                <input type="number" name="db_port" value="<?php echo htmlspecialchars($_POST['db_port'] ?? (getenv('DB_PORT') ?: '3306')); ?>" required>
                            </div>
                            <div class="form-group">
                                <label>数据库用户名</label>
                                <input type="text" name="db_user" value="<?php echo htmlspecialchars($_POST['db_user'] ?? (getenv('DB_USER') ?: 'xss')); ?>" required>
                            </div>
                            <div class="form-group">
                                <label>数据库密码</label>
                                <input type="password" name="db_pass" value="<?php echo htmlspecialchars($_POST['db_pass'] ?? (getenv('DB_PASS') ?: '12345678')); ?>">
                            </div>
                            <div class="form-group">
                                <label>数据库名</label>
                                <input type="text" name="db_name" value="<?php echo htmlspecialchars($_POST['db_name'] ?? (getenv('DB_NAME') ?: 'xss_platform')); ?>" required>
                            </div>
                            <button type="submit">下一步</button>
                        </div>
                    <?php endif; ?>

                    <?php if ($step == 3): ?>
                        <div class="step active">
                            <h2>系统设置</h2>
                            <div class="form-group">
                                <label>网站名称</label>
                                <input type="text" name="site_name" value="XSS Platform" required>
                            </div>
                            <div class="form-group">
                                <label>网站URL</label>
                                <input type="text" name="site_url" value="<?php echo (isset($_SERVER['HTTPS']) ? 'https://' : 'http://') . $_SERVER['HTTP_HOST']; ?>" required>
                            </div>
                            <div class="form-group">
                                <label>管理员用户名</label>
                                <input type="text" name="admin_user" value="admin" required>
                            </div>
                            <div class="form-group">
                                <label>管理员邮箱</label>
                                <input type="email" name="admin_email" value="admin@example.com" required>
                            </div>
                            <div class="form-group">
                                <label>管理员密码</label>
                                <input type="password" name="admin_pass" value="admin123" required>
                            </div>
                            <button type="submit">开始安装</button>
                        </div>
                    <?php endif; ?>
                </form>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>