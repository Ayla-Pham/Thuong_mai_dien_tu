-- =====================================================================
-- GỢI Ý CÁ NHÂN HÓA: lưu hành vi xem sản phẩm / tìm kiếm của khách đã đăng nhập
-- Chạy trên DB đã có sẵn:  mysql -uroot bookstore < database/migration_recommend.sql
-- (Bảng cũng đã được thêm vào cuối schema.sql cho lần cài mới.)
-- =====================================================================
USE bookstore;

CREATE TABLE IF NOT EXISTS user_activities (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    action      ENUM('view','search') NOT NULL,
    product_id  INT UNSIGNED NULL,                      -- dùng cho action = view
    keyword     VARCHAR(100) NULL,                      -- dùng cho action = search
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ua_user FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
    CONSTRAINT fk_ua_prod FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    INDEX idx_ua_user (user_id, created_at)
) ENGINE=InnoDB;
