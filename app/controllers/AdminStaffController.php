<?php
/**
 * QUẢN LÝ NHÂN VIÊN - chỉ ADMIN được dùng.
 *
 * PHÂN QUYỀN: AdminController đã cho cả admin và nhân viên vào trang quản trị, nên controller này
 * gọi thêm require_admin() ở constructor => nhân viên gõ thẳng URL /admin/nhan-vien cũng nhận 403
 * (ẩn menu thôi là chưa đủ, phải chặn ở server).
 *
 * Chức năng: xem danh sách, tạo tài khoản, sửa thông tin, đặt lại mật khẩu, khóa / mở khóa.
 * Không có chức năng xóa: nhân viên có thể đã tạo hóa đơn nhập... nên khóa tài khoản để giữ lại lịch sử.
 */
class AdminStaffController extends AdminController
{
    private const MIN_PASSWORD = 8;

    public function __construct()
    {
        parent::__construct();
        require_admin();
    }

    /** GET /admin/nhan-vien */
    public function index(): void
    {
        $this->view('admin/staff/index', ['title' => 'Nhân viên', 'staff' => (new User())->staff()]);
    }

    /** GET /admin/nhan-vien/them */
    public function create(): void
    {
        $this->view('admin/staff/form', ['title' => 'Thêm nhân viên', 'staff' => null]);
    }

