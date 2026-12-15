<?php

use app\controllers\CustomerController;
use app\middlewares\RoleMiddleware;
use flight\net\Router;

/**
 * Inclus depuis routes.php : $router et $app sont déjà disponibles.
 *
 * Droits :
 *   - liste + fiche   : employé, gestionnaire
 *   - ajout / modif / suppression : employé
 *
 * @var Router $router
 * @var \flight\Engine $app
 */

// IMPORTANT : les routes "écriture" sont déclarées AVANT "/clients/@id"
// pour que "/clients/nouveau" ne soit pas pris pour un identifiant.
$router->group('/clients', function(Router $router) use ($app) {

	$router->get('/nouveau', function() use ($app) {
		(new CustomerController($app))->create();
	});
	$router->post('/nouveau', function() use ($app) {
		(new CustomerController($app))->store();
	});

	$router->get('/@id:[0-9]+/modifier', function($id) use ($app) {
		(new CustomerController($app))->edit((int) $id);
	});
	$router->post('/@id:[0-9]+/modifier', function($id) use ($app) {
		(new CustomerController($app))->update((int) $id);
	});
	$router->post('/@id:[0-9]+/supprimer', function($id) use ($app) {
		(new CustomerController($app))->delete((int) $id);
	});

}, [ new RoleMiddleware($app, ['employe']) ]);

$router->group('/clients', function(Router $router) use ($app) {

	$router->get('/', function() use ($app) {
		(new CustomerController($app))->index();
	});
	$router->get('/@id:[0-9]+', function($id) use ($app) {
		(new CustomerController($app))->show((int) $id);
	});

}, [ new RoleMiddleware($app, ['employe', 'gestionnaire']) ]);
