<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars((string) $title, ENT_QUOTES, 'UTF-8'); ?></title>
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
<!-- <div class="promo-bar">Free shipping on orders over €60 · Free returns within 30 days</div> -->

<!-- header -->
<?php include __DIR__. '/inc/header.php'; ?>

<!-- messages flash (succès / erreur) -->
<?php foreach (\app\helpers\Auth::pullFlash() as $flash): ?>
  <div class="flash flash--<?= \app\helpers\Html::e($flash['type']) ?> flash--bar" role="alert"><?= \app\helpers\Html::e($flash['message']) ?></div>
<?php endforeach; ?>

<!-- main -->
<?php include __DIR__ . '/' . $page . '.php'; ?>

<!-- footer -->
<?php include __DIR__. '/inc/footer.php'; ?>

<?php $cspNonce = Flight::get('csp_nonce'); ?>
<script nonce="<?= htmlspecialchars((string) $cspNonce, ENT_QUOTES, 'UTF-8') ?>" src="/assets/js/main.js" defer></script>
<script nonce="<?= htmlspecialchars((string) $cspNonce, ENT_QUOTES, 'UTF-8') ?>" src="/assets/js/retry-submit.js" defer></script>
<?php if (str_starts_with($page, 'auth/')): ?>
<script nonce="<?= htmlspecialchars((string) $cspNonce, ENT_QUOTES, 'UTF-8') ?>" src="/assets/js/forms.js" defer></script>
<?php endif; ?>
<?php if ($page === 'product/list'): ?>
<script nonce="<?= htmlspecialchars((string) $cspNonce, ENT_QUOTES, 'UTF-8') ?>" src="/assets/js/product/list.js" defer></script>
<?php endif; ?>
<?php if ($page === 'order/form'): ?>
<script nonce="<?= htmlspecialchars((string) $cspNonce, ENT_QUOTES, 'UTF-8') ?>" src="/assets/js/order-form.js" defer></script>
<?php endif; ?>
<?php if ($page === 'order/index'): ?>
<script nonce="<?= htmlspecialchars((string) $cspNonce, ENT_QUOTES, 'UTF-8') ?>" src="/assets/js/order/list.js" defer></script>
<?php endif; ?>
<?php if (in_array($page, ['order/index', 'order/detail', 'trash/index', 'product/detail'], true) || str_starts_with($page, 'profile/')): ?>
<script nonce="<?= htmlspecialchars((string) $cspNonce, ENT_QUOTES, 'UTF-8') ?>" src="/assets/js/forms.js" defer></script>
<?php endif; ?>
<?php if ($page === 'dashboard/index'): ?>
<script nonce="<?= htmlspecialchars((string) $cspNonce, ENT_QUOTES, 'UTF-8') ?>" src="/assets/js/chart.js" defer></script>
<script nonce="<?= htmlspecialchars((string) $cspNonce, ENT_QUOTES, 'UTF-8') ?>" src="/assets/js/dashboard.js" defer></script>
<?php endif; ?>
<?php if (str_starts_with($page, 'customer/')): ?>
<script nonce="<?= htmlspecialchars((string) $cspNonce, ENT_QUOTES, 'UTF-8') ?>" src="/assets/js/customer.js" defer></script>
<?php endif; ?>

</body>
</html>
