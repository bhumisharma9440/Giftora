<?php
/**
 * Reusable Product Card Component
 * Expects $product array and $wishlistIds array
 */
$imgPath = !empty($product['image_path']) ? $product['image_path'] : 'assets/images/products/candles.svg';
$effPrice = effectivePrice($product);
$discPct = discountPercent($product);
$inWishlist = in_array((int)$product['id'], $wishlistIds ?? [], true);
$inStock = (int)$product['stock_quantity'] > 0;
?>
<div class="card gift-card h-100 border-0">
  <div class="gift-card-media position-relative overflow-hidden">
    <a href="<?= e(url('product.php?slug=' . urlencode($product['slug']))) ?>">
      <img src="<?= e(url($imgPath)) ?>" alt="<?= e($product['name']) ?>" class="card-img-top gift-card-img" loading="lazy">
    </a>

    <div class="gift-badges">
      <?php if ($discPct > 0): ?>
        <span class="badge-discount">-<?= $discPct ?>%</span>
      <?php endif; ?>
      <?php if (!empty($product['is_bestseller'])): ?>
        <span class="badge-soft">Bestseller</span>
      <?php elseif (!empty($product['is_new_arrival'])): ?>
        <span class="badge-soft">New</span>
      <?php endif; ?>
    </div>

    <button type="button"
            class="wishlist-toggle-btn <?= $inWishlist ? 'active' : '' ?>"
            data-product-id="<?= (int)$product['id'] ?>"
            title="<?= $inWishlist ? 'Remove from Wishlist' : 'Save to Wishlist' ?>"
            aria-label="Toggle wishlist">
      <i class="<?= $inWishlist ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i>
    </button>
  </div>

  <div class="card-body d-flex flex-column p-3">
    <div class="d-flex justify-content-between align-items-center mb-1">
      <span class="small text-lavender-dark fw-semibold"><?= e($product['category_name'] ?? 'Curated Gift') ?></span>
      <?php if (!empty($product['avg_rating'])): ?>
        <span class="small fw-semibold text-muted">
          <i class="fa-solid fa-star text-warning me-1"></i><?= number_format((float)$product['avg_rating'], 1) ?>
        </span>
      <?php endif; ?>
    </div>

    <h6 class="card-title gift-card-title mb-1">
      <a href="<?= e(url('product.php?slug=' . urlencode($product['slug']))) ?>" class="text-decoration-none text-dark stretched-link-title">
        <?= e($product['name']) ?>
      </a>
    </h6>

    <p class="card-text small text-muted mb-3 flex-grow-1">
      <?= e($product['short_description'] ?? '') ?>
    </p>

    <div class="d-flex align-items-center justify-content-between pt-2 border-top border-lavender-soft">
      <div>
        <span class="fw-bold fs-6 text-plum"><?= formatPrice($effPrice) ?></span>
        <?php if ($discPct > 0): ?>
          <span class="small text-muted text-decoration-line-through ms-1"><?= formatPrice((float)$product['price']) ?></span>
        <?php endif; ?>
      </div>

      <?php if ($inStock): ?>
        <button type="button"
                class="btn btn-plum-soft btn-sm rounded-pill px-3 quick-add-cart-btn"
                data-product-id="<?= (int)$product['id'] ?>">
          <i class="fa-solid fa-bag-shopping me-1"></i> Add
        </button>
      <?php else: ?>
        <span class="badge bg-secondary-subtle text-secondary rounded-pill">Out of Stock</span>
      <?php endif; ?>
    </div>
  </div>
</div>
