
<main class="auth">
  <div class="auth__box">
    <h1>Sign in</h1>
    <p class="auth__sub">Welcome back. Sign in to track your orders.</p>
    <form class="form" id="login-form" novalidate>
      <div class="field">
        <label for="email">Email address</label>
        <input type="email" id="email" name="email" placeholder="you@example.com" required autocomplete="email">
        <small class="error-msg">Enter a valid email address.</small>
      </div>
      <div class="field">
        <label for="password">Password</label>
        <div class="pw">
          <input type="password" id="password" name="password" required minlength="6" autocomplete="current-password">
          <button type="button" class="pw__toggle" aria-label="Show password">Show</button>
        </div>
        <small class="error-msg">Password must be at least 6 characters.</small>
      </div>
      <div class="form__row">
        <label class="check"><input type="checkbox"> Remember me</label>
        <a href="#" class="link-arrow">Forgot password?</a>
      </div>
      <button type="submit" class="btn btn--block">Sign in</button>
    </form>
    <div class="divider"><span>or</span></div>
    <button class="btn btn--outline btn--block" type="button">Continue with Google</button>
    <p class="auth__foot">New to Konversa? <a href="/sign-up"><b>Create an account</b></a></p>
  </div>
</main>
