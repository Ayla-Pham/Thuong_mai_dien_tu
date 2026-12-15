<?php
/**
 * Lớp cơ sở cho mọi controller quản trị.
 * Constructor gọi require_staff() => PHÂN QUYỀN: chỉ role 'admin' hoặc 'staff' vào được, mọi trang con đều được bảo vệ.
 */
abstract class AdminController extends Controller
{
    public function __construct()
    {
        require_staff();   // admin + nhân viên; controller nhạy cảm (nhân viên) tự gọi thêm require_admin()
    }

    /** Hiển thị view trong layout admin. */
    protected function view(string $view, array $data = []): void
    {
        $this->render($view, $data, 'admin');
    }
}
