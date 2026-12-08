<?php
namespace app\models;

use PDO;

class Product {

  private $db;
  public $id;
  public $id_model;
  public $size;
  public $id_color;
  public $description;
  public $price;
  public $image_url;

  public function __construct($db) {
    $this->db = $db;
  }

  // ---------- CRUD ----------

  public function findAll(): array {
    $stmt = $this->db->query('SELECT * FROM product ORDER BY id');
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public function findById(int $id) {
    $stmt = $this->db->prepare('SELECT * FROM product WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
  }

  public function create(): bool {
    $stmt = $this->db->prepare('INSERT INTO product (id_model, size, id_color, description, price, image_url) VALUES (?, ?, ?, ?, ?, ?)');
    $ok = $stmt->execute([$this->id_model, $this->size, $this->id_color, $this->description, $this->price, $this->image_url]);
    $this->id = (int) $this->db->lastInsertId();
    return $ok;
  }

  public function update(): bool {
    $stmt = $this->db->prepare('UPDATE product SET id_model = ?, size = ?, id_color = ?, description = ?, price = ?, image_url = ? WHERE id = ?');
    return $stmt->execute([$this->id_model, $this->size, $this->id_color, $this->description, $this->price, $this->image_url, $this->id]);
  }

  public function delete(): bool {
    $stmt = $this->db->prepare('DELETE FROM product WHERE id = ?');
    return $stmt->execute([$this->id]);
  }

  // ---------- Liste : une carte par modèle ----------

  // $f peut contenir : categorie, taille, couleur, prix_max, page
  public function filtrer(array $f = [], int $parPage = 12): array {
    [$where, $params] = $this->conditions($f);

    // Partie commune aux deux requêtes (comptage et liste)
    $from = "FROM product p
             JOIN model m    ON m.id = p.id_model
             JOIN category c ON c.id = m.id_category
             JOIN color co   ON co.id = p.id_color
             $where";

    // Nombre de modèles et de pages
    $total = (int) $this->lancer("SELECT COUNT(DISTINCT m.id) AS n $from", $params)[0]['n'];
    $pages = max(1, (int) ceil($total / $parPage));
    $page  = min(max(1, (int) ($f['page'] ?? 1)), $pages);
    $offset = ($page - 1) * $parPage;

    // Une ligne par modèle, avec le prix le plus bas de ses déclinaisons
    $items = $this->lancer(
      "SELECT m.id AS id_model, m.label AS modele, m.top_type, c.label AS categorie,
              MIN(p.price) AS prix_min, GROUP_CONCAT(DISTINCT co.label) AS couleurs
       $from
       GROUP BY m.id
       ORDER BY m.label
       LIMIT $parPage OFFSET $offset",
      $params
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
    $sql = 'WHERE 1 = 1';
    $params = [];

    if (!empty($f['categorie'])) {
      $sql .= ' AND m.id_category = ?';
      $params[] = $f['categorie'];
    }
    if (!empty($f['taille'])) {
      $sql .= ' AND p.size = ?';
      $params[] = $f['taille'];
    }
    if (!empty($f['couleur'])) {
      $sql .= ' AND p.id_color = ?';
      $params[] = $f['couleur'];
    }
    if (!empty($f['prix_max'])) {
      $sql .= ' AND p.price <= ?';
      $params[] = $f['prix_max'];
    }

    return [$sql, $params];
  }
}