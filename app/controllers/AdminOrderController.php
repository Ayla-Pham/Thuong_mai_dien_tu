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
        $ord = new Order();
        $before = $ord->findById((int)$id);
        $newStatus = $_POST['status'] ?? '';
        $err = $ord->adminSetStatus((int)$id, $newStatus);
        if ($err) {
            flash('danger', $err);
        } else {
            if ($before) {
                ActivityLog::record(
                    'order', 'status', (int)$id, $before['order_code'],
                    "Đổi trạng thái đơn {$before['order_code']} từ " . status_label($before['status']) . ' → ' . status_label($newStatus),
                    ['status' => [status_label($before['status']), status_label($newStatus)]]
                );
                // Gửi email thông báo cho khách khi Admin xác nhận đơn hoặc hoàn thành đơn
                if (in_array($newStatus, ['confirmed', 'completed'], true)) {
                    $earned = 0;
                    if ($newStatus === 'completed') {
                        $st = Database::getConnection()->prepare("SELECT points FROM point_transactions WHERE user_id = ? AND reason = 'order' AND ref_id = ?");
                        $st->execute([$before['user_id'], $before['id']]);
                        $earned = (int)$st->fetchColumn();
                    }
                    Mailer::sendOrderStatus($before, $newStatus, $earned);
                }
            }
            flash('success', 'Đã cập nhật trạng thái đơn hàng.');
        }
        redirect("/admin/don-hang/$id");
    }

    public function updatePayment(string $id): void
    {
        csrf_verify();
        $ord = new Order();
        $before = $ord->findById((int)$id);
        if ($ord->setPaid((int)$id)) {
            if ($before) {
                ActivityLog::record(
                    'order', 'paid', (int)$id, $before['order_code'],
                    "Xác nhận đã thu tiền đơn {$before['order_code']} (" . money($before['total']) . ")",
                    ['payment_status' => ['Chưa thu tiền', 'Đã thu tiền']]
                );
            }
            flash('success', 'Đã xác nhận thu tiền cho đơn hàng.');
        } else {
            flash('info', 'Đơn hàng này đã được đánh dấu thu tiền trước đó hoặc đã hủy.');
        }
        redirect("/admin/don-hang/$id");
    }
}
