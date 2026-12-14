<?php
/**
 * Model PaymentTransaction: quản lý nhật ký giao dịch thanh toán & cấu hình VietQR / VNPay Demo.
 */
class PaymentTransaction extends Model
{
    /** Danh sách mã ngân hàng hỗ trợ chuẩn VietQR (img.vietqr.io). */
    public const BANKS = [
        'VCB'  => 'Vietcombank',
        'TCB'  => 'Techcombank',
        'MB'   => 'MB Bank',
        'BIDV' => 'BIDV',
        'ICB'  => 'VietinBank',
        'ACB'  => 'ACB',
        'VPB'  => 'VPBank',
        'TPB'  => 'TPBank',
        'STB'  => 'Sacombank',
        'VIB'  => 'VIB',
        'SHB'  => 'SHB',
        'HDB'  => 'HDBank',
        'OCB'  => 'OCB',
        'MSB'  => 'MSB',
    ];

    public const PROVIDERS = [
        'vnpay'         => 'VNPay',
        'vnpay_demo'    => 'VNPay Demo',
        'bank_transfer' => 'Chuyển khoản VietQR',
        'cod'           => 'COD',
    ];

    public const STATUSES = [
        'pending'   => ['Chờ đối soát', 'warning'],
        'success'   => ['Thành công', 'success'],
        'failed'    => ['Thất bại', 'danger'],
        'cancelled' => ['Đã hủy', 'secondary'],
    ];

    /** Ghi 1 dòng nhật ký giao dịch thanh toán. */
    public function log(
        int $orderId,
        string $provider,
        string $txnRef,
        int $amount,
        string $status,
        ?string $gatewayTxnNo = null,
        ?string $bankCode = null,
        ?string $responseCode = null,
        ?string $note = null,
        ?string $rawPayload = null
    ): void {
        $this->db->prepare(
            "INSERT INTO payment_transactions
                (order_id, provider, txn_ref, gateway_txn_no, bank_code, amount, status, response_code, note, raw_payload)
             VALUES (?,?,?,?,?,?,?,?,?,?)")
            ->execute([$orderId, $provider, $txnRef, $gatewayTxnNo, $bankCode, $amount, $status, $responseCode, $note, $rawPayload]);
    }

    /** Lịch sử giao dịch của 1 đơn hàng (mới nhất trước). */
    public function forOrder(int $orderId): array
    {
        $st = $this->db->prepare("SELECT * FROM payment_transactions WHERE order_id = ? ORDER BY id DESC");
        $st->execute([$orderId]);
        return $st->fetchAll();
    }

    /** Đọc toàn bộ cấu hình thanh toán từ bảng settings (có giá trị mặc định an toàn). */
    public static function settings(): array
    {
        $defaults = [
            'bank_code'          => 'VCB',
            'bank_name'          => 'Vietcombank',
            'bank_account_no'    => '0123456789',
            'bank_account_name'  => 'CONG TY BOOKSTORE',
            'vnpay_demo_enabled' => '1',
        ];
        try {
            $db = Database::getConnection();
            $st = $db->query("SELECT name, value FROM settings WHERE name IN ('bank_code','bank_name','bank_account_no','bank_account_name','vnpay_demo_enabled')");
            foreach ($st->fetchAll() as $row) $defaults[$row['name']] = $row['value'];
        } catch (Throwable $e) {
            // Fallback mặc định nếu bảng settings chưa có các khóa này
        }
        return $defaults;
    }

    /** Lưu cấu hình thanh toán (Admin). */
    public function saveSettings(array $data): void
    {
        $st = $this->db->prepare("INSERT INTO settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)");
        foreach (['bank_code', 'bank_name', 'bank_account_no', 'bank_account_name', 'vnpay_demo_enabled'] as $k) {
            if (array_key_exists($k, $data)) $st->execute([$k, (string)$data[$k]]);
        }
    }

    /** Sinh URL ảnh VietQR tự động điền sẵn số tiền & nội dung chuyển khoản (miễn phí, không cần API key). */
    public static function vietQrUrl(array $order, ?array $cfg = null): string
    {
        $cfg = $cfg ?: self::settings();
        $bank = rawurlencode(trim($cfg['bank_code'] ?: 'VCB'));
        $acc  = rawurlencode(preg_replace('/\s+/', '', $cfg['bank_account_no']));
        $qs   = http_build_query([
            'amount'      => (int)$order['total'],
            'addInfo'     => $order['order_code'],
            'accountName' => $cfg['bank_account_name'],
        ]);
        return "https://img.vietqr.io/image/{$bank}-{$acc}-compact2.png?{$qs}";
    }
}
