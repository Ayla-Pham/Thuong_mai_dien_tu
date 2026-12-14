-- =====================================================================
-- DỮ LIỆU MẪU (chạy SAU schema.sql)
-- Tài khoản: admin@bookstore.vn / admin123   |   an@example.com / user123
-- =====================================================================
USE bookstore;
SET NAMES utf8mb4;

INSERT INTO users (full_name, email, password, phone, address, role) VALUES
('Quản trị viên', 'admin@bookstore.vn', '$2y$10$IOX3uNxfLMG8dA6VTv1.1uo0IPAZzc1MMF3uCCssj6O5mmNWnMIl6', '0900000000', 'TP.HCM', 'admin'),
('Nguyễn Văn An', 'an@example.com',     '$2y$10$Refp5DDfkY6basULrB.EveaI7.S/0xxLDVe.76Z9c0LGPJROsIvhG', '0911111111', '12 Lê Lợi, Q.1, TP.HCM', 'customer'),
('Ngô Thanh Phong', 'thanhphong99ng13@gmail.com', '$2y$10$EIDJ.kT6.ZWyh8pUFXohYe/zGVOSMBHT0OiIJBocp8z/w19UMKisi', '0905241307', 'Q.12, TP.HCM', 'customer', 1, '2026-12-12 15:30:32');


INSERT INTO categories (id, parent_id, name, slug, description) VALUES
(1, NULL, 'Sách',               'sach',               'Tất cả các loại sách'),
(2, 1,    'Văn học',            'van-hoc',            'Tiểu thuyết, truyện ngắn, thơ'),
(3, 1,    'Kinh tế - Kỹ năng',  'kinh-te-ky-nang',    'Sách kinh doanh và phát triển bản thân'),
(4, 1,    'Thiếu nhi',          'thieu-nhi',          'Truyện tranh, truyện cổ tích'),
(5, 1,    'Công nghệ thông tin','cong-nghe-thong-tin','Lập trình, cơ sở dữ liệu, mạng'),
(6, NULL, 'Văn phòng phẩm',     'van-phong-pham',     'Dụng cụ học tập và làm việc'),
(7, 6,    'Bút - Viết',         'but-viet',           'Bút bi, bút chì, bút highlight'),
(8, 6,    'Sổ - Vở',            'so-vo',              'Sổ tay, vở học sinh');

INSERT INTO authors (id, name, slug, bio) VALUES
(1, 'Nguyễn Nhật Ánh', 'nguyen-nhat-anh', 'Nhà văn nổi tiếng với các tác phẩm tuổi thơ.'),
(2, 'Nam Cao',         'nam-cao',         'Nhà văn hiện thực xuất sắc của văn học Việt Nam.'),
(3, 'Dale Carnegie',   'dale-carnegie',   'Tác giả sách kỹ năng sống nổi tiếng thế giới.'),
(4, 'Robert C. Martin','robert-c-martin', 'Tác giả Clean Code, chuyên gia phần mềm.'),
(5, 'Tô Hoài',         'to-hoai',         'Tác giả Dế Mèn phiêu lưu ký.'),
(6, 'Robert Kiyosaki', 'robert-kiyosaki', 'Tác giả Cha giàu cha nghèo.');

INSERT INTO publishers (id, name, slug) VALUES
(1, 'NXB Trẻ',          'nxb-tre'),
(2, 'NXB Kim Đồng',     'nxb-kim-dong'),
(3, 'NXB Tổng hợp TP.HCM', 'nxb-tong-hop-tphcm'),
(4, 'NXB Thế Giới',     'nxb-the-gioi');

