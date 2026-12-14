<?php
use app\helpers\Auth;
use app\helpers\Html as H;
$canWrite = Auth::hasRole([Auth::ROLE_EMPLOYEE]);
?>
<main class="container page-block">
  <nav class="breadcrumb"><a href="/converse"><?= H::e(t('nav.home')) ?></a> / <a href="/clients"><?= H::e(t('nav.customers')) ?></a> / <span><?= H::e($customer->name) ?></span></nav>

  <div class="page-head">
    <h1 class="page-title"><?= H::e($customer->name) ?></h1>
    <?php if ($canWrite): ?>
      <div class="page-head__actions">
        <a href="/clients/<?= (int) $customer->id ?>/modifier" class="btn btn--outline"><?= H::e(t('common.update')) ?></a>
        <form method="post" action="/clients/<?= (int) $customer->id ?>/supprimer" class="inline-form"
              data-confirm="<?= H::e(t('customer.delete_confirm', ['name' => $customer->name])) ?>">
          <input type="hidden" name="csrf" value="<?= H::e(Auth::csrfToken()) ?>">
          <button type="submit" class="btn btn--outline"><?= H::e(t('common.delete')) ?></button>
        </form>
      </div>
    <?php endif; ?>
  </div>

  <dl class="details">
    <dt><?= H::e(t('customer.identifiers')) ?></dt><dd>#<?= (int) $customer->id ?></dd>
    <dt><?= H::e(t('customer.contact_number')) ?></dt><dd><?= H::e($customer->contact ?? '—') ?></dd>
    <dt><?= H::e(t('customer.email')) ?></dt><dd><?= H::e($customer->email ?? '—') ?></dd>
  </dl>

  <p><a href="/clients" class="link-arrow">← <?= H::e(t('customer.back_to_list')) ?></a></p>
</main>