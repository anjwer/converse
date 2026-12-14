<?php
use app\helpers\Auth;
use app\helpers\Html as H;
$errors = $errors ?? [];
?>
<main class="auth">
  <div class="auth__box">
    <nav class="breadcrumb"><a href="/converse"><?= H::e(t('nav.home')) ?></a> / <span><?= H::e(t('auth.change_password')) ?></span></nav>
    <h1><?= H::e(t('auth.password')) ?></h1>
    <p class="auth__sub"><?= H::e(t('auth.signed_in_as')) ?> <b><?= H::e(Auth::user()['name']) ?></b> (<?= H::e(Auth::role()) ?>).</p>

    <form class="form" id="form-password" method="post" action="/mot-de-passe" data-validate novalidate>
      <input type="hidden" name="csrf" value="<?= H::e(Auth::csrfToken()) ?>">

      <div class="field <?= isset($errors['current']) ? 'invalid' : '' ?>">
        <label for="current"><?= H::e(t('auth.current_password')) ?></label>
        <input type="password" id="current" name="current" required autocomplete="current-password">
        <small class="error-msg"><?= H::e($errors['current'] ?? t('auth.current_password_required')) ?></small>
      </div>

      <div class="field <?= isset($errors['password']) ? 'invalid' : '' ?>">
        <label for="password"><?= H::e(t('auth.new_password')) ?></label>
        <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password">
        <small class="error-msg"><?= H::e($errors['password'] ?? t('auth.password_too_short')) ?></small>
      </div>

      <div class="field <?= isset($errors['password2']) ? 'invalid' : '' ?>">
        <label for="password2"><?= H::e(t('auth.confirm_new_password')) ?></label>
        <input type="password" id="password2" name="password2" data-match="#password" required autocomplete="new-password">
        <small class="error-msg"><?= H::e($errors['password2'] ?? t('auth.password_mismatch')) ?></small>
      </div>

      <button type="submit" class="btn btn--block"><?= H::e(t('auth.change_password_button')) ?></button>
    </form>
  </div>
</main>