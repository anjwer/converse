<?php

namespace app\controllers;

use app\helpers\Audit;
use app\helpers\Auth;
use app\helpers\Mailer;
use app\models\PasswordReset;
use app\models\Role;
use app\models\User;
use app\models\LoginAttempt;
use flight\Engine;

class AuthController {

	// Statut d'un compte créé via /inscription.
	// 1 = actif tout de suite ; 0 = en attente (un administrateur devra l'activer).
	const REGISTER_ACTIVE = 1;

	// Mot de passe oublié
	const RESET_TTL_MINUTES = 60;  // durée de validité du lien
	const RESET_MAX_PER_HOUR = 3; // demandes max par compte et par heure
	const LOGIN_MAX_ATTEMPTS = 3;  // nombre de tentatives de connexion max
	const LOGIN_WINDOW_MINUTES = 5; //(5min) durée avant de pouvoir réessayer à nouveau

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
		$throttled = false;
		if (!$errors) {
			$db = $this->app->db();
			$ip = substr((string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 0, 45);
			$attempts = new LoginAttempt($db);
			$attempts->purgeOlderThan(self::LOGIN_WINDOW_MINUTES);

			if ($attempts->isBlocked($email, self::LOGIN_MAX_ATTEMPTS, self::LOGIN_WINDOW_MINUTES)) {
				$throttled = true;
				$errors['global'] = 'Trop de tentatives. Réessayez dans 5 minutes.';
			} else {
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
		}

		if ($errors) {
			if (isset($errors['global'])) {
				if ($throttled) {
					Audit::log('auth.login_throttled', null, null, 'email: ' . $email);
				} else {
					$attempts->record($ip, $email);
					Audit::log('auth.login_failed', null, null, 'email: ' . $email,
						$user ? ['id' => (int) $user->id, 'name' => $user->name] : null);
				}
			}
			$this->app->response()->status($throttled ? 429 : 422);
			return $this->showLoginWithErrors($errors, ['email' => $email]);
		}

		(new LoginAttempt($this->app->db()))->clearForEmail($email);
		Auth::login([
			'id'    => (int) $user->id,
			'name'  => $user->name,
			'email' => $user->email,
			'role'  => $role->label,
		]);
		Audit::log('auth.login');
		Auth::flash('success', 'Bienvenue ' . $user->name . ' !');
		$defaultHome = $role->label === Auth::ROLE_MANAGER ? '/dashboard' : '/converse';
		Auth::redirect(Auth::pullNext() ?? $defaultHome);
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
		Audit::log('auth.register', 'user', (int) $u->id, null, ['id' => (int) $u->id, 'name' => $u->name]);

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
		Audit::log('auth.logout'); // avant logout() : la session contient encore l'utilisateur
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
		Audit::log('auth.password_change');
		Auth::flash('success', 'Votre mot de passe a été modifié.');
		Auth::redirect('/converse');
	}


	/* ---------------- Mot de passe oublié (par e-mail) ---------------- */

	public function showForgot() {
		if (Auth::check()) {
			Auth::redirect('/mot-de-passe');
		}
		$this->view('auth/mot_de_passe_oublie', 'Mot de passe oublié', ['errors' => [], 'old' => []]);
	}

	public function sendReset() {
		if (Auth::check()) {
			Auth::redirect('/mot-de-passe');
		}
		if (!Auth::verifyCsrf()) {
			Auth::flash('error', 'Session expirée, veuillez réessayer.');
			Auth::redirect('/mot-de-passe-oublie');
		}

		$email = strtolower(trim((string) ($_POST['email'] ?? '')));
		if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
			$this->app->response()->status(422);
			return $this->view('auth/mot_de_passe_oublie', 'Mot de passe oublié', [
				'errors' => ['email' => 'Saisissez une adresse e-mail valide.'],
				'old'    => ['email' => $email],
			]);
		}

		$this->issueResetLink($email);

		// Même réponse que le compte existe ou non : on ne révèle pas qui est inscrit.
		Auth::flash('success', "Si un compte correspond à cette adresse, un e-mail contenant un lien de réinitialisation vient d'être envoyé (valable " . self::RESET_TTL_MINUTES . ' minutes).');
		Auth::redirect('/connexion');
	}

	public function showReset(string $token) {
		if (Auth::check()) {
			Auth::redirect('/mot-de-passe');
		}
		$this->noReferrer();

		$valid = $this->findValidReset($token) !== null;
		if (!$valid) {
			$this->app->response()->status(400);
		}
		$this->view('auth/reinitialisation', 'Nouveau mot de passe', [
			'token'  => $token,
			'valid'  => $valid,
			'errors' => [],
		]);
	}

