<div class="row justify-content-center"><div class="col-md-6 col-lg-5">
    <h1 class="h4 mb-2">Đặt lại mật khẩu mới</h1>
    <p class="small text-muted mb-3">Tài khoản: <strong><?= e($email) ?></strong></p>
    <form method="post" action="<?= url('/dat-lai-mat-khau') ?>" class="card card-body">
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <label class="form-label">Mật khẩu mới (tối thiểu 6 ký tự)</label>
        <input type="password" name="password" class="form-control mb-2" required minlength="6" autofocus>
        <label class="form-label">Nhập lại mật khẩu mới</label>
        <input type="password" name="password_confirm" class="form-control mb-3" required minlength="6">
        <button class="btn btn-success">Lưu mật khẩu mới</button>
    </form>
</div></div>
