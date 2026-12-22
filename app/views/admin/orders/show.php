<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">Đơn <?= e($o['order_code']) ?> <span class="badge text-bg-<?= e(status_color($o['status'])) ?>"><?= e(status_label($o['status'])) ?></span></h1>
    <div>
        <?php if (auth_user()['role'] === 'admin'): ?>
            <a href="<?= url('/admin/nhat-ky?module=order&target_id=' . (int)$o['id']) ?>" class="btn btn-outline-secondary btn-sm me-1">📋 Nhật ký đơn</a>
        <?php endif; ?>
        <a href="<?= url('/admin/don-hang') ?>" class="btn btn-link btn-sm">← Danh sách</a>
    </div>
</div>
<div class="row g-4">
    <div class="col-lg-8">
        <table class="table table-sm align-middle bg-white">
            <thead><tr><th>Sản phẩm</th><th class="text-end">Đơn giá</th><th class="text-center">SL</th><th class="text-end">Thành tiền</th></tr></thead>
            <?php foreach ($o['items'] as $it): ?>
                <tr><td><?= e($it['product_name']) ?></td><td class="text-end"><?= money($it['unit_price']) ?></td>
                    <td class="text-center"><?= (int)$it['quantity'] ?></td><td class="text-end"><?= money($it['unit_price'] * $it['quantity']) ?></td></tr>
            <?php endforeach; ?>
            <tr><td colspan="3" class="text-end">Tạm tính</td><td class="text-end"><?= money($o['subtotal']) ?></td></tr>
            <tr><td colspan="3" class="text-end">Giảm giá</td><td class="text-end">-<?= money($o['discount_amount']) ?></td></tr>
            <tr><td colspan="3" class="text-end">Phí vận chuyển</td><td class="text-end"><?= money($o['shipping_fee']) ?></td></tr>
            <tr class="fw-bold"><td colspan="3" class="text-end">Tổng cộng</td><td class="text-end text-danger"><?= money($o['total']) ?></td></tr>
        </table>
        <?php if (!empty($returns)): ?>
        <div class="card mt-3">
            <div class="card-header fw-semibold">↩ Phiếu trả hàng liên quan</div>
            <div class="table-responsive"><table class="table table-sm mb-0 align-middle">
                <?php foreach ($returns as $ret): ?>
                    <tr>
                        <td><a href="<?= url('/admin/tra-hang/' . $ret['id']) ?>"><strong><?= e($ret['return_code']) ?></strong></a></td>
                        <td class="small"><?= e(OrderReturn::reasonLabel($ret['reason'])) ?></td>
                        <td class="text-end text-danger"><?= money($ret['refund_amount']) ?></td>
                        <td><span class="badge text-bg-<?= e(OrderReturn::statusColor($ret['status'])) ?>"><?= e(OrderReturn::statusLabel($ret['status'])) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </table></div>
        </div>
        <?php endif; ?>

        <?php if (!empty($transactions)): ?>
        <div class="card mt-3">
            <div class="card-header fw-semibold">💳 Nhật ký giao dịch thanh toán</div>
            <div class="table-responsive"><table class="table table-sm mb-0 align-middle small">
                <thead><tr><th>Kênh</th><th>Mã tham chiếu / Mã GD</th><th>Ngân hàng</th><th class="text-end">Số tiền</th><th>Trạng thái</th><th>Thời gian</th></tr></thead>
                <tbody>
                <?php foreach ($transactions as $tx): [$tLabel, $tColor] = PaymentTransaction::STATUSES[$tx['status']] ?? [$tx['status'], 'light']; ?>
                    <tr>
                        <td><?= e(PaymentTransaction::PROVIDERS[$tx['provider']] ?? $tx['provider']) ?></td>
                        <td>
                            <code><?= e($tx['txn_ref']) ?></code>
                            <?php if ($tx['gateway_txn_no']): ?><br><small class="text-muted">GD: <?= e($tx['gateway_txn_no']) ?></small><?php endif; ?>
                            <?php if ($tx['note']): ?><br><span class="text-muted"><?= e($tx['note']) ?></span><?php endif; ?>
                        </td>
                        <td><?= e($tx['bank_code'] ?: '—') ?></td>
                        <td class="text-end"><?= money($tx['amount']) ?></td>
                        <td><span class="badge text-bg-<?= e($tColor) ?>"><?= e($tLabel) ?></span></td>
                        <td class="text-muted"><?= date('d/m H:i', strtotime($tx['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        </div>
        <?php endif; ?>
    </div>
    <div class="col-lg-4">
        <div class="card card-body small mb-3">
            <strong>Khách hàng</strong><?= e($o['full_name']) ?> (<?= e($o['email']) ?>)
            <strong class="mt-2">Giao tới</strong><?= e($o['receiver_name']) ?> – <?= e($o['receiver_phone']) ?><br><?= e($o['shipping_address']) ?>
            <?php if ($o['note']): ?><em>Ghi chú: <?= e($o['note']) ?></em><?php endif; ?>
            <strong class="mt-2">Thanh toán</strong><?= e(payment_label($o['payment_method'])) ?> – <?= $o['payment_status'] === 'paid' ? 'Đã thu tiền' : 'Chưa thu tiền' ?>
            <?php if (!empty($o['payment_expires_at']) && $o['payment_status'] !== 'paid' && $o['status'] === 'pending'): ?>
                <div class="text-danger">Hạn thanh toán: <?= date('H:i d/m/Y', strtotime($o['payment_expires_at'])) ?></div>
            <?php endif; ?>
            <?php if (!empty($o['payment_proof_note']) || !empty($o['payment_proof'])): ?>
                <hr class="my-2">
                <strong>Biên lai khách gửi</strong>
                <?php if (!empty($o['payment_proof_note'])): ?><div><?= e($o['payment_proof_note']) ?></div><?php endif; ?>
                <?php if (!empty($o['payment_proof'])): ?>
                    <a href="<?= url('/don-hang/' . $o['order_code'] . '/bien-lai') ?>" target="_blank" class="mt-1 d-inline-block">
                        <img src="<?= url('/don-hang/' . $o['order_code'] . '/bien-lai') ?>" class="img-thumbnail" style="max-height:160px" alt="Biên lai CK">
                    </a>
                <?php endif; ?>
            <?php endif; ?>
        </div>


        <?php if (Order::FLOW[$o['status']]): ?>
        <form method="post" action="<?= url('/admin/don-hang/' . $o['id'] . '/trang-thai') ?>" class="card card-body mb-3">
            <?= csrf_field() ?>
            <label class="form-label small">Chuyển trạng thái</label>
            <select name="status" class="form-select form-select-sm mb-2">
                <?php foreach (Order::FLOW[$o['status']] as $next): ?><option value="<?= e($next) ?>"><?= e(status_label($next)) ?></option><?php endforeach; ?>
            </select>
            <button class="btn btn-primary btn-sm" onclick="return confirm('Xác nhận đổi trạng thái đơn hàng?')">Cập nhật</button>
            <small class="text-muted mt-2">Hủy đơn sẽ tự hoàn lại tồn kho.</small>
        </form>
        <?php endif; ?>

        <?php if ($o['status'] !== 'cancelled' && $o['payment_status'] !== 'paid'): ?>
        <form method="post" action="<?= url('/admin/don-hang/' . $o['id'] . '/thanh-toan') ?>" onsubmit="if (!confirm('Xác nhận đã thu tiền cho đơn hàng này? Thao tác không thể hoàn tác.')) return false; this.querySelector('button').disabled = true;">
            <?= csrf_field() ?>
            <button class="btn btn-sm btn-outline-success">✓ Đánh dấu đã thu tiền</button>
        </form>
        <?php endif; ?>
    </div>
</div>
