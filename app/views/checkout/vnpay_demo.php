<?php
$step = (int)($demo['step'] ?? 1);
$remainingSec = max(0, (int)($demo['expiresAt'] - time()));
$maskedCard = $demo['cardNo'] ? substr($demo['cardNo'], 0, 4) . ' **** **** ' . substr($demo['cardNo'], -4) : '';
?>
<div class="mx-auto" style="max-width:860px">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <span class="badge bg-primary fs-6">VNPAY</span>
            <span class="badge bg-warning text-dark ms-1">Sandbox nội bộ</span>
            <span class="small text-muted ms-2">Môi trường thanh toán giả lập (không trừ tiền thật)</span>
        </div>
        <div class="small">Giao dịch hết hạn sau: <strong class="text-danger" id="demo-timer">--:--</strong></div>
    </div>

    <!-- Thanh tiến độ 2 bước -->
    <div class="d-flex gap-2 mb-3 small">
        <div class="flex-fill text-center p-2 rounded border <?= $step === 1 ? 'bg-primary text-white fw-semibold' : 'bg-success-subtle text-success' ?>">
            <?= $step > 1 ? '✓ ' : '1. ' ?>Nhập thông tin thẻ / tài khoản
        </div>
        <div class="flex-fill text-center p-2 rounded border <?= $step === 2 ? 'bg-primary text-white fw-semibold' : 'bg-light text-muted' ?>">
            2. Xác thực mã OTP
        </div>
    </div>

    <div class="row g-4">
        <!-- Cột trái: Thông tin đơn hàng -->
        <div class="col-md-5">
            <div class="card card-body bg-light h-100 small">
                <h2 class="h6 border-bottom pb-2">Thông tin đơn hàng</h2>
                <div class="mb-2"><span class="text-muted">Nhà cung cấp:</span><br><strong>BookStore - Sách &amp; VPP</strong></div>
                <div class="mb-2"><span class="text-muted">Mã đơn hàng:</span><br><strong><?= e($demo['orderCode']) ?></strong></div>
                <div class="mb-2"><span class="text-muted">Mã tham chiếu (TxnRef):</span><br><code><?= e($demo['txnRef']) ?></code></div>
                <div class="mb-3"><span class="text-muted">Số tiền thanh toán:</span><br><span class="fs-4 fw-bold text-primary"><?= money($demo['amountVnd']) ?></span></div>
                <div class="mt-auto text-muted border-top pt-2">
                    🔒 Giao dịch được bảo vệ bằng chữ ký điện tử <strong>HMAC-SHA512</strong> chuẩn VNPay 2.1.0.
                </div>
            </div>
        </div>

        <!-- Cột phải: Form nhập thẻ hoặc OTP -->
        <div class="col-md-7">
            <div class="card card-body">
                <?php if ($step === 1): ?>
                    <h2 class="h6 mb-3">Thanh toán qua Thẻ nội địa / Tài khoản ngân hàng</h2>
                    <form method="post" action="<?= url('/thanh-toan/vnpay-demo') ?>" id="card-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="verify_card">

                        <label class="form-label small">Ngân hàng *</label>
                        <select name="bank_code" id="sb-bank" class="form-select mb-2" required>
                            <?php $ob = $_SESSION['old']['bank_code'] ?? 'NCB'; ?>
                            <option value="NCB" <?= $ob === 'NCB' ? 'selected' : '' ?>>NCB - Ngân hàng Quốc Dân</option>
                            <option value="VCB" <?= $ob === 'VCB' ? 'selected' : '' ?>>VCB - Vietcombank</option>
                        </select>

                        <label class="form-label small">Số thẻ / Số tài khoản *</label>
                        <input name="card_no" id="sb-card" class="form-control mb-2" required maxlength="25"
                               placeholder="VD: 9704198526191432198" value="<?= old('card_no') ?>">

                        <label class="form-label small">Tên chủ thẻ (in hoa, không dấu) *</label>
                        <input name="card_holder" id="sb-holder" class="form-control mb-2 text-uppercase" required maxlength="60"
                               placeholder="VD: NGUYEN VAN A" value="<?= old('card_holder') ?>">

                        <label class="form-label small">Ngày phát hành (MM/YY) *</label>
                        <input name="card_issued" id="sb-issued" class="form-control mb-3" required maxlength="5"
                               placeholder="VD: 07/15" value="<?= old('card_issued') ?>">

                        <div class="d-flex gap-2">
                            <button class="btn btn-primary flex-grow-1">Tiếp tục →</button>
                            <button type="submit" name="action" value="cancel" formnovalidate class="btn btn-outline-secondary"
                                    onclick="return confirm('Hủy giao dịch thanh toán này?')">Hủy thanh toán</button>
                        </div>
                    </form>
                <?php else: ?>
                    <h2 class="h6 mb-2">Xác thực giao dịch bằng mã OTP</h2>
                    <p class="small text-muted mb-3">
                        Ngân hàng <strong><?= e($card['bank'] ?? '') ?></strong> đã gửi mã xác thực OTP cho thẻ
                        <code><?= e($maskedCard) ?></code> (<?= e($card['holder'] ?? '') ?>).
                    </p>
                    <div class="alert alert-info small py-2 mb-3 d-flex justify-content-between align-items-center">
                        <span>Mã OTP ảo (Sandbox): <strong class="fs-6"><?= e($card['otp'] ?? '123456') ?></strong></span>
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="document.getElementById('sb-otp').value='<?= e($card['otp'] ?? '123456') ?>'">Điền OTP</button>
                    </div>
                    <form method="post" action="<?= url('/thanh-toan/vnpay-demo') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="verify_otp">

                        <label class="form-label small">Nhập mã OTP (6 chữ số) *</label>
                        <input name="otp" id="sb-otp" class="form-control form-control-lg text-center fw-bold mb-3"
                               required maxlength="6" inputmode="numeric" placeholder="● ● ● ● ● ●" autofocus>

                        <div class="d-flex gap-2">
                            <button class="btn btn-success flex-grow-1">✓ Xác nhận thanh toán</button>
                            <button type="submit" name="action" value="back" formnovalidate class="btn btn-outline-secondary">← Đổi thẻ</button>
                            <button type="submit" name="action" value="cancel" formnovalidate class="btn btn-outline-danger"
                                    onclick="return confirm('Hủy giao dịch thanh toán này?')">Hủy</button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if ($step === 1): ?>
    <!-- Bảng thẻ test Sandbox để người dùng gõ tay hoặc bấm điền nhanh -->
    <div class="card mt-4 border-info">
        <div class="card-header bg-info-subtle small fw-semibold">🧪 Danh sách tài khoản / thẻ test Sandbox (OTP mặc định: <code>123456</code>)</div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0 small">
                <thead><tr><th>Kịch bản</th><th>Ngân hàng</th><th>Số thẻ</th><th>Chủ thẻ</th><th>Ngày PH</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($testCards as $no => $c): ?>
                    <tr>
                        <td><?= e($c['label']) ?></td>
                        <td><span class="badge text-bg-light border"><?= e($c['bank']) ?></span></td>
                        <td><code><?= e($no) ?></code></td>
                        <td><?= e($c['holder']) ?></td>
                        <td><?= e($c['issued']) ?></td>
                        <td class="text-end">
                            <button type="button" class="btn btn-sm btn-outline-primary fill-card"
                                    data-bank="<?= e($c['bank']) ?>" data-no="<?= e($no) ?>"
                                    data-holder="<?= e($c['holder']) ?>" data-issued="<?= e($c['issued']) ?>">Điền nhanh</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
(() => {
    // Đếm ngược 15 phút phiên giao dịch
    let left = <?= $remainingSec ?>;
    const el = document.getElementById('demo-timer');
    function tick() {
        const m = String(Math.floor(left / 60)).padStart(2, '0');
        const s = String(left % 60).padStart(2, '0');
        el.textContent = m + ':' + s;
        if (left > 0) { left--; setTimeout(tick, 1000); }
    }
    tick();

    // Nút điền nhanh thông tin thẻ test
    document.querySelectorAll('.fill-card').forEach(btn => btn.addEventListener('click', () => {
        document.getElementById('sb-bank').value   = btn.dataset.bank;
        document.getElementById('sb-card').value   = btn.dataset.no;
        document.getElementById('sb-holder').value = btn.dataset.holder;
        document.getElementById('sb-issued').value = btn.dataset.issued;
    }));
})();
</script>
