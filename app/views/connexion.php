
<main class="auth">
  <div class="auth__box">
    <h1>Connexion</h1>
    <p class="auth__sub">Heureux de vous revoir. Connectez-vous pour suivre vos commandes.</p>
    <form class="form" id="login-form" novalidate>
      <div class="field">
        <label for="email">Adresse e-mail</label>
        <input type="email" id="email" name="email" placeholder="vous@exemple.com" required autocomplete="email">
        <small class="error-msg">Saisissez une adresse e-mail valide.</small>
      </div>
      <div class="field">
        <label for="password">Mot de passe</label>
        <div class="pw">
          <input type="password" id="password" name="password" required minlength="6" autocomplete="current-password">
          <button type="button" class="pw__toggle" aria-label="Afficher le mot de passe">Afficher</button>
        </div>
        <small class="error-msg">Le mot de passe doit contenir au moins 6 caractères.</small>
      </div>
      <div class="form__row">
        <label class="check"><input type="checkbox"> Se souvenir de moi</label>
        <a href="#" class="link-arrow">Mot de passe oublié ?</a>
      </div>
      <button type="submit" class="btn btn--block">Se connecter</button>
    </form>
    <div class="divider"><span>ou</span></div>
    <button class="btn btn--outline btn--block" type="button">Continuer avec Google</button>
    <p class="auth__foot">Pas encore de compte ? <a href="inscription.html"><b>Créer un compte</b></a></p>
  </div>
</main>
