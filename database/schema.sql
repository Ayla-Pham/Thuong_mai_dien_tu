-- =====================================================================
-- SCHEMA CSDL: Website bán sách & văn phòng phẩm (B2C)
-- Chuẩn hóa tới 3NF, engine InnoDB (hỗ trợ khóa ngoại + transaction)
-- Import: phpMyAdmin -> Import -> chọn file này, sau đó import seed.sql
-- =====================================================================
DROP DATABASE IF EXISTS bookstore;
CREATE DATABASE bookstore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bookstore;

-- ---------------------------------------------------------------------
-- 1. USERS: khách hàng và quản trị viên (phân quyền bằng cột role)
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name   VARCHAR(100) NOT NULL,
    email       VARCHAR(150) NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,                  -- lưu hash bcrypt (password_hash), KHÔNG lưu mật khẩu thô
    phone       VARCHAR(20)  NULL,
    address     VARCHAR(255) NULL,
    role        ENUM('customer','admin') NOT NULL DEFAULT 'customer',
    is_active   TINYINT(1)   NOT NULL DEFAULT 1,        -- 0 = khóa tài khoản
    points          INT UNSIGNED NOT NULL DEFAULT 0,    -- điểm hiện có (dùng để đổi voucher)
    lifetime_points INT UNSIGNED NOT NULL DEFAULT 0,    -- tổng điểm tích lũy trọn đời (xếp hạng thành viên)
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2. CATEGORIES: thể loại / danh mục (hỗ trợ danh mục cha - con)
-- ---------------------------------------------------------------------
CREATE TABLE categories (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    parent_id   INT UNSIGNED NULL,                      -- NULL = danh mục gốc
    name        VARCHAR(100) NOT NULL,
    slug        VARCHAR(120) NOT NULL UNIQUE,           -- dùng cho URL thân thiện
    description VARCHAR(255) NULL,
    CONSTRAINT fk_cat_parent FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3. AUTHORS & PUBLISHERS: phục vụ bộ lọc nâng cao (tác giả, nhà xuất bản)
-- ---------------------------------------------------------------------
CREATE TABLE authors (
    id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name  VARCHAR(100) NOT NULL,
    slug  VARCHAR(120) NOT NULL UNIQUE,
    bio   TEXT NULL
) ENGINE=InnoDB;

CREATE TABLE publishers (
    id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name  VARCHAR(100) NOT NULL,
    slug  VARCHAR(120) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 4. PRODUCTS: sách và văn phòng phẩm (phân biệt bằng cột type)
-- ---------------------------------------------------------------------
CREATE TABLE products (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id   INT UNSIGNED NOT NULL,
    publisher_id  INT UNSIGNED NULL,                    -- văn phòng phẩm có thể không có NXB
    type          ENUM('book','stationery') NOT NULL DEFAULT 'book',
    name          VARCHAR(200) NOT NULL,
    slug          VARCHAR(220) NOT NULL UNIQUE,
    description   TEXT NULL,
    price         DECIMAL(12,0) NOT NULL,               -- giá gốc (VND)
    sale_price    DECIMAL(12,0) NULL,                   -- giá khuyến mãi, NULL = không giảm
    stock         INT UNSIGNED NOT NULL DEFAULT 0,      -- tồn kho
    image         VARCHAR(255) NULL,
    pages         SMALLINT UNSIGNED NULL,               -- chỉ dùng cho sách
    publish_year  YEAR NULL,
    sold_count    INT UNSIGNED NOT NULL DEFAULT 0,      -- số lượng đã bán (sắp xếp "bán chạy")
    is_active     TINYINT(1) NOT NULL DEFAULT 1,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_prod_cat FOREIGN KEY (category_id)  REFERENCES categories(id),
    CONSTRAINT fk_prod_pub FOREIGN KEY (publisher_id) REFERENCES publishers(id) ON DELETE SET NULL,
    INDEX idx_prod_cat (category_id),
    INDEX idx_prod_pub (publisher_id),
    INDEX idx_prod_price (price),
    FULLTEXT INDEX ft_prod_name (name)                  -- tìm kiếm theo từ khóa
) ENGINE=InnoDB;

-- Quan hệ nhiều-nhiều: 1 sách có nhiều tác giả, 1 tác giả có nhiều sách
CREATE TABLE product_authors (
    product_id INT UNSIGNED NOT NULL,
    author_id  INT UNSIGNED NOT NULL,
    PRIMARY KEY (product_id, author_id),
    CONSTRAINT fk_pa_prod   FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    CONSTRAINT fk_pa_author FOREIGN KEY (author_id)  REFERENCES authors(id)  ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 5. TAGS: nhãn gắn cho sản phẩm, dùng cho hệ thống gợi ý "Sách liên quan"
-- ---------------------------------------------------------------------
CREATE TABLE tags (
    id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name  VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE product_tags (
    product_id INT UNSIGNED NOT NULL,
    tag_id     INT UNSIGNED NOT NULL,
    PRIMARY KEY (product_id, tag_id),
    CONSTRAINT fk_pt_prod FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    CONSTRAINT fk_pt_tag  FOREIGN KEY (tag_id)     REFERENCES tags(id)     ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 6. COUPONS: mã giảm giá + LOYALTY_REWARDS: mẫu gói đổi điểm
-- ---------------------------------------------------------------------
-- Mẫu gói đổi điểm (admin quản lý). Đổi thành công => sinh 1 mã cá nhân trong coupons.
CREATE TABLE loyalty_rewards (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title           VARCHAR(100)  NOT NULL,
    discount_type   ENUM('percent','fixed') NOT NULL,
    discount_value  DECIMAL(12,0) NOT NULL,
    max_discount    DECIMAL(12,0) NULL,
    min_order       DECIMAL(12,0) NOT NULL DEFAULT 0,
    points_cost     INT UNSIGNED  NOT NULL,             -- số điểm cần để đổi
    valid_days      SMALLINT UNSIGNED NOT NULL DEFAULT 30,   -- mã cá nhân hết hạn sau N ngày kể từ lúc đổi
    total_limit     INT UNSIGNED  NULL,                 -- tổng số suất, NULL = không giới hạn
    redeemed_count  INT UNSIGNED  NOT NULL DEFAULT 0,
    per_user_limit  INT UNSIGNED  NULL,                 -- mỗi khách tối đa N lần, NULL = không giới hạn
    start_date      DATE NULL,                          -- thời gian mở đổi gói
    end_date        DATE NULL,
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_lr_points CHECK (points_cost > 0)
) ENGINE=InnoDB;

CREATE TABLE coupons (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         INT UNSIGNED NULL,                  -- NULL = mã công khai; có giá trị = mã riêng đổi từ điểm
    reward_id       INT UNSIGNED NULL,                  -- gói đổi điểm đã sinh ra mã này
    code            VARCHAR(30) NOT NULL UNIQUE,
    discount_type   ENUM('percent','fixed') NOT NULL,   -- giảm theo % hoặc số tiền cố định
    discount_value  DECIMAL(12,0) NOT NULL,
    max_discount    DECIMAL(12,0) NULL,                 -- trần giảm khi giảm theo %
    min_order       DECIMAL(12,0) NOT NULL DEFAULT 0,   -- giá trị đơn tối thiểu
    usage_limit     INT UNSIGNED NULL,                  -- NULL = không giới hạn
    used_count      INT UNSIGNED NOT NULL DEFAULT 0,
    start_date      DATE NULL,
    end_date        DATE NULL,
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT fk_cp_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_cp_reward FOREIGN KEY (reward_id) REFERENCES loyalty_rewards(id) ON DELETE SET NULL,
    INDEX idx_cp_user_reward (user_id, reward_id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 7. ORDERS + ORDER_ITEMS: đơn hàng và chi tiết đơn
-- ---------------------------------------------------------------------
CREATE TABLE orders (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id          INT UNSIGNED NOT NULL,
    coupon_id        INT UNSIGNED NULL,
    order_code       VARCHAR(20) NOT NULL UNIQUE,       -- mã đơn hiển thị cho khách, vd DH20261104001
    receiver_name    VARCHAR(100) NOT NULL,             -- thông tin giao hàng lưu riêng, không phụ thuộc hồ sơ user
    receiver_phone   VARCHAR(20)  NOT NULL,
    shipping_address VARCHAR(255) NOT NULL,
    note             VARCHAR(255) NULL,
    subtotal         DECIMAL(12,0) NOT NULL,            -- tổng tiền hàng
    discount_amount  DECIMAL(12,0) NOT NULL DEFAULT 0,
    shipping_fee     DECIMAL(12,0) NOT NULL DEFAULT 0,
    total            DECIMAL(12,0) NOT NULL,            -- = subtotal - discount_amount + shipping_fee
    payment_method     ENUM('cod','bank_transfer','vnpay') NOT NULL DEFAULT 'cod',
    payment_status     ENUM('unpaid','paid','failed') NOT NULL DEFAULT 'unpaid',
    payment_proof      VARCHAR(100) NULL,               -- ảnh biên lai chuyển khoản (storage/payments/)
    payment_proof_note VARCHAR(255) NULL,
    payment_expires_at DATETIME     NULL,               -- hạn thanh toán cho đơn online (tự hủy nếu quá hạn)
    status             ENUM('pending','confirmed','shipping','completed','cancelled') NOT NULL DEFAULT 'pending',
    completed_at     DATETIME NULL,                     -- mốc hoàn thành để tính hạn 7 ngày trả hàng
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_ord_user   FOREIGN KEY (user_id)   REFERENCES users(id),
    CONSTRAINT fk_ord_coupon FOREIGN KEY (coupon_id) REFERENCES coupons(id) ON DELETE SET NULL,
    INDEX idx_ord_user (user_id),
    INDEX idx_ord_status (status)
) ENGINE=InnoDB;

CREATE TABLE order_items (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id     INT UNSIGNED NOT NULL,
    product_id   INT UNSIGNED NOT NULL,
    product_name VARCHAR(200) NOT NULL,                 -- lưu snapshot tên + giá tại thời điểm mua
    unit_price   DECIMAL(12,0) NOT NULL,
    quantity     INT UNSIGNED NOT NULL,
    CONSTRAINT fk_oi_order FOREIGN KEY (order_id)   REFERENCES orders(id)   ON DELETE CASCADE,
    CONSTRAINT fk_oi_prod  FOREIGN KEY (product_id) REFERENCES products(id),
    INDEX idx_oi_prod (product_id)                      -- phục vụ gợi ý "thường được mua cùng"
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 8. REVIEWS: đánh giá sản phẩm (1 người chỉ đánh giá 1 lần / sản phẩm)
-- ---------------------------------------------------------------------
CREATE TABLE reviews (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id  INT UNSIGNED NOT NULL,
    user_id     INT UNSIGNED NOT NULL,
    rating      TINYINT UNSIGNED NOT NULL,
    comment     VARCHAR(500) NULL,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_rating CHECK (rating BETWEEN 1 AND 5),
    CONSTRAINT fk_rv_prod FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    CONSTRAINT fk_rv_user FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
    UNIQUE KEY uq_review (product_id, user_id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 9. NHẬP HÀNG (suppliers, purchase_invoices, purchase_invoice_items)
-- ---------------------------------------------------------------------
CREATE TABLE suppliers (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(150) NOT NULL,
    phone      VARCHAR(20)  NULL,
    email      VARCHAR(150) NULL,
    address    VARCHAR(255) NULL,
    tax_code   VARCHAR(20)  NULL,                       -- mã số thuế
    is_active  TINYINT(1)   NOT NULL DEFAULT 1,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE purchase_invoices (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    supplier_id   INT UNSIGNED NOT NULL,
    created_by    INT UNSIGNED NOT NULL,                -- admin lập phiếu
    invoice_no    VARCHAR(50)  NOT NULL,                -- số hóa đơn in trên giấy của NCC
    invoice_date  DATE         NOT NULL,
    total         DECIMAL(14,0) NOT NULL DEFAULT 0,     -- = tổng (số lượng x giá nhập), server tự tính
    note          VARCHAR(255) NULL,
    status        ENUM('received','cancelled') NOT NULL DEFAULT 'received',
    file_path     VARCHAR(100) NULL,                    -- tên file lưu trên đĩa (đã đổi tên ngẫu nhiên)
    file_name     VARCHAR(150) NULL,                    -- tên gốc để hiển thị khi tải về
    created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_pi_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers(id),
    CONSTRAINT fk_pi_user     FOREIGN KEY (created_by)  REFERENCES users(id),
    UNIQUE KEY uq_supplier_invoice (supplier_id, invoice_no),   -- 1 NCC không có 2 hóa đơn trùng số
    INDEX idx_pi_date (invoice_date)
) ENGINE=InnoDB;

CREATE TABLE purchase_invoice_items (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    invoice_id  INT UNSIGNED NOT NULL,
    product_id  INT UNSIGNED NOT NULL,
    quantity    INT UNSIGNED NOT NULL,
    unit_cost   DECIMAL(12,0) NOT NULL,                 -- giá nhập / đơn vị
    CONSTRAINT fk_pii_invoice FOREIGN KEY (invoice_id) REFERENCES purchase_invoices(id) ON DELETE CASCADE,
    CONSTRAINT fk_pii_product FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB;


-- ---------------------------------------------------------------------
-- 10. GIỎ HÀNG LƯU THEO TÀI KHOẢN (cart_items)
-- ---------------------------------------------------------------------
CREATE TABLE cart_items (
    user_id     INT UNSIGNED NOT NULL,
    product_id  INT UNSIGNED NOT NULL,
    quantity    INT UNSIGNED NOT NULL,
    updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, product_id),                  -- mỗi người chỉ có 1 dòng cho mỗi sản phẩm
    CONSTRAINT fk_ci_user FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
    CONSTRAINT fk_ci_prod FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 11. CHAT (chat_conversations, chat_messages) + CÀI ĐẶT (settings)
-- ---------------------------------------------------------------------
-- Mỗi khách có đúng 1 cuộc trò chuyện với shop
CREATE TABLE chat_conversations (
    id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id            INT UNSIGNED NOT NULL UNIQUE,
    customer_unread    INT UNSIGNED NOT NULL DEFAULT 0,   -- số tin shop gửi mà khách chưa đọc
    admin_unread       INT UNSIGNED NOT NULL DEFAULT 0,   -- số tin khách gửi mà admin chưa đọc
    last_auto_reply_at DATETIME NULL,                     -- lần gần nhất gửi tin tự động (tránh gửi lặp)
    last_message_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_cc_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_cc_last (last_message_at)
) ENGINE=InnoDB;

CREATE TABLE chat_messages (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    conversation_id  INT UNSIGNED NOT NULL,
    sender           ENUM('customer','admin','auto') NOT NULL,   -- auto = tin nhắn tự động do admin soạn sẵn
    body             VARCHAR(1000) NOT NULL,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_cm_conv FOREIGN KEY (conversation_id) REFERENCES chat_conversations(id) ON DELETE CASCADE,
    INDEX idx_cm_conv (conversation_id, id)
) ENGINE=InnoDB;

-- Bảng cài đặt chung dạng khóa - giá trị (dùng cho nội dung tin nhắn tự động)
CREATE TABLE settings (
    name   VARCHAR(50) PRIMARY KEY,
    value  TEXT NOT NULL
) ENGINE=InnoDB;

INSERT IGNORE INTO settings (name, value) VALUES
('chat_auto_reply_enabled', '1'),
('chat_auto_reply_text', 'Xin chào! Cảm ơn bạn đã nhắn tin cho BookStore 📚. Chúng tôi đã nhận được tin nhắn và sẽ phản hồi trong thời gian sớm nhất (giờ làm việc 8:00 - 21:00 hằng ngày).'),
('bank_code', 'VCB'),
('bank_name', 'Vietcombank'),
('bank_account_no', '0123456789'),
('bank_account_name', 'CONG TY BOOKSTORE'),
('vnpay_demo_enabled', '1');

-- ---------------------------------------------------------------------
-- 12. HÀNH VI KHÁCH HÀNG phục vụ gợi ý cá nhân hóa (user_activities)
-- ---------------------------------------------------------------------
CREATE TABLE user_activities (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    action      ENUM('view','search') NOT NULL,
    product_id  INT UNSIGNED NULL,
    keyword     VARCHAR(100) NULL,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ua_user FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
    CONSTRAINT fk_ua_prod FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    INDEX idx_ua_user (user_id, created_at)
) ENGINE=InnoDB;


-- ---------------------------------------------------------------------
-- 13. ĐIỂM THƯỞNG: sổ cái cộng/trừ điểm (point_transactions)
-- ---------------------------------------------------------------------
CREATE TABLE point_transactions (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    points      INT NOT NULL,                           -- dương = cộng, âm = trừ
    reason      ENUM('order','review','redeem','refund') NOT NULL,
    ref_id      INT UNSIGNED NOT NULL,                  -- order.id | product.id | coupon.id | order_return.id
    note        VARCHAR(255) NOT NULL,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ptx_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY uq_ptx (user_id, reason, ref_id),        -- chống cộng trùng
    INDEX idx_ptx_user (user_id, id)
) ENGINE=InnoDB;


-- ---------------------------------------------------------------------
-- 14. TRẢ HÀNG & HOÀN TIỀN (order_returns, order_return_items)
-- ---------------------------------------------------------------------
CREATE TABLE order_returns (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    return_code       VARCHAR(24)  NOT NULL UNIQUE,
    order_id          INT UNSIGNED NOT NULL,
    user_id           INT UNSIGNED NOT NULL,
    reason            ENUM('damaged','wrong_item','missing','change_mind') NOT NULL,
    description       VARCHAR(500) NULL,
    evidence_image    VARCHAR(100) NULL,
    refund_method     ENUM('bank_transfer','gateway','cash') NOT NULL DEFAULT 'bank_transfer',
    refund_bank_info  VARCHAR(255) NOT NULL,
    refund_ref        VARCHAR(100) NULL,
    refund_amount     DECIMAL(12,0) NOT NULL DEFAULT 0,
    restock           TINYINT(1)   NOT NULL DEFAULT 0,
    status            ENUM('pending','approved','rejected','refunded','cancelled') NOT NULL DEFAULT 'pending',
    admin_note        VARCHAR(255) NULL,
    created_at        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_ret_order FOREIGN KEY (order_id) REFERENCES orders(id),
    CONSTRAINT fk_ret_user  FOREIGN KEY (user_id)  REFERENCES users(id),
    INDEX idx_ret_order (order_id),
    INDEX idx_ret_status (status, id)
) ENGINE=InnoDB;

CREATE TABLE order_return_items (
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


-- ---------------------------------------------------------------------
-- 15. NHẬT KÝ GIAO DỊCH THANH TOÁN (payment_transactions)
-- ---------------------------------------------------------------------
CREATE TABLE payment_transactions (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id        INT UNSIGNED NOT NULL,
    provider        ENUM('vnpay','vnpay_demo','bank_transfer','cod') NOT NULL,
    txn_ref         VARCHAR(64)  NOT NULL,
    gateway_txn_no  VARCHAR(64)  NULL,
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
