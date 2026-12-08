<?php
use app\helpers\Html as H;
$code    = $code ?? 404;
$heading = $heading ?? "Oups, cette page s'est perdue";
$text    = $text ?? "La page que vous cherchez n'existe pas ou a été déplacée. Retournez à l'accueil ou parcourez nos produits.";
?>
<main class="error-page">
  <div class="container">
    <p class="error-page__code"><?= (int) $code ?></p>
    <h1><?= H::e($heading) ?></h1>
    <p><?= H::e($text) ?></p>
    <div class="error-page__actions">
      <a href="/converse" class="btn">Retour à l'accueil</a>
      <a href="/produits" class="btn btn--outline">Voir les produits</a>
    </div>
  </div>
</main>
