-- =====================================================================
-- NÂNG CẤP THANH TOÁN:
--  1. VietQR động + cấu hình ngân hàng + biên lai chuyển khoản (storage/payments/)
--  2. Nhật ký giao dịch (payment_transactions) phục vụ đối soát & hoàn tiền
--  3. Hạn thanh toán (payment_expires_at) & đổi phương thức thanh toán
--  4. Chế độ VNPay Demo nội bộ (vnpay_demo_enabled)
-- Chạy trên DB đã có sẵn:  mysql -uroot bookstore < database/migration_payment.sql
-- (Đã tích hợp sẵn trong schema.sql cho lần cài mới.)
-- =====================================================================
USE bookstore;

-- 1) Bổ sung cột biên lai chuyển khoản & hạn thanh toán cho orders
ALTER TABLE orders
    ADD COLUMN payment_proof      VARCHAR(100) NULL AFTER payment_status,
    ADD COLUMN payment_proof_note VARCHAR(255) NULL AFTER payment_proof,
    ADD COLUMN payment_expires_at DATETIME     NULL AFTER payment_proof_note;

-- 2) Bảng nhật ký giao dịch thanh toán (đối soát VNPay / VietQR / COD)
CREATE TABLE IF NOT EXISTS payment_transactions (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id        INT UNSIGNED NOT NULL,
    provider        ENUM('vnpay','vnpay_demo','bank_transfer','cod') NOT NULL,
    txn_ref         VARCHAR(64)  NOT NULL,
    gateway_txn_no  VARCHAR(64)  NULL,                  -- mã giao dịch từ cổng (vnp_TransactionNo / mã CK)
    bank_code       VARCHAR(30)  NULL,
    amount          DECIMAL(12,0) NOT NULL,
    status          ENUM('pending','success','failed','cancelled') NOT NULL DEFAULT 'pending',
    response_code   VARCHAR(20)  NULL,
    note            VARCHAR(255) NULL,
    raw_payload     TEXT         NULL,
    created_at      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_paytx_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    INDEX idx_paytx_order (order_id, id),
    INDEX idx_paytx_ref (txn_ref)
) ENGINE=InnoDB;

-- 3) Cài đặt tài khoản ngân hàng nhận VietQR & chế độ VNPay Demo nội bộ
INSERT IGNORE INTO settings (name, value) VALUES
('bank_code', 'VCB'),
('bank_name', 'Vietcombank'),
('bank_account_no', '0123456789'),
('bank_account_name', 'CONG TY BOOKSTORE'),
('vnpay_demo_enabled', '1');
