<?php
$e = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$statusLabels = [
  'draft'     => t('order.status.draft'),
  'validated' => t('order.status.validated'),
  'delivered' => t('order.status.delivered'),
  'cancelled' => t('order.status.cancelled'),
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
  <nav class="breadcrumb"><a href="/converse"><?= $e(t('nav.home')) ?></a> / <span><?= $isManager ? $e(t('order.all_orders')) : $e(t('order.my_orders')) ?></span></nav>

  <div class="page-head">
    <div>
      <h1 class="page-title"><?= $isManager ? $e(t('order.all_orders')) : $e(t('order.my_orders')) ?></h1>
      <p class="page-sub"><?= $isManager ? $e(t('order.sub_all')) : $e(t('order.sub_mine')) ?></p>
    </div>
    <?php if (!$isManager): ?>
      <a class="btn" href="/cart/new"><?= $e(t('order.new_order')) ?></a>
    <?php endif; ?>
  </div>

  <form id="order-filters" class="dashboard-filters" method="get" action="<?= $e($basePath) ?>">
    <div>
      <label for="order-search"><?= $e(t('order.filter_search')) ?></label>
      <input id="order-search" type="search" name="search" value="<?= $e($filters['search']) ?>"
        autocomplete="off">
    </div>
    <div>
      <label for="order-date-from"><?= $e(t('order.filter_from')) ?></label>
      <input id="order-date-from" type="date" name="date_from" value="<?= $e($filters['date_from']) ?>">
    </div>
    <div>
      <label for="order-date-to"><?= $e(t('order.filter_to')) ?></label>
      <input id="order-date-to" type="date" name="date_to" value="<?= $e($filters['date_to']) ?>">
    </div>
    <div>
      <label for="order-status"><?= $e(t('order.filter_status')) ?></label>
      <select id="order-status" name="status">
        <option value=""><?= $e(t('order.all_statuses')) ?></option>
        <?php foreach ($statusLabels as $value => $label): ?>
          <option value="<?= $e($value) ?>" <?= $filters['status'] === $value ? 'selected' : '' ?>>
            <?= $e($label) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label for="order-sort"><?= $e(t('order.filter_sort')) ?></label>
      <select id="order-sort" name="sort">
        <option value="date_desc" <?= $filters['sort'] === 'date_desc' ? 'selected' : '' ?>><?= $e(t('order.sort_date_desc')) ?></option>
        <option value="date_asc" <?= $filters['sort'] === 'date_asc' ? 'selected' : '' ?>><?= $e(t('order.sort_date_asc')) ?></option>
        <option value="total_desc" <?= $filters['sort'] === 'total_desc' ? 'selected' : '' ?>><?= $e(t('order.sort_total_desc')) ?></option>
        <option value="total_asc" <?= $filters['sort'] === 'total_asc' ? 'selected' : '' ?>><?= $e(t('order.sort_total_asc')) ?></option>
      </select>
    </div>
    <button class="btn" type="submit"><?= $e(t('common.apply')) ?></button>
    <a href="<?= $e($basePath) ?>"><?= $e(t('common.clear')) ?></a>
  </form>

  <p class="catalog-status">
    <?= $e(t('order.showing', [
      'first' => $firstResult,
      'last'  => $lastResult,
      'total' => $orders['total'],
    ])) ?>
  </p>

  <?php if (!$orders['items']): ?>
    <p>
      <?php if ($hasFilters): ?>
        <?= $e(t('order.no_match')) ?> <a href="<?= $e($basePath) ?>"><?= $e(t('order.clear_filters')) ?></a>
      <?php else: ?>
        <?= $e(t('order.none_yet')) ?>
        <?php if (!$isManager): ?><a href="/cart/new"><?= $e(t('order.create_first')) ?></a><?php endif; ?>
      <?php endif; ?>
    </p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th><?= $e(t('order.col_order')) ?></th>
            <th><?= $e(t('order.col_date')) ?></th>
            <?php if ($isManager): ?><th><?= $e(t('order.col_created_by')) ?></th><?php endif; ?>
            <th><?= $e(t('order.col_customer')) ?></th>
            <th><?= $e(t('order.col_status')) ?></th>
            <th><?= $e(t('order.col_items')) ?></th>
            <th><?= $e(t('order.col_total')) ?></th>
            <th class="table__actions"><?= $e(t('order.col_details')) ?></th>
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
                <a href="<?= $e($basePath) ?>/<?= (int) $order['id'] ?>"><?= $e(t('common.read')) ?></a>
                <?php if ($isManager): ?>
                  <?php if ($order['status'] === 'draft'): ?>
                    ·
                    <form class="inline-form" method="post" action="/orders/<?= (int) $order['id'] ?>/cancel"
                      data-confirm="<?= $e(t('order.confirm_cancel_draft_short')) ?>">
                      <input type="hidden" name="csrf" value="<?= $e(\app\helpers\Auth::csrfToken()) ?>">
                      <button type="submit" class="link-btn link-btn--danger"><?= $e(t('order.cancel_order')) ?></button>
                    </form>
                  <?php endif; ?>
                  <?php if ($order['status'] === 'cancelled'): ?>
                    ·
                    <form class="inline-form" method="post" action="/orders/<?= (int) $order['id'] ?>/delete"
                      data-confirm="Move this order to the trash? Its data will be retained.">
                      <input type="hidden" name="csrf" value="<?= $e(\app\helpers\Auth::csrfToken()) ?>">
                      <button type="submit" class="link-btn link-btn--danger"><?= $e(t('order.remove_order')) ?></button>
                    </form>
                  <?php endif; ?>
                <?php elseif ($order['status'] === 'draft'): ?>
                  · <a href="/cart/<?= (int) $order['id'] ?>/edit"><?= $e(t('order.edit')) ?></a>
                  ·
                  <form class="inline-form" method="post" action="/cart/<?= (int) $order['id'] ?>/status">
                    <input type="hidden" name="csrf" value="<?= $e(\app\helpers\Auth::csrfToken()) ?>">
                    <input type="hidden" name="status" value="validated">
                    <button type="submit" class="link-btn"><?= $e(t('order.mark_validated_short')) ?></button>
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
    <nav class="pagination" aria-label="<?= $e(t('order.pagination')) ?>">
      <?php if ($orders['page'] > 1): ?>
        <a href="<?= $e($pageUrl($orders['page'] - 1)) ?>" aria-label="<?= $e(t('order.prev_page')) ?>">‹</a>
      <?php endif; ?>
      <?php for ($page = 1; $page <= $orders['pages']; $page++): ?>
        <a href="<?= $e($pageUrl($page)) ?>"
          class="<?= $page === $orders['page'] ? 'active' : '' ?>"
          <?= $page === $orders['page'] ? 'aria-current="page"' : '' ?>>
          <?= $page ?>
        </a>
      <?php endfor; ?>
      <?php if ($orders['page'] < $orders['pages']): ?>
        <a href="<?= $e($pageUrl($orders['page'] + 1)) ?>" aria-label="<?= $e(t('order.next_page')) ?>">›</a>
      <?php endif; ?>
    </nav>
  <?php endif; ?>
</main>