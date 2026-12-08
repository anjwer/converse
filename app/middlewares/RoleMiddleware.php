<?php
namespace app\middlewares;

use app\controllers\ErrorController;
use app\helpers\Auth;
use flight\Engine;

/**
 * Contrôle d'accès par rôle.
 *
 *   new RoleMiddleware($app)                      => tout utilisateur connecté
 *   new RoleMiddleware($app, ['employe'])         => employé uniquement
 *   new RoleMiddleware($app, ['employe', 'gestionnaire'])
 *
 * Non connecté  => redirection vers /connexion (puis retour sur la page demandée)
 * Mauvais rôle  => page 403
 */
class RoleMiddleware {

  protected Engine $app;
  protected array $roles;

  public function __construct(Engine $app, array $roles = []) {
    $this->app = $app;
    $this->roles = $roles;
  }

  public function before(array $params): void {
    if (!Auth::check()) {
      Auth::flash('error', 'Veuillez vous connecter pour accéder à cette page.');
      if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
        Auth::rememberNext($_SERVER['REQUEST_URI'] ?? '/');
      }
      Auth::redirect('/connexion');
    }

    if (!Auth::hasRole($this->roles)) {
      (new ErrorController($this->app))->show(403);
    }
  }
}
