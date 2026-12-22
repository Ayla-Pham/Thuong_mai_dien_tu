<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h1 class="h4 mb-0">📧 Nhật ký Email</h1>
    <?php if ($smtpConfigured): ?>
        <span class="badge text-bg-success">✓ Đang bật gửi Gmail/SMTP thật</span>
    <?php else: ?>
        <span class="badge text-bg-info">🧪 Chế độ Hộp thư mô phỏng (chưa cấu hình SMTP)</span>
    <?php endif; ?>
</div>

<?php if (!$smtpConfigured): ?>
<div class="alert alert-light border small">
    <strong>Gửi tới Gmail thật của khách:</strong> tạo file <code>config/config.local.php</code> (đã nằm trong <code>.gitignore</code>, không bị đẩy lên GitHub) và điền
    <code>smtp_user</code> + <code>smtp_pass</code> (App Password Gmail 16 ký tự). Khi chưa cấu hình, mọi email vẫn được lưu tại đây để bạn mở xem &amp; kiểm thử bình thường.
</div>
<?php endif; ?>

<form method="get" action="<?= url('/admin/email') ?>" class="card card-body mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small mb-1">Loại email</label>
            <select name="type" class="form-select form-select-sm">
                <option value="">Tất cả</option>
                <?php foreach (Mailer::TYPES as $k => [$label]): ?>
                    <option value="<?= e($k) ?>" <?= $type === $k ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small mb-1">Trạng thái</label>
            <select name="status" class="form-select form-select-sm">
                <option value="">Tất cả</option>
                <?php foreach (Mailer::STATUSES as $k => [$label]): ?>
                    <option value="<?= e($k) ?>" <?= $status === $k ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label small mb-1">Tìm theo email / tiêu đề</label>
            <input name="q" class="form-control form-control-sm" value="<?= e($q) ?>" placeholder="an@example.com, DH2026...">
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button class="btn btn-primary btn-sm flex-grow-1">Lọc</button>
            <?php if ($type || $status || $q !== ''): ?><a href="<?= url('/admin/email') ?>" class="btn btn-outline-secondary btn-sm">Xóa</a><?php endif; ?>
        </div>
    </div>
</form>

<div class="table-responsive">
    <table class="table table-sm table-hover align-middle bg-white">
        <thead><tr><th>Thời gian</th><th>Người nhận</th><th>Tiêu đề</th><th>Loại</th><th>Trạng thái</th><th></th></tr></thead>
        <tbody>
        <?php if (!$emails): ?>
            <tr><td colspan="6" class="text-center text-muted py-4">Chưa có email nào được gửi.</td></tr>
        <?php endif; ?>
        <?php foreach ($emails as $m):
            [$tLabel, $tColor] = Mailer::TYPES[$m['type']] ?? [$m['type'], 'light'];
            [$sLabel, $sColor] = Mailer::STATUSES[$m['status']] ?? [$m['status'], 'light'];
        ?>
            <tr>
                <td class="small text-muted text-nowrap"><?= date('d/m/Y H:i:s', strtotime($m['created_at'])) ?></td>
                <td class="small fw-semibold"><?= e($m['to_email']) ?></td>
                <td class="small">
                    <?= e($m['subject']) ?>
                    <?php if ($m['error_message']): ?><br><span class="text-danger"><?= e($m['error_message']) ?></span><?php endif; ?>
                </td>
                <td><span class="badge text-bg-<?= e($tColor) ?>"><?= e($tLabel) ?></span></td>
                <td><span class="badge text-bg-<?= e($sColor) ?>"><?= e($sLabel) ?></span></td>
                <td class="text-end"><a href="<?= url('/admin/email/' . (int)$m['id']) ?>" class="btn btn-sm btn-outline-primary">Xem</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
