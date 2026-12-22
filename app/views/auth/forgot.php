<div class="row justify-content-center"><div class="col-md-6 col-lg-5">
    <h1 class="h4 mb-2">Quên mật khẩu</h1>
    <p class="small text-muted mb-3">Nhập email tài khoản khách hàng đã đăng ký. Chúng tôi sẽ gửi liên kết đặt lại mật khẩu có hiệu lực trong <?= PasswordReset::EXPIRE_MINUTES ?> phút.</p>
    <form method="post" action="<?= url('/quen-mat-khau') ?>" class="card card-body">
        <?= csrf_field() ?>
        <label class="form-label">Email đăng ký</label>
        <input type="email" name="email" class="form-control mb-3" required value="<?= old('email') ?>" placeholder="name@example.com">
        <button class="btn btn-primary">Gửi hướng dẫn đặt lại mật khẩu</button>
    </form>
    <p class="mt-3 small"><a href="<?= url('/dang-nhap') ?>">← Quay lại đăng nhập</a></p>
</div></div>
