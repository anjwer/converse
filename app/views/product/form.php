<?php use app\helpers\Html as H; ?>
<main class="auth">
  <div class="auth__box product-form">
    <nav class="breadcrumb">
      <a href="/">Home</a> / <a href="/products">Products</a> / <span><?= H::e($formTitle) ?></span>
    </nav>
    <h1><?= H::e($formTitle) ?></h1>
    <p class="auth__sub">Enter the model, color, size, and product details.</p>

    <?php if (isset($errors['variant'])): ?>
      <p class="form-error" role="alert"><?= H::e($errors['variant']) ?></p>
    <?php endif; ?>

    <form class="form" method="post" action="<?= H::e($action) ?>"
      <?php if ($submissionKey !== null): ?>
        data-network-retry
        data-offline-message="<?= H::e(t('network.offline')) ?>"
        data-online-message="<?= H::e(t('network.online')) ?>"
        data-response-message="<?= H::e(t('network.response_unknown')) ?>"
        data-retry-label="<?= H::e(t('network.retry')) ?>"
        data-sending-label="<?= H::e(t('network.sending')) ?>"
      <?php endif; ?>>
      <input type="hidden" name="csrf" value="<?= H::e($csrfToken) ?>">
      <?php if ($submissionKey !== null): ?>
        <input type="hidden" name="submission_key" value="<?= H::e($submissionKey) ?>">
      <?php endif; ?>
      <div class="field <?= isset($errors['id_model']) ? 'invalid' : '' ?>">
        <label for="id_model">Model</label>
        <select id="id_model" name="id_model" required>
          <option value="">Select a model</option>
          <?php foreach ($models as $model): ?>
            <option value="<?= (int) $model['id'] ?>"
              <?= (string) ($values['id_model'] ?? '') === (string) $model['id'] ? 'selected' : '' ?>>
              <?= H::e($model['label']) ?> (<?= H::e(TOP_TYPE_LABELS[$model['top_type']] ?? $model['top_type']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
        <?php if (isset($errors['id_model'])): ?><small class="error-msg"><?= H::e($errors['id_model']) ?></small><?php endif; ?>
      </div>

      <div class="form__grid">
        <div class="field <?= isset($errors['size']) ? 'invalid' : '' ?>">
          <label for="size">Size</label>
          <input type="number" id="size" name="size" min="0.5" max="100" step="0.5"
            value="<?= H::e($values['size'] ?? '') ?>" required>
          <?php if (isset($errors['size'])): ?><small class="error-msg"><?= H::e($errors['size']) ?></small><?php endif; ?>
        </div>
        <div class="field <?= isset($errors['id_color']) ? 'invalid' : '' ?>">
          <label for="id_color">Color</label>
          <select id="id_color" name="id_color" required>
            <option value="">Select a color</option>
            <?php foreach ($colors as $color): ?>
              <option value="<?= (int) $color['id'] ?>"
                <?= (string) ($values['id_color'] ?? '') === (string) $color['id'] ? 'selected' : '' ?>>
                <?= H::e($color['label']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <?php if (isset($errors['id_color'])): ?><small class="error-msg"><?= H::e($errors['id_color']) ?></small><?php endif; ?>
        </div>
      </div>

      <div class="form__grid">
        <div class="field <?= isset($errors['price']) ? 'invalid' : '' ?>">
          <label for="price">Price (€)</label>
          <input type="number" id="price" name="price" min="0" max="100000" step="0.01"
            value="<?= H::e($values['price'] ?? '') ?>" required>
          <?php if (isset($errors['price'])): ?><small class="error-msg"><?= H::e($errors['price']) ?></small><?php endif; ?>
        </div>
        <div class="field <?= isset($errors['stock']) ? 'invalid' : '' ?>">
          <label for="stock">Stock</label>
          <input type="number" id="stock" name="stock" min="0" step="1"
            value="<?= H::e($values['stock'] ?? '0') ?>" required>
          <?php if (isset($errors['stock'])): ?><small class="error-msg"><?= H::e($errors['stock']) ?></small><?php endif; ?>
        </div>
      </div>

      <div class="field <?= isset($errors['description']) ? 'invalid' : '' ?>">
        <label for="description">Description</label>
        <textarea id="description" name="description" maxlength="2000" rows="4"><?= H::e($values['description'] ?? '') ?></textarea>
        <?php if (isset($errors['description'])): ?><small class="error-msg"><?= H::e($errors['description']) ?></small><?php endif; ?>
      </div>

      <div class="field <?= isset($errors['image_url']) ? 'invalid' : '' ?>">
        <label for="image_url">Image path (optional)</label>
        <input type="text" id="image_url" name="image_url" maxlength="2048"
          value="<?= H::e($values['image_url'] ?? '') ?>" placeholder="/assets/image/product.jpg">
        <?php if (isset($errors['image_url'])): ?><small class="error-msg"><?= H::e($errors['image_url']) ?></small><?php endif; ?>
      </div>

      <div class="form__actions">
        <button type="submit" class="btn"><?= H::e($submitLabel) ?></button>
        <a href="<?= H::e($cancelUrl) ?>" class="btn btn--outline">Cancel</a>
      </div>
    </form>
  </div>
</main>
