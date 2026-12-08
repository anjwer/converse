<?php

namespace app\controllers;

use flight\Engine;

class ErrorController {

	protected Engine $app;

	public function __construct($app) {
		$this->app = $app;
	}

	/** Affiche la page d'erreur (403, 404...) avec le bon code HTTP, puis arrête la requête. */
	public function show(int $code = 404): void {
		$messages = [
			403 => ['Accès refusé', "Vous n'avez pas les droits nécessaires pour consulter cette page."],
			404 => ["Oups, cette page s'est perdue", "La page que vous cherchez n'existe pas ou a été déplacée. Retournez à l'accueil ou parcourez nos produits."],
		];
		[$heading, $text] = $messages[$code] ?? $messages[404];

		ob_start();
		$this->app->render('modal', [
			'title'   => "Erreur $code — MyKonversa",
			'page'    => 'page_error',
			'code'    => $code,
			'heading' => $heading,
			'text'    => $text,
		]);
		$html = ob_get_clean();

		$this->app->halt($code, $html);
	}
}
