<a class="preferences__logo" href="/">
  <img src="{{ staticAsset('/images/logo-new.svg') }}" alt="Midnight logo">
</a>
<button class="modal-component__close preferences__cross preferences__close">
  <img src="{{ staticAsset('/images/cross-small.svg') }}" alt="Cross button icon">
</button>
<div class="preferences__top">
  <h2 class="modal-component__title">Choose your interests</h2>
  <p class="preferences__text">Select your interests to get better video recommendations.</p>
</div>
<div class="preferences__search">
  <input class="preferences__search-input" type="text" placeholder="Search for interests">
  <img class="preferences__search-loupe" src="{{ staticAsset('/images/loupe-small.svg') }}" alt="Loupe icon">
  <button class="preferences__search-remove" type="button">
    <img src="{{ staticAsset('/images/cross-mini.svg') }}" alt="Remove search query icon">
  </button>
</div>
<div class="preferences__middle">
  <div class="preferences__middle-wrapper">
    <ul class="preferences__list overscroll-container"></ul>
  </div>
</div>
<div class="preferences__bottom">
  <button class="regular-button regular-button--dark preferences__close modal-component__button" type="button">Continue without saving</button>
  <button class="regular-button regular-button--light preferences__save modal-component__button" type="button">Save preferences</button>
</div>