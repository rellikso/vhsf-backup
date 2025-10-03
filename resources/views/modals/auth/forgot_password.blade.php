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
    <h2 class="modal-component__title auth__title">Forgot your password?</h2>
    <p class="auth__paragraph auth__paragraph--grey">
      We’ll send you an e-mail with instructions.
      <br>
      Please enter the e-mail you registered with.
    </p>
    <form class="auth__form" id="forgotPassword" method="post" action="{{ route('password.email') }}">
      <input class="auth__token" type="hidden" name="_token" value="">
      <label class="auth__label">E-mail</label>
      <input class="modal-component__input modal-component__input--mb-16" type="email" name="email" id="emailForgotPassword" placeholder="E-mail" required autocomplete="off">
      <button class="regular-button regular-button--light modal-component__button modal-component__button--mt-16" type="submit">Send e-mail</button>
    </form>
  </div>
  <div class="auth__bottom">
    <p class="auth__paragraph">
      Don’t have an account?
      <button class="auth__link" id="toSignUp">Sign up</button>
    </p>
  </div>
</div>