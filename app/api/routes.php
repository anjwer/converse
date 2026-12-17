<?php

use app\api\v1\OrdersControllerV1;
use flight\Engine;
use flight\net\Router;

$router->group('/api/v1', function(Router $router) use ($app) {
  $router->get('/orders', function() use ($app) {
    (new OrdersControllerV1())->index();
  });
  $router->get('/orders/@id:[0-9]+', function($id) use ($app) {
    (new OrdersControllerV1())->show((int) $id);
  });
});