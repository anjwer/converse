<?php
use app\helpers\Auth;
use app\helpers\Html as H;
?>
<main class="auth">
  <div class="auth__box">
    <nav class="breadcrumb"><a href="/">Home</a> / <a href="/connexion">Sign in</a> / <span>E-mail verification</span></nav>
    <h1>Verify your e-mail</h1>
    <?php if ($valid): ?>
      <p class="auth__sub">Confirm this e-mail address to activate the account or apply the pending address change.</p>
      <form class="form" method="post" action="/verification-email">
        <input type="hidden" name="csrf" value="<?= H::e(Auth::csrfToken()) ?>">
        <input type="hidden" name="token" value="<?= H::e($token) ?>">
        <button type="submit" class="btn btn--block">Confirm e-mail address</button>
      </form>
    <?php else: ?>
      <p class="flash flash--error" role="alert">This verification link is invalid, expired, or already used.</p>
      <p><a href="/verification-email/renvoi">Request another link</a></p>
    <?php endif; ?>
    <p class="auth__foot"><a href="/connexion">Back to sign in</a></p>
  </div>
</main>
