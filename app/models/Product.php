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

  public function findAll(): array {
    $stmt = $this->db->query('SELECT id, id_model, size, id_color, description, price, image_url FROM product ORDER BY id');
    $stmt->setFetchMode(PDO::FETCH_CLASS, Product::class, [$this->db]);
    return $stmt->fetchAll();
  }

  public function findById(int $id) {
    $stmt = $this->db->prepare('SELECT id, id_model, size, id_color, description, price, image_url FROM product WHERE id = ?');
    $stmt->execute([$id]);
    $stmt->setFetchMode(PDO::FETCH_CLASS, Product::class, [$this->db]);
    return $stmt->fetch();
  }

  public function catalog(array $query = [], int $perPage = 12): array {
    $filters = $this->normalizeCatalogFilters($query);
    $total = $this->countCatalog($filters);
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min($filters['page'], $pages);

    return [
      'items' => $this->findCatalog($filters, $perPage, ($page - 1) * $perPage),
      'total' => $total,
      'page' => $page,
      'pages' => $pages,
      'filters' => $filters,
    ];
  }

  public function findCatalog(array $filters, int $limit, int $offset): array {
    [$where, $params] = $this->catalogConditions($filters);
    $sql = 'SELECT m.id AS model_id, m.label AS model_name, m.top_type,
                   c.label AS category,
                   MIN(p.price) AS min_price,
                   GROUP_CONCAT(DISTINCT co.label) AS colors,
                   (SELECT image_url FROM product image_product
                    WHERE image_product.id_model = m.id
                    ORDER BY image_product.price, image_product.id LIMIT 1) AS image_url
            FROM model m
            JOIN category c ON c.id = m.id_category
            JOIN product p ON p.id_model = m.id
            JOIN color co ON co.id = p.id_color'
            . $where . '
            GROUP BY m.id
            ORDER BY ' . $this->catalogOrder($filters['sort'])
            . ' LIMIT ? OFFSET ?';
    $stmt = $this->db->prepare($sql);
    $stmt->execute(array_merge($params, [$limit, $offset]));
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public function countCatalog(array $filters): int {
    [$where, $params] = $this->catalogConditions($filters);
    $stmt = $this->db->prepare(
      'SELECT COUNT(DISTINCT m.id)
       FROM model m
       JOIN category c ON c.id = m.id_category
       JOIN product p ON p.id_model = m.id
       JOIN color co ON co.id = p.id_color' . $where
    );
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
  }

  public function findAvailableSizes(): array {
    $stmt = $this->db->query('SELECT DISTINCT size FROM product ORDER BY size');
    return array_map('floatval', $stmt->fetchAll(PDO::FETCH_COLUMN));
  }

  public function findModelDetails(int $modelId) {
    $stmt = $this->db->prepare(
      'SELECT m.id AS model_id, m.label AS model_name, m.top_type, c.label AS category
       FROM model m
       JOIN category c ON c.id = m.id_category
       WHERE m.id = ?
       LIMIT 1'
    );
    $stmt->execute([$modelId]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
  }

  public function findVariantsByModel(int $modelId): array {
    $stmt = $this->db->prepare(
      'SELECT p.id, p.size, p.description, p.price, p.image_url,
              co.id AS color_id, co.label AS color
       FROM product p
       JOIN color co ON co.id = p.id_color
       WHERE p.id_model = ?
       ORDER BY co.label, p.size'
    );
    $stmt->execute([$modelId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public function variantExists(int $modelId, float $size, int $colorId, ?int $exceptId = null): bool {
    $sql = 'SELECT COUNT(*) FROM product WHERE id_model = ? AND size = ? AND id_color = ?';
    $params = [$modelId, $size, $colorId];
    if ($exceptId !== null) {
      $sql .= ' AND id != ?';
      $params[] = $exceptId;
    }

    $stmt = $this->db->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn() > 0;
  }

  public function findRelatedModels(int $modelId, int $limit = 4): array {
    $stmt = $this->db->prepare(
      'SELECT m.id AS model_id, m.label AS model_name, m.top_type, c.label AS category,
              MIN(p.price) AS min_price,
              GROUP_CONCAT(DISTINCT co.label) AS colors,
              (SELECT image_url FROM product image_product
               WHERE image_product.id_model = m.id
               ORDER BY image_product.price, image_product.id LIMIT 1) AS image_url
       FROM model current_model
       JOIN model m ON m.id_category = current_model.id_category AND m.id != current_model.id
       JOIN category c ON c.id = m.id_category
       JOIN product p ON p.id_model = m.id
       JOIN color co ON co.id = p.id_color
       WHERE current_model.id = ?
       GROUP BY m.id
       ORDER BY m.label
       LIMIT ?'
    );
    $stmt->execute([$modelId, $limit]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  private function catalogConditions(array $filters): array {
    $conditions = [];
    $params = [];
    $listFilters = [
      'categories' => 'm.id_category',
      'top_types' => 'm.top_type',
      'models' => 'm.id',
      'sizes' => 'p.size',
      'colors' => 'p.id_color',
    ];

    foreach ($listFilters as $key => $column) {
      if (empty($filters[$key])) {
        continue;
      }

      $conditions[] = $column . ' IN (' . implode(',', array_fill(0, count($filters[$key]), '?')) . ')';
      array_push($params, ...$filters[$key]);
    }

    if ($filters['price'] === 'under-50') {
      $conditions[] = 'p.price < ?';
      $params[] = 50;
    } elseif ($filters['price'] === '50-100') {
      $conditions[] = 'p.price BETWEEN ? AND ?';
      array_push($params, 50, 100);
    } elseif ($filters['price'] === 'over-100') {
      $conditions[] = 'p.price > ?';
      $params[] = 100;
    }

    if ($filters['search'] !== '') {
      $conditions[] = '(m.label LIKE ? OR c.label LIKE ? OR co.label LIKE ? OR p.description LIKE ?)';
      $search = '%' . $filters['search'] . '%';
      array_push($params, $search, $search, $search, $search);
    }

    return [$conditions ? ' WHERE ' . implode(' AND ', $conditions) : '', $params];
  }

  private function catalogOrder(string $sort): string {
    $orders = [
      'price-asc' => 'min_price ASC, m.label ASC',
      'price-desc' => 'min_price DESC, m.label ASC',
      'name-desc' => 'm.label DESC',
    ];
    return $orders[$sort] ?? 'm.label ASC';
  }

  private function normalizeCatalogFilters(array $query): array {
    $sorts = ['name-asc', 'name-desc', 'price-asc', 'price-desc'];
    $priceRanges = ['under-50', '50-100', 'over-100'];
    $topTypes = ['low', 'mid', 'high'];
    $rawPage = isset($query['page']) && is_scalar($query['page'])
      ? filter_var($query['page'], FILTER_VALIDATE_INT)
      : 1;

    return [
      'categories' => $this->integerList($query['category'] ?? []),
      'top_types' => array_values(array_intersect($topTypes, $this->stringList($query['top_type'] ?? []))),
      'models' => $this->integerList($query['model'] ?? []),
      'sizes' => $this->sizeList($query['size'] ?? []),
      'colors' => $this->integerList($query['color'] ?? []),
      'price' => isset($query['price']) && is_string($query['price']) && in_array($query['price'], $priceRanges, true)
        ? $query['price']
        : '',
      'sort' => isset($query['sort']) && is_string($query['sort']) && in_array($query['sort'], $sorts, true)
        ? $query['sort']
        : 'name-asc',
      'search' => isset($query['search']) && is_string($query['search'])
        ? trim(substr($query['search'], 0, 100))
        : '',
      'page' => is_int($rawPage) && $rawPage > 0 ? $rawPage : 1,
    ];
  }

  private function integerList($values): array {
    if (!is_array($values)) {
      return [];
    }

    $result = [];
    foreach ($values as $value) {
      $id = filter_var($value, FILTER_VALIDATE_INT);
      if ($id !== false && $id > 0) {
        $result[] = $id;
      }
    }
    return array_values(array_unique($result));
  }

  private function stringList($values): array {
    return is_array($values)
      ? array_values(array_filter($values, 'is_string'))
      : [];
  }

  private function sizeList($values): array {
    if (!is_array($values)) {
      return [];
    }

    $result = [];
    foreach ($values as $value) {
      if (is_scalar($value) && is_numeric($value)) {
        $result[] = (float) $value;
      }
    }
    return array_values(array_unique($result));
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
}