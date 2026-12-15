<?php
/** Quản lý đơn hàng: xem, đổi trạng thái, xác nhận thanh toán. */
class AdminOrderController extends AdminController
{
    public function index(): void
    {
        $status = $_GET['status'] ?? '';
        $ordModel = new Order();
        $ordModel->cancelExpired();
        $this->view('admin/orders/index', ['title' => 'Đơn hàng', 'status' => $status, 'orders' => $ordModel->all($status)]);
    }

    public function show(string $id): void
    {
        $ordModel = new Order();
        $ordModel->cancelExpired();
        $o = $ordModel->findById((int)$id);
        if (!$o) { flash('danger', 'Không tìm thấy đơn hàng.'); redirect('/admin/don-hang'); }
        $this->view('admin/orders/show', [
            'title'        => 'Đơn ' . $o['order_code'],
            'o'            => $o,
            'returns'      => (new OrderReturn())->forOrder((int)$o['id']),
            'transactions' => (new PaymentTransaction())->forOrder((int)$o['id']),
        ]);
    }

    public function updateStatus(string $id): void
    {
        csrf_verify();
        $err = (new Order())->adminSetStatus((int)$id, $_POST['status'] ?? '');
        if ($err) flash('danger', $err); else flash('success', 'Đã cập nhật trạng thái đơn hàng.');
        redirect("/admin/don-hang/$id");
    }

    public function updatePayment(string $id): void
    {
        csrf_verify();
        if ((new Order())->setPaid((int)$id)) {
            flash('success', 'Đã xác nhận thu tiền cho đơn hàng.');
        } else {
            flash('info', 'Đơn hàng này đã được đánh dấu thu tiền trước đó hoặc đã hủy.');
        }
        redirect("/admin/don-hang/$id");
    }
}
