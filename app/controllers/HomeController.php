<?php

namespace app\controllers;

use app\helpers\Auth;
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
		$role = Auth::role();

		if ($role === Auth::ROLE_MANAGER) {
			$this->app->redirect('/dashboard');
			return;
		}

		if ($role === Auth::ROLE_EMPLOYEE) {
			$this->app->render('modal', [
				'title' => 'Employee Home — MyKonversa',
				'page' => 'index/employee',
			]);
			return;
		}

		if ($role === Auth::ROLE_ADMIN) {
			$this->app->render('modal', [
				'title' => 'Admin Home — MyKonversa',
				'page' => 'index/admin',
			]);
			return;
		}

		$this->app->render('modal', [
			'title' => 'Home — MyKonversa',
			'page' => 'index',
			'products' => array_slice((new Product($this->app->db()))->search([
				'search' => '', 'category' => '', 'model' => '', 'top_type' => '',
				'color' => '', 'size' => '', 'max_price' => '', 'sort' => '', 'stock_low' => false,
			]), 0, 4),
		]);
	}

	public function panier(){
		$this->app->render('modal', [
			'title' => 'Cart — MyKonversa',
			'page' => 'panier'
		]);
	}

}
