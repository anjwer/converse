<?php
use app\helpers\Auth;
use app\helpers\Html as H;
$authUser = Auth::user();
?>
<header class="header">
  <div class="container header__inner">
    <button class="icon-btn menu-toggle" aria-label="Menu">☰</button>
    <a href="/converse" class="logo">Stride</a>
    <nav class="nav">
      <a href="/produits" class="">Hommes</a>
      <a href="/produits" class="">Femmes</a>
      <a href="/produits">Enfants</a>
      <a href="/produits">Nouveautés</a>
      <a href="/produits" style="color:var(--accent)">Soldes</a>
      <?php if (Auth::hasRole([Auth::ROLE_EMPLOYEE, Auth::ROLE_MANAGER])): ?>
        <a href="/clients">Clients</a>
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