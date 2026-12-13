<?php
$e = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$statusLabels = [
  'draft' => 'draft',
  'validated' => 'validated',
  'delivered' => 'Delivered',
  'cancelled' => 'Cancelled',
];
$filterParams = [
  'search' => $filters['search'],
  'status' => $filters['status'],
  'date_from' => $filters['date_from'],
  'date_to' => $filters['date_to'],
  'sort' => $filters['sort'],
];
$pageUrl = static fn(int $page): string => $basePath . '?' . http_build_query(array_merge($filterParams, ['page' => $page]));
$hasFilters = $filters['search'] !== '' || $filters['status'] !== ''
  || $filters['date_from'] !== '' || $filters['date_to'] !== '';
$firstResult = $orders['total'] === 0 ? 0 : (($orders['page'] - 1) * $orders['perPage']) + 1;
$lastResult = min($orders['page'] * $orders['perPage'], $orders['total']);
?>
<main class="container page-block">
  <nav class="breadcrumb"><a href="/converse">Home</a> / <span><?= $isManager ? 'All orders' : 'My orders' ?></span></nav>

  <div class="page-head">
    <div>
      <h1 class="page-title"><?= $isManager ? 'All orders' : 'My orders' ?></h1>
      <p class="page-sub"><?= $isManager ? 'Orders created by all employees.' : 'Orders created by your account.' ?></p>
    </div>
    <?php if (!$isManager): ?>
      <a class="btn" href="/cart/new">New order</a>
    <?php endif; ?>
  </div>

  <form id="order-filters" class="dashboard-filters" method="get" action="<?= $e($basePath) ?>">
    <div>
      <label for="order-search">Search order or customer</label>
      <input id="order-search" type="search" name="search" value="<?= $e($filters['search']) ?>"
        autocomplete="off">
    </div>
    <div>
      <label for="order-date-from">From</label>
      <input id="order-date-from" type="date" name="date_from" value="<?= $e($filters['date_from']) ?>">
    </div>
    <div>
      <label for="order-date-to">To</label>
      <input id="order-date-to" type="date" name="date_to" value="<?= $e($filters['date_to']) ?>">
    </div>
    <div>
      <label for="order-status">Status</label>
      <select id="order-status" name="status">
        <option value="">All statuses</option>
        <?php foreach ($statusLabels as $value => $label): ?>
          <option value="<?= $e($value) ?>" <?= $filters['status'] === $value ? 'selected' : '' ?>>
            <?= $e($label) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label for="order-sort">Sort by</label>
      <select id="order-sort" name="sort">
        <option value="date_desc" <?= $filters['sort'] === 'date_desc' ? 'selected' : '' ?>>Newest first</option>
        <option value="date_asc" <?= $filters['sort'] === 'date_asc' ? 'selected' : '' ?>>Oldest first</option>
        <option value="total_desc" <?= $filters['sort'] === 'total_desc' ? 'selected' : '' ?>>Highest total</option>
        <option value="total_asc" <?= $filters['sort'] === 'total_asc' ? 'selected' : '' ?>>Lowest total</option>
      </select>
    </div>
    <button class="btn" type="submit">Apply</button>
    <a href="<?= $e($basePath) ?>">Clear</a>
  </form>

  <p class="catalog-status">
    Showing <?= $firstResult ?>–<?= $lastResult ?> of <?= $orders['total'] ?> orders
  </p>

  <?php if (!$orders['items']): ?>
    <p>
      <?php if ($hasFilters): ?>
        No orders match these filters. <a href="<?= $e($basePath) ?>">Clear filters</a>
      <?php else: ?>
        You have not created any orders yet.
        <?php if (!$isManager): ?><a href="/cart/new">Create your first order</a><?php endif; ?>
      <?php endif; ?>
    </p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>Order</th>
            <th>Date</th>
            <?php if ($isManager): ?><th>Created by</th><?php endif; ?>
            <th>Customer</th>
            <th>Status</th>
            <th>Items</th>
            <th>Total</th>
            <th class="table__actions">Details</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($orders['items'] as $order): ?>
            <tr>
              <td>#<?= (int) $order['id'] ?></td>
              <td><?= $e((new DateTimeImmutable($order['date_order']))->format('d/m/Y H:i')) ?></td>
              <?php if ($isManager): ?><td><?= $e($order['employee_name']) ?></td><?php endif; ?>
              <td><?= $e($order['customer_name']) ?></td>
              <td>
                <span class="order-status order-status--<?= $e($order['status']) ?>">
                  <?= $e($statusLabels[$order['status']] ?? $order['status']) ?>
                </span>
              </td>
              <td><?= (int) $order['line_count'] ?></td>
              <td><?= number_format((float) $order['total'], 2, ',', ' ') ?> €</td>
              <td class="table__actions">
                <a href="<?= $e($basePath) ?>/<?= (int) $order['id'] ?>">Read</a>
                <?php if ($isManager): ?>
                  <?php if ($order['status'] === 'draft'): ?>
                    ·
                    <form class="inline-form" method="post" action="/orders/<?= (int) $order['id'] ?>/cancel"
                      data-confirm="Cancel this draft order?">
                      <input type="hidden" name="csrf" value="<?= $e(\app\helpers\Auth::csrfToken()) ?>">
                      <button type="submit" class="link-btn link-btn--danger">Cancel</button>
                    </form>
                  <?php endif; ?>
                  <?php if ($order['status'] === 'cancelled'): ?>
                    ·
                    <form class="inline-form" method="post" action="/orders/<?= (int) $order['id'] ?>/delete"
                      data-confirm="Remove this order from the active list? Its data will be retained.">
                      <input type="hidden" name="csrf" value="<?= $e(\app\helpers\Auth::csrfToken()) ?>">
                      <button type="submit" class="link-btn link-btn--danger">Remove</button>
                    </form>
                  <?php endif; ?>
                <?php elseif ($order['status'] === 'draft'): ?>
                  · <a href="/cart/<?= (int) $order['id'] ?>/edit">Edit</a>
                  ·
                  <form class="inline-form" method="post" action="/cart/<?= (int) $order['id'] ?>/status">
                    <input type="hidden" name="csrf" value="<?= $e(\app\helpers\Auth::csrfToken()) ?>">
                    <input type="hidden" name="status" value="validated">
                    <button type="submit" class="link-btn">Mark validated</button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>

  <?php if ($orders['pages'] > 1): ?>
    <nav class="pagination" aria-label="Order pages">
      <?php if ($orders['page'] > 1): ?>
        <a href="<?= $e($pageUrl($orders['page'] - 1)) ?>" aria-label="Previous page">‹</a>
      <?php endif; ?>
      <?php for ($page = 1; $page <= $orders['pages']; $page++): ?>
        <a href="<?= $e($pageUrl($page)) ?>"
          class="<?= $page === $orders['page'] ? 'active' : '' ?>"
          <?= $page === $orders['page'] ? 'aria-current="page"' : '' ?>>
          <?= $page ?>
        </a>
      <?php endfor; ?>
      <?php if ($orders['page'] < $orders['pages']): ?>
        <a href="<?= $e($pageUrl($orders['page'] + 1)) ?>" aria-label="Next page">›</a>
      <?php endif; ?>
    </nav>
  <?php endif; ?>
</main>
