<?php

use app\controllers\AuthController;
use app\middlewares\RoleMiddleware;
use flight\net\Router;

/**
 * Inclus depuis routes.php : $router et $app sont déjà disponibles.
 *
 * @var Router $router
 * @var \flight\Engine $app
 */

// Réservé aux visiteurs (non connectés) : le contrôleur redirige si déjà connecté
$router->get('/connexion', function() use ($app) {
	(new AuthController($app))->showLogin();
});
$router->post('/connexion', function() use ($app) {
	(new AuthController($app))->login();
});

$router->get('/inscription', function() use ($app) {
	(new AuthController($app))->showRegister();
});
$router->post('/inscription', function() use ($app) {
	(new AuthController($app))->register();
});

// Réservé aux utilisateurs connectés (tous rôles)
$router->group('', function(Router $router) use ($app) {

	$router->post('/deconnexion', function() use ($app) {
		(new AuthController($app))->logout();
	});

	$router->get('/mot-de-passe', function() use ($app) {
		(new AuthController($app))->showPassword();
	});
	$router->post('/mot-de-passe', function() use ($app) {
		(new AuthController($app))->updatePassword();
	});

}, [ new RoleMiddleware($app) ]);
