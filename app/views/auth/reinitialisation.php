<?php
use app\helpers\Auth;
use app\helpers\Html as H;
$errors = $errors ?? [];
$valid = $valid ?? false;
?>
<main class="auth">
  <div class="auth__box">
    <nav class="breadcrumb"><a href="/"><?= H::e(t('nav.home')) ?></a> / <a href="/connexion"><?= H::e(t('auth.sign_in')) ?></a> / <span><?= H::e(t('auth.reset_password')) ?></span></nav>
    <h1><?= H::e(t('auth.new_password')) ?></h1>

    <?php if (!$valid): ?>
      <div class="flash flash--error"><?= H::e(t('auth.reset_link_invalid')) ?></div>
      <a href="/mot-de-passe-oublie" class="btn btn--block"><?= H::e(t('auth.request_new_link')) ?></a>
    <?php else: ?>
      <p class="auth__sub"><?= H::e(t('auth.reset_sub')) ?></p>

      <form class="form" id="form-reset" method="post" action="/reinitialisation" data-validate novalidate>
        <input type="hidden" name="csrf" value="<?= H::e(Auth::csrfToken()) ?>">
        <input type="hidden" name="token" value="<?= H::e($token) ?>">

        <div class="field <?= isset($errors['password']) ? 'invalid' : '' ?>">
          <label for="password"><?= H::e(t('auth.new_password')) ?></label>
          <div class="pw">
            <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password">
            <button type="button" class="pw__toggle" data-show="<?= H::e(t('auth.show')) ?>" data-hide="<?= H::e(t('auth.hide')) ?>" aria-label="<?= H::e(t('auth.show_password')) ?>"><?= H::e(t('auth.show')) ?></button>
          </div>
          <small class="error-msg"><?= H::e($errors['password'] ?? t('auth.password_too_short')) ?></small>
        </div>

        <div class="field <?= isset($errors['password2']) ? 'invalid' : '' ?>">
          <label for="password2"><?= H::e(t('auth.confirm_password')) ?></label>
          <input type="password" id="password2" name="password2" data-match="#password" required autocomplete="new-password">
          <small class="error-msg"><?= H::e($errors['password2'] ?? t('auth.password_mismatch')) ?></small>
        </div>

        <button type="submit" class="btn btn--block"><?= H::e(t('auth.save_password')) ?></button>
      </form>
    <?php endif; ?>
  </div>
</main>