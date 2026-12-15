<?php

namespace app\controllers;

use app\helpers\Audit;
use app\helpers\Auth;
use app\helpers\EmailVerificationService;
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

	public function myProfile(): void {
		$userId = (int) (Auth::user()['id'] ?? 0);
		$user = (new User($this->app->db()))->findById($userId);
		if (!$user) {
			Auth::logout();
			$this->app->redirect('/connexion');
			return;
		}

		$this->view('profile/my-profile', 'My profile', [
			'user' => $user,
			'errors' => [],
		]);
	}

	public function updateMyProfile(): void {
		if (!$this->checkCsrf('/profile')) {
			return;
		}

		$userId = (int) (Auth::user()['id'] ?? 0);
		$user = (new User($this->app->db()))->findById($userId);
		if (!$user) {
			Auth::logout();
			$this->app->redirect('/connexion');
			return;
		}

		$errors = [];
		$values = [
			'name' => isset($_POST['name']) && is_scalar($_POST['name']) ? trim((string) $_POST['name']) : '',
			'email' => isset($_POST['email']) && is_scalar($_POST['email']) ? strtolower(trim((string) $_POST['email'])) : '',
		];
		if (array_key_exists('role', $_POST) || array_key_exists('id_role', $_POST)) {
			$errors['global'] = 'Role changes are not allowed from your profile.';
		}
		if ($values['name'] === '' || mb_strlen($values['name']) > 120) {
			$errors['name'] = 'Name is required (120 characters maximum).';
		}
		if (filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false) {
			$errors['email'] = 'Please enter a valid e-mail address.';
		} elseif ((new User($this->app->db()))->emailExists($values['email'], $userId)) {
			$errors['email'] = 'An account with this e-mail already exists.';
		}

		$currentPassword = isset($_POST['current_password']) && is_string($_POST['current_password']) ? $_POST['current_password'] : '';
		$newPassword = isset($_POST['new_password']) && is_string($_POST['new_password']) ? $_POST['new_password'] : '';
		$confirmPassword = isset($_POST['password_confirmation']) && is_string($_POST['password_confirmation']) ? $_POST['password_confirmation'] : '';
		if ($newPassword !== '' || $confirmPassword !== '' || $currentPassword !== '') {
			if (!password_verify($currentPassword, $user->password)) {
				$errors['current_password'] = 'Current password is incorrect.';
			}
			if (mb_strlen($newPassword) < 8) {
				$errors['new_password'] = 'Password must be at least 8 characters.';
			} elseif ($newPassword === $currentPassword) {
				$errors['new_password'] = 'The new password must differ from the current password.';
			}
			if ($newPassword !== $confirmPassword) {
				$errors['password_confirmation'] = 'Passwords do not match.';
			}
		}

		if ($errors) {
			$this->app->response()->status(422);
			$this->view('profile/my-profile', 'My profile', compact('user', 'values', 'errors'));
			return;
		}

		$emailChanged = $values['email'] !== $user->email;
		$user->name = $values['name'];
		if ($emailChanged) {
			$user->pending_email = $values['email'];
		}
		if ($newPassword !== '') {
			$user->password = password_hash($newPassword, PASSWORD_DEFAULT);
		}
		$user->update();

		$sessionUser = Auth::user();
		$sessionUser['name'] = $user->name;
		$sessionUser['email'] = $user->email;
		$_SESSION['user'] = $sessionUser;
		Audit::log('profile.self_update', 'user', $userId);
		if ($emailChanged) {
			$this->flashVerificationResult(
				EmailVerificationService::send($this->app, $userId, $values['email']),
				$values['email']
			);
		} else {
			Auth::flash('success', 'Profile updated.');
		}
		$this->app->redirect('/profile');
	}

	public function index(): void {
		$profiles = (new User($this->app->db()))->findAllWithRole();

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
		if (!$this->checkCsrf('/profiles/create')) {
			return;
		}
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

		$verification = EmailVerificationService::send($this->app, (int) $user->id, $user->email);
		Audit::log('profile.create', 'user', (int) $user->id);
		$this->flashVerificationResult($verification, $user->email);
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
		if (!$this->checkCsrf('/profiles/' . $id . '/edit')) {
			return;
		}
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

		$emailChanged = $values['email'] !== $user->email;
		$user->name = $values['name'];
		if ($emailChanged) {
			$user->pending_email = $values['email'];
		}
		$user->id_role = (int) $values['id_role'];
		$user->active = (int) $values['active'];
		$user->update();

		Audit::log('profile.update', 'user', $id);
		if ($emailChanged) {
			$this->flashVerificationResult(
				EmailVerificationService::send($this->app, $id, $values['email']),
				$values['email']
			);
		} else {
			Auth::flash('success', 'Profile updated.');
		}
		$this->app->redirect('/profiles/' . $id);
	}

	public function updateRole(int $id): void {
		if (!$this->checkCsrf('/profiles/' . $id)) {
			return;
		}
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
		if (!$this->checkCsrf('/profiles')) {
			return;
		}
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
			if (!$user->delete()) {
				Auth::flash('error', 'This profile is no longer available.');
				$this->app->redirect('/profiles');
				return;
			}
		} catch (PDOException $error) {
			error_log('[profile] permanent deletion failed: ' . $error->getMessage());
			Auth::flash('error', 'This profile cannot be permanently deleted while related records still reference it.');
			$this->app->redirect('/profiles');
			return;
		}

		Audit::log('profile.permanent_delete', 'user', $id, 'Permanently deleted.');
		Auth::flash('success', 'Profile permanently deleted.');
		$this->app->redirect('/profiles');
	}

	private function findAccountOr404(int $id): ?array {
		$profile = (new User($this->app->db()))->findWithRoleById($id);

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
		} elseif ((new User($this->app->db()))->emailExists(
			$values['email'],
			$current ? (int) $current->id : null
		)) {
			$errors['email'] = 'An account with this e-mail already exists.';
		}

		if ($current === null && mb_strlen($values['password']) < 8) {
			$errors['password'] = 'Password must be at least 8 characters.';
		}

		$roleId = ctype_digit($values['id_role']) ? (int) $values['id_role'] : 0;
		if ($roleId <= 0 || !(new Role($this->app->db()))->findById($roleId)) {
			$errors['id_role'] = 'Please select a valid role.';
		}

		return [$values, $errors];
	}

	private function checkCsrf(string $backTo): bool {
		if (!Auth::verifyCsrf()) {
			Auth::flash('error', 'Session expired, please try again.');
			$this->app->redirect($backTo);
			return false;
		}
		return true;
	}

	private function flashVerificationResult(string $result, string $email): void {
		if ($result === 'sent') {
			Auth::flash('success', 'Verification link sent to ' . $email . '. The current e-mail stays active until confirmation.');
		} elseif ($result === 'throttled') {
			Auth::flash('error', 'Too many verification e-mails were requested. Please try again later.');
		} else {
			Auth::flash('error', 'The profile was saved, but the verification e-mail could not be sent. Please request another link.');
		}
	}

	private function view(string $page, string $title, array $data = []): void {
		$this->app->render('modal', array_merge([
			'title' => $title . ' — MyKonversa',
			'page' => $page,
		], $data));
	}
}
