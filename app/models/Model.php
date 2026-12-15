<?php
namespace app\models;

use app\helpers\Auth;
use PDO;

// top_type : 'low', 'mid' ou 'high'
class Model {

  private $db;
  public $id;
  public $label;
  public $top_type;
  public $id_category;
  public $deleted_at;

  public function __construct($db) {
    $this->db = $db;
  }

  public function findAll(): array {
    $stmt = $this->db->query('SELECT id, label, top_type, id_category, deleted_at FROM model WHERE deleted_at IS NULL ORDER BY label');
    $stmt->setFetchMode(PDO::FETCH_CLASS, Model::class, [$this->db]);
    return $stmt->fetchAll();
  }

  public function findById(int $id) {
    $stmt = $this->db->prepare('SELECT id, label, top_type, id_category, deleted_at FROM model WHERE id = ? AND deleted_at IS NULL');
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
    if (Auth::role() === Auth::ROLE_ADMIN) {
      $stmt = $this->db->prepare('DELETE FROM model WHERE id = ?');
      $stmt->execute([$this->id]);
      return $stmt->rowCount() === 1;
    }

    $this->db->beginTransaction();
    try {
      $products = $this->db->prepare(
        "UPDATE product SET deleted_at = datetime('now')
         WHERE id_model = ? AND deleted_at IS NULL"
      );
      $products->execute([$this->id]);

      $model = $this->db->prepare(
        "UPDATE model SET deleted_at = datetime('now')
         WHERE id = ? AND deleted_at IS NULL"
      );
      $model->execute([$this->id]);
      if ($model->rowCount() !== 1) {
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

    /* ---------- Corbeille ---------- */

  public function findTrashed(): array {
    $stmt = $this->db->query(
      'SELECT id, label, deleted_at FROM model
       WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC'
    );
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public function findLabelById(int $id): string {
    $stmt = $this->db->prepare('SELECT label FROM model WHERE id = ?');
    $stmt->execute([$id]);
    return (string) ($stmt->fetchColumn() ?: ('#' . $id));
  }

  public function restore(int $id): bool {
    $this->db->beginTransaction();
    try {
      $stmt = $this->db->prepare(
        'UPDATE model SET deleted_at = NULL WHERE id = ? AND deleted_at IS NOT NULL'
      );
      $stmt->execute([$id]);
      if ($stmt->rowCount() !== 1) {
        $this->db->rollBack();
        return false;
      }

      $children = $this->db->prepare(
        "UPDATE product SET deleted_at = NULL
         WHERE id_model = ? AND deleted_at IS NOT NULL
           AND NOT EXISTS (SELECT 1 FROM model m WHERE m.id = product.id_model AND m.deleted_at IS NOT NULL)
           AND NOT EXISTS (SELECT 1 FROM category c JOIN model m ON m.id_category = c.id WHERE m.id = product.id_model AND c.deleted_at IS NOT NULL)"
      );
      $children->execute([$id]);

      $this->db->commit();
      return true;
    } catch (\Throwable $error) {
      if ($this->db->inTransaction()) $this->db->rollBack();
      throw $error;
    }
  }

  public function isTrashed(int $id): bool {
    $stmt = $this->db->prepare(
      'SELECT COUNT(*) FROM model WHERE id = ? AND deleted_at IS NOT NULL'
    );
    $stmt->execute([$id]);
    return (int) $stmt->fetchColumn() > 0;
  }
}
