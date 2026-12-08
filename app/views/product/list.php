<?php
$e = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$filter = static fn($key) => isset($filters[$key]) && is_scalar($filters[$key])
  ? (string) $filters[$key]
  : '';
$typeLabels = ['low' => 'Low-top', 'mid' => 'Mid-top', 'high' => 'High-top'];
?>
<main class="container">
  <nav class="breadcrumb"><a href="/">Home</a> / <span>Products</span></nav>

  <div class="page-heading">
    <div>
      <h1 class="page-title">Products</h1>
      <p class="page-sub">Browse the collection and filter by size, color, and category.</p>
    </div>
    <a class="btn" href="/products/create">Add product</a>
  </div>

  <button type="button" class="btn btn--outline filter-toggle" id="toggle-filters">Filters</button>

  <div class="listing">
    <aside class="filters">
      <form id="product-filters" method="get" action="/products">
        <div class="filter-group">
          <label for="search">Search</label>
          <input type="search" id="search" name="search" value="<?= $e($filter('search')) ?>"
            placeholder="Product name">
        </div>

        <div class="filter-group">
          <label for="categorie">Category</label>
          <select id="categorie" name="categorie">
            <option value="">All categories</option>
            <?php foreach ($categories as $category): ?>
              <option value="<?= (int) $category->id ?>"
                <?= $filter('categorie') === (string) $category->id ? 'selected' : '' ?>>
                <?= $e($category->label) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="filter-group">
          <label for="modele">Model</label>
          <select id="modele" name="modele">
            <option value="">All models</option>
            <?php foreach ($models as $model): ?>
              <option value="<?= (int) $model->id ?>"
                <?= $filter('modele') === (string) $model->id ? 'selected' : '' ?>>
                <?= $e($model->label) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="filter-group">
          <label for="top_type">Top type</label>
          <select id="top_type" name="top_type">
            <option value="">All types</option>
            <?php foreach ($typeLabels as $type => $label): ?>
              <option value="<?= $e($type) ?>" <?= $filter('top_type') === $type ? 'selected' : '' ?>>
                <?= $e($label) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="filter-group">
          <label for="taille">Size</label>
          <select id="taille" name="taille">
            <option value="">All sizes</option>
            <?php foreach ($sizes as $size): ?>
              <option value="<?= $e($size) ?>" <?= $filter('taille') === (string) $size ? 'selected' : '' ?>>
                <?= $e($size) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="filter-group">
          <label for="couleur">Color</label>
          <select id="couleur" name="couleur">
            <option value="">All colors</option>
            <?php foreach ($colors as $color): ?>
              <option value="<?= (int) $color->id ?>"
                <?= $filter('couleur') === (string) $color->id ? 'selected' : '' ?>>
                <?= $e($color->label) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="filter-group">
          <label for="prix_max">Maximum price (€)</label>
          <input type="number" id="prix_max" name="prix_max" min="0" step="0.01"
            value="<?= $e($filter('prix_max')) ?>">
        </div>

        <div class="filter-group">
          <label for="sort">Sort by</label>
          <select id="sort" name="sort">
            <option value="name" <?= $filter('sort') === 'name' || $filter('sort') === '' ? 'selected' : '' ?>>
              Name
            </option>
            <option value="price-asc" <?= $filter('sort') === 'price-asc' ? 'selected' : '' ?>>
              Price: low to high
            </option>
            <option value="price-desc" <?= $filter('sort') === 'price-desc' ? 'selected' : '' ?>>
              Price: high to low
            </option>
          </select>
        </div>

        <button type="submit" class="btn">Apply filters</button>
        <a class="btn btn--outline" href="/products">Clear filters</a>
      </form>
    </aside>

    <section id="product-catalog" data-catalog-url="/products/catalog">
      <div class="toolbar">
        <p id="product-count"><?= (int) $catalog['total'] ?> product<?= $catalog['total'] === 1 ? '' : 's' ?></p>
      </div>
      <p id="catalog-status" class="catalog-status" role="status" hidden></p>

      <div id="product-grid" class="product-grid">
        <?php foreach ($catalog['items'] as $item): ?>
          <?php
          $image = $item['image_url'] ?? '';
          $hasImage = is_string($image) && str_starts_with($image, '/') && !str_starts_with($image, '//');
          ?>
          <a href="/products/model/<?= (int) $item['id_model'] ?>" class="product-card">
            <div class="product-card__media">
              <?php if ($item['top_type'] === 'low'): ?><span class="tag">Low-top</span><?php endif; ?>
              <?php if ($hasImage): ?>
                <img src="<?= $e($image) ?>" alt="<?= $e($item['modele']) ?>"
                  style="width:100%;height:100%;object-fit:cover">
              <?php else: ?>
                <svg class="shoe-ph" viewBox="0 0 240 150" aria-hidden="true"><use href="#shoe"/></svg>
              <?php endif; ?>
            </div>
            <h2 class="product-card__name"><?= $e($item['modele']) ?></h2>
            <p class="product-card__meta">
              <?= $e($item['categorie']) ?> · <?= $e($typeLabels[$item['top_type']] ?? $item['top_type']) ?>
              <?php if ($item['couleurs']): ?> · <?= $e(str_replace(',', ', ', $item['couleurs'])) ?><?php endif; ?>
            </p>
            <p class="price">From €<?= number_format((float) $item['prix_min'], 2, '.', ',') ?></p>
          </a>
        <?php endforeach; ?>
      </div>

      <p id="catalog-empty" <?= $catalog['items'] ? 'hidden' : '' ?>>No products found.</p>
      <nav id="product-pagination" class="pagination" aria-label="Product pages"
        <?= $catalog['pages'] <= 1 ? 'hidden' : '' ?>>
        <?php
        $pageFilters = array_filter($filters, static fn($value) => is_scalar($value) && (string) $value !== '');
        unset($pageFilters['page']);
        ?>
        <?php for ($page = 1; $page <= $catalog['pages']; $page++): ?>
          <?php $pageFilters['page'] = $page; ?>
          <a href="/products?<?= $e(http_build_query($pageFilters)) ?>"
            data-page="<?= $page ?>"
            class="<?= $page === $catalog['page'] ? 'active' : '' ?>"
            <?= $page === $catalog['page'] ? 'aria-current="page"' : '' ?>>
            <?= $page ?>
          </a>
        <?php endfor; ?>
      </nav>
    </section>
  </div>
</main>
