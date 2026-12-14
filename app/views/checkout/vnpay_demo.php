<div class="mx-auto" style="max-width:560px">
    <div class="card shadow-sm border-primary">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <strong>💳 Cổng thanh toán VNPay</strong>
            <span class="badge bg-warning text-dark">Chế độ Demo nội bộ</span>
        </div>
        <div class="card-body">
            <div class="alert alert-info small">
                Đây là trang mô phỏng cổng thanh toán VNPay chạy trực tiếp trên máy chủ (0đ, không cần key Sandbox).
                Kết quả sẽ được ký chữ ký <strong>HMAC-SHA512</strong> và trả về đúng luồng <code>/thanh-toan/vnpay-return</code> như thật.
            </div>
            <dl class="row small mb-3">
                <dt class="col-5 text-muted">Đơn hàng</dt><dd class="col-7 fw-semibold"><?= e($orderCode) ?></dd>
                <dt class="col-5 text-muted">Mã giao dịch (TxnRef)</dt><dd class="col-7"><code><?= e($txnRef) ?></code></dd>
                <dt class="col-5 text-muted">Số tiền thanh toán</dt><dd class="col-7 fs-5 fw-bold text-danger"><?= money($amountVnd) ?></dd>
            </dl>

            <form method="post" action="<?= url('/thanh-toan/vnpay-demo') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="txn_ref" value="<?= e($txnRef) ?>">
                <input type="hidden" name="vnp_amount" value="<?= (int)$vnpAmount ?>">

                <label class="form-label small fw-semibold">Chọn ngân hàng mô phỏng</label>
                <select name="bank_code" class="form-select form-select-sm mb-3">
                    <option value="NCB">NCB - Ngân hàng Quốc Dân (thẻ test)</option>
                    <option value="VCB">VCB - Vietcombank</option>
                    <option value="TCB">TCB - Techcombank</option>
                    <option value="MB">MB - Ngân hàng Quân Đội</option>
                </select>

                <div class="d-grid gap-2">
                    <button name="result" value="00" class="btn btn-success">✓ Giả lập Thanh toán thành công (Mã 00)</button>
                    <button name="result" value="51" class="btn btn-outline-danger">✕ Giả lập Tài khoản không đủ số dư (Mã 51)</button>
                    <button name="result" value="24" class="btn btn-outline-secondary">← Giả lập Khách hủy giao dịch (Mã 24)</button>
                </div>
            </form>
        </div>
    </div>
</div>
