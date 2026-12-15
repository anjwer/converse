<?php
use app\helpers\Auth;
use app\helpers\Html as H;

$image = $product['image_url'] ?? '';
$hasImage = is_string($image) && str_starts_with($image, '/') && !str_starts_with($image, '//');
?>
<main class="container">
  <nav class="breadcrumb">
    <a href="/">Home</a> / <a href="/products">Products</a> / <span><?= H::e($product['model_name']) ?></span>
  </nav>

  <div class="pdp">
    <div class="gallery__main">
      <?php if ($hasImage): ?>
        <img src="<?= H::e($image) ?>" alt="<?= H::e($product['model_name']) ?>"
          style="width:100%;height:100%;object-fit:cover">
      <?php else: ?>
        <svg class="shoe-ph" viewBox="0 0 240 150" aria-hidden="true"><use href="#shoe"/></svg>
      <?php endif; ?>
    </div>

    <div class="pdp__info">
      <h1><?= H::e($product['model_name']) ?></h1>
      <p class="pdp__cat">
        <?= H::e(TOP_TYPE_LABELS[$product['top_type']] ?? $product['top_type']) ?> · <?= H::e($product['category']) ?>
      </p>
      <p class="pdp__price">€<?= number_format((float) $product['price'], 2, '.', ',') ?></p>
      <?php $stock = (int) ($product['stock'] ?? 0); ?>
      <p>
        <span class="stock-badge <?= $stock > 0 ? 'stock-badge--in' : 'stock-badge--out' ?>">
          <?= $stock > 0 ? 'In stock (' . $stock . ')' : 'Not available' ?>
        </span>
      </p>
      <p>Color: <?= H::e($product['color']) ?></p>
      <p>Size: <?= H::e($product['size']) ?></p>
      <?php if ($product['description']): ?>
        <p><?= H::e($product['description']) ?></p>
      <?php endif; ?>

      <?php if (Auth::hasRole([Auth::ROLE_EMPLOYEE])): ?>
        <div class="page-head__actions" style="margin-top: 1.5rem;">
          <a href="/products/<?= (int) $product['id'] ?>/edit" class="btn btn--outline">Edit</a>
          <form method="post" action="/products/<?= (int) $product['id'] ?>/delete" class="inline-form"
                data-confirm="Move this product to the trash?">
            <input type="hidden" name="csrf" value="<?= H::e(Auth::csrfToken()) ?>">
            <button type="submit" class="btn btn--outline">Delete</button>
          </form>
        </div>
      <?php endif; ?>
    </div>
  </div>
</main>