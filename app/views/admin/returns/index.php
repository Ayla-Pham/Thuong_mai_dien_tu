<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h1 class="h4 mb-0">Trả hàng &amp; Hoàn tiền</h1>
    <div class="btn-group btn-group-sm">
        <a href="<?= url('/admin/tra-hang') ?>" class="btn btn-<?= $status === '' ? 'primary' : 'outline-secondary' ?>">Tất cả</a>
        <?php foreach (OrderReturn::STATUSES as $k => [$label, $color]): ?>
            <a href="<?= url('/admin/tra-hang?status=' . $k) ?>" class="btn btn-<?= $status === $k ? 'primary' : 'outline-secondary' ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </div>
</div>

<div class="table-responsive">
    <table class="table table-sm table-hover align-middle bg-white">
        <thead><tr><th>Mã phiếu</th><th>Đơn hàng</th><th>Khách hàng</th><th>Lý do</th><th class="text-end">Tiền hoàn</th><th>Trạng thái</th><th>Ngày gửi</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($returns as $r): ?>
            <tr>
                <td><strong><?= e($r['return_code']) ?></strong></td>
                <td><a href="<?= url('/admin/don-hang/' . $r['order_id']) ?>"><?= e($r['order_code']) ?></a></td>
                <td><?= e($r['full_name']) ?><br><small class="text-muted"><?= e($r['email']) ?></small></td>
                <td class="small"><?= e(OrderReturn::reasonLabel($r['reason'])) ?></td>
                <td class="text-end fw-semibold text-danger"><?= money($r['refund_amount']) ?></td>
                <td><span class="badge text-bg-<?= e(OrderReturn::statusColor($r['status'])) ?>"><?= e(OrderReturn::statusLabel($r['status'])) ?></span></td>
                <td class="small text-muted"><?= date('d/m/Y H:i', strtotime($r['created_at'])) ?></td>
                <td class="text-end"><a href="<?= url('/admin/tra-hang/' . $r['id']) ?>" class="btn btn-sm btn-outline-primary">Xem</a></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$returns): ?><tr><td colspan="8" class="text-center text-muted py-3">Chưa có yêu cầu trả hàng nào.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
