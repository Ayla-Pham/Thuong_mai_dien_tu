<?php
// $staff = null: tạo mới | $staff = dòng users: chỉnh sửa
$editing = $staff !== null;
?>
<h1 class="h4 mb-3"><?= $editing ? '✏️ Sửa nhân viên' : '➕ Thêm nhân viên' ?></h1>

<div class="row g-4">
    <div class="col-lg-6">
        <form method="post" action="<?= url($editing ? '/admin/nhan-vien/' . (int)$staff['id'] : '/admin/nhan-vien') ?>" class="card card-body">
            <?= csrf_field() ?>
            <label class="form-label small" for="st-name">Họ tên *</label>
            <input id="st-name" name="full_name" class="form-control mb-2" required minlength="2" maxlength="100"
                   value="<?= $editing ? e($staff['full_name']) : old('full_name') ?>">

            <label class="form-label small" for="st-email">Email đăng nhập *</label>
            <?php if ($editing): ?>
                <input id="st-email" class="form-control mb-1 bg-light" value="<?= e($staff['email']) ?>" readonly>
                <div class="form-text mb-2">Email là tên đăng nhập nên không đổi được.</div>
            <?php else: ?>
                <input id="st-email" name="email" type="email" class="form-control mb-2" required maxlength="150" autocomplete="off" value="<?= old('email') ?>">
            <?php endif; ?>

            <label class="form-label small" for="st-phone">Số điện thoại</label>
            <input id="st-phone" name="phone" class="form-control mb-2" maxlength="20" placeholder="0901234567"
                   value="<?= $editing ? e((string)$staff['phone']) : old('phone') ?>">

            <?php if (!$editing): ?>
                <label class="form-label small" for="st-pass">Mật khẩu *</label>
                <input id="st-pass" name="password" type="password" class="form-control mb-1" required minlength="8" autocomplete="new-password">
                <div class="form-text mb-2">Tối thiểu 8 ký tự, gồm cả chữ và số. Nhân viên có thể tự đổi sau trong "Tài khoản".</div>
                <label class="form-label small" for="st-pass2">Nhập lại mật khẩu *</label>
                <input id="st-pass2" name="password_confirm" type="password" class="form-control mb-3" required minlength="8" autocomplete="new-password">
            <?php endif; ?>

            <div class="d-flex gap-2">
                <button class="btn btn-primary"><?= $editing ? 'Lưu thay đổi' : 'Tạo tài khoản nhân viên' ?></button>
                <a href="<?= url('/admin/nhan-vien') ?>" class="btn btn-outline-secondary">Quay lại</a>
            </div>
        </form>
    </div>

    <?php if ($editing): ?>
    <div class="col-lg-5">
        <form method="post" action="<?= url('/admin/nhan-vien/' . (int)$staff['id'] . '/mat-khau') ?>" class="card card-body"
              onsubmit="return confirm('Đặt lại mật khẩu cho nhân viên này?')">
            <?= csrf_field() ?>
            <h2 class="h6 text-primary mb-3">Đặt lại mật khẩu</h2>
            <label class="form-label small" for="rp-pass">Mật khẩu mới *</label>
            <input id="rp-pass" name="password" type="password" class="form-control mb-2" required minlength="8" autocomplete="new-password">
            <label class="form-label small" for="rp-pass2">Nhập lại mật khẩu mới *</label>
            <input id="rp-pass2" name="password_confirm" type="password" class="form-control mb-3" required minlength="8" autocomplete="new-password">
            <div><button class="btn btn-outline-danger">Đặt lại mật khẩu</button></div>
        </form>
    </div>
    <?php endif; ?>
</div>
