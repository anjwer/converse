<?php
use app\helpers\Auth;
use app\helpers\Html as H;
$values = $values ?? ['name' => $user->name, 'email' => $user->email];
?>
<main class="container page-block">
  <nav class="breadcrumb"><a href="/converse">Home</a> / <span>My profile</span></nav>
  <div class="page-head">
    <h1 class="page-title">My profile</h1>
  </div>
  <?php if (isset($errors['global'])): ?>
    <p class="flash flash--error" role="alert"><?= H::e($errors['global']) ?></p>
  <?php endif; ?>
  <dl class="details">
    <dt>Role</dt><dd><?= H::e(Auth::role()) ?></dd>
  </dl>
  <form class="form" method="post" action="/profile" style="max-width: 520px;">
    <input type="hidden" name="csrf" value="<?= H::e(Auth::csrfToken()) ?>">
    <div class="field <?= isset($errors['name']) ? 'invalid' : '' ?>">
      <label for="name">Name</label>
      <input type="text" id="name" name="name" maxlength="120" required value="<?= H::e($values['name'] ?? '') ?>">
      <?php if (isset($errors['name'])): ?><small class="error-msg"><?= H::e($errors['name']) ?></small><?php endif; ?>
    </div>
    <div class="field <?= isset($errors['email']) ? 'invalid' : '' ?>">
      <label for="email">E-mail</label>
      <input type="email" id="email" name="email" required value="<?= H::e($values['email'] ?? '') ?>">
      <?php if (isset($errors['email'])): ?><small class="error-msg"><?= H::e($errors['email']) ?></small><?php endif; ?>
    </div>
    <h2>Change password (optional)</h2>
    <div class="field <?= isset($errors['current_password']) ? 'invalid' : '' ?>">
      <label for="current_password">Current password</label>
      <input type="password" id="current_password" name="current_password" autocomplete="current-password">
      <?php if (isset($errors['current_password'])): ?><small class="error-msg"><?= H::e($errors['current_password']) ?></small><?php endif; ?>
    </div>
    <div class="field <?= isset($errors['new_password']) ? 'invalid' : '' ?>">
      <label for="new_password">New password</label>
      <input type="password" id="new_password" name="new_password" minlength="8" autocomplete="new-password">
      <?php if (isset($errors['new_password'])): ?><small class="error-msg"><?= H::e($errors['new_password']) ?></small><?php endif; ?>
    </div>
    <div class="field <?= isset($errors['password_confirmation']) ? 'invalid' : '' ?>">
      <label for="password_confirmation">Confirm new password</label>
      <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password">
      <?php if (isset($errors['password_confirmation'])): ?><small class="error-msg"><?= H::e($errors['password_confirmation']) ?></small><?php endif; ?>
    </div>
    <button type="submit" class="btn">Save changes</button>
  </form>
</main>
