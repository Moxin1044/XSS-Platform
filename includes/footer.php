</div><!-- /.container -->

    <!-- 页脚 -->
    <footer class="footer py-4 text-white mt-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 mb-4 mb-lg-0">
                    <h5 class="mb-3"><i class="bi bi-shield-lock me-2"></i><?php echo $settings['site_name'] ?? 'XSS平台'; ?></h5>
                    <p class="mb-3 text-light-50">专业的跨站脚本测试平台，为安全研究人员和开发者提供安全测试工具和资源。</p>
                    <p class="mb-0 opacity-75"><small>&copy; <?php echo date('Y'); ?> <?php echo $settings['site_name'] ?? 'XSS平台'; ?>. 保留所有权利。</small></p>
                </div>
                <div class="col-lg-2 col-md-4 col-6 mb-4 mb-md-0">
                    <h6 class="text-uppercase mb-3">快速链接</h6>
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2"><a href="index.php" class="text-decoration-none text-white-50">首页</a></li>
                        <?php if(Session::isLoggedIn()): ?>
                            <li class="mb-2"><a href="dashboard.php" class="text-decoration-none text-white-50">仪表板</a></li>
                            <li class="mb-2"><a href="projects.php" class="text-decoration-none text-white-50">项目管理</a></li>
                        <?php else: ?>
                            <li class="mb-2"><a href="login.php" class="text-decoration-none text-white-50">登录</a></li>
                            <li class="mb-2"><a href="register.php" class="text-decoration-none text-white-50">注册</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
                <div class="col-lg-2 col-md-4 col-6 mb-4 mb-md-0">
                    <h6 class="text-uppercase mb-3">资源</h6>
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2"><a href="xss-payloads.php" class="text-decoration-none text-white-50">XSS Payload</a></li>
                    </ul>
                </div>
                <div class="col-lg-4 col-md-4">
                    <h6 class="text-uppercase mb-3">联系我们</h6>
                    <p class="mb-2 text-white-50"><i class="bi bi-envelope me-2"></i>support@xssplatform.com</p>
                    <p class="mb-3 text-white-50"><i class="bi bi-geo-alt me-2"></i>中国，北京</p>
                    <div class="d-flex">
                        <a href="https://github.com/Moxin1044/XSS-Platform.git" class="text-white me-3"><i class="bi bi-github"></i></a>
                        <a href="#" class="text-white me-3"><i class="bi bi-twitter"></i></a>
                        <a href="#" class="text-white"><i class="bi bi-linkedin"></i></a>
                    </div>
                </div>
            </div>
        </div>
    </footer>

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- 自定义JS -->
    <script src="public/assets/js/main.js"></script>
    <!-- 性能优化脚本 -->
    <script src="public/assets/js/performance-optimizer.js"></script>
    <!-- 响应式测试脚本 -->
    <script src="public/assets/js/responsive-test.js"></script>
    <?php if(isset($extraJs)): ?>
    <?php echo $extraJs; ?>
    <?php endif; ?>
    
    <?php
    // 结束输出缓冲并发送内容
    if(ob_get_level() > 0) {
        ob_end_flush();
    }
    ?>
</body>
</html>
