<?php
use app\helpers\Auth;
use app\helpers\Html as H;
$errors = $errors ?? [];
$old = $old ?? [];
?>
<main class="auth">
  <div class="auth__box">
    <nav class="breadcrumb"><a href="/">Home</a> / <span>Sign in</span></nav>
    <h1>Connexion</h1>
    <p class="auth__sub">Welcome back. Sign in to access your account.</p>

    <?php if (!empty($errors['global'])): ?>
      <div class="flash flash--error"><?= H::e($errors['global']) ?></div>
    <?php endif; ?>
    <?php if (!empty($errors['email_unverified'])): ?>
      <p><a href="/verification-email/renvoi">Resend the verification link</a></p>
    <?php endif; ?>

    <form class="form" id="form-login" method="post" action="/connexion" data-validate novalidate>
      <input type="hidden" name="csrf" value="<?= H::e(Auth::csrfToken()) ?>">

      <div class="field <?= isset($errors['email']) ? 'invalid' : '' ?>">
        <label for="email">Adresse e-mail</label>
        <input type="email" id="email" name="email" value="<?= H::e($old['email'] ?? '') ?>" placeholder="vous@exemple.com" required autocomplete="email">
        <small class="error-msg"><?= H::e($errors['email'] ?? 'Saisissez une adresse e-mail valide.') ?></small>
      </div>

      <div class="field <?= isset($errors['password']) ? 'invalid' : '' ?>">
        <label for="password">Mot de passe</label>
        <div class="pw">
          <input type="password" id="password" name="password" required autocomplete="current-password">
          <button type="button" class="pw__toggle" data-show="Afficher" data-hide="Masquer" aria-label="Afficher le mot de passe">Afficher</button>
        </div>
        <small class="error-msg"><?= H::e($errors['password'] ?? 'Saisissez votre mot de passe.') ?></small>
      </div>

      <div class="form__row"><span></span><a href="/mot-de-passe-oublie" class="link-arrow">Forgot password?</a></div>

      <button type="submit" class="btn btn--block">Se connecter</button>
    </form>

    <p class="auth__foot">Don't have an account? <a href="/inscription"><b>Create an account</b></a></p>
  </div>
</main>
