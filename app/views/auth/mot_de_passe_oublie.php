<?php
use app\helpers\Auth;
use app\helpers\Html as H;
$errors = $errors ?? [];
$old = $old ?? [];
?>
<main class="auth">
  <div class="auth__box">
    <nav class="breadcrumb"><a href="/"><?= H::e(t('nav.home')) ?></a> / <a href="/connexion"><?= H::e(t('auth.sign_in')) ?></a> / <span><?= H::e(t('auth.forgot_password')) ?></span></nav>
    <h1><?= H::e(t('auth.forgot_password')) ?></h1>
    <p class="auth__sub"><?= H::e(t('auth.forgot_sub')) ?></p>

    <form class="form" id="form-forgot" method="post" action="/mot-de-passe-oublie" data-validate novalidate>
      <input type="hidden" name="csrf" value="<?= H::e(Auth::csrfToken()) ?>">

      <div class="field <?= isset($errors['email']) ? 'invalid' : '' ?>">
        <label for="email"><?= H::e(t('auth.email')) ?></label>
        <input type="email" id="email" name="email" value="<?= H::e($old['email'] ?? '') ?>" placeholder="<?= H::e(t('auth.email_placeholder')) ?>" required autocomplete="email">
        <small class="error-msg"><?= H::e($errors['email'] ?? t('auth.email_invalid')) ?></small>
      </div>

      <button type="submit" class="btn btn--block"><?= H::e(t('auth.send_link')) ?></button>
    </form>

    <p class="auth__foot"><a href="/connexion"><b><?= H::e(t('auth.back_to_sign_in')) ?></b></a></p>
  </div>
</main>