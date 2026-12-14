<?php
/** Lịch sử đơn hàng, theo dõi trạng thái, hủy đơn, đổi PTTT & gửi biên lai chuyển khoản. */
class OrderController extends Controller
{
    private const MAX_PROOF_SIZE = 5 * 1024 * 1024;
    private const ALLOWED_PROOF = [
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png'  => ['image/png'],
        'webp' => ['image/webp'],
    ];

    public function index(): void
    {
        $sess = require_login();
        $ordModel = new Order();
        $ordModel->cancelExpired();
        $this->render('orders/index', [
            'title' => 'Đơn hàng của tôi', 'description' => 'Lịch sử và trạng thái đơn hàng.',
            'orders' => $ordModel->forUser($sess['id']),
        ]);
    }

    public function show(string $code): void
    {
        $sess  = require_login();
        $ordModel = new Order();
        $ordModel->cancelExpired();
        $order = $ordModel->findForUser($code, $sess['id']);
        if (!$order) { http_response_code(404); echo '404 - Không tìm thấy đơn hàng'; return; }

        $retModel = new OrderReturn();
        $returns = $retModel->forOrder((int)$order['id']);
        $returnedMap = $retModel->returnedQtyMap((int)$order['id']);
        $hasReturnable = false;
        foreach ($order['items'] as $it) {
            if ((int)$it['quantity'] > ($returnedMap[(int)$it['id']] ?? 0)) { $hasReturnable = true; break; }
        }
        $canReturn = OrderReturn::isWithinWindow($order) && $hasReturnable;

        $this->render('orders/show', [
            'title'        => 'Đơn hàng ' . $code,
            'description'  => 'Chi tiết đơn hàng.',
            'o'            => $order,
            'returns'      => $returns,
            'canReturn'    => $canReturn,
            'bankCfg'      => PaymentTransaction::settings(),
            'transactions' => (new PaymentTransaction())->forOrder((int)$order['id']),
        ]);
    }

    public function cancel(string $code): void
    {
        $sess = require_login();
        csrf_verify();
        if ((new Order())->cancel($code, $sess['id'])) flash('success', 'Đã hủy đơn hàng.');
        else flash('danger', 'Không thể hủy đơn này (chỉ hủy được đơn đang chờ xác nhận).');
        redirect('/don-hang/' . $code);
    }

    /** POST /don-hang/{code}/doi-thanh-toan - đổi phương thức khi đơn chưa thanh toán. */
    public function changePayment(string $code): void
    {
        $sess = require_login();
        csrf_verify();
        $method = (string)($_POST['payment_method'] ?? '');
        $ordModel = new Order();
        $ordModel->cancelExpired();
        $err = $ordModel->changePaymentMethod($code, $sess['id'], $method);
        if ($err) {
            flash('danger', $err);
            redirect('/don-hang/' . $code);
        }
        if ($method === 'vnpay') {
            flash('info', 'Đã chuyển sang thanh toán VNPay.');
            VnpayController::redirectToGateway($ordModel->findForUser($code, $sess['id']));
        }
        flash('success', 'Đã đổi phương thức thanh toán sang ' . payment_label($method) . '.');
        redirect('/don-hang/' . $code);
    }

    /** POST /don-hang/{code}/bien-lai - khách báo đã chuyển khoản (kèm ảnh biên lai tùy chọn). */
    public function uploadProof(string $code): void
    {
        $sess = require_login();
        csrf_verify();
        $note = trim((string)($_POST['payment_proof_note'] ?? ''));
        if (mb_strlen($note) > 255) {
            flash('danger', 'Ghi chú tối đa 255 ký tự.');
            redirect('/don-hang/' . $code);
        }

        [$stored, $fileErr] = $this->storeProof($_FILES['payment_proof'] ?? null);
        if ($fileErr) {
            flash('danger', $fileErr);
            redirect('/don-hang/' . $code);
        }

        $err = (new Order())->submitBankProof($code, $sess['id'], $stored, $note !== '' ? $note : null);
        if ($err) {
            if ($stored) @unlink($this->proofDir() . '/' . $stored);
            flash('danger', $err);
        } else {
            flash('success', 'Đã ghi nhận thông báo chuyển khoản! Shop sẽ đối soát và xác nhận sớm nhất.');
        }
        redirect('/don-hang/' . $code);
    }

    /** GET /don-hang/{code}/bien-lai - xem ảnh biên lai (chỉ chủ đơn hoặc admin). */
    public function proof(string $code): void
    {
        $sess = require_login();
        $db = Database::getConnection();
        $st = $db->prepare("SELECT user_id, payment_proof FROM orders WHERE order_code = ?");
        $st->execute([$code]);
        $o = $st->fetch();
        if (!$o || ((int)$o['user_id'] !== $sess['id'] && $sess['role'] !== 'admin')) {
            http_response_code(403);
            exit('403 - Không có quyền xem tệp này.');
        }
        $file = $o['payment_proof'] ? $this->proofDir() . '/' . basename($o['payment_proof']) : null;
        if (!$file || !is_file($file)) {
            http_response_code(404);
            exit('404 - Không tìm thấy ảnh biên lai.');
        }
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        header('Content-Type: ' . (self::ALLOWED_PROOF[$ext][0] ?? 'application/octet-stream'));
        header('Content-Length: ' . filesize($file));
        header('Content-Disposition: inline; filename="' . basename($file) . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($file);
        exit;
    }

    private function proofDir(): string { return ROOT_PATH . '/storage/payments'; }

    private function storeProof(?array $f): array
    {
        if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) return [null, null];
        if ($f['error'] !== UPLOAD_ERR_OK)              return [null, 'Tải ảnh thất bại (mã lỗi ' . $f['error'] . ').'];
        if ($f['size'] > self::MAX_PROOF_SIZE)          return [null, 'Ảnh biên lai tối đa 5MB.'];
        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        if (!isset(self::ALLOWED_PROOF[$ext]))          return [null, 'Biên lai chỉ nhận định dạng JPG, PNG hoặc WEBP.'];
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        if (!in_array($mime, self::ALLOWED_PROOF[$ext], true)) return [null, 'Nội dung ảnh không hợp lệ.'];

        if (!is_dir($this->proofDir())) mkdir($this->proofDir(), 0775, true);
        $stored = bin2hex(random_bytes(16)) . '.' . $ext;
        if (!move_uploaded_file($f['tmp_name'], $this->proofDir() . '/' . $stored)) return [null, 'Không lưu được ảnh lên máy chủ.'];
        return [$stored, null];
    }
}
