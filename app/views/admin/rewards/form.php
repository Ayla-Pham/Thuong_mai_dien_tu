<?php
$v = fn(string $k, $def = '') => old($k, (string)($r[$k] ?? $def));
$type = $_SESSION['old']['discount_type'] ?? $r['discount_type'] ?? 'fixed';
?>
<h1 class="h4 mb-3"><?= e($title) ?></h1>
<form method="post" action="<?= $r ? url('/admin/goi-doi-diem/' . $r['id']) : url('/admin/goi-doi-diem') ?>" class="row g-3 bg-white p-3 rounded border" style="max-width:900px" id="reward-form">
    <?= csrf_field() ?>
    <div class="col-12"><h2 class="h6 text-primary mb-0">Ưu đãi của mã cá nhân sẽ phát cho khách</h2></div>
    <div class="col-md-6"><label class="form-label">Tên gói *</label><input name="title" class="form-control" required maxlength="100" value="<?= $v('title') ?>" placeholder="VD: Voucher 15.000đ"></div>
    <div class="col-md-3"><label class="form-label">Loại giảm</label>
        <select name="discount_type" class="form-select" id="f-type">
            <option value="fixed" <?= $type === 'fixed' ? 'selected' : '' ?>>Số tiền cố định</option>
            <option value="percent" <?= $type === 'percent' ? 'selected' : '' ?>>Theo %</option>
        </select></div>
    <div class="col-md-3"><label class="form-label">Giá trị giảm * <small class="text-muted">(đ hoặc %)</small></label><input type="number" min="1" name="discount_value" id="f-value" class="form-control" required value="<?= $v('discount_value') ?>"></div>
    <div class="col-md-4"><label class="form-label">Giảm tối đa (đ) <small class="text-muted">chỉ loại %</small></label><input type="number" min="1" name="max_discount" id="f-max" class="form-control" value="<?= $v('max_discount') ?>"></div>
    <div class="col-md-4"><label class="form-label">Đơn tối thiểu (đ)</label><input type="number" min="0" name="min_order" id="f-min" class="form-control" value="<?= $v('min_order', '0') ?>"></div>
    <div class="col-md-4"><label class="form-label">Hiệu lực mã sau khi đổi (ngày) *</label><input type="number" min="1" max="365" name="valid_days" class="form-control" required value="<?= $v('valid_days', '30') ?>"></div>

    <div class="col-12 mt-4"><h2 class="h6 text-primary mb-0">Điều kiện đổi gói</h2></div>
    <div class="col-md-4"><label class="form-label">Số điểm cần đổi</label>
        <input type="number" min="1" name="points_cost" id="f-points" class="form-control" value="<?= $v('points_cost') ?>" placeholder="Bỏ trống = dùng gợi ý">
        <div class="form-text" id="f-hint"></div></div>
    <div class="col-md-4"><label class="form-label">Tổng số suất</label>
        <input type="number" min="1" name="total_limit" class="form-control" placeholder="Không giới hạn" value="<?= $v('total_limit') ?>">
        <?php if ($r): ?><div class="form-text">Đã phát <?= (int)$r['redeemed_count'] ?> suất.</div><?php endif; ?></div>
    <div class="col-md-4"><label class="form-label">Giới hạn mỗi khách (lần)</label>
        <input type="number" min="1" name="per_user_limit" class="form-control" placeholder="Không giới hạn" value="<?= $v('per_user_limit') ?>">
        <div class="form-text">Nên đặt 1–2 cho gói ưu đãi sâu / số lượng có hạn.</div></div>
    <div class="col-md-4"><label class="form-label">Mở đổi từ ngày</label><input type="date" name="start_date" class="form-control" value="<?= $v('start_date') ?>"></div>
    <div class="col-md-4"><label class="form-label">Đến ngày</label><input type="date" name="end_date" class="form-control" value="<?= $v('end_date') ?>"></div>
    <div class="col-md-4 d-flex align-items-end"><div class="form-check">
        <input class="form-check-input" type="checkbox" name="is_active" id="act" value="1" <?= (!$r && !isset($_SESSION['old'])) || ($_SESSION['old']['is_active'] ?? $r['is_active'] ?? 0) ? 'checked' : '' ?>>
        <label class="form-check-label" for="act">Đang bật</label></div></div>
    <div class="col-12"><button class="btn btn-primary">Lưu</button> <a href="<?= url('/admin/goi-doi-diem') ?>" class="btn btn-link">Hủy</a></div>
</form>
<script>
// Gợi ý số điểm: giảm cố định 1 điểm ≈ <?= LoyaltyReward::VND_PER_POINT_FIXED ?>đ; giảm % 1 điểm ≈ <?= LoyaltyReward::VND_PER_POINT_PERCENT ?>đ theo trần giảm
// (công thức giống LoyaltyReward::suggestPoints ở server)
(() => {
    const $ = id => document.getElementById(id);
    const PER_FIXED = <?= LoyaltyReward::VND_PER_POINT_FIXED ?>, PER_PERCENT = <?= LoyaltyReward::VND_PER_POINT_PERCENT ?>;
    function suggest() {
        const type = $('f-type').value, val = +$('f-value').value || 0, max = +$('f-max').value || 0, min = +$('f-min').value || 0;
        $('f-max').disabled = type === 'fixed';
        if (val <= 0) { $('f-hint').textContent = ''; return; }
        const pts = type === 'fixed' ? Math.ceil(val / PER_FIXED) : Math.max(1, Math.ceil((max || Math.floor(min * val / 100)) / PER_PERCENT));
        $('f-hint').innerHTML = `Gợi ý: <a href="#" id="f-use">${pts.toLocaleString('vi-VN')} điểm</a>`;
        $('f-use').onclick = e => { e.preventDefault(); $('f-points').value = pts; };
    }
    ['f-type', 'f-value', 'f-max', 'f-min'].forEach(id => $(id).addEventListener('input', suggest));
    suggest();
})();
</script>
