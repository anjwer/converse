<?php
namespace app\models;

use PDO;

class OrderLine {

  private $db;
  public $id;
  public $id_order;
  public $id_product;
  public $quantity;
  public $unit_price;

  public function __construct($db) {
    $this->db = $db;
  }

  public function findAll(): array {
    $stmt = $this->db->query('SELECT id, id_order, id_product, quantity, unit_price FROM order_line ORDER BY id');
    $stmt->setFetchMode(PDO::FETCH_CLASS, OrderLine::class, [$this->db]);
    return $stmt->fetchAll();
  }

  public function findById(int $id) {
    $stmt = $this->db->prepare('SELECT id, id_order, id_product, quantity, unit_price FROM order_line WHERE id = ?');
    $stmt->execute([$id]);
    $stmt->setFetchMode(PDO::FETCH_CLASS, OrderLine::class, [$this->db]);
    return $stmt->fetch();
  }

  public function create(): bool {
    $stmt = $this->db->prepare('INSERT INTO order_line (id_order, id_product, quantity, unit_price) VALUES (?, ?, ?, ?)');
    $ok = $stmt->execute([$this->id_order, $this->id_product, $this->quantity, $this->unit_price]);
    $this->id = (int) $this->db->lastInsertId();
    return $ok;
  }

  public function update(): bool {
    $stmt = $this->db->prepare('UPDATE order_line SET id_order = ?, id_product = ?, quantity = ?, unit_price = ? WHERE id = ?');
    return $stmt->execute([$this->id_order, $this->id_product, $this->quantity, $this->unit_price, $this->id]);
  }

  public function delete(): bool {
    $stmt = $this->db->prepare('DELETE FROM order_line WHERE id = ?');
    return $stmt->execute([$this->id]);
  }
}