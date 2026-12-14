<?php
/**
 * Model OrderReturn: quản lý yêu cầu trả hàng & hoàn tiền.
 *
 * Luồng trạng thái:
 *   pending (chờ duyệt) -> approved (đã duyệt, chờ nhận hàng) -> refunded (đã hoàn tiền)
 *                       -> rejected (từ chối)
 *                       -> cancelled (khách hủy khi còn pending)
 *
 * Giữ nguyên orders.status = 'completed' để không phá vỡ luồng đơn hàng & đánh giá.
 * Chốt refunded mới tác động: nhập kho (nếu admin chọn hàng nguyên vẹn), giảm sold_count,
 * thu hồi điểm thưởng (Loyalty::clawbackReturn) và trừ doanh thu thực tế (Report).
 */
class OrderReturn extends Model
{
    public const RETURN_DAYS = 7;

    public const REASONS = [
        'damaged'     => 'Sách/hàng bị rách, móp, lỗi in',
        'wrong_item'  => 'Giao sai sản phẩm',
        'missing'     => 'Thiếu hàng',
        'change_mind' => 'Đổi ý / không còn nhu cầu',
    ];

    public const SHOP_FAULT = ['damaged', 'wrong_item', 'missing'];

    public const STATUSES = [
        'pending'   => ['Chờ duyệt', 'warning'],
        'approved'  => ['Đã duyệt (chờ nhận hàng)', 'info'],
        'refunded'  => ['Đã hoàn tiền', 'success'],
        'rejected'  => ['Từ chối', 'danger'],
        'cancelled' => ['Đã hủy', 'secondary'],
    ];

    public const REFUND_METHODS = [
        'bank_transfer' => 'Chuyển khoản ngân hàng',
        'gateway'       => 'Cổng thanh toán',
        'cash'          => 'Tiền mặt',
    ];

    /* ======================= TIỆN ÍCH NGHIỆP VỤ ======================= */

    public static function statusLabel(string $s): string { return self::STATUSES[$s][0] ?? $s; }
    public static function statusColor(string $s): string { return self::STATUSES[$s][1] ?? 'light'; }
    public static function reasonLabel(string $r): string { return self::REASONS[$r] ?? $r; }

    /** Đơn còn trong hạn trả hàng (completed & trong RETURN_DAYS ngày)? */
    public static function isWithinWindow(array $order): bool
    {
        if (($order['status'] ?? '') !== 'completed') return false;
        $refTime = $order['completed_at'] ?: ($order['updated_at'] ?? null);
        if (!$refTime) return false;
        return strtotime($refTime) >= strtotime('-' . self::RETURN_DAYS . ' days');
    }

    /**
     * Tính số tiền hoàn:
     *  - Phân bổ discount_amount theo tỷ lệ giá trị hàng trả / subtotal.
     *  - Chỉ hoàn phí ship nếu trả toàn bộ đơn, là lỗi của shop, và chưa từng hoàn phí ship trước đó.
     *  - Chặn trần không vượt quá (orders.total - tổng đã yêu cầu/hoàn trước đó).
     */
    public static function calculateRefund(array $order, int $itemsValue, bool $fullOrder, string $reason, int $alreadyRefunded = 0): int
    {
        $subtotal = (int)$order['subtotal'];
        $discount = (int)$order['discount_amount'];
        $discountShare = $subtotal > 0 ? (int)floor($discount * $itemsValue / $subtotal) : 0;
        $goodsRefund   = max(0, $itemsValue - $discountShare);
        $shipRefund    = ($fullOrder && in_array($reason, self::SHOP_FAULT, true) && $alreadyRefunded === 0)
            ? (int)$order['shipping_fee'] : 0;
        $cap = max(0, (int)$order['total'] - $alreadyRefunded);
        return min($goodsRefund + $shipRefund, $cap);
    }

    /* ======================= TRUY VẤN ======================= */

