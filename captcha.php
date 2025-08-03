<?php
// 引入配置文件
// 在Docker环境中使用config.docker.php，否则使用config.php
if (getenv('DB_HOST')) {
    require_once __DIR__ . '/config/config.docker.php';
} else {
    require_once __DIR__ . '/config/config.php';
}

// 引入必要的类
require_once 'classes/Database.php';
require_once 'classes/Session.php';
require_once 'classes/Captcha.php';

// 初始化会话
Session::init();

// 生成验证码
$captchaModel = new Captcha();
$captcha = $captchaModel->generate();

// 如果验证码未启用，返回空白图片
if(!$captcha['enabled']) {
    header('Content-Type: image/png');
    $image = imagecreatetruecolor(120, 40);
    $bgColor = imagecolorallocate($image, 255, 255, 255);
    imagefill($image, 0, 0, $bgColor);
    imagepng($image);
    imagedestroy($image);
    exit;
}

// 如果验证码生成失败，返回错误图片
if(!$captcha['success']) {
    header('Content-Type: image/png');
    $image = imagecreatetruecolor(120, 40);
    $bgColor = imagecolorallocate($image, 255, 0, 0);
    $textColor = imagecolorallocate($image, 255, 255, 255);
    imagefill($image, 0, 0, $bgColor);
    imagestring($image, 5, 10, 10, 'Error', $textColor);
    imagepng($image);
    imagedestroy($image);
    exit;
}

// 输出验证码图片
header('Content-Type: image/png');
echo base64_decode(substr($captcha['image'], strpos($captcha['image'], ',') + 1));