<?php
[$tLabel, $tColor] = Mailer::TYPES[$mail['type']] ?? [$mail['type'], 'light'];
[$sLabel, $sColor] = Mailer::STATUSES[$mail['status']] ?? [$mail['status'], 'light'];
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h5 mb-0">📧 <?= e($mail['subject']) ?></h1>
    <a href="<?= url('/admin/email') ?>" class="btn btn-sm btn-outline-secondary">← Danh sách email</a>
</div>

<div class="card card-body small mb-3">
    <div class="row g-2">
        <div class="col-md-6"><strong>Người nhận:</strong> <?= e($mail['to_email']) ?></div>
        <div class="col-md-6"><strong>Thời gian:</strong> <?= date('d/m/Y H:i:s', strtotime($mail['created_at'])) ?></div>
        <div class="col-md-6"><strong>Loại:</strong> <span class="badge text-bg-<?= e($tColor) ?>"><?= e($tLabel) ?></span></div>
        <div class="col-md-6"><strong>Trạng thái:</strong> <span class="badge text-bg-<?= e($sColor) ?>"><?= e($sLabel) ?></span></div>
        <?php if ($mail['error_message']): ?>
            <div class="col-12 text-danger"><strong>Lỗi gửi:</strong> <?= e($mail['error_message']) ?></div>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-header small fw-semibold">Nội dung email (xem trước như hộp thư khách hàng)</div>
    <div class="card-body bg-light">
        <?= $mail['body_html'] ?>
    </div>
</div>
