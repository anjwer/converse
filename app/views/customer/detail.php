<?php
$e = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<main class="container customer-page">
  <nav class="breadcrumb">
    <a href="/">Home</a> / <a href="/customers">Customers</a> / <span><?= $e($customer->name) ?></span>
  </nav>

  <div class="page-heading">
    <div>
      <h1 class="page-title"><?= $e($customer->name) ?></h1>
      <p class="page-sub">Customer details</p>
    </div>
    <div class="customer-detail-actions">
      <a href="/customers/<?= (int) $customer->id ?>/edit" class="btn">Edit customer</a>
      <?php if ($orderCount === 0): ?>
        <form method="post" action="/customers/<?= (int) $customer->id ?>/delete"
          data-confirm="Delete this customer? This action cannot be undone.">
          <button type="submit" class="btn btn--outline">Delete customer</button>
        </form>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($saved): ?>
    <p class="customer-notice" role="status">Customer saved.</p>
  <?php endif; ?>
  <?php if ($error): ?>
    <p class="customer-error" role="alert"><?= $e($error) ?></p>
  <?php endif; ?>

  <section class="customer-details">
    <dl>
      <div>
        <dt>Email address</dt>
        <dd><?= $e($customer->email ?: 'Not provided') ?></dd>
      </div>
      <div>
        <dt>Contact</dt>
        <dd><?= $e($customer->contact ?: 'Not provided') ?></dd>
      </div>
      <div>
        <dt>Orders</dt>
        <dd><?= (int) $orderCount ?></dd>
      </div>
    </dl>
    <?php if ($orderCount > 0): ?>
      <p class="customer-note">This customer has orders, so the record cannot be deleted.</p>
    <?php endif; ?>
  </section>

  <p><a class="link-arrow" href="/customers">Back to customers</a></p>
</main>
