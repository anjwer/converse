<?php
namespace app\models;

class EmailVerificationToken {

  private $db;

  public function __construct($db) {
    $this->db = $db;
  }

  public function create(int $userId, string $email, string $tokenHash, string $expiresAt): void {
    $stmt = $this->db->prepare(
      'INSERT INTO email_verification (id_user, email, token_hash, expires_at, created_at)
       VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([$userId, $email, $tokenHash, $expiresAt, date('Y-m-d H:i:s')]);
  }

  public function findValidByHash(string $tokenHash) {
    $stmt = $this->db->prepare(
      'SELECT id, id_user, email
       FROM email_verification
       WHERE token_hash = ? AND used_at IS NULL AND expires_at > ?'
    );
    $stmt->execute([$tokenHash, date('Y-m-d H:i:s')]);
    return $stmt->fetch();
  }

  public function markUsed(int $id): bool {
    $stmt = $this->db->prepare(
      'UPDATE email_verification SET used_at = ?
       WHERE id = ? AND used_at IS NULL AND expires_at > ?'
    );
    $now = date('Y-m-d H:i:s');
    $stmt->execute([$now, $id, $now]);
    return $stmt->rowCount() === 1;
  }

  public function invalidateForUser(int $userId): void {
    $stmt = $this->db->prepare(
      'UPDATE email_verification SET used_at = ?
       WHERE id_user = ? AND used_at IS NULL'
    );
    $stmt->execute([date('Y-m-d H:i:s'), $userId]);
  }

  public function countSince(int $userId, string $since): int {
    $stmt = $this->db->prepare(
      'SELECT COUNT(*) FROM email_verification
       WHERE id_user = ? AND created_at >= ?'
    );
    $stmt->execute([$userId, $since]);
    return (int) $stmt->fetchColumn();
  }

  public function purgeOlderThan(string $date): void {
    $stmt = $this->db->prepare('DELETE FROM email_verification WHERE created_at < ?');
    $stmt->execute([$date]);
  }
}
