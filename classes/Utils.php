<?php
class Utils {
    // 获取客户端真实IP地址
    public static function getClientIP() {
        $ip = '';
        
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
        } else {
            $ip = $_SERVER['REMOTE_ADDR'];
        }
        
        return $ip;
    }
    
    // 过滤和清理输入数据
    public static function sanitizeInput($data) {
        if(is_array($data)) {
            foreach($data as $key => $value) {
                $data[$key] = self::sanitizeInput($value);
            }
        } else {
            $data = trim(htmlspecialchars($data, ENT_QUOTES, 'UTF-8'));
        }
        
        return $data;
    }
    
    // 生成随机字符串
    public static function generateRandomString($length = 10) {
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $randomString = '';
        
        for ($i = 0; $i < $length; $i++) {
            $randomString .= $characters[rand(0, strlen($characters) - 1)];
        }
        
        return $randomString;
    }
    
    // 格式化日期时间
    public static function formatDateTime($dateTime, $format = 'Y-m-d H:i:s') {
        $dt = new DateTime($dateTime);
        return $dt->format($format);
    }
    
    // 计算时间差（友好显示）
    public static function timeAgo($dateTime) {
        $timestamp = strtotime($dateTime);
        $difference = time() - $timestamp;
        
        if($difference < 60) {
            return '刚刚';
        } elseif($difference < 3600) {
            return floor($difference / 60) . '分钟前';
        } elseif($difference < 86400) {
            return floor($difference / 3600) . '小时前';
        } elseif($difference < 2592000) {
            return floor($difference / 86400) . '天前';
        } elseif($difference < 31536000) {
            return floor($difference / 2592000) . '个月前';
        } else {
            return floor($difference / 31536000) . '年前';
        }
    }
    
    // 截断文本
    public static function truncateText($text, $length = 100, $suffix = '...') {
        if(mb_strlen($text) <= $length) {
            return $text;
        }
        
        return mb_substr($text, 0, $length) . $suffix;
    }
    
    // 生成分页链接
    public static function generatePagination($currentPage, $totalPages, $urlPattern) {
        $links = '';
        
        // 上一页链接
        if($currentPage > 1) {
            $links .= '<li class="page-item"><a class="page-link" href="' . sprintf($urlPattern, $currentPage - 1) . '">上一页</a></li>';
        } else {
            $links .= '<li class="page-item disabled"><a class="page-link" href="#">上一页</a></li>';
        }
        
        // 页码链接
        $startPage = max(1, $currentPage - 2);
        $endPage = min($totalPages, $currentPage + 2);
        
        if($startPage > 1) {
            $links .= '<li class="page-item"><a class="page-link" href="' . sprintf($urlPattern, 1) . '">1</a></li>';
            if($startPage > 2) {
                $links .= '<li class="page-item disabled"><a class="page-link" href="#">...</a></li>';
            }
        }
        
        for($i = $startPage; $i <= $endPage; $i++) {
            if($i == $currentPage) {
                $links .= '<li class="page-item active"><a class="page-link" href="#">' . $i . '</a></li>';
            } else {
                $links .= '<li class="page-item"><a class="page-link" href="' . sprintf($urlPattern, $i) . '">' . $i . '</a></li>';
            }
        }
        
        if($endPage < $totalPages) {
            if($endPage < $totalPages - 1) {
                $links .= '<li class="page-item disabled"><a class="page-link" href="#">...</a></li>';
            }
            $links .= '<li class="page-item"><a class="page-link" href="' . sprintf($urlPattern, $totalPages) . '">' . $totalPages . '</a></li>';
        }
        
        // 下一页链接
        if($currentPage < $totalPages) {
            $links .= '<li class="page-item"><a class="page-link" href="' . sprintf($urlPattern, $currentPage + 1) . '">下一页</a></li>';
        } else {
            $links .= '<li class="page-item disabled"><a class="page-link" href="#">下一页</a></li>';
        }
        
        return '<ul class="pagination">' . $links . '</ul>';
    }
    
    // 检查文件扩展名是否允许
    public static function isAllowedFileExtension($filename, $allowedExtensions) {
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        return in_array($extension, $allowedExtensions);
    }
    
    // 生成安全的文件名
    public static function generateSafeFilename($filename) {
        // 移除非法字符
        $filename = preg_replace('/[^\w\.-]/i', '', $filename);
        
        // 添加时间戳前缀，避免文件名冲突
        return time() . '_' . $filename;
    }
    
    // 检查字符串是否为有效的JSON
    public static function isValidJson($string) {
        json_decode($string);
        return (json_last_error() == JSON_ERROR_NONE);
    }
    
    // 将对象转换为数组
    public static function objectToArray($object) {
        return json_decode(json_encode($object), true);
    }
    
    // 检查URL是否有效
    public static function isValidUrl($url) {
        return filter_var($url, FILTER_VALIDATE_URL) !== false;
    }
    
    // 检查邮箱是否有效
    public static function isValidEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
    
    // 获取文件大小的友好显示
    public static function formatFileSize($bytes) {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        
        $bytes /= pow(1024, $pow);
        
        return round($bytes, 2) . ' ' . $units[$pow];
    }
    
    // 检查是否为AJAX请求
    public static function isAjaxRequest() {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
    }
    
    // 重定向到指定URL
    public static function redirect($url) {
        header('Location: ' . $url);
        exit;
    }
    
    // 输出JSON响应
    public static function jsonResponse($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
}