<?php
namespace app\models;

/**
 * Jetons de réinitialisation de mot de passe (table password_reset).
 * Seule l'empreinte SHA-256 du jeton est stockée.
 */
class PasswordReset {

  private $db;

  public function __construct($db) {
    $this->db = $db;
  }

  public function create(int $userId, string $tokenHash, string $expiresAt): void {
    $stmt = $this->db->prepare(
      'INSERT INTO password_reset (id_user, token_hash, expires_at, created_at) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$userId, $tokenHash, $expiresAt, date('Y-m-d H:i:s')]);
  }

  /** @return array|false  ['id' => ..., 'id_user' => ...] si le jeton existe, n'est pas utilisé et n'a pas expiré */
  public function findValidByHash(string $tokenHash) {
    $stmt = $this->db->prepare(
      'SELECT id, id_user FROM password_reset
       WHERE token_hash = ? AND used_at IS NULL AND expires_at > ?'
    );
    $stmt->execute([$tokenHash, date('Y-m-d H:i:s')]);
    return $stmt->fetch();
  }

  public function markUsed(int $id): void {
    $stmt = $this->db->prepare('UPDATE password_reset SET used_at = ? WHERE id = ?');
    $stmt->execute([date('Y-m-d H:i:s'), $id]);
  }

  /** Rend inutilisables les jetons encore valides de cet utilisateur (on garde les lignes pour la limitation). */
  public function invalidateForUser(int $userId): void {
    $stmt = $this->db->prepare('UPDATE password_reset SET used_at = ? WHERE id_user = ? AND used_at IS NULL');
    $stmt->execute([date('Y-m-d H:i:s'), $userId]);
  }

  /** Nombre de demandes faites depuis $since (pour limiter le nombre d'e-mails envoyés). */
  public function countSince(int $userId, string $since): int {
    $stmt = $this->db->prepare('SELECT COUNT(*) FROM password_reset WHERE id_user = ? AND created_at >= ?');
    $stmt->execute([$userId, $since]);
    return (int) $stmt->fetchColumn();
  }

  public function purgeOlderThan(string $date): void {
    $stmt = $this->db->prepare('DELETE FROM password_reset WHERE created_at < ?');
    $stmt->execute([$date]);
  }
}
