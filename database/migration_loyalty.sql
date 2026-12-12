-- =====================================================================
-- HẠNG THÀNH VIÊN "MỌT SÁCH" & ĐỔI ĐIỂM LẤY VOUCHER
-- Chạy trên DB đã có sẵn:  mysql -uroot bookstore < database/migration_loyalty.sql
-- (Các cột/bảng này cũng đã có trong schema.sql cho lần cài mới.)
-- =====================================================================
USE bookstore;

-- Điểm hiện có (dùng để đổi quà) và tổng điểm tích lũy trọn đời (dùng để xếp hạng, không giảm khi đổi quà)
ALTER TABLE users
    ADD COLUMN points          INT UNSIGNED NOT NULL DEFAULT 0 AFTER is_active,
    ADD COLUMN lifetime_points INT UNSIGNED NOT NULL DEFAULT 0 AFTER points;

-- Mã giảm giá riêng: user_id = NULL là mã công khai, có giá trị là mã đổi từ điểm của khách đó
ALTER TABLE coupons
    ADD COLUMN user_id INT UNSIGNED NULL AFTER id,
    ADD CONSTRAINT fk_cp_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE;

-- Sổ cái cộng/trừ điểm. UNIQUE(user_id, reason, ref_id) chống cộng trùng (vd: 1 đơn chỉ được cộng 1 lần)
CREATE TABLE IF NOT EXISTS point_transactions (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    points      INT NOT NULL,                           -- dương = cộng, âm = trừ
    reason      ENUM('order','review','redeem') NOT NULL,
    ref_id      INT UNSIGNED NOT NULL,                  -- order.id | product.id | coupon.id
    note        VARCHAR(255) NOT NULL,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ptx_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY uq_ptx (user_id, reason, ref_id),
    INDEX idx_ptx_user (user_id, id)
) ENGINE=InnoDB;

-- Cộng điểm bù cho các đơn đã hoàn thành trước khi có tính năng (1 điểm / 1.000đ thực trả tiền hàng)
INSERT IGNORE INTO point_transactions (user_id, points, reason, ref_id, note)
SELECT user_id, FLOOR((subtotal - discount_amount) / 1000), 'order', id, CONCAT('Hoàn thành đơn ', order_code)
FROM orders WHERE status = 'completed' AND subtotal - discount_amount >= 1000;

UPDATE users u
JOIN (SELECT user_id, SUM(points) AS s FROM point_transactions GROUP BY user_id) t ON t.user_id = u.id
SET u.points = t.s, u.lifetime_points = t.s;
