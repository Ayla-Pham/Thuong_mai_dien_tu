<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?= e($title ?? $config['app_name']) ?> | BookStore</title>
    <meta name="description" content="<?= e($description ?? '') ?>">
    <meta property="og:title" content="<?= e($title ?? '') ?>">
    <meta property="og:description" content="<?= e($description ?? '') ?>">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= asset('css/style.css') ?>" rel="stylesheet">

    <style>
        .main-header .header-container {
            width: 100%;
            max-width: 1800px;
            margin-inline: auto;
            padding-inline: clamp(18px, 3.5vw, 64px);
            display: flex;
            align-items: center;
            gap: clamp(14px, 1.8vw, 30px);
        }

        .main-header .brand-logo {
            flex: 0 0 auto;
            margin: 0;
        }

        .main-header .navbar-collapse {
            flex: 1 1 auto;
            min-width: 0;
            align-items: center;
        }

        .main-header .header-search {
            display: flex;
            align-items: center;
            flex: 1 1 420px;
            width: auto;
            min-width: 240px;
            max-width: none;
            margin-inline: clamp(14px, 2vw, 34px) !important;
        }

        .main-header .header-search input {
            flex: 1 1 auto;
            min-width: 0;
        }

        .main-header .header-search button {
            flex: 0 0 auto;
            white-space: nowrap;
        }

        .main-header .navbar-nav {
            flex: 0 0 auto;
            flex-wrap: nowrap;
            gap: clamp(8px, 1.15vw, 20px);
            margin-left: auto !important;
        }

        .main-header .navbar-nav .nav-link,
        .main-header .navbar-nav .btn-register {
            white-space: nowrap;
        }

        @media (max-width: 1199.98px) {
            .main-header .header-container {
                flex-wrap: wrap;
            }

            .main-header .navbar-collapse {
                flex-basis: 100%;
            }

            .main-header .header-search {
                width: 100%;
                min-width: 0;
                margin: 12px 0 !important;
            }

            .main-header .navbar-nav {
                align-items: flex-start !important;
                gap: 4px;
                margin: 0 !important;
                padding-bottom: 12px;
            }
        }

        @media (min-width: 1200px) {
            .main-header .navbar-toggler {
                display: none;
            }
        }
    </style>
</head>

<body class="d-flex flex-column min-vh-100">

<!-- TOP BAR -->

<!-- HEADER -->
<header class="main-header sticky-top">
    <nav class="navbar navbar-expand-xl">
        <div class="container-fluid header-container">

            <a class="navbar-brand brand-logo" href="<?= url('/') ?>">
              <img
                src="<?= asset('img/logo.png') ?>"
                alt="BookStore"
                class="brand-image">
            </a>

            <button class="navbar-toggler" type="button"
                    data-bs-toggle="collapse" data-bs-target="#mainNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainNav">

                <!-- SEARCH -->
                <form class="header-search mx-lg-4 my-3 my-lg-0"
                      action="<?= url('/san-pham') ?>" method="get">
                    <i class="bi bi-search"></i>
                    <input type="text" name="q"
                           placeholder="Tìm sách, tác giả, văn phòng phẩm..."
                           value="<?= e($_GET['q'] ?? '') ?>">
                    <button type="submit">Tìm kiếm</button>
                </form>

                <!-- MENU -->
                <ul class="navbar-nav ms-auto align-items-lg-center">

                    <li class="nav-item">
                        <a class="nav-link" href="<?= url('/') ?>">Trang chủ</a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="<?= url('/san-pham') ?>">Sản phẩm</a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link cart-link" href="<?= url('/gio-hang') ?>">
                            <i class="bi bi-bag"></i>
                            <span>Giỏ hàng</span>
                            <span class="cart-count"><?= Cart::count() ?></span>
                        </a>
                    </li>

                    <?php if ($u = auth_user()): ?>

                        <li class="nav-item">
                            <a class="nav-link" href="<?= url('/don-hang') ?>">
                                Đơn hàng
                            </a>
                        </li>
                        <?php if ($u['role'] === 'admin'): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="<?= url('/admin') ?>">
                                    <i class="bi bi-speedometer2"></i> Quản trị
                                </a>
                            </li>
                        <?php endif; ?>

                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle user-link"
                               href="#" role="button" data-bs-toggle="dropdown">
                                <i class="bi bi-person-circle"></i>
                                <?= e($u['full_name']) ?>
                            </a>

                            <ul class="dropdown-menu dropdown-menu-end">
                                <li>
                                    <a class="dropdown-item" href="<?= url('/tai-khoan') ?>">
                                        <i class="bi bi-person me-2"></i> Tài khoản
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form method="post" action="<?= url('/dang-xuat') ?>">
                                        <?= csrf_field() ?>
                                        <button class="dropdown-item text-danger">
                                            <i class="bi bi-box-arrow-right me-2"></i> Đăng xuất
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </li>

                    <?php else: ?>

                        <li class="nav-item">
                            <a class="nav-link login-link" href="<?= url('/dang-nhap') ?>">
                                Đăng nhập
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="btn btn-register ms-lg-2" href="<?= url('/dang-ky') ?>">
                                Đăng ký
                            </a>
                        </li>

                    <?php endif; ?>

                </ul>
            </div>
        </div>
    </nav>
</header>

<!-- MAIN CONTENT -->
<main class="flex-grow-1">
    <div class="container py-4">

        <?php foreach (flash_pull() as $f): ?>
            <div class="alert alert-<?= e($f['type']) ?> alert-dismissible fade show">
                <?= e($f['message']) ?>
                <button class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endforeach; ?>

        <?= $content ?>

    </div>
</main>

<!-- FOOTER -->
<footer class="site-footer">
    <div class="container">
        <div class="row g-4">

            <div class="col-lg-4 col-md-6">
                <a class="navbar-brand brand-logo" href="<?= url('/') ?>">
                   <img
                      src="<?= asset('img/logo.png') ?>"
                      alt="BookStore"
                      class="brand-image">
                </a>
                <p class="footer-description">
                    Không gian mua sắm sách và văn phòng phẩm dành cho
                    những người yêu tri thức và sáng tạo.
                </p>
            </div>

            <div class="col-lg-2 col-md-6">
                <h5>Khám phá</h5>
                <a href="<?= url('/') ?>">Trang chủ</a>
                <a href="<?= url('/san-pham') ?>">Sản phẩm</a>
                <a href="<?= url('/gio-hang') ?>">Giỏ hàng</a>
            </div>

            <div class="col-lg-3 col-md-6">
                <h5>Hỗ trợ khách hàng</h5>
                <a href="<?= url('/don-hang') ?>">Theo dõi đơn hàng</a>
                <a href="<?= url('/tai-khoan') ?>">Tài khoản của tôi</a>
                <a href="<?= url('/san-pham') ?>">Tìm kiếm sản phẩm</a>
            </div>

            <div class="col-lg-3 col-md-6">
                <h5>Kết nối với chúng tôi</h5>
                <div class="social-links">
                    <a href="#" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
                    <a href="#" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
                    <a href="#" aria-label="Youtube"><i class="bi bi-youtube"></i></a>
                </div>
                <p class="footer-description mt-3">
                    Cảm ơn bạn đã lựa chọn BookStore!
                </p>
            </div>

        </div>

        <div class="footer-bottom">
            <span>&copy; <?= date('Y') ?> BookStore. All rights reserved.</span>
            <span>Đồ án môn Thương mại điện tử</span>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<?php require APP_PATH . "/views/partials/chat_widget.php"; ?>

</body>
</html>


