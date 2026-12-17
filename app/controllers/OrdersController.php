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
		Auth::flash('error', t('common.session_expired'));
		Auth::redirect('/cart/new');
		}

		$db = $this->app->db();
		$orders = new Orders($db);

		// On adapte le POST (qui utilise items[0][product_id], etc.) au format attendu par valider()
		$postedItems = $_POST['items'] ?? [];
		$items = [];
		if (is_array($postedItems)) {
		foreach (array_values($postedItems) as $row) {
			if (!is_array($row)) continue;
			$items[] = [
			'product_id' => $row['product_id'] ?? null,
			'quantity'   => $row['quantity'] ?? null,
			];
		}
		}

		$data = [
		'id_customer' => $_POST['customer_id'] ?? null,
		'id_user'     => $this->userId(),
		'items'       => $items,
		];

		[$values, $errors] = $orders->valider($data, null);

		// On reconstruit $values['items'] pour le formulaire (format [0 => [...], 1 => [...]])
		// car valider() retourne un tableau associatif [product_id => quantity].
		$formItems = [];
		foreach ($values['items'] ?? [] as $pid => $qty) {
		$formItems[] = ['product_id' => (string) $pid, 'quantity' => (string) $qty];
		}
		if ($formItems === []) {
		$formItems[] = ['product_id' => '', 'quantity' => '1'];
		}

		$formValues = [
		'customer_id' => (string) ($_POST['customer_id'] ?? ''),
		'items'       => $formItems,
		];

		if ($errors) {
		$this->app->response()->status(422);
		$this->renderForm($formValues, $errors);
		return;
		}

		$orderId = $orders->createWithItems(
		$values['id_customer'],
		$values['id_user'],
		$values['items']
		);

		Auth::flash('success', 'Order created.');
		$this->app->redirect('/cart/' . $orderId);
	}

	public function update(int $id): void {
		if (!Auth::verifyCsrf()) {
		Auth::flash('error', t('common.session_expired'));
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

		// Même conversion POST → format valider()
		$postedItems = $_POST['items'] ?? [];
		$items = [];
		if (is_array($postedItems)) {
		foreach (array_values($postedItems) as $row) {
			if (!is_array($row)) continue;
			$items[] = [
			'product_id' => $row['product_id'] ?? null,
			'quantity'   => $row['quantity'] ?? null,
			];
		}
		}

		$data = [
		'id_customer' => $_POST['customer_id'] ?? null,
		'items'       => $items,
		];

		[$values, $errors] = $orders->valider($data, $id);

		// Reconstruction pour le formulaire
		$formItems = [];
		foreach ($values['items'] ?? [] as $pid => $qty) {
		$formItems[] = ['product_id' => (string) $pid, 'quantity' => (string) $qty];
		}
		if ($formItems === []) {
		$formItems[] = ['product_id' => '', 'quantity' => '1'];
		}

		$formValues = [
		'customer_id' => (string) ($_POST['customer_id'] ?? ''),
		'items'       => $formItems,
		];

		if ($errors) {
		$this->app->response()->status(422);
		$this->renderForm($formValues, $errors, [
			'mode' => 'edit',
			'orderId' => $id,
		]);
		return;
		}

		$orders->updateWithItems($id, $this->userId(), $values['id_customer'], $values['items']);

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
