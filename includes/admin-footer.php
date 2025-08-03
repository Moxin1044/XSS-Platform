            </div>
            
            <!-- 页脚 -->
            <footer class="footer">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-md-6">
                            <p class="mb-0">&copy; <?php echo date('Y'); ?> <?php echo $settings['site_name'] ?? 'XSS平台'; ?> 管理后台</p>
                        </div>
                        <div class="col-md-6 text-md-end">
                            <p class="mb-0">版本 1.0.0</p>
                        </div>
                    </div>
                </div>
            </footer>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- 自定义JS -->
    <script src="../public/assets/js/main.js?v=<?php echo rand(1000, 9999); ?>"></script>
    <script src="../public/assets/js/admin.js?v=<?php echo rand(1000, 9999); ?>"></script>
    <!-- 性能优化脚本 -->
    <script src="../public/assets/js/performance-optimizer.js?v=<?php echo rand(1000, 9999); ?>"></script>
    <!-- 响应式测试脚本 -->
    <script src="../public/assets/js/responsive-test.js?v=<?php echo rand(1000, 9999); ?>"></script>
    
    <script>
    // 侧边栏切换
    document.addEventListener('DOMContentLoaded', function() {
        const sidebarToggle = document.getElementById('sidebarToggle');
        const closeSidebar = document.getElementById('closeSidebar');
        const sidebar = document.getElementById('sidebar');
        
        if(sidebarToggle) {
            sidebarToggle.addEventListener('click', function() {
                sidebar.classList.toggle('show');
            });
        }
        
        if(closeSidebar) {
            closeSidebar.addEventListener('click', function() {
                sidebar.classList.remove('show');
            });
        }
        
        // 在小屏幕上点击侧边栏链接后自动关闭侧边栏
        const sidebarLinks = document.querySelectorAll('.sidebar-link');
        sidebarLinks.forEach(link => {
            link.addEventListener('click', function() {
                if(window.innerWidth < 768) {
                    sidebar.classList.remove('show');
                }
            });
        });
    });
    </script>
    
    <?php if(isset($extraJs)): ?>
    <?php echo $extraJs; ?>
    <?php endif; ?>
</body>
</html>
