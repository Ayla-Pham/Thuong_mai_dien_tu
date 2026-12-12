<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">Gói đổi điểm</h1>
    <a href="<?= url('/admin/goi-doi-diem/them') ?>" class="btn btn-primary btn-sm">+ Thêm gói</a>
</div>
<p class="small text-muted">Mỗi gói là <strong>mẫu</strong>: khách đổi thành công sẽ nhận một mã cá nhân dùng 1 lần (xem ở mục Mã giảm giá).
    Sửa hoặc tắt gói không ảnh hưởng tới các mã đã phát.</p>
<div class="table-responsive"><table class="table table-sm table-hover align-middle bg-white">
    <thead><tr><th>Tên gói</th><th>Ưu đãi</th><th class="text-end">Điểm</th><th>Đã phát</th><th>Mỗi khách</th><th>Hạn mã</th><th>Thời gian đổi</th><th>Trạng thái</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rewards as $r): ?>
        <tr>
            <td><strong><?= e($r['title']) ?></strong></td>
            <td class="small"><?= e(Coupon::describe($r)) ?><br><span class="text-muted">đơn từ <?= money($r['min_order']) ?></span></td>
            <td class="text-end fw-semibold"><?= number_format((int)$r['points_cost'], 0, ',', '.') ?></td>
            <td><?= (int)$r['redeemed_count'] ?><?= $r['total_limit'] !== null ? ' / ' . (int)$r['total_limit'] : '' ?>
                <br><small class="text-muted"><?= (int)$r['used_codes'] ?> mã đã dùng</small></td>
            <td><?= $r['per_user_limit'] !== null ? (int)$r['per_user_limit'] . ' lần' : '∞' ?></td>
            <td><?= (int)$r['valid_days'] ?> ngày</td>
            <td class="small"><?= e($r['start_date'] ?? '…') ?> → <?= e($r['end_date'] ?? '…') ?></td>
            <td><?= $r['is_active'] ? '<span class="badge text-bg-success">Bật</span>' : '<span class="badge text-bg-secondary">Tắt</span>' ?></td>
            <td class="text-end text-nowrap">
                <a href="<?= url('/admin/goi-doi-diem/' . $r['id'] . '/sua') ?>" class="btn btn-sm btn-outline-primary">Sửa</a>
                <form method="post" action="<?= url('/admin/goi-doi-diem/' . $r['id'] . '/xoa') ?>" class="d-inline" onsubmit="return confirm('Xóa gói này?')">
                    <?= csrf_field() ?><button class="btn btn-sm btn-outline-danger">Xóa</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$rewards): ?><tr><td colspan="9" class="text-center text-muted">Chưa có gói đổi điểm nào.</td></tr><?php endif; ?>
    </tbody>
</table></div>
