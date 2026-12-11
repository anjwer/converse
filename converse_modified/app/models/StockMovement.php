<?php
namespace app\models;

use PDO;

class StockMovement {

  private $db;
  public $id;
  public $id_product;
  public $quantity;
  public $date_movement;

  public function __construct($db) {
    $this->db = $db;
  }

  public function create(): bool {
    $stmt = $this->db->prepare('INSERT INTO stock_movement (id_product, quantity) VALUES (?, ?)');
    $ok = $stmt->execute([(int) $this->id_product, (int) $this->quantity]);
    $this->id = (int) $this->db->lastInsertId();
    return $ok;
  }

  public function record(int $productId, int $quantity): bool {
    $this->id_product = $productId;
    $this->quantity = $quantity;
    return $this->create();
  }

  public function findAllWithProduct(int $limit = 100): array {
    $stmt = $this->db->prepare(
      'SELECT sm.id, sm.id_product, sm.quantity, sm.date_movement,
              p.size, p.stock AS current_stock,
              m.label AS model_name,
              col.label AS color_name
       FROM stock_movement sm
       JOIN product p ON p.id = sm.id_product
       JOIN model m ON m.id = p.id_model
       JOIN color col ON col.id = p.id_color
       ORDER BY sm.date_movement DESC, sm.id DESC
       LIMIT ?'
    );
    $stmt->execute([max(1, $limit)]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }
}
