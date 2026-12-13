<?php
use app\helpers\Auth;
use app\helpers\Html as H;
$errors = $errors ?? [];
?>
<main class="auth">
  <div class="auth__box">
    <nav class="breadcrumb"><a href="/converse">Home</a> / <span>Change password</span></nav>
    <h1>Mot de passe</h1>
    <p class="auth__sub">Signed in as <b><?= H::e(Auth::user()['name']) ?></b> (<?= H::e(Auth::role()) ?>).</p>

    <form class="form" id="form-password" method="post" action="/mot-de-passe" data-validate novalidate>
      <input type="hidden" name="csrf" value="<?= H::e(Auth::csrfToken()) ?>">

      <div class="field <?= isset($errors['current']) ? 'invalid' : '' ?>">
        <label for="current">Mot de passe actuel</label>
        <input type="password" id="current" name="current" required autocomplete="current-password">
        <small class="error-msg"><?= H::e($errors['current'] ?? 'Saisissez votre mot de passe actuel.') ?></small>
      </div>

      <div class="field <?= isset($errors['password']) ? 'invalid' : '' ?>">
        <label for="password">Nouveau mot de passe</label>
        <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password">
        <small class="error-msg"><?= H::e($errors['password'] ?? 'Password must be at least 8 characters.') ?></small>
      </div>

      <div class="field <?= isset($errors['password2']) ? 'invalid' : '' ?>">
        <label for="password2">Confirmer le nouveau mot de passe</label>
        <input type="password" id="password2" name="password2" data-match="#password" required autocomplete="new-password">
        <small class="error-msg"><?= H::e($errors['password2'] ?? 'Les mots de passe ne correspondent pas.') ?></small>
      </div>

      <button type="submit" class="btn btn--block">Modifier le mot de passe</button>
    </form>
  </div>
</main>
