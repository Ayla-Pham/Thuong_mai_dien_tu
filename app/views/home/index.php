<section class="home-hero mb-5">
    <div class="row align-items-center">

        <div class="col-lg-7 hero-content">
            <span class="hero-label">
                <i class="bi bi-stars"></i> CHÀO MỪNG ĐẾN VỚI BOOKSTORE
            </span>

            <h1>
                Mở trang sách mới,<br>
                <span>Khám phá thế giới.</span>
            </h1>

            <p class="hero-description">
                Khám phá hàng ngàn đầu sách hay, văn phòng phẩm chất lượng
                và những sản phẩm truyền cảm hứng học tập mỗi ngày.
            </p>

            <div class="hero-promotion">
                <div class="promotion-icon">
                    <i class="bi bi-gift"></i>
                </div>
                <div>
                    <strong>Ưu đãi dành cho bạn</strong>
                    <p>Nhập mã <b>WELCOME10</b> giảm 10% cho đơn đầu tiên.</p>
                </div>
            </div>

            <div class="hero-actions">
                <a href="<?= url('/san-pham') ?>" class="btn btn-hero">
                    Khám phá ngay <i class="bi bi-arrow-right"></i>
                </a>
                <a href="#danh-muc" class="btn btn-hero-outline">
                    Xem danh mục
                </a>
            </div>
        </div>

        <div class="col-lg-5 hero-visual d-none d-lg-flex">
            <div class="hero-circle"></div>

            <div class="hero-book book-one">
                <i class="bi bi-book"></i>
                <span>READ MORE</span>
            </div>

            <div class="hero-book book-two">
                <i class="bi bi-journal-richtext"></i>
                <span>YOUR IDEAS</span>
            </div>

            <div class="hero-book book-three">
                <i class="bi bi-pencil-square"></i>
                <span>CREATIVE LIFE</span>
            </div>

            <div class="hero-floating floating-top">
                <i class="bi bi-bookmark-star"></i>
                Sách hay mỗi ngày
            </div>

            <div class="hero-floating floating-bottom">
                <i class="bi bi-heart-fill"></i>
                Nuôi dưỡng tri thức
            </div>
        </div>

    </div>
</section>


<!-- DANH MỤC SẢN PHẨM -->
<section class="category-section mb-5" id="danh-muc">

    <div class="section-heading">
        <div>
            
            <h2>Danh mục sản phẩm</h2>
            <span class="section-subtitle">Khám phá những sản phẩm phù hợp với bạn</span>
        </div>

        <a href="<?= url('/san-pham') ?>" class="section-link">
            Xem tất cả <i class="bi bi-arrow-right"></i>
        </a>
    </div>

    <div class="row g-3">

        <?php foreach ($categories as $root): ?>
            <?php foreach ($root['children'] as $c): ?>

                <div class="col-6 col-md-3 col-lg-3">
                    <a class="category-card"
                       href="<?= url('/san-pham?category=' . urlencode($c['slug'])) ?>">

                        <div class="category-icon">
                            <i class="bi bi-book-half"></i>
                        </div>

                        <div class="category-info">
                            <h3><?= e($c['name']) ?></h3>
                            <span>Khám phá ngay <i class="bi bi-arrow-up-right"></i></span>
                        </div>

                    </a>
                </div>

            <?php endforeach; ?>
        <?php endforeach; ?>

    </div>
</section>


<!-- SẢN PHẨM BÁN CHẠY -->
<section class="product-section mb-5">

    <div class="section-heading">
        <div>
            <h2><i class="bi bi-fire text-danger"></i> Sản phẩm bán chạy</h2>
                        <span class="section-subtitle"> Những sản phẩm được nhiều khách hàng yêu thích nhất</span>

        </div>

        <a href="<?= url('/san-pham') ?>" class="section-link">
            Xem tất cả <i class="bi bi-arrow-right"></i>
        </a>
    </div>

    <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3 g-lg-4">

        <?php foreach ($bestSellers as $p): ?>
            <div class="col">
                <?php include APP_PATH . '/views/partials/product_card.php'; ?>
            </div>
        <?php endforeach; ?>

    </div>

    <?php if (empty($bestSellers)): ?>
        <div class="empty-products">
            <i class="bi bi-inbox"></i>
            <p>Chưa có sản phẩm bán chạy.</p>
        </div>
    <?php endif; ?>

</section>


<!-- SẢN PHẨM MỚI NHẤT -->
<section class="product-section mb-4">

    <div class="section-heading">
        <div>
            <h2><i class="bi bi-stars text-warning"></i> Sản phẩm mới nhất</h2>
                        <span class="section-subtitle">Khám phá những sản phẩm vừa có mặt tại cửa hàng</span>
            
        </div>

        <a href="<?= url('/san-pham') ?>" class="section-link">
            Xem tất cả <i class="bi bi-arrow-right"></i>
        </a>
    </div>

    <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3 g-lg-4">

        <?php foreach ($newest as $p): ?>
            <div class="col">
                <?php include APP_PATH . '/views/partials/product_card.php'; ?>
            </div>
        <?php endforeach; ?>

    </div>

    <?php if (empty($newest)): ?>
        <div class="empty-products">
            <i class="bi bi-inbox"></i>
            <p>Chưa có sản phẩm mới.</p>
        </div>
    <?php endif; ?>

</section>

