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
    <button class="icon-btn menu-toggle" aria-label="Menu">☰</button>
    <a href="/" class="logo">Konversa</a>
    <nav class="nav">
      <?php if ($authUser): ?>
        <a href="/products">Products</a>
      <?php else: ?>
        <?php foreach ($headerCategories as $category): ?>
          <a href="/products?category=<?= (int) $category['id'] ?>"><?= H::e($category['label']) ?></a>
        <?php endforeach; ?>
      <?php endif; ?>

      <?php if (Auth::hasRole([Auth::ROLE_EMPLOYEE])): ?>
        <a href="/cart">Orders</a>
      <?php endif; ?>
      <?php if (Auth::hasRole([Auth::ROLE_MANAGER])): ?>
        <a href="/dashboard">Dashboard</a>
        <a href="/orders">Orders</a>
      <?php endif; ?>
      <?php if (Auth::hasRole([Auth::ROLE_EMPLOYEE, Auth::ROLE_MANAGER])): ?>
        <a href="/clients">Customers</a>
      <?php endif; ?>
      <?php if (Auth::hasRole([Auth::ROLE_EMPLOYEE, Auth::ROLE_ADMIN])): ?>
        <a href="/stock">Stock</a>
      <?php endif; ?>
      <?php if (Auth::hasRole([Auth::ROLE_ADMIN])): ?>
        <a href="/profiles">Profiles</a>
        <a href="/trash">Trash</a>
        <a href="/journal">Journal</a>
      <?php endif; ?>
    </nav>
    <div class="header__actions">
      <button class="icon-btn" aria-label="Search">⌕</button>
      <?php if ($authUser): ?>
        <a href="/profile" class="icon-btn" aria-label="My profile" title="My profile">
          <svg class="person-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
            <circle cx="12" cy="8" r="4"></circle>
            <path d="M4 21a8 8 0 0 1 16 0"></path>
          </svg>
        </a>
        <form method="post" action="/deconnexion" class="inline-form">
          <input type="hidden" name="csrf" value="<?= H::e(Auth::csrfToken()) ?>">
          <button type="submit" class="link-btn">Sign out</button>
        </form>
      <?php else: ?>
        <a href="/connexion" class="icon-btn" aria-label="Sign in">☺</a>
      <?php endif; ?>
      <a href="/panier" class="icon-btn" aria-label="Cart">🛒<span class="badge" id="cart-count">0</span></a>
    </div>
  </div>
</header>
