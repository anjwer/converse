<?php
use app\helpers\Auth;
use app\helpers\Html as H;

$authUser = Auth::user();

$headerCategories = Flight::db()
  ->query('SELECT id, label FROM category WHERE deleted_at IS NULL ORDER BY label')
  ->fetchAll(PDO::FETCH_ASSOC);
?>
<header class="header">
  <div class="container header__inner">
    <button class="icon-btn menu-toggle" aria-label="<?= H::e(t('nav.menu')) ?>">☰</button>
    <a href="/" class="logo">Konversa</a>
    <nav class="nav">
      <?php if ($authUser): ?>
        <a href="/products"><?= H::e(t('nav.products')) ?></a>
      <?php else: ?>
        <?php foreach ($headerCategories as $category): ?>
          <a href="/products?category=<?= (int) $category['id'] ?>"><?= H::e($category['label']) ?></a>
        <?php endforeach; ?>
      <?php endif; ?>

      <?php if (Auth::hasRole([Auth::ROLE_EMPLOYEE])): ?>
        <a href="/cart"><?= H::e(t('nav.orders')) ?></a>
      <?php endif; ?>
      <?php if (Auth::hasRole([Auth::ROLE_MANAGER])): ?>
        <a href="/dashboard"><?= H::e(t('nav.dashboard')) ?></a>
        <a href="/orders"><?= H::e(t('nav.orders')) ?></a>
      <?php endif; ?>
      <?php if (Auth::hasRole([Auth::ROLE_EMPLOYEE, Auth::ROLE_MANAGER])): ?>
        <a href="/clients"><?= H::e(t('nav.customers')) ?></a>
      <?php endif; ?>
      <?php if (Auth::hasRole([Auth::ROLE_EMPLOYEE, Auth::ROLE_ADMIN])): ?>
        <a href="/stock"><?= H::e(t('nav.stock')) ?></a>
      <?php endif; ?>
      <?php if (Auth::hasRole([Auth::ROLE_ADMIN, Auth::ROLE_MANAGER, Auth::ROLE_EMPLOYEE])): ?>
        <a href="/alerts">Alerts</a>
      <?php endif; ?>
      <?php if (Auth::hasRole([Auth::ROLE_ADMIN])): ?>
        <a href="/profiles">Profiles</a>
        <a href="/trash">Trash</a>
        <a href="/journal">Journal</a>
      <?php endif; ?>
    </nav>
    <div class="header__actions">
      <button class="icon-btn" aria-label="<?= H::e(t('nav.search')) ?>">⌕</button>
      <?php if ($authUser): ?>
        <a href="/profile" class="icon-btn" aria-label="<?= H::e(t('nav.my_profile')) ?>" title="<?= H::e(t('nav.my_profile')) ?>">
          <svg class="person-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
            <circle cx="12" cy="8" r="4"></circle>
            <path d="M4 21a8 8 0 0 1 16 0"></path>
          </svg>
        </a>
        <form method="post" action="/deconnexion" class="inline-form">
          <input type="hidden" name="csrf" value="<?= H::e(Auth::csrfToken()) ?>">
          <button type="submit" class="link-btn"><?= H::e(t('nav.sign_out')) ?></button>
        </form>
      <?php else: ?>
        <a href="/connexion" class="icon-btn" aria-label="<?= H::e(t('nav.sign_in')) ?>">☺</a>
      <?php endif; ?>
      <a href="/panier" class="icon-btn" aria-label="<?= H::e(t('nav.cart')) ?>">🛒<span class="badge" id="cart-count">0</span></a>
    </div>
  </div>
</header>
