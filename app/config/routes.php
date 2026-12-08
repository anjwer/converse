<?php

use app\controllers\ApiExampleController;
use app\controllers\ErrorController;
use app\controllers\HomeController;
use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;

/**
 * @var Router $router
 * @var Engine $app
 */

// Page 404 pour toute URL inconnue
$app->map('notFound', function() use ($app) {
	(new ErrorController($app))->show(404);
});

// This wraps all routes in the group with the SecurityHeadersMiddleware
$router->group('', function(Router $router) use ($app) {

	$router->get('/', function() use ($app) {
		$app->render('welcome', ['message' => 'You are gonna do great things!' ]);
	});

	$router->get('/route-iray', function() use ($app) {
		echo '<h1>route iray ve!</h1>';
	});

	$router->get('/hello-world/@name', function($name) {
		echo '<h1>Hello world! Oh hey '.$name.'!</h1>';
	});

	$router->group('/api', function() use ($router) {
		$router->get('/users', [ ApiExampleController::class, 'getUsers' ]);
		$router->get('/users/@id:[0-9]', [ ApiExampleController::class, 'getUser' ]);
		$router->post('/users/@id:[0-9]', [ ApiExampleController::class, 'updateUser' ]);
	});

	/* ---------- Pages publiques (visiteur) ---------- */

	$router->get('/converse', function() use ($app) {
		(new HomeController($app))->index();
	});

	$router->get('/page_error', function() use ($app) {
		(new HomeController($app))->page_error();
	});

	$router->get('/panier', function() use ($app) {
		(new HomeController($app))->panier();
	});

	// Liste + fiche des chaussures : visiteur, employé, gestionnaire (donc public)
	$router->get('/produits', function() use ($app) {
		(new HomeController($app))->produits();
	});

	$router->get('/produit', function() use ($app) {
		(new HomeController($app))->produit();
	});

	/* ---------- Modules (un fichier de routes par module) ---------- */

	require __DIR__ . '/routes/auth.php';      // connexion, inscription, déconnexion, mot de passe
	require __DIR__ . '/routes/customer.php';  // clients

	// Pour les autres modules, même principe avec RoleMiddleware :
	//   gestionnaire  : new RoleMiddleware($app, ['gestionnaire'])           ex. /dashboard
	//   administrateur: new RoleMiddleware($app, ['administrateur'])         ex. /admin/comptes
	//   employé       : new RoleMiddleware($app, ['employe'])                ex. CRUD chaussures, commandes

}, [ SecurityHeadersMiddleware::class ]);
