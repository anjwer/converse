<?php

namespace app\controllers;

use app\models\StockMovement;
use flight\Engine;

class StockController {

	protected Engine $app;

	public function __construct($app) {
		$this->app = $app;
	}

	public function index(): void {
		$movements = (new StockMovement($this->app->db()))->findAllWithProduct(200);

		$this->app->render('modal', [
			'title' => 'Stock movements — MyKonversa',
			'page' => 'stock/index',
			'movements' => $movements,
		]);
	}
}
