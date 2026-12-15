<?php
namespace app\models;

use app\helpers\Auth;
use PDO;

class Category {

  private $db;
  public $id;
  public $label;
  public $deleted_at;

  public function __construct($db) {
    $this->db = $db;
  }

  public function findAll(): array {
    $stmt = $this->db->query('SELECT id, label, deleted_at FROM category WHERE deleted_at IS NULL ORDER BY label');
    $stmt->setFetchMode(PDO::FETCH_CLASS, Category::class, [$this->db]);
    return $stmt->fetchAll();
  }

  public function findById(int $id) {
    $stmt = $this->db->prepare('SELECT id, label, deleted_at FROM category WHERE id = ? AND deleted_at IS NULL');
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
    if (Auth::role() === Auth::ROLE_ADMIN) {
      $stmt = $this->db->prepare('DELETE FROM category WHERE id = ?');
      $stmt->execute([$this->id]);
      return $stmt->rowCount() === 1;
    }

    $this->db->beginTransaction();
    try {
      $products = $this->db->prepare(
        "UPDATE product SET deleted_at = datetime('now')
         WHERE deleted_at IS NULL
           AND id_model IN (SELECT id FROM model WHERE id_category = ?)"
      );
      $products->execute([$this->id]);

      $models = $this->db->prepare(
        "UPDATE model SET deleted_at = datetime('now')
         WHERE id_category = ? AND deleted_at IS NULL"
      );
      $models->execute([$this->id]);

      $category = $this->db->prepare(
        "UPDATE category SET deleted_at = datetime('now')
         WHERE id = ? AND deleted_at IS NULL"
      );
      $category->execute([$this->id]);
      if ($category->rowCount() !== 1) {
        $this->db->rollBack();
        return false;
      }

      $this->db->commit();
      return true;
    } catch (\Throwable $error) {
      if ($this->db->inTransaction()) {
        $this->db->rollBack();
      }
      throw $error;
    }
  }
}
