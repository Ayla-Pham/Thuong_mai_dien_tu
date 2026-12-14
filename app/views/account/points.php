<?php
/** Trang Điểm thưởng & Hạng thành viên. Biến: $data = Loyalty::summary() */
$t = $data['tier'];
$reasonLabel = ['order' => 'Mua hàng', 'review' => 'Đánh giá', 'redeem' => 'Đổi quà', 'refund' => 'Trả hàng'];
$stateBadge  = ['usable' => ['success', 'Có thể dùng'], 'used' => ['secondary', 'Đã dùng'], 'expired' => ['dark', 'Hết hạn']];
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">Điểm thưởng & Hạng thành viên</h1>
    <a href="<?= url('/tai-khoan') ?>" class="btn btn-sm btn-outline-secondary">← Tài khoản</a>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-7">
        <div class="card card-body h-100 loyalty-card text-white">
            <div class="small opacity-75">Hạng hiện tại</div>
            <div class="display-6 fw-bold"><?= $t['current']['icon'] ?> <?= e($t['current']['name']) ?></div>
            <div class="small mb-3">Hệ số tích điểm khi mua hàng: <strong>x<?= e($t['current']['rate']) ?></strong></div>
            <?php if ($t['next']): ?>
                <div class="progress mb-1" style="height:10px" role="progressbar" aria-valuenow="<?= $t['progress'] ?>" aria-valuemin="0" aria-valuemax="100">
                    <div class="progress-bar bg-warning" style="width:<?= $t['progress'] ?>%"></div>
                </div>
                <div class="small">Còn <strong><?= number_format($t['missing'], 0, ',', '.') ?></strong> điểm nữa để lên hạng <?= $t['next']['icon'] ?> <?= e($t['next']['name']) ?></div>
            <?php else: ?>
                <div class="small">🎉 Bạn đã đạt hạng cao nhất!</div>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-md-5">
        <div class="card card-body h-100 text-center justify-content-center">
            <div class="text-muted small">Điểm hiện có</div>
            <div class="display-5 fw-bold text-primary"><?= number_format($data['points'], 0, ',', '.') ?></div>
            <div class="text-muted small">Tổng tích lũy trọn đời: <?= number_format($data['lifetime'], 0, ',', '.') ?> điểm</div>
        </div>
    </div>
</div>

<div class="alert alert-light border small">
    <strong>Cách tích điểm:</strong> mỗi 1.000đ tiền hàng (sau giảm giá) của đơn <em>đã hoàn thành</em> = 1 điểm × hệ số hạng;
    đánh giá sản phẩm đã mua lần đầu +<?= Loyalty::REVIEW_POINTS ?> điểm. Hạng xét theo tổng điểm trọn đời nên đổi quà không bị tụt hạng.
    <span class="d-block mt-1">
        <?php foreach (Loyalty::TIERS as $tt): ?>
            <span class="me-3"><?= $tt['icon'] ?> <?= e($tt['name']) ?>: từ <?= number_format($tt['min'], 0, ',', '.') ?> điểm (x<?= e($tt['rate']) ?>)</span>
        <?php endforeach; ?>
    </span>
</div>

