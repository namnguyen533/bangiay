<?php

/**
 * Cấu hình gửi email (PHPMailer)
 *
 * KHÔNG ghi mật khẩu thật vào file này (file được đẩy lên GitHub).
 * Hãy tạo file config/mail.local.php (đã nằm trong .gitignore) và ghi đè các giá trị cần thiết, ví dụ:
 *
 *   <?php
 *   return [
 *       'username'   => 'tencuaban@gmail.com',
 *       'password'   => 'mat-khau-ung-dung-16-ky-tu',   // Google: Tài khoản > Bảo mật > Mật khẩu ứng dụng
 *       'from_email' => 'tencuaban@gmail.com',
 *   ];
 *
 * Khi chưa có username/password, email KHÔNG được gửi đi mà được lưu thành file .html
 * trong thư mục storage/mails/ để xem thử nội dung (hóa đơn...).
 */
$config = [
    'host'       => 'smtp.gmail.com',
    'port'       => 587,
    'encryption' => 'tls',          // 'tls' (cổng 587) hoặc 'ssl' (cổng 465)
    'username'   => '',
    'password'   => '',
    'from_email' => 'no-reply@applemeomeo.vn',
    'from_name'  => 'Apple Meo Meo Shoes Store',
    'timeout'    => 10,             // giây, tránh làm chậm trang đặt hàng khi SMTP lỗi
    'save_copy'  => true,           // lưu bản sao .html vào storage/mails khi không gửi được
];

$localFile = __DIR__ . '/mail.local.php';
if (is_file($localFile)) {
    $local = require $localFile;
    if (is_array($local)) {
        $config = array_merge($config, $local);
    }
}

return $config;
