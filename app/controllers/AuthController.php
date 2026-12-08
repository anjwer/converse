<?php

namespace app\controllers;

use app\helpers\Auth;
use app\models\Role;
use app\models\User;
use flight\Engine;

class AuthController {

	// Statut d'un compte créé via /inscription.
	// 1 = actif tout de suite ; 0 = en attente (un administrateur devra l'activer).
	const REGISTER_ACTIVE = 1;

	protected Engine $app;

	public function __construct($app) {
		$this->app = $app;
	}

	/* ---------------- Connexion ---------------- */

	public function showLogin(array $errors = [], array $old = []) {
		if (Auth::check()) {
			Auth::redirect('/converse');
		}
		$this->view('auth/connexion', 'Connexion', compact('errors', 'old'));
	}

	public function login() {
		if (!Auth::verifyCsrf()) {
			Auth::flash('error', 'Session expirée, veuillez réessayer.');
			Auth::redirect('/connexion');
		}

		$email = strtolower(trim((string) ($_POST['email'] ?? '')));
		$password = (string) ($_POST['password'] ?? '');
		$errors = [];

		if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
			$errors['email'] = 'Saisissez une adresse e-mail valide.';
		}
		if ($password === '') {
			$errors['password'] = 'Saisissez votre mot de passe.';
		}

		$user = null;
		$role = null;
		if (!$errors) {
			$db = $this->app->db();
			$user = (new User($db))->findByEmail($email);

			// Même message que l'e-mail soit inconnu ou le mot de passe faux (pas de fuite d'info)
			if (!$user || !password_verify($password, $user->password)) {
				$errors['global'] = 'Identifiants incorrects.';
			} elseif ((int) $user->active !== 1) {
				$errors['global'] = "Votre compte est désactivé ou en attente de validation.";
			} else {
				$role = (new Role($db))->findById((int) $user->id_role);
				if (!$role) {
					$errors['global'] = "Aucun rôle n'est associé à ce compte.";
				}
			}
		}

		if ($errors) {
			$this->app->response()->status(422);
			return $this->showLoginWithErrors($errors, ['email' => $email]);
		}

