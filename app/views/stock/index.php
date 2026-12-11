<?php
use app\helpers\Html as H;
?>
<main class="container page-block">
  <nav class="breadcrumb"><a href="/converse">Home</a> / <span>Stock movements</span></nav>

  <div class="page-head">
    <div>
      <h1 class="page-title">Stock movements</h1>
      <p class="page-sub">History of stock entries and deductions.</p>
    </div>
    <a href="/products" class="btn btn--outline">View products</a>
  </div>

  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr>
          <th>Date</th>
          <th>Product</th>
          <th>Color</th>
          <th>Size</th>
          <th>Movement</th>
          <th>Current stock</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$movements): ?>
          <tr><td colspan="6">No stock movements recorded yet.</td></tr>
        <?php else: ?>
          <?php foreach ($movements as $m): ?>
            <?php $qty = (int) $m['quantity']; ?>
            <tr>
              <td><?= H::e($m['date_movement']) ?></td>
              <td>
                <a href="/products/<?= (int) $m['id_product'] ?>">
                  <b><?= H::e($m['model_name']) ?></b>
                </a>
              </td>
              <td><?= H::e($m['color_name']) ?></td>
              <td><?= H::e($m['size']) ?></td>
              <td>
                <span class="stock-badge <?= $qty >= 0 ? 'stock-badge--in' : 'stock-badge--out' ?>">
                  <?= $qty > 0 ? '+' . $qty : $qty ?>
                </span>
              </td>
              <td><?= (int) ($m['current_stock'] ?? 0) ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</main>
