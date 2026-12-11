<?php

namespace app\controllers;

use app\helpers\Audit;
use app\helpers\Auth;
use app\helpers\EmailVerificationService;
use app\helpers\Mailer;
use app\models\EmailVerificationToken;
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

	/** @return array{token: array, user: User}|null */
	private function findValidEmailVerification(string $token): ?array {
		if (preg_match('/^[a-f0-9]{64}$/', $token) !== 1) {
			return null;
		}

		$db = $this->app->db();
		$record = (new EmailVerificationToken($db))->findValidByHash(hash('sha256', $token));
		if (!$record) {
			return null;
		}
		$user = (new User($db))->findById((int) $record['id_user']);
		if (!$user) {
			return null;
		}
		return ['token' => $record, 'user' => $user];
	}

	private function flashVerificationResult(string $result, string $email, string $subject): void {
		if ($result === 'sent') {
			Auth::flash('success', ucfirst($subject) . ' created. Check ' . $email . ' for a verification link before signing in.');
		} elseif ($result === 'throttled') {
			Auth::flash('error', ucfirst($subject) . ' created, but too many verification e-mails were requested. Try again later.');
		} else {
			Auth::flash('error', ucfirst($subject) . ' created, but the verification e-mail could not be sent. Request another link.');
		}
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
			Auth::flash('error', 'Your session expired. Please try again.');
			Auth::redirect('/connexion');
		}

		$email = strtolower(trim((string) ($_POST['email'] ?? '')));
		$password = (string) ($_POST['password'] ?? '');
		$errors = [];

		if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
			$errors['email'] = 'Please enter a valid e-mail address.';
		}
		if ($password === '') {
			$errors['password'] = 'Please enter your password.';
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
				} elseif ($user->email_verified_at === null) {
					$errors['global'] = 'Verify your e-mail address before signing in.';
					$errors['email_unverified'] = true;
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
					if (!isset($errors['email_unverified'])) {
						$attempts->record($ip, $email);
					}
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
		Auth::flash('success', 'Welcome, ' . $user->name . '!');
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
			Auth::flash('error', 'Your session expired. Please try again.');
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
			$errors['prenom'] = 'This field is required (60 characters maximum).';
		}
		if ($old['nom'] === '' || mb_strlen($old['nom']) > 60) {
			$errors['nom'] = 'This field is required (60 characters maximum).';
		}
		if (filter_var($old['email'], FILTER_VALIDATE_EMAIL) === false) {
			$errors['email'] = 'Please enter a valid e-mail address.';
		}
		if (mb_strlen($password) < 8) {
			$errors['password'] = 'Password must be at least 8 characters.';
		}
		if ($password !== $password2) {
			$errors['password2'] = 'Passwords do not match.';
		}
		if (empty($_POST['terms'])) {
			$errors['terms'] = 'You must accept the terms and conditions.';
		}

		$db = $this->app->db();
		$users = new User($db);

		if (!isset($errors['email']) && $users->emailExists($old['email'])) {
			$errors['email'] = 'An account with this e-mail address already exists.';
		}

		$roleId = $this->roleIdByLabel(Auth::ROLE_EMPLOYEE);
		if ($roleId === null) {
			$errors['global'] = 'Registration is unavailable because the default role is missing (run database/seed.php).';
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
		$verificationResult = EmailVerificationService::send($this->app, (int) $u->id, $u->email);
		Audit::log('auth.register', 'user', (int) $u->id, null, ['id' => (int) $u->id, 'name' => $u->name]);

		if (self::REGISTER_ACTIVE) {
			$this->flashVerificationResult($verificationResult, $u->email, 'account');
		} else {
			Auth::flash('success', 'Account created. It will be available after an administrator approves it.');
		}
		Auth::redirect('/connexion');
	}

	public function showEmailVerification(string $token): void {
		$this->noReferrer();
		$this->view('auth/email_verification', 'Verify your e-mail', [
			'token' => $token,
			'valid' => $this->findValidEmailVerification($token) !== null,
		]);
	}

	public function verifyEmail(): void {
		if (!Auth::verifyCsrf()) {
			Auth::flash('error', 'Your session expired. Please open the verification link again.');
			Auth::redirect('/connexion');
		}

		$token = isset($_POST['token']) && is_string($_POST['token']) ? $_POST['token'] : '';
		$db = $this->app->db();
		$tokens = new EmailVerificationToken($db);
		$db->beginTransaction();

		try {
			$verification = $this->findValidEmailVerification($token);
			if (!$verification) {
				$db->rollBack();
				Auth::flash('error', 'This verification link is invalid, expired, or already used.');
				Auth::redirect('/verification-email/renvoi');
				return;
			}

			$user = $verification['user'];
			$email = $verification['token']['email'];
			$isEmailChange = $user->pending_email !== null
				&& hash_equals((string) $user->pending_email, (string) $email);
			$isInitialVerification = $user->pending_email === null
				&& $user->email_verified_at === null
				&& hash_equals((string) $user->email, (string) $email);

			if (!$isEmailChange && !$isInitialVerification) {
				$db->rollBack();
				Auth::flash('error', 'This verification link no longer matches the account.');
				Auth::redirect('/verification-email/renvoi');
				return;
			}

			if ((new User($db))->emailExists((string) $email, (int) $user->id)) {
				$db->rollBack();
				Auth::flash('error', 'This e-mail address is already associated with another account.');
				Auth::redirect('/verification-email/renvoi');
				return;
			}

			if ($isEmailChange) {
				$user->email = $user->pending_email;
				$user->pending_email = null;
			}
			$user->email_verified_at = date('Y-m-d H:i:s');
			$user->update();

			if (!$tokens->markUsed((int) $verification['token']['id'])) {
				throw new \RuntimeException('The verification link was already used.');
			}
			$tokens->invalidateForUser((int) $user->id);
			$db->commit();
		} catch (\Throwable $e) {
			if ($db->inTransaction()) {
				$db->rollBack();
			}
			throw $e;
		}

		Audit::log(
			$isEmailChange ? 'profile.email_change_verified' : 'auth.email_verified',
			'user',
			(int) $user->id
		);
		Auth::flash('success', $isEmailChange
			? 'Your new e-mail address is now active. Please sign in again.'
			: 'Your e-mail address is verified. You can now sign in.');
		Auth::redirect('/connexion');
	}

	public function showEmailVerificationResend(): void {
		$email = isset($_GET['email']) && is_scalar($_GET['email'])
			? strtolower(trim((string) $_GET['email']))
			: '';
		$this->view('auth/email_verification_resend', 'Resend verification link', [
			'email' => $email,
			'errors' => [],
		]);
	}

	public function resendEmailVerification(): void {
		if (!Auth::verifyCsrf()) {
			Auth::flash('error', 'Your session expired. Please try again.');
			Auth::redirect('/verification-email/renvoi');
		}

		$email = isset($_POST['email']) && is_scalar($_POST['email'])
			? strtolower(trim((string) $_POST['email']))
			: '';
		if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
			$this->app->response()->status(422);
			$this->view('auth/email_verification_resend', 'Resend verification link', [
				'email' => $email,
				'errors' => ['email' => 'Enter a valid e-mail address.'],
			]);
			return;
		}

		$user = (new User($this->app->db()))->findByEmailOrPendingEmail($email);
		if ($user && ($user->email_verified_at === null || $user->pending_email !== null)) {
			$target = $user->pending_email ?: $user->email;
			EmailVerificationService::send($this->app, (int) $user->id, (string) $target);
		}

		Auth::flash('success', 'If an account needs verification, a link has been sent to its e-mail address.');
		$this->app->redirect('/verification-email/renvoi');
	}

	/* ---------------- Déconnexion ---------------- */

	public function logout() {
		if (!Auth::verifyCsrf()) {
			Auth::redirect('/converse');
		}
		Audit::log('auth.logout'); // avant logout() : la session contient encore l'utilisateur
		Auth::logout();
		Auth::flash('success', 'You have signed out.');
		Auth::redirect('/connexion');
	}

	/* ---------------- Changement de mot de passe (utilisateur connecté) ---------------- */

	public function showPassword() {
		$this->view('auth/mot_de_passe', 'Mot de passe', ['errors' => []]);
	}

	public function updatePassword() {
		if (!Auth::verifyCsrf()) {
			Auth::flash('error', 'Your session expired. Please try again.');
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
			$errors['current'] = 'Current password is incorrect.';
		}
		if (mb_strlen($new) < 8) {
			$errors['password'] = 'Password must be at least 8 characters.';
		} elseif ($new === $current) {
			$errors['password'] = 'The new password must differ from the current password.';
		}
		if ($new !== $new2) {
			$errors['password2'] = 'Les mots de passe ne correspondent pas.';
		}

		if ($errors) {
			$this->app->response()->status(422);
			return $this->view('auth/mot_de_passe', 'Change password', compact('errors'));
		}

		$user->password = password_hash($new, PASSWORD_DEFAULT);
		$user->update();
		Audit::log('auth.password_change');
		Auth::flash('success', 'Your password has been changed.');
		Auth::redirect('/converse');
	}


	/* ---------------- Mot de passe oublié (par e-mail) ---------------- */

	public function showForgot() {
		if (Auth::check()) {
			Auth::redirect('/mot-de-passe');
		}
		$this->view('auth/mot_de_passe_oublie', 'Forgot password', ['errors' => [], 'old' => []]);
	}

	public function sendReset() {
		if (Auth::check()) {
			Auth::redirect('/mot-de-passe');
		}
		if (!Auth::verifyCsrf()) {
			Auth::flash('error', 'Your session expired. Please try again.');
			Auth::redirect('/mot-de-passe-oublie');
		}

		$email = strtolower(trim((string) ($_POST['email'] ?? '')));
		if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
			$this->app->response()->status(422);
			return $this->view('auth/mot_de_passe_oublie', 'Forgot password', [
				'errors' => ['email' => 'Please enter a valid e-mail address.'],
				'old'    => ['email' => $email],
			]);
		}

		$this->issueResetLink($email);

		// Même réponse que le compte existe ou non : on ne révèle pas qui est inscrit.
		Auth::flash('success', 'If an account matches this address, a password reset link has been sent. It is valid for ' . self::RESET_TTL_MINUTES . ' minutes.');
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
		$this->view('auth/reinitialisation', 'Reset password', [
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
			Auth::flash('error', 'Your session expired. Please try again.');
			Auth::redirect('/mot-de-passe-oublie');
		}
		$this->noReferrer();

		$token = (string) ($_POST['token'] ?? '');
		$found = $this->findValidReset($token);
		if (!$found) {
			Auth::flash('error', 'This link is invalid or has expired. Request a new one.');
			Auth::redirect('/mot-de-passe-oublie');
		}

		$password  = (string) ($_POST['password'] ?? '');
		$password2 = (string) ($_POST['password2'] ?? '');
		$errors = [];
		if (mb_strlen($password) < 8) {
			$errors['password'] = 'Password must be at least 8 characters.';
		}
		if ($password !== $password2) {
			$errors['password2'] = 'Passwords do not match.';
		}
		if ($errors) {
			$this->app->response()->status(422);
			return $this->view('auth/reinitialisation', 'Reset password', [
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
		Auth::flash('success', 'Password changed. You can now sign in.');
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

		$link = EmailVerificationService::baseUrl($this->app) . '/reinitialisation/' . $token;
		$body = "Hello " . $user->name . ",\n\n"
			. "You requested a password reset.\n"
			. "Cliquez sur ce lien (valable " . self::RESET_TTL_MINUTES . " minutes, utilisable une seule fois) :\n\n"
			. $link . "\n\n"
			. "If you did not request this, ignore this message. Your password will remain unchanged.\n";

		try {
			$sent = Mailer::send($this->app->get('mail') ?: [], $user->email, 'Password reset', $body);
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
