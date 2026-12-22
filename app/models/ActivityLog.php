<?php
/**
 * Model ActivityLog: Nhật ký thao tác nhân viên & quản trị viên (Append-only Audit Log).
 *
 * - Chỉ ghi thêm, KHÔNG có hàm sửa/xóa để đảm bảo minh bạch.
 * - Tự bọc try/catch trong record() để lỗi ghi log không bao giờ làm hỏng nghiệp vụ chính.
 * - Hỗ trợ diff() so sánh Trước -> Sau gọn nhẹ (không bao giờ lưu mật khẩu).
 */
class ActivityLog extends Model
{
    public const MODULES = [
        'order'    => 'Đơn hàng',
        'return'   => 'Trả hàng',
        'product'  => 'Sản phẩm',
        'category' => 'Danh mục',
        'purchase' => 'Hóa đơn nhập',
        'supplier' => 'Nhà cung cấp',
        'coupon'   => 'Mã giảm giá',
        'reward'   => 'Gói đổi điểm',
        'user'     => 'Khách hàng',
        'staff'    => 'Nhân viên',
        'setting'  => 'Cấu hình',
        'auth'     => 'Đăng nhập',
    ];

    public const ACTIONS = [
        'create'         => ['Thêm mới', 'success'],
        'update'         => ['Cập nhật', 'primary'],
        'delete'         => ['Xóa / Ẩn', 'danger'],
        'status'         => ['Đổi trạng thái', 'info'],
        'paid'           => ['Xác nhận thu tiền', 'success'],
        'approve'        => ['Duyệt', 'success'],
        'reject'         => ['Từ chối', 'danger'],
        'refund'         => ['Hoàn tiền', 'warning'],
        'cancel'         => ['Hủy', 'danger'],
        'lock'           => ['Khóa / Mở khóa', 'warning'],
        'reset_password' => ['Đặt lại mật khẩu', 'warning'],
        'login'          => ['Đăng nhập', 'secondary'],
        'logout'         => ['Đăng xuất', 'secondary'],
    ];

    /** Nhãn tiếng Việt cho tên cột khi hiển thị bảng so sánh Trước -> Sau. */
    public const FIELD_LABELS = [
        'name'               => 'Tên',
        'title'              => 'Tên gói',
        'price'              => 'Giá gốc',
        'sale_price'         => 'Giá khuyến mãi',
        'stock'              => 'Tồn kho',
        'category_id'        => 'Danh mục (ID)',
        'is_active'          => 'Trạng thái bật',
        'status'             => 'Trạng thái',
        'payment_status'     => 'Thanh toán',
        'code'               => 'Mã',
        'discount_type'      => 'Loại giảm',
        'discount_value'     => 'Giá trị giảm',
        'max_discount'       => 'Giảm tối đa',
        'min_order'          => 'Đơn tối thiểu',
        'usage_limit'        => 'Giới hạn lượt',
        'points_cost'        => 'Điểm đổi',
        'valid_days'         => 'Hiệu lực (ngày)',
        'total_limit'        => 'Tổng số suất',
        'per_user_limit'     => 'Giới hạn/khách',
        'start_date'         => 'Từ ngày',
        'end_date'           => 'Đến ngày',
        'full_name'          => 'Họ tên',
        'phone'              => 'Số điện thoại',
        'email'              => 'Email',
        'address'            => 'Địa chỉ',
        'tax_code'           => 'Mã số thuế',
        'bank_code'          => 'Ngân hàng',
        'bank_account_no'    => 'Số tài khoản',
        'bank_account_name'  => 'Chủ tài khoản',
        'vnpay_demo_enabled' => 'Cổng VNPay nội bộ',
        'restock'            => 'Nhập lại kho',
        'refund_method'      => 'Phương thức hoàn',
        'refund_ref'         => 'Mã GD hoàn',
        'admin_note'         => 'Ghi chú',
    ];

