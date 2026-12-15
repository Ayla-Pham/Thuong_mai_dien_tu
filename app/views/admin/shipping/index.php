<h1 class="h4 mb-3">🚚 Phí giao hàng</h1>

<div class="row g-3 mb-3">
    <!-- 1. Địa chỉ cửa hàng + ngưỡng miễn phí ship -->
    <div class="col-lg-6">
        <form method="post" action="<?= url('/admin/phi-van-chuyen/cua-hang') ?>" class="card card-body h-100">
            <?= csrf_field() ?>
            <h2 class="h6 text-primary mb-3">1. Địa chỉ cửa hàng &amp; miễn phí ship</h2>
            <label class="form-label small" for="shop-address">Địa chỉ cửa hàng (điểm xuất phát giao hàng) *</label>
            <textarea id="shop-address" name="shop_address" class="form-control mb-2" rows="2" required minlength="10" maxlength="255"><?= e($cfg['shop_address']) ?></textarea>
            <label class="form-label small" for="free-from">Miễn phí ship cho đơn từ (đ) — nhập 0 để tắt</label>
            <input id="free-from" name="free_ship_from" class="form-control mb-3" inputmode="numeric" required value="<?= (int)$cfg['free_ship_from'] ?>">
            <div><button class="btn btn-primary">Lưu thông tin cửa hàng</button></div>
        </form>
    </div>

    <!-- 2. Chỉnh phí hàng loạt theo vùng -->
    <div class="col-lg-6">
        <form method="post" action="<?= url('/admin/phi-van-chuyen/dong-loat') ?>" class="card card-body h-100"
              onsubmit="return confirm('Đặt cùng một mức phí cho TẤT CẢ phường/xã trong vùng đã chọn?')">
            <?= csrf_field() ?>
            <h2 class="h6 text-primary mb-3">2. Chỉnh phí hàng loạt theo vùng</h2>
            <label class="form-label small" for="bulk-zone">Vùng</label>
            <select id="bulk-zone" name="zone" class="form-select mb-2">
                <?php foreach (Shipping::ZONES as $z => $label): ?>
                    <option value="<?= $z ?>"><?= e($label) ?> — <?= (int)($zoneCounts[$z] ?? 0) ?> nơi</option>
                <?php endforeach; ?>
            </select>
            <label class="form-label small" for="bulk-fee">Phí ship mới (đ)</label>
            <input id="bulk-fee" name="fee" class="form-control mb-3" inputmode="numeric" required placeholder="vd: 25000">
            <div><button class="btn btn-outline-primary">Áp dụng cho cả vùng</button></div>
        </form>
    </div>
</div>

<!-- 3. Thêm phường/xã -->
<form method="post" action="<?= url('/admin/phi-van-chuyen/them') ?>" class="card card-body mb-3">
    <?= csrf_field() ?>
    <h2 class="h6 text-primary mb-3">3. Thêm phường/xã vào bảng phí</h2>
    <div class="row g-2 align-items-end">
        <div class="col-md-3"><label class="form-label small">Tên phường/xã *</label>
            <input name="name" class="form-control" required minlength="3" maxlength="100" placeholder="Phường ..."></div>
        <div class="col-md-3"><label class="form-label small">Quận/huyện cũ</label>
            <input name="district" class="form-control" maxlength="60"></div>
        <div class="col-md-3"><label class="form-label small">Vùng giá (vùng 5–6 = ngoại thành)</label>
            <select name="zone" class="form-select">
                <?php foreach (Shipping::ZONES as $z => $label): ?><option value="<?= $z ?>"><?= e($label) ?></option><?php endforeach; ?>
            </select></div>
        <div class="col-md-2"><label class="form-label small">Phí (đ) *</label>
            <input name="fee" class="form-control" inputmode="numeric" required></div>
        <div class="col-md-1 d-grid"><button class="btn btn-outline-primary">Thêm</button></div>
    </div>
</form>

<!-- 4. Bảng phí: sửa trực tiếp rồi bấm "Lưu bảng phí" -->
<form method="post" action="<?= url('/admin/phi-van-chuyen/bang-phi') ?>" class="card">
    <?= csrf_field() ?>
    <div class="card-header d-flex flex-wrap gap-2 align-items-center justify-content-between">
        <h2 class="h6 text-primary mb-0">4. Bảng phí theo phường/xã (<?= count($wards) ?> nơi)</h2>
        <div class="d-flex gap-2 align-items-center">
            <input id="ward-filter" type="search" class="form-control form-control-sm" placeholder="Tìm phường/xã..." style="width:220px">
            <!-- Nút lưu đặt TRƯỚC các nút xóa để phím Enter trong ô phí sẽ luôn là "Lưu" -->
            <button type="submit" class="btn btn-primary btn-sm text-nowrap">💾 Lưu bảng phí</button>
        </div>
    </div>
    <div class="table-responsive" style="max-height:70vh">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light sticky-top">
                <tr><th>Phường / xã</th><th>Quận/huyện cũ</th><th>Khu vực</th><th>Vùng</th>
                    <th style="width:150px">Phí ship (đ)</th><th class="text-center">Đang giao</th><th></th></tr>
            </thead>
            <tbody id="ward-rows">
            <?php foreach ($wards as $w): ?>
                <tr data-name="<?= e(mb_strtolower($w['name'] . ' ' . $w['district'])) ?>">
                    <td class="fw-semibold"><?= e($w['name']) ?></td>
                    <td class="text-muted small"><?= e($w['district']) ?></td>
                    <td><span class="badge text-bg-<?= $w['area'] === 'inner' ? 'primary' : 'secondary' ?>"><?= e(Shipping::AREAS[$w['area']]) ?></span></td>
                    <td class="small">Vùng <?= (int)$w['zone'] ?></td>
                    <td><input name="fee[<?= (int)$w['id'] ?>]" class="form-control form-control-sm" inputmode="numeric" required
                               value="<?= (int)$w['fee'] ?>"></td>
                    <td class="text-center"><input type="checkbox" class="form-check-input" name="active[<?= (int)$w['id'] ?>]" value="1"
                               <?= $w['is_active'] ? 'checked' : '' ?>></td>
                    <td class="text-end">
                        <button type="submit" formaction="<?= url('/admin/phi-van-chuyen/' . (int)$w['id'] . '/xoa') ?>" formnovalidate
                                class="btn btn-sm btn-outline-danger"
                                onclick="return confirm('Xóa phường/xã này khỏi bảng phí? (Có thể bỏ chọn Đang giao thay vì xóa)')">Xóa</button>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="card-footer small text-muted">
        Bỏ chọn "Đang giao" để khách không còn chọn được nơi đó ở trang thanh toán.
        Phí ship của đơn đã đặt được lưu cố định theo đơn nên không bị ảnh hưởng khi sửa bảng này.
    </div>
</form>

<script>
// Lọc nhanh bảng theo tên phường/xã (chỉ ẩn/hiện dòng ở trình duyệt)
document.getElementById('ward-filter').addEventListener('input', e => {
    const q = e.target.value.trim().toLowerCase();
    document.querySelectorAll('#ward-rows tr').forEach(tr => { tr.hidden = q !== '' && !tr.dataset.name.includes(q); });
});
// Nhấn Enter trong ô tìm kiếm không được gửi form
document.getElementById('ward-filter').addEventListener('keydown', e => { if (e.key === 'Enter') e.preventDefault(); });
</script>