		Auth::login([
			'id'    => (int) $user->id,
			'name'  => $user->name,
			'email' => $user->email,
			'role'  => $role->label,
		]);
		Auth::flash('success', 'Bienvenue ' . $user->name . ' !');
		Auth::redirect(Auth::pullNext() ?? '/converse');
	}

	private function showLoginWithErrors(array $errors, array $old) {
		// showLogin() redirige si déjà connecté ; ici on est forcément déconnecté
		$this->view('auth/connexion', 'Connexion', compact('errors', 'old'));
	}

	/* ---------------- Inscription ---------------- */

	public function showRegister() {
		if (Auth::check()) {
			Auth::redirect('/converse');
		}
		$this->view('auth/inscription', 'Inscription', ['errors' => [], 'old' => []]);
	}

	public function register() {
		if (!Auth::verifyCsrf()) {
			Auth::flash('error', 'Session expirée, veuillez réessayer.');
			Auth::redirect('/inscription');
		}

		$old = [
			'prenom' => trim((string) ($_POST['prenom'] ?? '')),
			'nom'    => trim((string) ($_POST['nom'] ?? '')),
			'email'  => strtolower(trim((string) ($_POST['email'] ?? ''))),
		];
		$password  = (string) ($_POST['password'] ?? '');
		$password2 = (string) ($_POST['password2'] ?? '');
		$errors = [];

		if ($old['prenom'] === '' || mb_strlen($old['prenom']) > 60) {
			$errors['prenom'] = 'Champ requis (60 caractères maximum).';
		}
		if ($old['nom'] === '' || mb_strlen($old['nom']) > 60) {
			$errors['nom'] = 'Champ requis (60 caractères maximum).';
		}
		if (filter_var($old['email'], FILTER_VALIDATE_EMAIL) === false) {
			$errors['email'] = 'Saisissez une adresse e-mail valide.';
		}
		if (mb_strlen($password) < 8) {
			$errors['password'] = '8 caractères minimum.';
		}
		if ($password !== $password2) {
			$errors['password2'] = 'Les mots de passe ne correspondent pas.';
		}
		if (empty($_POST['terms'])) {
			$errors['terms'] = 'Vous devez accepter les conditions générales.';
		}

		$db = $this->app->db();
		$users = new User($db);

		if (!isset($errors['email']) && $users->findByEmail($old['email'])) {
			$errors['email'] = 'Un compte existe déjà avec cette adresse e-mail.';
		}

		$roleId = $this->roleIdByLabel(Auth::ROLE_EMPLOYEE);
		if ($roleId === null) {
			$errors['global'] = "Inscription indisponible : le rôle par défaut est introuvable (lancez database/seed.php).";
		}

		if ($errors) {
			$this->app->response()->status(422);
			return $this->view('auth/inscription', 'Inscription', compact('errors', 'old'));
		}

		$u = new User($db);
		$u->email    = $old['email'];
		$u->password = password_hash($password, PASSWORD_DEFAULT);
		$u->name     = $old['prenom'] . ' ' . $old['nom'];
		$u->active   = self::REGISTER_ACTIVE;
		$u->id_role  = $roleId;
		$u->create();

		Auth::flash('success', self::REGISTER_ACTIVE
			? 'Compte créé. Vous pouvez vous connecter.'
			: "Compte créé. Il sera utilisable après validation par un administrateur.");
		Auth::redirect('/connexion');
	}

	/* ---------------- Déconnexion ---------------- */

	public function logout() {
		if (!Auth::verifyCsrf()) {
			Auth::redirect('/converse');
		}
		Auth::logout();
		Auth::flash('success', 'Vous êtes déconnecté.');
		Auth::redirect('/connexion');
	}

	/* ---------------- Changement de mot de passe (utilisateur connecté) ---------------- */

	public function showPassword() {
		$this->view('auth/mot_de_passe', 'Mot de passe', ['errors' => []]);
	}

	public function updatePassword() {
		if (!Auth::verifyCsrf()) {
			Auth::flash('error', 'Session expirée, veuillez réessayer.');
			Auth::redirect('/mot-de-passe');
		}

		$current = (string) ($_POST['current'] ?? '');
		$new     = (string) ($_POST['password'] ?? '');
		$new2    = (string) ($_POST['password2'] ?? '');
		$errors  = [];

		$user = (new User($this->app->db()))->findById((int) Auth::user()['id']);
		if (!$user) {
			Auth::logout();
			Auth::redirect('/connexion');
		}

		if (!password_verify($current, $user->password)) {
			$errors['current'] = 'Mot de passe actuel incorrect.';
		}
		if (mb_strlen($new) < 8) {
			$errors['password'] = '8 caractères minimum.';
		} elseif ($new === $current) {
			$errors['password'] = "Le nouveau mot de passe doit être différent de l'ancien.";
		}
		if ($new !== $new2) {
			$errors['password2'] = 'Les mots de passe ne correspondent pas.';
		}

		if ($errors) {
			$this->app->response()->status(422);
			return $this->view('auth/mot_de_passe', 'Mot de passe', compact('errors'));
		}

		$user->password = password_hash($new, PASSWORD_DEFAULT);
		$user->update();
		Auth::flash('success', 'Votre mot de passe a été modifié.');
		Auth::redirect('/converse');
	}

	/* ---------------- Utilitaires ---------------- */

	private function view(string $page, string $title, array $data = []) {
		$this->app->render('modal', array_merge([
			'title' => $title . ' — MyConverse',
			'page'  => $page,
		], $data));
	}

	private function roleIdByLabel(string $label): ?int {
		foreach ((new Role($this->app->db()))->findAll() as $role) {
			if ($role->label === $label) {
				return (int) $role->id;
			}
		}
		return null;
	}
}
