<?php
/** Quản lý khách hàng: xem danh sách, khóa / mở khóa tài khoản. */
class AdminUserController extends AdminController
{
    public function index(): void
    {
        $this->view('admin/users/index', ['title' => 'Khách hàng', 'users' => (new User())->customers()]);
    }

    public function toggle(string $id): void
    {
        csrf_verify();
        $m = new User();
        $u = $m->findById((int)$id);
        $active = ($_POST['active'] ?? '') === '1';
        $m->setActive((int)$id, $active);
        if ($u) {
            ActivityLog::record(
                'user', 'lock', (int)$id, $u['email'],
                ($active ? 'Mở khóa tài khoản khách hàng ' : 'Khóa tài khoản khách hàng ') . $u['full_name'] . " ({$u['email']})",
                ['is_active' => [$active ? 'Khóa' : 'Hoạt động', $active ? 'Hoạt động' : 'Khóa']]
            );
        }
        flash('success', 'Đã cập nhật trạng thái tài khoản.');
        redirect('/admin/khach-hang');
    }
}
