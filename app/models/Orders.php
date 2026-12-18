<?php
namespace app\models;

use app\helpers\Auth;
use PDO;

// Status values defined by database/schema.sql.
class Orders {

  private $db;
  public $id;
  public $id_customer;
  public $id_user;
  public $total_amount;
  public $date_order;
  public $status;
  public $deleted_at;

  public function __construct($db) {
    $this->db = $db;
  }

  public function findAll(): array {
    $stmt = $this->db->query(
      'SELECT id, id_customer, id_user, total_amount, date_order, status, deleted_at
       FROM orders
       WHERE deleted_at IS NULL
       ORDER BY date_order DESC'
    );
    $stmt->setFetchMode(PDO::FETCH_CLASS, Orders::class, [$this->db]);
    return $stmt->fetchAll();
  }

  public function compter(?string $statut = null): int {
    $sql = 'SELECT COUNT(*) FROM orders WHERE deleted_at IS NULL';
    $params = [];
    if ($statut !== null && $statut !== '') {
      $sql .= ' AND status = ?';
      $params[] = $statut;
    }
    $stmt = $this->db->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
  }

  public function lister(?string $statut = null, ?int $limite = null, int $decalage = 0): array {
    $sql = 'SELECT id, id_customer, id_user, total_amount, date_order, status, deleted_at
            FROM orders
            WHERE deleted_at IS NULL';
    $params = [];

    if ($statut !== null && $statut !== '') {
      $sql .= ' AND status = ?';
      $params[] = $statut;
    }

    $sql .= ' ORDER BY date_order DESC, id DESC';

    if ($limite !== null) {
      $sql .= ' LIMIT ? OFFSET ?';
      $params[] = max(1, $limite);
      $params[] = max(0, $decalage);
    }

    $stmt = $this->db->prepare($sql);
    $stmt->execute($params);
    $stmt->setFetchMode(PDO::FETCH_CLASS, Orders::class, [$this->db]);
    return $stmt->fetchAll();
  }

  public function findById(int $id) {
    $stmt = $this->db->prepare(
      'SELECT id, id_customer, id_user, total_amount, date_order, status, deleted_at
       FROM orders
       WHERE id = ? AND deleted_at IS NULL'
    );
    $stmt->execute([$id]);
    $stmt->setFetchMode(PDO::FETCH_CLASS, Orders::class, [$this->db]);
    return $stmt->fetch();
  }

