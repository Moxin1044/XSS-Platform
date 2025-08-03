/**
 * XSS平台响应式测试脚本
 * 用于检查页面在不同设备尺寸下的响应式布局
 */

// 设备尺寸配置
const deviceSizes = {
    mobile: {
        width: 375,
        height: 667,
        name: '手机'
    },
    tablet: {
        width: 768,
        height: 1024,
        name: '平板'
    },
    laptop: {
        width: 1366,
        height: 768,
        name: '笔记本'
    },
    desktop: {
        width: 1920,
        height: 1080,
        name: '桌面'
    }
};

// 当前设备尺寸
let currentDevice = null;

// 创建响应式测试工具栏
function createResponsiveToolbar() {
    // 检查是否已存在工具栏
    if (document.getElementById('responsive-test-toolbar')) {
        return;
    }
    
    // 创建工具栏容器
    const toolbar = document.createElement('div');
    toolbar.id = 'responsive-test-toolbar';
    toolbar.style.position = 'fixed';
    toolbar.style.bottom = '0';
    toolbar.style.left = '0';
    toolbar.style.right = '0';
    toolbar.style.backgroundColor = 'rgba(10, 38, 71, 0.9)';
    toolbar.style.color = '#fff';
    toolbar.style.padding = '10px';
    toolbar.style.zIndex = '9999';
    toolbar.style.display = 'flex';
    toolbar.style.justifyContent = 'space-between';
    toolbar.style.alignItems = 'center';
    toolbar.style.boxShadow = '0 -2px 10px rgba(0, 0, 0, 0.2)';
    
    // 创建设备选择器
    const deviceSelector = document.createElement('div');
    deviceSelector.style.display = 'flex';
    deviceSelector.style.gap = '10px';
    
    // 添加设备按钮
    Object.keys(deviceSizes).forEach(device => {
        const button = document.createElement('button');
        button.textContent = deviceSizes[device].name;
        button.className = 'btn btn-sm';
        button.classList.add(device === 'desktop' ? 'btn-primary' : 'btn-outline-light');
        button.dataset.device = device;
        button.addEventListener('click', () => switchDevice(device));
        deviceSelector.appendChild(button);
    });
    
    // 创建信息显示区域
    const infoDisplay = document.createElement('div');
    infoDisplay.id = 'responsive-info';
    infoDisplay.style.fontSize = '14px';
    
    // 创建关闭按钮
    const closeButton = document.createElement('button');
    closeButton.textContent = '关闭测试';
    closeButton.className = 'btn btn-sm btn-danger';
    closeButton.addEventListener('click', () => {
        document.body.removeChild(toolbar);
        if (currentDevice) {
            resetViewport();
        }
    });
    
    // 组装工具栏
    toolbar.appendChild(deviceSelector);
    toolbar.appendChild(infoDisplay);
    toolbar.appendChild(closeButton);
    
    // 添加到页面
    document.body.appendChild(toolbar);
    
    // 默认显示当前视口信息
    updateViewportInfo();
}

// 切换设备尺寸
function switchDevice(device) {
    // 重置按钮样式
    const buttons = document.querySelectorAll('#responsive-test-toolbar button[data-device]');
    buttons.forEach(btn => {
        btn.classList.remove('btn-primary');
        btn.classList.add('btn-outline-light');
    });
    
    // 高亮当前设备按钮
    const activeButton = document.querySelector(`#responsive-test-toolbar button[data-device="${device}"]`);
    if (activeButton) {
        activeButton.classList.remove('btn-outline-light');
        activeButton.classList.add('btn-primary');
    }
    
    if (device === 'desktop') {
        resetViewport();
        currentDevice = null;
    } else {
        // 设置视口大小
        const meta = document.querySelector('meta[name="viewport"]');
        if (!meta) {
            const newMeta = document.createElement('meta');
            newMeta.name = 'viewport';
            newMeta.content = 'width=device-width, initial-scale=1.0';
            document.head.appendChild(newMeta);
        }
        
        // 应用设备尺寸
        currentDevice = deviceSizes[device];
        document.body.style.width = `${currentDevice.width}px`;
        document.body.style.margin = '0 auto';
        document.body.style.boxShadow = '0 0 10px rgba(0, 0, 0, 0.5)';
        document.body.style.height = `calc(100vh - 50px)`;
        document.body.style.overflowX = 'hidden';
        document.body.style.position = 'relative';
        document.documentElement.style.backgroundColor = '#f0f0f0';
    }
    
    // 更新视口信息
    updateViewportInfo();
}

