-- =====================================================================
-- TÍNH PHÍ GIAO HÀNG THEO PHƯỜNG/XÃ (TP. Hồ Chí Minh)
--  1. Bảng shipping_wards: phí ship từ cửa hàng đến từng phường/xã (admin chỉnh được)
--  2. settings: shop_address (địa chỉ cửa hàng), free_ship_from (ngưỡng miễn phí ship)
--  3. orders.shipping_ward: lưu phường/xã giao hàng của đơn
-- Chạy trên DB đã có sẵn:  mysql -uroot bookstore < database/migration_shipping.sql
-- (Đã tích hợp sẵn trong schema.sql cho lần cài mới.)
-- =====================================================================
USE bookstore;

ALTER TABLE orders
    ADD COLUMN shipping_ward VARCHAR(100) NULL AFTER shipping_address;

-- Bảng phí vận chuyển theo phường/xã: mỗi dòng = 1 phường/xã + phí ship từ cửa hàng đến đó
CREATE TABLE IF NOT EXISTS shipping_wards (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100) NOT NULL UNIQUE,                 -- vd: Phường Hòa Hưng, Xã Củ Chi
    district   VARCHAR(60)  NOT NULL DEFAULT '',             -- quận/huyện cũ (chỉ để tham khảo)
    area       ENUM('inner','outer') NOT NULL DEFAULT 'inner', -- inner = nội thành, outer = ngoại thành
    zone       TINYINT UNSIGNED NOT NULL DEFAULT 1,          -- vùng giá 1..6 (xa dần cửa hàng) để chỉnh phí hàng loạt
    fee        INT UNSIGNED NOT NULL DEFAULT 0,              -- phí ship (VND)
    is_active  TINYINT(1)   NOT NULL DEFAULT 1,              -- 0 = tạm ngưng giao tới nơi này
    INDEX idx_sw_area (area, is_active, zone)
) ENGINE=InnoDB;

-- Địa chỉ cửa hàng (điểm xuất phát) & ngưỡng miễn phí ship (0 = không miễn phí)
INSERT IGNORE INTO settings (name, value) VALUES
('shop_address', '266/82/52 Tô Hiến Thành, Phường Hòa Hưng, TP. Hồ Chí Minh'),
('free_ship_from', '300000');

