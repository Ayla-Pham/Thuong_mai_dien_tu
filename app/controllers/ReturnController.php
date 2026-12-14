<?php
/**
 * ReturnController: xử lý yêu cầu trả hàng từ phía khách hàng + trả ảnh minh chứng có kiểm quyền.
 */
class ReturnController extends Controller
{
    private const MAX_SIZE = 5 * 1024 * 1024;
    private const ALLOWED = [
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png'  => ['image/png'],
        'webp' => ['image/webp'],
    ];

    /** GET /don-hang/{code}/tra-hang - form tạo yêu cầu trả hàng. */
    public function create(string $code): void
    {
        $sess = require_login();
        $order = (new Order())->findForUser($code, $sess['id']);
        if (!$order) { http_response_code(404); echo '404 - Không tìm thấy đơn hàng'; return; }

        if (!OrderReturn::isWithinWindow($order)) {
            flash('warning', 'Đơn hàng này không đủ điều kiện trả (chỉ áp dụng đơn hoàn thành trong vòng ' . OrderReturn::RETURN_DAYS . ' ngày).');
            redirect('/don-hang/' . $code);
        }

        $retModel = new OrderReturn();
        $returnedMap = $retModel->returnedQtyMap((int)$order['id']);
        $remainingTotal = 0;
        foreach ($order['items'] as &$it) {
            $it['returned_qty']  = $returnedMap[(int)$it['id']] ?? 0;
            $it['returnable_qty'] = max(0, (int)$it['quantity'] - $it['returned_qty']);
            $remainingTotal += $it['returnable_qty'];
        }
        unset($it);

        if ($remainingTotal === 0) {
            flash('info', 'Tất cả sản phẩm trong đơn này đã được gửi yêu cầu trả hàng.');
            redirect('/don-hang/' . $code);
        }

        $this->render('returns/create', [
            'title' => 'Yêu cầu trả hàng - ' . $order['order_code'],
            'description' => 'Gửi yêu cầu trả hàng và hoàn tiền cho đơn hàng.',
            'o' => $order,
            'hasPreviousReturn' => !empty($returnedMap),
        ]);
    }

    /** POST /don-hang/{code}/tra-hang - lưu phiếu trả hàng. */
    public function store(string $code): void
    {
        $sess = require_login();
        csrf_verify();

        $qtyMap   = (array)($_POST['qty'] ?? []);
        $reason   = trim((string)($_POST['reason'] ?? ''));
        $desc     = trim((string)($_POST['description'] ?? ''));
        $bankInfo = trim((string)($_POST['refund_bank_info'] ?? ''));

        $_SESSION['old'] = ['reason' => $reason, 'description' => $desc, 'refund_bank_info' => $bankInfo];
        $back = '/don-hang/' . $code . '/tra-hang';

        $errors = [];
        if (!isset(OrderReturn::REASONS[$reason])) $errors[] = 'Vui lòng chọn lý do trả hàng.';
        if (mb_strlen($desc) > 500)                $errors[] = 'Mô tả tối đa 500 ký tự.';
        if (mb_strlen($bankInfo) < 6 || mb_strlen($bankInfo) > 255) {
            $errors[] = 'Vui lòng nhập đầy đủ thông tin nhận tiền hoàn (Ngân hàng - Số tài khoản - Chủ tài khoản).';
        }

        [$storedFile, $fileErr] = $this->storeImage($_FILES['evidence_image'] ?? null);
        if ($fileErr) $errors[] = $fileErr;

        if ($errors) {
            if ($storedFile) @unlink($this->dir() . '/' . $storedFile);
            foreach ($errors as $er) flash('danger', $er);
            redirect($back);
        }

        try {
            [$returnCode, $err] = (new OrderReturn())->create(
                $sess['id'], $code, $qtyMap, $reason, $desc !== '' ? $desc : null, $bankInfo, $storedFile
            );
        } catch (Throwable $e) {
            if ($storedFile) @unlink($this->dir() . '/' . $storedFile);
            throw $e;
        }

        if ($err) {
            if ($storedFile) @unlink($this->dir() . '/' . $storedFile);
            flash('danger', $err);
            redirect($back);
        }

        unset($_SESSION['old']);
        flash('success', "Đã gửi yêu cầu trả hàng ($returnCode). Shop sẽ kiểm tra và phản hồi sớm nhất.");
        redirect('/don-hang/' . $code);
    }

    /** POST /tra-hang/{code}/huy - khách tự hủy phiếu khi còn chờ duyệt. */
    public function cancel(string $returnCode): void
    {
        $sess = require_login();
        csrf_verify();
        $model = new OrderReturn();
        $ret = $model->findByCode($returnCode);
        if (!$ret || (int)$ret['user_id'] !== $sess['id']) {
            flash('danger', 'Không tìm thấy phiếu trả hàng.');
            redirect('/don-hang');
        }
        if ($model->cancelByUser($returnCode, $sess['id'])) {
            flash('success', 'Đã hủy yêu cầu trả hàng ' . $returnCode . '.');
        } else {
            flash('danger', 'Chỉ có thể hủy phiếu khi đang ở trạng thái chờ duyệt.');
        }
        redirect('/don-hang/' . $ret['order_code']);
    }

    /** GET /tra-hang/{code}/anh - xem ảnh minh chứng (chỉ chủ phiếu hoặc admin). */
    public function evidence(string $returnCode): void
    {
        $sess = require_login();
        $ret = (new OrderReturn())->findByCode($returnCode);
        if (!$ret || ((int)$ret['user_id'] !== $sess['id'] && $sess['role'] !== 'admin')) {
            http_response_code(403);
            exit('403 - Không có quyền xem tệp này.');
        }
        $file = $ret['evidence_image'] ? $this->dir() . '/' . basename($ret['evidence_image']) : null;
        if (!$file || !is_file($file)) {
            http_response_code(404);
            exit('404 - Không tìm thấy ảnh minh chứng.');
        }
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        header('Content-Type: ' . (self::ALLOWED[$ext][0] ?? 'application/octet-stream'));
        header('Content-Length: ' . filesize($file));
        header('Content-Disposition: inline; filename="' . basename($file) . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($file);
        exit;
    }

    private function dir(): string { return ROOT_PATH . '/storage/returns'; }

    private function storeImage(?array $f): array
    {
        if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) return [null, null];
        if ($f['error'] !== UPLOAD_ERR_OK)              return [null, 'Tải ảnh thất bại (mã lỗi ' . $f['error'] . ').'];
        if ($f['size'] > self::MAX_SIZE)                return [null, 'Ảnh minh chứng tối đa 5MB.'];

        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        if (!isset(self::ALLOWED[$ext]))                return [null, 'Ảnh minh chứng chỉ nhận định dạng JPG, PNG hoặc WEBP.'];
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        if (!in_array($mime, self::ALLOWED[$ext], true)) return [null, 'Nội dung ảnh không hợp lệ.'];

        if (!is_dir($this->dir())) mkdir($this->dir(), 0775, true);
        $stored = bin2hex(random_bytes(16)) . '.' . $ext;
        if (!move_uploaded_file($f['tmp_name'], $this->dir() . '/' . $stored)) return [null, 'Không lưu được ảnh lên máy chủ.'];
        return [$stored, null];
    }
}
