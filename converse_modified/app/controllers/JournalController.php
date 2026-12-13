<?php

namespace app\controllers;

use app\models\ActionLog;
use DateTimeImmutable;
use flight\Engine;

class JournalController {

	protected Engine $app;

	public function __construct($app) {
		$this->app = $app;
	}

	public function index() {
		$filters = [
			'action' => $this->text('action', 60),
			'user'   => $this->text('user', 60),
			'from'   => $this->date('from'),
			'to'     => $this->date('to'),
		];
		$page = isset($_GET['page']) && is_scalar($_GET['page']) ? (int) $_GET['page'] : 1;

		$log = new ActionLog($this->app->db());

		$this->app->render('modal', [
			'title'   => 'Action log — MyConverse',
			'page'    => 'journal/index',
			'filters' => $filters,
			'logs'    => $log->paginate($filters, $page),
			'actions' => $log->distinctActions(),
		]);
	}

	private function text(string $key, int $max): string {
		$v = isset($_GET[$key]) && is_scalar($_GET[$key]) ? trim((string) $_GET[$key]) : '';
		return mb_substr($v, 0, $max);
	}

	/** Date AAAA-MM-JJ valide, sinon chaîne vide (filtre ignoré). */
	private function date(string $key): string {
		$v = isset($_GET[$key]) && is_scalar($_GET[$key]) ? (string) $_GET[$key] : '';
		$d = DateTimeImmutable::createFromFormat('!Y-m-d', $v);
		return ($d && $d->format('Y-m-d') === $v) ? $v : '';
	}
}
