<?php
use app\helpers\Auth;
use app\helpers\Html as H;
?>
<main class="container page-block">
  <nav class="breadcrumb"><a href="/converse">Home</a> / <span>Profiles</span></nav>

  <div class="page-head">
    <div>
      <h1 class="page-title">Profiles</h1>
      <p class="page-sub"><?= count($profiles) ?> account(s)</p>
    </div>
    <a href="/profiles/create" class="btn">Add a profile</a>
  </div>

  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr>
          <th>Name</th>
          <th>E-mail</th>
          <th>Role</th>
          <th>Status</th>
          <th class="table__actions">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$profiles): ?>
          <tr><td colspan="5">No profiles found.</td></tr>
        <?php else: ?>
          <?php foreach ($profiles as $p): ?>
            <tr>
              <td><a href="/profiles/<?= (int) $p['id'] ?>"><b><?= H::e($p['name']) ?></b></a></td>
              <td><?= H::e($p['email']) ?></td>
              <td><?= H::e($p['role_label']) ?></td>
              <td><?= (int) $p['active'] === 1 ? 'Active' : 'Inactive' ?></td>
              <td class="table__actions">
                <a href="/profiles/<?= (int) $p['id'] ?>">View</a>
                <a href="/profiles/<?= (int) $p['id'] ?>/edit">Edit</a>
                <form method="post" action="/profiles/<?= (int) $p['id'] ?>/delete" class="inline-form"
                      data-confirm="Permanently delete profile « <?= H::e($p['name']) ?> »? This cannot be undone.">
                  <input type="hidden" name="csrf" value="<?= H::e(Auth::csrfToken()) ?>">
                  <button type="submit" class="link-btn link-btn--danger">Delete permanently</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</main>
