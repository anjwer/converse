<?php

namespace app\controllers;

use app\helpers\Audit;
use app\helpers\Auth;
use app\models\Role;
use app\models\User;
use flight\Engine;
use PDO;
use PDOException;

class ProfileController {

	protected Engine $app;

	public function __construct($app) {
		$this->app = $app;
	}

	public function index(): void {
		$sql = 'SELECT u.id, u.name, u.email, u.active, u.id_role, r.label AS role_label
				FROM user u
				JOIN role r ON r.id = u.id_role
				ORDER BY u.name';
		$profiles = $this->app->db()->query($sql)->fetchAll(PDO::FETCH_ASSOC);

		$this->view('profile/index', 'Profiles', [
			'profiles' => $profiles,
		]);
	}

	public function show(int $id): void {
		$profile = $this->findAccountOr404($id);
		if (!$profile) {
			return;
		}

		$roles = (new Role($this->app->db()))->findAll();
		$this->view('profile/show', $profile['name'], [
			'profile' => $profile,
			'roles' => $roles,
		]);
	}

	public function createForm(): void {
		$this->renderForm([
			'name' => '',
			'email' => '',
			'id_role' => '',
			'active' => '1',
		], [], null);
	}

	public function store(): void {
		$this->checkCsrf('/profiles/create');
		[$values, $errors] = $this->validate(null);

		if ($errors) {
			$this->renderForm($values, $errors, null);
			return;
		}

		$user = new User($this->app->db());
		$user->name = $values['name'];
		$user->email = $values['email'];
		$user->password = password_hash($values['password'], PASSWORD_DEFAULT);
		$user->id_role = (int) $values['id_role'];
		$user->active = (int) $values['active'];
		$user->create();

		Audit::log('profile.create', 'user', (int) $user->id);
		Auth::flash('success', 'Profile created.');
		$this->app->redirect('/profiles/' . $user->id);
	}

	public function editForm(int $id): void {
		$user = (new User($this->app->db()))->findById($id);
		if (!$user) {
			(new ErrorController($this->app))->show(404);
			return;
		}

		$this->renderForm([
			'name' => $user->name,
			'email' => $user->email,
			'id_role' => (string) $user->id_role,
			'active' => (string) $user->active,
		], [], $id);
	}

	public function update(int $id): void {
		$this->checkCsrf('/profiles/' . $id . '/edit');
		$user = (new User($this->app->db()))->findById($id);
		if (!$user) {
			(new ErrorController($this->app))->show(404);
			return;
		}

		[$values, $errors] = $this->validate($user);
		if ($errors) {
			$this->renderForm($values, $errors, $id);
			return;
		}

		$user->name = $values['name'];
		$user->email = $values['email'];
		$user->id_role = (int) $values['id_role'];
		$user->active = (int) $values['active'];
		if ($values['password'] !== '') {
			$user->password = password_hash($values['password'], PASSWORD_DEFAULT);
		}
		$user->update();

		Audit::log('profile.update', 'user', $id);
		Auth::flash('success', 'Profile updated.');
		$this->app->redirect('/profiles/' . $id);
	}

	public function updateRole(int $id): void {
		$this->checkCsrf('/profiles/' . $id);
		$user = (new User($this->app->db()))->findById($id);
		if (!$user) {
			(new ErrorController($this->app))->show(404);
			return;
		}

		$roleId = isset($_POST['id_role']) && is_scalar($_POST['id_role']) ? (int) $_POST['id_role'] : 0;
		$role = (new Role($this->app->db()))->findById($roleId);
		if (!$role) {
			Auth::flash('error', 'Invalid role selected.');
			$this->app->redirect('/profiles/' . $id);
			return;
		}

		$active = isset($_POST['active']) && $_POST['active'] === '1' ? 1 : 0;
		if ((int) (Auth::user()['id'] ?? 0) === $id && ($active === 0 || $role->label !== Auth::ROLE_ADMIN)) {
			Auth::flash('error', 'You cannot remove your own admin role or deactivate your own account.');
			$this->app->redirect('/profiles/' . $id);
			return;
		}

		$user->id_role = $roleId;
		$user->active = $active;
		$user->update();

		Audit::log('profile.role_update', 'user', $id, 'role: ' . $role->label);
		Auth::flash('success', 'Account permissions updated.');
		$this->app->redirect('/profiles/' . $id);
	}

