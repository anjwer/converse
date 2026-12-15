<?php
use app\helpers\Auth;
use app\helpers\Html as H;

$labels = [
  'customer' => 'Customers',
  'category' => 'Categories',
  'model' => 'Models',
  'product' => 'Products',
  'order' => 'Orders',
  'user' => 'Profiles',
];
$total = array_sum(array_map('count', $items));
?>
<main class="container page-block">
  <nav class="breadcrumb"><a href="/">Home</a> / <span>Trash</span></nav>

  <div class="page-head">
    <div>
      <h1 class="page-title">Trash</h1>
      <p class="page-sub"><?= $total ?> deleted item(s). Permanent deletion cannot be undone.</p>
    </div>
  </div>

  <?php if ($total === 0): ?>
    <p>The trash is empty.</p>
  <?php else: ?>
    <?php foreach ($items as $entity => $records): ?>
      <?php if (!$records) continue; ?>
      <section class="section">
        <h2><?= H::e($labels[$entity]) ?></h2>
        <div class="table-wrap">
          <table class="table">
            <thead>
              <tr><th>Item</th><th>Deleted at</th><th class="table__actions">Actions</th></tr>
            </thead>
            <tbody>
              <?php foreach ($records as $record): ?>
                <tr>
                  <td><?= H::e($record['label']) ?></td>
                  <td><?= H::e($record['deleted_at']) ?></td>
                  <td class="table__actions">
                    <form method="post" action="/trash/<?= H::e($entity) ?>/<?= (int) $record['id'] ?>/restore" class="inline-form">
                      <input type="hidden" name="csrf" value="<?= H::e(Auth::csrfToken()) ?>">
                      <button type="submit" class="link-btn">Restore</button>
                    </form>
                    <form method="post" action="/trash/<?= H::e($entity) ?>/<?= (int) $record['id'] ?>/delete"
                          class="inline-form"
                          data-confirm="Permanently delete « <?= H::e($record['label']) ?> »? This cannot be undone. Deletion may be blocked while related records exist.">
                      <input type="hidden" name="csrf" value="<?= H::e(Auth::csrfToken()) ?>">
                      <button type="submit" class="link-btn link-btn--danger">Delete permanently</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>
    <?php endforeach; ?>
  <?php endif; ?>
</main>
