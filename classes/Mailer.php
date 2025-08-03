<?php
// 引入PHPMailer库
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class Mailer {
    private static $db;
    
    // 初始化数据库连接
    private static function init() {
        if(!self::$db) {
            self::$db = new Database();
        }
    }
    
    // 获取SMTP设置
    private static function getSmtpSettings() {
        self::init();
        
        self::$db->query('SELECT setting_key, setting_value FROM settings WHERE setting_key IN ("smtp_host", "smtp_port", "smtp_username", "smtp_password", "smtp_from_email", "smtp_from_name")');
        
        $settings = self::$db->resultSet();
        $result = [];
        
        foreach($settings as $setting) {
            $result[$setting['setting_key']] = $setting['setting_value'];
        }
        
        return $result;
    }
    
    // 发送邮件
    public static function send($to, $subject, $body, $isHtml = false) {
        // 获取SMTP设置
        $settings = self::getSmtpSettings();
        
        // 检查必要设置是否存在
        if(empty($settings['smtp_host']) || empty($settings['smtp_username']) || empty($settings['smtp_password'])) {
            return ['success' => false, 'message' => 'SMTP设置不完整'];
        }
        
        // 创建PHPMailer实例
        $mail = new PHPMailer(true);
        
        try {
            // 服务器设置
            $mail->isSMTP();
            $mail->Host = $settings['smtp_host'];
            $mail->SMTPAuth = true;
            $mail->Username = $settings['smtp_username'];
            $mail->Password = $settings['smtp_password'];
            $mail->SMTPSecure = 'tls';
            $mail->Port = $settings['smtp_port'] ?? 587;
            $mail->CharSet = 'UTF-8';
            
            // 发件人
            $mail->setFrom($settings['smtp_from_email'], $settings['smtp_from_name'] ?? 'XSS Platform');
            
            // 收件人
            $mail->addAddress($to);
            
            // 内容
            $mail->isHTML($isHtml);
            $mail->Subject = $subject;
            $mail->Body = $body;
            
            if(!$isHtml) {
                $mail->AltBody = $body;
            }
            
            $mail->send();
            return ['success' => true];
        } catch (Exception $e) {
            return ['success' => false, 'message' => '邮件发送失败: ' . $mail->ErrorInfo];
        }
    }
    

    

    

}