<?php
namespace app\models;

class LoginAttempt {

  private $db;

  public function __construct($db) {
    $this->db = $db;
  }

  public function ensureTable(): void {
    $this->db->exec(
      'CREATE TABLE IF NOT EXISTS login_attempt (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        ip TEXT NOT NULL,
        email TEXT NOT NULL,
        attempted_at TEXT NOT NULL
      );
      CREATE INDEX IF NOT EXISTS idx_login_attempt_ip_time ON login_attempt(ip, attempted_at);
      CREATE INDEX IF NOT EXISTS idx_login_attempt_email_time ON login_attempt(email, attempted_at);'
    );
  }

  public function isBlocked(string $email, int $maxAttempts, int $windowMinutes): bool {
    $this->ensureTable();
    $since = date('Y-m-d H:i:s', time() - $windowMinutes * 60);
    $stmt = $this->db->prepare(
      'SELECT COUNT(*) FROM login_attempt
       WHERE attempted_at >= ? AND email = ?'
    );
    $stmt->execute([$since, $email]);
    return (int) $stmt->fetchColumn() >= $maxAttempts;
  }

  public function record(string $ip, string $email): void {
    $this->ensureTable();
    $stmt = $this->db->prepare(
      'INSERT INTO login_attempt (ip, email, attempted_at) VALUES (?, ?, ?)'
    );
    $stmt->execute([$ip, $email, date('Y-m-d H:i:s')]);
  }

  public function clearForEmail(string $email): void {
    $this->ensureTable();
    $stmt = $this->db->prepare('DELETE FROM login_attempt WHERE email = ?');
    $stmt->execute([$email]);
  }

  public function purgeOlderThan(int $windowMinutes): void {
    $this->ensureTable();
    $stmt = $this->db->prepare('DELETE FROM login_attempt WHERE attempted_at < ?');
    $stmt->execute([date('Y-m-d H:i:s', time() - $windowMinutes * 60)]);
  }
}
