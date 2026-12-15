<?php
use app\helpers\Auth;
use app\helpers\Html as H;
?>
<main class="auth">
  <div class="auth__box">
    <nav class="breadcrumb"><a href="/"><?= H::e(t('nav.home')) ?></a> / <a href="/connexion"><?= H::e(t('auth.sign_in')) ?></a> / <span><?= H::e(t('auth.email_verification')) ?></span></nav>
    <h1><?= H::e(t('auth.verify_email')) ?></h1>
    <?php if ($valid): ?>
      <p class="auth__sub"><?= H::e(t('auth.verify_email_sub')) ?></p>
      <form class="form" method="post" action="/verification-email">
        <input type="hidden" name="csrf" value="<?= H::e(Auth::csrfToken()) ?>">
        <input type="hidden" name="token" value="<?= H::e($token) ?>">
        <button type="submit" class="btn btn--block"><?= H::e(t('auth.confirm_email_button')) ?></button>
      </form>
    <?php else: ?>
      <p class="flash flash--error" role="alert"><?= H::e(t('auth.verification_invalid')) ?></p>
      <p><a href="/verification-email/renvoi"><?= H::e(t('auth.request_another_link')) ?></a></p>
    <?php endif; ?>
    <p class="auth__foot"><a href="/connexion"><?= H::e(t('auth.back_to_sign_in')) ?></a></p>
  </div>
</main>