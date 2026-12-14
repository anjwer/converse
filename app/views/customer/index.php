<?php
use app\helpers\Auth;
use app\helpers\Html as H;
$canWrite = Auth::hasRole([Auth::ROLE_EMPLOYEE]);
?>
<main class="container page-block">
  <nav class="breadcrumb"><a href="/converse"><?= H::e(t('nav.home')) ?></a> / <span><?= H::e(t('nav.customers')) ?></span></nav>
  <div class="page-head">
    <div>
      <h1 class="page-title"><?= H::e(t('customer.list_title')) ?></h1>
      <p class="page-sub"><?= H::e(t('customer.count', ['count' => (int) $customers['total']])) ?></p>
    </div>
    <?php if ($canWrite): ?>
      <a href="/clients/nouveau" class="btn"><?= H::e(t('customer.new_button')) ?></a>
    <?php endif; ?>
  </div>

  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr>
          <th><?= H::e(t('customer.name')) ?></th>
          <th><?= H::e(t('customer.contact')) ?></th>
          <th><?= H::e(t('customer.email')) ?></th>
          <th class="table__actions"><?= H::e(t('common.actions')) ?></th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$customers['items']): ?>
        <tr>
          <td colspan="4">
            <?= H::e(t('customer.empty')) ?>
            <?php if ($canWrite): ?><a href="/clients/nouveau"><?= H::e(t('customer.add_first')) ?></a><?php endif; ?>
          </td>
        </tr>
        <?php else: ?>
        <?php foreach ($customers['items'] as $c): ?>
        <tr>
          <td><a href="/clients/<?= (int) $c->id ?>"><b><?= H::e($c->name) ?></b></a></td>
          <td><?= H::e($c->contact ?? '—') ?></td>
          <td><?= H::e($c->email ?? '—') ?></td>
          <td class="table__actions">
            <a href="/clients/<?= (int) $c->id ?>"><?= H::e(t('common.more')) ?></a>
            <?php if ($canWrite): ?>
              <a href="/clients/<?= (int) $c->id ?>/modifier"><?= H::e(t('common.update')) ?></a>
              <form method="post" action="/clients/<?= (int) $c->id ?>/supprimer" class="inline-form"
                    data-confirm="<?= H::e(t('customer.delete_confirm', ['name' => $c->name])) ?>">
                <input type="hidden" name="csrf" value="<?= H::e(Auth::csrfToken()) ?>">
                <button type="submit" class="link-btn link-btn--danger"><?= H::e(t('common.delete')) ?></button>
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
    <nav class="pagination" aria-label="<?= H::e(t('customer.pagination')) ?>">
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