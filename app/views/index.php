<?php
use app\models\Category;

$categories = (new Category(Flight::db()))->findAll();

$typeLabels = ['low' => 'Low-top', 'mid' => 'Mid-top', 'high' => 'High-top'];
$e = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<main>
  <section class="hero">
    <div class="container"><div class="hero__content">
      <p class="hero__eyebrow">Winter 2026 collection</p>
      <h1>Move<br>at your pace</h1>
      <p>Iconic sneakers reimagined, built for the city and made to last.</p>
      <a href="/products" class="btn btn--light">Shop the collection</a>
    </div></div>
  </section>

  <section class="section">
    <div class="container">
      <div class="section__head"><h2 class="section__title">Shop by category</h2></div>
      <div class="cat-grid">
        <?php foreach ($categories as $cat): ?>
          <a href="/products?categorie=<?= (int) $cat->id ?>" class="cat-card"><span><?= $e($cat->label) ?></span></a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

 <section class="section section--soft">
  <div class="container">
    <div class="section__head">
      <h2 class="section__title">Our models</h2>
      <a href="/products" class="link-arrow">See more</a>
    </div>
    <div class="product-grid">
      <?php foreach ($products as $p): ?>
        <?php
        $image = $p['image_url'] ?? '';
        $hasImage = is_string($image) && str_starts_with($image, '/') && !str_starts_with($image, '//');
        ?>
        <a href="/products/model/<?= (int) $p['id_model'] ?>" class="product-card">
          <div class="product-card__media">
            <?php if ($p['top_type'] === 'low'): ?><span class="tag">Low-top</span><?php endif; ?>
            <?php if ($hasImage): ?>
              <img src="<?= $e($image) ?>" alt="<?= $e($p['modele']) ?>"
                style="width:100%;height:100%;object-fit:cover">
            <?php else: ?>
              <svg class="shoe-ph" viewBox="0 0 240 150" aria-hidden="true"><use href="#shoe"/></svg>
            <?php endif; ?>
          </div>
          <h3 class="product-card__name"><?= $e($p['modele']) ?></h3>
          <p class="product-card__meta">
            <?= $e($p['categorie']) ?> · <?= $e($typeLabels[$p['top_type']] ?? $p['top_type']) ?>
            <?php if ($p['couleurs']): ?> · <?= $e(str_replace(',', ', ', $p['couleurs'])) ?><?php endif; ?>
          </p>
          <p class="price">From €<?= number_format((float) $p['prix_min'], 2, '.', ',') ?></p>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

  <!-- <section class="feature">
    <div class="feature__media"></div>
    <div class="feature__text">
      <h2>Made to<br>last</h2>
      <p>Recycled materials, reinforced soles, and timeless design: discover our refreshed Classic range.</p>
      <a href="/products" class="btn">Explore the Classic range</a>
    </div>
  </section> -->

  <!-- <section class="section">
    <div class="container">
      <div class="section__head">
        <h2 class="section__title">Best sellers</h2>
        <a href="/products" class="link-arrow">View all</a>
      </div>
      <div class="product-grid">
        <a href="/products/model/2" class="product-card">
  <div class="product-card__media"><button class="fav" aria-label="Add to favorites">♡</button><svg class="shoe-ph" style="color:#111" viewBox="0 0 240 150"><use href="#shoe"/></svg></div>
  <h3 class="product-card__name">Konversa Classic High</h3>
  <p class="product-card__meta">High-top · Canvas</p>
  <div class="swatches"><span class="swatch" style="background:#111"></span><span class="swatch" style="background:#fff"></span><span class="swatch" style="background:#c0392b"></span></div>
  <div class="price">€69.99</div>
</a><a href="/products/model/3" class="product-card">
  <div class="product-card__media"><span class="tag tag--sale">Sale</span><button class="fav" aria-label="Add to favorites">♡</button><svg class="shoe-ph" style="color:#c0392b" viewBox="0 0 240 150"><use href="#shoe"/></svg></div>
  <h3 class="product-card__name">Konversa Platform</h3>
  <p class="product-card__meta">Platform · Leather</p>
  <div class="swatches"><span class="swatch" style="background:#c0392b"></span><span class="swatch" style="background:#e8e4d8"></span></div>
  <div class="price">€89.99<del>€109.99</del></div>
</a><a href="/products/model/4" class="product-card">
  <div class="product-card__media"><button class="fav" aria-label="Add to favorites">♡</button><svg class="shoe-ph" style="color:#8a8a8a" viewBox="0 0 240 150"><use href="#shoe"/></svg></div>
  <h3 class="product-card__name">Konversa Court</h3>
  <p class="product-card__meta">Low-top · Leather</p>
  <div class="swatches"><span class="swatch" style="background:#8a8a8a"></span><span class="swatch" style="background:#fff"></span></div>
  <div class="price">€79.99</div>
</a><a href="/products/model/1" class="product-card">
  <div class="product-card__media"><button class="fav" aria-label="Add to favorites">♡</button><svg class="shoe-ph" style="color:#e8e4d8" viewBox="0 0 240 150"><use href="#shoe"/></svg></div>
  <h3 class="product-card__name">Konversa Retro 86</h3>
  <p class="product-card__meta">Retro sneaker · Leather</p>
  <div class="swatches"><span class="swatch" style="background:#e8e4d8"></span><span class="swatch" style="background:#2b3a55"></span></div>
  <div class="price">€99.99</div>
</a>
      </div>
    </div>
  </section> -->

  <!-- <section class="section section--soft">
    <div class="container perks">
      <div class="perk"><strong>Free shipping</strong><span>On orders over €60</span></div>
      <div class="perk"><strong>Free returns</strong><span>Within 30 days</span></div>
      <div class="perk"><strong>Secure payment</strong><span>Cards, PayPal, bank transfer</span></div>
      <div class="perk"><strong>Customer support</strong><span>Monday to Saturday</span></div>
    </div>
  </section> -->

  <!-- <section class="newsletter">
    <h2>Join the club</h2>
    <p>Get 10% off your first order when you sign up.</p>
    <form id="newsletter-form">
      <input type="email" placeholder="Your email address" aria-label="Your email address" required>
      <button class="btn btn--light" type="submit">Sign up</button>
    </form>
  </section> -->
</main>


