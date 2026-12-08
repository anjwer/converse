<?php
$e = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<main class="container customer-page">
  <nav class="breadcrumb"><a href="/">Home</a> / <span>Customers</span></nav>

  <div class="page-heading">
    <div>
      <h1 class="page-title">Customers</h1>
      <p class="page-sub"><?= (int) $customers['total'] ?> customers</p>
    </div>
    <a class="btn" href="/customers/create">Add customer</a>
  </div>

  <?php if ($deleted): ?>
    <p class="customer-notice" role="status">Customer deleted.</p>
  <?php endif; ?>

  <div class="customer-table-wrap">
    <table class="customer-table">
      <thead>
        <tr>
          <th>Name</th>
          <th>Email</th>
          <th>Contact</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$customers['items']): ?>
          <tr><td colspan="4">No customers found.</td></tr>
        <?php else: ?>
          <?php foreach ($customers['items'] as $customer): ?>
            <tr>
              <td><a href="/customers/<?= (int) $customer->id ?>"><?= $e($customer->name) ?></a></td>
              <td><?= $e($customer->email ?: 'Not provided') ?></td>
              <td><?= $e($customer->contact ?: 'Not provided') ?></td>
              <td class="customer-actions">
                <a href="/customers/<?= (int) $customer->id ?>">View</a>
                <a href="/customers/<?= (int) $customer->id ?>/edit">Edit</a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?php if ($customers['pages'] > 1): ?>
    <nav class="pagination" aria-label="Customer pages">
      <?php for ($page = 1; $page <= $customers['pages']; $page++): ?>
        <a href="/customers?page=<?= $page ?>"
          class="<?= $page === $customers['page'] ? 'active' : '' ?>"
          <?= $page === $customers['page'] ? 'aria-current="page"' : '' ?>>
          <?= $page ?>
        </a>
      <?php endfor; ?>
    </nav>
  <?php endif; ?>
</main>
