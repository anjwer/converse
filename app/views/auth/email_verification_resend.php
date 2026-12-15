<?php
use app\helpers\Auth;
use app\helpers\Html as H;
$email = $email ?? '';
$errors = $errors ?? [];
?>
<main class="auth">
  <div class="auth__box">
    <nav class="breadcrumb"><a href="/"><?= H::e(t('nav.home')) ?></a> / <a href="/connexion"><?= H::e(t('auth.sign_in')) ?></a> / <span><?= H::e(t('auth.resend_verification')) ?></span></nav>
    <h1><?= H::e(t('auth.resend_verification')) ?></h1>
    <p class="auth__sub"><?= H::e(t('auth.resend_sub')) ?></p>
    <form class="form" method="post" action="/verification-email/renvoi">
      <input type="hidden" name="csrf" value="<?= H::e(Auth::csrfToken()) ?>">
      <div class="field <?= isset($errors['email']) ? 'invalid' : '' ?>">
        <label for="email"><?= H::e(t('auth.email')) ?></label>
        <input type="email" id="email" name="email" required autocomplete="email" value="<?= H::e($email) ?>">
        <?php if (isset($errors['email'])): ?><small class="error-msg"><?= H::e($errors['email']) ?></small><?php endif; ?>
      </div>
      <button type="submit" class="btn btn--block"><?= H::e(t('auth.send_link')) ?></button>
    </form>
    <p class="auth__foot"><a href="/connexion"><?= H::e(t('auth.back_to_sign_in')) ?></a></p>
  </div>
</main>