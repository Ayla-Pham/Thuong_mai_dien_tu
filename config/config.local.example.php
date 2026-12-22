<?php
/**
 * FILE MẪU - sao chép thành config/config.local.php rồi điền thông tin thật.
 *   copy config\config.local.example.php config\config.local.php
 *
 * config.local.php đã nằm trong .gitignore nên KHÔNG bị đẩy lên GitHub (repo công khai, đừng commit mật khẩu).
 * Mật khẩu Gmail xin riêng từ người giữ tài khoản gửi, nhắn qua nhóm chat, không đăng lên GitHub.
 *
 * Để trống smtp_user / smtp_pass => hệ thống chạy chế độ hộp thư mô phỏng (xem email tại /admin/email).
 */
return [
    'mail' => [
        'smtp_user' => 'ten-gmail@gmail.com',
        'smtp_pass' => 'xxxx xxxx xxxx xxxx',   // Gmail App Password 16 ký tự
    ],
];
