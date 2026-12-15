# Hướng dẫn cài đặt và đồng bộ dự án BookStore (dành cho thành viên nhóm)

Dự án: website bán sách và văn phòng phẩm (mô hình B2C) – PHP 8 thuần (MVC tự xây) + MySQL (PDO) + Bootstrap 5, chạy trên XAMPP.

> **Nhớ 1 điều:** Git chỉ mang **code** đi, **không mang database và ảnh sản phẩm mới**.
> Mỗi lần pull code mới, bạn phải **nhập lại database** (và kiểm tra ảnh) thì giao diện mới giống máy người push.

---

## 1. Yêu cầu máy

| Thứ cần có | Ghi chú |
|---|---|
| XAMPP (Apache + MySQL) | PHP **8.0 trở lên** (nhóm đang dùng 8.0.30) |
| Git | Để clone / pull / push |
| Kết nối Internet | Giao diện tải Bootstrap từ CDN (`cdn.jsdelivr.net`), **mất mạng là mất định dạng** |
| Extension PHP | `pdo_mysql`, `mbstring`, `fileinfo`, `zip`, `openssl` (XAMPP bật sẵn; thiếu `zip` thì không nhập được hóa đơn XLSX) |

Mở XAMPP Control Panel và **Start Apache + MySQL** trước khi làm bất cứ bước nào.

---

## 2. Cài đặt lần đầu (máy chưa có dự án)

1. Clone dự án **vào đúng thư mục `htdocs`**:
   ```
   cd C:\xampp\htdocs
   git clone https://github.com/Ayla-Pham/Thuong_mai_dien_tu.git
   ```
   Thư mục tạo ra là `C:\xampp\htdocs\Thuong_mai_dien_tu`.
2. Chuyển sang nhánh đang chứa bản mới nhất (hỏi người push, hiện tại là `feature-quan-ly-nhan-vien` cho tới khi gộp vào `main`):
   ```
   cd Thuong_mai_dien_tu
   git checkout feature-quan-ly-nhan-vien
   ```
3. **Nhập database:** vào thư mục `database`, bấm đúp **`import_db.bat`**, gõ `YES` rồi Enter (xem mục 4).
4. Mở trình duyệt: <http://localhost/Thuong_mai_dien_tu/>

Cấu hình kết nối DB nằm ở `config/config.php` (mặc định XAMPP: host `localhost`, user `root`, mật khẩu rỗng, tên DB `bookstore`). Chỉ sửa nếu MySQL của bạn khác mặc định, và **không commit** thay đổi này nếu nó chỉ đúng cho máy bạn.

### Tài khoản để đăng nhập thử

| Vai trò | Email | Mật khẩu |
|---|---|---|
| Quản trị viên (admin) | `admin@bookstore.vn` | `admin123` |
| Khách hàng | `an@example.com` | `user123` |
| Nhân viên | do admin tạo ở mục **Nhân viên** trong trang quản trị (hoặc hỏi người tạo) | – |

Trang quản trị: <http://localhost/Thuong_mai_dien_tu/admin> (đăng nhập bằng admin hoặc nhân viên).

---

## 3. Quy trình mỗi lần pull code mới

```
git pull
```
Sau đó:

1. **Nhập lại database** bằng `database\import_db.bat` (mục 4). Làm bước này **mỗi lần** có người push thay đổi database/cấu trúc bảng; nếu không chắc thì cứ nhập lại.
2. **Tải lại trang bằng Ctrl + F5** (xóa bộ nhớ đệm CSS/JS). Nhiều lỗi "vỡ giao diện" chỉ là trình duyệt còn dùng CSS cũ.
3. Kiểm tra nhanh: trang chủ, trang **Sản phẩm** (có ảnh), đăng nhập, thêm vào giỏ.

---

## 4. Đồng bộ database

Dự án có sẵn 3 file trong thư mục `database/`:

| File | Dùng để làm gì |
|---|---|
| `bookstore_full.sql` | Bản sao **toàn bộ cấu trúc + dữ liệu** database (26 bảng) |
| `export_db.bat` | **Xuất** DB trên máy bạn ra `bookstore_full.sql` |
| `import_db.bat` | **Nhập** `bookstore_full.sql` vào MySQL của máy bạn |

### 4.1. Nhập database (sau khi pull)
1. Bật MySQL trong XAMPP.
2. Vào thư mục `database`, bấm đúp **`import_db.bat`**.
3. Gõ `YES` khi được hỏi → chờ báo "Nhap xong database bookstore".

