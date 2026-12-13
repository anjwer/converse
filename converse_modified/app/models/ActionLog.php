<?php
namespace app\models;

/**
 * Journal des actions (table action_log). Écriture + lecture seulement :
 * volontairement aucune méthode update/delete, pour garder la trace intacte.
 */
class ActionLog {

  private $db;

  public function __construct($db) {
    $this->db = $db;
  }

  public function create(?int $userId, ?string $userName, string $action, ?string $entity, ?int $entityId, ?string $details, ?string $ip): void {
    $stmt = $this->db->prepare(
      'INSERT INTO action_log (id_user, user_name, action, entity, entity_id, details, ip, created_at)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$userId, $userName, $action, $entity, $entityId, $details, $ip, date('Y-m-d H:i:s')]);
  }

  /**
   * @param array $filters  action (exact), user (contient), from / to (YYYY-MM-DD)
   * @return array{items: array, total: int, page: int, pages: int, perPage: int}
   */
  public function paginate(array $filters, int $page, int $perPage = 20): array {
    $where = [];
    $params = [];

    if (($filters['action'] ?? '') !== '') {
      $where[] = 'action = ?';
      $params[] = $filters['action'];
    }
    if (($filters['user'] ?? '') !== '') {
      // On échappe % et _ pour que la recherche soit littérale
      $like = '%' . addcslashes($filters['user'], '%_\\') . '%';
      $where[] = "user_name LIKE ? ESCAPE '\\'";
      $params[] = $like;
    }
    if (($filters['from'] ?? '') !== '') {
      $where[] = 'created_at >= ?';
      $params[] = $filters['from'] . ' 00:00:00';
    }
    if (($filters['to'] ?? '') !== '') {
      $where[] = 'created_at <= ?';
      $params[] = $filters['to'] . ' 23:59:59';
    }
    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $count = $this->db->prepare("SELECT COUNT(*) FROM action_log $whereSql");
    $count->execute($params);
    $total = (int) $count->fetchColumn();

    $perPage = max(1, $perPage);
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min(max(1, $page), $pages);

    $stmt = $this->db->prepare(
      "SELECT id, id_user, user_name, action, entity, entity_id, details, ip, created_at
       FROM action_log $whereSql
       ORDER BY created_at DESC, id DESC
       LIMIT ? OFFSET ?"
    );
    $stmt->execute(array_merge($params, [$perPage, ($page - 1) * $perPage]));

    return [
      'items'   => $stmt->fetchAll(),
      'total'   => $total,
      'page'    => $page,
      'pages'   => $pages,
      'perPage' => $perPage,
    ];
  }

  /** Valeurs distinctes de `action`, pour le filtre de la page journal. */
  public function distinctActions(): array {
    return $this->db->query('SELECT DISTINCT action FROM action_log ORDER BY action')->fetchAll(\PDO::FETCH_COLUMN);
  }
}
