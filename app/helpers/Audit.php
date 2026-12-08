<?php
namespace app\helpers;

use app\models\ActionLog;

/**
 * Raccourci pour écrire dans le journal des actions :
 *
 *   Audit::log('customer.create', 'customer', $id, $name);
 *
 * L'utilisateur est celui de la session. Pour une action faite "au nom de"
 * quelqu'un qui n'est pas (encore) connecté (échec de connexion, inscription,
 * réinitialisation de mot de passe), on le passe dans $actor = ['id' => .., 'name' => ..].
 *
 * Une panne du journal ne doit JAMAIS faire échouer l'action de l'utilisateur :
 * on attrape toute erreur et on la note dans le log PHP.
 */
class Audit {

  public static function log(
    string $action,
    ?string $entity = null,
    ?int $entityId = null,
    ?string $details = null,
    ?array $actor = null
  ): void {
    try {
      $user = $actor ?? Auth::user();
      $details = $details === null ? null : mb_substr($details, 0, 255);
      $ip = isset($_SERVER['REMOTE_ADDR']) ? substr((string) $_SERVER['REMOTE_ADDR'], 0, 45) : null;

      (new ActionLog(\Flight::db()))->create(
        isset($user['id']) ? (int) $user['id'] : null,
        isset($user['name']) ? (string) $user['name'] : null,
        $action,
        $entity,
        $entityId,
        $details,
        $ip
      );
    } catch (\Throwable $e) {
      error_log('[audit] ' . $e->getMessage());
    }
  }
}
