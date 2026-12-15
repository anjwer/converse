<?php
use app\helpers\Html as H;
?>
<main class="container page-block">
  <nav class="breadcrumb">
    <a href="/">Home</a> /
    <?php if ($openModelLabel !== null): ?>
      <a href="/models">Models</a> / <span><?= H::e($openModelLabel) ?></span>
    <?php else: ?>
      <span>Models</span>
    <?php endif; ?>
  </nav>

  <div class="page-head">
    <div>
      <h1 class="page-title">Our models</h1>
      <p class="page-sub">Expand any model to view its available sizes, colors, and stock.</p>
    </div>
    <a class="btn" href="/products">See more products</a>
  </div>

  <?php if (!$models): ?>
    <p>No models available.</p>
  <?php else: ?>
    <div style="display: grid; gap: 16px;">
      <?php foreach ($models as $m): ?>
        <?php
        $modelId = (int) $m['id'];
        $variants = $variantsByModel[$modelId] ?? [];
        $isOpen = $openModelId === $modelId;
        ?>
        <details id="model-<?= $modelId ?>" <?= $isOpen ? 'open' : '' ?>
          style="border: 1px solid #e5e5e5; border-radius: 10px; padding: 16px; background: #fff;">
          <summary style="cursor: pointer; display: flex; justify-content: space-between; align-items: center; gap: 12px; font-weight: 700;">
            <span>
              <?= H::e($m['label']) ?>
              <small style="font-weight: 400; color: #666; margin-left: 8px;">
                <?= H::e($m['category']) ?> · <?= H::e(TOP_TYPE_LABELS[$m['top_type']] ?? $m['top_type']) ?>
              </small>
            </span>
            <span style="font-weight: 600; font-size: 14px;">
              <?= (int) $m['variant_count'] ?> variant<?= (int) $m['variant_count'] === 1 ? '' : 's' ?>
              <?php if ($m['min_price'] !== null): ?>
                · From €<?= number_format((float) $m['min_price'], 2, '.', ',') ?>
              <?php endif; ?>
            </span>
          </summary>

          <div style="margin-top: 16px;">
            <?php if (!$variants): ?>
              <p>No variants available for this model yet.</p>
            <?php else: ?>
              <div class="variant-grid">
                <?php foreach ($variants as $v): ?>
                  <?php
                  $stock = (int) ($v['stock'] ?? 0);
                  $image = $v['image_url'] ?? '';
                  $hasImage = is_string($image) && str_starts_with($image, '/') && !str_starts_with($image, '//');
                  ?>
                  <a href="/products/<?= (int) $v['id'] ?>" class="variant-card">
                    <div class="variant-card__thumb">
                      <?php if ($hasImage): ?>
                        <img src="<?= H::e($image) ?>" alt="<?= H::e($m['label'] . ' - ' . $v['color']) ?>">
                      <?php else: ?>
                        <svg class="shoe-ph" viewBox="0 0 240 150" aria-hidden="true"><use href="#shoe"/></svg>
                      <?php endif; ?>
                    </div>
                    <div class="variant-card__body">
                      <div class="variant-card__top">
                        <strong><?= H::e($v['color']) ?></strong>
                        <span class="variant-card__price">€<?= number_format((float) $v['price'], 2, '.', ',') ?></span>
                      </div>
                      <p class="variant-card__meta">Size <?= H::e($v['size']) ?></p>
                      <span class="stock-badge <?= $stock > 0 ? 'stock-badge--in' : 'stock-badge--out' ?>">
                        <?= $stock > 0 ? 'In stock (' . $stock . ')' : 'Not available' ?>
                      </span>
                    </div>
                  </a>
                <?php endforeach; ?>
              </div>
              <p style="margin-top: 14px;">
                <a href="/products?model=<?= $modelId ?>" class="link-arrow">See more in Products</a>
              </p>
            <?php endif; ?>
          </div>
        </details>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</main>
