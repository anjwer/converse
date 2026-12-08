<?php
$e = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$value = fn($key) => $e($values[$key] ?? '');
?>
<main class="auth">
  <div class="auth__box">
    <h1><?= $e($formTitle) ?></h1>
    <p class="auth__sub">Enter the customer's contact details.</p>

    <form class="form" method="post" action="<?= $e($action) ?>">
      <div class="field <?= isset($errors['name']) ? 'invalid' : '' ?>">
        <label for="customer-name">Name</label>
        <input type="text" id="customer-name" name="name" maxlength="100"
          value="<?= $value('name') ?>" required autocomplete="name">
        <?php if (isset($errors['name'])): ?>
          <small class="error-msg"><?= $e($errors['name']) ?></small>
        <?php endif; ?>
      </div>

      <div class="field <?= isset($errors['email']) ? 'invalid' : '' ?>">
        <label for="customer-email">Email address (optional)</label>
        <input type="email" id="customer-email" name="email" maxlength="254"
          value="<?= $value('email') ?>" autocomplete="email">
        <?php if (isset($errors['email'])): ?>
          <small class="error-msg"><?= $e($errors['email']) ?></small>
        <?php endif; ?>
      </div>

      <div class="field <?= isset($errors['contact']) ? 'invalid' : '' ?>">
        <label for="customer-contact">Contact (optional)</label>
        <input type="text" id="customer-contact" name="contact" maxlength="100"
          value="<?= $value('contact') ?>" autocomplete="tel">
        <?php if (isset($errors['contact'])): ?>
          <small class="error-msg"><?= $e($errors['contact']) ?></small>
        <?php endif; ?>
      </div>

      <div class="form__actions">
        <button type="submit" class="btn"><?= $e($submitLabel) ?></button>
        <a href="<?= $e($cancelUrl) ?>" class="btn btn--outline">Cancel</a>
      </div>
    </form>
  </div>
</main>
