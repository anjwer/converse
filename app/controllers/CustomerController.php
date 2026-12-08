<?php

namespace app\controllers;

use app\helpers\Audit;
use app\helpers\Auth;
use app\models\Customer;
use flight\Engine;
use PDOException;

class CustomerController {

	protected Engine $app;

	public function __construct($app) {
		$this->app = $app;
	}

	/* ---------------- Lecture (employé + gestionnaire) ---------------- */

	public function index() {
		$page = isset($_GET['page']) && is_scalar($_GET['page']) ? (int) $_GET['page'] : 1;
		$customers = (new Customer($this->app->db()))->paginate($page);
		$this->view('customer/index', 'Clients', compact('customers'));
	}

	public function show(int $id) {
		$customer = $this->findOr404($id);
		$this->view('customer/show', $customer->name, compact('customer'));
	}

	/* ---------------- Écriture (employé) ---------------- */

	public function create() {
		$this->form(null, [], []);
	}

	public function store() {
		$this->checkCsrf('/clients/nouveau');
		[$data, $errors] = $this->validate(null);

		if ($errors) {
			return $this->form(null, $errors, $data);
		}

		$c = new Customer($this->app->db());
		$c->name    = $data['name'];
		$c->contact = $data['contact'];
		$c->email   = $data['email'];
		$c->create();
		Audit::log('customer.create', 'customer', (int) $c->id, $c->name);

		Auth::flash('success', 'Client créé.');
		Auth::redirect('/clients/' . $c->id);
	}

	public function edit(int $id) {
		$customer = $this->findOr404($id);
		$this->form($customer, [], [
			'name'    => $customer->name,
			'contact' => (string) $customer->contact,
			'email'   => (string) $customer->email,
		]);
	}

	public function update(int $id) {
		$this->checkCsrf('/clients/' . $id . '/modifier');
		$customer = $this->findOr404($id);
		[$data, $errors] = $this->validate($customer);

		if ($errors) {
			return $this->form($customer, $errors, $data);
		}

		$customer->name    = $data['name'];
		$customer->contact = $data['contact'];
		$customer->email   = $data['email'];
		$customer->update();
		Audit::log('customer.update', 'customer', (int) $customer->id, $customer->name);

		Auth::flash('success', 'Client modifié.');
		Auth::redirect('/clients/' . $customer->id);
	}

	public function delete(int $id) {
		$this->checkCsrf('/clients');
		$customer = $this->findOr404($id);

		try {
			$customer->delete();
			Audit::log('customer.delete', 'customer', $id, $customer->name);
			Auth::flash('success', 'Client supprimé.');
		} catch (PDOException $e) {
			Auth::flash('error', 'Impossible de supprimer ce client : il a des commandes.');
		}
		Auth::redirect('/clients');
	}

	/* ---------------- Utilitaires ---------------- */

	private function findOr404(int $id): Customer {
		$customer = (new Customer($this->app->db()))->findById($id);
		if (!$customer) {
			(new ErrorController($this->app))->show(404);
		}
		return $customer;
	}

	private function validate(?Customer $current): array {
		$data = [
			'name'    => trim((string) ($_POST['name'] ?? '')),
			'contact' => trim((string) ($_POST['contact'] ?? '')),
			'email'   => strtolower(trim((string) ($_POST['email'] ?? ''))),
		];
		$errors = [];

		if ($data['name'] === '' || mb_strlen($data['name']) > 120) {
			$errors['name'] = 'Le nom est requis (120 caractères maximum).';
		}
		if (mb_strlen($data['contact']) > 11) {
			$errors['contact'] = '11 caractères maximum.';
		}
		if ($data['email'] !== '') {
			if (filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false) {
				$errors['email'] = 'Adresse e-mail invalide.';
			} else {
				$exceptId = $current ? (int) $current->id : null;
				if ((new Customer($this->app->db()))->emailExists($data['email'], $exceptId)) {
					$errors['email'] = 'Un autre client utilise déjà cette adresse e-mail.';
				}
			}
		}

		// Colonnes facultatives : NULL plutôt que chaîne vide (l'e-mail est UNIQUE)
		$data['contact'] = $data['contact'] === '' ? null : $data['contact'];
		$data['email']   = $data['email'] === '' ? null : $data['email'];

		return [$data, $errors];
	}

	private function form(?Customer $customer, array $errors, array $old) {
		if ($errors) {
			$this->app->response()->status(422);
		}
		$this->view('customer/form', $customer ? 'Modifier le client' : 'Nouveau client', compact('customer', 'errors', 'old'));
	}

	private function checkCsrf(string $backTo): void {
		if (!Auth::verifyCsrf()) {
			Auth::flash('error', 'Session expirée, veuillez réessayer.');
			Auth::redirect($backTo);
		}
	}

	private function view(string $page, string $title, array $data = []) {
		$this->app->render('modal', array_merge([
			'title' => $title . ' — MyConverse',
			'page'  => $page,
		], $data));
	}
}
