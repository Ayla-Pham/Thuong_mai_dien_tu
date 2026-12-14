<?php
/**
 * VnPay: tích hợp cổng thanh toán VNPay (Sandbox 2.1.0) + chế độ VNPay Demo nội bộ (0đ, chạy offline).
 *
 * Nguyên lý bảo mật: hai bên cùng biết một khóa bí mật (HashSecret).
 * Mỗi yêu cầu/kết quả đều kèm chữ ký vnp_SecureHash = HMAC-SHA512(dữ liệu đã sắp xếp, HashSecret).
 * Chế độ Demo nội bộ dùng ĐÚNG quy trình ký & xác thực HMAC-SHA512 như Sandbox thật.
 */
class VnPay
{
    private const DEMO_TMN    = 'BOOKSTORE_DEMO';
    private const DEMO_SECRET = 'BOOKSTORE_DEMO_HMAC_SECRET_2026';

    /** Đã cấu hình khóa VNPay Sandbox thật trong config.php chưa? */
    public static function hasSandboxKeys(): bool
    {
        global $config;
        return !empty($config['vnpay']['tmn_code']) && !empty($config['vnpay']['hash_secret']);
    }

    /** Đang chạy chế độ VNPay Demo nội bộ? (khi chưa điền key Sandbox và Admin đang bật vnpay_demo_enabled). */
    public static function isDemoMode(): bool
    {
        if (self::hasSandboxKeys()) return false;
        return (PaymentTransaction::settings()['vnpay_demo_enabled'] ?? '1') === '1';
    }

    /** VNPay khả dụng khi có key Sandbox thật HOẶC đang bật chế độ Demo nội bộ. */
    public static function enabled(): bool
    {
        return self::hasSandboxKeys() || self::isDemoMode();
    }

    /** Tạo URL chuyển khách sang cổng VNPay (Sandbox hoặc trang Demo nội bộ). */
    public static function paymentUrl(array $order, string $ip): string
    {
        global $config;
        $demo = self::isDemoMode();
        $now  = new DateTime('now', new DateTimeZone('Asia/Ho_Chi_Minh'));

        $data = [
            'vnp_Version'    => '2.1.0',
            'vnp_Command'    => 'pay',
            'vnp_TmnCode'    => $demo ? self::DEMO_TMN : $config['vnpay']['tmn_code'],
            'vnp_Amount'     => (int)$order['total'] * 100,
            'vnp_CurrCode'   => 'VND',
            'vnp_TxnRef'     => $order['order_code'] . '_' . time(),
            'vnp_OrderInfo'  => 'Thanh toan don hang ' . $order['order_code'],
            'vnp_OrderType'  => 'other',
            'vnp_Locale'     => 'vn',
            'vnp_ReturnUrl'  => self::absoluteUrl('/thanh-toan/vnpay-return'),
            'vnp_IpAddr'     => $ip,
            'vnp_CreateDate' => $now->format('YmdHis'),
            'vnp_ExpireDate' => (clone $now)->modify('+15 minutes')->format('YmdHis'),
        ];
        $base = $demo ? url('/thanh-toan/vnpay-demo') : $config['vnpay']['pay_url'];
        return $base . '?' . self::query($data) . '&vnp_SecureHash=' . self::sign($data);
    }

    /**
     * Dành cho cổng VNPay Demo nội bộ: tạo URL quay về /thanh-toan/vnpay-return có ký HMAC-SHA512 chuẩn.
     * @param string $responseCode '00' = thành công | '24' = khách hủy | '51' = không đủ số dư
     */
    public static function buildDemoReturnUrl(string $txnRef, int $vnpAmount, string $responseCode, string $bankCode = 'NCB'): string
    {
        $now = new DateTime('now', new DateTimeZone('Asia/Ho_Chi_Minh'));
        $data = [
            'vnp_TmnCode'           => self::DEMO_TMN,
            'vnp_Amount'            => $vnpAmount,
            'vnp_BankCode'          => $bankCode,
            'vnp_BankTranNo'        => 'DEMO' . date('YmdHis'),
            'vnp_CardType'          => 'ATM',
            'vnp_OrderInfo'         => 'Thanh toan don hang ' . self::orderCodeFromRef($txnRef),
            'vnp_PayDate'           => $now->format('YmdHis'),
            'vnp_ResponseCode'      => $responseCode,
            'vnp_TransactionNo'     => (string)random_int(10000000, 99999999),
            'vnp_TransactionStatus' => $responseCode === '00' ? '00' : '02',
            'vnp_TxnRef'            => $txnRef,
        ];
        return url('/thanh-toan/vnpay-return') . '?' . self::query($data) . '&vnp_SecureHash=' . self::sign($data);
    }

    /** Kiểm tra chữ ký của dữ liệu VNPay gửi về (Return URL, IPN hoặc Demo Gateway). */
    public static function verify(array $params): bool
    {
        $given = $params['vnp_SecureHash'] ?? '';
        $data = [];
        foreach ($params as $k => $v) {
            if (str_starts_with($k, 'vnp_') && $k !== 'vnp_SecureHash' && $k !== 'vnp_SecureHashType') $data[$k] = (string)$v;
        }
        return $data !== [] && is_string($given) && hash_equals(self::sign($data), strtolower($given));
    }

    /** Tách mã đơn từ vnp_TxnRef dạng "DH2026..._1730000000". */
    public static function orderCodeFromRef(string $ref): string
    {
        return explode('_', $ref)[0];
    }

    private static function secret(): string
    {
        global $config;
        return self::hasSandboxKeys() ? (string)$config['vnpay']['hash_secret'] : self::DEMO_SECRET;
    }

    private static function query(array $data): string
    {
        ksort($data);
        $parts = [];
        foreach ($data as $k => $v) {
            if ($v !== '' && $v !== null) $parts[] = urlencode($k) . '=' . urlencode((string)$v);
        }
        return implode('&', $parts);
    }

    private static function sign(array $data): string
    {
        return hash_hmac('sha512', self::query($data), self::secret());
    }

    private static function absoluteUrl(string $path): string
    {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        $host  = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return ($https ? 'https' : 'http') . '://' . $host . url($path);
    }
}
