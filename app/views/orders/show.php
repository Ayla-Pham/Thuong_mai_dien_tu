<?php
// Thanh tiến trình theo dõi trạng thái đơn
$steps = ['pending' => 'Chờ xác nhận', 'confirmed' => 'Đã xác nhận', 'shipping' => 'Đang giao', 'completed' => 'Hoàn thành'];
$idx = array_search($o['status'], array_keys($steps), true);
?>
<h1 class="h4 mb-1">Đơn hàng <?= e($o['order_code']) ?></h1>
<p class="text-muted small">Đặt lúc <?= e(date('d/m/Y H:i', strtotime($o['created_at']))) ?></p>

<?php if ($o['status'] === 'cancelled'): ?>
    <div class="alert alert-secondary">Đơn hàng đã bị hủy.</div>
<?php else: ?>
    <div class="d-flex text-center mb-4">
        <?php $i = 0; foreach ($steps as $k => $label): ?>
            <div class="flex-fill"><span class="badge rounded-pill text-bg-<?= $i <= $idx ? 'success' : 'light border' ?> px-3 py-2"><?= e($label) ?></span></div>
        <?php $i++; endforeach; ?>
    </div>
<?php endif; ?>

<?php if ($o['payment_method'] === 'bank_transfer' && $o['payment_status'] !== 'paid' && $o['status'] === 'pending'): ?>
    <div class="card border-warning mb-4">
        <div class="card-header bg-warning-subtle fw-semibold d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span>🏦 Thanh toán chuyển khoản VietQR</span>
            <?php if (!empty($o['payment_expires_at'])): ?>
                <small class="text-danger">Hạn thanh toán: <?= date('H:i d/m/Y', strtotime($o['payment_expires_at'])) ?></small>
            <?php endif; ?>
        </div>
        <div class="card-body row g-3 align-items-center">
            <div class="col-md-4 text-center">
                <img src="<?= e(PaymentTransaction::vietQrUrl($o, $bankCfg)) ?>" alt="Mã VietQR chuyển khoản" class="img-fluid rounded border" style="max-height:230px">
                <div class="small text-muted mt-1">Quét bằng app ngân hàng bất kỳ</div>
            </div>
            <div class="col-md-8 small">
                <div>Ngân hàng: <strong><?= e($bankCfg['bank_name']) ?> (<?= e($bankCfg['bank_code']) ?>)</strong></div>
                <div>Số tài khoản: <strong><?= e($bankCfg['bank_account_no']) ?></strong> · Chủ TK: <strong><?= e($bankCfg['bank_account_name']) ?></strong></div>
                <div>Số tiền: <strong class="text-danger fs-6"><?= money($o['total']) ?></strong> · Nội dung: <code class="fs-6"><?= e($o['order_code']) ?></code></div>
                <hr class="my-2">
                <?php if (!empty($o['payment_proof_note']) || !empty($o['payment_proof'])): ?>
                    <div class="alert alert-info py-2 mb-2">
                        ✓ Bạn đã báo chuyển khoản: <em><?= e($o['payment_proof_note'] ?: 'Đã gửi biên lai') ?></em>. Shop đang đối soát.
                        <?php if (!empty($o['payment_proof'])): ?>
                            <a href="<?= url('/don-hang/' . $o['order_code'] . '/bien-lai') ?>" target="_blank" class="ms-2">📷 Xem biên lai</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                <form method="post" action="<?= url('/don-hang/' . $o['order_code'] . '/bien-lai') ?>" enctype="multipart/form-data" class="row g-2 align-items-end">
                    <?= csrf_field() ?>
                    <div class="col-sm-6">
                        <label class="form-label mb-1">Ảnh biên lai (không bắt buộc)</label>
                        <input type="file" name="payment_proof" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="form-control form-control-sm">
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label mb-1">Ghi chú / Mã giao dịch</label>
                        <input name="payment_proof_note" class="form-control form-control-sm" maxlength="255" placeholder="VD: Đã CK lúc 16:45">
                    </div>
                    <div class="col-12">
                        <button class="btn btn-success btn-sm">✓ Tôi đã chuyển khoản</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-8">
        <table class="table align-middle">
            <thead><tr><th>Sản phẩm</th><th class="text-end">Đơn giá</th><th class="text-center">SL</th><th class="text-end">Thành tiền</th></tr></thead>
            <tbody>
            <?php foreach ($o['items'] as $it): ?>
                <tr>
                    <td><a href="<?= url('/san-pham/' . $it['slug']) ?>" class="text-decoration-none"><?= e($it['product_name']) ?></a></td>
                    <td class="text-end"><?= money($it['unit_price']) ?></td>
                    <td class="text-center"><?= (int)$it['quantity'] ?></td>
                    <td class="text-end"><?= money($it['unit_price'] * $it['quantity']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <dl class="row justify-content-end">
            <dt class="col-6 col-md-4 fw-normal">Tạm tính</dt><dd class="col-6 col-md-3 text-end"><?= money($o['subtotal']) ?></dd>
            <dt class="col-6 col-md-4 fw-normal">Giảm giá</dt><dd class="col-6 col-md-3 text-end">-<?= money($o['discount_amount']) ?></dd>
            <dt class="col-6 col-md-4 fw-normal">Phí vận chuyển</dt><dd class="col-6 col-md-3 text-end"><?= money($o['shipping_fee']) ?></dd>
            <dt class="col-6 col-md-4">Tổng cộng</dt><dd class="col-6 col-md-3 text-end fw-bold text-danger"><?= money($o['total']) ?></dd>
        </dl>
    </div>
    <div class="col-lg-4">
        <div class="card card-body small">
            <strong>Giao tới</strong>
            <?= e($o['receiver_name']) ?> – <?= e($o['receiver_phone']) ?><br><?= e($o['shipping_address']) ?>
            <?php if ($o['note']): ?><em class="text-muted">Ghi chú: <?= e($o['note']) ?></em><?php endif; ?>
            <hr class="my-2">
            <strong>Thanh toán</strong>
            <?= e(payment_label($o['payment_method'])) ?> – <?= ['paid' => 'Đã thanh toán', 'failed' => 'Thanh toán thất bại'][$o['payment_status']] ?? 'Chưa thanh toán' ?>
            <hr class="my-2">
            <strong>Trạng thái</strong> <span class="badge text-bg-<?= e(status_color($o['status'])) ?>"><?= e(status_label($o['status'])) ?></span>
        </div>
        <?php if ($o['payment_method'] === 'vnpay' && $o['payment_status'] !== 'paid' && $o['status'] === 'pending' && VnPay::enabled()): ?>
            <form method="post" action="<?= url('/don-hang/' . $o['order_code'] . '/thanh-toan-lai') ?>" class="mt-3">
                <?= csrf_field() ?>
                <button class="btn btn-primary btn-sm">💳 Thanh toán lại với VNPay <?= VnPay::isDemoMode() ? '(Demo)' : '' ?></button>
                <?php if (!empty($o['payment_expires_at'])): ?>
                    <div class="small text-danger mt-1">Hạn thanh toán: <?= date('H:i d/m/Y', strtotime($o['payment_expires_at'])) ?></div>
                <?php endif; ?>
            </form>
        <?php endif; ?>
        <?php if ($o['status'] === 'pending' && $o['payment_status'] !== 'paid'): ?>
            <form method="post" action="<?= url('/don-hang/' . $o['order_code'] . '/doi-thanh-toan') ?>" class="card card-body mt-3 p-2 small">
                <?= csrf_field() ?>
                <label class="form-label mb-1 fw-semibold">Đổi phương thức thanh toán</label>
                <div class="input-group input-group-sm">
                    <select name="payment_method" class="form-select">
                        <?php foreach (['cod' => 'COD', 'bank_transfer' => 'Chuyển khoản VietQR'] + (VnPay::enabled() ? ['vnpay' => 'VNPay'] : []) as $mk => $ml): ?>
                            <option value="<?= e($mk) ?>" <?= $o['payment_method'] === $mk ? 'selected' : '' ?>><?= e($ml) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-outline-primary">Đổi</button>
                </div>
            </form>
        <?php endif; ?>
        <?php if ($o['status'] === 'pending'): ?>
            <form method="post" action="<?= url('/don-hang/' . $o['order_code'] . '/huy') ?>" class="mt-3" onsubmit="return confirm('Bạn chắc chắn muốn hủy đơn này?')">
                <?= csrf_field() ?><button class="btn btn-outline-danger btn-sm">Hủy đơn hàng</button>
            </form>
        <?php endif; ?>
        <?php if (!empty($canReturn)): ?>
            <div class="mt-3">
                <a href="<?= url('/don-hang/' . $o['order_code'] . '/tra-hang') ?>" class="btn btn-outline-warning btn-sm">↩ Yêu cầu trả hàng / hoàn tiền</a>
            </div>
        <?php endif; ?>
        <a href="<?= url('/don-hang') ?>" class="btn btn-link btn-sm mt-2">← Tất cả đơn hàng</a>
    </div>
</div>

<?php if (!empty($returns)): ?>
<h2 class="h5 mt-4 mb-3">↩ Yêu cầu trả hàng của đơn này</h2>
<div class="row g-3">
    <?php foreach ($returns as $ret): ?>
        <div class="col-md-6">
            <div class="card card-body small h-100">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <strong><?= e($ret['return_code']) ?></strong>
                    <span class="badge text-bg-<?= e(OrderReturn::statusColor($ret['status'])) ?>"><?= e(OrderReturn::statusLabel($ret['status'])) ?></span>
                </div>
                <div>Lý do: <strong><?= e(OrderReturn::reasonLabel($ret['reason'])) ?></strong></div>
                <?php if ($ret['description']): ?><div class="text-muted"><?= nl2br(e($ret['description'])) ?></div><?php endif; ?>
                <ul class="my-2 ps-3">
                    <?php foreach ($ret['items'] as $ri): ?>
                        <li><?= e($ri['product_name']) ?> × <?= (int)$ri['quantity'] ?> (<?= money($ri['unit_price'] * $ri['quantity']) ?>)</li>
                    <?php endforeach; ?>
                </ul>
                <div>Số tiền hoàn: <strong class="text-danger"><?= money($ret['refund_amount']) ?></strong></div>
                <div class="text-muted">TK nhận hoàn: <?= e($ret['refund_bank_info']) ?></div>
                <?php if ($ret['refund_ref']): ?><div class="text-success">Mã GD hoàn: <?= e($ret['refund_ref']) ?></div><?php endif; ?>
                <?php if ($ret['admin_note']): ?><div class="alert alert-light border py-1 px-2 mt-2 mb-0">Phản hồi từ shop: <?= e($ret['admin_note']) ?></div><?php endif; ?>
                <div class="mt-2 d-flex gap-2 align-items-center">
                    <?php if ($ret['evidence_image']): ?>
                        <a href="<?= url('/tra-hang/' . $ret['return_code'] . '/anh') ?>" target="_blank" class="btn btn-outline-secondary btn-sm">📷 Xem ảnh minh chứng</a>
                    <?php endif; ?>
                    <?php if ($ret['status'] === 'pending'): ?>
                        <form method="post" action="<?= url('/tra-hang/' . $ret['return_code'] . '/huy') ?>" onsubmit="return confirm('Hủy yêu cầu trả hàng này?')">
                            <?= csrf_field() ?><button class="btn btn-outline-danger btn-sm">Hủy yêu cầu</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
