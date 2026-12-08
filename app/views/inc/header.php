<?php
use app\helpers\Auth;
use app\helpers\Html as H;

use app\models\Category;
use app\models\Product;


$authUser = Auth::user();

$categories = (new Category(Flight::db()))->findAll();

?>
<header class="header">
  <div class="container header__inner">
    <button class="icon-btn menu-toggle" aria-label="Menu">☰</button>
    <a href="/" class="logo">Konversa</a>
    <nav class="nav">
     <?php foreach ($categories as $cat): ?>
        <a href="/produits?categorie=<?= $cat->id ?>"><?= $cat->label ?></a>
      <?php endforeach; ?>

      <?php if (Auth::hasRole([Auth::ROLE_EMPLOYEE, Auth::ROLE_MANAGER])): ?>
        <a href="/clients">Clients</a>
      <?php endif; ?>
      <?php if (Auth::hasRole([Auth::ROLE_ADMIN])): ?>
        <a href="/journal">Journal</a>
      <?php endif; ?>
    </nav>
    <div class="header__actions">
      <button class="icon-btn" aria-label="Rechercher">⌕</button>
      <?php if ($authUser): ?>
        <a href="/mot-de-passe" class="header__user" title="Changer mon mot de passe"><?= H::e($authUser['name']) ?> · <?= H::e($authUser['role']) ?></a>
        <form method="post" action="/deconnexion" class="inline-form">
          <input type="hidden" name="csrf" value="<?= H::e(Auth::csrfToken()) ?>">
          <button type="submit" class="link-btn">Déconnexion</button>
        </form>
      <?php else: ?>
        <a href="/connexion" class="icon-btn" aria-label="Connexion">☺</a>
      <?php endif; ?>
      <a href="/panier" class="icon-btn" aria-label="Panier">🛒<span class="badge" id="cart-count">0</span></a>
    </div>
  </div>
</header>