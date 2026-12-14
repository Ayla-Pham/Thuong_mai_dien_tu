<?php
/**
 * Loyalty: HẠNG THÀNH VIÊN "MỌT SÁCH" & ĐỔI ĐIỂM LẤY VOUCHER.
 *
 *  - Cộng điểm: hoàn thành đơn (1 điểm / 1.000đ tiền hàng thực trả × hệ số hạng), đánh giá sản phẩm lần đầu (+20).
 *  - Hạng tính theo lifetime_points (tổng điểm trọn đời) => đổi quà không làm tụt hạng.
 *  - Đổi điểm theo MẪU GÓI do admin tạo (loyalty_rewards) => sinh MÃ CÁ NHÂN trong coupons
 *    (user_id, reward_id, snapshot giá trị giảm, hạn = ngày đổi + valid_days, dùng 1 lần).
 *  - Mọi biến động ghi vào sổ cái point_transactions; UNIQUE(user_id, reason, ref_id) chống cộng trùng.
 */
class Loyalty extends Model
{
    /** Các hạng: [điểm tối thiểu, tên, biểu tượng, hệ số nhân điểm khi mua hàng]. Sắp xếp tăng dần. */
    public const TIERS = [
        ['min' => 0,    'name' => 'Tân Binh', 'icon' => '🥉', 'rate' => 1.0],
        ['min' => 200,  'name' => 'Mọt Sách', 'icon' => '🥈', 'rate' => 1.2],
        ['min' => 1000, 'name' => 'Học Giả',  'icon' => '🥇', 'rate' => 1.5],
    ];

    public const REVIEW_POINTS = 20;

    /* ======================= HẠNG ======================= */

    /** Hạng hiện tại + hạng kế tiếp + % tiến độ lên hạng. */
    public static function tier(int $lifetime): array
    {
        $cur = self::TIERS[0]; $next = null;
        foreach (self::TIERS as $t) {
            if ($lifetime >= $t['min']) $cur = $t; elseif (!$next) $next = $t;
        }
        $progress = $next ? (int)floor(($lifetime - $cur['min']) * 100 / ($next['min'] - $cur['min'])) : 100;
        return ['current' => $cur, 'next' => $next, 'progress' => $progress,
                'missing' => $next ? $next['min'] - $lifetime : 0];
    }

    /* ======================= CỘNG ĐIỂM ======================= */

    /** Ghi sổ cái. @return bool false nếu đã từng ghi (trùng user_id + reason + ref_id) */
    private function ledger(int $userId, int $points, string $reason, int $refId, string $note): bool
    {
        $st = $this->db->prepare("INSERT IGNORE INTO point_transactions (user_id, points, reason, ref_id, note) VALUES (?,?,?,?,?)");
        $st->execute([$userId, $points, $reason, $refId, $note]);
        return $st->rowCount() === 1;
    }

    /**
     * Cộng điểm: chỉ cộng số dư khi ghi sổ cái thành công (lần đầu) => gọi lặp không cộng trùng.
     * Không tự mở transaction để có thể chạy bên trong transaction của Order.
     */
    private function earn(int $userId, int $points, string $reason, int $refId, string $note): bool
    {
        if ($points <= 0 || !$this->ledger($userId, $points, $reason, $refId, $note)) return false;
        $this->db->prepare("UPDATE users SET points = points + ?, lifetime_points = lifetime_points + ? WHERE id = ?")
                 ->execute([$points, $points, $userId]);
        return true;
    }

    /** Gọi khi đơn chuyển sang "completed". Hệ số theo hạng TẠI THỜI ĐIỂM hoàn thành. @return int số điểm được cộng */
    public function awardOrder(array $order): int
    {
        $st = $this->db->prepare("SELECT lifetime_points FROM users WHERE id = ? FOR UPDATE");
        $st->execute([$order['user_id']]);
        $rate = self::tier((int)$st->fetchColumn())['current']['rate'];
        $points = (int)floor(((int)$order['subtotal'] - (int)$order['discount_amount']) / 1000 * $rate);
        $note = 'Hoàn thành đơn ' . $order['order_code'] . ($rate > 1 ? " (x$rate)" : '');
        return $this->earn((int)$order['user_id'], $points, 'order', (int)$order['id'], $note) ? $points : 0;
    }

