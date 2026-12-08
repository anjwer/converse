<?php

use app\controllers\JournalController;
use app\middlewares\RoleMiddleware;
use flight\net\Router;

/**
 * Inclus depuis routes.php : $router et $app sont déjà disponibles.
 * Droits : administrateur uniquement (lecture seule).
 *
 * @var Router $router
 * @var \flight\Engine $app
 */

$router->group('/journal', function(Router $router) use ($app) {

	$router->get('', function() use ($app) {
		(new JournalController($app))->index();
	});

}, [ new RoleMiddleware($app, ['administrateur']) ]);