// 重置视口
function resetViewport() {
    document.body.style.width = '';
    document.body.style.margin = '';
    document.body.style.boxShadow = '';
    document.body.style.height = '';
    document.body.style.overflowX = '';
    document.body.style.position = '';
    document.documentElement.style.backgroundColor = '';
}

// 更新视口信息
function updateViewportInfo() {
    const infoDisplay = document.getElementById('responsive-info');
    if (!infoDisplay) return;
    
    const width = currentDevice ? currentDevice.width : window.innerWidth;
    const height = currentDevice ? currentDevice.height : window.innerHeight;
    const deviceName = currentDevice ? currentDevice.name : '当前窗口';
    
    infoDisplay.innerHTML = `
        <span class="badge bg-info me-2">设备: ${deviceName}</span>
        <span class="badge bg-light text-dark">尺寸: ${width}×${height}px</span>
    `;
    
    // 检查响应式问题
    checkResponsiveIssues(width);
}

// 检查响应式问题
function checkResponsiveIssues(width) {
    const issues = [];
    
    // 检查水平溢出
    if (document.body.scrollWidth > width) {
        issues.push('页面存在水平溢出，请检查宽度溢出的元素');
    }
    
    // 检查小屏幕上的文本是否过小
    if (width < 768) {
        const smallTexts = Array.from(document.querySelectorAll('p, span, div, td')).filter(el => {
            const fontSize = window.getComputedStyle(el).fontSize;
            return parseFloat(fontSize) < 12 && el.textContent.trim().length > 0;
        });
        
        if (smallTexts.length > 0) {
            issues.push(`发现 ${smallTexts.length} 个文本元素在小屏幕上字体过小（<12px）`);
        }
    }
    
    // 检查表格是否有响应式处理
    const tables = document.querySelectorAll('table');
    if (tables.length > 0 && width < 768) {
        const nonResponsiveTables = Array.from(tables).filter(table => {
            const parent = table.parentElement;
            return !parent.classList.contains('table-responsive');
        });
        
        if (nonResponsiveTables.length > 0) {
            issues.push(`发现 ${nonResponsiveTables.length} 个表格未使用响应式容器包装`);
        }
    }
    
    // 显示问题
    if (issues.length > 0) {
        console.warn('响应式问题检测结果:', issues);
        
        // 在页面上显示警告
        let warningEl = document.getElementById('responsive-warnings');
        if (!warningEl) {
            warningEl = document.createElement('div');
            warningEl.id = 'responsive-warnings';
            warningEl.style.position = 'fixed';
            warningEl.style.top = '10px';
            warningEl.style.right = '10px';
            warningEl.style.maxWidth = '300px';
            warningEl.style.zIndex = '10000';
            document.body.appendChild(warningEl);
        }
        
        warningEl.innerHTML = `
            <div class="alert alert-warning">
                <h6><i class="bi bi-exclamation-triangle-fill me-2"></i>响应式问题</h6>
                <ul class="mb-0 ps-3">
                    ${issues.map(issue => `<li>${issue}</li>`).join('')}
                </ul>
            </div>
        `;
    } else {
        // 清除警告
        const warningEl = document.getElementById('responsive-warnings');
        if (warningEl) {
            warningEl.remove();
        }
    }
}

// 监听窗口大小变化
window.addEventListener('resize', () => {
    if (!currentDevice) {
        updateViewportInfo();
    }
});

// 初始化响应式测试
function initResponsiveTest() {
    createResponsiveToolbar();
}

// 添加启动测试的快捷键 (Ctrl+Shift+R)
document.addEventListener('keydown', (e) => {
    if (e.ctrlKey && e.shiftKey && e.key === 'R') {
        e.preventDefault();
        initResponsiveTest();
    }
});

// // 添加测试按钮到页面
// document.addEventListener('DOMContentLoaded', () => {
//     // 创建测试按钮
//     const testButton = document.createElement('button');
//     testButton.textContent = '响应式测试';
//     testButton.className = 'btn btn-sm btn-primary position-fixed';
//     testButton.style.bottom = '20px';
//     testButton.style.right = '20px';
//     testButton.style.zIndex = '9998';
//     testButton.style.opacity = '0.7';
//     testButton.addEventListener('mouseenter', () => {
//         testButton.style.opacity = '1';
//     });
//     testButton.addEventListener('mouseleave', () => {
//         testButton.style.opacity = '0.7';
//     });
//     testButton.addEventListener('click', initResponsiveTest);
    
//     // 添加到页面
//     document.body.appendChild(testButton);
// });

// 导出测试函数
window.responsiveTest = {
    init: initResponsiveTest,
    switchDevice: switchDevice,
    resetViewport: resetViewport
};