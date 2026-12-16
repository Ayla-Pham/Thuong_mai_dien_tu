<?php
/**
 * Xử lý thanh toán VNPay (Sandbox thật + Cổng Sandbox nội bộ 2 bước: Nhập thẻ -> Nhập OTP).
 *  - retry(): khách bấm "Thanh toán lại" -> chuyển sang cổng VNPay.
 *  - demo() / demoSubmit(): Cổng VNPay Sandbox nội bộ (nhập thẻ/STK ảo + OTP ảo -> chạy IPN + ký HMAC-SHA512).
 *  - return(): trình duyệt khách quay về website sau khi thanh toán.
 *  - ipn(): VNPay gọi trực tiếp máy chủ để báo kết quả.
 */
class VnpayController extends Controller
{
    /** Bộ thẻ test ảo chuẩn VNPay Sandbox (0% dữ liệu thật). */
    public const SANDBOX_CARDS = [
        '9704198526191432198' => [
            'bank'   => 'NCB',
            'holder' => 'NGUYEN VAN A',
            'issued' => '07/15',
            'otp'    => '123456',
            'result' => '00',
            'label'  => 'Thẻ thanh toán thành công (NCB)',
        ],
        '9704366801234567890' => [
            'bank'   => 'VCB',
            'holder' => 'TRAN THI C',
            'issued' => '08/18',
            'otp'    => '123456',
            'result' => '00',
            'label'  => 'Thẻ thanh toán thành công (Vietcombank)',
        ],
        '9704198526191432199' => [
            'bank'   => 'NCB',
            'holder' => 'NGUYEN VAN B',
            'issued' => '07/15',
            'otp'    => '123456',
            'result' => '51',
            'label'  => 'Thẻ không đủ số dư (lỗi mã 51)',
        ],
    ];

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

    /** GET /thanh-toan/vnpay-demo - giao diện Cổng VNPay Sandbox nội bộ (2 bước: Thẻ -> OTP). */
    public function demo(): void
    {
        if (!VnPay::isDemoMode()) {
            flash('danger', 'Chế độ VNPay Sandbox nội bộ đang tắt.');
            redirect('/don-hang');
        }

        // Lần đầu từ nút Đặt hàng / Thanh toán lại: có tham số vnp_* đã ký -> khởi tạo phiên giao dịch
        if (isset($_GET['vnp_TxnRef'])) {
            if (!VnPay::verify($_GET)) {
                flash('danger', 'Chữ ký yêu cầu thanh toán không hợp lệ.');
                redirect('/don-hang');
            }
            $txnRef = (string)$_GET['vnp_TxnRef'];
            $amount = (int)$_GET['vnp_Amount'];
            $_SESSION['vnpay_demo'] = [
                'txnRef'    => $txnRef,
                'orderCode' => VnPay::orderCodeFromRef($txnRef),
                'vnpAmount' => $amount,
                'amountVnd' => (int)($amount / 100),
                'step'      => 1,
                'cardNo'    => null,
                'otpTries'  => 0,
                'expiresAt' => time() + 15 * 60,
            ];
        }

        $demo = $_SESSION['vnpay_demo'] ?? null;
        if (!$demo) {
            flash('warning', 'Phiên giao dịch thanh toán không tồn tại hoặc đã hết hạn.');
            redirect('/don-hang');
        }
        if (time() > $demo['expiresAt']) {
            unset($_SESSION['vnpay_demo']);
            flash('warning', 'Phiên thanh toán đã hết hạn (quá 15 phút). Vui lòng thử lại.');
            redirect('/don-hang/' . $demo['orderCode']);
        }

        $this->render('checkout/vnpay_demo', [
            'title'     => 'Cổng thanh toán VNPay Sandbox',
            'demo'      => $demo,
            'card'      => $demo['cardNo'] ? (self::SANDBOX_CARDS[$demo['cardNo']] ?? null) : null,
            'testCards' => self::SANDBOX_CARDS,
        ]);
    }

