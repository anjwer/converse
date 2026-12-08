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
			'title' => 'Sign in — MyConverse',
			'page' => 'connexion'
		]);
	}

	public function inscription(){
		$this->app->render('modal', [
			'title' => 'Sign up — MyConverse',
			'page' => 'inscription'
		]);
	}

	public function page_error(){
		$this->app->render('modal', [
			'title' => 'Page not found — MyConverse',
			'page' => 'page_error'
		]);
	}

	public function index(){
		$this->app->render('modal', [
			'title' => 'Home — MyConverse',
			'page' => 'index',
			'products' => (new Product($this->app->db()))->filtrer([], 4)['items'],
		]);
	}

	public function panier(){
		$this->app->render('modal', [
			'title' => 'Cart — MyConverse',
			'page' => 'panier'
		]);
	}

}