-- Dữ liệu mẫu: các phường/xã của TP.HCM (Nghị quyết 1685/NQ-UBTVQH15, hiệu lực 01/07/2025).
-- Vùng 1..4 = nội thành (15k/20k/25k/30k), vùng 5..6 = ngoại thành (40k/55k). Admin có thể sửa trong trang quản trị.
INSERT IGNORE INTO shipping_wards (name, district, area, zone, fee) VALUES
('Phường Sài Gòn', 'Quận 1', 'inner', 2, 20000),
('Phường Tân Định', 'Quận 1', 'inner', 1, 15000),
('Phường Bến Thành', 'Quận 1', 'inner', 2, 20000),
('Phường Cầu Ông Lãnh', 'Quận 1', 'inner', 2, 20000),
('Phường Bàn Cờ', 'Quận 3', 'inner', 1, 15000),
('Phường Xuân Hòa', 'Quận 3', 'inner', 1, 15000),
('Phường Nhiêu Lộc', 'Quận 3', 'inner', 1, 15000),
('Phường Xóm Chiếu', 'Quận 4', 'inner', 2, 20000),
('Phường Khánh Hội', 'Quận 4', 'inner', 2, 20000),
('Phường Vĩnh Hội', 'Quận 4', 'inner', 2, 20000),
('Phường Chợ Quán', 'Quận 5', 'inner', 1, 15000),
('Phường An Đông', 'Quận 5', 'inner', 1, 15000),
('Phường Chợ Lớn', 'Quận 5', 'inner', 2, 20000),
('Phường Bình Tây', 'Quận 6', 'inner', 2, 20000),
('Phường Bình Tiên', 'Quận 6', 'inner', 2, 20000),
('Phường Bình Phú', 'Quận 6', 'inner', 3, 25000),
('Phường Phú Lâm', 'Quận 6', 'inner', 2, 20000),
('Phường Tân Thuận', 'Quận 7', 'inner', 3, 25000),
('Phường Phú Thuận', 'Quận 7', 'inner', 3, 25000),
('Phường Tân Mỹ', 'Quận 7', 'inner', 3, 25000),
('Phường Tân Hưng', 'Quận 7', 'inner', 3, 25000),
('Phường Chánh Hưng', 'Quận 8', 'inner', 2, 20000),
('Phường Phú Định', 'Quận 8', 'inner', 3, 25000),
('Phường Bình Đông', 'Quận 8', 'inner', 3, 25000),
('Phường Diên Hồng', 'Quận 10', 'inner', 1, 15000),
('Phường Vườn Lài', 'Quận 10', 'inner', 1, 15000),
('Phường Hòa Hưng', 'Quận 10', 'inner', 1, 15000),
('Phường Minh Phụng', 'Quận 11', 'inner', 1, 15000),
('Phường Bình Thới', 'Quận 11', 'inner', 1, 15000),
('Phường Hòa Bình', 'Quận 11', 'inner', 1, 15000),
('Phường Phú Thọ', 'Quận 11', 'inner', 1, 15000),
('Phường Đông Hưng Thuận', 'Quận 12', 'inner', 4, 30000),
('Phường Trung Mỹ Tây', 'Quận 12', 'inner', 4, 30000),
('Phường Tân Thới Hiệp', 'Quận 12', 'inner', 4, 30000),
('Phường Thới An', 'Quận 12', 'inner', 4, 30000),
('Phường An Phú Đông', 'Quận 12', 'inner', 4, 30000),
('Phường An Lạc', 'Quận Bình Tân', 'inner', 3, 25000),
('Phường Bình Tân', 'Quận Bình Tân', 'inner', 3, 25000),
('Phường Tân Tạo', 'Quận Bình Tân', 'inner', 4, 30000),
('Phường Bình Trị Đông', 'Quận Bình Tân', 'inner', 3, 25000),
('Phường Bình Hưng Hòa', 'Quận Bình Tân', 'inner', 3, 25000),
('Phường Gia Định', 'Quận Bình Thạnh', 'inner', 2, 20000),
('Phường Bình Thạnh', 'Quận Bình Thạnh', 'inner', 2, 20000),
('Phường Bình Lợi Trung', 'Quận Bình Thạnh', 'inner', 3, 25000),
('Phường Thạnh Mỹ Tây', 'Quận Bình Thạnh', 'inner', 3, 25000),
('Phường Bình Quới', 'Quận Bình Thạnh', 'inner', 3, 25000),
('Phường Hạnh Thông', 'Quận Gò Vấp', 'inner', 3, 25000),
('Phường An Nhơn', 'Quận Gò Vấp', 'inner', 3, 25000),
('Phường Gò Vấp', 'Quận Gò Vấp', 'inner', 3, 25000),
('Phường An Hội Đông', 'Quận Gò Vấp', 'inner', 3, 25000),
('Phường Thông Tây Hội', 'Quận Gò Vấp', 'inner', 3, 25000),
('Phường An Hội Tây', 'Quận Gò Vấp', 'inner', 3, 25000),
('Phường Đức Nhuận', 'Quận Phú Nhuận', 'inner', 1, 15000),
('Phường Cầu Kiệu', 'Quận Phú Nhuận', 'inner', 1, 15000),
('Phường Phú Nhuận', 'Quận Phú Nhuận', 'inner', 1, 15000),
('Phường Tân Sơn Hòa', 'Quận Tân Bình', 'inner', 2, 20000),
('Phường Tân Sơn Nhất', 'Quận Tân Bình', 'inner', 2, 20000),
('Phường Tân Hòa', 'Quận Tân Bình', 'inner', 1, 15000),
('Phường Bảy Hiền', 'Quận Tân Bình', 'inner', 2, 20000),
('Phường Tân Bình', 'Quận Tân Bình', 'inner', 2, 20000),
('Phường Tân Sơn', 'Quận Tân Bình', 'inner', 2, 20000),
('Phường Tây Thạnh', 'Quận Tân Phú', 'inner', 3, 25000),
('Phường Tân Sơn Nhì', 'Quận Tân Phú', 'inner', 2, 20000),
('Phường Phú Thọ Hòa', 'Quận Tân Phú', 'inner', 2, 20000),
('Phường Tân Phú', 'Quận Tân Phú', 'inner', 2, 20000),
('Phường Phú Thạnh', 'Quận Tân Phú', 'inner', 2, 20000),
('Phường Hiệp Bình', 'TP Thủ Đức', 'inner', 4, 30000),
('Phường Thủ Đức', 'TP Thủ Đức', 'inner', 4, 30000),
('Phường Tam Bình', 'TP Thủ Đức', 'inner', 4, 30000),
('Phường Linh Xuân', 'TP Thủ Đức', 'inner', 4, 30000),
('Phường Tăng Nhơn Phú', 'TP Thủ Đức', 'inner', 4, 30000),
('Phường Long Bình', 'TP Thủ Đức', 'inner', 4, 30000),
('Phường Long Phước', 'TP Thủ Đức', 'inner', 4, 30000),
('Phường Long Trường', 'TP Thủ Đức', 'inner', 4, 30000),
('Phường Cát Lái', 'TP Thủ Đức', 'inner', 4, 30000),
('Phường Bình Trưng', 'TP Thủ Đức', 'inner', 3, 25000),
('Phường Phước Long', 'TP Thủ Đức', 'inner', 4, 30000),
('Phường An Khánh', 'TP Thủ Đức', 'inner', 3, 25000),
('Xã Bình Hưng', 'Huyện Bình Chánh', 'outer', 5, 40000),
('Xã Bình Chánh', 'Huyện Bình Chánh', 'outer', 5, 40000),
('Xã Tân Nhựt', 'Huyện Bình Chánh', 'outer', 5, 40000),
('Xã Bình Lợi', 'Huyện Bình Chánh', 'outer', 5, 40000),
('Xã Vĩnh Lộc', 'Huyện Bình Chánh', 'outer', 5, 40000),
('Xã Tân Vĩnh Lộc', 'Huyện Bình Chánh', 'outer', 5, 40000),
('Xã Hưng Long', 'Huyện Bình Chánh', 'outer', 5, 40000),
('Xã Hóc Môn', 'Huyện Hóc Môn', 'outer', 5, 40000),
('Xã Bà Điểm', 'Huyện Hóc Môn', 'outer', 5, 40000),
('Xã Đông Thạnh', 'Huyện Hóc Môn', 'outer', 5, 40000),
('Xã Xuân Thới Sơn', 'Huyện Hóc Môn', 'outer', 5, 40000),
('Xã Nhà Bè', 'Huyện Nhà Bè', 'outer', 5, 40000),
('Xã Củ Chi', 'Huyện Củ Chi', 'outer', 6, 55000),
('Xã Tân An Hội', 'Huyện Củ Chi', 'outer', 6, 55000),
('Xã Thái Mỹ', 'Huyện Củ Chi', 'outer', 6, 55000),
('Xã An Nhơn Tây', 'Huyện Củ Chi', 'outer', 6, 55000),
('Xã Nhuận Đức', 'Huyện Củ Chi', 'outer', 6, 55000),
('Xã Phú Hòa Đông', 'Huyện Củ Chi', 'outer', 6, 55000),
('Xã Bình Mỹ', 'Huyện Củ Chi', 'outer', 6, 55000),
('Xã Hiệp Phước', 'Huyện Nhà Bè', 'outer', 6, 55000),
('Xã Bình Khánh', 'Huyện Cần Giờ', 'outer', 6, 55000),
('Xã An Thới Đông', 'Huyện Cần Giờ', 'outer', 6, 55000),
('Xã Cần Giờ', 'Huyện Cần Giờ', 'outer', 6, 55000),
('Xã Thạnh An', 'Huyện Cần Giờ', 'outer', 6, 55000);
