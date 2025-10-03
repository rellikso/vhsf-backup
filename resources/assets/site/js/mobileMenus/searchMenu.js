import { ModalStatus, Search } from "../services";

class SearchMenu {
  #body = document.body;
  #menu = document.querySelector(".mobile-search");
  #removeFocusClass = "mobile-search__remove--focus";
  #submitFocusClass = "mobile-search__submit--focus";
  #absoluteLoadingErrorPosition = true;
  #timeout = null;

  constructor() {
    this.#init();
  }

  #addFocus(removeButton, submitButton) {
    removeButton.classList.add(this.#removeFocusClass);
    submitButton.classList.add(this.#submitFocusClass);
  }

  #removeFocus(removeButton, submitButton) {
    removeButton.classList.remove(this.#removeFocusClass);
    submitButton.classList.remove(this.#submitFocusClass);
  }

  #removeStyleAttributes() {
    this.#menu.removeAttribute("style");
    this.#body.removeAttribute("style");
  }

  #openMenu({ searchInput, resultsContainer, loading, error }) {
    const openSearchTop = document.querySelector(".top-mobile-menu__search");

    openSearchTop.addEventListener(
      "click",
      () => {
        const params =
          searchInput.value.length > 0
            ? {
                params: {
                  q: searchInput.value,
                },
              }
            : {};

        new Search().getSuggestions({
          params,
          resultsContainer,
          loading,
          error,
        });

        this.#menu.style.left = 0;
        this.#body.style.cssText = "overflow: hidden; touch-action: none;";
      },
      false,
    );
  }

  #closeMenu({ searchInput, resultsContainer, removeButton, submitButton }) {
    const back = document.querySelector(".mobile-search__back");

    back.addEventListener("click", () => {
      this.#removeStyleAttributes();
      this.#removeFocus(removeButton, submitButton);
      resultsContainer.innerHTML = "";
      searchInput.value = "";
    });
  }

  #search({ searchInput, removeButton, submitButton }) {
    searchInput.addEventListener(
      "input",
      () => {
        if (searchInput.value.length > 0) {
          this.#addFocus(removeButton, submitButton);
        } else {
          this.#removeFocus(removeButton, submitButton);
        }
      },
      false,
    );
  }

  #removeSearchRequest({
    removeButton,
    submitButton,
    searchInput,
    resultsContainer,
    loading,
    error,
  }) {
    removeButton.addEventListener("click", () => {
      if (searchInput.value.length > 0) {
        searchInput.value = "";
        resultsContainer.innerHTML = "";

        new Search().getSuggestions({
          resultsContainer,
          loading,
          error,
        });
        this.#removeFocus(removeButton, submitButton);
      }
    });
  }

  #resize() {
    window.addEventListener("resize", () => {
      if (window.innerWidth > 1024 && this.#menu.getAttribute("style")) {
        this.#removeStyleAttributes();
      }
    });
  }

  #init() {
    if (this.#menu) {
      const searchInput = document.querySelector(".mobile-search__input");
      const resultsContainer = document.querySelector(
        ".mobile-search__list-container",
      );
      const removeButton = document.querySelector(".mobile-search__remove");
      const submitButton = document.querySelector(".mobile-search__submit");
      const absoluteLoading = new ModalStatus().loading(
        this.#absoluteLoadingErrorPosition,
      );
      const absoluteError = new ModalStatus().error(
        this.#absoluteLoadingErrorPosition,
      );

      this.#openMenu({
        searchInput,
        resultsContainer,
        loading: absoluteLoading,
        error: absoluteError,
      });
      this.#closeMenu({
        searchInput,
        resultsContainer,
        removeButton,
        submitButton,
      });
      new Search().searchAction({
        searchInput,
        counter: this.#timeout,
        resultsContainer,
        loading: absoluteLoading,
        error: absoluteError,
      });
      this.#search({ searchInput, removeButton, submitButton });
      this.#removeSearchRequest({
        removeButton,
        submitButton,
        searchInput,
        resultsContainer,
        loading: absoluteLoading,
        error: absoluteError,
      });
      this.#resize();
      new Search().searchControl(
        ".mobile-search__form",
        ".mobile-search__submit",
      );
    }
  }
}

export default SearchMenu;
