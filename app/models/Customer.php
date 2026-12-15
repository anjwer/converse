<?php
namespace app\models;

use app\helpers\Auth;
use PDO;

class Customer {

  private $db;
  public $id;
  public $name;
  public $contact;
  public $email;
  public $deleted_at;

  public function __construct($db) {
    $this->db = $db;
  }

  public function findAll(): array {
    $stmt = $this->db->query('SELECT id, name, contact, email, deleted_at FROM customer WHERE deleted_at IS NULL ORDER BY name');
    $stmt->setFetchMode(PDO::FETCH_CLASS, Customer::class, [$this->db]);
    return $stmt->fetchAll();
  }

  public function paginate(int $page, int $perPage = 10): array {
    $perPage = max(1, $perPage);
    $total = (int) $this->db->query('SELECT COUNT(*) FROM customer WHERE deleted_at IS NULL')->fetchColumn();
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min(max(1, $page), $pages);

    $stmt = $this->db->prepare(
      'SELECT id, name, contact, email
       FROM customer
       WHERE deleted_at IS NULL
       ORDER BY name
       LIMIT ? OFFSET ?'
    );
    $stmt->execute([$perPage, ($page - 1) * $perPage]);
    $stmt->setFetchMode(PDO::FETCH_CLASS, Customer::class, [$this->db]);

    return [
      'items' => $stmt->fetchAll(),
      'total' => $total,
      'page' => $page,
      'pages' => $pages,
    ];
  }

  public function findById(int $id) {
    $stmt = $this->db->prepare('SELECT id, name, contact, email, deleted_at FROM customer WHERE id = ? AND deleted_at IS NULL');
    $stmt->execute([$id]);
    $stmt->setFetchMode(PDO::FETCH_CLASS, Customer::class, [$this->db]);
    return $stmt->fetch();
  }

  public function findByEmail(string $email) {
    $stmt = $this->db->prepare('SELECT id, name, contact, email FROM customer WHERE email = ? AND deleted_at IS NULL');
    $stmt->execute([$email]);
    $stmt->setFetchMode(PDO::FETCH_CLASS, Customer::class, [$this->db]);
    return $stmt->fetch();
  }
  
  public function emailExists(string $email, ?int $exceptId = null): bool {
    $sql = 'SELECT COUNT(*) FROM customer WHERE deleted_at IS NULL AND LOWER(email) = LOWER(?)';
    $params = [$email];

    if ($exceptId !== null) {
      $sql .= ' AND id != ?';
      $params[] = $exceptId;
    }

    $stmt = $this->db->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn() > 0;
  }

  public function countOrders(int $id): int {
    $stmt = $this->db->prepare('SELECT COUNT(*) FROM orders WHERE id_customer = ?');
    $stmt->execute([$id]);
    return (int) $stmt->fetchColumn();
  }

  public function create(): bool {
    $stmt = $this->db->prepare('INSERT INTO customer (name, contact, email) VALUES (?, ?, ?)');
    $ok = $stmt->execute([$this->name, $this->contact, $this->email]);
    $this->id = (int) $this->db->lastInsertId();
    return $ok;
  }

  public function update(): bool {
    $stmt = $this->db->prepare('UPDATE customer SET name = ?, contact = ?, email = ? WHERE id = ?');
    return $stmt->execute([$this->name, $this->contact, $this->email, $this->id]);
  }

  public function delete(): bool {
    if (Auth::role() === Auth::ROLE_ADMIN) {
      $stmt = $this->db->prepare('DELETE FROM customer WHERE id = ?');
      $stmt->execute([$this->id]);
      return $stmt->rowCount() === 1;
    }

    $this->db->beginTransaction();
    try {
      $orders = $this->db->prepare(
        "UPDATE orders SET deleted_at = datetime('now')
         WHERE id_customer = ? AND deleted_at IS NULL"
      );
      $orders->execute([$this->id]);

      $customer = $this->db->prepare(
        "UPDATE customer SET deleted_at = datetime('now')
         WHERE id = ? AND deleted_at IS NULL"
      );
      $customer->execute([$this->id]);
      if ($customer->rowCount() !== 1) {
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
