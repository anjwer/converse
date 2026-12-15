<?php
namespace app\models;

use app\helpers\Auth;
use PDO;

class Product {

  private $db;
  public $id;
  public $id_model;
  public $size;
  public $id_color;
  public $description;
  public $price;
  public $stock;
  public $image_url;
  public $deleted_at;

  public function __construct($db) {
    $this->db = $db;
  }

  // ---------- CRUD ----------

  public function findAll(): array {
    $stmt = $this->db->query('SELECT * FROM product WHERE deleted_at IS NULL ORDER BY id');
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public function findOrderVariants(): array {
    $stmt = $this->db->query(
      'SELECT p.id, p.size, p.price, p.stock, m.label AS model_name, co.label AS color_name
       FROM product p
       JOIN model m ON m.id = p.id_model
       JOIN color co ON co.id = p.id_color
       JOIN category c ON c.id = m.id_category
       WHERE p.deleted_at IS NULL AND m.deleted_at IS NULL AND c.deleted_at IS NULL
       ORDER BY m.label, p.size, co.label'
    );
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public function findById(int $id) {
    $stmt = $this->db->prepare('SELECT * FROM product WHERE id = ? AND deleted_at IS NULL');
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
  }

  public function create(): bool {
    $stmt = $this->db->prepare('INSERT INTO product (id_model, size, id_color, description, price, stock, image_url) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $ok = $stmt->execute([$this->id_model, $this->size, $this->id_color, $this->description, $this->price, $this->stock ?? 0, $this->image_url]);
    $this->id = (int) $this->db->lastInsertId();
    return $ok;
  }

  public function update(): bool {
    $stmt = $this->db->prepare('UPDATE product SET id_model = ?, size = ?, id_color = ?, description = ?, price = ?, stock = ?, image_url = ? WHERE id = ?');
    return $stmt->execute([$this->id_model, $this->size, $this->id_color, $this->description, $this->price, $this->stock ?? 0, $this->image_url, $this->id]);
  }

  public function delete(): bool {
    if (Auth::role() === Auth::ROLE_ADMIN) {
      $stmt = $this->db->prepare('DELETE FROM product WHERE id = ?');
      $stmt->execute([$this->id]);
      return $stmt->rowCount() === 1;
    }

    $stmt = $this->db->prepare(
      "UPDATE product SET deleted_at = datetime('now')
       WHERE id = ? AND deleted_at IS NULL"
    );
    $stmt->execute([$this->id]);
    return $stmt->rowCount() === 1;
  }

  public function findAvailableSizes(): array {
    $stmt = $this->db->query('SELECT DISTINCT size FROM product WHERE deleted_at IS NULL ORDER BY size');
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
  }

  public function findModelDetails(int $modelId) {
    $stmt = $this->db->prepare(
      'SELECT m.id AS model_id, m.label AS model_name, m.top_type,
              c.label AS category, MIN(p.price) AS min_price
       FROM model m
       JOIN category c ON c.id = m.id_category
       JOIN product p ON p.id_model = m.id
       WHERE m.id = ? AND m.deleted_at IS NULL AND c.deleted_at IS NULL AND p.deleted_at IS NULL
       GROUP BY m.id'
    );
    $stmt->execute([$modelId]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
  }

  public function findVariantsByModel(int $modelId): array {
    return $this->lancer(
      'SELECT p.id, p.size, p.description, p.price, p.image_url,
              co.id AS color_id, co.label AS color
       FROM product p
       JOIN color co ON co.id = p.id_color
       WHERE p.id_model = ? AND p.deleted_at IS NULL
       ORDER BY p.size, co.label',
      [$modelId]
    );
  }

  public function variantExists(int $modelId, float $size, int $colorId, ?int $exceptId = null): bool {
    $sql = 'SELECT COUNT(*) AS n FROM product WHERE deleted_at IS NULL AND id_model = ? AND size = ? AND id_color = ?';
    $params = [$modelId, $size, $colorId];

    if ($exceptId !== null) {
      $sql .= ' AND id != ?';
      $params[] = $exceptId;
    }

    return (int) $this->lancer($sql, $params)[0]['n'] > 0;
  }

  // ---------- Liste : une carte par modèle ----------

  // $f can contain: categorie, modele, top_type, taille, couleur, prix_max, search, sort, page
  public function filtrer(array $f = [], int $parPage = 12): array {
    $parPage = max(1, $parPage);
    [$where, $params] = $this->conditions($f);

    $from = "FROM product p
             JOIN model m    ON m.id = p.id_model
             JOIN category c ON c.id = m.id_category
             JOIN color co   ON co.id = p.id_color
             $where";

    $total = (int) $this->lancer("SELECT COUNT(DISTINCT m.id) AS n $from", $params)[0]['n'];
    $pages = max(1, (int) ceil($total / $parPage));
    $pageValue = isset($f['page']) && is_scalar($f['page']) ? (int) $f['page'] : 1;
    $page = min(max(1, $pageValue), $pages);
    $offset = ($page - 1) * $parPage;

    $sort = isset($f['sort']) && is_string($f['sort']) ? $f['sort'] : 'name';
    $orderBy = match ($sort) {
      'price-asc' => 'MIN(p.price), m.label',
      'price-desc' => 'MIN(p.price) DESC, m.label',
      default => 'm.label',
    };

    $items = $this->lancer(
      "SELECT m.id AS id_model, m.label AS modele, m.top_type, c.label AS categorie,
              MIN(p.price) AS prix_min, MIN(p.image_url) AS image_url,
              GROUP_CONCAT(DISTINCT co.label) AS couleurs
       $from
       GROUP BY m.id
       ORDER BY $orderBy
       LIMIT ? OFFSET ?",
      array_merge($params, [$parPage, $offset])
    );

    return [
      'items' => $items,
      'total' => $total,
      'page'  => $page,
      'pages' => $pages,
    ];
  }

  // ---------- Outils privés ----------

  private function lancer(string $sql, array $params = []): array {
    $stmt = $this->db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  // Construit le WHERE à partir des filtres simples
  private function conditions(array $f): array {
    $sql = 'WHERE p.deleted_at IS NULL AND m.deleted_at IS NULL AND c.deleted_at IS NULL';
    $params = [];

    if (!empty($f['categorie']) && is_scalar($f['categorie'])) {
      $sql .= ' AND m.id_category = ?';
      $params[] = $f['categorie'];
    }
    if (!empty($f['modele']) && is_scalar($f['modele'])) {
      $sql .= ' AND m.id = ?';
      $params[] = $f['modele'];
    }
    if (!empty($f['top_type']) && is_string($f['top_type'])) {
      $sql .= ' AND m.top_type = ?';
      $params[] = $f['top_type'];
    }
    if (!empty($f['taille']) && is_scalar($f['taille']) && is_numeric($f['taille'])) {
      $sql .= ' AND p.size = ?';
      $params[] = $f['taille'];
    }
    if (!empty($f['couleur']) && is_scalar($f['couleur'])) {
      $sql .= ' AND p.id_color = ?';
      $params[] = $f['couleur'];
    }
    if (!empty($f['prix_max']) && is_scalar($f['prix_max']) && is_numeric($f['prix_max'])) {
      $sql .= ' AND p.price <= ?';
      $params[] = $f['prix_max'];
    }
    if (!empty($f['search']) && is_string($f['search'])) {
      $sql .= ' AND m.label LIKE ?';
      $params[] = '%' . trim($f['search']) . '%';
    }

    return [$sql, $params];
  }

    /* ---------- Corbeille ---------- */

  public function findTrashed(): array {
    $stmt = $this->db->query(
      "SELECT p.id,
              m.label || ' · size ' || p.size || ' · ' || co.label AS label,
              p.deleted_at
       FROM product p
       JOIN model m ON m.id = p.id_model
       JOIN color co ON co.id = p.id_color
       WHERE p.deleted_at IS NOT NULL
       ORDER BY p.deleted_at DESC"
    );
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public function findLabelById(int $id): string {
    $stmt = $this->db->prepare(
      "SELECT m.label || ' · size ' || p.size || ' · ' || co.label
       FROM product p
       JOIN model m ON m.id = p.id_model
       JOIN color co ON co.id = p.id_color
       WHERE p.id = ?"
    );
    $stmt->execute([$id]);
    return (string) ($stmt->fetchColumn() ?: ('#' . $id));
  }

  public function restore(int $id): bool {
    $this->db->beginTransaction();
    try {
      $stmt = $this->db->prepare(
        'UPDATE product SET deleted_at = NULL WHERE id = ? AND deleted_at IS NOT NULL'
      );
      $stmt->execute([$id]);
      if ($stmt->rowCount() !== 1) {
        $this->db->rollBack();
        return false;
      }

      $children = $this->db->prepare(
        "UPDATE orders SET deleted_at = NULL
         WHERE deleted_at IS NOT NULL
           AND id IN (SELECT ol.id_order FROM order_line ol WHERE ol.id_product = ?)
           AND NOT EXISTS (SELECT 1 FROM customer c WHERE c.id = orders.id_customer AND c.deleted_at IS NOT NULL)
           AND NOT EXISTS (SELECT 1 FROM user u WHERE u.id = orders.id_user AND u.deleted_at IS NOT NULL)
           AND NOT EXISTS (
             SELECT 1 FROM order_line ol
             JOIN product p ON p.id = ol.id_product
             JOIN model m ON m.id = p.id_model
             JOIN category c ON c.id = m.id_category
             WHERE ol.id_order = orders.id
               AND (p.deleted_at IS NOT NULL OR m.deleted_at IS NOT NULL OR c.deleted_at IS NOT NULL)
           )"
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
      'SELECT COUNT(*) FROM product WHERE id = ? AND deleted_at IS NOT NULL'
    );
    $stmt->execute([$id]);
    return (int) $stmt->fetchColumn() > 0;
  }
}
