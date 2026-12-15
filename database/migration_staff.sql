-- =====================================================================
-- QUẢN LÝ NHÂN VIÊN: thêm vai trò 'staff' (nhân viên) cho cột users.role
--  - staff: vào được trang quản trị nhưng KHÔNG có chức năng quản lý nhân viên.
--  - admin: toàn quyền (tạo/sửa/khóa tài khoản nhân viên).
-- Chạy trên DB đã có sẵn:  mysql -uroot bookstore < database/migration_staff.sql
-- (Đã tích hợp sẵn trong schema.sql cho lần cài mới.) Chạy lại nhiều lần vẫn an toàn.
-- =====================================================================
USE bookstore;

ALTER TABLE users
    MODIFY COLUMN role ENUM('customer','admin','staff') NOT NULL DEFAULT 'customer';
