<?php
/**
 * Cấu hình chung của website.
 * Đổi thông tin DB ở đây nếu MySQL của bạn khác mặc định XAMPP.
 */
return [
    'app_name' => 'BookStore - Sách & Văn phòng phẩm',
    'db' => [
        'host'    => 'localhost',
        'name'    => 'bookstore',
        'user'    => 'root',
        'pass'    => '',            // XAMPP mặc định không có mật khẩu
        'charset' => 'utf8mb4',
    ],
    /**
     * VNPay SANDBOX (môi trường thử nghiệm, không dùng tiền thật).
     * Đăng ký tài khoản merchant sandbox tại https://sandbox.vnpayment.vn/devreg/
     * rồi dán "Terminal ID (vnp_TmnCode)" và "Secret Key (vnp_HashSecret)" được gửi qua email vào đây.
     * Để trống => lựa chọn VNPay sẽ tự ẩn khỏi trang thanh toán.
     */
    'vnpay' => [
        'tmn_code'    => '',
        'hash_secret' => '',
        'pay_url'     => 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html',
    ],
    /**
     * Cấu hình gửi Email (SMTP Gmail - 0đ).
     * Để trống smtp_user / smtp_pass => chạy chế độ Hộp thư mô phỏng (lưu vào bảng email_logs, xem tại /admin/email).
     * Để gửi ra Gmail thật mà KHÔNG lộ mật khẩu lên GitHub: tạo file config/config.local.php (đã có trong .gitignore)
     * và chỉ cần trả về ['mail' => ['smtp_user' => 'shop@gmail.com', 'smtp_pass' => 'xxxx xxxx xxxx xxxx']].
     */
    'mail' => [
        'smtp_host' => 'smtp.gmail.com',
        'smtp_port' => 587,          // 587 (STARTTLS) hoặc 465 (SSL)
        'smtp_user' => '',
        'smtp_pass' => '',           // Gmail App Password (16 ký tự)
        'from_name' => 'BookStore - Sách & Văn phòng phẩm',
    ],
];
