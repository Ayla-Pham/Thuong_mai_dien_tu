<?php
/**
 * Mailer: gửi email bằng PHP thuần (không cần Composer/PHPMailer) + lưu nhật ký email_logs.
 *
 * - Khi config['mail']['smtp_user'] & smtp_pass có giá trị => gửi thật qua SMTP (STARTTLS 587 hoặc SSL 465).
 * - Khi để trống => chạy chế độ Hộp thư mô phỏng (status='mock'), xem được nguyên vẹn email tại /admin/email.
 * - Mọi lỗi mạng/SMTP đều được bắt gọn để KHÔNG bao giờ làm hỏng thao tác đơn hàng/đặt lại mật khẩu.
 */
class Mailer
{
    public const TYPES = [
        'order_confirmed' => ['Xác nhận đơn hàng', 'info'],
        'order_completed' => ['Hoàn thành đơn hàng', 'success'],
        'password_reset'  => ['Khôi phục mật khẩu', 'warning'],
        'other'           => ['Khác', 'secondary'],
    ];

    public const STATUSES = [
        'sent'   => ['Đã gửi Gmail/SMTP', 'success'],
        'mock'   => ['Hộp thư mô phỏng', 'info'],
        'failed' => ['Gửi lỗi', 'danger'],
    ];

    public static function smtpConfigured(): bool
    {
        global $config;
        $m = $config['mail'] ?? [];
        return !empty($m['smtp_host']) && !empty($m['smtp_user']) && !empty($m['smtp_pass']);
    }

    /** Gửi email HTML và lưu vào bảng email_logs. @return string 'sent' | 'mock' | 'failed' */
    public static function send(string $toEmail, string $subject, string $bodyHtml, string $type = 'other'): string
    {
        $status = 'mock';
        $error  = null;

        if (self::smtpConfigured()) {
            try {
                self::smtpSend($toEmail, $subject, $bodyHtml);
                $status = 'sent';
            } catch (Throwable $e) {
                $status = 'failed';
                $error  = mb_substr($e->getMessage(), 0, 255);
            }
        }

        try {
            $db = Database::getConnection();
            $db->prepare("INSERT INTO email_logs (to_email, subject, body_html, type, status, error_message) VALUES (?,?,?,?,?,?)")
               ->execute([$toEmail, mb_substr($subject, 0, 255), $bodyHtml, $type, $status, $error]);
        } catch (Throwable $e) {
            // Không làm gián đoạn luồng chính nếu bảng email_logs chưa tồn tại
        }
        return $status;
    }

    /* ======================= TEMPLATES ======================= */

