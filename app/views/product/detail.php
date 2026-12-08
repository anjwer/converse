<?php
$e = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$typeLabels = ['low' => 'Low-top', 'mid' => 'Mid-top', 'high' => 'High-top'];
$image = $variants[0]['image_url'] ?? '';
$hasImage = is_string($image) && str_starts_with($image, '/') && !str_starts_with($image, '//');
?>
<main class="container">
  <nav class="breadcrumb">
    <a href="/">Home</a> / <a href="/products">Products</a> / <span><?= $e($product['model_name']) ?></span>
  </nav>

  <div class="pdp">
    <div class="gallery__main">
      <?php if ($hasImage): ?>
        <img src="<?= $e($image) ?>" alt="<?= $e($product['model_name']) ?>"
          style="width:100%;height:100%;object-fit:cover">
      <?php else: ?>
        <svg class="shoe-ph" viewBox="0 0 240 150" aria-hidden="true"><use href="#shoe"/></svg>
      <?php endif; ?>
    </div>

    <div class="pdp__info">
      <h1><?= $e($product['model_name']) ?></h1>
      <p class="pdp__cat">
        <?= $e($typeLabels[$product['top_type']] ?? $product['top_type']) ?> · <?= $e($product['category']) ?>
      </p>
      <p class="pdp__price">From €<?= number_format((float) $product['min_price'], 2, '.', ',') ?></p>
      <p><?= count($variants) ?> available variant<?= count($variants) === 1 ? '' : 's' ?>.</p>
      <a href="/products/create?id_model=<?= (int) $product['model_id'] ?>" class="btn">Add a variant</a>
    </div>
  </div>

  <section class="section variant-section">
    <div class="section__head">
      <h2 class="section__title">Available variants</h2>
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
</main>
