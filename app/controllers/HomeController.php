<?php

namespace app\controllers;

use app\models\Product;
use flight\Engine;

class HomeController {

	protected Engine $app;

	public function __construct($app) {
		$this->app = $app;
	}

	public function connexion(){
		$this->app->render('modal', [
			'title' => 'Sign in — MyKonversa',
			'page' => 'connexion'
		]);
	}

	public function inscription(){
		$this->app->render('modal', [
			'title' => 'Sign up — MyKonversa',
			'page' => 'inscription'
		]);
	}

	public function page_error(){
		$this->app->render('modal', [
			'title' => 'Page not found — MyKonversa',
			'page' => 'page_error'
		]);
	}

	public function index(){
		$this->app->render('modal', [
			'title' => 'Home — MyKonversa',
			'page' => 'index',
			'products' => (new Product($this->app->db()))->filtrer([], 4)['items'],
		]);
	}

	public function panier(){
		$this->app->render('modal', [
			'title' => 'Cart — MyKonversa',
			'page' => 'panier'
		]);
	}

}