    /** Email gửi khách khi Admin xác nhận đơn (confirmed) hoặc hoàn thành đơn (completed). */
    public static function sendOrderStatus(array $order, string $newStatus, int $earnedPoints = 0): string
    {
        if (empty($order['email'])) return 'failed';
        $code = e($order['order_code']);
        $name = e($order['full_name'] ?? $order['receiver_name'] ?? 'Quý khách');
        $orderUrl = self::absoluteUrl('/don-hang/' . $order['order_code']);

        if ($newStatus === 'confirmed') {
            $type    = 'order_confirmed';
            $subject = "[BookStore] Đơn hàng #{$order['order_code']} đã được xác nhận";
            $heading = "Đơn hàng #{$code} của bạn đã được xác nhận!";
            $intro   = "Xin chào <strong>{$name}</strong>, cửa hàng đã xác nhận đơn hàng của bạn và đang chuẩn bị đóng gói để bàn giao cho đơn vị vận chuyển.";
            $extra   = '';
        } else {
            $type    = 'order_completed';
            $subject = "[BookStore] Đơn hàng #{$order['order_code']} đã giao thành công";
            $heading = "Cảm ơn bạn! Đơn hàng #{$code} đã hoàn thành";
            $intro   = "Xin chào <strong>{$name}</strong>, đơn hàng của bạn đã được giao thành công. Chúc bạn có những giờ phút đọc sách thật tuyệt vời!";
            $extra   = $earnedPoints > 0
                ? "<div style='background:#eef7f1;border:1px solid #b7dfc5;border-radius:6px;padding:12px;margin:14px 0;color:#1f5135'>
                     🎁 Bạn vừa được cộng <strong>+{$earnedPoints} điểm thưởng Mọt Sách</strong> từ đơn hàng này!
                     <a href='" . e(self::absoluteUrl('/tai-khoan/diem-thuong')) . "' style='color:#1f5135;font-weight:bold'>Xem điểm &amp; đổi voucher →</a>
                   </div>"
                : '';
        }

        $rows = '';
        foreach ($order['items'] ?? [] as $it) {
            $lineTotal = money((int)$it['unit_price'] * (int)$it['quantity']);
            $rows .= "<tr>
                <td style='padding:8px;border-bottom:1px solid #eee'>" . e($it['product_name']) . "</td>
                <td style='padding:8px;border-bottom:1px solid #eee;text-align:center'>" . (int)$it['quantity'] . "</td>
                <td style='padding:8px;border-bottom:1px solid #eee;text-align:right'>{$lineTotal}</td>
            </tr>";
        }

        $body = self::wrapLayout($heading, "
            <p>{$intro}</p>
            {$extra}
            <table style='width:100%;border-collapse:collapse;font-size:14px;margin:14px 0'>
                <thead><tr style='background:#f6f8f7'>
                    <th style='padding:8px;text-align:left'>Sản phẩm</th>
                    <th style='padding:8px;text-align:center'>SL</th>
                    <th style='padding:8px;text-align:right'>Thành tiền</th>
                </tr></thead>
                <tbody>{$rows}</tbody>
            </table>
            <p style='font-size:14px;margin:8px 0'>
                Tạm tính: <strong>" . money($order['subtotal']) . "</strong> ·
                Giảm giá: <strong>-" . money($order['discount_amount']) . "</strong> ·
                Phí giao hàng: <strong>" . money($order['shipping_fee']) . "</strong><br>
                <span style='font-size:16px;color:#c0392b'>Tổng cộng: <strong>" . money($order['total']) . "</strong></span>
            </p>
            <p style='font-size:13px;color:#555'>
                <strong>Giao tới:</strong> " . e($order['receiver_name']) . " – " . e($order['receiver_phone']) . "<br>
                " . e($order['shipping_address']) . "
            </p>
            <p style='margin-top:20px'>
                <a href='" . e($orderUrl) . "' style='display:inline-block;background:#315c4c;color:#fff;padding:10px 20px;border-radius:6px;text-decoration:none;font-weight:bold'>
                    Xem chi tiết đơn hàng
                </a>
            </p>
        ");
        return self::send($order['email'], $subject, $body, $type);
    }

    /** Email khôi phục mật khẩu cho khách hàng (link hiệu lực 15 phút, dùng 1 lần). */
    public static function sendPasswordReset(string $toEmail, string $fullName, string $plainToken): string
    {
        $resetUrl = self::absoluteUrl('/dat-lai-mat-khau?token=' . urlencode($plainToken));
        $subject  = '[BookStore] Yêu cầu đặt lại mật khẩu';
        $body = self::wrapLayout('Đặt lại mật khẩu tài khoản BookStore', "
            <p>Xin chào <strong>" . e($fullName) . "</strong>,</p>
            <p>Chúng tôi vừa nhận được yêu cầu đặt lại mật khẩu cho tài khoản <strong>" . e($toEmail) . "</strong>.</p>
            <p>Nhấn vào nút bên dưới để tạo mật khẩu mới (liên kết có hiệu lực trong <strong>15 phút</strong> và chỉ dùng được <strong>1 lần</strong>):</p>
            <p style='margin:22px 0'>
                <a href='" . e($resetUrl) . "' style='display:inline-block;background:#315c4c;color:#fff;padding:11px 22px;border-radius:6px;text-decoration:none;font-weight:bold'>
                    Đặt lại mật khẩu
                </a>
            </p>
            <p style='font-size:12px;color:#666'>Nếu nút không hoạt động, hãy copy đường dẫn sau vào trình duyệt:<br>
                <a href='" . e($resetUrl) . "'>" . e($resetUrl) . "</a>
            </p>
            <p style='font-size:12px;color:#888'>Nếu bạn không thực hiện yêu cầu này, hãy bỏ qua email này — mật khẩu của bạn vẫn an toàn.</p>
        ");
        return self::send($toEmail, $subject, $body, 'password_reset');
    }

    private static function wrapLayout(string $heading, string $innerHtml): string
    {
        return "<div style='font-family:Segoe UI,Arial,sans-serif;max-width:620px;margin:0 auto;border:1px solid #e3e8e5;border-radius:8px;overflow:hidden;color:#26352e'>
            <div style='background:#315c4c;color:#fff;padding:18px 24px'>
                <div style='font-size:18px;font-weight:bold'>📚 BookStore</div>
                <div style='font-size:14px;opacity:.9;margin-top:4px'>{$heading}</div>
            </div>
            <div style='padding:22px 24px;background:#fff;line-height:1.6'>{$innerHtml}</div>
            <div style='padding:12px 24px;background:#f6f8f7;font-size:12px;color:#78847d'>
                Email tự động từ BookStore - Sách &amp; Văn phòng phẩm. Vui lòng không trả lời trực tiếp email này.
            </div>
        </div>";
    }

    private static function absoluteUrl(string $path): string
    {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        $host  = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return ($https ? 'https' : 'http') . '://' . $host . url($path);
    }

    /* ======================= SMTP CLIENT (PHP THUẦN) ======================= */

    private static function smtpSend(string $toEmail, string $subject, string $bodyHtml): void
    {
        global $config;
        $m    = $config['mail'];
        $host = (string)$m['smtp_host'];
        $port = (int)($m['smtp_port'] ?? 587);
        $user = (string)$m['smtp_user'];
        $pass = (string)$m['smtp_pass'];
        $fromName = (string)($m['from_name'] ?? 'BookStore');

        $target = ($port === 465 ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
        $sock = @stream_socket_client($target, $errno, $errstr, 10, STREAM_CLIENT_CONNECT, $ctx);
        if (!$sock) throw new RuntimeException("Không kết nối được SMTP ($errno): $errstr");
        stream_set_timeout($sock, 10);

        $expect = function (array $codes) use ($sock): string {
            $resp = '';
            while (($line = fgets($sock, 515)) !== false) {
                $resp .= $line;
                if (isset($line[3]) && $line[3] === ' ') break;
            }
            $code = (int)substr($resp, 0, 3);
            if (!in_array($code, $codes, true)) throw new RuntimeException('SMTP lỗi: ' . trim($resp));
            return $resp;
        };
        $cmd = function (string $c, array $codes) use ($sock, $expect): string {
            fwrite($sock, $c . "\r\n");
            return $expect($codes);
        };

        try {
            $expect([220]);
            $cmd('EHLO ' . ($_SERVER['HTTP_HOST'] ?? 'localhost'), [250]);
            if ($port === 587) {
                $cmd('STARTTLS', [220]);
                if (!stream_socket_enable_crypto($sock, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new RuntimeException('Không bật được mã hóa TLS.');
                }
                $cmd('EHLO ' . ($_SERVER['HTTP_HOST'] ?? 'localhost'), [250]);
            }
            $cmd('AUTH LOGIN', [334]);
            $cmd(base64_encode($user), [334]);
            $cmd(base64_encode($pass), [235]);
            $cmd("MAIL FROM:<{$user}>", [250]);
            $cmd("RCPT TO:<{$toEmail}>", [250, 251]);
            $cmd('DATA', [354]);

            $encSub  = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            $encFrom = '=?UTF-8?B?' . base64_encode($fromName) . '?=';
            $headers = [
                "From: {$encFrom} <{$user}>",
                "To: <{$toEmail}>",
                "Subject: {$encSub}",
                'Date: ' . date('r'),
                'MIME-Version: 1.0',
                'Content-Type: text/html; charset=UTF-8',
                'Content-Transfer-Encoding: base64',
            ];
            $msg = implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($bodyHtml)) . "\r\n.";
            $cmd($msg, [250]);
            $cmd('QUIT', [221]);
        } finally {
            fclose($sock);
        }
    }
}
