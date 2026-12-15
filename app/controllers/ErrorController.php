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
			403 => ['Access denied', 'You do not have permission to view this page.'],
			404 => ['Oops, this page got lost', 'The page you are looking for does not exist or has moved. Go back home or browse our products.'],
		];
		[$heading, $text] = $messages[$code] ?? $messages[404];

		ob_start();
		$this->app->render('modal', [
			'title'   => "Error $code — MyKonversa",
			'page'    => 'page_error',
			'code'    => $code,
			'heading' => $heading,
			'text'    => $text,
		]);
		$html = ob_get_clean();

		$this->app->halt($code, $html);
	}
}
