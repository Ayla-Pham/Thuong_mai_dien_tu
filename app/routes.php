<?php
/**
 * Khai báo các route: $router->get('/duong-dan', 'TenController@phuongThuc');
 * Tham số động dùng {ten}, ví dụ '/san-pham/{slug}'.
 */
$router->get('/', 'HomeController@index');
$router->get('/san-pham', 'ShopController@index');
$router->get('/san-pham/{slug}', 'ShopController@show');
$router->post('/san-pham/{slug}/danh-gia', 'ShopController@review');
$router->post('/san-pham/{slug}/danh-gia/xoa', 'ShopController@deleteReview');

// --- Giỏ hàng, thanh toán, đơn hàng ---
$router->get('/gio-hang', 'CartController@index');
$router->post('/gio-hang/them', 'CartController@add');
$router->post('/gio-hang/cap-nhat', 'CartController@update');
$router->post('/gio-hang/xoa', 'CartController@remove');
$router->post('/gio-hang/ma-giam-gia', 'CartController@coupon');
$router->get('/thanh-toan', 'CheckoutController@index');
$router->post('/thanh-toan', 'CheckoutController@place');
$router->get('/thanh-toan/vnpay-return', 'VnpayController@return');
$router->get('/thanh-toan/vnpay-ipn', 'VnpayController@ipn');
$router->get('/thanh-toan/vnpay-demo', 'VnpayController@demo');
$router->post('/thanh-toan/vnpay-demo', 'VnpayController@demoSubmit');
$router->post('/don-hang/{code}/thanh-toan-lai', 'VnpayController@retry');
$router->post('/don-hang/{code}/doi-thanh-toan', 'OrderController@changePayment');
$router->post('/don-hang/{code}/bien-lai', 'OrderController@uploadProof');
$router->get('/don-hang/{code}/bien-lai', 'OrderController@proof');
$router->get('/don-hang', 'OrderController@index');
$router->get('/don-hang/{code}', 'OrderController@show');
$router->post('/don-hang/{code}/huy', 'OrderController@cancel');
$router->get('/don-hang/{code}/tra-hang', 'ReturnController@create');
$router->post('/don-hang/{code}/tra-hang', 'ReturnController@store');
$router->post('/tra-hang/{code}/huy', 'ReturnController@cancel');
$router->get('/tra-hang/{code}/anh', 'ReturnController@evidence');

// --- Trang quản trị (AdminController::__construct kiểm tra quyền admin) ---
$router->get('/admin', 'AdminDashboardController@index');
$router->get('/admin/san-pham', 'AdminProductController@index');
$router->get('/admin/san-pham/them', 'AdminProductController@create');
$router->post('/admin/san-pham', 'AdminProductController@store');
$router->get('/admin/san-pham/{id}/sua', 'AdminProductController@edit');
$router->post('/admin/san-pham/{id}', 'AdminProductController@update');
$router->post('/admin/san-pham/{id}/xoa', 'AdminProductController@delete');
$router->get('/admin/danh-muc', 'AdminCategoryController@index');
$router->get('/admin/danh-muc/them', 'AdminCategoryController@create');
$router->post('/admin/danh-muc', 'AdminCategoryController@store');
$router->get('/admin/danh-muc/{id}/sua', 'AdminCategoryController@edit');
$router->post('/admin/danh-muc/{id}', 'AdminCategoryController@update');
$router->post('/admin/danh-muc/{id}/xoa', 'AdminCategoryController@delete');
$router->get('/admin/don-hang', 'AdminOrderController@index');
$router->get('/admin/don-hang/{id}', 'AdminOrderController@show');
$router->post('/admin/don-hang/{id}/trang-thai', 'AdminOrderController@updateStatus');
$router->post('/admin/don-hang/{id}/thanh-toan', 'AdminOrderController@updatePayment');
$router->get('/admin/tra-hang', 'AdminReturnController@index');
$router->get('/admin/tra-hang/{id}', 'AdminReturnController@show');
$router->post('/admin/tra-hang/{id}/duyet', 'AdminReturnController@approve');
$router->post('/admin/tra-hang/{id}/tu-choi', 'AdminReturnController@reject');
$router->post('/admin/tra-hang/{id}/hoan-tien', 'AdminReturnController@refund');
$router->get('/admin/khach-hang', 'AdminUserController@index');
$router->post('/admin/khach-hang/{id}/khoa', 'AdminUserController@toggle');
$router->get('/admin/ma-giam-gia', 'AdminCouponController@index');
$router->get('/admin/ma-giam-gia/them', 'AdminCouponController@create');
$router->post('/admin/ma-giam-gia', 'AdminCouponController@store');
$router->get('/admin/ma-giam-gia/{id}/sua', 'AdminCouponController@edit');
$router->post('/admin/ma-giam-gia/{id}', 'AdminCouponController@update');
$router->post('/admin/ma-giam-gia/{id}/xoa', 'AdminCouponController@delete');
$router->get('/admin/goi-doi-diem', 'AdminRewardController@index');
$router->get('/admin/goi-doi-diem/them', 'AdminRewardController@create');
$router->post('/admin/goi-doi-diem', 'AdminRewardController@store');
$router->get('/admin/goi-doi-diem/{id}/sua', 'AdminRewardController@edit');
$router->post('/admin/goi-doi-diem/{id}', 'AdminRewardController@update');
$router->post('/admin/goi-doi-diem/{id}/xoa', 'AdminRewardController@delete');
$router->get('/admin/thanh-toan', 'AdminPaymentController@settings');
$router->post('/admin/thanh-toan', 'AdminPaymentController@save');
$router->get('/admin/nhat-ky', 'AdminLogController@index');
$router->get('/admin/nhat-ky/xuat-csv', 'AdminLogController@export');
$router->get('/admin/email', 'AdminEmailController@index');
$router->get('/admin/email/{id}', 'AdminEmailController@show');
$router->get('/admin/phi-van-chuyen', 'AdminShippingController@index');
$router->post('/admin/phi-van-chuyen/cua-hang', 'AdminShippingController@saveStore');
$router->post('/admin/phi-van-chuyen/bang-phi', 'AdminShippingController@saveFees');
$router->post('/admin/phi-van-chuyen/them', 'AdminShippingController@add');
$router->post('/admin/phi-van-chuyen/dong-loat', 'AdminShippingController@bulk');
$router->post('/admin/phi-van-chuyen/{id}/xoa', 'AdminShippingController@delete');

