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
}