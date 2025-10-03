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
    <h2 class="modal-component__title">Sign up</h2>
    <form class="auth__form" id="register" method="post" action="/register">
      <input class="auth__token" type="hidden" name="_token" value="">
      <label class="auth__label">E-mail</label>
      <input class="modal-component__input modal-component__input--mb-16" type="email" name="email" id="emailSignup" placeholder="E-mail" required>
      <label class="auth__label">Display name</label>
      <input class="modal-component__input modal-component__input--mb-16" type="text" name="name" id="nameSignup" placeholder="Username" required autocomplete="off">
      <label class="auth__label">Username</label>
      <input class="modal-component__input modal-component__input--mb-16" type="text" name="username" id="usernameSignup" placeholder="Username" required autocomplete="off">
      <label class="auth__label">Password</label>
      <input class="modal-component__input modal-component__input--mb-16" type="password" name="password" id="passwordSignup" placeholder="Password" required autocomplete="off" minlength="8">
      <label class="auth__label">Confirm password</label>
      <input class="modal-component__input modal-component__input--mb-16" type="password" name="password_confirmation" id="confirmPasswordSignup" placeholder="Repeat password" required autocomplete="off">
      <button class="regular-button regular-button--light modal-component__button modal-component__button--mt-16 modal-component__button--mb-16" type="submit">Sign up</button>
    </form>
    <p class="auth__paragraph">
      By signing up you’re agree to our
      <a class="auth__link" href="/terms-and-conditions">Terms & Conditions</a>
    </p>
  </div>
  <div class="auth__bottom">
    <p class="auth__paragraph">
      Already have an account?
      <button class="auth__link" id="toLogin">Log in</button>
    </p>
  </div>
</div>