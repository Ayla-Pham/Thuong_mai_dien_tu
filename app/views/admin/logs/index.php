<?php
$qs = array_filter($filters, fn($v) => $v !== '');
$buildUrl = fn(array $extra = []) => url('/admin/nhat-ky' . ($q = http_build_query($extra + $qs)) ? '?' . $q : '');
$exportUrl = url('/admin/nhat-ky/xuat-csv' . ($qs ? '?' . http_build_query($qs) : ''));
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h1 class="h4 mb-0">📋 Nhật ký thao tác nhân viên <small class="text-muted">(<?= number_format($total, 0, ',', '.') ?>)</small></h1>
        <div class="small text-muted">Sổ nhật ký chỉ ghi thêm (không thể sửa/xóa) giúp kiểm tra minh bạch mọi thao tác quản trị.</div>
    </div>
    <a href="<?= e($exportUrl) ?>" class="btn btn-outline-success btn-sm">⬇ Xuất CSV</a>
</div>

<form method="get" action="<?= url('/admin/nhat-ky') ?>" class="card card-body mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-md-2">
            <label class="form-label small mb-1">Nhân viên / Admin</label>
            <select name="user_id" class="form-select form-select-sm">
                <option value="">Tất cả</option>
                <?php foreach ($actors as $a): ?>
                    <option value="<?= (int)$a['id'] ?>" <?= (string)$filters['user_id'] === (string)$a['id'] ? 'selected' : '' ?>>
                        <?= e($a['full_name']) ?> (<?= $a['role'] === 'admin' ? 'Admin' : 'NV' ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Nhóm nghiệp vụ</label>
            <select name="module" class="form-select form-select-sm">
                <option value="">Tất cả</option>
                <?php foreach (ActivityLog::MODULES as $k => $label): ?>
                    <option value="<?= e($k) ?>" <?= $filters['module'] === $k ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Hành động</label>
            <select name="action" class="form-select form-select-sm">
                <option value="">Tất cả</option>
                <?php foreach (ActivityLog::ACTIONS as $k => [$label]): ?>
                    <option value="<?= e($k) ?>" <?= $filters['action'] === $k ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Từ ngày</label>
            <input type="date" name="from" class="form-control form-control-sm" value="<?= e($filters['from']) ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Đến ngày</label>
            <input type="date" name="to" class="form-control form-control-sm" value="<?= e($filters['to']) ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Từ khóa</label>
            <input name="q" class="form-control form-control-sm" placeholder="Mã đơn, tên SP..." value="<?= e($filters['q']) ?>">
        </div>
        <div class="col-12 d-flex gap-2 mt-2">
            <button class="btn btn-primary btn-sm">Lọc nhật ký</button>
            <?php if ($qs): ?><a href="<?= url('/admin/nhat-ky') ?>" class="btn btn-outline-secondary btn-sm">Xóa bộ lọc</a><?php endif; ?>
        </div>
    </div>
</form>

<div class="table-responsive">
    <table class="table table-sm table-hover align-middle bg-white">
        <thead>
            <tr>
                <th>Thời gian</th>
                <th>Người thao tác</th>
                <th>Nhóm</th>
                <th>Hành động</th>
                <th>Nội dung</th>
                <th>IP</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        <?php if (!$logs): ?>
            <tr><td colspan="7" class="text-center text-muted py-4">Chưa có nhật ký thao tác nào khớp bộ lọc.</td></tr>
        <?php endif; ?>
        <?php foreach ($logs as $row):
            [$actLabel, $actColor] = ActivityLog::ACTIONS[$row['action']] ?? [$row['action'], 'light'];
            $modLabel = ActivityLog::MODULES[$row['module']] ?? $row['module'];
            $link = ActivityLog::targetUrl($row);
            $diff = $row['changes'] ? json_decode($row['changes'], true) : null;
        ?>
            <tr>
                <td class="small text-nowrap text-muted"><?= date('d/m/Y H:i:s', strtotime($row['created_at'])) ?></td>
                <td class="text-nowrap">
                    <strong><?= e($row['actor_name']) ?></strong>
                    <span class="badge text-bg-<?= $row['actor_role'] === 'admin' ? 'dark' : 'info' ?> ms-1">
                        <?= $row['actor_role'] === 'admin' ? 'Admin' : 'NV' ?>
                    </span>
                </td>
                <td><span class="badge text-bg-light border"><?= e($modLabel) ?></span></td>
                <td><span class="badge text-bg-<?= e($actColor) ?>"><?= e($actLabel) ?></span></td>
                <td class="small">
                    <?= e($row['summary']) ?>
                    <?php if ($link): ?>
                        <a href="<?= e($link) ?>" class="ms-1 text-decoration-none" title="Mở đối tượng">↗</a>
                    <?php endif; ?>
                </td>
                <td class="small text-muted"><code><?= e($row['ip_address'] ?: '—') ?></code></td>
                <td class="text-end text-nowrap">
                    <?php if (is_array($diff) && $diff): ?>
                        <button class="btn btn-outline-secondary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#diff-<?= (int)$row['id'] ?>">
                            Thay đổi (<?= count($diff) ?>)
                        </button>
                    <?php endif; ?>
                </td>
            </tr>
            <?php if (is_array($diff) && $diff): ?>
            <tr class="collapse" id="diff-<?= (int)$row['id'] ?>">
                <td colspan="7" class="bg-light">
                    <table class="table table-sm table-bordered mb-0 small bg-white">
                        <thead><tr class="table-light"><th>Trường</th><th>Trước</th><th>Sau</th></tr></thead>
                        <tbody>
                        <?php foreach ($diff as $field => $pair):
                            $oldVal = is_array($pair) ? ($pair[0] ?? null) : null;
                            $newVal = is_array($pair) ? ($pair[1] ?? null) : null;
                        ?>
                            <tr>
                                <td class="fw-semibold"><?= e(ActivityLog::FIELD_LABELS[$field] ?? $field) ?></td>
                                <td class="text-danger"><?= $oldVal === null || $oldVal === '' ? '<em class="text-muted">(trống)</em>' : e((string)$oldVal) ?></td>
                                <td class="text-success fw-semibold"><?= $newVal === null || $newVal === '' ? '<em class="text-muted">(trống)</em>' : e((string)$newVal) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </td>
            </tr>
            <?php endif; ?>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if ($pages > 1): ?>
<nav class="mt-3"><ul class="pagination pagination-sm justify-content-center">
    <?php for ($i = 1; $i <= $pages; $i++): ?>
        <li class="page-item <?= $i === $page ? 'active' : '' ?>">
            <a class="page-link" href="<?= e(url('/admin/nhat-ky?' . http_build_query(['page' => $i] + $qs))) ?>"><?= $i ?></a>
        </li>
    <?php endfor; ?>
</ul></nav>
<?php endif; ?>
