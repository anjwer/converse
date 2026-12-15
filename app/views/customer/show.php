<?php
use app\helpers\Auth;
use app\helpers\Html as H;
$canWrite = Auth::hasRole([Auth::ROLE_EMPLOYEE]);
?>
<main class="container page-block">
  <nav class="breadcrumb"><a href="/converse">Home</a> / <a href="/clients">Customers</a> / <span><?= H::e($customer->name) ?></span></nav>

  <div class="page-head">
    <h1 class="page-title"><?= H::e($customer->name) ?></h1>
    <?php if ($canWrite): ?>
      <div class="page-head__actions">
        <a href="/clients/<?= (int) $customer->id ?>/modifier" class="btn btn--outline">Update</a>
        <form method="post" action="/clients/<?= (int) $customer->id ?>/supprimer" class="inline-form"
              data-confirm="Move customer « <?= H::e($customer->name) ?> » to the trash?">
          <input type="hidden" name="csrf" value="<?= H::e(Auth::csrfToken()) ?>">
          <button type="submit" class="btn btn--outline">Delete</button>
        </form>
      </div>
    <?php endif; ?>
  </div>

  <dl class="details">
    <dt>Identifiers</dt><dd>#<?= (int) $customer->id ?></dd>
    <dt>Contact number</dt><dd><?= H::e($customer->contact ?? '—') ?></dd>
    <dt>E-mail</dt><dd><?= H::e($customer->email ?? '—') ?></dd>
  </dl>

  <p><a href="/clients" class="link-arrow">← Back to customers</a></p>
</main>
