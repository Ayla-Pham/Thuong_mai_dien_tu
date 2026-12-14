<h1 class="h4 mb-3">💳 Cấu hình thanh toán</h1>

<div class="row g-4">
    <div class="col-lg-7">
        <form method="post" action="<?= url('/admin/thanh-toan') ?>" class="card card-body">
            <?= csrf_field() ?>
            <h2 class="h6 text-primary mb-3">1. Tài khoản nhận chuyển khoản VietQR (0đ, không cần API key)</h2>

            <label class="form-label small">Ngân hàng</label>
            <select name="bank_code" class="form-select mb-2">
                <?php foreach (PaymentTransaction::BANKS as $code => $name): ?>
                    <option value="<?= e($code) ?>" <?= $cfg['bank_code'] === $code ? 'selected' : '' ?>><?= e($code . ' - ' . $name) ?></option>
                <?php endforeach; ?>
            </select>

            <label class="form-label small">Số tài khoản *</label>
            <input name="bank_account_no" class="form-control mb-2" required maxlength="30" value="<?= e($cfg['bank_account_no']) ?>">

            <label class="form-label small">Tên chủ tài khoản (không dấu) *</label>
            <input name="bank_account_name" class="form-control mb-3 text-uppercase" required maxlength="100" value="<?= e($cfg['bank_account_name']) ?>">

            <hr>
            <h2 class="h6 text-primary mb-2">2. Cổng thanh toán trực tuyến VNPay</h2>
            <?php if ($hasSandbox): ?>
                <div class="alert alert-success small py-2 mb-3">✓ Đang sử dụng khóa <strong>VNPay Sandbox</strong> đã cấu hình trong <code>config/config.php</code>.</div>
            <?php else: ?>
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" name="vnpay_demo_enabled" id="vnp-demo" value="1" <?= $cfg['vnpay_demo_enabled'] === '1' ? 'checked' : '' ?>>
                    <label class="form-check-label" for="vnp-demo">Bật chế độ <strong>VNPay Demo nội bộ</strong> (mô phỏng cổng thanh toán offline có ký HMAC-SHA512)</label>
                </div>
                <div class="form-text mb-3">Khi bạn điền <code>tmn_code</code> và <code>hash_secret</code> thật trong <code>config/config.php</code>, hệ thống sẽ tự chuyển sang VNPay Sandbox thật.</div>
            <?php endif; ?>

            <div><button class="btn btn-primary">Lưu cấu hình</button></div>
        </form>
    </div>

    <div class="col-lg-5">
        <div class="card card-body text-center">
            <div class="fw-semibold mb-2">Xem trước mã VietQR (đơn mẫu 100.000đ)</div>
            <img src="<?= e(PaymentTransaction::vietQrUrl(['order_code' => 'DH_MAU_001', 'total' => 100000], $cfg)) ?>"
                 alt="Preview VietQR" class="img-fluid rounded border mx-auto" style="max-height:260px">
            <div class="small text-muted mt-2">
                <?= e($cfg['bank_name']) ?> · <?= e($cfg['bank_account_no']) ?><br>
                <?= e($cfg['bank_account_name']) ?>
            </div>
        </div>
    </div>
</div>
