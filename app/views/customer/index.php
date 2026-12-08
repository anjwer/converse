<?php
use app\helpers\Auth;
use app\helpers\Html as H;
$canWrite = Auth::hasRole([Auth::ROLE_EMPLOYEE]);
?>
<main class="container page-block">
  <div class="page-head">
    <div>
      <h1 class="page-title">Clients</h1>
      <p class="page-sub"><?= count($customers) ?> client(s)</p>
    </div>
    <?php if ($canWrite): ?>
      <a href="/clients/nouveau" class="btn">Nouveau client</a>
    <?php endif; ?>
  </div>

  <?php if (!$customers): ?>
    <p>Aucun client pour le moment.</p>
  <?php else: ?>
  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr><th>Nom</th><th>Contact</th><th>E-mail</th><th class="table__actions">Actions</th></tr>
      </thead>
      <tbody>
        <?php foreach ($customers as $c): ?>
        <tr>
          <td><a href="/clients/<?= (int) $c->id ?>"><b><?= H::e($c->name) ?></b></a></td>
          <td><?= H::e($c->contact ?? '—') ?></td>
          <td><?= H::e($c->email ?? '—') ?></td>
          <td class="table__actions">
            <a href="/clients/<?= (int) $c->id ?>">Voir</a>
            <?php if ($canWrite): ?>
              <a href="/clients/<?= (int) $c->id ?>/modifier">Modifier</a>
              <form method="post" action="/clients/<?= (int) $c->id ?>/supprimer" class="inline-form"
                    data-confirm="Supprimer le client « <?= H::e($c->name) ?> » ?">
                <input type="hidden" name="csrf" value="<?= H::e(Auth::csrfToken()) ?>">
                <button type="submit" class="link-btn link-btn--danger">Supprimer</button>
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
