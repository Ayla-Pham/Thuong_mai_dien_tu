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
            'description' => 'Nhập email đã đăng ký để nhận mật khẩu mới qua email.',
        ]);
    }

    /**
     * POST /quen-mat-khau - Quên mật khẩu:
     *  1. Bắt buộc nhập email hợp lệ và email đó phải có tài khoản KHÁCH HÀNG đang hoạt động (báo rõ nếu chưa có).
     *  2. Tạo mật khẩu ngẫu nhiên mới, gửi vào email đó.
     *  3. CHỈ khi email gửi không lỗi mới cập nhật mật khẩu (bcrypt) của tài khoản => không bao giờ để khách
     *     bị khóa ngoài vì mật khẩu đã đổi mà thư không tới.
     * Chống lạm dụng: mỗi email chỉ được yêu cầu lại sau 60 giây (tránh bị người khác bấm liên tục làm đổi mật khẩu).
     */
    public function sendReset(): void
    {
        csrf_verify();
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $_SESSION['old'] = ['email' => $email];
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('danger', 'Vui lòng nhập địa chỉ email hợp lệ.');
            redirect('/quen-mat-khau');
        }

        $users = new User();
        $user  = $users->findByEmail($email);
        // Tài khoản nhân viên/admin do quản trị viên cấp lại mật khẩu, không cho tự đặt lại ở đây
        if (!$user || $user['role'] !== 'customer') {
            flash('danger', 'Email này chưa có tài khoản khách hàng trong hệ thống. Bạn có thể đăng ký tài khoản mới.');
            redirect('/quen-mat-khau');
        }
        if ((int)$user['is_active'] !== 1) {
            flash('danger', 'Tài khoản này đang bị khóa, vui lòng liên hệ cửa hàng.');
            redirect('/quen-mat-khau');
        }

        $wait = Mailer::secondsSinceLast($email, 'password_reset');
        if ($wait !== null && $wait < self::RESET_COOLDOWN) {
            flash('warning', 'Bạn vừa yêu cầu gần đây. Vui lòng đợi ' . (self::RESET_COOLDOWN - $wait) . ' giây rồi thử lại, hoặc kiểm tra hộp thư/Spam.');
            redirect('/quen-mat-khau');
        }

        $newPass = $this->randomPassword();
        if (Mailer::sendNewPassword($email, $user['full_name'], $newPass) === 'failed') {
            flash('danger', 'Hiện chưa gửi được email. Mật khẩu của bạn chưa bị thay đổi, vui lòng thử lại sau.');
            redirect('/quen-mat-khau');
        }
        $users->updatePassword((int)$user['id'], $newPass);   // mật khẩu được hash bcrypt trong model

        unset($_SESSION['old']);
        flash('success', 'Chúng tôi đã gửi mật khẩu mới tới ' . $email . '. Hãy đăng nhập bằng mật khẩu đó (nhớ kiểm tra thư mục Spam) rồi đổi lại mật khẩu trong Tài khoản của tôi.');
        redirect('/dang-nhap');
    }

    /** Thời gian chờ giữa hai lần yêu cầu quên mật khẩu của cùng một email (giây). */
    private const RESET_COOLDOWN = 60;

    /**
     * Sinh mật khẩu ngẫu nhiên 10 ký tự có chữ hoa, chữ thường và số.
     * Dùng random_int (CSPRNG) và bỏ các ký tự dễ nhầm như 0/O, 1/l/I để khách gõ lại không sai.
     */
    private function randomPassword(int $len = 10): string
    {
        $sets = ['ABCDEFGHJKLMNPQRSTUVWXYZ', 'abcdefghijkmnpqrstuvwxyz', '23456789'];
        $all  = implode('', $sets);
        $chars = [];
        foreach ($sets as $set) $chars[] = $set[random_int(0, strlen($set) - 1)];   // đảm bảo đủ 3 loại ký tự
        while (count($chars) < $len) $chars[] = $all[random_int(0, strlen($all) - 1)];
        for ($i = count($chars) - 1; $i > 0; $i--) {                                 // xáo trộn vị trí
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }
        return implode('', $chars);
    }

    /** Lưu thông tin tối thiểu vào session; đổi session id để chống session fixation. */
    private function loginAs(array $u): void
    {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => (int)$u['id'], 'full_name' => $u['full_name'], 'email' => $u['email'], 'role' => $u['role']];
        (new Cart())->restoreForUser((int)$u['id']);   // khôi phục giỏ hàng đã lưu + gộp với giỏ vừa thêm khi chưa đăng nhập
    }
}
