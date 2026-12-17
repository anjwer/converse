<?php

use app\controllers\ApiExampleController;
use app\controllers\ErrorController;
use app\controllers\CustomerController;
use app\controllers\DashboardController;
use app\controllers\AlertController;
use app\controllers\HomeController;
use app\controllers\ModelController;
use app\controllers\OrdersController;
use app\controllers\ProductController;
use app\controllers\ProfileController;
use app\controllers\StockController;
use app\controllers\TrashController;
use app\controllers\PreferenceController;
use app\middlewares\RoleMiddleware;
use app\middlewares\LocaleMiddleware;
use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;

/**
 * @var Router $router
 * @var Engine $app
 */

// Page 404 pour toute URL inconnue
// Les URLs sous /api renvoient du JSON (webservice), les autres une page HTML.
$app->map('notFound', function() use ($app) {
	$url = $app->request()->url ?? '';
	if (str_starts_with($url, '/api')) {
		\app\api\Reponse::erreur('Route not found', 404);
		return;
	}
	(new ErrorController($app))->show(404);
});

// This wraps all routes in the group with the SecurityHeadersMiddleware
$router->group('', function(Router $router) use ($app) {
	/* ---------- Pages publiques (visiteur) ---------- */

	$router->get('/', function() use ($app) {
		(new HomeController($app))->index();
	});

	$router->get('/converse', function() use ($app) {
		(new HomeController($app))->index();
	});

	$router->get('/page_error', function() use ($app) {
		(new HomeController($app))->page_error();
	});
  
	$router->get('/sign-in', function() use ($app) {
		$app->redirect('/connexion');
	});

	$router->get('/sign-up', function() use ($app) {
		$app->redirect('/inscription');
	}); 
	
	$router->get('/page-error', function() use ($app) {
		(new HomeController($app))->page_error();
	});

	$router->group('/cart', function(Router $router) use ($app) {
		$router->get('', function() use ($app) {
			(new OrdersController($app))->index();
		});
		$router->get('/new', function() use ($app) {
			(new OrdersController($app))->createForm();
		});
		$router->post('/new', function() use ($app) {
			(new OrdersController($app))->create();
		});
		$router->get('/@id:[0-9]+', function($id) use ($app) {
			(new OrdersController($app))->show((int) $id);
		});
		$router->get('/@id:[0-9]+/edit', function($id) use ($app) {
			(new OrdersController($app))->editForm($id);
		});
		$router->post('/@id:[0-9]+/edit', function($id) use ($app) {
			(new OrdersController($app))->update((int) $id);
		});
		$router->post('/@id:[0-9]+/status', function($id) use ($app) {
			(new OrdersController($app))->updateStatus((int) $id);
		});
	}, [ new RoleMiddleware($app, ['employe']) ]);

	/* ---------- Gestion des commandes (gestionnaire uniquement) ---------- */
	$router->group('/orders', function(Router $router) use ($app) {
		$router->get('', function() use ($app) {
			(new OrdersController($app))->index(true);
		});
		$router->get('/@id:[0-9]+', function($id) use ($app) {
			(new OrdersController($app))->show((int) $id, true);
		});
		$router->post('/@id:[0-9]+/cancel', function($id) use ($app) {
			(new OrdersController($app))->updateStatus((int) $id, true);
		});
		$router->post('/@id:[0-9]+/delete', function($id) use ($app) {
			(new OrdersController($app))->deleteByManager((int) $id);
		});
	}, [ new RoleMiddleware($app, ['gestionnaire']) ]);

	/* ---------- Dashboard (gestionnaire uniquement) ---------- */
	$router->group('/dashboard', function(Router $router) use ($app) {
		$router->get('', function() use ($app) {
			(new DashboardController($app))->index();
		});
		$router->get('/stats', function() use ($app) {
			(new DashboardController($app))->stats();
		});
	}, [ new RoleMiddleware($app, ['gestionnaire']) ]);

	$router->group('/alerts/settings', function(Router $router) use ($app) {
		$router->get('', function() use ($app) { (new AlertController($app))->edit(); });
		$router->post('', function() use ($app) { (new AlertController($app))->save(); });
	}, [ new RoleMiddleware($app, ['administrateur']) ]);
	$router->group('/alerts', function(Router $router) use ($app) {
		$router->get('', function() use ($app) { (new AlertController($app))->index(); });
	}, [ new RoleMiddleware($app, ['administrateur', 'gestionnaire', 'employe']) ]);

	/* ---------- Produits : écriture (employé), lecture (public) ---------- */
	$router->group('/products', function(Router $router) use ($app) {
		$router->get('/create', function() use ($app) {
			(new ProductController($app))->createForm();
		});
		$router->post('', function() use ($app) {
			(new ProductController($app))->store();
		});
		$router->get('/@id:[0-9]+/edit', function($id) use ($app) {
			(new ProductController($app))->editForm($id);
		});
		$router->post('/@id:[0-9]+', function($id) use ($app) {
			(new ProductController($app))->update($id);
		});
		$router->post('/@id:[0-9]+/delete', function($id) use ($app) {
			(new ProductController($app))->delete($id);
		});
	}, [ new RoleMiddleware($app, ['employe']) ]);

	$router->group('/products', function(Router $router) use ($app) {
		$router->get('', function() use ($app) {
			(new ProductController($app))->index();
		});
		$router->get('/catalog', function() use ($app) {
			(new ProductController($app))->catalog();
		});
		$router->get('/model/@id:[0-9]+', function($id) use ($app) {
			(new ModelController($app))->show((int) $id);
		});
		$router->get('/@id:[0-9]+', function($id) use ($app) {
			(new ProductController($app))->show($id);
		});
	});

	$router->group('/models', function(Router $router) use ($app) {
		$router->get('', function() use ($app) {
			(new ModelController($app))->index();
		});
		$router->get('/@id:[0-9]+', function($id) use ($app) {
			(new ModelController($app))->show((int) $id);
		});
	});

	/* ---------- Stock (employé + administrateur) ---------- */
	$router->group('/stock', function(Router $router) use ($app) {
		$router->get('', function() use ($app) {
			(new StockController($app))->index();
		});
	}, [ new RoleMiddleware($app, ['employe', 'administrateur']) ]);

	/* ---------- Profils / comptes (administrateur uniquement) ---------- */
	$router->group('/profile', function(Router $router) use ($app) {
		$router->get('', function() use ($app) {
			(new ProfileController($app))->myProfile();
		});
		$router->post('', function() use ($app) {
			(new ProfileController($app))->updateMyProfile();
		});
	}, [ new RoleMiddleware($app) ]);

	$router->group('/profiles', function(Router $router) use ($app) {
		$router->get('', function() use ($app) {
			(new ProfileController($app))->index();
		});
		$router->get('/create', function() use ($app) {
			(new ProfileController($app))->createForm();
		});
		$router->post('', function() use ($app) {
			(new ProfileController($app))->store();
		});
		$router->get('/@id:[0-9]+', function($id) use ($app) {
			(new ProfileController($app))->show((int) $id);
		});
		$router->get('/@id:[0-9]+/edit', function($id) use ($app) {
			(new ProfileController($app))->editForm((int) $id);
		});
		$router->post('/@id:[0-9]+', function($id) use ($app) {
			(new ProfileController($app))->update((int) $id);
		});
		$router->post('/@id:[0-9]+/role', function($id) use ($app) {
			(new ProfileController($app))->updateRole((int) $id);
		});
		$router->post('/@id:[0-9]+/delete', function($id) use ($app) {
			(new ProfileController($app))->delete((int) $id);
		});
	}, [ new RoleMiddleware($app, ['administrateur']) ]);

	/* ---------- Corbeille (administrateur uniquement) ---------- */
	$router->group('/trash', function(Router $router) use ($app) {
		$router->get('', function() use ($app) {
			(new TrashController($app))->index();
		});
		$router->post('/@entity:[a-z]+/@id:[0-9]+/delete', function($entity, $id) use ($app) {
			(new TrashController($app))->delete($entity, (int) $id);
		});
		$router->post('/@entity:[a-z]+/@id:[0-9]+/restore', function($entity, $id) use ($app) {
			(new TrashController($app))->restore($entity, (int) $id);
		});
	}, [ new RoleMiddleware($app, ['administrateur']) ]);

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

	$router->get('/preferences', function() use ($app) {
		(new PreferenceController($app))->index();
	});
	$router->post('/preferences', function() use ($app) {
		(new PreferenceController($app))->save();
	});

	/* ---------- Modules (un fichier de routes par module) ---------- */

	require __DIR__ . '/routes/auth.php';      // connexion, inscription, déconnexion, mot de passe
	require __DIR__ . '/routes/customer.php';  // clients
	require __DIR__ . '/routes/journal.php';   // journal des actions (administrateur)
	
	// Pour les autres modules, même principe avec RoleMiddleware :
	//   gestionnaire  : new RoleMiddleware($app, ['gestionnaire'])           ex. /dashboard
	//   administrateur: new RoleMiddleware($app, ['administrateur'])         ex. /admin/comptes
	//   employé       : new RoleMiddleware($app, ['employe'])                ex. CRUD chaussures, commandes
	
	}, [ SecurityHeadersMiddleware::class, new LocaleMiddleware($app) ]);
	
	require __DIR__ . '/../api/routes.php';