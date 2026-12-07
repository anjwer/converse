
<main class="auth">
  <div class="auth__box">
    <h1>Créer un compte</h1>
    <p class="auth__sub">Rejoignez le club et recevez -10 % sur votre première commande.</p>
    <form class="form" id="signup-form" novalidate>
      <div class="form__grid">
        <div class="field">
          <label for="prenom">Prénom</label>
          <input type="text" id="prenom" name="prenom" required autocomplete="given-name">
          <small class="error-msg">Champ requis.</small>
        </div>
        <div class="field">
          <label for="nom">Nom</label>
          <input type="text" id="nom" name="nom" required autocomplete="family-name">
          <small class="error-msg">Champ requis.</small>
        </div>
      </div>
      <div class="field">
        <label for="email">Adresse e-mail</label>
        <input type="email" id="email" name="email" required autocomplete="email">
        <small class="error-msg">Saisissez une adresse e-mail valide.</small>
      </div>
      <div class="field">
        <label for="password">Mot de passe</label>
        <div class="pw">
          <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password">
          <button type="button" class="pw__toggle" aria-label="Afficher le mot de passe">Afficher</button>
        </div>
        <small class="error-msg">8 caractères minimum.</small>
      </div>
      <div class="field">
        <label for="password2">Confirmer le mot de passe</label>
        <input type="password" id="password2" name="password2" required autocomplete="new-password">
        <small class="error-msg">Les mots de passe ne correspondent pas.</small>
      </div>
      <label class="check"><input type="checkbox" required> J'accepte les <a href="#"><u>conditions générales</u></a></label>
      <button type="submit" class="btn btn--block" style="margin-top:20px">Créer mon compte</button>
    </form>
    <p class="auth__foot">Déjà inscrit ? <a href="connexion.html"><b>Se connecter</b></a></p>
  </div>
</main>

