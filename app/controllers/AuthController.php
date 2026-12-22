<?php
/** Đăng ký, đăng nhập, đăng xuất. */
class AuthController extends Controller
{
    public function showRegister(): void
    {
        if (auth_user()) redirect('/');
        $this->render('auth/register', ['title' => 'Đăng ký tài khoản', 'description' => 'Tạo tài khoản BookStore để mua sắm và theo dõi đơn hàng.']);
    }

    /** POST /dang-ky - validate dữ liệu đầu vào rồi tạo tài khoản. */
    public function register(): void
    {
        csrf_verify();
        $name  = trim($_POST['full_name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $phone = trim($_POST['phone'] ?? '');
        $pass  = $_POST['password'] ?? '';
        $pass2 = $_POST['password_confirm'] ?? '';
        $_SESSION['old'] = ['full_name' => $name, 'email' => $email, 'phone' => $phone];

        $errors = [];
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100)               $errors[] = 'Họ tên phải từ 2 đến 100 ký tự.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL))                    $errors[] = 'Email không hợp lệ.';
        if ($phone !== '' && !preg_match('/^(0|\+84)\d{9,10}$/', $phone))  $errors[] = 'Số điện thoại không hợp lệ.';
        if (strlen($pass) < 6)                                             $errors[] = 'Mật khẩu tối thiểu 6 ký tự.';
        if ($pass !== $pass2)                                              $errors[] = 'Mật khẩu xác nhận không khớp.';

        $users = new User();
        if (!$errors && $users->findByEmail($email))                       $errors[] = 'Email này đã được đăng ký.';

        if ($errors) {
            foreach ($errors as $err) flash('danger', $err);
            redirect('/dang-ky');
        }

        $id = $users->create($name, $email, $pass, $phone ?: null);
        unset($_SESSION['old']);
        $this->loginAs($users->findById($id));
        flash('success', 'Đăng ký thành công! Chào mừng bạn đến BookStore.');
        redirect('/');
    }

    public function showLogin(): void
    {
        if (auth_user()) redirect('/');
        $this->render('auth/login', ['title' => 'Đăng nhập', 'description' => 'Đăng nhập tài khoản BookStore.']);
    }

    /** POST /dang-nhap - xác thực bằng password_verify (so sánh với hash trong DB). */
    public function login(): void
    {
        csrf_verify();
        $email = strtolower(trim($_POST['email'] ?? ''));
        $pass  = $_POST['password'] ?? '';
        $_SESSION['old'] = ['email' => $email];

        $user = (new User())->findByEmail($email);
        // Thông báo chung chung để không lộ email nào tồn tại
        if (!$user || !password_verify($pass, $user['password'])) {
            flash('danger', 'Email hoặc mật khẩu không đúng.');
            redirect('/dang-nhap');
        }
        if (!$user['is_active']) {
            flash('danger', 'Tài khoản đã bị khóa.');
            redirect('/dang-nhap');
        }

        unset($_SESSION['old']);
        $this->loginAs($user);
        if (is_backoffice($user)) {
            ActivityLog::record('auth', 'login', (int)$user['id'], $user['email'], 'Đăng nhập vào trang quản trị', [], $user);
        }
        flash('success', 'Đăng nhập thành công.');
        redirect(is_backoffice($user) ? '/admin' : '/');   // admin + nhân viên vào thẳng trang quản trị
    }

    /** POST /dang-xuat */
    public function logout(): void
    {
        csrf_verify();
        if (($u = auth_user()) && is_backoffice($u)) {
            ActivityLog::record('auth', 'logout', (int)$u['id'], $u['email'], 'Đăng xuất khỏi trang quản trị', [], $u);
        }
        $_SESSION = [];
        session_regenerate_id(true);
        flash('success', 'Bạn đã đăng xuất.');
        redirect('/');
    }

    /** GET /quen-mat-khau - form nhập email để nhận link khôi phục mật khẩu (chỉ khách hàng). */
    public function showForgot(): void
    {
        if (auth_user()) redirect('/');
        $this->render('auth/forgot', [
            'title'       => 'Quên mật khẩu',
            'description' => 'Nhập email đã đăng ký để nhận hướng dẫn đặt lại mật khẩu.',
        ]);
    }

    /** POST /quen-mat-khau - tạo token 15 phút & gửi email (trả thông báo chung để chống dò email). */
    public function sendReset(): void
    {
        csrf_verify();
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $_SESSION['old'] = ['email' => $email];
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('danger', 'Vui lòng nhập địa chỉ email hợp lệ.');
            redirect('/quen-mat-khau');
        }

        $user = (new User())->findByEmail($email);
        // Chỉ gửi cho tài khoản KHÁCH HÀNG đang hoạt động; không tiết lộ email có tồn tại hay không
        if ($user && $user['role'] === 'customer' && (int)$user['is_active'] === 1) {
            [$token, $err] = (new PasswordReset())->issue((int)$user['id']);
            if ($token) {
                Mailer::sendPasswordReset($user['email'], $user['full_name'], $token);
            }
        }

        unset($_SESSION['old']);
        flash('success', 'Nếu email khách hàng tồn tại trong hệ thống, chúng tôi đã gửi hướng dẫn đặt lại mật khẩu (hiệu lực ' . PasswordReset::EXPIRE_MINUTES . ' phút). Vui lòng kiểm tra hộp thư đến hoặc thư mục Spam.');
        redirect('/dang-nhap');
    }

    /** GET /dat-lai-mat-khau?token=... */
    public function showReset(): void
    {
        if (auth_user()) redirect('/');
        $token = trim((string)($_GET['token'] ?? ''));
        $record = (new PasswordReset())->findValid($token);
        if (!$record) {
            flash('danger', 'Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.');
            redirect('/quen-mat-khau');
        }
        $this->render('auth/reset', [
            'title'       => 'Đặt lại mật khẩu mới',
            'description' => 'Tạo mật khẩu mới cho tài khoản BookStore.',
            'token'       => $token,
            'email'       => $record['email'],
        ]);
    }

    /** POST /dat-lai-mat-khau - cập nhật mật khẩu mới và vô hiệu hóa token. */
    public function doReset(): void
    {
        csrf_verify();
        $token = trim((string)($_POST['token'] ?? ''));
        $pass  = (string)($_POST['password'] ?? '');
        $pass2 = (string)($_POST['password_confirm'] ?? '');

        if (strlen($pass) < 6) {
            flash('danger', 'Mật khẩu mới tối thiểu 6 ký tự.');
            redirect('/dat-lai-mat-khau?token=' . urlencode($token));
        }
        if ($pass !== $pass2) {
            flash('danger', 'Mật khẩu xác nhận không khớp.');
            redirect('/dat-lai-mat-khau?token=' . urlencode($token));
        }

        if (!(new PasswordReset())->consumeAndUpdatePassword($token, $pass)) {
            flash('danger', 'Liên kết đặt lại mật khẩu đã hết hạn hoặc đã được sử dụng.');
            redirect('/quen-mat-khau');
        }

        flash('success', 'Đặt lại mật khẩu thành công! Bạn có thể đăng nhập bằng mật khẩu mới.');
        redirect('/dang-nhap');
    }

    /** Lưu thông tin tối thiểu vào session; đổi session id để chống session fixation. */
    private function loginAs(array $u): void
    {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => (int)$u['id'], 'full_name' => $u['full_name'], 'email' => $u['email'], 'role' => $u['role']];
        (new Cart())->restoreForUser((int)$u['id']);   // khôi phục giỏ hàng đã lưu + gộp với giỏ vừa thêm khi chưa đăng nhập
    }
}
