<?php
/** Model LoyaltyReward: CRUD MẪU GÓI đổi điểm cho admin (mã cá nhân sinh ra nằm ở bảng coupons). */
class LoyaltyReward extends Model
{
    /** Giá trị quy đổi dùng để GỢI Ý số điểm: 1 điểm ≈ 150đ (giảm cố định), ≈ 200đ (giảm %, tính theo trần giảm). */
    public const VND_PER_POINT_FIXED = 150;
    public const VND_PER_POINT_PERCENT = 200;

    /** Số điểm gợi ý cho một gói (admin vẫn được sửa tay). */
    public static function suggestPoints(string $type, int $value, ?int $max, int $minOrder): int
    {
        if ($type === 'fixed') return (int)ceil($value / self::VND_PER_POINT_FIXED);
        $worth = $max ?? (int)floor($minOrder * $value / 100);   // không có trần => ước lượng theo đơn tối thiểu
        return max(1, (int)ceil($worth / self::VND_PER_POINT_PERCENT));
    }

    /** Danh sách gói + số mã đã phát còn hiệu lực / đã dùng. */
    public function all(): array
    {
        return $this->db->query(
            "SELECT r.*,
                    (SELECT COUNT(*) FROM coupons c WHERE c.reward_id = r.id AND c.used_count >= c.usage_limit) AS used_codes
             FROM loyalty_rewards r ORDER BY r.is_active DESC, r.points_cost")->fetchAll();
    }

    public function find(int $id): ?array
    {
        $st = $this->db->prepare("SELECT * FROM loyalty_rewards WHERE id = ?");
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    /** Thêm/sửa gói. Sửa gói KHÔNG đụng tới mã cá nhân đã phát (chúng giữ snapshot điều kiện lúc đổi). */
    public function save(?int $id, array $d): void
    {
        $v = [$d['title'], $d['discount_type'], $d['discount_value'], $d['max_discount'], $d['min_order'], $d['points_cost'],
              $d['valid_days'], $d['total_limit'], $d['per_user_limit'], $d['start_date'], $d['end_date'], $d['is_active']];
        if ($id === null) {
            $this->db->prepare("INSERT INTO loyalty_rewards (title, discount_type, discount_value, max_discount, min_order, points_cost,
                                    valid_days, total_limit, per_user_limit, start_date, end_date, is_active)
                                VALUES (?,?,?,?,?,?,?,?,?,?,?,?)")->execute($v);
        } else {
            $this->db->prepare("UPDATE loyalty_rewards SET title=?, discount_type=?, discount_value=?, max_discount=?, min_order=?,
                                    points_cost=?, valid_days=?, total_limit=?, per_user_limit=?, start_date=?, end_date=?, is_active=?
                                WHERE id=?")->execute([...$v, $id]);
        }
    }

    /** Gói đã từng được đổi => chỉ tắt để giữ lịch sử; chưa ai đổi => xóa hẳn. @return bool true nếu xóa hẳn */
    public function delete(int $id): bool
    {
        $r = $this->find($id);
        if (!$r) return false;
        if ((int)$r['redeemed_count'] > 0) {
            $this->db->prepare("UPDATE loyalty_rewards SET is_active = 0 WHERE id = ?")->execute([$id]);
            return false;
        }
        $this->db->prepare("DELETE FROM loyalty_rewards WHERE id = ?")->execute([$id]);
        return true;
    }
}
