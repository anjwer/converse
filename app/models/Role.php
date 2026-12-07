<?php
namespace app\models;

use PDO;

class Role {

  private $db;
  public $id;
  public $label;

  public function __construct($db) {
    $this->db = $db;
  }

  public function findAll(): array {
    $stmt = $this->db->query('SELECT id, label FROM role ORDER BY label');
    $stmt->setFetchMode(PDO::FETCH_CLASS, Role::class, [$this->db]);
    return $stmt->fetchAll();
  }

  public function findById(int $id) {
    $stmt = $this->db->prepare('SELECT id, label FROM role WHERE id = ?');
    $stmt->execute([$id]);
    $stmt->setFetchMode(PDO::FETCH_CLASS, Role::class, [$this->db]);
    return $stmt->fetch();
  }

  public function create(): bool {
    $stmt = $this->db->prepare('INSERT INTO role (label) VALUES (?)');
    $ok = $stmt->execute([$this->label]);
    $this->id = (int) $this->db->lastInsertId();
    return $ok;
  }

  public function update(): bool {
    $stmt = $this->db->prepare('UPDATE role SET label = ? WHERE id = ?');
    return $stmt->execute([$this->label, $this->id]);
  }

  public function delete(): bool {
    $stmt = $this->db->prepare('DELETE FROM role WHERE id = ?');
    return $stmt->execute([$this->id]);
  }
}