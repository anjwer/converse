<?php
use app\helpers\Auth;
use app\helpers\Html as H;
$errors = $errors ?? [];
$old = $old ?? [];
?>
<main class="auth">
  <div class="auth__box">
    <nav class="breadcrumb"><a href="/">Home</a> / <a href="/connexion">Sign in</a> / <span>Forgot password</span></nav>
    <h1>Forgot password</h1>
    <p class="auth__sub">Saisissez l'adresse e-mail de votre compte : nous vous enverrons un lien pour choisir un nouveau mot de passe.</p>

    <form class="form" id="form-forgot" method="post" action="/mot-de-passe-oublie" data-validate novalidate>
      <input type="hidden" name="csrf" value="<?= H::e(Auth::csrfToken()) ?>">

      <div class="field <?= isset($errors['email']) ? 'invalid' : '' ?>">
        <label for="email">Adresse e-mail</label>
        <input type="email" id="email" name="email" value="<?= H::e($old['email'] ?? '') ?>" placeholder="vous@exemple.com" required autocomplete="email">
        <small class="error-msg"><?= H::e($errors['email'] ?? 'Saisissez une adresse e-mail valide.') ?></small>
      </div>

      <button type="submit" class="btn btn--block">Envoyer le lien</button>
    </form>

    <p class="auth__foot"><a href="/connexion"><b>Back to sign in</b></a></p>
  </div>
</main>
