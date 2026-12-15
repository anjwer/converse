<?php

namespace app\controllers;

use app\helpers\Audit;
use app\helpers\Auth;
use app\models\Customer;
use app\models\Orders;
use app\models\Product;
use flight\Engine;
use RuntimeException;

class OrdersController {

	protected Engine $app;

	public function __construct($app) {
		$this->app = $app;
	}

	public function index(bool $managerView = false): void {
		if ($managerView && !Auth::hasRole([Auth::ROLE_MANAGER])) {
			(new ErrorController($this->app))->show(403);
			return;
		}

		$search = isset($_GET['search']) && is_scalar($_GET['search'])
			? trim((string) $_GET['search'])
			: '';
		$status = isset($_GET['status']) && is_scalar($_GET['status'])
			? (string) $_GET['status']
			: '';
		if (!in_array($status, ['draft', 'validated', 'delivered', 'cancelled'], true)) {
			$status = '';
		}

		$dateFrom = $this->validatedDate($_GET['date_from'] ?? '');
		$dateTo = $this->validatedDate($_GET['date_to'] ?? '');

		$sort = isset($_GET['sort']) && is_scalar($_GET['sort'])
			? (string) $_GET['sort']
			: 'date_desc';
		if (!in_array($sort, ['date_desc', 'date_asc', 'total_desc', 'total_asc'], true)) {
			$sort = 'date_desc';
		}

		$page = isset($_GET['page']) && is_scalar($_GET['page'])
			? filter_var($_GET['page'], FILTER_VALIDATE_INT)
			: 1;
		$filters = [
			'search' => $search,
			'status' => $status,
			'date_from' => $dateFrom,
			'date_to' => $dateTo,
			'sort' => $sort,
			'page' => $page === false ? 1 : $page,
			'overdue' => ($managerView && ($_GET['overdue'] ?? '') === '1'),
		];

		$basePath = $managerView ? '/orders' : '/cart';
		$orders = (new Orders($this->app->db()))->paginate(
			$managerView ? null : $this->userId(),
			$filters
		);
		$this->view('order/index', $managerView ? 'All orders' : 'My orders', [
			'orders' => $orders,
			'filters' => $filters,
			'isManager' => $managerView,
			'basePath' => $basePath,
		]);
	}

	private function validatedDate($value): string {
		if (!is_scalar($value)) {
			return '';
		}

		$value = (string) $value;
		$date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
		$errors = \DateTimeImmutable::getLastErrors();

		return $date !== false
			&& ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
			&& $date->format('Y-m-d') === $value
			? $value
			: '';
	}

	public function createForm(): void {
		$this->renderForm([
			'customer_id' => '',
			'items' => [['product_id' => '', 'quantity' => '1']],
		], [], ['mode' => 'create']);
	}

	public function editForm($id) {
		$details = (new Orders($this->app->db()))->findDetails($id, $this->userId());
		if (!$details) {
			(new ErrorController($this->app))->show(404);
			return;
		}

		// Seules les commandes "draft" sont modifiables
		if ($details['order']['status'] !== 'draft') {
			Auth::flash('error', 'This order can no longer be edited.');
			$this->app->redirect('/cart/' . (int) $id);
		}

		$values = [
			'customer_id' => (string) $details['order']['id_customer'],
			'items' => array_map(static fn(array $item) => [
				'product_id' => (string) $item['id_product'],
				'quantity' => (string) $item['quantity'],
			], $details['items']),
		];

		$this->renderForm($values, [], [
			'mode' => 'edit',
			'orderId' => (int) $id,
		]);
	}