    /** POST /admin/nhan-vien - tạo tài khoản nhân viên (role luôn là 'staff'). */
    public function store(): void
    {
        csrf_verify();
        $name  = trim((string)($_POST['full_name'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $pass  = (string)($_POST['password'] ?? '');
        $pass2 = (string)($_POST['password_confirm'] ?? '');
        $_SESSION['old'] = ['full_name' => $name, 'email' => $email, 'phone' => $phone];

        $errors = $this->validateProfile($name, $phone);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) $errors[] = 'Email không hợp lệ.';
        $errors = array_merge($errors, $this->validatePassword($pass, $pass2));

        $users = new User();
        if (!$errors && $users->findByEmail($email)) $errors[] = 'Email này đã được sử dụng cho một tài khoản khác.';

        if (!$errors) {
            try {
                $users->createStaff($name, $email, $pass, $phone ?: null);
            } catch (PDOException $e) {
                if (($e->errorInfo[1] ?? 0) !== 1062) throw $e;    // email trùng (2 admin tạo cùng lúc)
                $errors[] = 'Email này đã được sử dụng cho một tài khoản khác.';
            }
        }
        if ($errors) {
            foreach ($errors as $er) flash('danger', $er);
            redirect('/admin/nhan-vien/them');
        }

        unset($_SESSION['old']);
        ActivityLog::record('staff', 'create', null, $email, "Tạo tài khoản nhân viên «{$name}» ({$email})");
        flash('success', "Đã tạo tài khoản nhân viên «{$name}». Hãy gửi email đăng nhập và mật khẩu cho nhân viên.");
        redirect('/admin/nhan-vien');
    }

    /** GET /admin/nhan-vien/{id}/sua */
    public function edit(string $id): void
    {
        $this->view('admin/staff/form', ['title' => 'Sửa nhân viên', 'staff' => $this->findOrBack((int)$id)]);
    }

    /** POST /admin/nhan-vien/{id} - sửa họ tên, số điện thoại (email dùng để đăng nhập nên không đổi ở đây). */
    public function update(string $id): void
    {
        csrf_verify();
        $staff = $this->findOrBack((int)$id);
        $name  = trim((string)($_POST['full_name'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));

        $errors = $this->validateProfile($name, $phone);
        if ($errors) {
            foreach ($errors as $er) flash('danger', $er);
            redirect('/admin/nhan-vien/' . $staff['id'] . '/sua');
        }
        (new User())->updateStaff((int)$staff['id'], $name, $phone ?: null);
        $diff = ActivityLog::diff($staff, ['full_name' => $name, 'phone' => $phone ?: null], ['full_name', 'phone']);
        ActivityLog::record('staff', 'update', (int)$staff['id'], $staff['email'], "Cập nhật thông tin nhân viên «{$name}»", $diff);
        flash('success', 'Đã cập nhật thông tin nhân viên.');
        redirect('/admin/nhan-vien');
    }

    /** POST /admin/nhan-vien/{id}/mat-khau - admin đặt lại mật khẩu mới cho nhân viên (quên mật khẩu). */
    public function resetPassword(string $id): void
    {
        csrf_verify();
        $staff = $this->findOrBack((int)$id);
        $pass  = (string)($_POST['password'] ?? '');
        $errors = $this->validatePassword($pass, (string)($_POST['password_confirm'] ?? ''));
        if ($errors) {
            foreach ($errors as $er) flash('danger', $er);
            redirect('/admin/nhan-vien/' . $staff['id'] . '/sua');
        }
        (new User())->updatePassword((int)$staff['id'], $pass);
        ActivityLog::record('staff', 'reset_password', (int)$staff['id'], $staff['email'], "Đặt lại mật khẩu cho nhân viên «{$staff['full_name']}»");
        flash('success', 'Đã đặt lại mật khẩu cho nhân viên «' . $staff['full_name'] . '».');
        redirect('/admin/nhan-vien');
    }

    /** POST /admin/nhan-vien/{id}/khoa - khóa / mở khóa. Nhân viên bị khóa sẽ bị đăng xuất ở lần thao tác kế tiếp. */
    public function toggle(string $id): void
    {
        csrf_verify();
        $staff = $this->findOrBack((int)$id);
        $active = ($_POST['active'] ?? '') === '1';
        (new User())->setActive((int)$staff['id'], $active, 'staff');
        ActivityLog::record(
            'staff', 'lock', (int)$staff['id'], $staff['email'],
            ($active ? 'Mở khóa tài khoản nhân viên ' : 'Khóa tài khoản nhân viên ') . "«{$staff['full_name']}»",
            ['is_active' => [$active ? 'Khóa' : 'Hoạt động', $active ? 'Hoạt động' : 'Khóa']]
        );
        flash('success', 'Đã cập nhật trạng thái tài khoản nhân viên.');
        redirect('/admin/nhan-vien');
    }

    /** Tìm nhân viên theo id; id không phải nhân viên (khách, admin, không tồn tại) => quay lại danh sách. */
    private function findOrBack(int $id): array
    {
        $staff = (new User())->findStaff($id);
        if (!$staff) {
            flash('danger', 'Không tìm thấy tài khoản nhân viên.');
            redirect('/admin/nhan-vien');
        }
        return $staff;
    }

    /** Kiểm tra họ tên + số điện thoại; trả về mảng thông báo lỗi (rỗng = hợp lệ). */
    private function validateProfile(string $name, string $phone): array
    {
        $errors = [];
        if (!mb_check_encoding($name, 'UTF-8') || mb_strlen($name) < 2 || mb_strlen($name) > 100) $errors[] = 'Họ tên phải từ 2 đến 100 ký tự.';
        if ($phone !== '' && !preg_match('/^(0|\+84)\d{9,10}$/', $phone))                          $errors[] = 'Số điện thoại không hợp lệ.';
        return $errors;
    }

    /** Mật khẩu nhân viên: tối thiểu 8 ký tự, có cả chữ và số (chặt hơn khách hàng vì có quyền quản trị). */
    private function validatePassword(string $pass, string $confirm): array
    {
        $errors = [];
        if (strlen($pass) < self::MIN_PASSWORD || !preg_match('/[A-Za-z]/', $pass) || !preg_match('/\d/', $pass)) {
            $errors[] = 'Mật khẩu tối thiểu ' . self::MIN_PASSWORD . ' ký tự, gồm cả chữ và số.';
        }
        if ($pass !== $confirm) $errors[] = 'Mật khẩu xác nhận không khớp.';
        return $errors;
    }
}
