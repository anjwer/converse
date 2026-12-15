<?php

namespace app\controllers;

use app\helpers\Audit;
use app\helpers\Auth;
use app\models\Customer;
use flight\Engine;

class CustomerController {

	protected Engine $app;

	public function __construct($app) {
		$this->app = $app;
	}

	/* ---------------- Lecture (employé + gestionnaire) ---------------- */

	public function index() {
		$page = isset($_GET['page']) && is_scalar($_GET['page']) ? (int) $_GET['page'] : 1;
		$customers = (new Customer($this->app->db()))->paginate($page);
		$this->view('customer/index', 'Customers', compact('customers'));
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
		$submissionKey = isset($_POST['submission_key']) && is_string($_POST['submission_key'])
			? $_POST['submission_key']
			: '';
		$completedRedirect = Auth::completedSubmissionRedirect('customer.create', $submissionKey);
		if ($completedRedirect !== null) {
			Auth::redirect($completedRedirect);
		}
		if (!Auth::hasPendingSubmissionKey('customer.create', $submissionKey)) {
			Auth::flash('error', t('network.invalid_submission'));
			Auth::redirect('/clients/nouveau');
		}

		[$data, $errors] = $this->validate(null);

		if ($errors) {
			return $this->form(null, $errors, $data);
		}

		$c = new Customer($this->app->db());
		$c->name    = $data['name'];
		$c->contact = $data['contact'];
		$c->email   = $data['email'];
		$c->create();
		Auth::completeSubmissionKey('customer.create', $submissionKey, '/clients/' . $c->id);
		Audit::log('customer.create', 'customer', (int) $c->id, $c->name);

		Auth::flash('success', 'Customer created.');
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

		Auth::flash('success', 'Customer updated.');
		Auth::redirect('/clients/' . $customer->id);
	}

	public function delete(int $id) {
		$this->checkCsrf('/clients');
		$customer = $this->findOr404($id);

		if (!$customer->delete()) {
			Auth::flash('error', 'This customer is no longer available.');
			Auth::redirect('/clients');
		}

		$isPermanent = Auth::role() === Auth::ROLE_ADMIN;
		Audit::log(
			$isPermanent ? 'customer.permanent_delete' : 'customer.soft_delete',
			'customer',
			$id,
			$customer->name
		);
		Auth::flash('success', $isPermanent ? 'Customer permanently deleted.' : 'Customer moved to trash.');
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
			$errors['name'] = 'Name is required (120 characters maximum).';
		}
		if (mb_strlen($data['contact']) > 11) {
			$errors['contact'] = 'Contact must be 11 characters or fewer.';
		}
		if ($data['email'] !== '') {
			if (filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false) {
				$errors['email'] = 'Please enter a valid e-mail address.';
			} else {
				$exceptId = $current ? (int) $current->id : null;
				if ((new Customer($this->app->db()))->emailExists($data['email'], $exceptId)) {
					$errors['email'] = 'Another customer already uses this e-mail address.';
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
		$submissionKey = $customer === null ? Auth::issueSubmissionKey('customer.create') : null;
		$this->view('customer/form', $customer ? 'Edit customer' : 'New customer', compact('customer', 'errors', 'old', 'submissionKey'));
	}

	private function checkCsrf(string $backTo): void {
		if (!Auth::verifyCsrf()) {
			Auth::flash('error', 'Your session expired. Please try again.');
			Auth::redirect($backTo);
		}
	}

	private function view(string $page, string $title, array $data = []) {
		$this->app->render('modal', array_merge([
			'title' => $title . ' — MyKonversa',
			'page'  => $page,
		], $data));
	}
}
