<div class="mobile-search">
  <div class="mobile-search__top">
    <button class="mobile-search__back">
      <img src="{{ staticAsset('/images/slide-arrow.svg') }}" alt="Arrow back button icon">
    </button>
    <div class="mobile-search__form">
      <input
        class="mobile-search__input"
        autocomplete="off"
        type="text"
        maxlength="120"
        placeholder="Search"
        name="q"
        value="{{$vsValue ?? ''}}"
      >
      <button class="mobile-search__remove" type="button">
        <img src="{{ staticAsset('/images/cross-mini.svg') }}" alt="Cross button icon">
      </button>
      <button class="mobile-search__submit" type="button">
        <img src="{{ staticAsset('/images/loupe-small.svg') }}" alt="Loupe button icon">
      </button>
    </div>
  </div>
  <div class="mobile-search__container">
    <div class="mobile-search__list-container"></div>
  </div>
</div>