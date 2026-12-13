<?php
use app\helpers\Auth;
use app\helpers\Html as H;
$canWrite = Auth::hasRole([Auth::ROLE_EMPLOYEE]);
?>
<main class="container page-block">
  <nav class="breadcrumb"><a href="/converse">Home</a> / <span>Customers</span></nav>
  <div class="page-head">
    <div>
      <h1 class="page-title">Customer</h1>
      <p class="page-sub"><?= (int) $customers['total'] ?> client(s)</p>
    </div>
    <?php if ($canWrite): ?>
      <a href="/clients/nouveau" class="btn">New customer</a>
    <?php endif; ?>
  </div>

  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr><th>Name</th><th>Contact</th><th>E-mail</th><th class="table__actions">Actions</th></tr>
      </thead>
      <tbody>
        <?php if (!$customers['items']): ?>
        <tr>
          <td colspan="4">
            No customers yet.
            <?php if ($canWrite): ?><a href="/clients/nouveau">Add the first customer</a><?php endif; ?>
          </td>
        </tr>
        <?php else: ?>
        <?php foreach ($customers['items'] as $c): ?>
        <tr>
          <td><a href="/clients/<?= (int) $c->id ?>"><b><?= H::e($c->name) ?></b></a></td>
          <td><?= H::e($c->contact ?? '—') ?></td>
          <td><?= H::e($c->email ?? '—') ?></td>
          <td class="table__actions">
            <a href="/clients/<?= (int) $c->id ?>">More</a>
            <?php if ($canWrite): ?>
              <a href="/clients/<?= (int) $c->id ?>/modifier">Update</a>
              <form method="post" action="/clients/<?= (int) $c->id ?>/supprimer" class="inline-form"
                    data-confirm="Supprimer le client « <?= H::e($c->name) ?> » ?">
                <input type="hidden" name="csrf" value="<?= H::e(Auth::csrfToken()) ?>">
                <button type="submit" class="link-btn link-btn--danger">Delete</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?php if ($customers['pages'] > 1): ?>
    <nav class="pagination" aria-label="Pages clients">
      <?php for ($page = 1; $page <= $customers['pages']; $page++): ?>
        <a href="/clients?page=<?= $page ?>"
          class="<?= $page === $customers['page'] ? 'active' : '' ?>"
          <?= $page === $customers['page'] ? 'aria-current="page"' : '' ?>>
          <?= $page ?>
        </a>
      <?php endfor; ?>
    </nav>
  <?php endif; ?>
</main>
