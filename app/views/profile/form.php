<?php
use app\helpers\Auth;
use app\helpers\Html as H;
?>
<main class="auth">
  <div class="auth__box">
    <nav class="breadcrumb">
      <a href="/converse">Home</a> / <a href="/profiles">Profiles</a> / <span><?= $isEdit ? 'Edit' : 'New' ?></span>
    </nav>

    <h1><?= $isEdit ? 'Edit profile' : 'Add a profile' ?></h1>
    <p class="auth__sub">Set account details and role permissions.</p>

    <form class="form" method="post" action="<?= H::e($action) ?>">
      <input type="hidden" name="csrf" value="<?= H::e(Auth::csrfToken()) ?>">

      <div class="field <?= isset($errors['name']) ? 'invalid' : '' ?>">
        <label for="name">Name</label>
        <input type="text" id="name" name="name" maxlength="120" value="<?= H::e($values['name'] ?? '') ?>" required>
        <?php if (isset($errors['name'])): ?><small class="error-msg"><?= H::e($errors['name']) ?></small><?php endif; ?>
      </div>

      <div class="field <?= isset($errors['email']) ? 'invalid' : '' ?>">
        <label for="email">E-mail</label>
        <input type="email" id="email" name="email" value="<?= H::e($values['email'] ?? '') ?>" required>
        <?php if (isset($errors['email'])): ?><small class="error-msg"><?= H::e($errors['email']) ?></small><?php endif; ?>
        <?php if ($isEdit): ?><small>A changed e-mail address must be verified before it replaces the current one.</small><?php endif; ?>
      </div>

      <?php if (!$isEdit): ?>
        <div class="field <?= isset($errors['password']) ? 'invalid' : '' ?>">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" minlength="8" required>
          <?php if (isset($errors['password'])): ?><small class="error-msg"><?= H::e($errors['password']) ?></small><?php endif; ?>
        </div>
      <?php endif; ?>

      <div class="field <?= isset($errors['id_role']) ? 'invalid' : '' ?>">
        <label for="id_role">Role</label>
        <select id="id_role" name="id_role" required>
          <option value="">Select a role</option>
          <?php foreach ($roles as $role): ?>
            <option value="<?= (int) $role->id ?>" <?= (string) ($values['id_role'] ?? '') === (string) $role->id ? 'selected' : '' ?>>
              <?= H::e($role->label) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <?php if (isset($errors['id_role'])): ?><small class="error-msg"><?= H::e($errors['id_role']) ?></small><?php endif; ?>
      </div>

      <div class="field">
        <label>
          <input type="checkbox" name="active" value="1" <?= ($values['active'] ?? '1') === '1' ? 'checked' : '' ?>>
          Active account
        </label>
      </div>

      <div class="form__actions">
        <button type="submit" class="btn"><?= $isEdit ? 'Save changes' : 'Create profile' ?></button>
        <a href="<?= H::e($cancelUrl) ?>" class="btn btn--outline">Cancel</a>
      </div>
    </form>
  </div>
</main>
