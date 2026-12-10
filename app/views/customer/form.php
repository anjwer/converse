<?php
use app\helpers\Auth;
use app\helpers\Html as H;
$errors = $errors ?? [];
$old = $old ?? [];
$isEdit = !empty($customer);
$action = $isEdit ? '/clients/' . (int) $customer->id . '/modifier' : '/clients/nouveau';
?>
<main class="auth">
  <div class="auth__box">
    <nav class="breadcrumb"><a href="/converse">Home</a> / <a href="/clients">Customers</a></nav>
    <h1><?= $isEdit ? 'Update customer' : 'New Customer' ?></h1>

    <form class="form" id="form-customer" method="post" action="<?= H::e($action) ?>">
      <input type="hidden" name="csrf" value="<?= H::e(Auth::csrfToken()) ?>">

      <div class="field <?= isset($errors['name']) ? 'invalid' : '' ?>">
        <label for="name">Name</label>
        <input type="text" id="name" name="name" value="<?= H::e($old['name'] ?? '') ?>" required maxlength="120" placeholder="Your name">
        <?php if (isset($errors['name'])): ?>
          <small class="error-msg"><?= H::e($errors['name']) ?></small>
        <?php endif; ?>
      </div>

      <div class="field <?= isset($errors['contact']) ? 'invalid' : '' ?>">
        <label for="contact">Phone number</label>
        <input type="text" id="contact" name="contact" value="<?= H::e($old['contact'] ?? '') ?>" maxlength="11" placeholder="+261XXXXXXX">
        <?php if (isset($errors['contact'])): ?>
          <small class="error-msg"><?= H::e($errors['contact']) ?></small>
        <?php endif; ?>
      </div>

      <div class="field <?= isset($errors['email']) ? 'invalid' : '' ?>">
        <label for="email">E-mail address (optional)</label>
        <input type="email" id="email" name="email" value="<?= H::e($old['email'] ?? '') ?>">
        <?php if (isset($errors['email'])): ?>
          <small class="error-msg"><?= H::e($errors['email']) ?></small>
        <?php endif; ?>
      </div>

      <button type="submit" class="btn btn--block"><?= $isEdit ? 'Save' : 'Create customer' ?></button>
    </form>

    <p class="auth__foot"><a href="<?= $isEdit ? '/clients/' . (int) $customer->id : '/clients' ?>">Annuler</a></p>
  </div>
</main>