INSERT INTO `products` (`id`, `category_id`, `publisher_id`, `type`, `name`, `slug`, `description`, `price`, `sale_price`, `stock`, `image`, `pages`, `publish_year`, `sold_count`, `is_active`, `created_at`) VALUES
(1, 2, 1, 'book', 'Mắt Biếc', 'mat-biec', '-Câu chuyện tình yêu đầy day dứt của Ngạn dành cho Hà Lan.\r\n-Hứa hẹn sẽ mang lại cho quý độc giả đầy đủ những cung bậc cảm xúc của một câu chuyện tình\r\n-Mắt biếc là một tác phẩm được nhiều người bình chọn là hay nhất của nhà văn Nguyễn Nhật Ánh', 110000, 95000, 60, 'fbf90cafbce760ce.jpg', 300, '2019', 320, 1, '2026-12-12 15:28:09'),
(2, 2, 1, 'book', 'Cho Tôi Xin Một Vé Đi Tuổi Thơ', 'cho-toi-xin-mot-ve-di-tuoi-tho', '-Hành trình trở về tuổi thơ trong trẻo.\r\n-Những trò chơi dễ thương thời bé, tính cách thật thà, thẳng thắn\r\n-Không chỉ thích hợp với người đọc trẻ, cuốn sách còn có thể hấp dẫn và thực sự có ích cho người lớn', 90000, NULL, 50, 'd7c70846ff6e21e1.jpg', 220, '2018', 280, 1, '2026-12-12 15:28:09'),
(3, 2, 1, 'book', 'Tôi Thấy Hoa Vàng Trên Cỏ Xanh', 'toi-thay-hoa-vang-tren-co-xanh', '-Tuổi thơ miền quê nghèo đầy cảm xúc.\r\n-Những mẩu chuyện lôi cuốn với từng tỉ mỉ thú vị, cảm động\r\n-Cách kể chuyện bằng chính giọng trong sáng hồn nhiên của trẻ con', 125000, 99000, 45, 'b572fd89328c3aab.jpg', 378, '2020', 410, 1, '2026-12-12 15:28:09'),
(4, 2, 3, 'book', 'Chí Phèo', 'chi-pheo', '-Tác phẩm kinh điển của Nam Cao.\r\n-Là một tấn bi kịch của một người nông dân nghèo bị tha hóa trong xã hội\r\n-Có giá trị hiện thực và nhân đạo sâu sắc, mới mẻ.', 60000, NULL, 60, '9e50d8cc65a8e30d.jpg', 120, '2017', 150, 1, '2026-12-12 15:28:09'),
(5, 2, 2, 'book', 'Dế Mèn Phiêu Lưu Ký', 'de-men-phieu-luu-ky', '-Kể về cuộc phiêu lưu của chú Dế Mèn cùng các bạn bè.\r\n-Khuyến khích những người trẻ tuổi dám mơ ước, dám hành động\r\n-Là một trong những sáng tác tâm đắc nhất của nhà văn Tô Hoài', 70000, 59000, 80, '71f48f11ec9cd046.webp', 160, '2021', 260, 1, '2026-12-12 15:28:09'),
(6, 3, 3, 'book', 'Đắc Nhân Tâm', 'dac-nhan-tam', '-Nghệ thuật thu phục lòng người.\r\n-Khơi gợi những tiềm năng ẩn khuất, giúp phát triển lên một tầm cao mới.\r\n-Liên tục đứng đầu danh mục sách bán chạy nhất do thời báo NewYork Times bình chọn suốt 10 năm liền', 86000, 75000, 100, '22705cec57663495.webp', 320, '2020', 520, 1, '2026-12-12 15:28:09'),
(7, 3, 4, 'book', 'Cha Giàu Cha Nghèo', 'cha-giau-cha-ngheo', '-Bài học tài chính cá nhân.\r\n-Cách sử dụng tài chính một cách hợp lý\r\n-Chia sẻ bí quyết thành công tài chính', 98000, NULL, 70, 'fc1300e522aa7d10.jpg', 340, '2019', 380, 1, '2026-12-12 15:28:09'),
(8, 3, 3, 'book', 'Quẳng Gánh Lo Đi Và Vui Sống', 'quang-ganh-lo-di-va-vui-song', '-Cách sống tích cực, bớt lo âu.\r\n-Tập hợp các quy tắc giúp bạn giải quyết những cảm xúc tiêu cực\r\n-Cách để chiến đấu với lo lắng', 80000, NULL, 45, '009605761b292443.webp', 380, '2018', 190, 1, '2026-12-12 15:28:09'),
(9, 5, 4, 'book', 'Clean Code', 'clean-code', 'Cẩm nang viết code sạch cho lập trình viên.', 350000, 315000, 25, 'dbeeb69cbabc7601.webp', 464, '2022', 90, 1, '2026-12-12 15:28:09'),
(10, 5, 4, 'book', 'Clean Architecture', 'clean-architecture', 'Nguyên tắc thiết kế kiến trúc phần mềm.', 380000, NULL, 15, 'be18337669d3837b.webp', 432, '2022', 60, 1, '2026-12-12 15:28:09'),
(11, 4, 2, 'book', 'Truyện Cổ Tích Việt Nam', 'truyen-co-tich-viet-nam', '-Tuyển tập truyện cổ tích cho bé.\r\n-Giúp các bé khám phá thế giới kỳ diệu của những câu chuyện cổ tích', 55000, 50000, 90, '82e2a0a9fdaf9285.webp', 100, '2021', 140, 1, '2026-12-12 15:28:09'),
(12, 7, NULL, 'stationery', 'Bút bi Thiên Long TL-027', 'but-bi-thien-long-tl-027', 'Bút bi mực xanh, nét 0.5mm, viết êm.', 5000, NULL, 499, 'bbb8bfeac27239f8.jpg', NULL, NULL, 801, 1, '2026-12-12 15:28:09'),
(13, 7, NULL, 'stationery', 'Bút highlight Stabilo (bộ 4 màu)', 'but-highlight-stabilo-bo-4-mau', '-Bộ 4 bút dạ quang nhiều màu.\r\n-Dễ dàng đánh dấu văn bản\r\n-Không phù hợp cho trẻ em dưới 3 tuổi', 65000, 55000, 120, '846cd4abd0a2f8c9.webp', NULL, NULL, 210, 1, '2026-12-12 15:28:09'),
(14, 8, NULL, 'stationery', 'Sổ tay lò xo A5 kẻ ngang', 'so-tay-lo-xo-a5-ke-ngang', '-Sổ tay bìa cứng 200 trang.\r\n-Chất liệu chống lóa, bảo vệ cho đôi mắt\r\n-Dễ sử dụng với mọi đối tượng', 45000, NULL, 149, '4686a3d6802a86ae.jpg', 200, NULL, 331, 1, '2026-12-12 15:28:09'),
(15, 8, NULL, 'stationery', 'Vở học sinh Campus 96 trang (lốc 5)', 'vo-hoc-sinh-campus-96-trang-loc-5', '-Lốc 5 quyển vở kẻ ô ly.\r\n-Độ trắng giấy không hại mắt, giấy viết không lem\r\n-Dễ dàng lật và viết', 70000, 63000, 196, '46df247074e0f999.webp', 96, NULL, 454, 1, '2026-12-12 15:28:09'),
(16, 7, NULL, 'stationery', 'Bút chì màu Wood Free CP04 (12 màu/hộp)', 'but-chi-mau-wood-free-cp04-12-mau-hop', '- Chì mềm, mịn, dễ chuốt, khó gãy.\r\n- Lõi chì chất lượng cao cấp màu ra đậm, đều hơn, màu sắc tươi sáng.\r\n- An toàn, không độc hại', 25500, NULL, 30, 'c17e8dccb24cfde4.webp', NULL, NULL, 0, 1, '2026-12-13 08:14:37');