> ⚠️ **`import_db.bat` XÓA database `bookstore` đang có trên máy bạn** rồi tạo lại từ file. Mọi dữ liệu bạn tự thêm khi thử (đơn hàng, sản phẩm, tài khoản…) sẽ mất. Muốn giữ thì **xuất ra file khác trước** (xem 4.3).

### 4.2. Xuất database (khi bạn là người cập nhật dữ liệu chuẩn)
1. Bật MySQL, vào thư mục `database`, bấm đúp **`export_db.bat`**.
2. Kiểm tra `git status` thấy `database/bookstore_full.sql` đã thay đổi.
3. Commit và push:
   ```
   git add database/bookstore_full.sql
   git commit -m "database: cập nhật dữ liệu"
   git push
   ```
4. **Báo vào nhóm** là đã đổi database để mọi người nhập lại.

### 4.3. Sao lưu database của riêng bạn trước khi nhập (nếu cần giữ)
```
C:\xampp\mysql\bin\mysqldump.exe -uroot --default-character-set=utf8mb4 bookstore > C:\sao_luu_bookstore.sql
```

### 4.4. Quy tắc để tránh xung đột
- **Chỉ một người** xuất và push `bookstore_full.sql` tại một thời điểm. Hai người cùng sửa file này sẽ bị xung đột (conflict) rất khó gộp. Hãy nhắn nhóm trước khi push.
- Trước khi xuất, **kiểm tra dữ liệu có sạch không**: file chứa toàn bộ tài khoản, đơn hàng, tin nhắn và cấu hình. Đừng để thông tin thật (số điện thoại, email cá nhân, số tài khoản ngân hàng thật, khóa VNPay) trong DB rồi mới xuất.
- Nếu bạn **đổi cấu trúc bảng** (thêm cột/bảng), ngoài việc xuất lại dump hãy cập nhật luôn `database/schema.sql` và viết thêm một file `migration_xxx.sql` để người khác hiểu thay đổi.

### 4.5. Tuyệt đối không làm
- ❌ **Không import `schema.sql` vào database đang dùng.** File này bắt đầu bằng `DROP DATABASE`, sẽ xóa sạch dữ liệu. Nó chỉ dành cho lần tạo DB trống đầu tiên.
- ❌ Không copy thư mục `C:\xampp\mysql\data` giữa các máy. Chỉ dùng file `.sql`.
- ❌ Không sửa tay `bookstore_full.sql`. Hãy sửa dữ liệu trong ứng dụng/phpMyAdmin rồi xuất lại.

---

## 5. Ảnh sản phẩm

Database chỉ lưu **tên file ảnh** (cột `products.image`), file ảnh nằm trong `public/assets/products/`.

- Ảnh đã nằm trong Git thì ai pull cũng thấy.
- **Ảnh mới do admin tải lên sẽ KHÔNG lên Git** (`.gitignore` đang chặn `public/assets/products/*`). Người khác nhập DB xong sẽ thấy sản phẩm đó hiện **ảnh thay thế** (`placeholder.svg`).
- Cách xử lý khi bạn thêm sản phẩm có ảnh mới:
  - Gửi cho nhóm thư mục `public/assets/products/` (Zalo/Drive) để mọi người chép đè vào; **hoặc**
  - Thống nhất bỏ dòng `public/assets/products/*` khỏi `.gitignore` rồi `git add` ảnh để đẩy lên Git.
- Ảnh trong `public/assets/img/` (ảnh mẫu, logo) đã được Git quản lý.

Thư mục `storage/` (biên lai chuyển khoản, ảnh trả hàng, hóa đơn nhập) là **dữ liệu riêng tư, không lên Git** – đó là chủ ý, đừng gỡ chặn.

---

## 6. Quy trình làm việc với Git (tránh ảnh hưởng người khác)

1. **Không code trực tiếp trên `main`.** Mỗi tính năng làm trên một nhánh riêng:
   ```
   git checkout main
   git pull
   git checkout -b feature-ten-tinh-nang
   ```
2. Commit thường xuyên, mô tả rõ:
   ```
   git add .
   git commit -m "feature: mô tả ngắn"
   git push -u origin feature-ten-tinh-nang
   ```
3. Muốn gộp vào `main`: tạo Pull Request trên GitHub (hoặc báo người phụ trách gộp). Trước đó `git pull origin main` vào nhánh của bạn để xử lý xung đột sớm.
4. Các file **không bao giờ đẩy lên** (đã có trong `.gitignore`): `CLAUDE.md`, `GUDELINE.md`, `INPUT/`, `OUTPUT/`, `*.docx`, `*.pdf`, `storage/*`, `.env`, `config/config.local.php`.

