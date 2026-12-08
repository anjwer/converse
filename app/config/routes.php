<?php

use app\controllers\ApiExampleController;
use app\controllers\ErrorController;
use app\controllers\CustomerController;
use app\controllers\DashboardController;
use app\controllers\HomeController;
use app\controllers\ProductController;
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
		// $app->render('welcome', ['message' => 'You are gonna do great things!' ]);
		(new HomeController($app))->index();
	});

	$router->get('/route-iray', function() use ($app) {
		echo '<h1>Test route</h1>';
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
  
  $router->get('/sign-in', function() use ($app) {
		(new HomeController($app))->connexion();
	});

	$router->get('/sign-up', function() use ($app) {
		(new HomeController($app))->inscription();
	}); 
	
	$router->get('/page-error', function() use ($app) {

	$router->get('/cart', function() use ($app) {
		(new HomeController($app))->panier();
	});

	$router->get('/dashboard', function() use ($app) {
		(new DashboardController($app))->index();
	});
	$router->get('/dashboard/stats', function() use ($app) {
		(new DashboardController($app))->stats();
	});

	$router->group('/customers', function(Router $router) use ($app) {
		$router->get('', function() use ($app) {
			(new CustomerController($app))->index();
		});
		$router->get('/create', function() use ($app) {
			(new CustomerController($app))->createForm();
		});
		$router->post('', function() use ($app) {
			(new CustomerController($app))->store();
		});
		$router->get('/@id:[0-9]+', function($id) use ($app) {
			(new CustomerController($app))->show($id);
		});
		$router->get('/@id:[0-9]+/edit', function($id) use ($app) {
			(new CustomerController($app))->editForm($id);
		});
		$router->post('/@id:[0-9]+', function($id) use ($app) {
			(new CustomerController($app))->update($id);
		});
		$router->post('/@id:[0-9]+/delete', function($id) use ($app) {
			(new CustomerController($app))->delete($id);
		});
	});

	$router->group('/products', function(Router $router) use ($app) {
		$router->get('', function() use ($app) {
			(new ProductController($app))->index();
		});
		$router->get('/catalog', function() use ($app) {
			(new ProductController($app))->catalog();
		});
		$router->get('/create', function() use ($app) {
			(new ProductController($app))->createForm();
		});
		$router->post('', function() use ($app) {
			(new ProductController($app))->store();
		});
		$router->get('/model/@id:[0-9]+', function($id) use ($app) {
			(new ProductController($app))->show($id);
		});
		$router->get('/@id:[0-9]+/edit', function($id) use ($app) {
			(new ProductController($app))->editForm($id);
		});
		$router->post('/@id:[0-9]+', function($id) use ($app) {
			(new ProductController($app))->update($id);
		});
	});

	$router->get('/connexion', function() use ($app) {
		$app->redirect('/sign-in');
	});
	$router->get('/inscription', function() use ($app) {
		$app->redirect('/sign-up');
	});
	$router->get('/page_error', function() use ($app) {
		$app->redirect('/page-error');
	});
	$router->get('/panier', function() use ($app) {
		$app->redirect('/cart');
	});
	$router->get('/produits', function() use ($app) {
		$app->redirect('/products');
	});
	$router->get('/produit/@id:[0-9]+', function($id) use ($app) {
		$app->redirect('/products/model/' . $id);
	});
	$router->get('/produit', function() use ($app) {
		$app->redirect('/products');
	});

	/* ---------- Modules (un fichier de routes par module) ---------- */

	require __DIR__ . '/routes/auth.php';      // connexion, inscription, déconnexion, mot de passe
	require __DIR__ . '/routes/customer.php';  // clients

	// Pour les autres modules, même principe avec RoleMiddleware :
	//   gestionnaire  : new RoleMiddleware($app, ['gestionnaire'])           ex. /dashboard
	//   administrateur: new RoleMiddleware($app, ['administrateur'])         ex. /admin/comptes
	//   employé       : new RoleMiddleware($app, ['employe'])                ex. CRUD chaussures, commandes

}, [ SecurityHeadersMiddleware::class ]);
