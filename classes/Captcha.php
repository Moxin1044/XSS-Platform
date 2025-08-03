<?php
class Captcha {
    private $db;
    private $width = 120;
    private $height = 40;
    private $length = 4;
    private $fontSize = 20;
    private $expireTime = 300; // 5分钟过期
    
    public function __construct() {
        $this->db = new Database();
    }
    
    // 生成验证码
    public function generate() {
        try {
            // 检查验证码是否启用
            $this->db->query('SELECT setting_value FROM settings WHERE setting_key = "captcha_enabled"');
            $setting = $this->db->single();
            
            if(!$setting || $setting['setting_value'] != '1') {
                return ['enabled' => false];
            }
            
            // 生成随机验证码
            $code = $this->generateRandomCode();
            
            // 保存到数据库
            $sessionId = session_id();
            $expiresAt = date('Y-m-d H:i:s', time() + $this->expireTime);
            
            try {
                // 删除旧的验证码
                $this->db->query('DELETE FROM captcha_records WHERE session_id = :session_id');
                $this->db->bind(':session_id', $sessionId);
                $this->db->execute();
            } catch (Exception $e) {
                // 如果表不存在，则忽略错误
                error_log('Captcha表可能不存在: ' . $e->getMessage());
            }
            
            // 插入新的验证码
            try {
                $this->db->query('INSERT INTO captcha_records (session_id, code, expires_at) VALUES (:session_id, :code, :expires_at)');
                $this->db->bind(':session_id', $sessionId);
                $this->db->bind(':code', $code);
                $this->db->bind(':expires_at', $expiresAt);
                
                if(!$this->db->execute()) {
                    return ['enabled' => true, 'success' => false, 'message' => '验证码生成失败'];
                }
            } catch (Exception $e) {
                // 如果表不存在，则返回错误
                error_log('Captcha表可能不存在: ' . $e->getMessage());
                return ['enabled' => true, 'success' => false, 'message' => '验证码系统未正确设置'];
            }
            
            // 生成图片
            $image = $this->generateImage($code);
            
            return [
                'enabled' => true,
                'success' => true,
                'image' => $image
            ];
        } catch (Exception $e) {
            error_log('验证码生成错误: ' . $e->getMessage());
            return ['enabled' => true, 'success' => false, 'message' => '验证码生成错误'];
        }
    }
    
    // 验证验证码
    public function verify($inputCode) {
        // 检查验证码是否启用
        $this->db->query('SELECT setting_value FROM settings WHERE setting_key = "captcha_enabled"');
        $setting = $this->db->single();
        
        if(!$setting || $setting['setting_value'] != '1') {
            return true; // 如果验证码未启用，直接返回验证成功
        }
        
        if(empty($inputCode)) {
            return false;
        }
        
        $sessionId = session_id();
        
        // 获取验证码记录
        $this->db->query('SELECT code, expires_at FROM captcha_records WHERE session_id = :session_id');
        $this->db->bind(':session_id', $sessionId);
        
        $record = $this->db->single();
        
        if(!$record) {
            return false;
        }
        
        // 检查是否过期
        if(strtotime($record['expires_at']) < time()) {
            // 删除过期记录
            $this->db->query('DELETE FROM captcha_records WHERE session_id = :session_id');
            $this->db->bind(':session_id', $sessionId);
            $this->db->execute();
            
            return false;
        }
        
        // 验证码比较（不区分大小写）
        $result = strtolower($record['code']) === strtolower($inputCode);
        
        // 验证后删除记录（无论成功与否）
        $this->db->query('DELETE FROM captcha_records WHERE session_id = :session_id');
        $this->db->bind(':session_id', $sessionId);
        $this->db->execute();
        
        return $result;
    }
    
    // 生成随机验证码
    private function generateRandomCode() {
        $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $code = '';
        
        for($i = 0; $i < $this->length; $i++) {
            $code .= $characters[rand(0, strlen($characters) - 1)];
        }
        
        return $code;
    }
    
    // 生成验证码图片
    private function generateImage($code) {
        // 创建图片
        $image = imagecreatetruecolor($this->width, $this->height);
        
        // 设置背景色
        $bgColor = imagecolorallocate($image, 30, 43, 76); // 深蓝色背景
        imagefill($image, 0, 0, $bgColor);
        
        // 添加干扰线
        for($i = 0; $i < 6; $i++) {
            $lineColor = imagecolorallocate($image, 74, 144, 226); // 浅蓝色线条
            imageline($image, rand(0, $this->width), rand(0, $this->height), rand(0, $this->width), rand(0, $this->height), $lineColor);
        }
        
        // 添加干扰点
        for($i = 0; $i < 50; $i++) {
            $pointColor = imagecolorallocate($image, 255, 255, 255); // 白色点
            imagesetpixel($image, rand(0, $this->width), rand(0, $this->height), $pointColor);
        }
        
        // 添加文字
        $textColor = imagecolorallocate($image, 255, 255, 255); // 白色文字
        
        // 计算每个字符的位置
        $spacing = $this->width / ($this->length + 1);
        
        for($i = 0; $i < $this->length; $i++) {
            $x = ($i + 1) * $spacing - $this->fontSize / 2;
            $y = $this->height / 2 + $this->fontSize / 2;
            $angle = rand(-15, 15); // 随机旋转角度
            
            // 检查字体文件是否存在，如果不存在则使用默认方法
            $fontFile = APP_ROOT . '/public/assets/fonts/arial.ttf';
            if(file_exists($fontFile)) {
                imagettftext($image, $this->fontSize, $angle, $x, $y, $textColor, $fontFile, $code[$i]);
            } else {
                // 使用默认字体
                imagestring($image, 5, $x, $y - 10, $code[$i], $textColor);
            }
        }
        
        // 输出图片
        ob_start();
        imagepng($image);
        $imageData = ob_get_clean();
        
        // 释放内存
        imagedestroy($image);
        
        // 返回Base64编码的图片
        return 'data:image/png;base64,' . base64_encode($imageData);
    }
}