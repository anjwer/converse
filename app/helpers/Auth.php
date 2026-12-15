<?php
namespace app\helpers;

/**
 * Session, rôle courant, CSRF et messages flash.
 * Tout ce qui touche à "qui est connecté" passe par cette classe.
 */
class Auth {

  // Doivent correspondre aux libellés de la table `role` (cf. database/seed.php)
  const ROLE_ADMIN    = 'administrateur';
  const ROLE_MANAGER  = 'gestionnaire';
  const ROLE_EMPLOYEE = 'employe';
  const ROLE_VISITOR  = 'visiteur'; // pas en base : simplement "non connecté"

  public static function start(): void {
    if (session_status() !== PHP_SESSION_NONE) {
      return;
    }
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
      'lifetime' => 0,
      'path'     => '/',
      'secure'   => $https,
      'httponly' => true,
      'samesite' => 'Lax',
    ]);
    session_start();
  }

  /* ---------- Utilisateur courant ---------- */

  public static function user(): ?array {
    return $_SESSION['user'] ?? null;
  }

  public static function check(): bool {
    return self::user() !== null;
  }

  public static function role(): string {
    return self::user()['role'] ?? self::ROLE_VISITOR;
  }

  /**
   * Rafraîchit l'identité depuis la base à chaque requête.
   * Toute modification du rôle ou de l'état du compte est donc appliquée immédiatement.
   */
  public static function refreshFromDatabase($db): void {
    $sessionUser = self::user();
    if ($sessionUser === null) {
      return;
    }

    $stmt = $db->prepare(
      'SELECT u.id, u.name, u.email, u.active, u.email_verified_at, r.label AS role
       FROM user u
       JOIN role r ON r.id = u.id_role
       WHERE u.id = ? AND u.deleted_at IS NULL'
    );
    $stmt->execute([(int) ($sessionUser['id'] ?? 0)]);
    $current = $stmt->fetch();

    if (!$current || (int) $current['active'] !== 1 || $current['email_verified_at'] === null) {
      self::logout();
      return;
    }

    $_SESSION['user'] = [
      'id'    => (int) $current['id'],
      'name'  => (string) $current['name'],
      'email' => (string) $current['email'],
      'role'  => (string) $current['role'],
    ];
  }

  /** $roles = [] => tout utilisateur connecté ; sinon l'un des rôles listés. */
  public static function hasRole(array $roles): bool {
    if (!self::check()) {
      return false;
    }
    return $roles === [] || in_array(self::role(), $roles, true);
  }

  public static function login(array $user): void {
    session_regenerate_id(true); // évite la fixation de session
    $_SESSION['user'] = $user;
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
  }

  public static function logout(): void {
    unset($_SESSION['user'], $_SESSION['next']);
    session_regenerate_id(true);
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
  }

  /* ---------- CSRF ---------- */

  public static function csrfToken(): string {
    if (empty($_SESSION['csrf'])) {
      $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
  }

  public static function verifyCsrf(): bool {
    $sent = $_POST['csrf'] ?? '';
    return is_string($sent) && $sent !== '' && hash_equals(self::csrfToken(), $sent);
  }

  /* ---------- Messages flash (succès / erreur) ---------- */

  public static function flash(string $type, string $message): void {
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
  }

  public static function pullFlash(): array {
    $all = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $all;
  }

  /* ---------- Retour vers la page demandée avant connexion ---------- */

  public static function rememberNext(string $uri): void {
    $_SESSION['next'] = $uri;
  }

  public static function pullNext(): ?string {
    $next = $_SESSION['next'] ?? null;
    unset($_SESSION['next']);
    // On n'accepte qu'un chemin local (pas d'open redirect : "//evil.com", "http://...")
    if (is_string($next) && preg_match('#^/(?!/)#', $next) === 1) {
      return $next;
    }
    return null;
  }

  public static function redirect(string $url): void {
    header('Location: ' . $url, true, 302);
    exit;
  }
}
