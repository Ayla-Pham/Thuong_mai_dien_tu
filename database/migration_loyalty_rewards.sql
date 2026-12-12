-- =====================================================================
-- GÓI ĐỔI ĐIỂM DO ADMIN QUẢN LÝ (loyalty_rewards) - tách khỏi mã cá nhân (coupons)
-- Chạy SAU migration_loyalty.sql:  mysql -uroot bookstore < database/migration_loyalty_rewards.sql
-- (Đã có trong schema.sql + seed.sql cho lần cài mới.)
--
--  loyalty_rewards = MẪU GÓI: điểm cần đổi, giá trị giảm, số suất phát hành, giới hạn mỗi khách,
--                    số ngày hiệu lực sau khi đổi, thời gian mở đổi.
--  coupons         = MÃ CÁ NHÂN sinh ra khi đổi: user_id, code duy nhất, snapshot giá trị giảm,
--                    end_date = ngày đổi + valid_days, usage_limit = 1. Sửa/tắt mẫu gói KHÔNG ảnh hưởng mã đã phát.
-- =====================================================================
USE bookstore;

CREATE TABLE IF NOT EXISTS loyalty_rewards (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title           VARCHAR(100)  NOT NULL,
    discount_type   ENUM('percent','fixed') NOT NULL,
    discount_value  DECIMAL(12,0) NOT NULL,
    max_discount    DECIMAL(12,0) NULL,                 -- trần giảm khi giảm theo %
    min_order       DECIMAL(12,0) NOT NULL DEFAULT 0,
    points_cost     INT UNSIGNED  NOT NULL,             -- số điểm cần để đổi
    valid_days      SMALLINT UNSIGNED NOT NULL DEFAULT 30,   -- mã cá nhân hết hạn sau N ngày kể từ lúc đổi
    total_limit     INT UNSIGNED  NULL,                 -- tổng số suất phát hành, NULL = không giới hạn
    redeemed_count  INT UNSIGNED  NOT NULL DEFAULT 0,   -- đã phát bao nhiêu suất
    per_user_limit  INT UNSIGNED  NULL,                 -- mỗi khách đổi tối đa bao nhiêu lần, NULL = không giới hạn
    start_date      DATE NULL,                          -- thời gian MỞ ĐỔI gói (khác hạn dùng của mã)
    end_date        DATE NULL,
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_lr_points CHECK (points_cost > 0)
) ENGINE=InnoDB;

-- Mã cá nhân biết mình sinh ra từ gói nào (xóa gói => giữ mã, chỉ mất liên kết)
ALTER TABLE coupons
    ADD COLUMN reward_id INT UNSIGNED NULL AFTER user_id,
    ADD CONSTRAINT fk_cp_reward FOREIGN KEY (reward_id) REFERENCES loyalty_rewards(id) ON DELETE SET NULL,
    ADD INDEX idx_cp_user_reward (user_id, reward_id);

-- 3 gói mặc định (giống các gói trước đây viết cứng trong code)
INSERT INTO loyalty_rewards (title, discount_type, discount_value, max_discount, min_order, points_cost, valid_days) VALUES
('Voucher 15.000đ', 'fixed',   15000, NULL,   50000,  100, 30),
('Voucher 40.000đ', 'fixed',   40000, NULL,   150000, 250, 30),
('Giảm 15% đơn hàng', 'percent', 15,  100000, 200000, 500, 30);