-- Liên kết sách - tác giả (văn phòng phẩm không có tác giả)
INSERT INTO product_authors (product_id, author_id) VALUES
(1,1),(2,1),(3,1),(4,2),(5,5),(6,3),(7,6),(8,3),(9,4),(10,4);

INSERT INTO tags (id, name) VALUES
(1,'tuổi thơ'),(2,'tình yêu'),(3,'kinh điển'),(4,'kỹ năng sống'),(5,'tài chính'),(6,'lập trình'),(7,'thiếu nhi'),(8,'học tập'),(9,'viết'),(10, 'vở');

INSERT INTO product_tags (product_id, tag_id) VALUES
(1,1),(1,2),(2,1),(3,1),(4,3),(5,1),(5,7),(5,3),(6,4),(7,5),(8,4),(9,6),(10,6),(11,7),
(12,8),(12,9),(13,8),(13,9),(14,8),(15,8),(15, 10),
(16, 8),
(16, 9);

INSERT INTO coupons (code, discount_type, discount_value, max_discount, min_order, usage_limit, start_date, end_date) VALUES
('WELCOME10', 'percent', 10, 30000, 100000, 100, '2026-01-01', '2026-12-31'),
('GIAM20K',   'fixed',   20000, NULL, 150000, NULL, '2026-01-01', '2026-12-31');