// --- Quản lý nhân viên (CHỈ ADMIN: AdminStaffController gọi require_admin(), nhân viên bị 403) ---
$router->get('/admin/nhan-vien', 'AdminStaffController@index');
$router->get('/admin/nhan-vien/them', 'AdminStaffController@create');
$router->post('/admin/nhan-vien', 'AdminStaffController@store');
$router->get('/admin/nhan-vien/{id}/sua', 'AdminStaffController@edit');
$router->post('/admin/nhan-vien/{id}', 'AdminStaffController@update');
$router->post('/admin/nhan-vien/{id}/mat-khau', 'AdminStaffController@resetPassword');
$router->post('/admin/nhan-vien/{id}/khoa', 'AdminStaffController@toggle');

// --- Tài khoản ---
$router->get('/dang-ky', 'AuthController@showRegister');
$router->post('/dang-ky', 'AuthController@register');
$router->get('/dang-nhap', 'AuthController@showLogin');
$router->post('/dang-nhap', 'AuthController@login');
$router->post('/dang-xuat', 'AuthController@logout');
$router->get('/quen-mat-khau', 'AuthController@showForgot');
$router->post('/quen-mat-khau', 'AuthController@sendReset');
$router->get('/dat-lai-mat-khau', 'AuthController@showReset');
$router->post('/dat-lai-mat-khau', 'AuthController@doReset');
$router->get('/tai-khoan', 'AccountController@profile');
$router->post('/tai-khoan', 'AccountController@updateProfile');
$router->post('/tai-khoan/doi-mat-khau', 'AccountController@changePassword');
$router->get('/tai-khoan/diem-thuong', 'AccountController@points');
$router->post('/tai-khoan/diem-thuong/doi', 'AccountController@redeem');

// --- Nhập hàng: nhà cung cấp & hóa đơn nhập (route tĩnh /them đặt trước route có {id}) ---
$router->get('/admin/nha-cung-cap', 'AdminSupplierController@index');
$router->get('/admin/nha-cung-cap/them', 'AdminSupplierController@create');
$router->post('/admin/nha-cung-cap', 'AdminSupplierController@store');
$router->get('/admin/nha-cung-cap/{id}/sua', 'AdminSupplierController@edit');
$router->post('/admin/nha-cung-cap/{id}', 'AdminSupplierController@update');
$router->post('/admin/nha-cung-cap/{id}/xoa', 'AdminSupplierController@delete');
$router->get('/admin/hoa-don-nhap', 'AdminPurchaseController@index');
$router->get('/admin/hoa-don-nhap/them', 'AdminPurchaseController@create');
$router->post('/admin/hoa-don-nhap', 'AdminPurchaseController@store');
$router->get('/admin/hoa-don-nhap/mau', 'AdminPurchaseController@template');
$router->post('/admin/hoa-don-nhap/doc-file', 'AdminPurchaseController@parseFile');
$router->get('/admin/hoa-don-nhap/{id}', 'AdminPurchaseController@show');
$router->get('/admin/hoa-don-nhap/{id}/tai-ve', 'AdminPurchaseController@download');
$router->post('/admin/hoa-don-nhap/{id}/tep', 'AdminPurchaseController@uploadFile');
$router->post('/admin/hoa-don-nhap/{id}/huy', 'AdminPurchaseController@cancel');

// --- Chat khách hàng <-> shop ---
$router->get('/chat/tin-nhan', 'ChatController@messages');
$router->post('/chat/gui', 'ChatController@send');
$router->get('/admin/tin-nhan', 'AdminChatController@index');
$router->get('/admin/tin-nhan/tu-dong', 'AdminChatController@autoReply');
$router->post('/admin/tin-nhan/tu-dong', 'AdminChatController@saveAutoReply');
$router->get('/admin/tin-nhan/{id}', 'AdminChatController@show');
$router->get('/admin/tin-nhan/{id}/lay', 'AdminChatController@messages');
$router->post('/admin/tin-nhan/{id}/gui', 'AdminChatController@send');
