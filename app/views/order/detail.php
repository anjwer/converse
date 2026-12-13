<?php
$e = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$statusLabels = [
  'draft' => 'draft',
  'validated' => 'validated',
  'delivered' => 'Delivered',
  'cancelled' => 'Cancelled',
];
$statusLabel = fn($status) => $statusLabels[$status] ?? $status;
$orderDate = new DateTimeImmutable($order['date_order']);
use app\helpers\Auth;
?>
<main class="container page-block">
  <nav class="breadcrumb">
    <a href="/converse">Home</a> / <a href="<?= $e($basePath) ?>"><?= $isManager ? 'All orders' : 'My orders' ?></a> / <span>Order #<?= (int) $order['id'] ?></span>
  </nav>

  <div class="page-head">
    <div>
      <h1 class="page-title">Order #<?= (int) $order['id'] ?></h1>
      <p class="page-sub"><?= $e($orderDate->format('d/m/Y H:i')) ?> ·
        <span class="order-status order-status--<?= $e($order['status']) ?>">
          <?= $e($statusLabels[$order['status']] ?? $order['status']) ?>
        </span>
      </p>
    </div>
    <?php if (!$isManager && $order['status'] === 'draft'): ?>
      <div class="page-head__actions">
        <a class="btn btn--outline" href="/cart/<?= (int) $order['id'] ?>/edit">Edit order</a>

        <form class="inline-form" method="post" action="/cart/<?= (int) $order['id'] ?>/status">
          <input type="hidden" name="csrf" value="<?= $e(Auth::csrfToken()) ?>">
          <input type="hidden" name="status" value="validated">
          <button type="submit" class="btn">Mark as validated</button>
        </form>

      </div>
    <?php elseif ($isManager): ?>
      <div class="page-head__actions">
        <?php if ($order['status'] === 'draft'): ?>
          <form class="inline-form" method="post" action="/orders/<?= (int) $order['id'] ?>/cancel"
            data-confirm="Cancel this draft order? This cannot be undone.">
            <input type="hidden" name="csrf" value="<?= $e(Auth::csrfToken()) ?>">
            <button type="submit" class="btn btn--outline link-btn--danger">Cancel order</button>
          </form>
        <?php endif; ?>
        <?php if ($order['status'] === 'cancelled'): ?>
          <form class="inline-form" method="post" action="/orders/<?= (int) $order['id'] ?>/delete"
            data-confirm="Remove this cancelled order from the active list? Its data will be retained.">
            <input type="hidden" name="csrf" value="<?= $e(Auth::csrfToken()) ?>">
            <button type="submit" class="btn btn--outline link-btn--danger">Remove order</button>
          </form>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>

  <div class="cart order-detail">
    <section>
      <h2>Customer: <?= $e($order['customer_name']) ?></h2>
      <p><?= $e($order['customer_email'] ?: 'No email provided') ?></p>
      <p><?= $e($order['customer_contact'] ?: 'No contact provided') ?></p>

      <h2>Items</h2>
      <?php if (!$items): ?>
        <p>This order has no items.</p>
      <?php else: ?>
        <?php foreach ($items as $item): ?>
          <article class="order-line-item">
            <div>
              <h3><?= $e($item['model_name']) ?></h3>
              <p><?= $e($item['color_name']) ?> · Size <?= $e($item['size']) ?></p>
              <p><?= (int) $item['quantity'] ?> × <?= number_format((float) $item['unit_price'], 2, ',', ' ') ?> €</p>
            </div>
            <strong><?= number_format((int) $item['quantity'] * (float) $item['unit_price'], 2, ',', ' ') ?> €</strong>
          </article>
        <?php endforeach; ?>
      <?php endif; ?>

      <h2>Status history</h2>
      <?php if (!$history): ?>
        <p>No status changes recorded.</p>
      <?php else: ?>
        <ol class="order-status-history">
          <?php foreach ($history as $change): ?>
            <?php $changedAt = new DateTimeImmutable($change['changed_at']); ?>
            <li>
              <time datetime="<?= $e($changedAt->format(DateTimeInterface::ATOM)) ?>">
                <?= $e($changedAt->format('d/m/Y H:i')) ?>
              </time>
              — <?= $e($statusLabel($change['old_status'])) ?>
              → <?= $e($statusLabel($change['new_status'])) ?>
              by <?= $e($change['user_name'] ?? 'Deleted user') ?>
            </li>
          <?php endforeach; ?>
        </ol>
      <?php endif; ?>
    </section>

    <aside class="summary">
      <h2>Order summary</h2>
      <div class="row">
        <span>Subtotal</span>
        <span><?= number_format((float) $order['total'], 2, ',', ' ') ?> €</span>
      </div>
      <div class="row"><span>Shipping</span><span>Free</span></div>
      <div class="row total">
        <span>Total</span>
        <span><?= number_format((float) $order['total'], 2, ',', ' ') ?> €</span>
      </div>
    </aside>
  </div>

  <p><a class="link-arrow" href="<?= $e($basePath) ?>"><?= $isManager ? 'Back to all orders' : 'Back to my orders' ?></a></p>
</main>