	public function delete(int $id): void {
		$this->checkCsrf('/profiles');
		$user = (new User($this->app->db()))->findById($id);
		if (!$user) {
			(new ErrorController($this->app))->show(404);
			return;
		}

		if ((int) (Auth::user()['id'] ?? 0) === $id) {
			Auth::flash('error', 'You cannot delete your own account.');
			$this->app->redirect('/profiles/' . $id);
			return;
		}

		try {
			$user->delete();
			Audit::log('profile.delete', 'user', $id);
			Auth::flash('success', 'Profile deleted.');
			$this->app->redirect('/profiles');
		} catch (PDOException $e) {
			Auth::flash('error', 'Cannot delete this profile because it is linked to existing orders or logs.');
			$this->app->redirect('/profiles/' . $id);
		}
	}

	private function findAccountOr404(int $id): ?array {
		$stmt = $this->app->db()->prepare(
			'SELECT u.id, u.name, u.email, u.active, u.id_role, r.label AS role_label
			 FROM user u
			 JOIN role r ON r.id = u.id_role
			 WHERE u.id = ?'
		);
		$stmt->execute([$id]);
		$profile = $stmt->fetch(PDO::FETCH_ASSOC);

		if (!$profile) {
			(new ErrorController($this->app))->show(404);
			return null;
		}
		return $profile;
	}

	private function renderForm(array $values, array $errors, ?int $profileId): void {
		if ($errors) {
			$this->app->response()->status(422);
		}

		$isEdit = $profileId !== null;
		$this->view('profile/form', $isEdit ? 'Edit profile' : 'Add a profile', [
			'isEdit' => $isEdit,
			'profileId' => $profileId,
			'action' => $isEdit ? '/profiles/' . $profileId : '/profiles',
			'cancelUrl' => $isEdit ? '/profiles/' . $profileId : '/profiles',
			'values' => $values,
			'errors' => $errors,
			'roles' => (new Role($this->app->db()))->findAll(),
		]);
	}

	private function validate(?User $current): array {
		$values = [
			'name' => trim((string) ($_POST['name'] ?? '')),
			'email' => strtolower(trim((string) ($_POST['email'] ?? ''))),
			'password' => (string) ($_POST['password'] ?? ''),
			'id_role' => trim((string) ($_POST['id_role'] ?? '')),
			'active' => isset($_POST['active']) && $_POST['active'] === '1' ? '1' : '0',
		];
		$errors = [];

		if ($values['name'] === '' || mb_strlen($values['name']) > 120) {
			$errors['name'] = 'Name is required (120 characters maximum).';
		}

		if (filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false) {
			$errors['email'] = 'Please enter a valid e-mail address.';
		} else {
			$existing = (new User($this->app->db()))->findByEmail($values['email']);
			if ($existing && (!$current || (int) $existing->id !== (int) $current->id)) {
				$errors['email'] = 'An account with this e-mail already exists.';
			}
		}

		if ($current === null && mb_strlen($values['password']) < 8) {
			$errors['password'] = 'Password must be at least 8 characters.';
		} elseif ($current !== null && $values['password'] !== '' && mb_strlen($values['password']) < 8) {
			$errors['password'] = 'New password must be at least 8 characters.';
		}

		$roleId = ctype_digit($values['id_role']) ? (int) $values['id_role'] : 0;
		if ($roleId <= 0 || !(new Role($this->app->db()))->findById($roleId)) {
			$errors['id_role'] = 'Please select a valid role.';
		}

		return [$values, $errors];
	}

	private function checkCsrf(string $backTo): void {
		if (!Auth::verifyCsrf()) {
			Auth::flash('error', 'Session expired, please try again.');
			$this->app->redirect($backTo);
		}
	}

	private function view(string $page, string $title, array $data = []): void {
		$this->app->render('modal', array_merge([
			'title' => $title . ' — MyKonversa',
			'page' => $page,
		], $data));
	}
}
