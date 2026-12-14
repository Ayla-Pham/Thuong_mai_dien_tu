-- =====================================================================
-- CHỨC NĂNG TRẢ HÀNG & HOÀN TIỀN (order_returns, order_return_items)
-- Chạy trên DB đã có sẵn:  mysql -uroot bookstore < database/migration_returns.sql
-- (Đã tích hợp sẵn trong schema.sql cho lần cài mới.)
-- =====================================================================
USE bookstore;

-- 1) Mốc hoàn thành đơn để tính hạn 7 ngày trả hàng (không phụ thuộc updated_at)
ALTER TABLE orders
    ADD COLUMN completed_at DATETIME NULL AFTER status;

UPDATE orders SET completed_at = updated_at WHERE status = 'completed' AND completed_at IS NULL;

-- 2) Mở rộng sổ cái điểm thưởng để ghi dòng thu hồi điểm khi hoàn tiền trả hàng
ALTER TABLE point_transactions
    MODIFY COLUMN reason ENUM('order','review','redeem','refund') NOT NULL;

-- 3) Phiếu yêu cầu trả hàng (tách khỏi vòng đời orders; sẵn sàng mở rộng refund_method/refund_ref cho cổng thanh toán)
CREATE TABLE IF NOT EXISTS order_returns (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    return_code       VARCHAR(24)  NOT NULL UNIQUE,       -- vd: TH2026121319560142
    order_id          INT UNSIGNED NOT NULL,
    user_id           INT UNSIGNED NOT NULL,
    reason            ENUM('damaged','wrong_item','missing','change_mind') NOT NULL,
    description       VARCHAR(500) NULL,
    evidence_image    VARCHAR(100) NULL,                  -- tên file ngẫu nhiên trong storage/returns/
    refund_method     ENUM('bank_transfer','gateway','cash') NOT NULL DEFAULT 'bank_transfer',
    refund_bank_info  VARCHAR(255) NOT NULL,              -- Ngân hàng, STK, Chủ TK nhận hoàn tiền
    refund_ref        VARCHAR(100) NULL,                  -- mã giao dịch hoàn tiền (nếu có)
    refund_amount     DECIMAL(12,0) NOT NULL DEFAULT 0,   -- số tiền hoàn, server tự tính
    restock           TINYINT(1)   NOT NULL DEFAULT 0,    -- 1 = đã nhập lại tồn kho khi chốt hoàn tiền
    status            ENUM('pending','approved','rejected','refunded','cancelled') NOT NULL DEFAULT 'pending',
    admin_note        VARCHAR(255) NULL,
    created_at        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_ret_order FOREIGN KEY (order_id) REFERENCES orders(id),
    CONSTRAINT fk_ret_user  FOREIGN KEY (user_id)  REFERENCES users(id),
    INDEX idx_ret_order (order_id),
    INDEX idx_ret_status (status, id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_return_items (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    return_id      INT UNSIGNED NOT NULL,
    order_item_id  INT UNSIGNED NOT NULL,
    product_id     INT UNSIGNED NOT NULL,
    product_name   VARCHAR(200) NOT NULL,
    unit_price     DECIMAL(12,0) NOT NULL,
    quantity       INT UNSIGNED NOT NULL,
    CONSTRAINT fk_ri_return FOREIGN KEY (return_id)     REFERENCES order_returns(id) ON DELETE CASCADE,
    CONSTRAINT fk_ri_oitem  FOREIGN KEY (order_item_id) REFERENCES order_items(id),
    CONSTRAINT fk_ri_prod   FOREIGN KEY (product_id)    REFERENCES products(id),
    INDEX idx_ri_oitem (order_item_id)
) ENGINE=InnoDB;
