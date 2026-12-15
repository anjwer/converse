<?php

use app\helpers\Auth;
use app\helpers\Html as H;

$e = fn($value) => H::e($value);
$lineValues = array_values($values['items'] ?? []);
if (!$lineValues) {
  $lineValues = [['product_id' => '', 'quantity' => '1']];
}
?>
<main class="container page-block">
  <nav class="breadcrumb">
    <a href="/converse"><?= $e(t('nav.home')) ?></a> /
    <a href="/cart"><?= $e(t('order.my_orders')) ?></a> /
    <span><?= $e($formTitle) ?></span>
  </nav>

  <div class="page-head">
    <div>
      <h1 class="page-title"><?= $e($formTitle) ?></h1>
      <p class="page-sub"><?= $e(t('order.form_sub')) ?></p>
    </div>
  </div>

  <?php if (isset($errors['items'])): ?>
    <p class="form-error" role="alert"><?= $e($errors['items']) ?></p>
  <?php endif; ?>

  <form class="form order-form" method="post" action="<?= $e($action) ?>"
    <?php if ($submissionKey !== null): ?>
      data-network-retry
      data-offline-message="<?= $e(t('network.offline')) ?>"
      data-online-message="<?= $e(t('network.online')) ?>"
      data-response-message="<?= $e(t('network.response_unknown')) ?>"
      data-retry-label="<?= $e(t('network.retry')) ?>"
      data-sending-label="<?= $e(t('network.sending')) ?>"
    <?php endif; ?>>
    <input type="hidden" name="csrf" value="<?= $e($csrfToken) ?>">
    <?php if ($submissionKey !== null): ?>
      <input type="hidden" name="submission_key" value="<?= $e($submissionKey) ?>">
    <?php endif; ?>

    <div class="field <?= isset($errors['customer_id']) ? 'invalid' : '' ?>">
      <label for="customer_id"><?= $e(t('order.customer')) ?></label>
      <select id="customer_id" name="customer_id" required>
        <option value=""><?= $e(t('order.select_customer')) ?></option>
        <?php foreach ($customers as $customer): ?>
          <option value="<?= (int) $customer->id ?>"
            <?= (string) ($values['customer_id'] ?? '') === (string) $customer->id ? 'selected' : '' ?>>
            <?= $e($customer->name) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <?php if (isset($errors['customer_id'])): ?>
        <small class="error-msg"><?= $e($errors['customer_id']) ?></small>
      <?php endif; ?>
    </div>

    <section class="order-form-lines">
      <div class="page-head">
        <h2><?= $e(t('order.lines')) ?></h2>
        <button type="button" class="btn btn--outline" data-add-order-line><?= $e(t('order.add_product')) ?></button>
      </div>

      <div data-order-lines data-next-index="<?= count($lineValues) ?>">
        <?php foreach ($lineValues as $index => $line): ?>
          <div class="order-form-line" data-order-line>
            <div class="field">
              <label for="product-<?= $index ?>"><?= $e(t('order.product')) ?></label>
              <select id="product-<?= $index ?>" name="items[<?= $index ?>][product_id]" required>
                <option value=""><?= $e(t('order.select_product')) ?></option>
                <?php foreach ($products as $product): ?>
                  <option value="<?= (int) $product['id'] ?>"
                    data-price="<?= $e((string) (float) $product['price']) ?>"
                    <?= (string) ($line['product_id'] ?? '') === (string) $product['id'] ? 'selected' : '' ?>>
                    <?= $e($product['model_name']) ?> · <?= $e($product['color_name']) ?> ·
                    <?= $e($product['size']) ?> · <?= number_format((float) $product['price'], 2, ',', ' ') ?> €
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="field">
              <label for="quantity-<?= $index ?>"><?= $e(t('order.quantity')) ?></label>
              <input id="quantity-<?= $index ?>" type="number" name="items[<?= $index ?>][quantity]"
                min="1" step="1" value="<?= $e($line['quantity'] ?? '1') ?>" required>
            </div>
            <button type="button" class="link-btn link-btn--danger" data-remove-order-line><?= $e(t('order.remove')) ?></button>
          </div>
        <?php endforeach; ?>
      </div>
    </section>

    <?php
    $productsById = [];
    foreach ($products as $product) {
      $productsById[(int) $product['id']] = (float) $product['price'];
    }
    $initialTotal = 0.0;
    foreach ($lineValues as $line) {
      $pid = (int) ($line['product_id'] ?? 0);
      $qty = max(1, (int) ($line['quantity'] ?? 1));
      if (isset($productsById[$pid])) {
        $initialTotal += $productsById[$pid] * $qty;
      }
    }
    ?>
    <aside class="summary order-form-summary" data-order-summary>
      <h2><?= $e(t('order.summary')) ?></h2>
      <div class="row"><span><?= $e(t('order.subtotal')) ?></span><span data-order-subtotal><?= number_format($initialTotal, 2, ',', ' ') ?> €</span></div>
      <div class="row"><span><?= $e(t('order.shipping')) ?></span><span><?= $e(t('order.free')) ?></span></div>
      <div class="row total"><span><?= $e(t('order.total')) ?></span><span data-order-total><?= number_format($initialTotal, 2, ',', ' ') ?> €</span></div>
    </aside>

    <div class="form__actions">
      <button type="submit" class="btn"><?= $e($submitLabel ?? t('order.create_button')) ?></button>
      <a href="/cart" class="btn btn--outline"><?= $e(t('common.cancel')) ?></a>
    </div>
  </form>

  <template id="order-line-template">
    <div class="order-form-line" data-order-line>
      <div class="field">
        <label for="product-__INDEX__"><?= $e(t('order.product')) ?></label>
        <select id="product-__INDEX__" name="items[__INDEX__][product_id]" required>
          <option value=""><?= $e(t('order.select_product')) ?></option>
          <?php foreach ($products as $product): ?>
            <option value="<?= (int) $product['id'] ?>"
              data-price="<?= $e((string) (float) $product['price']) ?>">
              <?= $e($product['model_name']) ?> · <?= $e($product['color_name']) ?> ·
              <?= $e($product['size']) ?> · <?= number_format((float) $product['price'], 2, ',', ' ') ?> €
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="quantity-__INDEX__"><?= $e(t('order.quantity')) ?></label>
        <input id="quantity-__INDEX__" type="number" name="items[__INDEX__][quantity]"
          min="1" step="1" value="1" required>
      </div>
      <button type="button" class="link-btn link-btn--danger" data-remove-order-line><?= $e(t('order.remove')) ?></button>
    </div>
  </template>
</main>