/**
 * XSS平台性能优化脚本
 * 用于优化资源加载和提升页面交互体验
 */

// 立即执行函数，避免全局变量污染
(function() {
    'use strict';
    
    // 性能优化配置
    const config = {
        // 延迟加载图片的偏移量（距离视口多远开始加载）
        lazyLoadOffset: 200,
        // 防抖延迟时间（毫秒）
        debounceDelay: 300,
        // 是否启用预加载
        enablePrefetch: true,
        // 预加载链接的选择器
        prefetchSelector: 'a[data-prefetch="true"]',
        // 是否启用平滑滚动
        enableSmoothScroll: true
    };
    
    /**
     * 页面加载性能优化
     */
    const PerformanceOptimizer = {
        /**
         * 初始化性能优化
         */
        init: function() {
            // 在DOMContentLoaded事件后执行
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', this.onDOMReady.bind(this));
            } else {
                this.onDOMReady();
            }
            
            // 在load事件后执行
            window.addEventListener('load', this.onWindowLoad.bind(this));
        },
        
        /**
         * DOM准备就绪时执行
         */
        onDOMReady: function() {
            // 初始化平滑滚动
            if (config.enableSmoothScroll) {
                this.initSmoothScroll();
            }
            
            // 初始化表单增强
            this.enhanceForms();
            
            // 初始化交互增强
            this.enhanceInteractions();
            
            // 初始化预加载
            if (config.enablePrefetch) {
                this.initPrefetch();
            }
        },
        
        /**
         * 窗口加载完成时执行
         */
        onWindowLoad: function() {
            // 初始化延迟加载
            this.initLazyLoad();
            
            // 移除页面加载动画
            this.removePageLoader();
            
            // 记录页面加载性能
            this.logPerformance();
        },
        
        /**
         * 初始化图片延迟加载
         */
        initLazyLoad: function() {
            // 检查是否支持IntersectionObserver
            if ('IntersectionObserver' in window) {
                const lazyImages = document.querySelectorAll('img[data-src]');
                const lazyBackgrounds = document.querySelectorAll('[data-background]');
                
                // 创建观察者
                const imageObserver = new IntersectionObserver((entries) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            const lazyImage = entry.target;
                            
                            // 处理图片
                            if (lazyImage.tagName === 'IMG') {
                                if (lazyImage.dataset.src) {
                                    lazyImage.src = lazyImage.dataset.src;
                                    lazyImage.removeAttribute('data-src');
                                }
                                
                                if (lazyImage.dataset.srcset) {
                                    lazyImage.srcset = lazyImage.dataset.srcset;
                                    lazyImage.removeAttribute('data-srcset');
                                }
                            } 
                            // 处理背景图
                            else if (lazyImage.dataset.background) {
                                lazyImage.style.backgroundImage = `url('${lazyImage.dataset.background}')`;
                                lazyImage.removeAttribute('data-background');
                            }
                            
                            // 停止观察已处理的元素
                            imageObserver.unobserve(lazyImage);
                        }
                    });
                }, {
                    rootMargin: `0px 0px ${config.lazyLoadOffset}px 0px`
                });
                
                // 观察所有延迟加载的图片
                lazyImages.forEach(image => {
                    imageObserver.observe(image);
                });
                
                // 观察所有延迟加载的背景
                lazyBackgrounds.forEach(bg => {
                    imageObserver.observe(bg);
                });
            } else {
                // 回退方案：简单的滚动事件监听
                const lazyLoad = this.debounce(() => {
                    const lazyImages = document.querySelectorAll('img[data-src], [data-background]');
                    
                    lazyImages.forEach(lazyImage => {
                        if (this.isInViewport(lazyImage, config.lazyLoadOffset)) {
                            if (lazyImage.tagName === 'IMG' && lazyImage.dataset.src) {
                                lazyImage.src = lazyImage.dataset.src;
                                lazyImage.removeAttribute('data-src');
                                
                                if (lazyImage.dataset.srcset) {
                                    lazyImage.srcset = lazyImage.dataset.srcset;
                                    lazyImage.removeAttribute('data-srcset');
                                }
                            } else if (lazyImage.dataset.background) {
                                lazyImage.style.backgroundImage = `url('${lazyImage.dataset.background}')`;
                                lazyImage.removeAttribute('data-background');
                            }
                        }
                    });
                    
                    // 如果所有图片都已加载，移除滚动事件监听
                    if (document.querySelectorAll('img[data-src], [data-background]').length === 0) {
                        window.removeEventListener('scroll', lazyLoadThrottled);
                    }
                }, 200);
                
                const lazyLoadThrottled = this.throttle(lazyLoad, 200);
                
                // 初始检查
                lazyLoad();
                
                // 添加滚动事件监听
                window.addEventListener('scroll', lazyLoadThrottled);
                window.addEventListener('resize', lazyLoadThrottled);
            }
        },
        
        /**
         * 初始化链接预加载
         */
        initPrefetch: function() {
            // 查找所有需要预加载的链接
            const prefetchLinks = document.querySelectorAll(config.prefetchSelector);
            
            if (prefetchLinks.length === 0) return;
            
            // 创建观察者
            const linkObserver = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const link = entry.target;
                        const href = link.getAttribute('href');
                        
                        // 检查是否已经预加载
                        if (href && !this.isPrefetched(href)) {
                            this.prefetchUrl(href);
                        }
                        
                        // 停止观察
                        linkObserver.unobserve(link);
                    }
                });
            });
            
            // 观察所有预加载链接
            prefetchLinks.forEach(link => {
                linkObserver.observe(link);
            });
        },
        
        /**
         * 预加载URL
         * @param {string} url - 要预加载的URL
         */
        prefetchUrl: function(url) {
            const link = document.createElement('link');
            link.rel = 'prefetch';
            link.href = url;
            document.head.appendChild(link);
        },
        
        /**
         * 检查URL是否已经预加载
         * @param {string} url - 要检查的URL
         * @returns {boolean} - 是否已预加载
         */
        isPrefetched: function(url) {
            return document.querySelector(`link[rel="prefetch"][href="${url}"]`) !== null;
        },
        
        /**
         * 初始化平滑滚动
         */
        initSmoothScroll: function() {
            // 为所有锚点链接添加平滑滚动
            document.querySelectorAll('a[href^="#"]:not([href="#"])').forEach(anchor => {
                anchor.addEventListener('click', (e) => {
                    const targetId = anchor.getAttribute('href');
                    const targetElement = document.querySelector(targetId);
                    
                    if (targetElement) {
                        e.preventDefault();
                        
                        // 使用原生平滑滚动
                        targetElement.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }
                });
            });
            
            // 添加返回顶部按钮
            this.addBackToTopButton();
        },
        
        /**
         * 添加返回顶部按钮
         */
        addBackToTopButton: function() {
            // 检查是否已存在
            if (document.getElementById('back-to-top')) return;
            
            // 创建按钮
            const backToTop = document.createElement('button');
            backToTop.id = 'back-to-top';
            backToTop.className = 'btn btn-primary btn-sm rounded-circle position-fixed';
            backToTop.innerHTML = '<i class="bi bi-arrow-up"></i>';
            backToTop.setAttribute('aria-label', '返回顶部');
            backToTop.setAttribute('title', '返回顶部');
            
            // 设置样式
            backToTop.style.bottom = '20px';
            backToTop.style.right = '20px';
            backToTop.style.display = 'none';
            backToTop.style.zIndex = '1000';
            backToTop.style.width = '40px';
            backToTop.style.height = '40px';
            backToTop.style.padding = '0';
            backToTop.style.opacity = '0.7';
            backToTop.style.transition = 'opacity 0.3s';
            
            // 添加悬停效果
            backToTop.addEventListener('mouseenter', () => {
                backToTop.style.opacity = '1';
            });
            
            backToTop.addEventListener('mouseleave', () => {
                backToTop.style.opacity = '0.7';
            });
            
            // 添加点击事件
            backToTop.addEventListener('click', () => {
                window.scrollTo({
                    top: 0,
                    behavior: 'smooth'
                });
            });
            
            // 添加到页面
            document.body.appendChild(backToTop);
            
            // 监听滚动事件
            const toggleBackToTop = this.throttle(() => {
                if (window.scrollY > 300) {
                    backToTop.style.display = 'block';
                } else {
                    backToTop.style.display = 'none';
                }
            }, 200);
            
            window.addEventListener('scroll', toggleBackToTop);
        },
        
        /**
         * 增强表单交互
         */
        enhanceForms: function() {
            // 为所有表单添加提交前验证
            document.querySelectorAll('form').forEach(form => {
                // 跳过已处理的表单
                if (form.dataset.enhanced) return;
                
                // 标记为已处理
                form.dataset.enhanced = 'true';
                
                // 添加提交事件监听
                form.addEventListener('submit', (e) => {
                    // 如果表单有自定义验证，则跳过
                    if (form.dataset.noValidate === 'true') return;
                    
                    // 使用Bootstrap表单验证
                    if (!form.checkValidity()) {
                        e.preventDefault();
                        e.stopPropagation();
                    }
                    
                    form.classList.add('was-validated');
                });
                
                // 为所有输入框添加实时验证反馈
                form.querySelectorAll('input, textarea, select').forEach(input => {
                    // 跳过已处理的输入框
                    if (input.dataset.enhanced) return;
                    
                    // 标记为已处理
                    input.dataset.enhanced = 'true';
                    
                    // 添加输入事件监听
                    input.addEventListener('input', this.debounce(() => {
                        // 验证输入
                        if (input.checkValidity()) {
                            input.classList.remove('is-invalid');
                            input.classList.add('is-valid');
                        } else {
                            input.classList.remove('is-valid');
                            input.classList.add('is-invalid');
                        }
                    }, 300));
                });
            });
        },
        
        /**
         * 增强页面交互
         */
        enhanceInteractions: function() {
            // 为所有模态框添加键盘导航
            document.querySelectorAll('.modal').forEach(modal => {
                modal.addEventListener('keydown', (e) => {
                    // ESC键关闭模态框
                    if (e.key === 'Escape') {
                        const closeBtn = modal.querySelector('.btn-close');
                        if (closeBtn) closeBtn.click();
                    }
                });
            });
            
            // 为所有下拉菜单添加键盘导航
            document.querySelectorAll('.dropdown').forEach(dropdown => {
                const toggle = dropdown.querySelector('.dropdown-toggle');
                const menu = dropdown.querySelector('.dropdown-menu');
                
                if (!toggle || !menu) return;
                
                toggle.addEventListener('keydown', (e) => {
                    // 向下箭头键打开下拉菜单
                    if (e.key === 'ArrowDown') {
                        e.preventDefault();
                        toggle.click();
                        
                        // 聚焦第一个菜单项
                        const firstItem = menu.querySelector('.dropdown-item');
                        if (firstItem) firstItem.focus();
                    }
                });
                
                menu.addEventListener('keydown', (e) => {
                    const items = menu.querySelectorAll('.dropdown-item');
                    const currentIndex = Array.from(items).indexOf(document.activeElement);
                    
                    // 向下箭头键
                    if (e.key === 'ArrowDown' && currentIndex < items.length - 1) {
                        e.preventDefault();
                        items[currentIndex + 1].focus();
                    }
                    
                    // 向上箭头键
                    if (e.key === 'ArrowUp') {
                        e.preventDefault();
                        
                        if (currentIndex > 0) {
                            items[currentIndex - 1].focus();
                        } else {
                            toggle.focus();
                        }
                    }
                    
                    // ESC键关闭下拉菜单
                    if (e.key === 'Escape') {
                        e.preventDefault();
                        toggle.click();
                        toggle.focus();
                    }
                });
            });
            
            // 为所有表格添加行悬停效果
            document.querySelectorAll('table.table').forEach(table => {
                // 跳过已处理的表格
                if (table.dataset.enhanced) return;
                
                // 标记为已处理
                table.dataset.enhanced = 'true';
                
                // 添加悬停类
                if (!table.classList.contains('table-hover')) {
                    table.classList.add('table-hover');
                }
            });
        },
        
        /**
         * 移除页面加载动画
         */
        removePageLoader: function() {
            const loader = document.getElementById('page-loader');
            if (loader) {
                loader.classList.add('fade-out');
                setTimeout(() => {
                    loader.remove();
                }, 500);
            }
        },
        
        /**
         * 记录页面加载性能
         */
        logPerformance: function() {
            // 检查是否支持Performance API
            if (!window.performance || !window.performance.timing) return;
            
            // 等待所有资源加载完成
            setTimeout(() => {
                const timing = window.performance.timing;
                
                // 计算关键性能指标
                const pageLoadTime = timing.loadEventEnd - timing.navigationStart;
                const domReadyTime = timing.domComplete - timing.domLoading;
                const networkLatency = timing.responseEnd - timing.requestStart;
                const processingTime = timing.domComplete - timing.responseEnd;
                
                // 记录性能数据
                console.log('页面加载性能指标:');
                console.log(`总加载时间: ${pageLoadTime}ms`);
                console.log(`DOM处理时间: ${domReadyTime}ms`);
                console.log(`网络延迟: ${networkLatency}ms`);
                console.log(`页面处理时间: ${processingTime}ms`);
                
                // 如果有性能问题，在控制台中显示警告
                if (pageLoadTime > 3000) {
                    console.warn('页面加载时间过长，建议优化资源加载');
                }
                
                if (domReadyTime > 1000) {
                    console.warn('DOM处理时间过长，建议检查JavaScript执行效率');
                }
                
                // 发送性能数据到服务器（如果需要）
                // this.sendPerformanceData({
                //     pageLoadTime,
                //     domReadyTime,
                //     networkLatency,
                //     processingTime
                // });
            }, 0);
        },
        
        /**
         * 发送性能数据到服务器
         * @param {Object} data - 性能数据
         */
        sendPerformanceData: function(data) {
            // 使用Beacon API发送数据，不阻塞页面卸载
            if (navigator.sendBeacon) {
                const blob = new Blob([JSON.stringify(data)], { type: 'application/json' });
                navigator.sendBeacon('/api/performance', blob);
            } else {
                // 回退方案：使用异步XHR
                const xhr = new XMLHttpRequest();
                xhr.open('POST', '/api/performance', true);
                xhr.setRequestHeader('Content-Type', 'application/json');
                xhr.send(JSON.stringify(data));
            }
        },
        
        /**
         * 检查元素是否在视口中
         * @param {Element} el - 要检查的元素
         * @param {number} offset - 偏移量
         * @returns {boolean} - 是否在视口中
         */
        isInViewport: function(el, offset = 0) {
            const rect = el.getBoundingClientRect();
            return (
                rect.bottom >= 0 &&
                rect.right >= 0 &&
                rect.top <= (window.innerHeight + offset) &&
                rect.left <= window.innerWidth
            );
        },
        
        /**
         * 函数防抖
         * @param {Function} func - 要防抖的函数
         * @param {number} wait - 等待时间（毫秒）
         * @returns {Function} - 防抖后的函数
         */
        debounce: function(func, wait) {
            let timeout;
            return function() {
                const context = this;
                const args = arguments;
                clearTimeout(timeout);
                timeout = setTimeout(() => {
                    func.apply(context, args);
                }, wait);
            };
        },
        
        /**
         * 函数节流
         * @param {Function} func - 要节流的函数
         * @param {number} limit - 限制时间（毫秒）
         * @returns {Function} - 节流后的函数
         */
        throttle: function(func, limit) {
            let inThrottle;
            return function() {
                const context = this;
                const args = arguments;
                if (!inThrottle) {
                    func.apply(context, args);
                    inThrottle = true;
                    setTimeout(() => {
                        inThrottle = false;
                    }, limit);
                }
            };
        }
    };
    
    // 初始化性能优化
    PerformanceOptimizer.init();
    
    // 导出到全局作用域（可选）
    window.PerformanceOptimizer = PerformanceOptimizer;
})();