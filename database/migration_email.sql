-- =====================================================================
-- EMAIL THÔNG BÁO ĐƠN HÀNG & KHÔI PHỤC MẬT KHẨU (email_logs, password_resets)
-- Chạy trên DB đã có sẵn:  mysql -uroot bookstore < database/migration_email.sql
-- (Đã tích hợp sẵn trong schema.sql và bookstore_full.sql.)
-- =====================================================================
USE bookstore;

CREATE TABLE IF NOT EXISTS email_logs (
    id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    to_email      VARCHAR(150) NOT NULL,
    subject       VARCHAR(255) NOT NULL,
    body_html     MEDIUMTEXT   NOT NULL,
    type          ENUM('order_confirmed','order_completed','password_reset','other') NOT NULL DEFAULT 'other',
    status        ENUM('mock','sent','failed') NOT NULL DEFAULT 'mock',
    error_message VARCHAR(255) NULL,
    created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_el_created (created_at),
    INDEX idx_el_to (to_email)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS password_resets (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    token_hash  CHAR(64)     NOT NULL UNIQUE,            -- SHA-256(token), KHÔNG lưu token thô
    expires_at  DATETIME     NOT NULL,                   -- hiệu lực 15 phút
    used_at     DATETIME     NULL,                       -- NULL = chưa dùng
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_pr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_pr_user (user_id, created_at)
) ENGINE=InnoDB;
