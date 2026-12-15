<?php
/**
 * Model Shipping: TÍNH PHÍ GIAO HÀNG THEO PHƯỜNG/XÃ.
 *
 * Quy định của cửa hàng (admin chỉnh được trong /admin/phi-van-chuyen):
 *  - Mỗi phường/xã của TP.HCM có 1 mức phí riêng, lưu ở bảng shipping_wards.
 *  - Các phường/xã được xếp vào "vùng" 1..6 theo khoảng cách ước lượng từ cửa hàng
 *    để admin chỉnh phí hàng loạt (vd: tăng phí cả vùng 3 thêm 5.000đ).
 *  - Đơn có tiền hàng >= ngưỡng "free_ship_from" thì miễn phí ship (đặt 0 để tắt khuyến mãi này).
 *
 * Nguyên tắc bảo mật: phí ship luôn được tính lại ở SERVER từ DB khi đặt hàng,
 * giá trị hiển thị bằng JavaScript ở trang thanh toán chỉ để khách xem trước.
 */
class Shipping extends Model
{
    /** Thành phố cố định của hệ thống (khách chỉ cần chọn phường/xã). */
    public const CITY = 'TP. Hồ Chí Minh';

    /** Tên các vùng giá (khoảng cách ước lượng đường chim bay từ cửa hàng, chỉ mang tính tham khảo). */
    public const ZONES = [
        1 => 'Vùng 1 – rất gần (≤ 3 km)',
        2 => 'Vùng 2 – gần (3–6 km)',
        3 => 'Vùng 3 – trung bình (6–10 km)',
        4 => 'Vùng 4 – xa (10–16 km)',
        5 => 'Vùng 5 – ngoại thành gần',
        6 => 'Vùng 6 – ngoại thành xa',
    ];

    public const AREAS = ['inner' => 'Nội thành', 'outer' => 'Ngoại thành'];

    /** Giá trị mặc định khi chưa có trong bảng settings (cùng giá trị với dữ liệu mẫu trong migration_shipping.sql). */
    private const DEFAULT_SETTINGS = [
        'shop_address'   => '266/82/52 Tô Hiến Thành, Phường Hòa Hưng, TP. Hồ Chí Minh',
        'free_ship_from' => '300000',
    ];

    /** Bộ nhớ đệm trong 1 request để mỗi lần đặt hàng/hiển thị trang thanh toán chỉ đọc bảng settings một lần. */
    private static ?array $settingsCache = null;

    /** Cấu hình chung: địa chỉ cửa hàng + ngưỡng miễn phí ship (free_ship_from = 0: không miễn phí ship). */
    public static function settings(): array
    {
        if (self::$settingsCache !== null) return self::$settingsCache;
        $cfg = self::DEFAULT_SETTINGS;
        try {
            $st = Database::getConnection()->query("SELECT name, value FROM settings WHERE name IN ('shop_address','free_ship_from')");
            foreach ($st->fetchAll() as $row) $cfg[$row['name']] = $row['value'];
        } catch (Throwable $e) {
            // Chưa chạy migration -> dùng giá trị mặc định
        }
        return self::$settingsCache = $cfg;
    }

    public function saveSettings(string $shopAddress, int $freeShipFrom): void
    {
        $st = $this->db->prepare("INSERT INTO settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)");
        $st->execute(['shop_address', $shopAddress]);
        $st->execute(['free_ship_from', (string)max(0, $freeShipFrom)]);
        self::$settingsCache = null;   // lần đọc sau lấy giá trị mới
    }

    /**
     * Phí ship của 1 đơn = phí của phường/xã, trừ khi tiền hàng đạt ngưỡng miễn phí.
     * @param array|null $ward dòng shipping_wards (null = chưa chọn phường => 0đ)
     */
    public static function feeFor(?array $ward, int $subtotal): int
    {
        if (!$ward || $subtotal <= 0) return 0;
        $free = (int)self::settings()['free_ship_from'];
        return ($free > 0 && $subtotal >= $free) ? 0 : (int)$ward['fee'];
    }

    /* ===================== TRA CỨU ===================== */

    /** Tìm 1 phường/xã ĐANG GIAO HÀNG theo id (nơi đã tạm ngưng giao hoặc id không tồn tại => null). */
    public function findActive(int $id): ?array
    {
        $st = $this->db->prepare("SELECT * FROM shipping_wards WHERE id = ? AND is_active = 1");
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    /** Danh sách phường/xã: nội thành trước, rồi theo vùng gần->xa, rồi theo tên. */
    public function all(bool $activeOnly = false): array
    {
        $sql = "SELECT * FROM shipping_wards" . ($activeOnly ? " WHERE is_active = 1" : "")
             . " ORDER BY area = 'outer', zone, name";
        return $this->db->query($sql)->fetchAll();
    }

    /* ===================== QUẢN TRỊ ===================== */

    /** Thêm 1 phường/xã mới. Trả về thông báo lỗi hoặc null nếu thành công. */
    public function add(string $name, string $district, string $area, int $zone, int $fee): ?string
    {
        // Cột name có UNIQUE: nếu trùng (kể cả 2 admin bấm cùng lúc) MySQL báo lỗi 1062 -> trả thông báo gọn thay vì lỗi hệ thống
        try {
            $this->db->prepare("INSERT INTO shipping_wards (name, district, area, zone, fee) VALUES (?,?,?,?,?)")
                ->execute([$name, $district, $area, $zone, $fee]);
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) === 1062) return "«{$name}» đã có trong bảng phí.";
            throw $e;
        }
        return null;
    }

    /** Lưu cùng lúc phí + trạng thái của nhiều phường/xã (form bảng phí). */
    public function saveFees(array $fees, array $active): void
    {
        $this->db->beginTransaction();
        $st = $this->db->prepare("UPDATE shipping_wards SET fee = ?, is_active = ? WHERE id = ?");
        foreach ($fees as $id => $fee) {
            $st->execute([max(0, (int)$fee), isset($active[$id]) ? 1 : 0, (int)$id]);
        }
        $this->db->commit();
    }

    /** Đặt cùng 1 mức phí cho tất cả phường/xã trong 1 vùng. Trả về số dòng được cập nhật. */
    public function setZoneFee(int $zone, int $fee): int
    {
        $st = $this->db->prepare("UPDATE shipping_wards SET fee = ? WHERE zone = ?");
        $st->execute([max(0, $fee), $zone]);
        return $st->rowCount();
    }

    public function delete(int $id): void
    {
        $this->db->prepare("DELETE FROM shipping_wards WHERE id = ?")->execute([$id]);
    }
}
