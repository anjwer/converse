<?php
use app\helpers\Auth;
use app\helpers\Html as H;
$errors = $errors ?? [];
$old = $old ?? [];
$isEdit = !empty($customer);
$action = $isEdit ? '/clients/' . (int) $customer->id . '/modifier' : '/clients/nouveau';
?>
<main class="auth">
  <div class="auth__box">
    <h1><?= $isEdit ? 'Modifier le client' : 'Nouveau client' ?></h1>

    <form class="form" id="form-customer" method="post" action="<?= H::e($action) ?>" data-validate novalidate>
      <input type="hidden" name="csrf" value="<?= H::e(Auth::csrfToken()) ?>">

      <div class="field <?= isset($errors['name']) ? 'invalid' : '' ?>">
        <label for="name">Nom</label>
        <input type="text" id="name" name="name" value="<?= H::e($old['name'] ?? '') ?>" required maxlength="120">
        <small class="error-msg"><?= H::e($errors['name'] ?? 'Le nom est requis.') ?></small>
      </div>

      <div class="field <?= isset($errors['contact']) ? 'invalid' : '' ?>">
        <label for="contact">Contact (téléphone)</label>
        <input type="text" id="contact" name="contact" value="<?= H::e($old['contact'] ?? '') ?>" maxlength="60">
        <small class="error-msg"><?= H::e($errors['contact'] ?? '60 caractères maximum.') ?></small>
      </div>

      <div class="field <?= isset($errors['email']) ? 'invalid' : '' ?>">
        <label for="email">Adresse e-mail (facultatif)</label>
        <input type="email" id="email" name="email" value="<?= H::e($old['email'] ?? '') ?>">
        <small class="error-msg"><?= H::e($errors['email'] ?? 'Adresse e-mail invalide.') ?></small>
      </div>

      <button type="submit" class="btn btn--block"><?= $isEdit ? 'Enregistrer' : 'Créer le client' ?></button>
    </form>

    <p class="auth__foot"><a href="<?= $isEdit ? '/clients/' . (int) $customer->id : '/clients' ?>">Annuler</a></p>
  </div>
</main>
