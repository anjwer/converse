<?php

use app\api\DeprecationMiddleware;
use app\api\v1\OrdersControllerV1;
use app\api\v2\OrdersControllerV2;
use flight\Engine;
use flight\net\Router;

/**
 * @var Router $router
 * @var Engine $app
 */

$router->group('/api/v1', function(Router $router) use ($app) {
  $router->get('/orders', function() use ($app) {
    (new OrdersControllerV1())->index();
  });
  $router->get('/orders/@id:[0-9]+', function($id) use ($app) {
    (new OrdersControllerV1())->show((int) $id);
  });
  $router->post('/orders', function() use ($app) {
    (new OrdersControllerV1())->store();
  });
  $router->put('/orders/@id:[0-9]+', function($id) use ($app) {
    (new OrdersControllerV1())->update((int) $id);
  });
  $router->delete('/orders/@id:[0-9]+', function($id) use ($app) {
    (new OrdersControllerV1())->destroy((int) $id);
  });
}, [ new DeprecationMiddleware() ]);


$router->group('/api/v2', function(Router $router) use ($app) {
  $router->get('/orders', function() use ($app) {
    (new OrdersControllerV2())->index();
  });
  $router->get('/orders/@id:[0-9]+', function($id) use ($app) {
    (new OrdersControllerV2())->show((int) $id);
  });
  $router->post('/orders', function() use ($app) {
    (new OrdersControllerV2())->store();
  });
  $router->put('/orders/@id:[0-9]+', function($id) use ($app) {
    (new OrdersControllerV2())->update((int) $id);
  });
  $router->delete('/orders/@id:[0-9]+', function($id) use ($app) {
    (new OrdersControllerV2())->destroy((int) $id);
  });
});