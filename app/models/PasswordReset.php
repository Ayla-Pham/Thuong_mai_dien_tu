<?php
/**
 * Model PasswordReset: quản lý token khôi phục mật khẩu cho KHÁCH HÀNG (role = 'customer').
 *
 * Bảo mật:
 *  - Chỉ lưu SHA-256(token) vào DB (không lưu token gốc).
 *  - Hiệu lực 15 phút, dùng đúng 1 lần (used_at).
 *  - Chống spam: giới hạn gửi lại tối đa 1 lần / 60 giây cho cùng 1 tài khoản.
 */
class PasswordReset extends Model
{
    public const EXPIRE_MINUTES = 15;
    public const COOLDOWN_SECONDS = 60;

    /**
     * Tạo token mới cho khách hàng. Trả về [plainToken, null] hoặc [null, 'cooldown'].
     */
    public function issue(int $userId): array
    {
        // Chống spam trong 60 giây
        $st = $this->db->prepare(
            "SELECT created_at FROM password_resets WHERE user_id = ? ORDER BY id DESC LIMIT 1"
        );
        $st->execute([$userId]);
        $last = $st->fetchColumn();
        if ($last && (time() - strtotime($last)) < self::COOLDOWN_SECONDS) {
            return [null, 'cooldown'];
        }

        $plain = bin2hex(random_bytes(32));
        $hash  = hash('sha256', $plain);
        $exp   = date('Y-m-d H:i:s', time() + self::EXPIRE_MINUTES * 60);

        $this->db->prepare(
            "INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?,?,?)"
        )->execute([$userId, $hash, $exp]);

        return [$plain, null];
    }

    /** Tìm bản ghi token hợp lệ (chưa dùng, còn hạn, user là customer & đang hoạt động). */
    public function findValid(string $plainToken): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $plainToken)) return null;
        $hash = hash('sha256', $plainToken);
        $st = $this->db->prepare(
            "SELECT pr.*, u.email, u.full_name
             FROM password_resets pr
             JOIN users u ON u.id = pr.user_id
             WHERE pr.token_hash = ?
               AND pr.used_at IS NULL
               AND pr.expires_at >= NOW()
               AND u.role = 'customer'
               AND u.is_active = 1
             LIMIT 1"
        );
        $st->execute([$hash]);
        return $st->fetch() ?: null;
    }

    /** Đổi mật khẩu và vô hiệu hóa toàn bộ token chưa dùng của tài khoản đó trong 1 transaction. */
    public function consumeAndUpdatePassword(string $plainToken, string $newPassword): bool
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $plainToken)) return false;
        $hash = hash('sha256', $plainToken);

        $this->db->beginTransaction();
        try {
            $st = $this->db->prepare(
                "SELECT pr.id, pr.user_id
                 FROM password_resets pr
                 JOIN users u ON u.id = pr.user_id
                 WHERE pr.token_hash = ? AND pr.used_at IS NULL AND pr.expires_at >= NOW()
                   AND u.role = 'customer' AND u.is_active = 1
                 FOR UPDATE"
            );
            $st->execute([$hash]);
            $row = $st->fetch();
            if (!$row) { $this->db->rollBack(); return false; }

            $this->db->prepare("UPDATE users SET password = ? WHERE id = ?")
                     ->execute([password_hash($newPassword, PASSWORD_BCRYPT), $row['user_id']]);
            // Vô hiệu hóa token hiện tại lẫn mọi token cũ chưa dùng của user này
            $this->db->prepare("UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL")
                     ->execute([$row['user_id']]);
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }
}