    /** POST /thanh-toan/vnpay-demo - xử lý Bước 1 (xác thực thẻ) & Bước 2 (xác thực OTP -> chốt đơn tự động). */
    public function demoSubmit(): void
    {
        csrf_verify();
        $demo = $_SESSION['vnpay_demo'] ?? null;
        if (!VnPay::isDemoMode() || !$demo) {
            flash('danger', 'Phiên thanh toán đã hết hạn. Vui lòng thực hiện lại.');
            redirect('/don-hang');
        }

        $action = (string)($_POST['action'] ?? '');

        // Hủy giao dịch (mã 24)
        if ($action === 'cancel') {
            unset($_SESSION['vnpay_demo']);
            $returnUrl = VnPay::buildDemoReturnUrl($demo['txnRef'], $demo['vnpAmount'], '24', 'NCB');
            header('Location: ' . $returnUrl);
            exit;
        }

        // Quay lại bước 1 sửa thông tin thẻ
        if ($action === 'back') {
            $_SESSION['vnpay_demo']['step'] = 1;
            $_SESSION['vnpay_demo']['cardNo'] = null;
            $_SESSION['vnpay_demo']['otpTries'] = 0;
            redirect('/thanh-toan/vnpay-demo');
        }

        // Bước 1: Kiểm tra thông tin thẻ / tài khoản test
        if ($action === 'verify_card') {
            $bank   = strtoupper(trim((string)($_POST['bank_code'] ?? '')));
            $cardNo = preg_replace('/\D+/', '', (string)($_POST['card_no'] ?? ''));
            $holder = strtoupper(preg_replace('/\s+/', ' ', trim((string)($_POST['card_holder'] ?? ''))));
            $issued = trim((string)($_POST['card_issued'] ?? ''));

            $_SESSION['old'] = ['bank_code' => $bank, 'card_no' => $cardNo, 'card_holder' => $holder, 'card_issued' => $issued];

            $matched = self::SANDBOX_CARDS[$cardNo] ?? null;
            if (!$matched || $matched['bank'] !== $bank || $matched['holder'] !== $holder || $matched['issued'] !== $issued) {
                flash('danger', 'Thông tin thẻ không khớp tài khoản test Sandbox. Vui lòng kiểm tra lại hoặc bấm "Điền nhanh" ở bảng thẻ test bên dưới.');
                redirect('/thanh-toan/vnpay-demo');
            }

            unset($_SESSION['old']);
            $_SESSION['vnpay_demo']['step']     = 2;
            $_SESSION['vnpay_demo']['cardNo']   = $cardNo;
            $_SESSION['vnpay_demo']['otpTries'] = 0;
            redirect('/thanh-toan/vnpay-demo');
        }

        // Bước 2: Kiểm tra OTP 6 số -> chạy IPN nội bộ + ký HMAC-SHA512 chuyển về Return URL
        if ($action === 'verify_otp') {
            $cardNo = $demo['cardNo'] ?? '';
            $card   = self::SANDBOX_CARDS[$cardNo] ?? null;
            if (!$card) {
                $_SESSION['vnpay_demo']['step'] = 1;
                redirect('/thanh-toan/vnpay-demo');
            }

            $otp = trim((string)($_POST['otp'] ?? ''));
            if ($otp !== $card['otp']) {
                $_SESSION['vnpay_demo']['otpTries']++;
                $left = 3 - $_SESSION['vnpay_demo']['otpTries'];
                if ($left <= 0) {
                    unset($_SESSION['vnpay_demo']);
                    $returnUrl = VnPay::buildDemoReturnUrl($demo['txnRef'], $demo['vnpAmount'], '07', $card['bank']);
                    header('Location: ' . $returnUrl);
                    exit;
                }
                flash('danger', "Mã OTP không chính xác (còn $left lần thử). Mã OTP ảo cho tài khoản test là: {$card['otp']}");
                redirect('/thanh-toan/vnpay-demo');
            }

            // OTP đúng -> tạo gói kết quả có chữ ký HMAC-SHA512, chốt qua luồng IPN trước rồi trả khách về Return URL
            $returnUrl = VnPay::buildDemoReturnUrl($demo['txnRef'], $demo['vnpAmount'], $card['result'], $card['bank']);
            parse_str((string)parse_url($returnUrl, PHP_URL_QUERY), $params);
            if (VnPay::verify($params)) {
                $ok = ($params['vnp_ResponseCode'] ?? '') === '00' && ($params['vnp_TransactionStatus'] ?? '') === '00';
                (new Order())->applyVnpayResult($demo['orderCode'], (int)$params['vnp_Amount'], $ok, $params);
            }
            unset($_SESSION['vnpay_demo']);
            header('Location: ' . $returnUrl);
            exit;
        }

        redirect('/thanh-toan/vnpay-demo');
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

        $rc = $_GET['vnp_ResponseCode'] ?? '';
        if ($rsp === '04' || $rsp === '01') flash('danger', 'Thông tin giao dịch không khớp với đơn hàng.');
        elseif ($ok)                        flash('success', '🎉 Thanh toán VNPay thành công! Đơn hàng đã được tự động xác nhận thanh toán.');
        elseif ($rc === '24')               flash('warning', 'Bạn đã hủy giao dịch. Có thể thanh toán lại hoặc đổi phương thức thanh toán bên dưới.');
        elseif ($rc === '51')               flash('danger', 'Thanh toán thất bại: Tài khoản không đủ số dư (mã lỗi 51). Bạn có thể thử lại bằng thẻ khác.');
        elseif ($rc === '07')               flash('danger', 'Thanh toán thất bại: Nhập sai mã OTP quá 3 lần (mã lỗi 07).');
        else                                flash('danger', 'Thanh toán không thành công (mã ' . e($rc) . '). Bạn có thể thử lại hoặc đổi phương thức.');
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