<h2 class="h5 mt-4 mb-3">🎁 Đổi điểm lấy voucher</h2>
<?php if (!$data['rewards']): ?><p class="text-muted small">Hiện chưa có gói đổi điểm nào.</p><?php endif; ?>
<div class="row row-cols-1 row-cols-md-3 g-3 mb-4">
    <?php
    $btn = ['ok' => 'Đổi ngay', 'not_enough' => 'Chưa đủ điểm', 'sold_out' => 'Đã hết suất', 'user_limit' => 'Đã đạt giới hạn'];
    foreach ($data['rewards'] as $r): $ok = $r['state'] === 'ok'; ?>
        <div class="col">
            <form method="post" action="<?= url('/tai-khoan/diem-thuong/doi') ?>" class="card h-100 redeem-form border-<?= $ok ? 'primary' : 'light' ?>"
                  data-confirm="Dùng <?= (int)$r['points_cost'] ?> điểm để đổi «<?= e($r['title']) ?>»?">
                <?= csrf_field() ?>
                <input type="hidden" name="redeem_token" value="<?= e($redeemToken) ?>">
                <input type="hidden" name="reward_id" value="<?= (int)$r['id'] ?>">
                <div class="card-body">
                    <div class="fw-semibold"><?= e($r['title']) ?></div>
                    <div class="fw-bold fs-5 text-danger"><?= e(Coupon::describe($r)) ?></div>
                    <div class="small text-muted">Đơn tối thiểu <?= money($r['min_order']) ?> · dùng 1 lần · hạn <?= (int)$r['valid_days'] ?> ngày sau khi đổi</div>
                    <div class="small mt-1">
                        <?php if ($r['remaining'] !== null): ?><span class="badge text-bg-warning">Còn <?= (int)$r['remaining'] ?> suất</span><?php endif; ?>
                        <?php if ($r['per_user_limit'] !== null): ?><span class="badge text-bg-light border">Đã đổi <?= (int)$r['my_count'] ?>/<?= (int)$r['per_user_limit'] ?> lần</span><?php endif; ?>
                        <?php if ($r['end_date']): ?><span class="badge text-bg-light border">Đổi trước <?= date('d/m/Y', strtotime($r['end_date'])) ?></span><?php endif; ?>
                    </div>
                </div>
                <div class="card-footer bg-transparent d-flex justify-content-between align-items-center">
                    <span class="fw-semibold"><?= number_format((int)$r['points_cost'], 0, ',', '.') ?> điểm</span>
                    <button class="btn btn-sm <?= $ok ? 'btn-primary' : 'btn-outline-secondary' ?>" <?= $ok ? '' : 'disabled' ?>><?= $btn[$r['state']] ?></button>
                </div>
            </form>
        </div>
    <?php endforeach; ?>
</div>
<script>
// Chống bấm đúp phía giao diện: xác nhận 1 lần rồi khóa mọi nút đổi quà (server vẫn kiểm tra token + transaction)
document.querySelectorAll('.redeem-form').forEach(f => f.addEventListener('submit', e => {
    if (f.dataset.sent || !confirm(f.dataset.confirm)) { e.preventDefault(); return; }
    f.dataset.sent = '1';
    document.querySelectorAll('.redeem-form button').forEach(b => b.disabled = true);
    f.querySelector('button').textContent = 'Đang xử lý...';
}));
</script>

<div class="row g-4">
    <div class="col-lg-6">
        <h2 class="h5 mb-3">🎟️ Voucher của tôi</h2>
        <?php if (!$data['vouchers']): ?><p class="text-muted small">Bạn chưa đổi voucher nào.</p><?php endif; ?>
        <ul class="list-group">
            <?php foreach ($data['vouchers'] as $v): [$color, $label] = $stateBadge[$v['state']]; ?>
                <li class="list-group-item d-flex justify-content-between align-items-center">
                    <div>
                        <code class="fs-6"><?= e($v['code']) ?></code>
                        <div class="small"><?= e(Coupon::describe($v)) ?> · đơn từ <?= money($v['min_order']) ?></div>
                        <div class="small text-muted">HSD: <?= $v['end_date'] ? date('d/m/Y', strtotime($v['end_date'])) : '—' ?></div>
                    </div>
                    <span class="badge text-bg-<?= $color ?>"><?= $label ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
    <div class="col-lg-6">
        <h2 class="h5 mb-3">📜 Lịch sử điểm</h2>
        <?php if (!$data['history']): ?><p class="text-muted small">Chưa có biến động điểm. Hãy mua sắm hoặc đánh giá sản phẩm để tích điểm!</p><?php endif; ?>
        <ul class="list-group">
            <?php foreach ($data['history'] as $h): ?>
                <li class="list-group-item d-flex justify-content-between align-items-center">
                    <div>
                        <span class="badge text-bg-light border me-1"><?= e($reasonLabel[$h['reason']] ?? $h['reason']) ?></span>
                        <span class="small"><?= e($h['note']) ?></span>
                        <div class="small text-muted"><?= date('d/m/Y H:i', strtotime($h['created_at'])) ?></div>
                    </div>
                    <strong class="<?= $h['points'] > 0 ? 'text-success' : 'text-danger' ?>"><?= $h['points'] > 0 ? '+' : '' ?><?= (int)$h['points'] ?></strong>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>
<style>
.loyalty-card { background: linear-gradient(135deg, #0d6efd 0%, #6f42c1 100%); }
</style>
