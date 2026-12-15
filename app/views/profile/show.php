<?php
use app\helpers\Auth;
use app\helpers\Html as H;
?>
<main class="container page-block">
  <nav class="breadcrumb">
    <a href="/converse">Home</a> / <a href="/profiles">Profiles</a> / <span><?= H::e($profile['name']) ?></span>
  </nav>

  <div class="page-head">
    <h1 class="page-title"><?= H::e($profile['name']) ?></h1>
    <div class="page-head__actions">
      <a href="/profiles/<?= (int) $profile['id'] ?>/edit" class="btn btn--outline">Edit</a>
      <form method="post" action="/profiles/<?= (int) $profile['id'] ?>/delete" class="inline-form"
            data-confirm="Permanently delete profile « <?= H::e($profile['name']) ?> »? This cannot be undone.">
        <input type="hidden" name="csrf" value="<?= H::e(Auth::csrfToken()) ?>">
        <button type="submit" class="btn btn--outline">Delete permanently</button>
      </form>
    </div>
  </div>

  <dl class="details">
    <dt>Identifier</dt><dd>#<?= (int) $profile['id'] ?></dd>
    <dt>E-mail</dt><dd><?= H::e($profile['email']) ?></dd>
    <dt>E-mail status</dt><dd><?= !empty($profile['email_verified_at']) ? 'Verified' : 'Not verified' ?></dd>
    <?php if (!empty($profile['pending_email'])): ?>
      <dt>Pending e-mail</dt>
      <dd><?= H::e($profile['pending_email']) ?> (awaiting verification)</dd>
    <?php endif; ?>
    <dt>Role</dt><dd><?= H::e($profile['role_label']) ?></dd>
    <dt>Status</dt><dd><?= (int) $profile['active'] === 1 ? 'Active' : 'Inactive' ?></dd>
  </dl>
  <?php if (empty($profile['email_verified_at']) || !empty($profile['pending_email'])): ?>
    <p>
      <a href="/verification-email/renvoi?email=<?= rawurlencode($profile['pending_email'] ?: $profile['email']) ?>">
        Resend verification link
      </a>
    </p>
  <?php endif; ?>

  <section class="section">
    <h2>Change permissions</h2>
    <form method="post" action="/profiles/<?= (int) $profile['id'] ?>/role" class="form" style="max-width: 420px;">
      <input type="hidden" name="csrf" value="<?= H::e(Auth::csrfToken()) ?>">
      <div class="field">
        <label for="id_role">Role</label>
        <select id="id_role" name="id_role" required>
          <?php foreach ($roles as $role): ?>
            <option value="<?= (int) $role->id ?>" <?= (int) $profile['id_role'] === (int) $role->id ? 'selected' : '' ?>>
              <?= H::e($role->label) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label>
          <input type="checkbox" name="active" value="1" <?= (int) $profile['active'] === 1 ? 'checked' : '' ?>>
          Active account
        </label>
      </div>
      <button type="submit" class="btn">Update permissions</button>
    </form>
  </section>

  <p><a href="/profiles" class="link-arrow">← Back to profiles</a></p>
</main>
