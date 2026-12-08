<?php
$e = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$statusLabels = [
  'pending' => 'Pending',
  'paid' => 'Paid',
  'cancelled' => 'Cancelled',
];
?>
<main class="container page-block">
  <nav class="breadcrumb"><a href="/converse">Home</a> / <span>Orders</span></nav>

  <div class="page-head">
    <div>
      <h1 class="page-title">My orders</h1>
      <p class="page-sub">Orders created by your account.</p>
    </div>
    <a class="btn" href="/cart/new">New cart</a>
  </div>

  <?php if (!$orders): ?>
    <p>You have not created any orders yet.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>Order</th>
            <th>Date</th>
            <th>Customer</th>
            <th>Status</th>
            <th>Items</th>
            <th>Total</th>
            <th class="table__actions">Details</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($orders as $order): ?>
            <tr>
              <td>#<?= (int) $order['id'] ?></td>
              <td><?= $e((new DateTimeImmutable($order['date_order']))->format('d/m/Y H:i')) ?></td>
              <td><?= $e($order['customer_name']) ?></td>
              <td>
                <span class="order-status order-status--<?= $e($order['status']) ?>">
                  <?= $e($statusLabels[$order['status']] ?? $order['status']) ?>
                </span>
              </td>
              <td><?= (int) $order['line_count'] ?></td>
              <td><?= number_format((float) $order['total'], 2, ',', ' ') ?> €</td>
              <td class="table__actions">
                <a href="/cart/<?= (int) $order['id'] ?>">Read</a>
                <?php if ($order['status'] === 'pending'): ?>
                  · <a href="/cart/<?= (int) $order['id'] ?>/edit">Edit</a>
                  ·
                  <form class="inline-form" method="post" action="/cart/<?= (int) $order['id'] ?>/status">
                    <input type="hidden" name="csrf" value="<?= $e(\app\helpers\Auth::csrfToken()) ?>">
                    <input type="hidden" name="status" value="paid">
                    <button type="submit" class="link-btn">Mark paid</button>
                  </form>
                  ·
                  <form class="inline-form" method="post" action="/cart/<?= (int) $order['id'] ?>/status"
                    data-confirm="Cancel this order?">
                    <input type="hidden" name="csrf" value="<?= $e(\app\helpers\Auth::csrfToken()) ?>">
                    <input type="hidden" name="status" value="cancelled">
                    <button type="submit" class="link-btn link-btn--danger">Cancel</button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</main>