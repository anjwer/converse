<?php
namespace app\models;

use PDO;

class Category {

  private $db;
  public $id;
  public $label;

  public function __construct($db) {
    $this->db = $db;
  }

  public function findAll(): array {
    $stmt = $this->db->query('SELECT id, label FROM category ORDER BY label');
    $stmt->setFetchMode(PDO::FETCH_CLASS, Category::class, [$this->db]);
    return $stmt->fetchAll();
  }

  public function findById(int $id) {
    $stmt = $this->db->prepare('SELECT id, label FROM category WHERE id = ?');
    $stmt->execute([$id]);
    $stmt->setFetchMode(PDO::FETCH_CLASS, Category::class, [$this->db]);
    return $stmt->fetch();
  }

  public function create(): bool {
    $stmt = $this->db->prepare('INSERT INTO category (label) VALUES (?)');
    $ok = $stmt->execute([$this->label]);
    $this->id = (int) $this->db->lastInsertId();
    return $ok;
  }

  public function update(): bool {
    $stmt = $this->db->prepare('UPDATE category SET label = ? WHERE id = ?');
    return $stmt->execute([$this->label, $this->id]);
  }

  public function delete(): bool {
    $stmt = $this->db->prepare('DELETE FROM category WHERE id = ?');
    return $stmt->execute([$this->id]);
  }
}