-- Vài đơn hàng mẫu để thử gợi ý "thường được mua cùng" và lịch sử đơn
INSERT INTO orders (id, user_id, order_code, receiver_name, receiver_phone, shipping_address, subtotal, discount_amount, shipping_fee, total, payment_method, payment_status, status) VALUES
(1, 2, 'DH20261101001', 'Nguyễn Văn An', '0911111111', '12 Lê Lợi, Q.1, TP.HCM', 170000, 0, 20000, 190000, 'cod', 'paid', 'completed'),
(2, 2, 'DH20261102001', 'Nguyễn Văn An', '0911111111', '12 Lê Lợi, Q.1, TP.HCM', 140000, 0, 20000, 160000, 'bank_transfer', 'paid', 'shipping'),
(3, 3, 'DH2026121222310113', 'Ngô Thanh Phong', '0905241307', 'Q.12, TP,HCM',    63000, 0, 20000, 83000, 'cod', 'paid', 'confirmed', '2026-12-12 15:31:01', '2026-12-12 15:54:18'),
(4, 3, 'DH2026121222332538', 'Ngô Thanh Phong', '0905241307', 'Q.12, TP,HCM',    120000, 0, 20000, 140000, 'bank_transfer', 'unpaid', 'cancelled', '2026-12-12 15:33:25', '2026-12-12 15:33:46'),
(5, 3, 'DH2026121301523482', 'Ngô Thanh Phong', '0905241307', 'Q.12, TP,HCM', 189000, 18900, 20000, 190100, 'cod', 'paid', 'completed', '2026-12-12 18:52:34', '2026-12-13 02:18:08');


INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity) VALUES
(1, 6,  'Đắc Nhân Tâm', 75000, 1),
(1, 8,  'Quẳng Gánh Lo Đi Và Vui Sống', 80000, 1),
(1, 12, 'Bút bi Thiên Long TL-027', 5000, 3),
(2, 1,  'Mắt Biếc', 95000, 1),
(2, 14, 'Sổ tay lò xo A5 kẻ ngang', 45000, 1),
(3, 12, 'Bút bi Thiên Long TL-027', 5000, 3),
(4, 1, 'Mắt Biếc', 95000, 1),
(6,15, 'Vở học sinh Campus 96 trang (lốc 5)', 63000, 1);

INSERT INTO reviews (product_id, user_id, rating, comment) VALUES
(6, 2, 5, 'Sách rất hay, đáng đọc.'),
(1, 2, 5, 'Cảm động, giao hàng nhanh.'),
(15, 3, 5, 'Vở viết rất êm', '2026-12-13 07:52:49');

-- Điểm thưởng mẫu cho khách An: đơn 1 đã hoàn thành (170.000đ => 170 điểm) + 2 đánh giá (+20 mỗi lần) = 210 điểm (hạng Mọt Sách)
INSERT INTO point_transactions (user_id, points, reason, ref_id, note) VALUES
(2, 170, 'order',  1, 'Hoàn thành đơn DH20261101001'),
(2, 20,  'review', 6, 'Đánh giá «Đắc Nhân Tâm»'),
(2, 20,  'review', 1, 'Đánh giá «Mắt Biếc»');
UPDATE users SET points = 210, lifetime_points = 210 WHERE id = 2;

-- Gói đổi điểm mặc định (admin sửa tại /admin/goi-doi-diem)
INSERT INTO loyalty_rewards (title, discount_type, discount_value, max_discount, min_order, points_cost, valid_days, total_limit, per_user_limit) VALUES
('Voucher 15.000đ',      'fixed',   15000, NULL,   50000,  100, 30, NULL, NULL),
('Voucher 40.000đ',      'fixed',   40000, NULL,   150000, 250, 30, NULL, NULL),
('Giảm 15% đơn hàng',    'percent', 15,    100000, 200000, 500, 30, NULL, NULL),
('Tri ân: 30.000đ chỉ 50 điểm', 'fixed', 30000, NULL, 100000, 50, 14, 50, 1);
