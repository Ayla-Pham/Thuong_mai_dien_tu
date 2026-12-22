<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h4 mb-0">🧑‍💼 Nhân viên <small class="text-muted">(<?= count($staff) ?>)</small></h1>
    <a href="<?= url('/admin/nhan-vien/them') ?>" class="btn btn-primary btn-sm">+ Thêm nhân viên</a>
</div>

<div class="table-responsive"><table class="table table-sm table-hover align-middle bg-white">
    <thead><tr><th>Họ tên</th><th>Email đăng nhập</th><th>SĐT</th><th>Trạng thái</th><th>Ngày tạo</th><th></th></tr></thead>
    <tbody>
    <?php if (!$staff): ?>
        <tr><td colspan="6" class="text-center text-muted py-4">Chưa có nhân viên nào. Bấm "+ Thêm nhân viên" để tạo tài khoản.</td></tr>
    <?php endif; ?>
    <?php foreach ($staff as $s): ?>
        <tr class="<?= $s['is_active'] ? '' : 'table-secondary' ?>">
            <td class="fw-semibold"><?= e($s['full_name']) ?></td>
            <td><?= e($s['email']) ?></td>
            <td><?= e((string)$s['phone']) ?></td>
            <td><span class="badge text-bg-<?= $s['is_active'] ? 'success' : 'secondary' ?>"><?= $s['is_active'] ? 'Đang hoạt động' : 'Đã khóa' ?></span></td>
            <td class="small"><?= e(date('d/m/Y', strtotime($s['created_at']))) ?></td>
            <td class="text-end text-nowrap">
                <a class="btn btn-sm btn-outline-secondary" href="<?= url('/admin/nhat-ky?user_id=' . (int)$s['id']) ?>">Nhật ký</a>
                <a class="btn btn-sm btn-outline-primary" href="<?= url('/admin/nhan-vien/' . (int)$s['id'] . '/sua') ?>">Sửa</a>
                <form method="post" action="<?= url('/admin/nhan-vien/' . (int)$s['id'] . '/khoa') ?>" class="d-inline"
                      onsubmit="return confirm('<?= $s['is_active'] ? 'Khóa tài khoản này? Nhân viên sẽ không đăng nhập được nữa.' : 'Mở khóa tài khoản này?' ?>')">
                    <?= csrf_field() ?><input type="hidden" name="active" value="<?= $s['is_active'] ? '0' : '1' ?>">
                    <button class="btn btn-sm <?= $s['is_active'] ? 'btn-outline-danger' : 'btn-outline-success' ?>"><?= $s['is_active'] ? 'Khóa' : 'Mở khóa' ?></button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
