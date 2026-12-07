<?php

use app\controllers\ApiExampleController;
use app\controllers\HomeController;
use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;

/** 
 * @var Router $router 
 * @var Engine $app
 */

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

	$router->get('/converse', function() use ($app) {
		(new HomeController($app))->index();
	});

	$router->get('/connexion', function() use ($app) {
		(new HomeController($app))->connexion();
	});

	$router->get('/inscription', function() use ($app) {
		(new HomeController($app))->inscription();
	}); 
	
	$router->get('/page_error', function() use ($app) {
		(new HomeController($app))->page_error();
	}); 

	$router->get('/panier', function() use ($app) {
		(new HomeController($app))->panier();
	});

	$router->get('/produits', function() use ($app) {
		(new HomeController($app))->produits();
	});

	$router->get('/produit', function() use ($app) {
		(new HomeController($app))->produit();
	});
	
}, [ SecurityHeadersMiddleware::class ]);