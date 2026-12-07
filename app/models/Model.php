<?php
namespace app\models;

use PDO;

// top_type : 'low', 'mid' ou 'high'
class Model {

  private $db;
  public $id;
  public $label;
  public $top_type;
  public $id_category;

  public function __construct($db) {
    $this->db = $db;
  }

  public function findAll(): array {
    $stmt = $this->db->query('SELECT id, label, top_type, id_category FROM model ORDER BY label');
    $stmt->setFetchMode(PDO::FETCH_CLASS, Model::class, [$this->db]);
    return $stmt->fetchAll();
  }

  public function findById(int $id) {
    $stmt = $this->db->prepare('SELECT id, label, top_type, id_category FROM model WHERE id = ?');
    $stmt->execute([$id]);
    $stmt->setFetchMode(PDO::FETCH_CLASS, Model::class, [$this->db]);
    return $stmt->fetch();
  }

  public function create(): bool {
    $stmt = $this->db->prepare('INSERT INTO model (label, top_type, id_category) VALUES (?, ?, ?)');
    $ok = $stmt->execute([$this->label, $this->top_type, $this->id_category]);
    $this->id = (int) $this->db->lastInsertId();
    return $ok;
  }

  public function update(): bool {
    $stmt = $this->db->prepare('UPDATE model SET label = ?, top_type = ?, id_category = ? WHERE id = ?');
    return $stmt->execute([$this->label, $this->top_type, $this->id_category, $this->id]);
  }

  public function delete(): bool {
    $stmt = $this->db->prepare('DELETE FROM model WHERE id = ?');
    return $stmt->execute([$this->id]);
  }
}