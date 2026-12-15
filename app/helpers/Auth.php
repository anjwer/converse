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
  private const SUBMISSION_KEY_TTL = 21600;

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
    unset($_SESSION['user'], $_SESSION['next'], $_SESSION['_submission_keys']);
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

  public static function issueSubmissionKey(string $scope): string {
    self::start();
    self::validateSubmissionScope($scope);
    self::pruneSubmissionKeys();

    $key = bin2hex(random_bytes(32));
    $_SESSION['_submission_keys'][$scope][$key] = [
      'created_at' => time(),
      'redirect' => null,
    ];
    return $key;
  }

  public static function hasPendingSubmissionKey(string $scope, string $key): bool {
    self::start();
    self::validateSubmissionScope($scope);
    self::pruneSubmissionKeys();

    $entry = $_SESSION['_submission_keys'][$scope][$key] ?? null;
    return is_array($entry) && ($entry['redirect'] ?? null) === null;
  }

  public static function completedSubmissionRedirect(string $scope, string $key): ?string {
    self::start();
    self::validateSubmissionScope($scope);
    self::pruneSubmissionKeys();

    $redirect = $_SESSION['_submission_keys'][$scope][$key]['redirect'] ?? null;
    return is_string($redirect) && preg_match('#^/(?!/)#', $redirect) === 1
      ? $redirect
      : null;
  }

  public static function completeSubmissionKey(string $scope, string $key, string $redirect): void {
    self::start();
    self::validateSubmissionScope($scope);

    if (preg_match('#^/(?!/)#', $redirect) !== 1) {
      throw new \InvalidArgumentException('Submission redirects must use a local path.');
    }

    $entry = $_SESSION['_submission_keys'][$scope][$key] ?? null;
    if (!is_array($entry) || ($entry['redirect'] ?? null) !== null) {
      throw new \LogicException('The submission key is missing or has already been completed.');
    }

    $_SESSION['_submission_keys'][$scope][$key]['redirect'] = $redirect;
  }

  private static function validateSubmissionScope(string $scope): void {
    if (preg_match('/^[a-z][a-z0-9_.-]{0,63}$/', $scope) !== 1) {
      throw new \InvalidArgumentException('Invalid submission key scope.');
    }
  }

  private static function pruneSubmissionKeys(): void {
    $cutoff = time() - self::SUBMISSION_KEY_TTL;
    foreach ($_SESSION['_submission_keys'] ?? [] as $scope => $keys) {
      foreach ($keys as $key => $entry) {
        if (!is_array($entry) || ($entry['created_at'] ?? 0) < $cutoff) {
          unset($_SESSION['_submission_keys'][$scope][$key]);
        }
      }
      if (empty($_SESSION['_submission_keys'][$scope])) {
        unset($_SESSION['_submission_keys'][$scope]);
      }
    }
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
