<?php
use app\helpers\Auth;
use app\helpers\Html as H;
$errors = $errors ?? [];
$old = $old ?? [];
?>
<main class="auth">
  <div class="auth__box">
    <nav class="breadcrumb"><a href="/"><?= H::e(t('nav.home')) ?></a> / <span><?= H::e(t('auth.create_account')) ?></span></nav>
    <h1><?= H::e(t('auth.create_account')) ?></h1>
    <p class="auth__sub"><?= H::e(t('auth.signup_sub')) ?></p>

    <?php if (!empty($errors['global'])): ?>
      <div class="flash flash--error"><?= H::e($errors['global']) ?></div>
    <?php endif; ?>

    <form class="form" id="form-register" method="post" action="/inscription" data-validate novalidate>
      <input type="hidden" name="csrf" value="<?= H::e(Auth::csrfToken()) ?>">

      <div class="form__grid">
        <div class="field <?= isset($errors['prenom']) ? 'invalid' : '' ?>">
          <label for="prenom"><?= H::e(t('auth.first_name')) ?></label>
          <input type="text" id="prenom" name="prenom" value="<?= H::e($old['prenom'] ?? '') ?>" required maxlength="60" autocomplete="given-name">
          <small class="error-msg"><?= H::e($errors['prenom'] ?? t('auth.required')) ?></small>
        </div>
        <div class="field <?= isset($errors['nom']) ? 'invalid' : '' ?>">
          <label for="nom"><?= H::e(t('auth.last_name')) ?></label>
          <input type="text" id="nom" name="nom" value="<?= H::e($old['nom'] ?? '') ?>" required maxlength="60" autocomplete="family-name">
          <small class="error-msg"><?= H::e($errors['nom'] ?? t('auth.required')) ?></small>
        </div>
      </div>

      <div class="field <?= isset($errors['email']) ? 'invalid' : '' ?>">
        <label for="email"><?= H::e(t('auth.email')) ?></label>
        <input type="email" id="email" name="email" value="<?= H::e($old['email'] ?? '') ?>" required autocomplete="email">
        <small class="error-msg"><?= H::e($errors['email'] ?? t('auth.email_invalid')) ?></small>
      </div>

      <div class="field <?= isset($errors['password']) ? 'invalid' : '' ?>">
        <label for="password"><?= H::e(t('auth.password')) ?></label>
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

      <div class="field <?= isset($errors['terms']) ? 'invalid' : '' ?>">
        <label class="check"><input type="checkbox" name="terms" value="1" required> <?= H::e(t('auth.accept_terms')) ?> <a href="#"><u><?= H::e(t('auth.terms_link')) ?></u></a></label>
        <small class="error-msg"><?= H::e($errors['terms'] ?? t('auth.terms_required')) ?></small>
      </div>

      <button type="submit" class="btn btn--block"><?= H::e(t('auth.create_account_button')) ?></button>
    </form>

    <p class="auth__foot"><?= H::e(t('auth.already_account')) ?> <a href="/connexion"><b><?= H::e(t('auth.sign_in')) ?></b></a></p>
  </div>
</main>