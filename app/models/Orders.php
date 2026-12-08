<?php
namespace app\models;

use PDO;

// status : 'pending', 'paid' ou 'cancelled'
class Orders {

  private $db;
  public $id;
  public $id_customer;
  public $id_user;
  public $date_order;
  public $status;

  public function __construct($db) {
    $this->db = $db;
  }

  public function findAll(): array {
    $stmt = $this->db->query('SELECT id, id_customer, id_user, date_order, status FROM orders ORDER BY date_order DESC');
    $stmt->setFetchMode(PDO::FETCH_CLASS, Orders::class, [$this->db]);
    return $stmt->fetchAll();
  }

  public function findById(int $id) {
    $stmt = $this->db->prepare('SELECT id, id_customer, id_user, date_order, status FROM orders WHERE id = ?');
    $stmt->execute([$id]);
    $stmt->setFetchMode(PDO::FETCH_CLASS, Orders::class, [$this->db]);
    return $stmt->fetch();
  }

  // date_order est rempli automatiquement par la base (datetime('now'))
  public function create(): bool {
    $stmt = $this->db->prepare('INSERT INTO orders (id_customer, id_user, status) VALUES (?, ?, ?)');
    $ok = $stmt->execute([$this->id_customer, $this->id_user, $this->status ?? 'pending']);
    $this->id = (int) $this->db->lastInsertId();
    return $ok;
  }

  public function update(): bool {
    $stmt = $this->db->prepare('UPDATE orders SET id_customer = ?, id_user = ?, status = ? WHERE id = ?');
    return $stmt->execute([$this->id_customer, $this->id_user, $this->status, $this->id]);
  }

  public function delete(): bool {
    $stmt = $this->db->prepare('DELETE FROM orders WHERE id = ?');
    return $stmt->execute([$this->id]);
  }

  public function getDashboardStats(string $from, string $to): array {
    $summaryStmt = $this->db->prepare(
      'SELECT COUNT(DISTINCT o.id) AS orders,
              COALESCE(SUM(ol.quantity * ol.unit_price), 0) AS revenue,
              COALESCE(SUM(ol.quantity), 0) AS units
       FROM orders o
       LEFT JOIN order_line ol ON ol.id_order = o.id
       WHERE date(o.date_order) BETWEEN ? AND ?'
    );
    $summaryStmt->execute([$from, $to]);
    $summary = $summaryStmt->fetch(PDO::FETCH_ASSOC);

    $chartStmt = $this->db->prepare(
      'SELECT date(o.date_order) AS date,
              COALESCE(SUM(ol.quantity * ol.unit_price), 0) AS revenue
       FROM orders o
       LEFT JOIN order_line ol ON ol.id_order = o.id
       WHERE date(o.date_order) BETWEEN ? AND ?
       GROUP BY date(o.date_order)
       ORDER BY date(o.date_order)'
    );
    $chartStmt->execute([$from, $to]);

    $sellersStmt = $this->db->prepare(
      'SELECT m.label AS model, SUM(ol.quantity) AS quantity,
              SUM(ol.quantity * ol.unit_price) AS revenue
       FROM orders o
       JOIN order_line ol ON ol.id_order = o.id
       JOIN product p ON p.id = ol.id_product
       JOIN model m ON m.id = p.id_model
       WHERE date(o.date_order) BETWEEN ? AND ?
       GROUP BY m.id
       ORDER BY quantity DESC, m.label
       LIMIT 5'
    );
    $sellersStmt->execute([$from, $to]);

    $orders = (int) $summary['orders'];
    $revenue = (float) $summary['revenue'];

    return [
      'summary' => [
        'orders' => $orders,
        'revenue' => $revenue,
        'units' => (int) $summary['units'],
        'average_order' => $orders > 0 ? $revenue / $orders : 0.0,
      ],
      'chart' => $chartStmt->fetchAll(PDO::FETCH_ASSOC),
      'best_sellers' => $sellersStmt->fetchAll(PDO::FETCH_ASSOC),
    ];
  }
}