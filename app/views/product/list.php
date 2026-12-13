<?php
use app\helpers\Auth;
use app\helpers\Html as H;
?>
<main class="container">
  <nav class="breadcrumb"><a href="/">Home</a> / <span>Products</span></nav>

  <div class="page-heading">
    <div>
      <h1 class="page-title">Products</h1>
      <p class="page-sub">Browse the collection and filter by size, color, and category.</p>
    </div>
    <?php if (Auth::hasRole([Auth::ROLE_EMPLOYEE])): ?>
      <a class="btn" href="/products/create">Add product</a>
    <?php endif; ?>
  </div>

  <button type="button" class="btn btn--outline filter-toggle" id="toggle-filters">Filters</button>

  <div class="listing">
    <aside class="filters">
      <form id="product-filters" method="get" action="/products">
        <div class="filter-group">
          <label for="search">Search</label>
          <input type="search" id="search" name="search" value="<?= H::e($filters['search']) ?>"
            placeholder="Product name">
        </div>

        <div class="filter-group">
          <label for="category">Category</label>
          <select id="category" name="category">
            <option value="">All categories</option>
            <?php foreach ($categories as $category): ?>
              <option value="<?= (int) $category['id'] ?>"
                <?= $filters['category'] === (string) $category['id'] ? 'selected' : '' ?>>
                <?= H::e($category['label']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="filter-group">
          <label for="model">Model</label>
          <select id="model" name="model">
            <option value="">All models</option>
            <?php foreach ($models as $model): ?>
              <option value="<?= (int) $model['id'] ?>"
                <?= $filters['model'] === (string) $model['id'] ? 'selected' : '' ?>>
                <?= H::e($model['label']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="filter-group">
          <label for="top_type">Top type</label>
          <select id="top_type" name="top_type">
            <option value="">All types</option>
            <?php foreach (TOP_TYPE_LABELS as $type => $label): ?>
              <option value="<?= H::e($type) ?>" <?= $filters['top_type'] === $type ? 'selected' : '' ?>>
                <?= H::e($label) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="filter-group">
          <label for="size">Size</label>
          <select id="size" name="size">
            <option value="">All sizes</option>
            <?php foreach ($sizes as $size): ?>
              <option value="<?= H::e($size) ?>" <?= $filters['size'] === (string) $size ? 'selected' : '' ?>>
                <?= H::e($size) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="filter-group">
          <label for="color">Color</label>
          <select id="color" name="color">
            <option value="">All colors</option>
            <?php foreach ($colors as $color): ?>
              <option value="<?= (int) $color['id'] ?>"
                <?= $filters['color'] === (string) $color['id'] ? 'selected' : '' ?>>
                <?= H::e($color['label']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="filter-group">
          <label for="max_price">Maximum price (€)</label>
          <input type="number" id="max_price" name="max_price" min="0" step="0.01"
            value="<?= H::e($filters['max_price']) ?>">
        </div>

        <div class="filter-group">
          <label for="sort">Sort by</label>
          <select id="sort" name="sort">
            <option value="name" <?= $filters['sort'] === 'name' || $filters['sort'] === '' ? 'selected' : '' ?>>
              Name
            </option>
            <option value="price-asc" <?= $filters['sort'] === 'price-asc' ? 'selected' : '' ?>>
              Price: low to high
            </option>
            <option value="price-desc" <?= $filters['sort'] === 'price-desc' ? 'selected' : '' ?>>
              Price: high to low
            </option>
          </select>
        </div>

        <button type="submit" class="btn">Apply filters</button>
        <a class="btn btn--outline" href="/products">Clear filters</a>
      </form>
    </aside>

    <section id="product-catalog" data-catalog-url="/products/catalog"
      data-top-type-labels="<?= H::e(json_encode(TOP_TYPE_LABELS, JSON_THROW_ON_ERROR)) ?>">
      <div class="toolbar">
        <p id="product-count"><?= count($products) ?> product<?= count($products) === 1 ? '' : 's' ?></p>
        <p id="catalog-status" class="catalog-status" role="status" aria-live="polite" hidden></p>
      </div>

      <div id="product-grid" class="product-grid">
        <?php foreach ($products as $item): ?>
          <?php
          $image = $item['image_url'] ?? '';
          $hasImage = is_string($image) && str_starts_with($image, '/') && !str_starts_with($image, '//');
          ?>
          <a href="/products/<?= (int) $item['id'] ?>" class="product-card">
            <div class="product-card__media">
              <?php if ($item['top_type'] === 'low'): ?><span class="tag"><?= H::e(TOP_TYPE_LABELS['low']) ?></span><?php endif; ?>
              <?php if ($hasImage): ?>
                <img src="<?= H::e($image) ?>" alt="<?= H::e($item['model_name']) ?>"
                  style="width:100%;height:100%;object-fit:cover">
              <?php else: ?>
                <svg class="shoe-ph" viewBox="0 0 240 150" aria-hidden="true"><use href="#shoe"/></svg>
              <?php endif; ?>
            </div>
            <h2 class="product-card__name"><?= H::e($item['model_name']) ?></h2>
            <p class="product-card__meta">
              <?= H::e($item['category']) ?> · <?= H::e($item['color']) ?> · Size <?= H::e($item['size']) ?>
            </p>
            <?php $stock = (int) ($item['stock'] ?? 0); ?>
            <p>
              <span class="stock-badge <?= $stock > 0 ? 'stock-badge--in' : 'stock-badge--out' ?>">
                <?= $stock > 0 ? 'In stock (' . $stock . ')' : 'Not available' ?>
              </span>
            </p>
            <p class="price">€<?= number_format((float) $item['price'], 2, '.', ',') ?></p>
          </a>
        <?php endforeach; ?>
      </div>

      <p id="catalog-empty" <?= $products ? 'hidden' : '' ?>>
        No products found. <a href="/products">Clear filters</a>
        <?php if (Auth::hasRole([Auth::ROLE_EMPLOYEE])): ?>
          · <a href="/products/create">Add a product</a>
        <?php endif; ?>
      </p>
    </section>
  </div>
</main>