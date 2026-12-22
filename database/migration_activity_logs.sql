-- =====================================================================
-- NHẬT KÝ THAO TÁC NHÂN VIÊN / QUẢN TRỊ VIÊN (activity_logs - Append-only)
-- Chạy trên DB đã có sẵn:  mysql -uroot bookstore < database/migration_activity_logs.sql
-- (Đã tích hợp sẵn trong schema.sql cho lần cài mới.)
-- =====================================================================
USE bookstore;

CREATE TABLE IF NOT EXISTS activity_logs (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id      INT UNSIGNED NULL,                      -- FK users(id) ON DELETE SET NULL
    actor_name   VARCHAR(100) NOT NULL,                  -- snapshot tên người thao tác
    actor_role   ENUM('admin','staff') NOT NULL,
    module       VARCHAR(30)  NOT NULL,                  -- order, return, product, category, purchase, supplier, coupon, reward, user, staff, setting, auth
    action       VARCHAR(40)  NOT NULL,                  -- create, update, delete, status, paid, approve, reject, refund, cancel, lock, reset_password, login, logout
    target_id    INT UNSIGNED NULL,                      -- ID bản ghi bị tác động
    target_label VARCHAR(150) NULL,                      -- nhãn dễ đọc: mã đơn, tên sản phẩm, email...
    summary      VARCHAR(255) NOT NULL,                  -- mô tả tiếng Việt ngắn gọn
    changes      JSON         NULL,                      -- {"field": [oldValue, newValue]}
    ip_address   VARCHAR(45)  NULL,
    created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_al_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_al_created (created_at),
    INDEX idx_al_user (user_id, created_at),
    INDEX idx_al_module (module, target_id)
) ENGINE=InnoDB;
