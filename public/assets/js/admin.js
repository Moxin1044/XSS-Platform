/**
 * XSS平台后台管理系统JS文件
 */

$(document).ready(function() {
    // 查看记录详情
    $(document).on('click', '.view-record', function() {
        var recordId = $(this).data('record-id');
        
        // 显示加载中状态
        $('#recordCookies').html('<tr><td colspan="2" class="text-center">加载中...</td></tr>');
        $('#recordDomPreview').text('加载中...');
        $('#recordFormData').html('<tr><td colspan="3" class="text-center">加载中...</td></tr>');
        
        // 设置标记为已读按钮的记录ID
        $('#modalMarkAsRead').data('record-id', recordId);
        
        // 显示模态框
        var recordModal = new bootstrap.Modal(document.getElementById('recordModal'));
        recordModal.show();
        
        // 获取记录详情
        $.ajax({
            url: 'ajax/get_record.php',
            type: 'GET',
            data: {
                id: recordId
            },
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            dataType: 'json',
            success: function(response) {
                if(response.success) {
                    var data = response.data;
                    
                    // 更新基本信息
                    $('#recordIp').text(data.ip || '无');
                    $('#recordTime').text(data.created_at || '无');
                    $('#recordProject').text(data.project_name || '无');
                    $('#recordStatus').text(data.status || '未读');
                    $('#recordUrl').text(data.url || '无');
                    $('#recordReferer').text(data.referer || '无');
                    $('#recordUserAgent').text(data.user_agent || '无');
                    $('#recordBrowser').text(data.browser || '未知');
                    $('#recordOS').text(data.os || '未知');
                    $('#recordScreenSize').text(data.screen_size || '未知');
                    $('#recordLanguage').text(data.language || '未知');
                    
                    // 处理Cookies
                    if(data.cookies && data.cookies.trim() !== '') {
                        try {
                            var cookiesObj = JSON.parse(data.cookies);
                            var cookiesHtml = '';
                            
                            for(var key in cookiesObj) {
                                cookiesHtml += '<tr>';
                                cookiesHtml += '<td>' + key + '</td>';
                                cookiesHtml += '<td>' + cookiesObj[key] + '</td>';
                                cookiesHtml += '</tr>';
                            }
                            
                            if(cookiesHtml === '') {
                                cookiesHtml = '<tr><td colspan="2" class="text-center">无Cookie数据</td></tr>';
                            }
                            
                            $('#recordCookies').html(cookiesHtml);
                        } catch(e) {
                            $('#recordCookies').html('<tr><td colspan="2" class="text-center">Cookie数据格式错误</td></tr>');
                        }
                    } else {
                        $('#recordCookies').html('<tr><td colspan="2" class="text-center">无Cookie数据</td></tr>');
                    }
                    
                    // 处理DOM内容
                    if(data.dom) {
                        try {
                            var domPreview = data.dom.substring(0, 500) + (data.dom.length > 500 ? '...' : '');
                            $('#recordDomPreview').text(domPreview);
                            $('#recordDom').html(data.dom);
                            $('#downloadDomBtn').data('content', data.dom);
                        } catch(e) {
                            $('#recordDomPreview').text('DOM数据加载失败');
                        }
                    } else {
                        $('#recordDomPreview').text('无DOM数据');
                    }
                    
                    // 处理Local Storage
                    if(data.local_storage) {
                        $('#recordLocalStorage').attr('data-raw', data.local_storage);
                        $('#downloadLocalStorageBtn').data('content', data.local_storage);
                    } else {
                        $('#recordLocalStorage').attr('data-raw', '{}');
                    }
                    
                    // 处理Session Storage
                    if(data.session_storage) {
                        $('#recordSessionStorage').attr('data-raw', data.session_storage);
                        $('#downloadSessionStorageBtn').data('content', data.session_storage);
                    } else {
                        $('#recordSessionStorage').attr('data-raw', '{}');
                    }
                    
                    // 处理表单数据
                    if(data.form_data && data.form_data.trim() !== '') {
                        try {
                            var formDataObj = JSON.parse(data.form_data);
                            var formDataHtml = '';
                            
                            for(var formId in formDataObj) {
                                var formFields = formDataObj[formId];
                                var isFirstField = true;
                                
                                for(var fieldName in formFields) {
                                    formDataHtml += '<tr>';
                                    
                                    if(isFirstField) {
                                        formDataHtml += '<td rowspan="' + Object.keys(formFields).length + '">' + formId + '</td>';
                                        isFirstField = false;
                                    }
                                    
                                    formDataHtml += '<td>' + fieldName + '</td>';
                                    formDataHtml += '<td>' + formFields[fieldName] + '</td>';
                                    formDataHtml += '</tr>';
                                }
                            }
                            
                            if(formDataHtml === '') {
                                formDataHtml = '<tr><td colspan="3" class="text-center">无表单数据</td></tr>';
                            }
                            
                            $('#recordFormData').html(formDataHtml);
                        } catch(e) {
                            $('#recordFormData').html('<tr><td colspan="3" class="text-center">表单数据格式错误</td></tr>');
                        }
                    } else {
                        $('#recordFormData').html('<tr><td colspan="3" class="text-center">无表单数据</td></tr>');
                    }
                    
                } else {
                    // 显示错误信息
                    $('#recordModal .modal-body').html('<div class="alert alert-danger">加载记录失败: ' + response.message + '</div>');
                }
            },
            error: function() {
                $('#recordModal .modal-body').html('<div class="alert alert-danger">加载记录时发生错误</div>');
            }
        });
    });
    
    // 确认删除
    $('.confirm-delete').on('click', function(e) {
        if(!confirm('确定要删除吗？此操作无法撤销。')) {
            e.preventDefault();
        }
    });
    
    // 批量操作
    $('#selectAll').on('change', function() {
        $('.record-checkbox').prop('checked', $(this).prop('checked'));
        updateBulkActionButtons();
    });
    
    $(document).on('change', '.record-checkbox', function() {
        updateBulkActionButtons();
    });
    
    function updateBulkActionButtons() {
        var checkedCount = $('.record-checkbox:checked').length;
        if(checkedCount > 0) {
            $('.bulk-action-btn').prop('disabled', false);
            $('.selected-count').text(checkedCount);
        } else {
            $('.bulk-action-btn').prop('disabled', true);
            $('.selected-count').text('0');
        }
    }
    
    // 复制到剪贴板
    $('.copy-to-clipboard').on('click', function() {
        var text = $(this).data('clipboard-text');
        var tempInput = $('<input>');
        $('body').append(tempInput);
        tempInput.val(text).select();
        document.execCommand('copy');
        tempInput.remove();
        
        // 显示提示
        var btn = $(this);
        var originalText = btn.html();
        btn.html('<i class="fas fa-check"></i> 已复制');
        setTimeout(function() {
            btn.html(originalText);
        }, 2000);
    });
    
    // 下载内容
    $(document).on('click', '#downloadDomBtn', function() {
        var content = $('#recordDom').html();
        var fileName = 'dom_content.html';
        downloadContent(content, fileName);
    });
    
    $(document).on('click', '#downloadLocalStorageBtn', function() {
        var content = $('#recordLocalStorage').attr('data-raw');
        var fileName = 'local_storage.json';
        downloadContent(content, fileName);
    });
    
    $(document).on('click', '#downloadSessionStorageBtn', function() {
        var content = $('#recordSessionStorage').attr('data-raw');
        var fileName = 'session_storage.json';
        downloadContent(content, fileName);
    });
    
    // 通用下载函数
    function downloadContent(content, fileName) {
        var blob = new Blob([content], {type: 'text/plain'});
        var link = document.createElement('a');
        link.href = window.URL.createObjectURL(blob);
        link.download = fileName;
        link.click();
        
        // 释放URL对象
        window.URL.revokeObjectURL(link.href);
    }
    
    // SMTP测试功能已移除
});