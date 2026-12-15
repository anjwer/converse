<?php
namespace app\models;

use app\helpers\Auth;
use PDO;

class User {

  private $db;
  public $id;
  public $email;
  public $password;
  public $name;
  public $active;
  public $id_role;
  public $deleted_at;
  public $email_verified_at;
  public $pending_email;

  public function __construct($db) {
    $this->db = $db;
  }

  public function findAll(): array {
    $stmt = $this->db->query(
      'SELECT id, email, password, name, active, id_role, deleted_at, email_verified_at, pending_email
       FROM user WHERE deleted_at IS NULL ORDER BY name'
    );
    $stmt->setFetchMode(PDO::FETCH_CLASS, User::class, [$this->db]);
    return $stmt->fetchAll();
  }

  public function findAllWithRole(): array {
    $sql = 'SELECT u.id, u.name, u.email, u.active, u.id_role, u.deleted_at,
                   u.email_verified_at, u.pending_email, r.label AS role_label
            FROM user u
            JOIN role r ON r.id = u.id_role
            WHERE u.deleted_at IS NULL
            ORDER BY u.name';
    return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
  }

  public function findWithRoleById(int $id): ?array {
    $stmt = $this->db->prepare(
      'SELECT u.id, u.name, u.email, u.active, u.id_role, u.deleted_at,
              u.email_verified_at, u.pending_email, r.label AS role_label
       FROM user u
       JOIN role r ON r.id = u.id_role
       WHERE u.id = ? AND u.deleted_at IS NULL'
    );
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
  }

  public function findById(int $id) {
    $stmt = $this->db->prepare(
      'SELECT id, email, password, name, active, id_role, deleted_at, email_verified_at, pending_email
       FROM user WHERE id = ? AND deleted_at IS NULL'
    );
    $stmt->execute([$id]);
    $stmt->setFetchMode(PDO::FETCH_CLASS, User::class, [$this->db]);
    return $stmt->fetch();
  }

  public function findByEmail(string $email) {
    $stmt = $this->db->prepare(
      'SELECT id, email, password, name, active, id_role, deleted_at, email_verified_at, pending_email
       FROM user WHERE email = ? AND deleted_at IS NULL'
    );
    $stmt->execute([$email]);
    $stmt->setFetchMode(PDO::FETCH_CLASS, User::class, [$this->db]);
    return $stmt->fetch();
  }

  public function findByEmailOrPendingEmail(string $email) {
    $stmt = $this->db->prepare(
      'SELECT id, email, password, name, active, id_role, deleted_at, email_verified_at, pending_email
       FROM user
       WHERE deleted_at IS NULL AND (email = ? OR pending_email = ?)
       LIMIT 1'
    );
    $stmt->execute([$email, $email]);
    $stmt->setFetchMode(PDO::FETCH_CLASS, User::class, [$this->db]);
    return $stmt->fetch();
  }

  public function emailExists(string $email, ?int $exceptId = null): bool {
    $sql = 'SELECT COUNT(*) FROM user
            WHERE (LOWER(email) = LOWER(?) OR LOWER(pending_email) = LOWER(?))';
    $params = [$email, $email];

    if ($exceptId !== null) {
      $sql .= ' AND id != ?';
      $params[] = $exceptId;
    }

    $stmt = $this->db->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn() > 0;
  }

  // Le mot de passe doit être haché avant l'appel : $u->password = password_hash($clair, PASSWORD_DEFAULT);
  public function create(): bool {
    $stmt = $this->db->prepare(
      'INSERT INTO user (email, password, name, active, id_role, email_verified_at, pending_email)
       VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $ok = $stmt->execute([
      $this->email,
      $this->password,
      $this->name,
      $this->active ?? 1,
      $this->id_role,
      $this->email_verified_at ?? null,
      $this->pending_email ?? null,
    ]);
    $this->id = (int) $this->db->lastInsertId();
    return $ok;
  }

  public function update(): bool {
    $stmt = $this->db->prepare(
      'UPDATE user
       SET email = ?, password = ?, name = ?, active = ?, id_role = ?, email_verified_at = ?, pending_email = ?
       WHERE id = ? AND deleted_at IS NULL'
    );
    return $stmt->execute([
      $this->email,
      $this->password,
      $this->name,
      $this->active,
      $this->id_role,
      $this->email_verified_at,
      $this->pending_email,
      $this->id,
    ]);
  }

  public function delete(): bool {
    if (Auth::role() === Auth::ROLE_ADMIN) {
      $stmt = $this->db->prepare('DELETE FROM user WHERE id = ?');
      $stmt->execute([$this->id]);
      return $stmt->rowCount() === 1;
    }

    $this->db->beginTransaction();
    try {
      $orders = $this->db->prepare(
        "UPDATE orders SET deleted_at = datetime('now')
         WHERE id_user = ? AND deleted_at IS NULL"
      );
      $orders->execute([$this->id]);

      $user = $this->db->prepare(
        "UPDATE user SET deleted_at = datetime('now')
         WHERE id = ? AND deleted_at IS NULL"
      );
      $user->execute([$this->id]);
      if ($user->rowCount() !== 1) {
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

  public function isTrashed(int $id): bool {
    $stmt = $this->db->prepare(
      'SELECT COUNT(*) FROM user WHERE id = ? AND deleted_at IS NOT NULL'
    );
    $stmt->execute([$id]);
    return (int) $stmt->fetchColumn() > 0;
  }
}
