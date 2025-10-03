import { Request } from "../../../scripts";
import { ModalStatus, Search } from "../services";

export class MainSearch {
  #headerResultsClass = "header__results";
  #headerResultsOpenClass = `${this.#headerResultsClass}--open`;
  #searchRemoveClass = "header__search-remove";
  #headerSearchRemoveFocusClass = `${this.#searchRemoveClass}--focus`;
  #absoluteLoadingErrorPosition = true;
  #isFirstOpen = true;
  #timeout = null;
  #abortController = null;

  constructor() {
    this.#init();
  }

  async #getSuggestions(params = null) {
    return Request.get({
      url: "/videos/searchsuggestions",
      params,
      signal: this.#abortController.signal,
    });
  }

  #focusSearch({ searchInput, searchesField, resultsField, loading, error }) {
    searchInput.addEventListener(
      "focus",
      async (e) => {
        if (searchesField) {
          this.#abortController = new AbortController();

          if (this.#isFirstOpen) {
            if (error) {
              error.remove();
            }

            resultsField.innerHTML = "";
            searchesField.classList.add(this.#headerResultsOpenClass);
            resultsField.append(loading);

            const { ok, data } = await this.#getSuggestions(
              e.target.value.length > 0
                ? {
                    q: e.target.value,
                  }
                : {},
            );

            if (ok) {
              resultsField.innerHTML = data;
              this.#isFirstOpen = false;
              loading.remove();
            } else {
              loading.remove();
              resultsField.append(error);
            }
          } else {
            searchesField.classList.add(this.#headerResultsOpenClass);
          }
        }
      },
      false,
    );
  }

  #inputRequest(searchInput, removeSearchButton) {
    searchInput.addEventListener(
      "input",
      (e) => {
        if (e.target.value.length > 0) {
          removeSearchButton.classList.add(this.#headerSearchRemoveFocusClass);
        } else {
          removeSearchButton.classList.remove(
            this.#headerSearchRemoveFocusClass,
          );
        }
      },
      false,
    );
  }

  #clearSearch({ removeButton, searchInput, resultsField, loading, error }) {
    removeButton.addEventListener("click", async () => {
      if (searchInput.value.length > 0) {
        searchInput.value = "";
        resultsField.innerHTML = "";

        if (error) {
          error.remove();
        }

        resultsField.append(loading);

        const { ok, data } = await this.#getSuggestions();

        if (ok) {
          resultsField.innerHTML = data;
          loading.remove();
        } else {
          loading.remove();
          resultsField.append(error);
        }

        removeButton.classList.remove(this.#headerSearchRemoveFocusClass);
      }
    });
  }

  #closeSearchResultsContainer({ searchInput, popularSearchesField, error }) {
    window.addEventListener(
      "click",
      (e) => {
        const target = e.target;

        const searchResultsCondition =
          !target.classList.contains(this.#headerResultsClass) &&
          !target.closest(`.${this.#headerResultsClass}`);
        const removeButtonCondition =
          !target.classList.contains(this.#searchRemoveClass) &&
          !target.closest(`.${this.#searchRemoveClass}`);

        if (
          target &&
          target !== searchInput &&
          searchResultsCondition &&
          removeButtonCondition &&
          popularSearchesField.classList.contains(this.#headerResultsOpenClass)
        ) {
          popularSearchesField.classList.remove(this.#headerResultsOpenClass);
          this.#abortController.abort();
          this.#isFirstOpen = true;
        }
      },
      false,
    );
  }

  #init() {
    const searchInput = document.querySelector(".header__search-input");
    const popularSearchesField = document.querySelector(
      `.${this.#headerResultsClass}`,
    );
    const popularSearchesResultsContainer = document.querySelector(
      "#searchResultSuggestions",
    );
    const removeSearchButton = document.querySelector(
      `.${this.#searchRemoveClass}`,
    );
    const absoluteLoading = new ModalStatus().loading(
      this.#absoluteLoadingErrorPosition,
    );
    const absoluteError = new ModalStatus().error(
      this.#absoluteLoadingErrorPosition,
    );

    if (searchInput) {
      new Search().searchAction({
        searchInput,
        counter: this.#timeout,
        resultsContainer: popularSearchesResultsContainer,
        loading: absoluteLoading,
        error: absoluteError,
      });

      this.#focusSearch({
        searchInput,
        searchesField: popularSearchesField,
        resultsField: popularSearchesResultsContainer,
        loading: absoluteLoading,
        error: absoluteError,
      });
      this.#inputRequest(searchInput, removeSearchButton);
    }

    if (removeSearchButton) {
      this.#clearSearch({
        removeButton: removeSearchButton,
        searchInput,
        resultsField: popularSearchesResultsContainer,
        loading: absoluteLoading,
        error: absoluteError,
      });
    }

    this.#closeSearchResultsContainer({
      searchInput,
      popularSearchesField,
      error: absoluteError,
    });

    new Search().searchControl(
      ".header__search-wrapper",
      ".header__search-submit",
    );
  }
}
