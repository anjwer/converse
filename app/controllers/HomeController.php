<?php

namespace app\controllers;

use Flight;
use flight\Engine;

class HomeController {

	protected Engine $app;

	public function __construct($app) {
		$this->app = $app;
	}

	public function connexion(){
		$this->app->render('modal', [
			'title' => 'Connexion — MyConverse',
			'page' => 'connexion'
		]);
	}

	public function inscription(){
		$this->app->render('modal', [
			'title' => 'Inscription — MyConverse',
			'page' => 'inscription'
		]);
	}

	public function page_error(){
		$this->app->render('modal', [
			'title' => 'Erreur 404 — MyConverse',
			'page' => 'page_error'
		]);
	}

	public function index(){
		$this->app->render('modal', [
			'title' => 'Accueil — MyConverse',
			'page' => 'index'
		]);
	}

	public function panier(){
		$this->app->render('modal', [
			'title' => 'Panier — MyConverse',
			'page' => 'panier'
		]);
	}

	public function produits(){
		$this->app->render('modal', [
			'title' => 'Produits — MyConverse',
			'page' => 'produits'
		]);
	}

	public function produit(){
		$this->app->render('modal', [
			'title' => 'Produit — MyConverse',
			'page' => 'produit'
		]);
	}
}