    /** Tổng số lượng đã yêu cầu trả (chưa bị từ chối/hủy) theo từng order_item_id. */
    public function returnedQtyMap(int $orderId): array
    {
        $st = $this->db->prepare(
            "SELECT ri.order_item_id, SUM(ri.quantity) AS qty
             FROM order_return_items ri
             JOIN order_returns r ON r.id = ri.return_id
             WHERE r.order_id = ? AND r.status IN ('pending','approved','refunded')
             GROUP BY ri.order_item_id");
        $st->execute([$orderId]);
        $map = [];
        foreach ($st->fetchAll() as $row) $map[(int)$row['order_item_id']] = (int)$row['qty'];
        return $map;
    }

    /** Danh sách phiếu trả hàng của 1 đơn (kèm sản phẩm trong mỗi phiếu). */
    public function forOrder(int $orderId): array
    {
        $st = $this->db->prepare("SELECT * FROM order_returns WHERE order_id = ? ORDER BY id DESC");
        $st->execute([$orderId]);
        $rows = $st->fetchAll();
        foreach ($rows as &$r) $r['items'] = $this->itemsOf((int)$r['id']);
        return $rows;
    }

    public function findById(int $id): ?array
    {
        $st = $this->db->prepare(
            "SELECT r.*, o.order_code, o.total AS order_total, o.subtotal AS order_subtotal,
                    o.discount_amount AS order_discount, o.shipping_fee AS order_shipping,
                    o.payment_method AS order_payment_method, u.full_name, u.email, u.phone
             FROM order_returns r
             JOIN orders o ON o.id = r.order_id
             JOIN users u  ON u.id = r.user_id
             WHERE r.id = ?");
        $st->execute([$id]);
        $r = $st->fetch();
        if (!$r) return null;
        $r['items'] = $this->itemsOf((int)$r['id']);
        return $r;
    }

    public function findByCode(string $code): ?array
    {
        $st = $this->db->prepare("SELECT id FROM order_returns WHERE return_code = ?");
        $st->execute([$code]);
        $id = $st->fetchColumn();
        return $id ? $this->findById((int)$id) : null;
    }

    public function all(string $status = ''): array
    {
        $sql = "SELECT r.*, o.order_code, u.full_name, u.email
                FROM order_returns r
                JOIN orders o ON o.id = r.order_id
                JOIN users u  ON u.id = r.user_id";
        $args = [];
        if (isset(self::STATUSES[$status])) { $sql .= " WHERE r.status = ?"; $args[] = $status; }
        $st = $this->db->prepare($sql . " ORDER BY r.status = 'pending' DESC, r.id DESC LIMIT 200");
        $st->execute($args);
        return $st->fetchAll();
    }

    public function pendingCount(): int
    {
        return (int)$this->db->query("SELECT COUNT(*) FROM order_returns WHERE status = 'pending'")->fetchColumn();
    }

    private function itemsOf(int $returnId): array
    {
        $st = $this->db->prepare(
            "SELECT ri.*, p.slug FROM order_return_items ri
             LEFT JOIN products p ON p.id = ri.product_id WHERE ri.return_id = ?");
        $st->execute([$returnId]);
        return $st->fetchAll();
    }

    /* ======================= KHÁCH HÀNG TẠO / HỦY ======================= */

    /**
     * Tạo phiếu trả hàng. Khóa dòng orders (FOR UPDATE) để chống gửi đồng thời vượt quá SL mua.
     * @param array $qtyByItemId [order_item_id => qty]
     * @return array [return_code|null, error|null]
     */
    public function create(
        int $userId,
        string $orderCode,
        array $qtyByItemId,
        string $reason,
        ?string $description,
        string $bankInfo,
        ?string $evidenceImage
    ): array {
        if (!isset(self::REASONS[$reason])) return [null, 'Lý do trả hàng không hợp lệ.'];

        $this->db->beginTransaction();
        try {
            $fail = function (string $msg): array { $this->db->rollBack(); return [null, $msg]; };

            $st = $this->db->prepare("SELECT * FROM orders WHERE order_code = ? AND user_id = ? FOR UPDATE");
            $st->execute([$orderCode, $userId]);
            $o = $st->fetch();
            if (!$o) return $fail('Không tìm thấy đơn hàng.');
            if (!self::isWithinWindow($o)) {
                return $fail('Đơn hàng không đủ điều kiện trả (chỉ áp dụng cho đơn đã hoàn thành trong vòng ' . self::RETURN_DAYS . ' ngày).');
            }

            $itSt = $this->db->prepare("SELECT * FROM order_items WHERE order_id = ?");
            $itSt->execute([$o['id']]);
            $orderItems = $itSt->fetchAll();
            $returnedMap = $this->returnedQtyMap((int)$o['id']);

            $lines = [];
            $itemsValue = 0;
            $fullOrder = empty($returnedMap);   // chỉ là trả toàn bộ đơn nếu chưa từng trả trước đó

            foreach ($orderItems as $oi) {
                $oiId = (int)$oi['id'];
                $maxQty = (int)$oi['quantity'] - ($returnedMap[$oiId] ?? 0);
                $want   = (int)($qtyByItemId[$oiId] ?? 0);
                if ($want < 0) return $fail('Số lượng trả không hợp lệ.');
                if ($want > $maxQty) return $fail("Số lượng trả của «{$oi['product_name']}» vượt quá giới hạn còn lại ($maxQty).");
                if ($want !== (int)$oi['quantity']) $fullOrder = false;
                if ($want > 0) {
                    $lines[] = ['oi' => $oi, 'qty' => $want];
                    $itemsValue += (int)$oi['unit_price'] * $want;
                }
            }
            if (!$lines) return $fail('Vui lòng chọn ít nhất 1 sản phẩm cần trả.');

            $st = $this->db->prepare("SELECT COALESCE(SUM(refund_amount), 0) FROM order_returns
                                      WHERE order_id = ? AND status IN ('pending','approved','refunded')");
            $st->execute([$o['id']]);
            $alreadyRefunded = (int)$st->fetchColumn();
            $refundAmount = self::calculateRefund($o, $itemsValue, $fullOrder, $reason, $alreadyRefunded);

            do {
                $code = 'TH' . date('YmdHis') . random_int(10, 99);
                $chk = $this->db->prepare("SELECT COUNT(*) FROM order_returns WHERE return_code = ?");
                $chk->execute([$code]);
            } while ($chk->fetchColumn() > 0);

            $this->db->prepare(
                "INSERT INTO order_returns (return_code, order_id, user_id, reason, description, evidence_image,
                                            refund_method, refund_bank_info, refund_amount, status)
                 VALUES (?,?,?,?,?,?,'bank_transfer',?,?,'pending')")
                ->execute([$code, $o['id'], $userId, $reason, $description, $evidenceImage, $bankInfo, $refundAmount]);
            $returnId = (int)$this->db->lastInsertId();

            $insItem = $this->db->prepare(
                "INSERT INTO order_return_items (return_id, order_item_id, product_id, product_name, unit_price, quantity)
                 VALUES (?,?,?,?,?,?)");
            foreach ($lines as $l) {
                $insItem->execute([$returnId, $l['oi']['id'], $l['oi']['product_id'], $l['oi']['product_name'], $l['oi']['unit_price'], $l['qty']]);
            }

            $this->db->commit();
            return [$code, null];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    /** Khách tự hủy phiếu khi còn chờ duyệt. */
    public function cancelByUser(string $returnCode, int $userId): bool
    {
        $st = $this->db->prepare("UPDATE order_returns SET status = 'cancelled' WHERE return_code = ? AND user_id = ? AND status = 'pending'");
        $st->execute([$returnCode, $userId]);
        return $st->rowCount() === 1;
    }

    /* ======================= ADMIN XỬ LÝ ======================= */

    public function approve(int $id, ?string $adminNote): ?string
    {
        $this->db->beginTransaction();
        try {
            $st = $this->db->prepare("SELECT status FROM order_returns WHERE id = ? FOR UPDATE");
            $st->execute([$id]);
            $status = $st->fetchColumn();
            if (!$status) { $this->db->rollBack(); return 'Không tìm thấy phiếu trả hàng.'; }
            if ($status !== 'pending') { $this->db->rollBack(); return 'Chỉ có thể duyệt phiếu đang ở trạng thái chờ duyệt.'; }

            $this->db->prepare("UPDATE order_returns SET status = 'approved', admin_note = ? WHERE id = ?")
                     ->execute([$adminNote ?: null, $id]);
            $this->db->commit();
            return null;
        } catch (Throwable $e) { if ($this->db->inTransaction()) $this->db->rollBack(); throw $e; }
    }

    public function reject(int $id, string $adminNote): ?string
    {
        if (trim($adminNote) === '') return 'Vui lòng nhập lý do từ chối.';
        $this->db->beginTransaction();
        try {
            $st = $this->db->prepare("SELECT status FROM order_returns WHERE id = ? FOR UPDATE");
            $st->execute([$id]);
            $status = $st->fetchColumn();
            if (!$status) { $this->db->rollBack(); return 'Không tìm thấy phiếu trả hàng.'; }
            if ($status !== 'pending') { $this->db->rollBack(); return 'Chỉ có thể từ chối phiếu đang ở trạng thái chờ duyệt.'; }

            $this->db->prepare("UPDATE order_returns SET status = 'rejected', admin_note = ? WHERE id = ?")
                     ->execute([trim($adminNote), $id]);
            $this->db->commit();
            return null;
        } catch (Throwable $e) { if ($this->db->inTransaction()) $this->db->rollBack(); throw $e; }
    }

    /**
     * Xác nhận đã nhận hàng & hoàn tiền (approved -> refunded):
     *  1. Khóa dòng order_returns để đảm bảo chỉ chạy 1 lần.
     *  2. Luôn giảm sold_count; chỉ cộng lại stock nếu $restock = true (hàng còn nguyên vẹn).
     *  3. Thu hồi điểm thưởng tương ứng (không âm điểm).
     */
    public function completeRefund(int $id, bool $restock, string $refundMethod, ?string $refundRef, ?string $adminNote): ?string
    {
        if (!isset(self::REFUND_METHODS[$refundMethod])) return 'Phương thức hoàn tiền không hợp lệ.';

        $this->db->beginTransaction();
        try {
            $st = $this->db->prepare("SELECT * FROM order_returns WHERE id = ? FOR UPDATE");
            $st->execute([$id]);
            $ret = $st->fetch();
            if (!$ret) { $this->db->rollBack(); return 'Không tìm thấy phiếu trả hàng.'; }
            if ($ret['status'] !== 'approved') { $this->db->rollBack(); return 'Chỉ có thể xác nhận hoàn tiền cho phiếu đã duyệt.'; }

            $ordSt = $this->db->prepare("SELECT * FROM orders WHERE id = ?");
            $ordSt->execute([$ret['order_id']]);
            $order = $ordSt->fetch();

            $this->db->prepare(
                "UPDATE order_returns SET status = 'refunded', restock = ?, refund_method = ?, refund_ref = ?,
                                          admin_note = COALESCE(?, admin_note) WHERE id = ?")
                ->execute([$restock ? 1 : 0, $refundMethod, $refundRef ?: null, $adminNote !== '' ? $adminNote : null, $id]);

            if ($restock) {
                $this->db->prepare(
                    "UPDATE products p JOIN order_return_items ri ON ri.product_id = p.id
                     SET p.stock = p.stock + ri.quantity, p.sold_count = GREATEST(p.sold_count - ri.quantity, 0)
                     WHERE ri.return_id = ?")->execute([$id]);
            } else {
                $this->db->prepare(
                    "UPDATE products p JOIN order_return_items ri ON ri.product_id = p.id
                     SET p.sold_count = GREATEST(p.sold_count - ri.quantity, 0)
                     WHERE ri.return_id = ?")->execute([$id]);
            }

            if ($order) (new Loyalty())->clawbackReturn($ret, $order);

            $this->db->commit();
            return null;
        } catch (Throwable $e) { if ($this->db->inTransaction()) $this->db->rollBack(); throw $e; }
    }
}
