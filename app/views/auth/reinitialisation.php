<?php
use app\helpers\Auth;
use app\helpers\Html as H;
$errors = $errors ?? [];
$valid = $valid ?? false;
?>
<main class="auth">
  <div class="auth__box">
    <nav class="breadcrumb"><a href="/">Home</a> / <a href="/connexion">Sign in</a> / <span>Reset password</span></nav>
    <h1>Nouveau mot de passe</h1>

    <?php if (!$valid): ?>
      <div class="flash flash--error">This link is invalid or has expired. Reset links are valid for 60 minutes and can only be used once.</div>
      <a href="/mot-de-passe-oublie" class="btn btn--block">Demander un nouveau lien</a>
    <?php else: ?>
      <p class="auth__sub">Choose a new password (at least 8 characters).</p>

      <form class="form" id="form-reset" method="post" action="/reinitialisation" data-validate novalidate>
        <input type="hidden" name="csrf" value="<?= H::e(Auth::csrfToken()) ?>">
        <input type="hidden" name="token" value="<?= H::e($token) ?>">

        <div class="field <?= isset($errors['password']) ? 'invalid' : '' ?>">
          <label for="password">Nouveau mot de passe</label>
          <div class="pw">
            <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password">
            <button type="button" class="pw__toggle" data-show="Afficher" data-hide="Masquer" aria-label="Afficher le mot de passe">Afficher</button>
          </div>
          <small class="error-msg"><?= H::e($errors['password'] ?? 'Password must be at least 8 characters.') ?></small>
        </div>

        <div class="field <?= isset($errors['password2']) ? 'invalid' : '' ?>">
          <label for="password2">Confirmer le mot de passe</label>
          <input type="password" id="password2" name="password2" data-match="#password" required autocomplete="new-password">
          <small class="error-msg"><?= H::e($errors['password2'] ?? 'Les mots de passe ne correspondent pas.') ?></small>
        </div>

        <button type="submit" class="btn btn--block">Enregistrer le mot de passe</button>
      </form>
    <?php endif; ?>
  </div>
</main>
