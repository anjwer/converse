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
    <nav class="breadcrumb"><a href="/converse"><?= H::e(t('nav.home')) ?></a> / <a href="/clients"><?= H::e(t('nav.customers')) ?></a></nav>
    <h1><?= $isEdit ? H::e(t('customer.update_title')) : H::e(t('customer.new_title')) ?></h1>

    <form class="form" id="form-customer" method="post" action="<?= H::e($action) ?>"
      <?php if (!$isEdit): ?>
        data-network-retry
        data-offline-message="<?= H::e(t('network.offline')) ?>"
        data-online-message="<?= H::e(t('network.online')) ?>"
        data-response-message="<?= H::e(t('network.response_unknown')) ?>"
        data-retry-label="<?= H::e(t('network.retry')) ?>"
        data-sending-label="<?= H::e(t('network.sending')) ?>"
      <?php endif; ?>>
      <input type="hidden" name="csrf" value="<?= H::e(Auth::csrfToken()) ?>">
      <?php if (!$isEdit): ?>
        <input type="hidden" name="submission_key" value="<?= H::e($submissionKey) ?>">
      <?php endif; ?>

      <div class="field <?= isset($errors['name']) ? 'invalid' : '' ?>">
        <label for="name"><?= H::e(t('customer.name')) ?></label>
        <input type="text" id="name" name="name" value="<?= H::e($old['name'] ?? '') ?>" required maxlength="120" placeholder="<?= H::e(t('customer.name_placeholder')) ?>">
        <?php if (isset($errors['name'])): ?>
          <small class="error-msg"><?= H::e($errors['name']) ?></small>
        <?php endif; ?>
      </div>

      <div class="field <?= isset($errors['contact']) ? 'invalid' : '' ?>">
        <label for="contact"><?= H::e(t('customer.contact')) ?></label>
        <input type="text" id="contact" name="contact" value="<?= H::e($old['contact'] ?? '') ?>" maxlength="11" placeholder="<?= H::e(t('customer.contact_placeholder')) ?>">
        <?php if (isset($errors['contact'])): ?>
          <small class="error-msg"><?= H::e($errors['contact']) ?></small>
        <?php endif; ?>
      </div>

      <div class="field <?= isset($errors['email']) ? 'invalid' : '' ?>">
        <label for="email"><?= H::e(t('customer.email_optional')) ?></label>
        <input type="email" id="email" name="email" value="<?= H::e($old['email'] ?? '') ?>">
        <?php if (isset($errors['email'])): ?>
          <small class="error-msg"><?= H::e($errors['email']) ?></small>
        <?php endif; ?>
      </div>

      <button type="submit" class="btn btn--block"><?= $isEdit ? H::e(t('customer.save')) : H::e(t('customer.create_button')) ?></button>
    </form>

    <p class="auth__foot"><a href="<?= $isEdit ? '/clients/' . (int) $customer->id : '/clients' ?>"><?= H::e(t('common.cancel')) ?></a></p>
  </div>
</main>