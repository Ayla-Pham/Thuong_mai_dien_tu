<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">
        Phiếu <?= e($r['return_code']) ?>
        <span class="badge text-bg-<?= e(OrderReturn::statusColor($r['status'])) ?>"><?= e(OrderReturn::statusLabel($r['status'])) ?></span>
    </h1>
    <a href="<?= url('/admin/tra-hang') ?>" class="btn btn-link btn-sm">← Danh sách</a>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header fw-semibold">Sản phẩm khách yêu cầu trả</div>
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Sản phẩm</th><th class="text-end">Đơn giá</th><th class="text-center">SL trả</th><th class="text-end">Thành tiền</th></tr></thead>
                <tbody>
                <?php foreach ($r['items'] as $it): ?>
                    <tr>
                        <td><?= e($it['product_name']) ?></td>
                        <td class="text-end"><?= money($it['unit_price']) ?></td>
                        <td class="text-center"><?= (int)$it['quantity'] ?></td>
                        <td class="text-end"><?= money($it['unit_price'] * $it['quantity']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr class="fw-bold table-light">
                    <td colspan="3" class="text-end">Số tiền hoàn (đã phân bổ giảm giá)</td>
                    <td class="text-end text-danger"><?= money($r['refund_amount']) ?></td>
                </tr>
                </tbody>
            </table>
        </div>

        <div class="card card-body small">
            <div><strong>Đơn hàng gốc:</strong> <a href="<?= url('/admin/don-hang/' . $r['order_id']) ?>"><?= e($r['order_code']) ?></a>
                (Tổng đơn: <?= money($r['order_total']) ?> · Giảm giá: <?= money($r['order_discount']) ?> · Ship: <?= money($r['order_shipping']) ?>)</div>
            <div class="mt-2"><strong>Lý do:</strong> <?= e(OrderReturn::reasonLabel($r['reason'])) ?></div>
            <?php if ($r['description']): ?><div class="mt-1"><strong>Mô tả của khách:</strong><br><?= nl2br(e($r['description'])) ?></div><?php endif; ?>
            <?php if ($r['evidence_image']): ?>
                <div class="mt-3">
                    <strong>Ảnh minh chứng:</strong><br>
                    <a href="<?= url('/tra-hang/' . $r['return_code'] . '/anh') ?>" target="_blank">
                        <img src="<?= url('/tra-hang/' . $r['return_code'] . '/anh') ?>" class="img-thumbnail mt-1" style="max-height:260px" alt="Ảnh minh chứng">
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card card-body small mb-3">
            <strong>Khách hàng</strong>
            <?= e($r['full_name']) ?> (<?= e($r['email']) ?>)<?= $r['phone'] ? ' – ' . e($r['phone']) : '' ?>
            <hr class="my-2">
            <strong>Tài khoản nhận tiền hoàn</strong>
            <div><?= e($r['refund_bank_info']) ?></div>
            <?php if ($r['status'] === 'refunded'): ?>
                <hr class="my-2">
                <div><strong>Phương thức hoàn:</strong> <?= e(OrderReturn::REFUND_METHODS[$r['refund_method']] ?? $r['refund_method']) ?></div>
                <?php if ($r['refund_ref']): ?><div><strong>Mã giao dịch hoàn:</strong> <?= e($r['refund_ref']) ?></div><?php endif; ?>
                <div><strong>Nhập lại kho:</strong> <?= $r['restock'] ? '<span class="text-success">Có</span>' : '<span class="text-muted">Không</span>' ?></div>
            <?php endif; ?>
            <?php if ($r['admin_note']): ?>
                <hr class="my-2">
                <strong>Ghi chú quản trị:</strong> <?= e($r['admin_note']) ?>
            <?php endif; ?>
        </div>

        <?php if ($r['status'] === 'pending'): ?>
            <form method="post" action="<?= url('/admin/tra-hang/' . $r['id'] . '/duyet') ?>" class="card card-body mb-3">
                <?= csrf_field() ?>
                <h2 class="h6 text-success">Duyệt yêu cầu trả hàng</h2>
                <input name="admin_note" class="form-control form-control-sm mb-2" maxlength="255" placeholder="Hướng dẫn gửi hàng về (không bắt buộc)">
                <button class="btn btn-success btn-sm" onclick="return confirm('Duyệt yêu cầu trả hàng này?')">✓ Duyệt phiếu</button>
            </form>

            <form method="post" action="<?= url('/admin/tra-hang/' . $r['id'] . '/tu-choi') ?>" class="card card-body border-danger">
                <?= csrf_field() ?>
                <h2 class="h6 text-danger">Từ chối yêu cầu</h2>
                <input name="admin_note" class="form-control form-control-sm mb-2" maxlength="255" required placeholder="Nhập lý do từ chối *">
                <button class="btn btn-outline-danger btn-sm" onclick="return confirm('Từ chối phiếu trả hàng này?')">✕ Từ chối</button>
            </form>
        <?php elseif ($r['status'] === 'approved'): ?>
            <form method="post" action="<?= url('/admin/tra-hang/' . $r['id'] . '/hoan-tien') ?>" class="card card-body border-primary">
                <?= csrf_field() ?>
                <h2 class="h6 text-primary">Xác nhận đã nhận hàng &amp; hoàn tiền</h2>
                <p class="small text-muted mb-2">Số tiền cần hoàn: <strong class="text-danger"><?= money($r['refund_amount']) ?></strong></p>

                <label class="form-label small">Phương thức hoàn tiền</label>
                <select name="refund_method" class="form-select form-select-sm mb-2">
                    <?php foreach (OrderReturn::REFUND_METHODS as $k => $label): ?>
                        <option value="<?= e($k) ?>" <?= $r['refund_method'] === $k ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>

                <label class="form-label small">Mã giao dịch hoàn tiền (nếu có)</label>
                <input name="refund_ref" class="form-control form-control-sm mb-2" maxlength="100" placeholder="VD: FT26347123456">

                <label class="form-label small">Ghi chú thêm</label>
                <input name="admin_note" class="form-control form-control-sm mb-2" maxlength="255" value="<?= e($r['admin_note'] ?? '') ?>">

                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="restock" id="chk-restock" value="1" <?= $r['reason'] !== 'damaged' ? 'checked' : '' ?>>
                    <label class="form-check-label small" for="chk-restock">Hàng còn nguyên vẹn — nhập lại tồn kho</label>
                </div>

                <button class="btn btn-primary btn-sm" onclick="return confirm('Xác nhận đã hoàn tiền <?= money($r['refund_amount']) ?>? Hệ thống sẽ cập nhật tồn kho, thu hồi điểm thưởng và trừ doanh thu.')">
                    💰 Xác nhận đã hoàn tiền
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>