	public function create(): void {
		if (!Auth::verifyCsrf()) {
			Auth::flash('error', 'Your session expired. Please try again.');
			Auth::redirect('/cart/new');
		}
		$submissionKey = isset($_POST['submission_key']) && is_string($_POST['submission_key'])
			? $_POST['submission_key']
			: '';
		$completedRedirect = Auth::completedSubmissionRedirect('order.create', $submissionKey);
		if ($completedRedirect !== null) {
			Auth::redirect($completedRedirect);
		}
		if (!Auth::hasPendingSubmissionKey('order.create', $submissionKey)) {
			Auth::flash('error', t('network.invalid_submission'));
			Auth::redirect('/cart/new');
		}

		$db = $this->app->db();
		$customers = (new Customer($db))->findAll();
		$products = (new Product($db))->findOrderVariants();
		$customerIds = [];
		$productIds = [];

		foreach ($customers as $customer) {
			$customerIds[(int) $customer->id] = true;
		}
		foreach ($products as $product) {
			$productIds[(int) $product['id']] = true;
		}

		$customerValue = isset($_POST['customer_id']) && is_scalar($_POST['customer_id'])
			? trim((string) $_POST['customer_id'])
			: '';
		$customerId = filter_var($customerValue, FILTER_VALIDATE_INT);
		$errors = [];

		if ($customerId === false || $customerId < 1 || !isset($customerIds[$customerId])) {
			$errors['customer_id'] = 'Choose a valid customer.';
		}

		$postedItems = $_POST['items'] ?? [];
		$values = ['customer_id' => $customerValue, 'items' => []];
		$quantities = [];

		if (!is_array($postedItems)) {
			$errors['items'] = 'Add at least one valid product.';
			$postedItems = [];
		}

		foreach (array_values($postedItems) as $row) {
			if (!is_array($row)) {
				$errors['items'] = 'Add at least one valid product.';
				continue;
			}

			$productValue = isset($row['product_id']) && is_scalar($row['product_id'])
				? trim((string) $row['product_id'])
				: '';
			$quantityValue = isset($row['quantity']) && is_scalar($row['quantity'])
				? trim((string) $row['quantity'])
				: '';
			$values['items'][] = [
				'product_id' => $productValue,
				'quantity' => $quantityValue,
			];

			if ($productValue === '' && ($quantityValue === '' || $quantityValue === '1')) {
				continue;
			}
			if ($productValue === '') {
				$errors['items'] = 'Choose a product for each quantity.';
				continue;
			}

			$productId = filter_var($productValue, FILTER_VALIDATE_INT);
			$quantity = filter_var($quantityValue, FILTER_VALIDATE_INT);
			if ($productId === false || $productId < 1 || !isset($productIds[$productId])) {
				$errors['items'] = 'Choose a valid product.';
				continue;
			}
			if ($quantity === false || $quantity < 1) {
				$errors['items'] = 'Each quantity must be a positive whole number.';
				continue;
			}

			$quantities[$productId] = ($quantities[$productId] ?? 0) + $quantity;
		}

		if ($values['items'] === []) {
			$values['items'][] = ['product_id' => '', 'quantity' => '1'];
		}
		if ($quantities === [] && !isset($errors['items'])) {
			$errors['items'] = 'Add at least one product.';
		}

		if ($errors) {
			$this->app->response()->status(422);
			$this->renderForm($values, $errors);
			return;
		}

		$orderId = (new Orders($db))->createWithItems(
			(int) $customerId,
			$this->userId(),
			$quantities
		);

		Auth::completeSubmissionKey('order.create', $submissionKey, '/cart/' . $orderId);
		Audit::log('order.create', 'order', (int) $orderId);
		Auth::flash('success', 'Order created.');
		$this->app->redirect('/cart/' . $orderId);
	}

