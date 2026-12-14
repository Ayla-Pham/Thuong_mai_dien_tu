<?php
/** Quản lý yêu cầu trả hàng & hoàn tiền (Admin). */
class AdminReturnController extends AdminController
{
    public function index(): void
    {
        $status = $_GET['status'] ?? '';
        $this->view('admin/returns/index', [
            'title'   => 'Trả hàng & Hoàn tiền',
            'status'  => $status,
            'returns' => (new OrderReturn())->all($status),
        ]);
    }

    public function show(string $id): void
    {
        $ret = (new OrderReturn())->findById((int)$id);
        if (!$ret) { flash('danger', 'Không tìm thấy phiếu trả hàng.'); redirect('/admin/tra-hang'); }
        $this->view('admin/returns/show', ['title' => 'Phiếu trả hàng ' . $ret['return_code'], 'r' => $ret]);
    }

    public function approve(string $id): void
    {
        csrf_verify();
        $err = (new OrderReturn())->approve((int)$id, trim((string)($_POST['admin_note'] ?? '')));
        if ($err) flash('danger', $err);
        else      flash('success', 'Đã duyệt yêu cầu trả hàng. Chờ nhận lại hàng từ khách để xác nhận hoàn tiền.');
        redirect('/admin/tra-hang/' . (int)$id);
    }

    public function reject(string $id): void
    {
        csrf_verify();
        $err = (new OrderReturn())->reject((int)$id, trim((string)($_POST['admin_note'] ?? '')));
        if ($err) flash('danger', $err);
        else      flash('success', 'Đã từ chối yêu cầu trả hàng.');
        redirect('/admin/tra-hang/' . (int)$id);
    }

    public function refund(string $id): void
    {
        csrf_verify();
        $restock = isset($_POST['restock']) && $_POST['restock'] === '1';
        $method  = trim((string)($_POST['refund_method'] ?? 'bank_transfer'));
        $ref     = trim((string)($_POST['refund_ref'] ?? ''));
        $note    = trim((string)($_POST['admin_note'] ?? ''));

        $err = (new OrderReturn())->completeRefund((int)$id, $restock, $method, $ref !== '' ? $ref : null, $note);
        if ($err) flash('danger', $err);
        else      flash('success', 'Đã xác nhận hoàn tiền thành công' . ($restock ? ' và nhập lại tồn kho.' : ' (không nhập lại kho).'));
        redirect('/admin/tra-hang/' . (int)$id);
    }
}