	public function resetPassword() {
		if (Auth::check()) {
			Auth::redirect('/mot-de-passe');
		}
		if (!Auth::verifyCsrf()) {
			Auth::flash('error', 'Session expirée, veuillez réessayer.');
			Auth::redirect('/mot-de-passe-oublie');
		}
		$this->noReferrer();

		$token = (string) ($_POST['token'] ?? '');
		$found = $this->findValidReset($token);
		if (!$found) {
			Auth::flash('error', 'Ce lien est invalide ou a expiré. Demandez-en un nouveau.');
			Auth::redirect('/mot-de-passe-oublie');
		}

		$password  = (string) ($_POST['password'] ?? '');
		$password2 = (string) ($_POST['password2'] ?? '');
		$errors = [];
		if (mb_strlen($password) < 8) {
			$errors['password'] = '8 caractères minimum.';
		}
		if ($password !== $password2) {
			$errors['password2'] = 'Les mots de passe ne correspondent pas.';
		}
		if ($errors) {
			$this->app->response()->status(422);
			return $this->view('auth/reinitialisation', 'Nouveau mot de passe', [
				'token'  => $token,
				'valid'  => true,
				'errors' => $errors,
			]);
		}

		$db = $this->app->db();
		$user = $found['user'];
		$resets = new PasswordReset($db);

		$db->beginTransaction();
		try {
			$user->password = password_hash($password, PASSWORD_DEFAULT);
			$user->update();
			$resets->markUsed((int) $found['reset']['id']);
			$resets->invalidateForUser((int) $user->id); // les autres liens en attente deviennent inutilisables
			$db->commit();
		} catch (\Throwable $e) {
			$db->rollBack();
			throw $e;
		}

		Audit::log('auth.password_reset', 'user', (int) $user->id, null, ['id' => (int) $user->id, 'name' => $user->name]);
		Auth::flash('success', 'Mot de passe modifié. Vous pouvez vous connecter.');
		Auth::redirect('/connexion');
	}

	/** Crée le jeton et envoie l'e-mail, si un compte actif existe. Ne révèle rien à l'appelant. */
	private function issueResetLink(string $email): void {
		$db = $this->app->db();
		$user = (new User($db))->findByEmail($email);

		if (!$user || (int) $user->active !== 1) {
			Audit::log('auth.password_reset_request', null, null, 'no active account: ' . $email);
			return;
		}

		$actor = ['id' => (int) $user->id, 'name' => $user->name];
		$resets = new PasswordReset($db);
		$resets->purgeOlderThan(date('Y-m-d H:i:s', time() - 7 * 86400));

		// Limite : évite d'inonder la boîte mail d'un utilisateur
		if ($resets->countSince((int) $user->id, date('Y-m-d H:i:s', time() - 3600)) >= self::RESET_MAX_PER_HOUR) {
			Audit::log('auth.password_reset_throttled', 'user', (int) $user->id, null, $actor);
			return;
		}

		$resets->invalidateForUser((int) $user->id); // un seul lien valide à la fois
		$token = bin2hex(random_bytes(32));          // 256 bits ; seule son empreinte va en base
		$resets->create(
			(int) $user->id,
			hash('sha256', $token),
			date('Y-m-d H:i:s', time() + self::RESET_TTL_MINUTES * 60)
		);

		$link = $this->baseUrl() . '/reinitialisation/' . $token;
		$body = "Bonjour " . $user->name . ",\n\n"
			. "Vous avez demandé à réinitialiser votre mot de passe.\n"
			. "Cliquez sur ce lien (valable " . self::RESET_TTL_MINUTES . " minutes, utilisable une seule fois) :\n\n"
			. $link . "\n\n"
			. "Si vous n'êtes pas à l'origine de cette demande, ignorez ce message : votre mot de passe ne changera pas.\n";

		try {
			$sent = Mailer::send($this->app->get('mail') ?: [], $user->email, 'Réinitialisation de votre mot de passe', $body);
		} catch (\Throwable $e) {
			error_log('[mailer] ' . $e->getMessage());
			$sent = false;
		}

		Audit::log($sent ? 'auth.password_reset_request' : 'auth.password_reset_mail_failed', 'user', (int) $user->id, null, $actor);
	}

	/** @return array{reset: array, user: User}|null */
	private function findValidReset(string $token): ?array {
		if (preg_match('/^[a-f0-9]{64}$/', $token) !== 1) {
			return null;
		}
		$db = $this->app->db();
		$reset = (new PasswordReset($db))->findValidByHash(hash('sha256', $token));
		if (!$reset) {
			return null;
		}
		$user = (new User($db))->findById((int) $reset['id_user']);
		if (!$user || (int) $user->active !== 1) {
			return null;
		}
		return ['reset' => $reset, 'user' => $user];
	}

	/** URL du site pour le lien envoyé par e-mail : config 'mail.base_url' si définie. */
	private function baseUrl(): string {
		$cfg = $this->app->get('mail') ?: [];
		if (!empty($cfg['base_url'])) {
			return rtrim((string) $cfg['base_url'], '/');
		}
		// Repli (développement) : l'en-tête Host vient du client, donc on le filtre.
		// En production, renseignez 'base_url' pour ne pas dépendre de cet en-tête.
		$host = (string) ($_SERVER['HTTP_HOST'] ?? '');
		if (preg_match('/^[a-z0-9.\-]+(:\d+)?$/i', $host) !== 1) {
			$host = 'localhost';
		}
		$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
		return ($https ? 'https' : 'http') . '://' . $host;
	}

	/** Le jeton est dans l'URL : on empêche qu'il parte dans l'en-tête Referer. */
	private function noReferrer(): void {
		$this->app->response()->header('Referrer-Policy', 'no-referrer');
	}

	/* ---------------- Utilitaires ---------------- */

	private function view(string $page, string $title, array $data = []) {
		$this->app->render('modal', array_merge([
			'title' => $title . ' — MyKonversa',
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