	public function update(int $id): void {
		if (!Auth::verifyCsrf()) {
			Auth::flash('error', 'Your session expired. Please try again.');
			Auth::redirect('/cart/' . $id . '/edit');
		}

		$db = $this->app->db();
		$orders = new Orders($db);

		$existing = $orders->findDetails($id, $this->userId());
		if (!$existing) {
			(new ErrorController($this->app))->show(404);
			return;
		}
		if ($existing['order']['status'] !== 'draft') {
			Auth::flash('error', 'This order can no longer be edited.');
			$this->app->redirect('/cart/' . $id);
		}

		// --- Validation (identique à create) ---
		$customers = (new Customer($db))->findAll();
		$products = (new Product($db))->findOrderVariants();
		$customerIds = [];
		$productIds = [];
		foreach ($customers as $customer) {
			$customerIds[(int) $customer->id] = true;
		}
		foreach ($products as $product) {
			$productIds[(int) $product['id']] = true;
		}

		$customerValue = isset($_POST['customer_id']) && is_scalar($_POST['customer_id'])
			? trim((string) $_POST['customer_id'])
			: '';
		$customerId = filter_var($customerValue, FILTER_VALIDATE_INT);
		$errors = [];

		if ($customerId === false || $customerId < 1 || !isset($customerIds[$customerId])) {
			$errors['customer_id'] = 'Choose a valid customer.';
		}

		$postedItems = $_POST['items'] ?? [];
		$values = ['customer_id' => $customerValue, 'items' => []];
		$quantities = [];

		if (!is_array($postedItems)) {
			$errors['items'] = 'Add at least one valid product.';
			$postedItems = [];
		}

		foreach (array_values($postedItems) as $row) {
			if (!is_array($row)) {
				$errors['items'] = 'Add at least one valid product.';
				continue;
			}

			$productValue = isset($row['product_id']) && is_scalar($row['product_id'])
				? trim((string) $row['product_id'])
				: '';
			$quantityValue = isset($row['quantity']) && is_scalar($row['quantity'])
				? trim((string) $row['quantity'])
				: '';
			$values['items'][] = [
				'product_id' => $productValue,
				'quantity' => $quantityValue,
			];

			if ($productValue === '' && ($quantityValue === '' || $quantityValue === '1')) {
				continue;
			}
			if ($productValue === '') {
				$errors['items'] = 'Choose a product for each quantity.';
				continue;
			}

			$productId = filter_var($productValue, FILTER_VALIDATE_INT);
			$quantity = filter_var($quantityValue, FILTER_VALIDATE_INT);
			if ($productId === false || $productId < 1 || !isset($productIds[$productId])) {
				$errors['items'] = 'Choose a valid product.';
				continue;
			}
			if ($quantity === false || $quantity < 1) {
				$errors['items'] = 'Each quantity must be a positive whole number.';
				continue;
			}

			$quantities[$productId] = ($quantities[$productId] ?? 0) + $quantity;
		}

		if ($values['items'] === []) {
			$values['items'][] = ['product_id' => '', 'quantity' => '1'];
		}
		if ($quantities === [] && !isset($errors['items'])) {
			$errors['items'] = 'Add at least one product.';
		}

		if ($errors) {
			$this->app->response()->status(422);
			$this->renderForm($values, $errors, [
				'mode' => 'edit',
				'orderId' => $id,
			]);
			return;
		}

		$orders->updateWithItems($id, $this->userId(), (int) $customerId, $quantities);

		Audit::log('order.update', 'order', $id);
		Auth::flash('success', 'Order updated.');
		$this->app->redirect('/cart/' . $id);
	}

