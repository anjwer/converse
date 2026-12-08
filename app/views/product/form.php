<?php
$e = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$value = fn($key, $default = '') => $e($values[$key] ?? $default);
$topTypeLabels = ['low' => 'Low-top', 'mid' => 'Mid-top', 'high' => 'High-top'];
?>
<main class="auth">
  <div class="auth__box product-form">
    <h1><?= $e($formTitle) ?></h1>
    <p class="auth__sub">Enter the model, color, size, and product details.</p>

    <?php if (isset($errors['variant'])): ?>
      <p class="form-error" role="alert"><?= $e($errors['variant']) ?></p>
    <?php endif; ?>

    <form class="form" method="post" action="<?= $e($action) ?>">
      <div class="field <?= isset($errors['id_model']) ? 'invalid' : '' ?>">
        <label for="id_model">Model</label>
        <select id="id_model" name="id_model" required>
          <option value="">Select a model</option>
          <?php foreach ($models as $model): ?>
            <option value="<?= (int) $model->id ?>"
              <?= (string) ($values['id_model'] ?? '') === (string) $model->id ? 'selected' : '' ?>>
              <?= $e($model->label) ?> (<?= $e($topTypeLabels[$model->top_type] ?? $model->top_type) ?>)
            </option>
          <?php endforeach; ?>
        </select>
        <?php if (isset($errors['id_model'])): ?><small class="error-msg"><?= $e($errors['id_model']) ?></small><?php endif; ?>
      </div>

      <div class="form__grid">
        <div class="field <?= isset($errors['size']) ? 'invalid' : '' ?>">
          <label for="size">Size</label>
          <input type="number" id="size" name="size" min="0.5" max="100" step="0.5"
            value="<?= $value('size') ?>" required>
          <?php if (isset($errors['size'])): ?><small class="error-msg"><?= $e($errors['size']) ?></small><?php endif; ?>
        </div>
        <div class="field <?= isset($errors['id_color']) ? 'invalid' : '' ?>">
          <label for="id_color">Color</label>
          <select id="id_color" name="id_color" required>
            <option value="">Select a color</option>
            <?php foreach ($colors as $color): ?>
              <option value="<?= (int) $color->id ?>"
                <?= (string) ($values['id_color'] ?? '') === (string) $color->id ? 'selected' : '' ?>>
                <?= $e($color->label) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <?php if (isset($errors['id_color'])): ?><small class="error-msg"><?= $e($errors['id_color']) ?></small><?php endif; ?>
        </div>
      </div>

      <div class="field <?= isset($errors['price']) ? 'invalid' : '' ?>">
        <label for="price">Price (€)</label>
        <input type="number" id="price" name="price" min="0" max="100000" step="0.01"
          value="<?= $value('price') ?>" required>
        <?php if (isset($errors['price'])): ?><small class="error-msg"><?= $e($errors['price']) ?></small><?php endif; ?>
      </div>

      <div class="field <?= isset($errors['description']) ? 'invalid' : '' ?>">
        <label for="description">Description</label>
        <textarea id="description" name="description" maxlength="2000" rows="4"><?= $value('description') ?></textarea>
        <?php if (isset($errors['description'])): ?><small class="error-msg"><?= $e($errors['description']) ?></small><?php endif; ?>
      </div>

      <div class="field <?= isset($errors['image_url']) ? 'invalid' : '' ?>">
        <label for="image_url">Image path (optional)</label>
        <input type="text" id="image_url" name="image_url" maxlength="2048"
          value="<?= $value('image_url') ?>" placeholder="/assets/image/product.jpg">
        <?php if (isset($errors['image_url'])): ?><small class="error-msg"><?= $e($errors['image_url']) ?></small><?php endif; ?>
      </div>

      <div class="form__actions">
        <button type="submit" class="btn"><?= $e($submitLabel) ?></button>
        <a href="<?= $e($cancelUrl) ?>" class="btn btn--outline">Cancel</a>
      </div>
    </form>
  </div>
</main>
