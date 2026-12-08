<?php
use app\helpers\Html as H;
$code    = $code ?? 404;
$heading = $heading ?? "Oups, cette page s'est perdue";
$text    = $text ?? "La page que vous cherchez n'existe pas ou a été déplacée. Retournez à l'accueil ou parcourez nos produits.";
?>
<main class="error-page">
  <div class="container">
    <p class="error-page__code">404</p>
    <h1>Oops, this page got lost</h1>
    <p>The page you are looking for does not exist or has moved. Go back home or browse our products.</p>
    <div class="error-page__actions">
      <a href="/" class="btn">Back to home</a>
      <a href="/products" class="btn btn--outline">Browse products</a>
    </div>
  </div>
</main>