  public function findForUser(int $userId): array {
    $stmt = $this->db->prepare(
      'SELECT o.id, o.id_customer, o.id_user, o.total_amount, o.date_order, o.status,
              c.name AS customer_name,
              COUNT(ol.id) AS line_count,
              o.total_amount AS total
       FROM orders o
       JOIN customer c ON c.id = o.id_customer
       LEFT JOIN order_line ol ON ol.id_order = o.id
       WHERE o.id_user = ?
         AND o.deleted_at IS NULL
         AND c.deleted_at IS NULL
       GROUP BY o.id
       ORDER BY o.date_order DESC, o.id DESC'
    );
    $stmt->execute([$userId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public function paginate(?int $userId, array $filters = [], int $perPage = 10): array {
    $perPage = max(1, $perPage);
    $where = ['o.deleted_at IS NULL', 'c.deleted_at IS NULL'];
    $params = [];
    if ($userId !== null) {
      $where[] = 'o.id_user = ?';
      $params[] = $userId;
    }

    $search = isset($filters['search']) && is_scalar($filters['search'])
      ? trim((string) $filters['search'])
      : '';
    if ($search !== '') {
      $where[] = '(LOWER(c.name) LIKE LOWER(?) OR CAST(o.id AS TEXT) LIKE ?)';
      $pattern = '%' . $search . '%';
      $params[] = $pattern;
      $params[] = $pattern;
    }

    $status = isset($filters['status']) && is_string($filters['status'])
      ? $filters['status']
      : '';
    if (in_array($status, ['draft', 'validated', 'delivered', 'cancelled'], true)) {
      $where[] = 'o.status = ?';
      $params[] = $status;
    }

    if (!empty($filters['overdue'])) {
      $days = (int) $this->db->query('SELECT overdue_days FROM alert WHERE id = 1')->fetchColumn();
      $where[] = "o.status IN ('draft', 'validated') AND datetime(o.date_order) <= datetime('now', '-' || ? || ' days')";
      $params[] = $days;
    }

    foreach (['date_from' => '>=', 'date_to' => '<='] as $filter => $operator) {
      $date = isset($filters[$filter]) && is_string($filters[$filter])
        ? $filters[$filter]
        : '';
      if ($date !== '') {
        $where[] = 'date(o.date_order) ' . $operator . ' ?';
        $params[] = $date;
      }
    }

    $from = 'FROM orders o JOIN customer c ON c.id = o.id_customer
             JOIN user u ON u.id = o.id_user';
    $whereSql = ' WHERE ' . implode(' AND ', $where);

    $count = $this->db->prepare('SELECT COUNT(*) ' . $from . $whereSql);
    $count->execute($params);
    $total = (int) $count->fetchColumn();

    $pages = max(1, (int) ceil($total / $perPage));
    $requestedPage = isset($filters['page']) && is_scalar($filters['page'])
      ? filter_var($filters['page'], FILTER_VALIDATE_INT)
      : 1;
    $page = $requestedPage === false ? 1 : min(max(1, $requestedPage), $pages);

    $sort = isset($filters['sort']) && is_string($filters['sort'])
      ? $filters['sort']
      : 'date_desc';
    $orderBy = [
      'date_desc' => 'o.date_order DESC, o.id DESC',
      'date_asc' => 'o.date_order ASC, o.id ASC',
      'total_desc' => 'o.total_amount DESC, o.date_order DESC, o.id DESC',
      'total_asc' => 'o.total_amount ASC, o.date_order ASC, o.id ASC',
    ][$sort] ?? 'o.date_order DESC, o.id DESC';

    $stmt = $this->db->prepare(
      'SELECT o.id, o.id_customer, o.id_user, o.total_amount, o.date_order, o.status,
              u.name AS employee_name,
              c.name AS customer_name,
              COUNT(ol.id) AS line_count,
              o.total_amount AS total
       ' . $from . '
       LEFT JOIN order_line ol ON ol.id_order = o.id' . $whereSql . '
       GROUP BY o.id
       ORDER BY ' . $orderBy . '
       LIMIT ? OFFSET ?'
    );
    $stmt->execute(array_merge($params, [$perPage, ($page - 1) * $perPage]));

    return [
      'items' => $stmt->fetchAll(PDO::FETCH_ASSOC),
      'total' => $total,
      'page' => $page,
      'pages' => $pages,
      'perPage' => $perPage,
    ];
  }

  public function findDetails(int $id, ?int $userId): ?array {
    $userFilter = $userId === null ? '' : 'AND o.id_user = ?';
    $params = $userId === null ? [$id] : [$id, $userId];
    $stmt = $this->db->prepare(
      'SELECT o.id, o.id_customer, o.id_user, o.total_amount, o.date_order, o.status,
              u.name AS employee_name,
              c.name AS customer_name, c.email AS customer_email,
              c.contact AS customer_contact,
              o.total_amount AS total
       FROM orders o
       JOIN customer c ON c.id = o.id_customer
       JOIN user u ON u.id = o.id_user
       LEFT JOIN order_line ol ON ol.id_order = o.id
       WHERE o.id = ? ' . $userFilter . '
         AND o.deleted_at IS NULL
         AND c.deleted_at IS NULL
       GROUP BY o.id'
    );
    $stmt->execute($params);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
      return null;
    }

    $lines = $this->db->prepare(
      'SELECT ol.id_product, ol.quantity, ol.unit_price,
              m.label AS model_name, co.label AS color_name, p.size
       FROM order_line ol
       JOIN product p ON p.id = ol.id_product
       JOIN model m ON m.id = p.id_model
       JOIN color co ON co.id = p.id_color
       WHERE ol.id_order = ?
       ORDER BY ol.id'
    );
    $lines->execute([$id]);

    $history = $this->findStatusHistory($id);

    return [
      'order' => $order,
      'items' => $lines->fetchAll(PDO::FETCH_ASSOC),
      'history' => $history,
    ];
  }

  public function findStatusHistory(int $orderId): array {
    $stmt = $this->db->prepare(
      'SELECT h.old_status, h.new_status, h.changed_at, u.name AS user_name
       FROM order_status_history h
       LEFT JOIN user u ON u.id = h.id_user
       WHERE h.id_order = ?
       ORDER BY h.changed_at ASC, h.id ASC'
    );
    $stmt->execute([$orderId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public function createWithItems(int $customerId, int $userId, array $items): int {
    if ($items === []) {
      throw new \InvalidArgumentException('An order must contain at least one item.');
    }

    $this->db->beginTransaction();

    try {
      $order = $this->db->prepare('INSERT INTO orders (id_customer, id_user) VALUES (?, ?)');
      $order->execute([$customerId, $userId]);
      $orderId = (int) $this->db->lastInsertId();

      $line = $this->db->prepare(
        'INSERT INTO order_line (id_order, id_product, quantity, unit_price)
         SELECT ?, id, ?, price FROM product WHERE id = ? AND deleted_at IS NULL'
      );
      $decrementStock = $this->db->prepare(
        'UPDATE product SET stock = COALESCE(stock, 0) - CAST(? AS INTEGER) WHERE id = ? AND COALESCE(stock, 0) >= CAST(? AS INTEGER)'
      );
      $movement = new StockMovement($this->db);

      foreach ($items as $productId => $quantity) {
        $qty = (int) $quantity;
        $pid = (int) $productId;

        $line->execute([$orderId, $qty, $pid]);
        if ($line->rowCount() !== 1) {
          throw new \RuntimeException('A selected product is no longer available.');
        }

        $decrementStock->execute([$qty, $pid, $qty]);
        if ($decrementStock->rowCount() !== 1) {
          throw new \RuntimeException('Insufficient stock for a selected product.');
        }

        $movement->record($pid, -$qty);
      }

      $this->updateStoredTotal($orderId);

      $this->db->commit();
      return $orderId;
    } catch (\Throwable $error) {
      if ($this->db->inTransaction()) {
        $this->db->rollBack();
      }
      throw $error;
    }
  }

  public function updateWithItems(int $orderId, int $userId, int $customerId, array $quantities): void {
    if ($quantities === []) {
      throw new \InvalidArgumentException('An order must contain at least one item.');
    }

    $this->db->beginTransaction();

    try {
      $check = $this->db->prepare('SELECT status FROM orders WHERE id = ? AND id_user = ? AND deleted_at IS NULL');
      $check->execute([$orderId, $userId]);
      $order = $check->fetch(PDO::FETCH_ASSOC);
      if (!$order || $order['status'] !== 'draft') {
        throw new \RuntimeException('Order is not editable.');
      }

      $update = $this->db->prepare(
        'UPDATE orders SET id_customer = ?
         WHERE id = ? AND id_user = ? AND deleted_at IS NULL'
      );
      $update->execute([$customerId, $orderId, $userId]);

      $oldLinesStmt = $this->db->prepare('SELECT id_product, quantity FROM order_line WHERE id_order = ?');
      $oldLinesStmt->execute([$orderId]);
      $oldLines = $oldLinesStmt->fetchAll(PDO::FETCH_ASSOC);

      $restoreStock = $this->db->prepare('UPDATE product SET stock = COALESCE(stock, 0) + ? WHERE id = ?');
      $movement = new StockMovement($this->db);
      foreach ($oldLines as $oldLine) {
        $oldQty = (int) $oldLine['quantity'];
        $oldPid = (int) $oldLine['id_product'];
        $restoreStock->execute([$oldQty, $oldPid]);
        $movement->record($oldPid, $oldQty);
      }

      $deleteLines = $this->db->prepare('DELETE FROM order_line WHERE id_order = ?');
      $deleteLines->execute([$orderId]);

      $insertLine = $this->db->prepare(
        'INSERT INTO order_line (id_order, id_product, quantity, unit_price)
         SELECT ?, id, ?, price FROM product WHERE id = ? AND deleted_at IS NULL'
      );
      $decrementStock = $this->db->prepare(
        'UPDATE product SET stock = COALESCE(stock, 0) - CAST(? AS INTEGER) WHERE id = ? AND COALESCE(stock, 0) >= CAST(? AS INTEGER)'
      );
      foreach ($quantities as $productId => $quantity) {
        $qty = (int) $quantity;
        $pid = (int) $productId;

        $insertLine->execute([$orderId, $qty, $pid]);
        if ($insertLine->rowCount() !== 1) {
          throw new \RuntimeException('A selected product is no longer available.');
        }

        $decrementStock->execute([$qty, $pid, $qty]);
        if ($decrementStock->rowCount() !== 1) {
          throw new \RuntimeException('Insufficient stock for a selected product.');
        }

        $movement->record($pid, -$qty);
      }

      $this->updateStoredTotal($orderId);

      $this->db->commit();
    } catch (\Throwable $error) {
      if ($this->db->inTransaction()) {
        $this->db->rollBack();
      }
      throw $error;
    }
  }

  private function updateStoredTotal(int $orderId): void {
    $stmt = $this->db->prepare(
      'UPDATE orders SET total_amount = COALESCE((
         SELECT SUM(quantity * unit_price) FROM order_line WHERE id_order = ?
       ), 0) WHERE id = ?'
    );
    $stmt->execute([$orderId, $orderId]);
  }

  public function updateStatus(int $orderId, ?int $ownerId, string $newStatus, int $actorUserId): bool {
      if (!in_array($newStatus, ['validated', 'cancelled'], true)) {
          throw new \InvalidArgumentException('Invalid status transition.');
      }
      if ($actorUserId <= 0) {
          throw new \InvalidArgumentException('A valid user is required for a status change.');
      }

      $this->db->beginTransaction();

      try {
          $ownerFilter = $ownerId === null ? '' : 'AND id_user = ?';
          $orderParams = [$orderId];
          if ($ownerId !== null) {
              $orderParams[] = $ownerId;
          }
          $currentStmt = $this->db->prepare(
              "SELECT status FROM orders WHERE id = ? $ownerFilter AND deleted_at IS NULL"
          );
          $currentStmt->execute($orderParams);
          $oldStatus = $currentStmt->fetchColumn();
          if ($oldStatus !== 'draft') {
              $this->db->rollBack();
              return false;
          }

          $params = [$newStatus, $orderId];
          if ($ownerId !== null) {
              $params[] = $ownerId;
          }
          $stmt = $this->db->prepare(
              "UPDATE orders SET status = ?
              WHERE id = ? $ownerFilter
                AND status = 'draft'
                AND deleted_at IS NULL"
          );
          $stmt->execute($params);

          if ($stmt->rowCount() !== 1) {
              $this->db->rollBack();
              return false;
          }

          $history = $this->db->prepare(
              'INSERT INTO order_status_history (id_order, old_status, new_status, id_user)
               VALUES (?, ?, ?, ?)'
          );
          $history->execute([$orderId, $oldStatus, $newStatus, $actorUserId]);

          if ($newStatus === 'cancelled') {
              $linesStmt = $this->db->prepare('SELECT id_product, quantity FROM order_line WHERE id_order = ?');
              $linesStmt->execute([$orderId]);
              $restoreStock = $this->db->prepare('UPDATE product SET stock = COALESCE(stock, 0) + ? WHERE id = ?');
              $movement = new StockMovement($this->db);

              foreach ($linesStmt->fetchAll(PDO::FETCH_ASSOC) as $line) {
                  $qty = (int) $line['quantity'];
                  $pid = (int) $line['id_product'];
                  $restoreStock->execute([$qty, $pid]);
                  $movement->record($pid, $qty);
              }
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

  // date_order est rempli automatiquement par la base (datetime('now'))
  public function create(): bool {
    $stmt = $this->db->prepare('INSERT INTO orders (id_customer, id_user, total_amount, status) VALUES (?, ?, ?, ?)');
    $ok = $stmt->execute([$this->id_customer, $this->id_user, $this->total_amount ?? 0, $this->status ?? 'draft']);
    $this->id = (int) $this->db->lastInsertId();
    return $ok;
  }

  public function update(): bool {
    $stmt = $this->db->prepare('UPDATE orders SET id_customer = ?, id_user = ?, total_amount = ?, status = ? WHERE id = ?');
    return $stmt->execute([$this->id_customer, $this->id_user, $this->total_amount ?? 0, $this->status, $this->id]);
  }

  public function delete(): bool {
    if (Auth::role() === Auth::ROLE_ADMIN) {
      $stmt = $this->db->prepare('DELETE FROM orders WHERE id = ?');
      $stmt->execute([$this->id]);
      return $stmt->rowCount() === 1;
    }

    $stmt = $this->db->prepare(
      "UPDATE orders
       SET deleted_at = datetime('now')
       WHERE id = ? AND deleted_at IS NULL AND status = 'cancelled'"
    );
    $stmt->execute([$this->id]);
    return $stmt->rowCount() === 1;
  }

  public function getDashboardStats(string $from, string $to, string $status = 'draft'): array {
    if (!in_array($status, ['draft', 'validated', 'delivered', 'cancelled'], true)) {
      $status = 'draft';
    }

    $statusStmt = $this->db->prepare(
      'SELECT COUNT(*) FROM orders WHERE deleted_at IS NULL AND status = ? AND date(date_order) BETWEEN ? AND ?'
    );
    $statusStmt->execute([$status, $from, $to]);
    $statusOrders = (int) $statusStmt->fetchColumn();
    $summaryStmt = $this->db->prepare(
      'SELECT COUNT(DISTINCT o.id) AS orders,
              COALESCE(SUM(ol.quantity * ol.unit_price), 0) AS revenue,
              COALESCE(SUM(ol.quantity), 0) AS units
       FROM orders o
       LEFT JOIN order_line ol ON ol.id_order = o.id
       WHERE o.deleted_at IS NULL AND date(o.date_order) BETWEEN ? AND ?'
    );
    $summaryStmt->execute([$from, $to]);
    $summary = $summaryStmt->fetch(PDO::FETCH_ASSOC);

    $chartStmt = $this->db->prepare(
      'SELECT date(o.date_order) AS date,
              COALESCE(SUM(ol.quantity * ol.unit_price), 0) AS revenue
       FROM orders o
       LEFT JOIN order_line ol ON ol.id_order = o.id
       WHERE o.deleted_at IS NULL AND date(o.date_order) BETWEEN ? AND ?
       GROUP BY date(o.date_order)
       ORDER BY date(o.date_order)'
    );
    $chartStmt->execute([$from, $to]);

    $sellersStmt = $this->db->prepare(
      'SELECT m.label AS model, SUM(ol.quantity) AS quantity,
              SUM(ol.quantity * ol.unit_price) AS revenue
       FROM orders o
       JOIN order_line ol ON ol.id_order = o.id
       JOIN product p ON p.id = ol.id_product
       JOIN model m ON m.id = p.id_model
       WHERE o.deleted_at IS NULL AND p.deleted_at IS NULL AND m.deleted_at IS NULL AND date(o.date_order) BETWEEN ? AND ?
       GROUP BY m.id
       ORDER BY quantity DESC, m.label
       LIMIT 5'
    );
    $sellersStmt->execute([$from, $to]);

    $orders = (int) $summary['orders'];
    $revenue = (float) $summary['revenue'];

    return [
      'summary' => [
        'orders' => $orders,
        'revenue' => $revenue,
        'units' => (int) $summary['units'],
        'average_order' => $orders > 0 ? $revenue / $orders : 0.0,
        'status' => $status,
        'status_orders' => $statusOrders,
      ],
      'chart' => $chartStmt->fetchAll(PDO::FETCH_ASSOC),
      'best_sellers' => $sellersStmt->fetchAll(PDO::FETCH_ASSOC),
    ];
  }

    /* ---------- Corbeille ---------- */

  public function findTrashed(): array {
    $stmt = $this->db->query(
      "SELECT o.id, 'Order #' || o.id || ' · ' || o.status AS label, o.deleted_at
       FROM orders o
       WHERE o.deleted_at IS NOT NULL
       ORDER BY o.deleted_at DESC"
    );
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
  }

  public function findLabelById(int $id): string {
    $stmt = $this->db->prepare("SELECT 'Order #' || id || ' · ' || status FROM orders WHERE id = ?");
    $stmt->execute([$id]);
    return (string) ($stmt->fetchColumn() ?: ('#' . $id));
  }

  public function restore(int $id): bool {
    $stmt = $this->db->prepare(
      'UPDATE orders SET deleted_at = NULL WHERE id = ? AND deleted_at IS NOT NULL'
    );
    $stmt->execute([$id]);
    return $stmt->rowCount() === 1;
  }

  public function isTrashed(int $id): bool {
    $stmt = $this->db->prepare(
      'SELECT COUNT(*) FROM orders WHERE id = ? AND deleted_at IS NOT NULL'
    );
    $stmt->execute([$id]);
    return (int) $stmt->fetchColumn() > 0;
  }

  public function valider(array $data, ?int $exceptId = null): array {
    $values = [];
    $errors = [];

    // id_customer
    $idCustomer = filter_var($data['id_customer'] ?? null, FILTER_VALIDATE_INT);
    if ($idCustomer === false || $idCustomer < 1) {
      $errors['id_customer'] = 'obligatoire, entier positif attendu';
    } else {
      $customer = (new Customer($this->db))->findById((int) $idCustomer);
      if (!$customer) {
        $errors['id_customer'] = 'client introuvable';
      } else {
        $values['id_customer'] = (int) $idCustomer;
      }
    }

    // id_user (obligatoire pour create seulement)
    if ($exceptId === null) {
      $idUser = filter_var($data['id_user'] ?? null, FILTER_VALIDATE_INT);
      if ($idUser === false || $idUser < 1) {
        $errors['id_user'] = 'obligatoire, entier positif attendu';
      } else {
        $values['id_user'] = (int) $idUser;
      }
    }

    // items
    $items = $data['items'] ?? [];
    if (!is_array($items) || $items === []) {
      $errors['items'] = 'obligatoire, au moins un produit';
    } else {
      $quantities = [];
      $products = (new Product($this->db))->findOrderVariants();
      $productIds = [];
      foreach ($products as $p) {
        $productIds[(int) $p['id']] = true;
      }

      foreach ($items as $i => $item) {
        if (!is_array($item)) {
          $errors['items'] = 'chaque ligne doit être un objet avec product_id et quantity';
          break;
        }
        $pid = filter_var($item['product_id'] ?? null, FILTER_VALIDATE_INT);
        $qty = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT);
        if ($pid === false || !isset($productIds[(int) $pid])) {
          $errors['items'] = 'product_id invalide ou inconnu à l\'index ' . $i;
          break;
        }
        if ($qty === false || $qty < 1) {
          $errors['items'] = 'quantity doit être un entier positif à l\'index ' . $i;
          break;
        }
        $quantities[(int) $pid] = ($quantities[(int) $pid] ?? 0) + (int) $qty;
      }

      if (!isset($errors['items'])) {
        $values['items'] = $quantities;
      }
    }

    return [$values, $errors];
  }
}