---

## 7. Lưu ý quan trọng khi chạy dự án

- **Địa chỉ truy cập** phải là `http://localhost/Thuong_mai_dien_tu/` (tên thư mục không bắt buộc giống hệt, đường dẫn gốc được tự tính; nhưng nên giữ nguyên tên để dễ hướng dẫn nhau).
- **Apache cần bật `mod_rewrite`** và cho phép `.htaccess` (`AllowOverride All`) – XAMPP mặc định đã đúng. Nếu mọi trang con (ví dụ `/san-pham`) báo 404 thì kiểm tra lại mục này.
- **Thanh toán VNPay đang chạy chế độ Demo nội bộ** (chưa có khóa Sandbox thật), không dùng tiền thật. VietQR dùng số tài khoản mẫu trong mục **Thanh toán** của trang quản trị.
- **Phí giao hàng** tính theo phường/xã TP.HCM (102 phường); cấu hình ở trang quản trị → **Phí giao hàng**. Đơn từ 300.000đ được miễn phí.
- **Phân quyền:** nhân viên (`staff`) không thấy và không vào được mục **Nhân viên** (chỉ admin). Nhân viên bị khóa mất quyền ngay lần thao tác kế tiếp.
- **Cổng 80/3306 bị chiếm** (Skype, IIS, MySQL khác…) thì XAMPP không Start được: tắt chương trình chiếm cổng hoặc đổi cổng trong XAMPP.

---

## 8. Xử lý sự cố thường gặp

| Hiện tượng | Nguyên nhân thường gặp | Cách xử lý |
|---|---|---|
| Giao diện trơ chữ, mất định dạng/biểu tượng | Không tải được Bootstrap từ CDN (mất mạng) **hoặc** trình duyệt dùng CSS cũ | Kiểm tra mạng; nhấn **Ctrl + F5**; F12 → tab Network xem file nào bị đỏ |
| Sản phẩm hiện ảnh xám (placeholder) | Chưa có file ảnh trong `public/assets/products/` hoặc DB chưa khớp | Chép ảnh từ người push (mục 5); nhập lại DB bằng `import_db.bat` |
| Lỗi `Table ... doesn't exist` / `Unknown column ...` | Database cũ, chưa khớp code mới | Chạy lại `import_db.bat` |
| Trang trắng / lỗi kết nối DB | MySQL chưa Start hoặc sai thông tin `config/config.php` | Start MySQL; kiểm tra host/user/pass/tên DB |
| `/san-pham` báo 404, chỉ vào được trang chủ | `mod_rewrite` / `.htaccess` chưa hoạt động | Bật `mod_rewrite`, `AllowOverride All`, restart Apache |
| Đăng nhập admin báo sai mật khẩu | Database không phải bản dump (tài khoản khác) | Nhập lại DB bằng `import_db.bat`; dùng `admin@bookstore.vn` / `admin123` |
| Nhập hóa đơn XLSX lỗi | Thiếu extension `zip` của PHP | Bật `extension=zip` trong `php.ini`, restart Apache |
| `import_db.bat` báo thất bại | MySQL chưa chạy, hoặc XAMPP không ở `C:\xampp` | Start MySQL; mở file `.bat` bằng Notepad sửa dòng `MYSQLBIN` cho đúng thư mục XAMPP |
| `git pull` báo conflict | Hai người cùng sửa một file (hay gặp ở `bookstore_full.sql`) | Với dump: lấy bản của người push (`git checkout --theirs database/bookstore_full.sql`) rồi nhập lại; với code: nhờ người phụ trách gộp |

---

## 9. Cấu trúc thư mục (tóm tắt)

```
Thuong_mai_dien_tu/
├── app/
│   ├── controllers/   # xử lý yêu cầu (khách: Home, Shop, Cart, Checkout...; quản trị: Admin*)
│   ├── models/        # truy vấn CSDL bằng PDO
│   ├── views/         # giao diện (layouts, shop, cart, checkout, admin...)
│   ├── core/          # Router, Controller, Model, Database, VnPay, helpers
│   └── routes.php     # khai báo toàn bộ đường dẫn
├── config/config.php  # cấu hình DB, VNPay
├── database/          # schema.sql, seed.sql, migration_*.sql, bookstore_full.sql, export_db.bat, import_db.bat
├── public/            # index.php (cửa vào), assets/ (css, js, img, products)
├── storage/           # biên lai, ảnh trả hàng, hóa đơn nhập (không lên Git)
└── .htaccess          # URL thân thiện
```
