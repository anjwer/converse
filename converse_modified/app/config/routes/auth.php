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
$router->get('/verification-email/renvoi', function() use ($app) {
	(new AuthController($app))->showEmailVerificationResend();
});
$router->post('/verification-email/renvoi', function() use ($app) {
	(new AuthController($app))->resendEmailVerification();
});
$router->get('/verification-email/@token:[a-f0-9]{64}', function($token) use ($app) {
	(new AuthController($app))->showEmailVerification($token);
});
$router->post('/verification-email', function() use ($app) {
	(new AuthController($app))->verifyEmail();
});

// Mot de passe oublié (visiteurs) : demande du lien, puis choix du nouveau mot de passe
$router->get('/mot-de-passe-oublie', function() use ($app) {
	(new AuthController($app))->showForgot();
});
$router->post('/mot-de-passe-oublie', function() use ($app) {
	(new AuthController($app))->sendReset();
});
$router->get('/reinitialisation/@token:[a-f0-9]{64}', function($token) use ($app) {
	(new AuthController($app))->showReset($token);
});
$router->post('/reinitialisation', function() use ($app) {
	(new AuthController($app))->resetPassword();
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
