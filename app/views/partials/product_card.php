<?php
/**
 * Thẻ sản phẩm dùng lại ở trang chủ, danh sách, gợi ý
 */

$hasSale = $p['sale_price'] !== null && $p['sale_price'] < $p['price'];
$discountPercent = $hasSale
    ? round(100 - ($p['sale_price'] / $p['price'] * 100))
    : 0;
?>
<div class="card product-card h-100">
    <!-- Hình ảnh sản phẩm -->
    <a href="<?= url('/san-pham/' . $p['slug']) ?>"
       class="product-image">
        <img
            src="<?= e(product_image($p)) ?>"
            alt="<?= e($p['name']) ?>"
            loading="lazy"
        >
        <?php if ($hasSale): ?>
            <span class="product-discount">
                -<?= $discountPercent ?>%
            </span>
        <?php endif; ?>
    </a>
    <!-- Thông tin sản phẩm -->
    <div class="card-body d-flex flex-column">

        <a href="<?= url('/san-pham/' . $p['slug']) ?>"
           class="text-decoration-none text-dark fw-semibold product-name">
            <?= e($p['name']) ?>
        </a>
        <small class="text-muted product-author">
            <?= e($p['author_names'] ?? '') ?>
        </small>
        <div class="product-price mt-auto pt-3">

            <span class="text-danger fw-bold">
                <?= money($p['final_price']) ?>
            </span>

            <?php if ($hasSale): ?>
                <small class="text-muted text-decoration-line-through ms-1">
                    <?= money($p['price']) ?>
                </small>
            <?php endif; ?>
        </div>
    </div>
</div>
