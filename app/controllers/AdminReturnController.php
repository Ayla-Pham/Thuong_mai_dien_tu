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
        $m = new OrderReturn();
        $ret = $m->findById((int)$id);
        $note = trim((string)($_POST['admin_note'] ?? ''));
        $err = $m->approve((int)$id, $note);
        if ($err) flash('danger', $err);
        else {
            if ($ret) ActivityLog::record('return', 'approve', (int)$id, $ret['return_code'], "Duyệt phiếu trả hàng {$ret['return_code']} (đơn {$ret['order_code']})", ['status' => ['Chờ duyệt', 'Đã duyệt']] + ($note !== '' ? ['admin_note' => [null, $note]] : []));
            flash('success', 'Đã duyệt yêu cầu trả hàng. Chờ nhận lại hàng từ khách để xác nhận hoàn tiền.');
        }
        redirect('/admin/tra-hang/' . (int)$id);
    }

    public function reject(string $id): void
    {
        csrf_verify();
        $m = new OrderReturn();
        $ret = $m->findById((int)$id);
        $note = trim((string)($_POST['admin_note'] ?? ''));
        $err = $m->reject((int)$id, $note);
        if ($err) flash('danger', $err);
        else {
            if ($ret) ActivityLog::record('return', 'reject', (int)$id, $ret['return_code'], "Từ chối phiếu trả hàng {$ret['return_code']}", ['status' => ['Chờ duyệt', 'Từ chối'], 'admin_note' => [null, $note]]);
            flash('success', 'Đã từ chối yêu cầu trả hàng.');
        }
        redirect('/admin/tra-hang/' . (int)$id);
    }

    public function refund(string $id): void
    {
        csrf_verify();
        $restock = isset($_POST['restock']) && $_POST['restock'] === '1';
        $method  = trim((string)($_POST['refund_method'] ?? 'bank_transfer'));
        $ref     = trim((string)($_POST['refund_ref'] ?? ''));
        $note    = trim((string)($_POST['admin_note'] ?? ''));

        $m = new OrderReturn();
        $ret = $m->findById((int)$id);
        $err = $m->completeRefund((int)$id, $restock, $method, $ref !== '' ? $ref : null, $note);
        if ($err) flash('danger', $err);
        else {
            if ($ret) {
                ActivityLog::record(
                    'return', 'refund', (int)$id, $ret['return_code'],
                    "Xác nhận hoàn tiền " . money($ret['refund_amount']) . " cho phiếu {$ret['return_code']}" . ($restock ? ' (nhập lại kho)' : ' (không nhập kho)'),
                    ['status' => ['Đã duyệt', 'Đã hoàn tiền'], 'restock' => ['Không', $restock ? 'Có' : 'Không'], 'refund_method' => [null, $method]] + ($ref !== '' ? ['refund_ref' => [null, $ref]] : [])
                );
            }
            flash('success', 'Đã xác nhận hoàn tiền thành công' . ($restock ? ' và nhập lại tồn kho.' : ' (không nhập lại kho).'));
        }
        redirect('/admin/tra-hang/' . (int)$id);
    }
}
