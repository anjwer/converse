<?php
use app\helpers\Auth;
use app\helpers\Html as H;
$errors = $errors ?? [];
$old = $old ?? [];
?>
<main class="auth">
  <div class="auth__box">
    <h1>Créer un compte</h1>
    <p class="auth__sub">Renseignez vos informations pour créer votre compte.</p>

    <?php if (!empty($errors['global'])): ?>
      <div class="flash flash--error"><?= H::e($errors['global']) ?></div>
    <?php endif; ?>

    <form class="form" id="form-register" method="post" action="/inscription" data-validate novalidate>
      <input type="hidden" name="csrf" value="<?= H::e(Auth::csrfToken()) ?>">

      <div class="form__grid">
        <div class="field <?= isset($errors['prenom']) ? 'invalid' : '' ?>">
          <label for="prenom">Prénom</label>
          <input type="text" id="prenom" name="prenom" value="<?= H::e($old['prenom'] ?? '') ?>" required maxlength="60" autocomplete="given-name">
          <small class="error-msg"><?= H::e($errors['prenom'] ?? 'Champ requis.') ?></small>
        </div>
        <div class="field <?= isset($errors['nom']) ? 'invalid' : '' ?>">
          <label for="nom">Nom</label>
          <input type="text" id="nom" name="nom" value="<?= H::e($old['nom'] ?? '') ?>" required maxlength="60" autocomplete="family-name">
          <small class="error-msg"><?= H::e($errors['nom'] ?? 'Champ requis.') ?></small>
        </div>
      </div>

      <div class="field <?= isset($errors['email']) ? 'invalid' : '' ?>">
        <label for="email">Adresse e-mail</label>
        <input type="email" id="email" name="email" value="<?= H::e($old['email'] ?? '') ?>" required autocomplete="email">
        <small class="error-msg"><?= H::e($errors['email'] ?? 'Saisissez une adresse e-mail valide.') ?></small>
      </div>

      <div class="field <?= isset($errors['password']) ? 'invalid' : '' ?>">
        <label for="password">Mot de passe</label>
        <div class="pw">
          <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password">
          <button type="button" class="pw__toggle" data-show="Afficher" data-hide="Masquer" aria-label="Afficher le mot de passe">Afficher</button>
        </div>
        <small class="error-msg"><?= H::e($errors['password'] ?? '8 caractères minimum.') ?></small>
      </div>

      <div class="field <?= isset($errors['password2']) ? 'invalid' : '' ?>">
        <label for="password2">Confirmer le mot de passe</label>
        <input type="password" id="password2" name="password2" data-match="#password" required autocomplete="new-password">
        <small class="error-msg"><?= H::e($errors['password2'] ?? 'Les mots de passe ne correspondent pas.') ?></small>
      </div>

      <div class="field <?= isset($errors['terms']) ? 'invalid' : '' ?>">
        <label class="check"><input type="checkbox" name="terms" value="1" required> J'accepte les <a href="#"><u>conditions générales</u></a></label>
        <small class="error-msg"><?= H::e($errors['terms'] ?? 'Vous devez accepter les conditions générales.') ?></small>
      </div>

      <button type="submit" class="btn btn--block">Créer mon compte</button>
    </form>

    <p class="auth__foot">Déjà inscrit ? <a href="/connexion"><b>Se connecter</b></a></p>
  </div>
</main>
