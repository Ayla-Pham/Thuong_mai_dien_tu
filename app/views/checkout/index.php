<h1 class="h4 mb-3">Thanh toán</h1>
<form method="post" action="<?= url('/thanh-toan') ?>" class="row g-4" id="checkout-form">
    <?= csrf_field() ?>
    <input type="hidden" name="checkout_token" value="<?= e($checkoutToken) ?>">
    <div class="col-lg-7">
        <div class="card card-body mb-3">
            <h2 class="h6">Thông tin giao hàng</h2>
            <label class="form-label">Người nhận</label>
            <input name="receiver_name" class="form-control mb-2" required maxlength="100" value="<?= old('receiver_name', $user['full_name']) ?>">
            <label class="form-label">Số điện thoại</label>
            <input name="receiver_phone" class="form-control mb-2" required value="<?= old('receiver_phone', (string)$user['phone']) ?>">
            <?php
            // Phường/xã đang chọn (khi form bị trả về do lỗi) để chọn sẵn lại
            $selId   = (int)($selectedWard['id'] ?? 0);
            $selArea = $selectedWard['area'] ?? 'inner';   // mặc định nội thành TP.HCM
            ?>
            <div class="row g-2 mb-2">
                <div class="col-md-5">
                    <label class="form-label" for="ship-area">Khu vực</label>
                    <select id="ship-area" class="form-select">
                        <option value="inner" <?= $selArea === 'inner' ? 'selected' : '' ?>>Nội thành TP.HCM</option>
                        <option value="outer" <?= $selArea === 'outer' ? 'selected' : '' ?>>Ngoại thành TP.HCM</option>
                    </select>
                </div>
            </div>
            <label class="form-label" for="ship-search">Phường / xã <span class="text-danger">*</span></label>
            <!-- Ô tìm kiếm phường/xã: nhấn vào ô thì danh sách cuộn mới mở ra, chọn xong tự đóng -->
            <div class="position-relative mb-2" id="ward-box">
                <input type="hidden" name="ward_id" id="ship-ward" value="<?= $selId ?: '' ?>">
                <input id="ship-search" class="form-control" autocomplete="off" required
                       placeholder="Nhấn để chọn hoặc gõ tên phường/xã (không cần gõ dấu)..."
                       value="<?= $selectedWard ? e($selectedWard['name'] . ' (' . $selectedWard['district'] . ')') : '' ?>">
                <div id="ship-list" class="list-group shadow position-absolute w-100 overflow-auto d-none"
                     style="max-height:260px;z-index:1050" role="listbox">
                    <?php foreach ($wards as $w): ?>
                        <button type="button" class="list-group-item list-group-item-action py-2" role="option"
                                data-id="<?= (int)$w['id'] ?>" data-area="<?= e($w['area']) ?>" data-fee="<?= Shipping::feeFor($w, (int)$totals['subtotal']) ?>"
                                data-label="<?= e($w['name'] . ' (' . $w['district'] . ')') ?>"><?= e($w['name']) ?>
                            <small class="text-muted">(<?= e($w['district']) ?>)</small></button>
                    <?php endforeach; ?>
                    <div id="ship-empty" class="list-group-item text-muted small d-none">Không tìm thấy — thử đổi khu vực hoặc từ khóa.</div>
                </div>
            </div>
            <label class="form-label" for="ship-detail">Địa chỉ chi tiết <span class="text-danger">*</span></label>
            <input id="ship-detail" name="shipping_address" class="form-control mb-1" required minlength="5" maxlength="150"
                   placeholder="Số nhà, hẻm/ngõ, tên đường... (vd: 12/3 Nguyễn Chí Thanh)"
                   value="<?= old('shipping_address', (string)$user['address']) ?>">
            <div class="form-text mb-2">Phí giao hàng tính từ cửa hàng: <?= e($shipCfg['shop_address']) ?></div>
            <label class="form-label">Ghi chú (không bắt buộc)</label>
            <input name="note" class="form-control" maxlength="255" value="<?= old('note') ?>">
        </div>
        <div class="card card-body">
            <h2 class="h6">Phương thức thanh toán</h2>
            <div class="form-check"><input class="form-check-input" type="radio" name="payment_method" id="pm1" value="cod" checked>
                <label class="form-check-label" for="pm1">Thanh toán khi nhận hàng (COD)</label></div>
            <div class="form-check"><input class="form-check-input" type="radio" name="payment_method" id="pm2" value="bank_transfer">
                <label class="form-check-label" for="pm2">Chuyển khoản ngân hàng <span class="badge text-bg-success">VietQR tự động</span></label></div>
            <?php if (VnPay::enabled()): ?>
            <div class="form-check"><input class="form-check-input" type="radio" name="payment_method" id="pm3" value="vnpay">
                <label class="form-check-label" for="pm3">Thanh toán online qua VNPay (thẻ ATM / QR / thẻ quốc tế)
                    <span class="badge text-bg-info"><?= VnPay::isDemoMode() ? 'Demo nội bộ' : 'Sandbox' ?></span></label></div>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card card-body">
            <h2 class="h6">Đơn hàng của bạn</h2>
            <?php foreach ($items as $it): ?>
                <div class="d-flex justify-content-between small border-bottom py-1"><span><?= e($it['p']['name']) ?> × <?= $it['qty'] ?></span><span><?= money($it['line_total']) ?></span></div>
            <?php endforeach; ?>
            <dl class="row mt-3 mb-0">
                <dt class="col-6 fw-normal">Tạm tính</dt><dd class="col-6 text-end"><?= money($totals['subtotal']) ?></dd>
                <dt class="col-6 fw-normal">Giảm giá<?= $totals['coupon'] ? ' (' . e($totals['coupon']['code']) . ')' : '' ?></dt><dd class="col-6 text-end text-success">-<?= money($totals['discount']) ?></dd>
                <dt class="col-6 fw-normal">Phí vận chuyển</dt><dd class="col-6 text-end" id="sum-ship">
                    <?php if (!$totals['ship_known']): ?><span class="text-muted small">Chọn phường/xã</span>
                    <?php else: ?><?= $totals['shipping'] ? money($totals['shipping']) : 'Miễn phí' ?><?php endif; ?></dd>
                <dt class="col-6">Tổng cộng</dt><dd class="col-6 text-end fs-5 fw-bold text-danger" id="sum-total"><?= money($totals['total']) ?></dd>
            </dl>
            <?php if ((int)$shipCfg['free_ship_from'] > 0): ?>
                <small class="text-muted">Miễn phí ship cho đơn từ <?= money($shipCfg['free_ship_from']) ?>.</small>
            <?php endif; ?>
            <button class="btn btn-primary btn-lg mt-3" id="checkout-submit">Đặt hàng</button>
            <a href="<?= url('/gio-hang') ?>" class="btn btn-link btn-sm">← Quay lại giỏ hàng</a>
        </div>
    </div>
