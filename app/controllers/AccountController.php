<?php
/** Quản lý tài khoản: xem/cập nhật hồ sơ, đổi mật khẩu. Yêu cầu đã đăng nhập. */
class AccountController extends Controller
{
    public function profile(): void
    {
        $sess = require_login();
        $user = (new User())->findById($sess['id']);
        $this->render('account/profile', ['title' => 'Tài khoản của tôi', 'description' => 'Cập nhật thông tin cá nhân.', 'user' => $user]);
    }

    public function updateProfile(): void
    {
        $sess = require_login();
        csrf_verify();
        $name    = trim($_POST['full_name'] ?? '');
        $phone   = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');

        $errors = [];
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100)               $errors[] = 'Họ tên phải từ 2 đến 100 ký tự.';
        if ($phone !== '' && !preg_match('/^(0|\+84)\d{9,10}$/', $phone))  $errors[] = 'Số điện thoại không hợp lệ.';
        if (mb_strlen($address) > 255)                                     $errors[] = 'Địa chỉ quá dài.';
        if ($errors) {
            foreach ($errors as $er) flash('danger', $er);
            redirect('/tai-khoan');
        }

        (new User())->updateProfile($sess['id'], $name, $phone ?: null, $address ?: null);
        $_SESSION['user']['full_name'] = $name;
        flash('success', 'Đã cập nhật thông tin cá nhân.');
        redirect('/tai-khoan');
    }

    public function changePassword(): void
    {
        $sess = require_login();
        csrf_verify();
        $users = new User();
        $user  = $users->findById($sess['id']);
        $cur = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';

        if (!password_verify($cur, $user['password']))               flash('danger', 'Mật khẩu hiện tại không đúng.');
        elseif (strlen($new) < 6)                                    flash('danger', 'Mật khẩu mới tối thiểu 6 ký tự.');
        elseif ($new !== ($_POST['new_password_confirm'] ?? ''))     flash('danger', 'Mật khẩu xác nhận không khớp.');
        else {
            $users->updatePassword((int)$user['id'], $new);
            flash('success', 'Đổi mật khẩu thành công.');
        }
        redirect('/tai-khoan');
    }

    /** GET /tai-khoan/diem-thuong - hạng thành viên, lịch sử điểm, đổi voucher. */
    public function points(): void
    {
        $sess = require_login();
        // Token dùng 1 lần cho form đổi quà (mỗi lần tải trang 1 token; giữ tối đa 10 để mở nhiều tab vẫn dùng được)
        $token = bin2hex(random_bytes(16));
        $_SESSION['redeem_tokens'] = array_slice([$token => true] + ($_SESSION['redeem_tokens'] ?? []), 0, 10, true);
        $this->render('account/points', [
            'title' => 'Điểm thưởng & Hạng thành viên', 'description' => 'Tích điểm Mọt Sách, đổi voucher giảm giá.',
            'data'  => (new Loyalty())->summary($sess['id']),
            'redeemToken' => $token,
        ]);
    }

    /**
     * POST /tai-khoan/diem-thuong/doi - đổi điểm lấy voucher riêng.
     * Chống bấm đúp: token bị XÓA ngay khi nhận request đầu tiên; request lặp mang cùng token sẽ bị từ chối.
     * (Session PHP khóa theo phiên nên 2 request cùng phiên chạy tuần tự => request sau chắc chắn thấy token đã bị xóa.)
     * Lớp bảo vệ cuối cùng vẫn là transaction + UPDATE có điều kiện trong Loyalty::redeem().
     */
    public function redeem(): void
    {
        $sess = require_login();
        csrf_verify();
        $token = (string)($_POST['redeem_token'] ?? '');
        if ($token === '' || empty($_SESSION['redeem_tokens'][$token])) {
            flash('warning', 'Yêu cầu đổi quà này đã được xử lý. Vui lòng kiểm tra lại danh sách voucher.');
            redirect('/tai-khoan/diem-thuong');
        }
        unset($_SESSION['redeem_tokens'][$token]);

        [$code, $err] = (new Loyalty())->redeem($sess['id'], (int)($_POST['reward_id'] ?? 0));
        if ($err) flash('danger', $err);
        else      flash('success', "Đổi quà thành công! Mã của bạn: $code (đã có sẵn trong danh sách voucher ở giỏ hàng).");
        redirect('/tai-khoan/diem-thuong');
    }
}
