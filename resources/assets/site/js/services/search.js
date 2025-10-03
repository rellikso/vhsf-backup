import { Request } from "../../../scripts";

export class Search {
  #timeout = null;

  #sendSearchRequest(input) {
    const searchValue = input.value;

    if (searchValue.length > 0) {
      const searchQuery = encodeURIComponent(
        encodeURIComponent(searchValue.trim()),
      );

      location.href = `/search/${searchQuery}`;
    }
  }

  async getSuggestions({ resultsContainer, loading, error, params = {} }) {
    clearTimeout(this.#timeout);

    if (error) {
      error.remove();
    }

    resultsContainer.append(loading);

    let { ok, data } = await Request.get({
      url: "/videos/searchsuggestions",
      params,
    });

    if (ok) {
      resultsContainer.innerHTML = data;
      loading.remove();
    } else {
      loading.remove();
      resultsContainer.append(error);

      this.#timeout = setTimeout(() => error.remove(), 3000);
    }
  }

  searchControl(input, button) {
    const searchWrapper = document.querySelector(input);

    if (searchWrapper) {
      const searchButton = searchWrapper.querySelector(button);
      const searchField = searchWrapper.querySelector("input");

      searchButton.addEventListener(
        "click",
        () => {
          this.#sendSearchRequest(searchField);
        },
        false,
      );

      searchField.addEventListener(
        "keydown",
        (e) => {
          e.key === "Enter" ? this.#sendSearchRequest(searchField) : null;
        },
        false,
      );
    }
  }

  searchAction({ searchInput, counter, resultsContainer, loading, error }) {
    searchInput.addEventListener("keyup", (e) => {
      if (e.key !== "Tab" && e.key !== "Enter") {
        const value = searchInput.value;

        clearTimeout(counter);

        counter = setTimeout(async () => {
          const params =
            value && value.length >= 3
              ? {
                  q: value,
                }
              : {};

          this.getSuggestions({
            params,
            resultsContainer,
            loading,
            error,
          });
        }, 1000);
      }
    });
  }
}