	public function updateStatus(int $id, bool $managerAction = false): void {
		if ($managerAction && !Auth::hasRole([Auth::ROLE_MANAGER])) {
			(new ErrorController($this->app))->show(403);
			return;
		}

		if (!Auth::verifyCsrf()) {
			Auth::flash('error', 'Your session expired. Please try again.');
			$this->app->redirect(($managerAction ? '/orders/' : '/cart/') . $id);
			return;
		}

		$newStatus = 'cancelled';
		if (!$managerAction) {
			$newStatus = isset($_POST['status']) && is_scalar($_POST['status'])
				? trim((string) $_POST['status'])
				: '';
		}

		if ($newStatus !== ($managerAction ? 'cancelled' : 'validated')) {
			Auth::flash('error', 'Invalid status.');
			$this->app->redirect(($managerAction ? '/orders/' : '/cart/') . $id);
			return;
		}

		$actorUserId = $this->userId();
		$ownerId = $managerAction ? null : $actorUserId;
		$updated = (new Orders($this->app->db()))
			->updateStatus($id, $ownerId, $newStatus, $actorUserId);

		if (!$updated) {
			Auth::flash('error', 'This order can no longer be updated.');
			$this->app->redirect(($managerAction ? '/orders/' : '/cart/') . $id);
			return;
		}

		Audit::log('order.' . $newStatus, 'order', $id);
		Auth::flash('success', $newStatus === 'validated'
			? 'Order marked as validated.'
			: 'Order cancelled.');
		$this->app->redirect(($managerAction ? '/orders/' : '/cart/') . $id);
	}

	public function show(int $id, bool $managerView = false): void {
		if ($managerView && !Auth::hasRole([Auth::ROLE_MANAGER])) {
			(new ErrorController($this->app))->show(403);
			return;
		}

		$details = (new Orders($this->app->db()))->findDetails(
			$id,
			$managerView ? null : $this->userId()
		);
		if (!$details) {
			(new ErrorController($this->app))->show(404);
			return;
		}

		$details['isManager'] = $managerView;
		$details['basePath'] = $managerView ? '/orders' : '/cart';
		$this->view('order/detail', 'Order #' . $id, $details);
	}

	public function deleteByManager(int $id): void {
		if (!Auth::hasRole([Auth::ROLE_MANAGER])) {
			(new ErrorController($this->app))->show(403);
			return;
		}
		if (!Auth::verifyCsrf()) {
			Auth::flash('error', 'Your session expired. Please try again.');
			$this->app->redirect('/orders/' . $id);
			return;
		}

		$order = new Orders($this->app->db());
		$order->id = $id;
		$deleted = $order->delete();
		if (!$deleted) {
			Auth::flash('error', 'Only cancelled orders can be removed.');
			$this->app->redirect('/orders');
			return;
		}

		$isPermanent = Auth::role() === Auth::ROLE_ADMIN;
		Audit::log(
			$isPermanent ? 'order.permanent_delete' : 'order.soft_delete',
			'order',
			$id
		);
		Auth::flash('success', $isPermanent
			? 'Order permanently deleted.'
			: 'Order moved to trash.');
		$this->app->redirect('/orders');
	}

	private function renderForm(array $values, array $errors, array $context = []): void {
		$db = $this->app->db();
		$mode = $context['mode'] ?? 'create';
		$orderId = $context['orderId'] ?? null;
		$isEdit = $mode === 'edit' && $orderId !== null;

		$this->app->render('modal', [
			'title'       => ($isEdit ? t('order.edit_form_title', ['id' => $orderId]) : t('order.new_form_title')) . ' — MyConverse',
			'page'        => 'order/form',
			'formTitle'   => $isEdit ? t('order.edit_form_title', ['id' => $orderId]) : t('order.new_form_title'),
			'action'      => $isEdit ? '/cart/' . $orderId . '/edit' : '/cart/new',
			'submitLabel' => $isEdit ? t('order.update_button') : t('order.create_button'),
			'values'      => $values,
			'errors'      => $errors,
			'csrfToken'   => Auth::csrfToken(),
			'submissionKey' => $isEdit ? null : Auth::issueSubmissionKey('order.create'),
			'customers'   => (new Customer($db))->findAll(),
			'products'    => (new Product($db))->findOrderVariants(),
		]);
	}

	private function userId(): int {
		$user = Auth::user();
		if (!$user || !isset($user['id'])) {
			throw new RuntimeException('An authenticated employee is required to access orders.');
		}

		return (int) $user['id'];
	}

	private function view(string $page, string $title, array $data = []): void {
		$this->app->render('modal', array_merge([
			'title' => $title . ' — MyConverse',
			'page' => $page,
		], $data));
	}
}
