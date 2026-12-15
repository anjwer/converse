<?php
$e = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$summary = $stats['summary'];
$initialStats = json_encode($stats, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP);
?>
<main class="container dashboard"
  id="dashboard"
  data-stats-url="/dashboard/stats"
  data-today="<?= $e(date('Y-m-d')) ?>"
  data-initial-stats="<?= $e($initialStats) ?>">
  <nav class="breadcrumb"><a href="/">Home</a> / <span>Dashboard</span></nav>

  <div class="page-heading">
    <div>
      <h1 class="page-title">Dashboard</h1>
      <p class="page-sub">Sales overview for the selected period.</p>
    </div>
  </div>

  <?php if (\app\helpers\Auth::hasRole([\app\helpers\Auth::ROLE_MANAGER])): ?>
    <section class="dashboard-panel" aria-labelledby="dashboard-alerts-title">
      <div class="section__head"><h2 id="dashboard-alerts-title">Alerts</h2></div>
      <div class="dashboard-alert-groups">
        <details class="alert-group"><summary><span class="alert-icon" aria-hidden="true">⚠</span><span><?= count($alerts['low_stock']) ?> low stock alert(s) active</span><span class="alert-chevron" aria-hidden="true">⌄</span></summary><ul><?php foreach ($alerts['low_stock'] as $item): ?><li><span><?= $e($item['model']) ?> · size <?= $e($item['size']) ?> · <?= $e($item['color']) ?></span><span class="alert-value"><?= (int)$item['stock'] ?> pairs</span></li><?php endforeach; ?><?php if (!$alerts['low_stock']): ?><li class="alert-empty">No products below the threshold.</li><?php endif; ?></ul><a class="alert-link" href="/products?stock_low=1">View low stock products →</a></details>
        <details class="alert-group"><summary><span class="alert-icon" aria-hidden="true">◷</span><span><?= count($alerts['overdue_orders']) ?> overdue order(s) active</span><span class="alert-chevron" aria-hidden="true">⌄</span></summary><ul><?php foreach ($alerts['overdue_orders'] as $item): ?><li><span>Order #<?= (int)$item['id'] ?> · <?= $e($item['customer']) ?></span><span class="alert-value"><?= $e($item['date_order']) ?></span></li><?php endforeach; ?><?php if (!$alerts['overdue_orders']): ?><li class="alert-empty">No overdue orders.</li><?php endif; ?></ul><a class="alert-link" href="/orders?overdue=1">View overdue orders →</a></details>
      </div>
    </section>
  <?php endif; ?>

  <form id="dashboard-filters" class="dashboard-filters" method="get" action="/dashboard">
    <div>
      <label for="dashboard-period">Period</label>
      <select id="dashboard-period" name="period">
        <option value="7" <?= $period === '7' ? 'selected' : '' ?>>Last 7 days</option>
        <option value="30" <?= $period === '30' ? 'selected' : '' ?>>Last 30 days</option>
        <option value="90" <?= $period === '90' ? 'selected' : '' ?>>Last 90 days</option>
        <option value="custom" <?= $period === 'custom' ? 'selected' : '' ?>>Custom range</option>
      </select>
    </div>
    <div>
      <label for="dashboard-from">From</label>
      <input type="date" id="dashboard-from" name="from" value="<?= $e($from) ?>" required>
    </div>
    <div>
      <label for="dashboard-to">To</label>
      <input type="date" id="dashboard-to" name="to" value="<?= $e($to) ?>" required>
    </div>
    <div>
      <label for="dashboard-status-filter">Order status</label>
      <select id="dashboard-status-filter" name="status">
        <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>>draft</option>
        <option value="validated" <?= $status === 'validated' ? 'selected' : '' ?>>validated</option>
        <option value="delivered" <?= $status === 'delivered' ? 'selected' : '' ?>>Delivered</option>
        <option value="cancelled" <?= $status === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
      </select>
    </div>
    <button class="btn" type="submit">Apply</button>
  </form>

  <p id="dashboard-status" class="catalog-status" role="status" <?= $error ? '' : 'hidden' ?>>
    <?= $e($error ?? '') ?>
  </p>

  <section class="dashboard-kpis" aria-label="Sales key performance indicators">
    <article class="dashboard-card">
      <span>Orders</span>
      <strong id="dashboard-orders"><?= number_format($summary['orders']) ?></strong>
    </article>
    <article class="dashboard-card">
      <span>Revenue</span>
      <strong id="dashboard-revenue">€<?= number_format($summary['revenue'], 2, '.', ',') ?></strong>
    </article>
    <article class="dashboard-card">
      <span>Units sold</span>
      <strong id="dashboard-units"><?= number_format($summary['units']) ?></strong>
    </article>
    <article class="dashboard-card">
      <span>Average order</span>
      <strong id="dashboard-average">€<?= number_format($summary['average_order'], 2, '.', ',') ?></strong>
    </article>
    <article class="dashboard-card">
      <span id="dashboard-status-kpi-label"><?= $e(ucfirst($status)) ?> orders</span>
      <strong id="dashboard-status-kpi-count"><?= number_format($summary['status_orders']) ?></strong>
    </article>
  </section>

  <div class="dashboard-panels">
    <section class="dashboard-panel">
      <div class="section__head">
        <h2 class="section__title">Revenue over time</h2>
      </div>
      <div class="dashboard-chart">
        <canvas id="revenue-chart" aria-label="Revenue over time" role="img"></canvas>
      </div>
    </section>

    <section class="dashboard-panel">
      <div class="section__head">
        <h2 class="section__title">Best-selling models</h2>
      </div>
      <ol id="best-sellers" class="dashboard-sellers">
        <?php if (!$stats['best_sellers']): ?>
          <li class="dashboard-empty">No sales in this period.</li>
        <?php else: ?>
          <?php foreach ($stats['best_sellers'] as $seller): ?>
            <li>
              <span><?= $e($seller['model']) ?></span>
              <strong><?= (int) $seller['quantity'] ?> sold</strong>
            </li>
          <?php endforeach; ?>
        <?php endif; ?>
      </ol>
    </section>
  </div>
</main>
