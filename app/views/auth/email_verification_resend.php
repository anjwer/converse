<?php
use app\helpers\Auth;
use app\helpers\Html as H;
$email = $email ?? '';
$errors = $errors ?? [];
?>
<main class="auth">
  <div class="auth__box">
    <nav class="breadcrumb"><a href="/">Home</a> / <a href="/connexion">Sign in</a> / <span>Resend verification link</span></nav>
    <h1>Resend verification link</h1>
    <p class="auth__sub">Enter the account e-mail address. If verification is needed, a new link will be sent.</p>
    <form class="form" method="post" action="/verification-email/renvoi">
      <input type="hidden" name="csrf" value="<?= H::e(Auth::csrfToken()) ?>">
      <div class="field <?= isset($errors['email']) ? 'invalid' : '' ?>">
        <label for="email">E-mail</label>
        <input type="email" id="email" name="email" required autocomplete="email" value="<?= H::e($email) ?>">
        <?php if (isset($errors['email'])): ?><small class="error-msg"><?= H::e($errors['email']) ?></small><?php endif; ?>
      </div>
      <button type="submit" class="btn btn--block">Send link</button>
    </form>
    <p class="auth__foot"><a href="/connexion">Back to sign in</a></p>
  </div>
</main>