</form>
<script>
// ---- Chọn phường/xã: ô tìm kiếm (không cần gõ dấu) + danh sách chỉ mở khi nhấn vào ô ----
// Phí ship hiển thị ở đây chỉ để xem trước; khi đặt hàng server tự tính lại từ DB nên khách không sửa được số tiền.
(function () {
    const areaSel  = document.getElementById('ship-area');
    const search   = document.getElementById('ship-search');
    const hidden   = document.getElementById('ship-ward');     // lưu id phường/xã được gửi lên server
    const list     = document.getElementById('ship-list');
    const empty    = document.getElementById('ship-empty');
    const box      = document.getElementById('ward-box');
    const items    = Array.from(list.querySelectorAll('button'));
    const sumShip  = document.getElementById('sum-ship');
    const sumTotal = document.getElementById('sum-total');
    const base     = <?= (int)$totals['subtotal'] - (int)$totals['discount'] ?>;   // tiền hàng sau giảm giá
    const vnd = n => n.toLocaleString('vi-VN') + 'đ';
    // Bỏ dấu tiếng Việt + chữ thường để "hoa hung" tìm được "Phường Hòa Hưng"
    const norm = s => s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd');
    items.forEach(b => b.dataset.key = norm(b.dataset.label));
    let active = -1;                                            // dòng đang tô sáng khi dùng phím mũi tên

    const open  = () => list.classList.remove('d-none');
    const close = () => { list.classList.add('d-none'); setActive(-1); };
    const visible = () => items.filter(b => !b.classList.contains('d-none'));
    const selectedItem = () => items.find(b => b.dataset.id === hidden.value);

    function setActive(i) {
        const v = visible();
        v.forEach(b => b.classList.remove('active'));
        active = (i >= 0 && i < v.length) ? i : -1;
        if (active >= 0) { v[active].classList.add('active'); v[active].scrollIntoView({ block: 'nearest' }); }
    }

    // Lọc danh sách theo khu vực + từ khóa (q rỗng = hiện hết phường/xã của khu vực)
    function filter(q) {
        q = norm(q.trim());
        items.forEach(b => b.classList.toggle('d-none', !(b.dataset.area === areaSel.value && (q === '' || b.dataset.key.includes(q)))));
        empty.classList.toggle('d-none', visible().length > 0);
        setActive(-1);
    }

    function choose(b) {
        hidden.value = b.dataset.id;
        search.value = b.dataset.label;
        search.setCustomValidity('');
        close(); updateFee();
    }

    function updateFee() {
        const b = selectedItem();
        if (!b) {
            sumShip.innerHTML = '<span class="text-muted small">Chọn phường/xã</span>';
            sumTotal.textContent = vnd(base);
            return;
        }
        const fee = parseInt(b.dataset.fee, 10);   // phí đã được server tính sẵn (đã xét miễn phí ship)
        sumShip.textContent = fee ? vnd(fee) : 'Miễn phí';
        sumTotal.textContent = vnd(base + fee);
    }

    // Nhấn vào ô -> mở danh sách đầy đủ của khu vực (đang có lựa chọn thì bôi đen chữ để gõ đè)
    const openList = () => { filter(hidden.value ? '' : search.value); open(); };
    search.addEventListener('focus', () => { openList(); if (hidden.value) search.select(); });
    search.addEventListener('click', () => { if (list.classList.contains('d-none')) openList(); });
    // Gõ chữ -> bỏ lựa chọn cũ, lọc lại danh sách
    search.addEventListener('input', () => {
        hidden.value = ''; search.setCustomValidity('Vui lòng chọn một phường/xã trong danh sách.');
        filter(search.value); open(); updateFee();
    });
    search.addEventListener('keydown', e => {
        const v = visible();
        if (e.key === 'ArrowDown') { e.preventDefault(); open(); setActive(Math.min(active + 1, v.length - 1)); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); setActive(Math.max(active - 1, 0)); }
        else if (e.key === 'Enter') {                           // Enter chọn dòng đang sáng (hoặc kết quả đầu tiên), không gửi form
            if (!list.classList.contains('d-none')) { e.preventDefault(); const b = v[active >= 0 ? active : 0]; if (b) choose(b); }
        }
        else if (e.key === 'Escape' || e.key === 'Tab') close();
    });
    list.addEventListener('mousedown', e => e.preventDefault());   // giữ focus ở ô nhập để click dòng không bị đóng trước
    list.addEventListener('click', e => { const b = e.target.closest('button'); if (b) choose(b); });
    // Nhấn ra ngoài -> đóng; nếu đã chọn thì hiện lại đúng tên phường/xã đã chọn
    document.addEventListener('click', e => {
        if (box.contains(e.target)) return;
        close();
        const b = selectedItem(); if (b) search.value = b.dataset.label;
    });
    areaSel.addEventListener('change', () => {
        const b = selectedItem();
        if (b && b.dataset.area !== areaSel.value) { hidden.value = ''; search.value = ''; updateFee(); }
        filter('');
    });

    if (!hidden.value) search.setCustomValidity('Vui lòng chọn một phường/xã trong danh sách.');
    filter(''); updateFee();
})();

document.getElementById('checkout-form').addEventListener('submit', e => {
    const btn = document.getElementById('checkout-submit');
    if (btn.dataset.sent) { e.preventDefault(); return; }
    btn.dataset.sent = '1';
    btn.disabled = true;
    btn.textContent = 'Đang xử lý đơn hàng...';
});
</script>
