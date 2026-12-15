<?php use app\helpers\Html as H; $e = fn($v) => H::e($v); ?>
<main class="container page-block">
  <nav class="breadcrumb"><a href="/converse">Home</a> / <span>Alerts</span></nav>
  <div class="page-head"><div><h1 class="page-title">Alerts</h1><p class="page-sub">Current alerts and their configured thresholds.</p></div>
  <?php if ($canEdit): ?><a class="btn" href="/alerts/settings">Edit definitions</a><?php endif; ?></div>
  <section class="alert-settings-grid">
    <article class="alert-setting-card"><span>Low stock threshold</span><strong><?= (int)$definitions['low_stock_threshold'] ?> pairs</strong></article>
    <article class="alert-setting-card"><span>Overdue order delay</span><strong><?= (int)$definitions['overdue_days'] ?> days</strong></article>
  </section>
  <section class="dashboard-alert-groups">
    <details class="alert-group" open>
      <summary><span class="alert-icon" aria-hidden="true">⚠</span><span><?= count($alerts['low_stock']) ?> low stock alert(s) active</span><span class="alert-chevron" aria-hidden="true">⌄</span></summary>
      <?php if (!$alerts['low_stock']): ?><p class="alert-empty">No products below the threshold.</p><?php else: ?><ul><?php foreach ($alerts['low_stock'] as $p): ?><li><span><strong><?= $e($p['model']) ?></strong> · size <?= $e($p['size']) ?> · <?= $e($p['color']) ?></span><span class="alert-value"><?= (int)$p['stock'] ?> pairs</span></li><?php endforeach; ?></ul><?php endif; ?>
    </details>
    <details class="alert-group" open>
      <summary><span class="alert-icon" aria-hidden="true">◷</span><span><?= count($alerts['overdue_orders']) ?> overdue order(s) active</span><span class="alert-chevron" aria-hidden="true">⌄</span></summary>
      <?php if (!$alerts['overdue_orders']): ?><p class="alert-empty">No overdue orders.</p><?php else: ?><ul><?php foreach ($alerts['overdue_orders'] as $o): ?><li><span><strong>Order #<?= (int)$o['id'] ?></strong> · <?= $e($o['customer']) ?> · <?= $e($o['date_order']) ?></span><a href="/orders?overdue=1">View orders</a></li><?php endforeach; ?></ul><?php endif; ?>
    </details>
  </section>
</main>
