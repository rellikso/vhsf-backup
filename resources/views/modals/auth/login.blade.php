<div class="modal-component__modal modal-component__modal--narrow">
  <div class="auth__top">
    <a class="auth__logo" href="/">
      <img src="{{ staticAsset('/images/logo-new.svg') }}" alt="Midnight logo">
    </a>
    <button class="modal-component__close auth__close">
      <img src="{{ staticAsset('/images/cross-small.svg') }}" alt="Cross button icon">
    </button>
  </div>
  <div class="auth__middle">
    <h2 class="modal-component__title">Log in</h2>
    <form class="auth__form" id="login" method="post" action="/login">
      <input class="auth__token" type="hidden" name="_token" value="">
      <label class="auth__label">Username</label>
      <input class="modal-component__input modal-component__input--mb-16" type="text" name="email" id="usernameLogin" placeholder="Username" required>
      <label class="auth__label">Password</label>
      <input class="modal-component__input modal-component__input--mb-16" type="password" name="password" id="passwordLogin" placeholder="Password" required autocomplete="off">
      <input type="checkbox" name="remember" style="display: none;">
      <p class="auth__paragraph">
        <button class="auth__link" id="toForgotPassword" type="button">Forgot password?</button>
      </p>
      <button class="regular-button regular-button--light modal-component__button modal-component__button--mt-32">Log in</button>
    </form>
  </div>
  <div class="auth__bottom">
    <p class="auth__paragraph">
      Don’t have an account?
      <button class="auth__link" id="toSignUp">Sign up</button>
    </p>
  </div>
</div>