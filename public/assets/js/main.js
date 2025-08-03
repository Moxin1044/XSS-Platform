/**
 * XSS平台主JS文件
 */

$(document).ready(function() {
    // 确保Bootstrap 5下拉菜单正常工作
    var dropdownTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="dropdown"]'));
    dropdownTriggerList.map(function (dropdownTriggerEl) {
        return new bootstrap.Dropdown(dropdownTriggerEl);
    });
    
    // 自动隐藏提示消息
    setTimeout(function() {
        $('.alert-dismissible').alert('close');
    }, 5000);
    
    // 验证码刷新
    $('.captcha-refresh').on('click', function() {
        var captchaImg = $('.captcha-image');
        var src = captchaImg.attr('src');
        captchaImg.attr('src', src + '&refresh=' + new Date().getTime());
    });
    
    // 表单验证
    $('form.needs-validation').on('submit', function(event) {
        if (!this.checkValidity()) {
            event.preventDefault();
            event.stopPropagation();
        }
        
        $(this).addClass('was-validated');
    });
    
    // 确认删除对话框
    $('.confirm-delete').on('click', function(e) {
        e.preventDefault();
        var targetUrl = $(this).attr('href');
        
        if (confirm('确定要删除吗？此操作无法撤销。')) {
            window.location.href = targetUrl;
        }
    });
    
    // 复制到剪贴板
    $('.copy-to-clipboard').on('click', function() {
        var textToCopy = $(this).data('clipboard-text');
        var tempInput = $('<input>');
        
        $('body').append(tempInput);
        tempInput.val(textToCopy).select();
        document.execCommand('copy');
        tempInput.remove();
        
        // 显示复制成功提示
        var originalText = $(this).html();
        $(this).html('<i class="fas fa-check"></i> 已复制');
        
        var $this = $(this);
        setTimeout(function() {
            $this.html(originalText);
        }, 2000);
    });
    
    // 项目搜索
    $('#projectSearch').on('input', function() {
        var searchTerm = $(this).val().toLowerCase();
        
        $('.project-card').each(function() {
            var projectName = $(this).find('.card-title').text().toLowerCase();
            var projectDesc = $(this).find('.card-text').text().toLowerCase();
            
            if (projectName.indexOf(searchTerm) > -1 || projectDesc.indexOf(searchTerm) > -1) {
                $(this).parent().show();
            } else {
                $(this).parent().hide();
            }
        });
    });
    
    // 下载DOM数据的函数
    $(document).on('click', '#downloadDomBtn', function() {
        var domContent = $('#recordDom').text();
        if (!domContent) {
            alert('没有可下载的DOM数据');
            return;
        }
        
        var blob = new Blob([domContent], {type: 'text/html'});
        var url = URL.createObjectURL(blob);
        
        var a = document.createElement('a');
        a.href = url;
        a.download = 'dom_data_' + new Date().getTime() + '.html';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
    });
    
    // 存储原始数据的变量
    var originalLocalStorage = '';
    var originalSessionStorage = '';
    
    // 下载Local Storage数据的函数
    $(document).on('click', '#downloadLocalStorageBtn', function() {
        if (!originalLocalStorage) {
            alert('没有可下载的Local Storage数据');
            return;
        }
        
        try {
            var localStorageObj = JSON.parse(originalLocalStorage);
            var formattedContent = JSON.stringify(localStorageObj, null, 2);
            
            var blob = new Blob([formattedContent], {type: 'application/json'});
            var url = URL.createObjectURL(blob);
            
            var a = document.createElement('a');
            a.href = url;
            a.download = 'local_storage_data_' + new Date().getTime() + '.json';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
        } catch (e) {
            // 如果解析失败，直接下载原始内容
            var blob = new Blob([originalLocalStorage], {type: 'text/plain'});
            var url = URL.createObjectURL(blob);
            
            var a = document.createElement('a');
            a.href = url;
            a.download = 'local_storage_data_' + new Date().getTime() + '.txt';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
        }
    });
    
    // 下载Session Storage数据的函数
    $(document).on('click', '#downloadSessionStorageBtn', function() {
        if (!originalSessionStorage) {
            alert('没有可下载的Session Storage数据');
            return;
        }
        
        try {
            var sessionStorageObj = JSON.parse(originalSessionStorage);
            var formattedContent = JSON.stringify(sessionStorageObj, null, 2);
            
            var blob = new Blob([formattedContent], {type: 'application/json'});
            var url = URL.createObjectURL(blob);
            
            var a = document.createElement('a');
            a.href = url;
            a.download = 'session_storage_data_' + new Date().getTime() + '.json';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
        } catch (e) {
            // 如果解析失败，直接下载原始内容
            var blob = new Blob([originalSessionStorage], {type: 'text/plain'});
            var url = URL.createObjectURL(blob);
            
            var a = document.createElement('a');
            a.href = url;
            a.download = 'session_storage_data_' + new Date().getTime() + '.txt';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
        }
    });
    
    // XSS记录详情模态框
    $('.view-record').on('click', function() {
        var recordId = $(this).data('record-id');
        
        // 通过AJAX获取记录详情
        $.ajax({
            url: 'ajax/get_record.php',
            type: 'GET',
            data: {id: recordId},
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    $('#recordModal .modal-title').text('记录详情 #' + recordId);
                    $('#recordIp').text(response.data.ip);
                    $('#recordUrl').text(response.data.url);
                    $('#recordReferer').text(response.data.referer || '无');
                    $('#recordUserAgent').text(response.data.user_agent || '无');
                    $('#recordTime').text(response.data.created_at);
                    
                    // 处理Cookie内容 - 安全展示，防止XSS
                    if (response.data.cookies) {
                        try {
                            var cookiesObj = JSON.parse(response.data.cookies);
                            var cookiesHtml = '<pre class="mb-0">';
                            for (var key in cookiesObj) {
                                cookiesHtml += key + ' = ' + $('<div>').text(cookiesObj[key]).html() + '\n';
                            }
                            cookiesHtml += '</pre>';
                            $('#recordCookies').html(cookiesHtml);
                        } catch (e) {
                            // 如果解析失败，直接显示转义后的内容
                            var escapedCookies = $('<div>').text(response.data.cookies).html();
                            $('#recordCookies').html('<pre class="mb-0">' + escapedCookies + '</pre>');
                        }
                        $('#cookiesSection').show();
                    } else {
                        $('#cookiesSection').hide();
                    }
                    
                    // DOM数据存储到隐藏元素中，供下载按钮使用
                    if (response.data.dom) {
                        $('#recordDom').text(response.data.dom);
                        $('#domSection').show();
                    } else {
                        $('#domSection').hide();
                    }
                    
                    // 处理Local Storage数据
                    if (response.data.local_storage) {
                        try {
                            // 保存原始数据用于下载
                            originalLocalStorage = response.data.local_storage;
                            
                            var localStorageObj = JSON.parse(response.data.local_storage);
                            var localStorageHtml = '<pre class="mb-0">';
                            for (var key in localStorageObj) {
                                localStorageHtml += key + ' = ' + $('<div>').text(localStorageObj[key]).html() + '\n';
                            }
                            localStorageHtml += '</pre>';
                            $('#recordLocalStorage').html(localStorageHtml);
                            $('#localStorageSection').show();
                        } catch (e) {
                            // 即使解析失败，也保存原始数据并显示下载按钮
                            originalLocalStorage = response.data.local_storage;
                            $('#recordLocalStorage').html('<pre class="mb-0">数据格式无法解析，请下载查看</pre>');
                            $('#localStorageSection').show();
                        }
                    } else {
                        originalLocalStorage = '';
                        $('#localStorageSection').hide();
                    }
                    
                    // 处理Session Storage数据
                    if (response.data.session_storage) {
                        try {
                            // 保存原始数据用于下载
                            originalSessionStorage = response.data.session_storage;
                            
                            var sessionStorageObj = JSON.parse(response.data.session_storage);
                            var sessionStorageHtml = '<pre class="mb-0">';
                            for (var key in sessionStorageObj) {
                                sessionStorageHtml += key + ' = ' + $('<div>').text(sessionStorageObj[key]).html() + '\n';
                            }
                            sessionStorageHtml += '</pre>';
                            $('#recordSessionStorage').html(sessionStorageHtml);
                            $('#sessionStorageSection').show();
                        } catch (e) {
                            // 即使解析失败，也保存原始数据并显示下载按钮
                            originalSessionStorage = response.data.session_storage;
                            $('#recordSessionStorage').html('<pre class="mb-0">数据格式无法解析，请下载查看</pre>');
                            $('#sessionStorageSection').show();
                        }
                    } else {
                        $('#sessionStorageSection').hide();
                    }
                    
                    // 处理表单数据
                    if (response.data.form_data) {
                        try {
                            var formDataObj = JSON.parse(response.data.form_data);
                            var formDataHtml = '<pre class="mb-0">';
                            for (var key in formDataObj) {
                                formDataHtml += key + ' = ' + $('<div>').text(formDataObj[key]).html() + '\n';
                            }
                            formDataHtml += '</pre>';
                            $('#recordFormData').html(formDataHtml);
                            $('#formDataSection').show();
                        } catch (e) {
                            $('#formDataSection').hide();
                        }
                    } else {
                        $('#formDataSection').hide();
                    }
                    
                    // 设置标记为已读按钮的记录ID
                    $('#modalMarkAsRead').data('record-id', recordId);
                    
                    $('#recordModal').modal('show');
                } else {
                    alert('获取记录详情失败: ' + response.message);
                }
            },
            error: function() {
                alert('获取记录详情时发生错误');
            }
        });
    });
    
    // 标记记录为已读
    $('.mark-as-read').on('click', function() {
        var recordId = $(this).data('record-id');
        var $recordRow = $(this).closest('tr');
        
        $.ajax({
            url: 'ajax/mark_read.php',
            type: 'POST',
            data: {
                id: recordId,
                csrf_token: $('meta[name="csrf-token"]').attr('content')
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    $recordRow.removeClass('table-warning');
                    $('.mark-as-read[data-record-id="' + recordId + '"]').hide();
                } else {
                    alert('标记失败: ' + response.message);
                }
            },
            error: function() {
                alert('标记时发生错误');
            }
        });
    });
});