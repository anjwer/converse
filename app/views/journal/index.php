<?php
use app\helpers\Html as H;

$actionLabels = [
  'auth.login'                  => 'Signed in',
  'auth.login_failed'           => 'Failed sign-in',
  'auth.logout'                 => 'Signed out',
  'auth.register'               => 'Account created',
  'auth.password_change'        => 'Password changed',
  'auth.password_reset_request' => 'Password reset requested',
  'auth.password_reset_throttled' => 'Password reset blocked (too many requests)',
  'auth.password_reset_mail_failed' => 'Password reset e-mail failed',
  'auth.password_reset'         => 'Password reset',
  'customer.create'             => 'Customer created',
  'customer.update'             => 'Customer updated',
  'customer.delete'             => 'Customer deleted',
  'customer.soft_delete'         => 'Customer moved to trash',
  'customer.permanent_delete'    => 'Customer permanently deleted',
  'category.soft_delete'         => 'Category moved to trash',
  'category.permanent_delete'    => 'Category permanently deleted',
  'model.soft_delete'            => 'Model moved to trash',
  'model.permanent_delete'       => 'Model permanently deleted',
  'order.create'                => 'Order created',
  'order.update'                => 'Order updated',
  'order.delete'                 => 'Order removed',
  'order.soft_delete'            => 'Order moved to trash',
  'order.permanent_delete'       => 'Order permanently deleted',
  'order.validated'                  => 'Order marked as validated',
  'order.cancelled'             => 'Order cancelled',
  'product.create'              => 'Product created',
  'product.update'              => 'Product updated',
  'product.delete'              => 'Product deleted',
  'product.soft_delete'         => 'Product moved to trash',
  'product.permanent_delete'    => 'Product permanently deleted',
  'user.soft_delete'            => 'Profile moved to trash',
  'user.permanent_delete'       => 'Profile permanently deleted',
  'profile.create'              => 'Profile created',
  'profile.update'              => 'Profile updated',
  'profile.role_update'         => 'Profile permissions updated',
  'profile.delete'              => 'Profile deleted',
  'profile.permanent_delete'    => 'Profile permanently deleted',
];
$label = static fn(string $a): string => $actionLabels[$a] ?? $a;

$query = static fn(array $extra): string => '/journal?' . http_build_query(array_filter(
  array_merge($filters, $extra),
  static fn($v) => $v !== '' && $v !== null
));
$hasFilters = $filters['action'] !== '' || $filters['user'] !== '' || $filters['from'] !== '' || $filters['to'] !== '';
$firstResult = $logs['total'] === 0 ? 0 : (($logs['page'] - 1) * $logs['perPage']) + 1;
$lastResult = min($logs['page'] * $logs['perPage'], $logs['total']);
?>
<main class="container page-block">
  <nav class="breadcrumb"><a href="/">Home</a> / <span>Action log</span></nav>

  <div class="page-head">
    <div>
      <h1 class="page-title">Action log</h1>
      <p class="page-sub">Who did what, and when. Entries cannot be edited or deleted.</p>
    </div>
  </div>

  <form class="dashboard-filters" method="get" action="/journal">
    <div>
      <label for="log-action">Action</label>
      <select id="log-action" name="action">
        <option value="">All actions</option>
        <?php foreach ($actions as $a): ?>
          <option value="<?= H::e($a) ?>" <?= $filters['action'] === $a ? 'selected' : '' ?>><?= H::e($label($a)) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label for="log-user">User</label>
      <input id="log-user" type="search" name="user" value="<?= H::e($filters['user']) ?>" placeholder="Name">
    </div>
    <div>
      <label for="log-from">From</label>
      <input id="log-from" type="date" name="from" value="<?= H::e($filters['from']) ?>">
    </div>
    <div>
      <label for="log-to">To</label>
      <input id="log-to" type="date" name="to" value="<?= H::e($filters['to']) ?>">
    </div>
    <button class="btn" type="submit">Apply</button>
    <?php if ($hasFilters): ?><a href="/journal">Clear</a><?php endif; ?>
  </form>

  <p class="catalog-status">Showing <?= $firstResult ?>–<?= $lastResult ?> of <?= (int) $logs['total'] ?> entries</p>

  <?php if (!$logs['items']): ?>
    <p>No entries match.</p>
  <?php else: ?>
  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr><th>Date</th><th>User</th><th>Action</th><th>Item</th><th>Details</th><th>IP</th></tr>
      </thead>
      <tbody>
        <?php foreach ($logs['items'] as $row): ?>
        <tr>
          <td><?= H::e($row['created_at']) ?></td>
          <td><?= H::e($row['user_name'] ?? '—') ?></td>
          <td><?= H::e($label($row['action'])) ?></td>
          <td><?= $row['entity'] ? H::e($row['entity'] . ($row['entity_id'] ? ' #' . $row['entity_id'] : '')) : '—' ?></td>
          <td><?= H::e($row['details'] ?? '—') ?></td>
          <td><?= H::e($row['ip'] ?? '—') ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <?php if ($logs['pages'] > 1): ?>
    <nav class="pagination" aria-label="Log pages">
      <?php for ($p = 1; $p <= $logs['pages']; $p++): ?>
        <a href="<?= H::e($query(['page' => $p])) ?>"
           class="<?= $p === $logs['page'] ? 'active' : '' ?>"
           <?= $p === $logs['page'] ? 'aria-current="page"' : '' ?>><?= $p ?></a>
      <?php endfor; ?>
    </nav>
  <?php endif; ?>
  <?php endif; ?>
</main>
