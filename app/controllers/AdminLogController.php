<?php
/**
 * NHẬT KÝ THAO TÁC NHÂN VIÊN / QUẢN TRỊ VIÊN - chỉ ADMIN được xem.
 * Nhật ký dạng append-only (chỉ xem & xuất CSV, không có chức năng sửa/xóa).
 */
class AdminLogController extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        require_admin();
    }

    /** GET /admin/nhat-ky */
    public function index(): void
    {
        $f = $this->filters();
        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 30;

        $model = new ActivityLog();
        [$logs, $total] = $model->search($f, $page, $perPage);

        $this->view('admin/logs/index', [
            'title'   => 'Nhật ký thao tác',
            'logs'    => $logs,
            'total'   => $total,
            'page'    => $page,
            'pages'   => max(1, (int)ceil($total / $perPage)),
            'filters' => $f,
            'actors'  => $model->actors(),
        ]);
    }

    /** GET /admin/nhat-ky/xuat-csv - xuất tối đa 2.000 dòng theo bộ lọc đang chọn (UTF-8 BOM cho Excel). */
    public function export(): void
    {
        $rows = (new ActivityLog())->forExport($this->filters(), 2000);
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="nhat-ky-thao-tac-' . date('Ymd-His') . '.csv"');
        header('X-Content-Type-Options: nosniff');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");   // BOM để Excel mở tiếng Việt có dấu không lỗi font
        fputcsv($out, ['ID', 'Thời gian', 'Người thao tác', 'Vai trò', 'Nhóm', 'Hành động', 'Đối tượng', 'Mô tả', 'Chi tiết thay đổi', 'IP']);
        foreach ($rows as $r) {
            fputcsv($out, [
                $r['id'],
                $r['created_at'],
                $r['actor_name'],
                $r['actor_role'] === 'admin' ? 'Quản trị viên' : 'Nhân viên',
                ActivityLog::MODULES[$r['module']] ?? $r['module'],
                ActivityLog::ACTIONS[$r['action']][0] ?? $r['action'],
                $r['target_label'] ?? '',
                $r['summary'],
                $r['changes'] ?? '',
                $r['ip_address'] ?? '',
            ]);
        }
        fclose($out);
        exit;
    }

    private function filters(): array
    {
        $f = [];
        foreach (['user_id', 'module', 'action', 'target_id', 'from', 'to', 'q'] as $k) {
            $f[$k] = trim((string)($_GET[$k] ?? ''));
        }
        return $f;
    }
}
