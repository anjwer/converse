<?php

namespace app\controllers;

use app\models\Customer;
use flight\Engine;
use RuntimeException;

class CustomerController {

	protected Engine $app;

	public function __construct($app) {
		$this->app = $app;
	}

	public function index() {
		$page = isset($_GET['page']) && is_scalar($_GET['page']) ? (int) $_GET['page'] : 1;
		$customers = (new Customer($this->app->db()))->paginate($page);

		$this->app->render('modal', [
			'title' => 'Customers — MyConverse',
			'page' => 'customer/list',
			'customers' => $customers,
			'deleted' => isset($_GET['deleted']) && $_GET['deleted'] === '1',
		]);
	}

	public function show($id) {
		$customer = (new Customer($this->app->db()))->findById((int) $id);
		if (!$customer) {
			$this->notFound();
			return;
		}

		$this->renderDetail($customer);
	}

	public function createForm() {
		$this->renderForm(['name' => '', 'contact' => '', 'email' => ''], [], null);
	}

	public function editForm($id) {
		$customer = (new Customer($this->app->db()))->findById((int) $id);
		if (!$customer) {
			$this->notFound();
			return;
		}

		$this->renderForm([
			'name' => $customer->name,
			'contact' => $customer->contact ?? '',
			'email' => $customer->email ?? '',
		], [], (int) $id);
	}

	public function store() {
		$this->saveCustomer(null);
	}

	public function update($id) {
		$this->saveCustomer((int) $id);
	}

	public function delete($id) {
		$customerModel = new Customer($this->app->db());
		$customer = $customerModel->findById((int) $id);
		if (!$customer) {
			$this->notFound();
			return;
		}

		$orderCount = $customerModel->countOrders((int) $id);
		if ($orderCount > 0) {
			$this->renderDetail($customer, 'This customer has orders and cannot be deleted.');
			return;
		}

		$customer->id = (int) $id;
		if (!$customer->delete()) {
			throw new RuntimeException('Customer could not be deleted.');
		}

		$this->app->redirect('/customers?deleted=1');
	}

	private function saveCustomer(?int $customerId) {
		$customerModel = new Customer($this->app->db());
		$existing = $customerId === null ? null : $customerModel->findById($customerId);
		if ($customerId !== null && !$existing) {
			$this->notFound();
			return;
		}

		$read = static fn($key) => isset($_POST[$key]) && is_scalar($_POST[$key])
			? trim((string) $_POST[$key])
			: '';
		$values = [
			'name' => $read('name'),
			'contact' => $read('contact'),
			'email' => $read('email'),
		];
		$email = $values['email'] === '' ? null : $values['email'];
		$errors = [];

		if ($values['name'] === '' || strlen($values['name']) > 100) {
			$errors['name'] = 'Enter a name of 1 to 100 characters.';
		}
		if (strlen($values['contact']) > 100) {
			$errors['contact'] = 'Contact details must be 100 characters or fewer.';
		}
		if ($email !== null && (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
			$errors['email'] = 'Enter a valid email address.';
		} elseif ($email !== null && $customerModel->emailExists($email, $customerId)) {
			$errors['email'] = 'A customer with this email already exists.';
		}

		if ($errors) {
			$this->app->response()->status(422);
			$this->renderForm($values, $errors, $customerId);
			return;
		}

		$customer = $existing ?: new Customer($this->app->db());
		$customer->name = $values['name'];
		$customer->contact = $values['contact'] !== '' ? $values['contact'] : null;
		$customer->email = $email;
		if ($customerId !== null) {
			$customer->id = $customerId;
			$saved = $customer->update();
		} else {
			$saved = $customer->create();
		}

		if (!$saved) {
			throw new RuntimeException('Customer could not be saved.');
		}

		$this->app->redirect('/customers/' . $customer->id . '?saved=1');
	}

	private function renderDetail($customer, ?string $error = null) {
		$customerModel = new Customer($this->app->db());
		$this->app->render('modal', [
			'title' => $customer->name . ' — Customers',
			'page' => 'customer/detail',
			'customer' => $customer,
			'orderCount' => $customerModel->countOrders((int) $customer->id),
			'error' => $error,
			'saved' => isset($_GET['saved']) && $_GET['saved'] === '1',
		]);
	}

	private function renderForm(array $values, array $errors, ?int $customerId) {
		$title = $customerId === null ? 'Add customer' : 'Edit customer';
		$this->app->render('modal', [
			'title' => $title . ' — MyConverse',
			'page' => 'customer/form',
			'formTitle' => $title,
			'submitLabel' => $customerId === null ? 'Create customer' : 'Save changes',
			'action' => $customerId === null ? '/customers' : '/customers/' . $customerId,
			'values' => $values,
			'errors' => $errors,
			'cancelUrl' => $customerId === null ? '/customers' : '/customers/' . $customerId,
		]);
	}

	private function notFound() {
		$this->app->response()->status(404);
		$this->app->render('modal', [
			'title' => 'Page not found — MyConverse',
			'page' => 'page_error',
		]);
	}
}