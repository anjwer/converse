<?php
use app\helpers\Auth;
use app\helpers\Html as H;
$canWrite = Auth::hasRole([Auth::ROLE_EMPLOYEE]);
?>
<main class="container page-block">
  <nav class="breadcrumb"><a href="/converse">Accueil</a> / <a href="/clients">Clients</a> / <span><?= H::e($customer->name) ?></span></nav>

  <div class="page-head">
    <h1 class="page-title"><?= H::e($customer->name) ?></h1>
    <?php if ($canWrite): ?>
      <div class="page-head__actions">
        <a href="/clients/<?= (int) $customer->id ?>/modifier" class="btn btn--outline">Modifier</a>
        <form method="post" action="/clients/<?= (int) $customer->id ?>/supprimer" class="inline-form"
              data-confirm="Supprimer le client « <?= H::e($customer->name) ?> » ?">
          <input type="hidden" name="csrf" value="<?= H::e(Auth::csrfToken()) ?>">
          <button type="submit" class="btn btn--outline">Supprimer</button>
        </form>
      </div>
    <?php endif; ?>
  </div>

  <dl class="details">
    <dt>Identifiant</dt><dd>#<?= (int) $customer->id ?></dd>
    <dt>Contact</dt><dd><?= H::e($customer->contact ?? '—') ?></dd>
    <dt>E-mail</dt><dd><?= H::e($customer->email ?? '—') ?></dd>
  </dl>

  <p><a href="/clients" class="link-arrow">← Retour à la liste</a></p>
</main>
