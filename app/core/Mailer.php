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

    /**
     * Gửi email HTML và lưu vào bảng email_logs. @return string 'sent' | 'mock' | 'failed'
     * $logBody: nội dung đã che thông tin nhạy cảm (vd. mật khẩu) để lưu vào nhật ký thay cho $bodyHtml.
     *           Chỉ áp dụng khi mail đã gửi thật/gửi lỗi; ở chế độ mô phỏng (mock) vẫn lưu nguyên bản
     *           vì hộp thư mô phỏng chính là nơi duy nhất để đọc email.
     */
    public static function send(string $toEmail, string $subject, string $bodyHtml, string $type = 'other', ?string $logBody = null): string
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
               ->execute([$toEmail, mb_substr($subject, 0, 255), ($logBody !== null && $status !== 'mock') ? $logBody : $bodyHtml, $type, $status, $error]);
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

    /** Số giây kể từ lần gần nhất gửi email loại $type tới $toEmail (null nếu chưa từng gửi). Dùng để chống spam. */
    public static function secondsSinceLast(string $toEmail, string $type): ?int
    {
        $st = Database::getConnection()->prepare(
            "SELECT TIMESTAMPDIFF(SECOND, created_at, NOW()) FROM email_logs WHERE to_email = ? AND type = ? ORDER BY id DESC LIMIT 1");
        $st->execute([$toEmail, $type]);
        $v = $st->fetchColumn();
        return $v === false ? null : (int)$v;
    }

    /** Gửi mật khẩu MỚI cho khách quên mật khẩu. Bản lưu trong nhật ký email được che mật khẩu bằng dấu *. */
    public static function sendNewPassword(string $toEmail, string $fullName, string $plainPassword): string
    {
        $loginUrl = self::absoluteUrl('/dang-nhap');
        $subject  = '[BookStore] Mật khẩu mới của bạn';
        $build = function (string $shown) use ($fullName, $toEmail, $loginUrl): string {
            return self::wrapLayout('Mật khẩu mới cho tài khoản BookStore', "
                <p>Xin chào <strong>" . e($fullName) . "</strong>,</p>
                <p>Bạn vừa yêu cầu lấy lại mật khẩu cho tài khoản <strong>" . e($toEmail) . "</strong>. Mật khẩu của tài khoản đã được đổi thành:</p>
                <p style='margin:18px 0;font-size:20px;letter-spacing:2px;font-family:Consolas,monospace;background:#f3f6f4;border:1px dashed #315c4c;padding:12px 18px;display:inline-block'>
                    <strong>" . e($shown) . "</strong>
                </p>
                <p>Bạn hãy <a href='" . e($loginUrl) . "'>đăng nhập</a> bằng mật khẩu này, sau đó vào <em>Tài khoản của tôi</em> để đổi sang mật khẩu do bạn tự chọn.</p>
                <p style='font-size:12px;color:#888'>Nếu bạn không thực hiện yêu cầu này, hãy đăng nhập và đổi mật khẩu ngay để bảo vệ tài khoản.</p>
            ");
        };
        return self::send($toEmail, $subject, $build($plainPassword), 'password_reset', $build(str_repeat('*', strlen($plainPassword))));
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

        // Nhiều mạng không đi được IPv6 nhưng PHP (Windows) lại thử địa chỉ IPv6 của smtp.gmail.com trước
        // => treo 10 giây rồi lỗi 10060. Nên ta tự phân giải ra IPv4 và kết nối thẳng vào IP đó;
        // peer_name giữ nguyên tên miền để vẫn kiểm tra chứng chỉ TLS đúng máy chủ Gmail.
        $ip = gethostbyname($host);                       // trả về chính $host nếu không phân giải được
        $target = ($port === 465 ? 'ssl://' : 'tcp://') . $ip . ':' . $port;
        $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'peer_name' => $host]]);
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
