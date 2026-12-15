<?php
namespace app\models;

use PDO;

class Alert {
  private $db;
  public function __construct($db) { $this->db = $db; }

  public function getDefinitions(): array {
    $row = $this->db->query('SELECT low_stock_threshold, overdue_days FROM alert WHERE id = 1')->fetch(PDO::FETCH_ASSOC);
    return $row ?: ['low_stock_threshold' => 10, 'overdue_days' => 2];
  }

  public function saveDefinitions(int $lowStockThreshold, int $overdueDays): void {
    $stmt = $this->db->prepare('INSERT INTO alert (id, low_stock_threshold, overdue_days) VALUES (1, ?, ?) ON CONFLICT(id) DO UPDATE SET low_stock_threshold = excluded.low_stock_threshold, overdue_days = excluded.overdue_days');
    $stmt->execute([$lowStockThreshold, $overdueDays]);
  }

  public function calculate(): array {
    $defs = $this->getDefinitions();
    // stock is the actual quantity available. Keep the same strict boundary
    // in dashboard alerts and in the filtered products list.
    $stock = $this->db->prepare('SELECT p.id, m.label AS model, p.size, co.label AS color, COALESCE(p.stock, 0) AS stock FROM product p JOIN model m ON m.id = p.id_model JOIN category c ON c.id = m.id_category JOIN color co ON co.id = p.id_color WHERE p.deleted_at IS NULL AND m.deleted_at IS NULL AND c.deleted_at IS NULL AND p.stock IS NOT NULL AND p.stock < ? ORDER BY p.stock, m.label');
    $stock->execute([(int)$defs['low_stock_threshold']]);
    $overdue = $this->db->prepare("SELECT o.id, o.date_order, c.name AS customer FROM orders o JOIN customer c ON c.id = o.id_customer JOIN user u ON u.id = o.id_user WHERE o.deleted_at IS NULL AND c.deleted_at IS NULL AND u.deleted_at IS NULL AND o.status IN ('draft', 'validated') AND datetime(o.date_order) <= datetime('now', '-' || ? || ' days') ORDER BY o.date_order");
    $overdue->execute([(int)$defs['overdue_days']]);
    return ['definitions' => $defs, 'low_stock' => $stock->fetchAll(PDO::FETCH_ASSOC), 'overdue_orders' => $overdue->fetchAll(PDO::FETCH_ASSOC)];
  }
}