    /**
     * Ghi 1 dòng nhật ký (gọi 1 dòng từ bất kỳ controller nào).
     * Có thể truyền $actor tường minh (dùng lúc login/logout khi session sắp đổi).
     */
    public static function record(
        string $module,
        string $action,
        ?int $targetId,
        ?string $targetLabel,
        string $summary,
        array $changes = [],
        ?array $actor = null
    ): void {
        try {
            $u = $actor ?? auth_user();
            if (!$u || !in_array($u['role'] ?? '', ['admin', 'staff'], true)) return;

            $ip = $_SERVER['REMOTE_ADDR'] ?? null;
            if ($ip === '::1') $ip = '127.0.0.1';

            // Loại bỏ mọi trường nhạy cảm nếu lỡ truyền vào
            foreach (['password', 'password_hash', 'hash_secret', 'csrf'] as $secret) unset($changes[$secret]);

            $json = $changes ? json_encode($changes, JSON_UNESCAPED_UNICODE) : null;
            $db = Database::getConnection();
            $db->prepare(
                "INSERT INTO activity_logs (user_id, actor_name, actor_role, module, action, target_id, target_label, summary, changes, ip_address)
                 VALUES (?,?,?,?,?,?,?,?,?,?)")
                ->execute([
                    (int)$u['id'],
                    mb_substr((string)$u['full_name'], 0, 100),
                    $u['role'],
                    mb_substr($module, 0, 30),
                    mb_substr($action, 0, 40),
                    $targetId,
                    $targetLabel !== null ? mb_substr($targetLabel, 0, 150) : null,
                    mb_substr($summary, 0, 255),
                    $json,
                    $ip ? mb_substr($ip, 0, 45) : null,
                ]);
        } catch (Throwable $e) {
            // Không để lỗi ghi log (vd: chưa chạy migration) làm hỏng thao tác chính
        }
    }

    /**
     * Tính danh sách trường thay đổi giữa $before và $after theo whitelist $fields.
     * @return array [field => [oldVal, newVal]]
     */
    public static function diff(array $before, array $after, array $fields): array
    {
        $out = [];
        foreach ($fields as $f) {
            $old = $before[$f] ?? null;
            $new = $after[$f] ?? null;
            // So sánh lỏng theo chuỗi chuẩn hóa để tránh sai khác kiểu int/string từ PDO vs POST
            $oldNorm = ($old === null || $old === '') ? null : (string)$old;
            $newNorm = ($new === null || $new === '') ? null : (string)$new;
            if ($oldNorm !== $newNorm) {
                $out[$f] = [$oldNorm, $newNorm];
            }
        }
        return $out;
    }

    /** Tạo URL dẫn thẳng tới đối tượng bị tác động (nếu có trang chi tiết/sửa). */
    public static function targetUrl(array $row): ?string
    {
        $id = (int)($row['target_id'] ?? 0);
        if (!$id) return null;
        return match ($row['module']) {
            'order'    => url("/admin/don-hang/$id"),
            'return'   => url("/admin/tra-hang/$id"),
            'product'  => url("/admin/san-pham/$id/sua"),
            'category' => url("/admin/danh-muc/$id/sua"),
            'purchase' => url("/admin/hoa-don-nhap/$id"),
            'supplier' => url("/admin/nha-cung-cap/$id/sua"),
            'coupon'   => url("/admin/ma-giam-gia/$id/sua"),
            'reward'   => url("/admin/goi-doi-diem/$id/sua"),
            'staff'    => url("/admin/nhan-vien/$id/sua"),
            default    => null,
        };
    }

    /** Danh sách tài khoản admin/staff để hiển thị dropdown lọc. */
    public function actors(): array
    {
        return $this->db->query(
            "SELECT id, full_name, role, is_active FROM users WHERE role IN ('admin','staff') ORDER BY role, full_name"
        )->fetchAll();
    }

    /** Lịch sử gần nhất của 1 đối tượng cụ thể (vd: hiển thị ngay trên trang chi tiết đơn hàng). */
    public function forTarget(string $module, int $targetId, int $limit = 15): array
    {
        $st = $this->db->prepare(
            "SELECT * FROM activity_logs WHERE module = ? AND target_id = ? ORDER BY id DESC LIMIT ?"
        );
        $st->bindValue(1, $module);
        $st->bindValue(2, $targetId, PDO::PARAM_INT);
        $st->bindValue(3, $limit, PDO::PARAM_INT);
        $st->execute();
        return $st->fetchAll();
    }

    /**
     * Tìm kiếm & lọc nhật ký có phân trang.
     * @return array [rows, total]
     */
    public function search(array $f, int $page = 1, int $perPage = 30): array
    {
        [$whereSql, $args] = $this->buildWhere($f);

        $cnt = $this->db->prepare("SELECT COUNT(*) FROM activity_logs WHERE $whereSql");
        $cnt->execute($args);
        $total = (int)$cnt->fetchColumn();

        $st = $this->db->prepare("SELECT * FROM activity_logs WHERE $whereSql ORDER BY id DESC LIMIT :lim OFFSET :off");
        foreach ($args as $k => $v) $st->bindValue($k, $v);
        $st->bindValue(':lim', $perPage, PDO::PARAM_INT);
        $st->bindValue(':off', max(0, ($page - 1) * $perPage), PDO::PARAM_INT);
        $st->execute();
        return [$st->fetchAll(), $total];
    }

    /** Lấy tối đa 2.000 dòng theo bộ lọc để xuất CSV. */
    public function forExport(array $f, int $limit = 2000): array
    {
        [$whereSql, $args] = $this->buildWhere($f);
        $st = $this->db->prepare("SELECT * FROM activity_logs WHERE $whereSql ORDER BY id DESC LIMIT :lim");
        foreach ($args as $k => $v) $st->bindValue($k, $v);
        $st->bindValue(':lim', $limit, PDO::PARAM_INT);
        $st->execute();
        return $st->fetchAll();
    }

    private function buildWhere(array $f): array
    {
        $where = ['1=1'];
        $args  = [];
        if (!empty($f['user_id'])) {
            $where[] = 'user_id = :uid';
            $args[':uid'] = (int)$f['user_id'];
        }
        if (!empty($f['module']) && isset(self::MODULES[$f['module']])) {
            $where[] = 'module = :mod';
            $args[':mod'] = $f['module'];
        }
        if (!empty($f['action']) && isset(self::ACTIONS[$f['action']])) {
            $where[] = 'action = :act';
            $args[':act'] = $f['action'];
        }
        if (!empty($f['target_id'])) {
            $where[] = 'target_id = :tid';
            $args[':tid'] = (int)$f['target_id'];
        }
        if (!empty($f['from']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['from'])) {
            $where[] = 'created_at >= :from';
            $args[':from'] = $f['from'] . ' 00:00:00';
        }
        if (!empty($f['to']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['to'])) {
            $where[] = 'created_at <= :to';
            $args[':to'] = $f['to'] . ' 23:59:59';
        }
        if (!empty($f['q'])) {
            $where[] = '(summary LIKE :q1 OR target_label LIKE :q2 OR actor_name LIKE :q3)';
            $like = '%' . $f['q'] . '%';
            $args += [':q1' => $like, ':q2' => $like, ':q3' => $like];
        }
        return [implode(' AND ', $where), $args];
    }
}
