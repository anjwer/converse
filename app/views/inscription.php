
<main class="auth">
  <div class="auth__box">
    <h1>Create an account</h1>
    <p class="auth__sub">Join the club and get 10% off your first order.</p>
    <form class="form" id="signup-form" novalidate>
      <div class="form__grid">
        <div class="field">
          <label for="prenom">First name</label>
          <input type="text" id="prenom" name="prenom" required autocomplete="given-name">
          <small class="error-msg">This field is required.</small>
        </div>
        <div class="field">
          <label for="nom">Last name</label>
          <input type="text" id="nom" name="nom" required autocomplete="family-name">
          <small class="error-msg">This field is required.</small>
        </div>
      </div>
      <div class="field">
        <label for="email">Email address</label>
        <input type="email" id="email" name="email" required autocomplete="email">
        <small class="error-msg">Enter a valid email address.</small>
      </div>
      <div class="field">
        <label for="password">Password</label>
        <div class="pw">
          <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password">
          <button type="button" class="pw__toggle" aria-label="Show password">Show</button>
        </div>
        <small class="error-msg">Use at least 8 characters.</small>
      </div>
      <div class="field">
        <label for="password2">Confirm password</label>
        <input type="password" id="password2" name="password2" required autocomplete="new-password">
        <small class="error-msg">Passwords do not match.</small>
      </div>
      <label class="check"><input type="checkbox" required> I agree to the <a href="#"><u>terms and conditions</u></a></label>
      <button type="submit" class="btn btn--block" style="margin-top:20px">Create account</button>
    </form>
    <p class="auth__foot">Already have an account? <a href="/sign-in"><b>Sign in</b></a></p>
  </div>
</main>

