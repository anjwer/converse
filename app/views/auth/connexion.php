<?php
use app\helpers\Auth;
use app\helpers\Html as H;
$errors = $errors ?? [];
$old = $old ?? [];
?>
<main class="auth">
  <div class="auth__box">
    <nav class="breadcrumb"><a href="/"><?= H::e(t('nav.home')) ?></a> / <span><?= H::e(t('auth.sign_in')) ?></span></nav>
    <h1><?= H::e(t('auth.sign_in')) ?></h1>
    <p class="auth__sub"><?= H::e(t('auth.welcome_back')) ?></p>

    <?php if (!empty($errors['global'])): ?>
      <div class="flash flash--error"><?= H::e($errors['global']) ?></div>
    <?php endif; ?>
    <?php if (!empty($errors['email_unverified'])): ?>
      <p><a href="/verification-email/renvoi"><?= H::e(t('auth.resend_verification')) ?></a></p>
    <?php endif; ?>

    <form class="form" id="form-login" method="post" action="/connexion" data-validate novalidate>
      <input type="hidden" name="csrf" value="<?= H::e(Auth::csrfToken()) ?>">

      <div class="field <?= isset($errors['email']) ? 'invalid' : '' ?>">
        <label for="email"><?= H::e(t('auth.email')) ?></label>
        <input type="email" id="email" name="email" value="<?= H::e($old['email'] ?? '') ?>" placeholder="<?= H::e(t('auth.email_placeholder')) ?>" required autocomplete="email">
        <small class="error-msg"><?= H::e($errors['email'] ?? t('auth.email_invalid')) ?></small>
      </div>

      <div class="field <?= isset($errors['password']) ? 'invalid' : '' ?>">
        <label for="password"><?= H::e(t('auth.password')) ?></label>
        <div class="pw">
          <input type="password" id="password" name="password" required autocomplete="current-password">
          <button type="button" class="pw__toggle" data-show="<?= H::e(t('auth.show')) ?>" data-hide="<?= H::e(t('auth.hide')) ?>" aria-label="<?= H::e(t('auth.show_password')) ?>"><?= H::e(t('auth.show')) ?></button>
        </div>
        <small class="error-msg"><?= H::e($errors['password'] ?? t('auth.password_required')) ?></small>
      </div>

      <div class="form__row"><span></span><a href="/mot-de-passe-oublie" class="link-arrow"><?= H::e(t('auth.forgot_password')) ?></a></div>

      <button type="submit" class="btn btn--block"><?= H::e(t('auth.sign_in_button')) ?></button>
    </form>

    <p class="auth__foot"><?= H::e(t('auth.no_account')) ?> <a href="/inscription"><b><?= H::e(t('auth.create_account')) ?></b></a></p>
  </div>
</main>