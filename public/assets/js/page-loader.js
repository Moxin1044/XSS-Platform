/**
 * XSS平台页面加载动画脚本
 */

// 立即执行函数，避免全局变量污染
(function() {
    'use strict';
    
    // 页面加载器配置
    const config = {
        // 最小显示时间（毫秒）
        minDisplayTime: 500,
        // 最大显示时间（毫秒）
        maxDisplayTime: 3000,
        // 是否显示进度条
        showProgress: true,
        // 进度条更新间隔（毫秒）
        progressInterval: 100,
        // 加载文本
        loadingText: '页面加载中...',
        // 是否在页面加载完成后自动隐藏
        autoHide: true
    };
    
    /**
     * 页面加载器
     */
    const PageLoader = {
        /**
         * 初始化页面加载器
         */
        init: function() {
            // 创建加载器元素
            this.createLoader();
            
            // 记录开始时间
            this.startTime = Date.now();
            
            // 初始化进度条
            if (config.showProgress) {
                this.initProgress();
            }
            
            // 监听页面加载事件
            if (config.autoHide) {
                window.addEventListener('load', this.onPageLoad.bind(this));
            }
        },
        
        /**
         * 创建加载器元素
         */
        createLoader: function() {
            // 检查是否已存在
            if (document.getElementById('page-loader')) return;
            
            // 创建加载器容器
            const loader = document.createElement('div');
            loader.id = 'page-loader';
            
            // 创建加载器内容
            const content = document.createElement('div');
            content.className = 'loader-content';
            
            // 创建加载动画
            const spinner = document.createElement('div');
            spinner.className = 'loader-spinner';
            content.appendChild(spinner);
            
            // 创建加载文本
            const text = document.createElement('div');
            text.className = 'loader-text';
            text.textContent = config.loadingText;
            content.appendChild(text);
            
            // 创建进度条（如果启用）
            if (config.showProgress) {
                const progress = document.createElement('div');
                progress.className = 'loader-progress';
                
                const progressBar = document.createElement('div');
                progressBar.className = 'loader-progress-bar';
                progress.appendChild(progressBar);
                
                content.appendChild(progress);
            }
            
            // 组装加载器
            loader.appendChild(content);
            
            // 添加样式表
            this.addStylesheet();
            
            // 添加到页面
            document.body.appendChild(loader);
            
            // 保存引用
            this.loader = loader;
            this.progressBar = loader.querySelector('.loader-progress-bar');
        },
        
        /**
         * 添加样式表
         */
        addStylesheet: function() {
            // 检查是否已添加
            if (document.getElementById('page-loader-css')) return;
            
            // 创建链接元素
            const link = document.createElement('link');
            link.id = 'page-loader-css';
            link.rel = 'stylesheet';
            link.href = 'public/assets/css/page-loader.css';
            
            // 添加到头部
            document.head.appendChild(link);
        },
        
        /**
         * 初始化进度条
         */
        initProgress: function() {
            if (!this.progressBar) return;
            
            // 初始进度
            let progress = 0;
            
            // 更新进度条
            this.progressInterval = setInterval(() => {
                // 计算剩余进度
                const remaining = 100 - progress;
                
                // 根据剩余进度计算增量（剩余越多，增量越大）
                const increment = remaining * 0.05;
                
                // 更新进度
                progress += increment;
                
                // 限制最大进度为95%（留5%给实际加载完成）
                if (progress > 95) {
                    progress = 95;
                    clearInterval(this.progressInterval);
                }
                
                // 更新进度条
                this.updateProgress(progress);
            }, config.progressInterval);
        },
        
        /**
         * 更新进度条
         * @param {number} progress - 进度（0-100）
         */
        updateProgress: function(progress) {
            if (!this.progressBar) return;
            
            // 更新进度条宽度
            this.progressBar.style.width = `${progress}%`;
        },
        
        /**
         * 页面加载完成时调用
         */
        onPageLoad: function() {
            // 清除进度条更新
            if (this.progressInterval) {
                clearInterval(this.progressInterval);
            }
            
            // 设置进度为100%
            if (this.progressBar) {
                this.updateProgress(100);
            }
            
            // 计算已经过的时间
            const elapsed = Date.now() - this.startTime;
            
            // 如果已经过的时间小于最小显示时间，延迟隐藏
            if (elapsed < config.minDisplayTime) {
                setTimeout(() => {
                    this.hideLoader();
                }, config.minDisplayTime - elapsed);
            } else {
                // 否则直接隐藏
                this.hideLoader();
            }
            
            // 如果已经过的时间超过最大显示时间，强制隐藏
            if (elapsed > config.maxDisplayTime) {
                this.hideLoader();
            }
        },
        
        /**
         * 隐藏加载器
         */
        hideLoader: function() {
            if (!this.loader) return;
            
            // 添加淡出类
            this.loader.classList.add('fade-out');
            
            // 延迟移除
            setTimeout(() => {
                if (this.loader && this.loader.parentNode) {
                    this.loader.parentNode.removeChild(this.loader);
                }
                this.loader = null;
            }, 500);
        },
        
        /**
         * 显示加载器
         */
        showLoader: function() {
            // 如果已存在，先移除
            if (this.loader) {
                this.hideLoader();
            }
            
            // 重新创建
            this.createLoader();
            
            // 重置开始时间
            this.startTime = Date.now();
            
            // 重新初始化进度条
            if (config.showProgress) {
                this.initProgress();
            }
        }
    };
    
    // 在DOMContentLoaded之前初始化，以便尽早显示加载动画
    PageLoader.init();
    
    // 导出到全局作用域
    window.PageLoader = PageLoader;
})();