<?php

namespace app\controllers;

use app\models\Orders;
use app\models\Alert;
use DateTimeImmutable;
use flight\Engine;

class DashboardController {

	protected Engine $app;

	public function __construct($app) {
		$this->app = $app;
	}

	public function index() {
		$today = new DateTimeImmutable('today');
		$defaultTo = $today->format('Y-m-d');
		$defaultFrom = $today->modify('-29 days')->format('Y-m-d');
		$from = $this->validDate($_GET['from'] ?? null);
		$to = $this->validDate($_GET['to'] ?? null);
		$status = $this->validStatus($_GET['status'] ?? null);
		$error = null;
		$period = '30';

		if ($from && $to && $from <= $to) {
			$period = 'custom';
		} else {
			if (isset($_GET['from']) || isset($_GET['to'])) {
				$error = 'Choose a valid date range.';
			}
			$from = $defaultFrom;
			$to = $defaultTo;
		}

		$stats = (new Orders($this->app->db()))->getDashboardStats($from, $to, $status);
		$alerts = (new Alert($this->app->db()))->calculate();
		$this->app->render('modal', [
			'title' => 'Dashboard — MyKonversa',
			'page' => 'dashboard/index',
			'from' => $from,
			'to' => $to,
			'period' => $period,
			'status' => $status,
			'error' => $error,
			'stats' => $stats,
			'alerts' => $alerts,
		]);
	}

	public function stats() {
		$from = $this->validDate($_GET['from'] ?? null);
		$to = $this->validDate($_GET['to'] ?? null);
		$status = $this->validStatus($_GET['status'] ?? null);

		if (!$from || !$to || $from > $to) {
			$this->app->response()->status(422);
			$this->app->json(['error' => 'Choose a valid date range.']);
			return;
		}

		$this->app->json((new Orders($this->app->db()))->getDashboardStats($from, $to, $status));
	}

	private function validStatus($value): string {
		return is_string($value) && in_array($value, ['draft', 'validated', 'delivered', 'cancelled'], true)
			? $value
			: 'draft';
	}

	private function validDate($value): ?string {
		if (!is_string($value)) {
			return null;
		}

		$date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
		return $date && $date->format('Y-m-d') === $value ? $value : null;
	}
}
