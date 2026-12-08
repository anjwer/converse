<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?=  $title; ?></title>
<link rel="icon" type="image/png" href="/assets/image/logo.png">
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
  <defs>
    <symbol id="shoe" viewBox="0 0 240 150">
      <path d="M12 104c0-9 6-14 14-15l34-4c10-1 18-8 22-17l7-16c3-6 10-8 15-4l14 11c8 6 18 10 28 11l56 6c20 2 34 14 34 30v6c0 5-4 9-9 9H20c-5 0-8-4-8-9z" fill="currentColor"/>
      <path d="M12 112h216v12c0 5-4 9-9 9H21c-5 0-9-4-9-9z" fill="#fff" opacity=".92"/>
      <path d="M92 66l14 11M108 72l14 11M124 78l14 11" stroke="#fff" stroke-width="4" stroke-linecap="round" opacity=".85"/>
    </symbol>
  </defs>
</svg>
<div class="promo-bar">Livraison offerte dès 60 € d'achat · Retours gratuits sous 30 jours</div>

<!-- header -->
<?php include __DIR__. '/inc/header.php'; ?>

<!-- messages flash (succès / erreur) -->
<?php foreach (\app\helpers\Auth::pullFlash() as $flash): ?>
  <div class="flash flash--<?= \app\helpers\Html::e($flash['type']) ?> flash--bar" role="alert"><?= \app\helpers\Html::e($flash['message']) ?></div>
<?php endforeach; ?>

<!-- main -->
<?php include __DIR__. '/' . $page . '.php'; ?>

<!-- footer -->
<?php include __DIR__. '/inc/footer.php'; ?>

<script nonce="<?= \app\helpers\Html::e(Flight::get('csp_nonce')) ?>" src="/assets/js/main.js"></script>
<script nonce="<?= \app\helpers\Html::e(Flight::get('csp_nonce')) ?>" src="/assets/js/forms.js"></script>
</body>
</html>
