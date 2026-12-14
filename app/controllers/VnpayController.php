<?php
/**
 * Xử lý thanh toán VNPay (Sandbox thật + chế độ Demo nội bộ):
 *  - retry(): khách bấm "Thanh toán lại" -> chuyển sang VNPay.
 *  - demo() / demoSubmit(): trang mô phỏng cổng VNPay khi chạy chế độ Demo nội bộ (ký HMAC-SHA512 như thật).
 *  - return(): trình duyệt khách quay về website sau khi thanh toán.
 *  - ipn(): VNPay gọi trực tiếp máy chủ để báo kết quả.
 */
class VnpayController extends Controller
{
    /** POST /don-hang/{code}/thanh-toan-lai */
    public function retry(string $code): void
    {
        $sess = require_login();
        csrf_verify();
        $ordModel = new Order();
        $ordModel->cancelExpired();
        $order = $ordModel->findForUser($code, $sess['id']);
        if (!VnPay::enabled() || !$order || $order['payment_method'] !== 'vnpay'
            || $order['payment_status'] === 'paid' || $order['status'] !== 'pending') {
            flash('danger', 'Đơn hàng này không thể thanh toán lại.');
            redirect('/don-hang');
        }
        $this->goToGateway($order);
    }

    /** GET /thanh-toan/vnpay-demo - giao diện mô phỏng cổng VNPay nội bộ. */
    public function demo(): void
    {
        if (!VnPay::isDemoMode() || !VnPay::verify($_GET)) {
            flash('danger', 'Yêu cầu thanh toán Demo không hợp lệ hoặc chế độ Demo đang tắt.');
            redirect('/don-hang');
        }
        $txnRef = (string)($_GET['vnp_TxnRef'] ?? '');
        $amount = (int)($_GET['vnp_Amount'] ?? 0);
        $this->render('checkout/vnpay_demo', [
            'title'     => 'Cổng thanh toán VNPay (Demo nội bộ)',
            'txnRef'    => $txnRef,
            'orderCode' => VnPay::orderCodeFromRef($txnRef),
            'vnpAmount' => $amount,
            'amountVnd' => (int)($amount / 100),
        ]);
    }

    /** POST /thanh-toan/vnpay-demo - giả lập kết quả rồi ký HMAC-SHA512 chuyển về vnpay-return. */
    public function demoSubmit(): void
    {
        csrf_verify();
        if (!VnPay::isDemoMode()) {
            flash('danger', 'Chế độ VNPay Demo đang tắt.');
            redirect('/don-hang');
        }
        $txnRef = trim((string)($_POST['txn_ref'] ?? ''));
        $amount = (int)($_POST['vnp_amount'] ?? 0);
        $result = (string)($_POST['result'] ?? '24');
        $bank   = preg_replace('/[^A-Z0-9]/', '', strtoupper((string)($_POST['bank_code'] ?? 'NCB'))) ?: 'NCB';
        if (!in_array($result, ['00', '24', '51'], true)) $result = '24';

        header('Location: ' . VnPay::buildDemoReturnUrl($txnRef, $amount, $result, $bank));
        exit;
    }

    /** GET /thanh-toan/vnpay-return */
    public function return(): void
    {
        if (!VnPay::verify($_GET)) {
            flash('danger', 'Chữ ký VNPay không hợp lệ, giao dịch bị từ chối.');
            redirect('/don-hang');
        }
        $code = VnPay::orderCodeFromRef($_GET['vnp_TxnRef'] ?? '');
        $ok   = ($_GET['vnp_ResponseCode'] ?? '') === '00' && ($_GET['vnp_TransactionStatus'] ?? '') === '00';
        $rsp  = (new Order())->applyVnpayResult($code, (int)($_GET['vnp_Amount'] ?? 0), $ok, $_GET);

        if ($rsp === '04' || $rsp === '01') flash('danger', 'Thông tin giao dịch không khớp với đơn hàng.');
        elseif ($ok)                        flash('success', 'Thanh toán VNPay thành công!');
        elseif (($_GET['vnp_ResponseCode'] ?? '') === '24') flash('warning', 'Bạn đã hủy giao dịch. Bạn có thể thanh toán lại hoặc đổi phương thức thanh toán bên dưới.');
        else                                flash('danger', 'Thanh toán không thành công (mã ' . e($_GET['vnp_ResponseCode'] ?? '') . '). Bạn có thể thử lại hoặc đổi phương thức.');
        redirect('/don-hang/' . $code);
    }

    /** GET /thanh-toan/vnpay-ipn - trả JSON theo đặc tả của VNPay. */
    public function ipn(): void
    {
        header('Content-Type: application/json');
        if (!VnPay::verify($_GET)) { echo json_encode(['RspCode' => '97', 'Message' => 'Invalid signature']); return; }

        $ok  = ($_GET['vnp_ResponseCode'] ?? '') === '00' && ($_GET['vnp_TransactionStatus'] ?? '') === '00';
        $rsp = (new Order())->applyVnpayResult(VnPay::orderCodeFromRef($_GET['vnp_TxnRef'] ?? ''), (int)($_GET['vnp_Amount'] ?? 0), $ok, $_GET);
        $msg = ['00' => 'Confirm Success', '01' => 'Order not found', '02' => 'Order already confirmed', '04' => 'Invalid amount'][$rsp] ?? 'Unknown error';
        echo json_encode(['RspCode' => $rsp, 'Message' => $msg]);
    }

    /** Chuyển khách sang cổng VNPay (dùng chung cho đặt hàng mới và thanh toán lại). */
    public static function redirectToGateway(array $order): void
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        if ($ip === '::1') $ip = '127.0.0.1';
        header('Location: ' . VnPay::paymentUrl($order, $ip));
        exit;
    }

    private function goToGateway(array $order): void { self::redirectToGateway($order); }
}
