<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">↩ Yêu cầu trả hàng — Đơn <?= e($o['order_code']) ?></h1>
    <a href="<?= url('/don-hang/' . $o['order_code']) ?>" class="btn btn-sm btn-outline-secondary">← Chi tiết đơn</a>
</div>

<div class="alert alert-light border small">
    <strong>Chính sách trả hàng:</strong> Áp dụng trong vòng <strong><?= OrderReturn::RETURN_DAYS ?> ngày</strong> kể từ khi hoàn thành đơn.
    Nếu đơn có mã giảm giá, tiền hoàn được phân bổ theo tỷ lệ giá trị sản phẩm trả. Phí vận chuyển chỉ hoàn khi trả toàn bộ đơn do lỗi từ shop.
</div>

<form method="post" action="<?= url('/don-hang/' . $o['order_code'] . '/tra-hang') ?>" enctype="multipart/form-data" class="row g-4" id="return-form">
    <?= csrf_field() ?>
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header fw-semibold">1. Chọn sản phẩm và số lượng muốn trả</div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Sản phẩm</th><th class="text-end">Đơn giá</th><th class="text-center">Đã mua</th><th class="text-center" style="width:120px">SL trả</th></tr></thead>
                    <tbody>
                    <?php foreach ($o['items'] as $it): ?>
                        <tr>
                            <td>
                                <?= e($it['product_name']) ?>
                                <?php if ($it['returned_qty'] > 0): ?><br><small class="text-muted">Đã yêu cầu trả: <?= (int)$it['returned_qty'] ?></small><?php endif; ?>
                            </td>
                            <td class="text-end"><?= money($it['unit_price']) ?></td>
                            <td class="text-center"><?= (int)$it['quantity'] ?></td>
                            <td>
                                <?php if ($it['returnable_qty'] > 0): ?>
                                    <input type="number" name="qty[<?= (int)$it['id'] ?>]" min="0" max="<?= (int)$it['returnable_qty'] ?>"
                                           value="<?= (int)$it['returnable_qty'] ?>" class="form-control form-control-sm text-center ret-qty"
                                           data-price="<?= (int)$it['unit_price'] ?>" data-orig="<?= (int)$it['quantity'] ?>">
                                <?php else: ?>
                                    <span class="badge text-bg-secondary">Đã trả hết</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="card-footer d-flex justify-content-between align-items-center">
                <span class="small text-muted">Tiền hoàn dự kiến (server sẽ xác nhận chính xác):</span>
                <strong class="fs-5 text-danger" id="est-refund">—</strong>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card card-body">
            <h2 class="h6 mb-3">2. Lý do & Thông tin nhận tiền hoàn</h2>
            <label class="form-label">Lý do trả hàng *</label>
            <select name="reason" id="ret-reason" class="form-select mb-3" required>
                <option value="">— Chọn lý do —</option>
                <?php $oldReason = $_SESSION['old']['reason'] ?? ''; foreach (OrderReturn::REASONS as $k => $label): ?>
                    <option value="<?= e($k) ?>" <?= $oldReason === $k ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>

            <label class="form-label">Mô tả chi tiết</label>
            <textarea name="description" class="form-control mb-3" rows="3" maxlength="500" placeholder="Mô tả tình trạng sách/sản phẩm (không bắt buộc)"><?= old('description') ?></textarea>

            <label class="form-label">Ảnh minh chứng <small class="text-muted">(JPG/PNG/WEBP, tối đa 5MB, không bắt buộc)</small></label>
            <input type="file" name="evidence_image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="form-control mb-3">

            <label class="form-label">Thông tin tài khoản nhận tiền hoàn *</label>
            <input name="refund_bank_info" class="form-control mb-1" required maxlength="255"
                   placeholder="VD: Vietcombank - 0123456789 - NGUYEN VAN AN" value="<?= old('refund_bank_info') ?>">
            <div class="form-text mb-3">Shop sẽ chuyển khoản hoàn tiền về tài khoản này sau khi nhận hàng trả.</div>

            <button class="btn btn-primary w-100">Gửi yêu cầu trả hàng</button>
        </div>
    </div>
</form>

<script>
(() => {
    const subtotal = <?= (int)$o['subtotal'] ?>;
    const discount = <?= (int)$o['discount_amount'] ?>;
    const shipFee  = <?= (int)$o['shipping_fee'] ?>;
    const hasPrev  = <?= $hasPreviousReturn ? 'true' : 'false' ?>;
    const shopFault = new Set(<?= json_encode(OrderReturn::SHOP_FAULT) ?>);

    function calc() {
        let itemsVal = 0, fullOrder = !hasPrev;
        document.querySelectorAll('.ret-qty').forEach(inp => {
            const q = Math.max(0, Math.min(+inp.max, +inp.value || 0));
            itemsVal += q * (+inp.dataset.price);
            if (q !== +inp.dataset.orig) fullOrder = false;
        });
        if (itemsVal === 0) { document.getElementById('est-refund').textContent = '0đ'; return; }
        const discShare = subtotal > 0 ? Math.floor(discount * itemsVal / subtotal) : 0;
        const reason = document.getElementById('ret-reason').value;
        const ship = (fullOrder && shopFault.has(reason)) ? shipFee : 0;
        const est = Math.max(0, itemsVal - discShare) + ship;
        document.getElementById('est-refund').textContent = est.toLocaleString('vi-VN') + 'đ';
    }
    document.querySelectorAll('.ret-qty').forEach(el => el.addEventListener('input', calc));
    document.getElementById('ret-reason').addEventListener('change', calc);
    calc();
})();
</script>
