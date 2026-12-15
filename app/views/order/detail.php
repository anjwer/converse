<?php
use app\helpers\Auth;

$e = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$statusLabels = [
  'draft'     => t('order.status.draft'),
  'validated' => t('order.status.validated'),
  'delivered' => t('order.status.delivered'),
  'cancelled' => t('order.status.cancelled'),
];
$statusLabel = fn($status) => $statusLabels[$status] ?? $status;
$orderDate = new DateTimeImmutable($order['date_order']);
?>
<main class="container page-block">
  <nav class="breadcrumb">
    <a href="/converse"><?= $e(t('nav.home')) ?></a> /
    <a href="<?= $e($basePath) ?>"><?= $isManager ? $e(t('order.all_orders')) : $e(t('order.my_orders')) ?></a> /
    <span><?= $e(t('order.order_number', ['id' => (int) $order['id']])) ?></span>
  </nav>

  <div class="page-head">
    <div>
      <h1 class="page-title"><?= $e(t('order.order_number', ['id' => (int) $order['id']])) ?></h1>
      <p class="page-sub"><?= $e($orderDate->format('d/m/Y H:i')) ?> ·
        <span class="order-status order-status--<?= $e($order['status']) ?>">
          <?= $e($statusLabels[$order['status']] ?? $order['status']) ?>
        </span>
      </p>
    </div>
    <?php if (!$isManager && $order['status'] === 'draft'): ?>
      <div class="page-head__actions">
        <a class="btn btn--outline" href="/cart/<?= (int) $order['id'] ?>/edit"><?= $e(t('order.edit_order')) ?></a>

        <form class="inline-form" method="post" action="/cart/<?= (int) $order['id'] ?>/status">
          <input type="hidden" name="csrf" value="<?= $e(Auth::csrfToken()) ?>">
          <input type="hidden" name="status" value="validated">
          <button type="submit" class="btn"><?= $e(t('order.mark_validated')) ?></button>
        </form>
      </div>
    <?php elseif ($isManager): ?>
      <div class="page-head__actions">
        <?php if ($order['status'] === 'draft'): ?>
          <form class="inline-form" method="post" action="/orders/<?= (int) $order['id'] ?>/cancel"
            data-confirm="<?= $e(t('order.confirm_cancel_draft')) ?>">
            <input type="hidden" name="csrf" value="<?= $e(Auth::csrfToken()) ?>">
            <button type="submit" class="btn btn--outline link-btn--danger"><?= $e(t('order.cancel_order')) ?></button>
          </form>
        <?php endif; ?>
        <?php if ($order['status'] === 'cancelled'): ?>
          <form class="inline-form" method="post" action="/orders/<?= (int) $order['id'] ?>/delete"
            data-confirm="<?= $e(t('order.confirm_remove_cancelled')) ?>">
            <input type="hidden" name="csrf" value="<?= $e(Auth::csrfToken()) ?>">
            <button type="submit" class="btn btn--outline link-btn--danger"><?= $e(t('order.remove_order')) ?></button>
          </form>
        <?php endif; ?>
        <form class="inline-form" method="post" action="/orders/<?= (int) $order['id'] ?>/delete"
          data-confirm="Move this order to the trash? Its data will be retained.">
          <input type="hidden" name="csrf" value="<?= $e(Auth::csrfToken()) ?>">
          <button type="submit" class="btn btn--outline link-btn--danger">Remove order</button>
        </form>
      </div>
    <?php endif; ?>
  </div>

  <div class="cart order-detail">
    <section>
      <h2><?= $e(t('order.customer_label', ['name' => $order['customer_name']])) ?></h2>
      <p><?= $e($order['customer_email'] ?: t('order.no_email')) ?></p>
      <p><?= $e($order['customer_contact'] ?: t('order.no_contact')) ?></p>

      <h2><?= $e(t('order.items')) ?></h2>
      <?php if (!$items): ?>
        <p><?= $e(t('order.no_items')) ?></p>
      <?php else: ?>
        <?php foreach ($items as $item): ?>
          <article class="order-line-item">
            <div>
              <h3><?= $e($item['model_name']) ?></h3>
              <p><?= $e($item['color_name']) ?> · <?= $e(t('order.size_label', ['size' => $item['size']])) ?></p>
              <p><?= (int) $item['quantity'] ?> × <?= number_format((float) $item['unit_price'], 2, ',', ' ') ?> €</p>
            </div>
            <strong><?= number_format((int) $item['quantity'] * (float) $item['unit_price'], 2, ',', ' ') ?> €</strong>
          </article>
        <?php endforeach; ?>
      <?php endif; ?>

      <h2><?= $e(t('order.status_history')) ?></h2>
      <?php if (!$history): ?>
        <p><?= $e(t('order.no_history')) ?></p>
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
              <?= $e(t('order.history_by', ['user' => $change['user_name'] ?? t('order.deleted_user')])) ?>
            </li>
          <?php endforeach; ?>
        </ol>
      <?php endif; ?>
    </section>

    <aside class="summary">
      <h2><?= $e(t('order.summary')) ?></h2>
      <div class="row">
        <span><?= $e(t('order.subtotal')) ?></span>
        <span><?= number_format((float) $order['total'], 2, ',', ' ') ?> €</span>
      </div>
      <div class="row"><span><?= $e(t('order.shipping')) ?></span><span><?= $e(t('order.free')) ?></span></div>
      <div class="row total">
        <span><?= $e(t('order.total')) ?></span>
        <span><?= number_format((float) $order['total'], 2, ',', ' ') ?> €</span>
      </div>
    </aside>
  </div>

  <p><a class="link-arrow" href="<?= $e($basePath) ?>"><?= $isManager ? $e(t('order.back_all')) : $e(t('order.back_mine')) ?></a></p>
</main>