    /** Gọi khi khách đánh giá. Chỉ lần đầu với mỗi sản phẩm mới được cộng (xóa rồi đánh giá lại không cộng nữa). */
    public function awardReview(int $userId, int $productId, string $productName): int
    {
        return $this->earn($userId, self::REVIEW_POINTS, 'review', $productId, 'Đánh giá «' . $productName . '»')
            ? self::REVIEW_POINTS : 0;
    }

    /**
     * Thu hồi điểm khi hoàn tiền trả hàng (chạy bên trong transaction của OrderReturn::completeRefund).
     * Trừ tỷ lệ tương ứng với điểm đơn gốc; nếu khách đã tiêu hết điểm thì trừ tối đa về 0 (không âm).
     */
    public function clawbackReturn(array $ret, array $order): int
    {
        $st = $this->db->prepare("SELECT points FROM point_transactions WHERE user_id = ? AND reason = 'order' AND ref_id = ?");
        $st->execute([$order['user_id'], $order['id']]);
        $earned = (int)$st->fetchColumn();
        if ($earned <= 0) return 0;

        $paidGoods = max(1, (int)$order['subtotal'] - (int)$order['discount_amount']);
        $ratio = min(1.0, (int)$ret['refund_amount'] / $paidGoods);
        $clawback = min($earned, (int)round($earned * $ratio));
        if ($clawback <= 0) return 0;

        $note = 'Thu hồi điểm do trả hàng ' . $ret['return_code'];
        if (!$this->ledger((int)$order['user_id'], -$clawback, 'refund', (int)$ret['id'], $note)) return 0;

        $this->db->prepare("UPDATE users SET points = GREATEST(CAST(points AS SIGNED) - ?, 0),
                                             lifetime_points = GREATEST(CAST(lifetime_points AS SIGNED) - ?, 0)
                            WHERE id = ?")->execute([$clawback, $clawback, $order['user_id']]);
        return $clawback;
    }

    /* ======================= ĐỔI ĐIỂM ======================= */

    /**
     * Đổi điểm lấy mã cá nhân từ một mẫu gói. An toàn khi bấm đúp / mở nhiều tab:
     *  1. Khóa dòng GÓI (FOR UPDATE) => các lượt đổi cùng gói xếp hàng, đếm "số lần khách đã đổi" chính xác.
     *  2. Trừ điểm bằng UPDATE CÓ ĐIỀU KIỆN (points >= cost) và kiểm tra rowCount => DB không bao giờ để âm điểm
     *     (thêm một lớp: cột points là UNSIGNED).
     *  3. Tăng redeemed_count cũng có điều kiện (< total_limit) => không phát vượt số suất.
     *  4. Trừ điểm + phát mã + ghi sổ cái trong CÙNG transaction => không có chuyện trừ điểm mà không có mã, hay ngược lại.
     * (Chặn gửi lặp cùng một form bằng token dùng 1 lần ở AccountController::redeem.)
     *
     * @return array [mã voucher|null, thông báo lỗi|null]
     */
    public function redeem(int $userId, int $rewardId): array
    {
        $this->db->beginTransaction();
        try {
            $fail = function (string $msg): array { $this->db->rollBack(); return [null, $msg]; };

            $st = $this->db->prepare("SELECT * FROM loyalty_rewards WHERE id = ? FOR UPDATE");
            $st->execute([$rewardId]);
            $r = $st->fetch();
            $today = date('Y-m-d');
            if (!$r || !$r['is_active'])                          return $fail('Gói đổi điểm không tồn tại hoặc đã ngừng.');
            if ($r['start_date'] && $today < $r['start_date'])    return $fail('Gói này chưa mở đổi.');
            if ($r['end_date'] && $today > $r['end_date'])        return $fail('Gói này đã hết thời gian đổi.');
            if ($r['total_limit'] !== null && $r['redeemed_count'] >= $r['total_limit']) return $fail('Gói này đã hết suất.');

            if ($r['per_user_limit'] !== null) {
                $st = $this->db->prepare("SELECT COUNT(*) FROM coupons WHERE user_id = ? AND reward_id = ?");
                $st->execute([$userId, $rewardId]);
                if ((int)$st->fetchColumn() >= (int)$r['per_user_limit']) {
                    return $fail('Bạn đã đổi gói này tối đa ' . (int)$r['per_user_limit'] . ' lần.');
                }
            }

            $cost = (int)$r['points_cost'];
            $st = $this->db->prepare("UPDATE users SET points = points - ? WHERE id = ? AND points >= ?");
            $st->execute([$cost, $userId, $cost]);
            if ($st->rowCount() !== 1) return $fail("Bạn không đủ điểm (cần $cost điểm).");

            $st = $this->db->prepare("UPDATE loyalty_rewards SET redeemed_count = redeemed_count + 1
                                      WHERE id = ? AND (total_limit IS NULL OR redeemed_count < total_limit)");
            $st->execute([$rewardId]);
            if ($st->rowCount() !== 1) return $fail('Gói này đã hết suất.');

            do {   // sinh mã ngẫu nhiên, không trùng
                $code = 'MS' . strtoupper(bin2hex(random_bytes(4)));
                $chk = $this->db->prepare("SELECT COUNT(*) FROM coupons WHERE code = ?");
                $chk->execute([$code]);
            } while ($chk->fetchColumn() > 0);

            // Mã cá nhân: SNAPSHOT điều kiện của gói tại thời điểm đổi
            $this->db->prepare("INSERT INTO coupons (user_id, reward_id, code, discount_type, discount_value, max_discount, min_order,
                                    usage_limit, used_count, start_date, end_date, is_active)
                                VALUES (?,?,?,?,?,?,?,1,0,?,?,1)")
                     ->execute([$userId, $rewardId, $code, $r['discount_type'], $r['discount_value'], $r['max_discount'],
                                $r['min_order'], $today, date('Y-m-d', strtotime('+' . (int)$r['valid_days'] . ' days'))]);
            $couponId = (int)$this->db->lastInsertId();
            $this->ledger($userId, -$cost, 'redeem', $couponId, 'Đổi «' . $r['title'] . '» - mã ' . $code);

            $this->db->commit();
            return [$code, null];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    /* ======================= HIỂN THỊ ======================= */

    /**
     * Các gói khách đang xem được (bật + trong thời gian mở đổi), kèm trạng thái với khách này:
     * 'ok' | 'not_enough' | 'sold_out' | 'user_limit'; 'remaining' = số suất còn lại (null = không giới hạn).
     */
    public function rewardsFor(int $userId, int $points): array
    {
        $st = $this->db->prepare(
            "SELECT r.*, (SELECT COUNT(*) FROM coupons c WHERE c.reward_id = r.id AND c.user_id = ?) AS my_count
             FROM loyalty_rewards r
             WHERE r.is_active = 1
               AND (r.start_date IS NULL OR r.start_date <= CURDATE())
               AND (r.end_date IS NULL OR r.end_date >= CURDATE())
             ORDER BY r.points_cost");
        $st->execute([$userId]);
        return array_map(function ($r) use ($points) {
            $r['remaining'] = $r['total_limit'] === null ? null : max(0, (int)$r['total_limit'] - (int)$r['redeemed_count']);
            $r['state'] = $r['remaining'] === 0 ? 'sold_out'
                        : ($r['per_user_limit'] !== null && $r['my_count'] >= $r['per_user_limit'] ? 'user_limit'
                        : ($points < $r['points_cost'] ? 'not_enough' : 'ok'));
            return $r;
        }, $st->fetchAll());
    }

    /** Dữ liệu cho trang "Điểm thưởng": điểm, hạng, gói đổi, lịch sử, voucher riêng. */
    public function summary(int $userId): array
    {
        $st = $this->db->prepare("SELECT points, lifetime_points FROM users WHERE id = ?");
        $st->execute([$userId]);
        $u = $st->fetch() ?: ['points' => 0, 'lifetime_points' => 0];

        $st = $this->db->prepare("SELECT * FROM point_transactions WHERE user_id = ? ORDER BY id DESC LIMIT 30");
        $st->execute([$userId]);
        $history = $st->fetchAll();

        $st = $this->db->prepare("SELECT * FROM coupons WHERE user_id = ? ORDER BY id DESC");
        $st->execute([$userId]);
        $today = date('Y-m-d');
        $vouchers = array_map(function ($c) use ($today) {
            $c['state'] = $c['used_count'] >= $c['usage_limit'] ? 'used'
                        : (($c['end_date'] && $today > $c['end_date']) || !$c['is_active'] ? 'expired' : 'usable');
            return $c;
        }, $st->fetchAll());

        return ['points' => (int)$u['points'], 'lifetime' => (int)$u['lifetime_points'],
                'tier' => self::tier((int)$u['lifetime_points']), 'history' => $history, 'vouchers' => $vouchers,
                'rewards' => $this->rewardsFor($userId, (int)$u['points'])];
    }
}
