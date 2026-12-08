<?php
$e = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$typeLabels = ['low' => 'Low-top', 'mid' => 'Mid-top', 'high' => 'High-top'];
$defaultVariant = $variants[0];
$defaultColorId = (int) $defaultVariant['color_id'];
$startingPrice = min(array_map('floatval', array_column($variants, 'price')));
$colorStyles = [
  'black' => '#111111',
  'optical white' => '#f7f7f7',
  'white' => '#f7f7f7',
  'red' => '#c0392b',
  'forest green' => '#285943',
];
$uniqueColors = [];
$uniqueSizes = [];
foreach ($variants as $variant) {
  $uniqueColors[(int) $variant['color_id']] = $variant['color'];
  $uniqueSizes[(string) $variant['size']] = $variant['size'];
}
?>
<main class="container">
  <nav class="breadcrumb">
    <a href="/">Home</a> / <a href="/products"><?= $e($product['category']) ?></a> / <span><?= $e($product['model_name']) ?></span>
  </nav>

  <div class="pdp">
    <div class="gallery">
      <div class="gallery__thumbs">
        <?php foreach (array_slice($variants, 0, 4) as $index => $variant): ?>
          <button type="button" class="<?= $index === 0 ? 'active' : '' ?>" data-bg="#f5f5f3"
            aria-label="<?= $e($variant['color'] . ', size ' . $variant['size']) ?>">
            <?php if (!empty($variant['image_url'])): ?>
              <img src="<?= $e($variant['image_url']) ?>" alt=""
                style="width:100%;height:100%;object-fit:cover">
            <?php else: ?>
              <svg class="shoe-ph" viewBox="0 0 240 150"><use href="#shoe"/></svg>
            <?php endif; ?>
          </button>
        <?php endforeach; ?>
      </div>
      <div class="gallery__main">
        <?php if (!empty($defaultVariant['image_url'])): ?>
          <img src="<?= $e($defaultVariant['image_url']) ?>" alt="<?= $e($product['model_name']) ?>"
            style="width:100%;height:100%;object-fit:cover">
        <?php else: ?>
          <svg class="shoe-ph" viewBox="0 0 240 150"><use href="#shoe"/></svg>
        <?php endif; ?>
      </div>
    </div>

    <div class="pdp__info">
      <h1><?= $e($product['model_name']) ?></h1>
      <p class="pdp__cat">
        <?= $e($typeLabels[$product['top_type']] ?? $product['top_type']) ?> · <?= $e($product['category']) ?>
      </p>
      <div class="pdp__price">From €<?= number_format($startingPrice, 2, '.', ',') ?></div>

      <div class="option-label"><span>Color: <b data-selected><?= $e($defaultVariant['color']) ?></b></span></div>
      <div class="color-options">
        <?php foreach ($uniqueColors as $colorId => $colorLabel): ?>
          <?php $colorKey = strtolower($colorLabel); ?>
          <button type="button" class="<?= $colorId === $defaultColorId ? 'selected' : '' ?>"
            style="background:<?= $e($colorStyles[$colorKey] ?? '#888888') ?>"
            data-label="<?= $e($colorLabel) ?>" aria-label="<?= $e($colorLabel) ?>"
            title="<?= $e($colorLabel) ?>"></button>
        <?php endforeach; ?>
      </div>

      <div class="option-label"><span>Available sizes</span></div>
      <div class="size-options">
        <?php foreach ($uniqueSizes as $size): ?>
          <button type="button"><?= $e($size) ?></button>
        <?php endforeach; ?>
      </div>

      <div class="pdp__cta">
        <button class="btn" id="add-to-cart">Add to cart</button>
        <button class="btn btn--outline fav" aria-label="Add to favorites"
          style="position:static;border:2px solid var(--ink);font-size:22px">♡</button>
      </div>

      <div class="accordion">
        <details open><summary>Description</summary>
          <p><?= $e($defaultVariant['description'] ?: 'No description available.') ?></p>
        </details>
        <details><summary>Materials &amp; care</summary>
          <p>Check the product label for material composition and care instructions.</p>
        </details>
        <details><summary>Shipping &amp; returns</summary>
          <p>Delivery in 2-4 business days. Free returns within 30 days.</p>
        </details>
      </div>
    </div>
  </div>

  <section class="section variant-section">
    <div class="section__head">
      <h2 class="section__title">Available variants</h2>
      <a href="/products/create" class="btn btn--outline">Add a variant</a>
    </div>
    <div class="variant-list">
      <?php foreach ($variants as $variant): ?>
        <div class="variant-row">
          <span><?= $e($variant['color']) ?> · Size <?= $e($variant['size']) ?></span>
          <span>€<?= number_format((float) $variant['price'], 2, '.', ',') ?></span>
          <a href="/products/<?= (int) $variant['id'] ?>/edit">Edit</a>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <?php if ($relatedProducts): ?>
    <section class="section" style="padding-top:0">
      <div class="section__head"><h2 class="section__title">You may also like</h2></div>
      <div class="product-grid">
        <?php foreach ($relatedProducts as $related): ?>
          <a href="/products/model/<?= (int) $related['model_id'] ?>" class="product-card">
            <div class="product-card__media">
              <?php if (!empty($related['image_url'])): ?>
                <img src="<?= $e($related['image_url']) ?>" alt="<?= $e($related['model_name']) ?>"
                  style="width:100%;height:100%;object-fit:cover">
              <?php else: ?>
                <svg class="shoe-ph" viewBox="0 0 240 150"><use href="#shoe"/></svg>
              <?php endif; ?>
            </div>
            <h3 class="product-card__name"><?= $e($related['model_name']) ?></h3>
            <p class="product-card__meta"><?= $e($related['category']) ?> · <?= $e(str_replace(',', ', ', $related['colors'])) ?></p>
            <div class="price">From €<?= number_format((float) $related['min_price'], 2, '.', ',') ?></div>
          </a>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
</main>
