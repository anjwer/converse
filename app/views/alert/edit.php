<?php use app\helpers\Auth; use app\helpers\Html as H; ?>
<main class="container page-block">
  <nav class="breadcrumb"><a href="/converse">Home</a> / <a href="/dashboard">Dashboard</a> / <span>Alert settings</span></nav>
  <h1 class="page-title">Alert settings</h1>
  <form method="post" action="/alerts/settings" class="form-card">
    <input type="hidden" name="csrf" value="<?= H::e(Auth::csrfToken()) ?>">
    <label for="stock-threshold">Low stock threshold (shoe quantity)</label>
    <input id="stock-threshold" type="number" name="low_stock_threshold" min="0" required value="<?= (int)$definitions['low_stock_threshold'] ?>">
    <label for="overdue-days">Order overdue delay (days)</label>
    <input id="overdue-days" type="number" name="overdue_days" min="1" required value="<?= (int)$definitions['overdue_days'] ?>">
    <button class="btn" type="submit">Save settings</button>
  </form>
</main>
