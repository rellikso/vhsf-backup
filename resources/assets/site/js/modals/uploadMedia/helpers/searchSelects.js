import { isScrolledToBottom, Request } from "../../../../../scripts";
import { ModalStatus } from "../../../services";
import { DisenableMediaPublish } from "./disenableMediaPublish";

export class SearchSelects {
  #categoriesTimeout = null;
  #tagsTimeout = null;
  #pornstarsTimeout = null;
  #inputTimeoutTime = 1000;
  #searchClass = ".upload-media-form__search";
  #searchSelectClass = "upload-media-form__search-select";
  #searchSelectedClass = "upload-media-form__search-selected";
  #searchSelectFocusClass = "upload-media-form__search-select--focus";
  #searchArrowClass = "upload-media-form__search-arrow";
  #searchArrowOpenClass = "upload-media-form__search-arrow--open";
  #searchInputClass = "upload-media-form__search-input";
  #resultsClass = "upload-media-form__search-results";
  #resultsOpenClass = "upload-media-form__search-results--open";
  #resultsListClass = "upload-media-form__search-results-list";
  #removeButtonClass = "upload-media-form__search-remove";
  #itemClass = "upload-media-form__item";
  #categoriesTypeName = "categories";
  #tagsTypeName = "tags";
  #pornstarsTypeName = "pornstars";
  #absoluteLoadingErrorPosition = true;
  #startPage = 1;
  #searchQuery = null;
  #abortController = null;
  #searchInputsForItems = [
    {
      type: this.#categoriesTypeName,
      limit: 3,
    },
    {
      type: this.#tagsTypeName,
      limit: Infinity,
    },
    {
      type: this.#pornstarsTypeName,
      limit: Infinity,
    },
  ];

  constructor() {
    this.#init();
  }

  #getSearchResults({ type, searchType = null }) {
    const search = {};
    if (searchType && this.#searchQuery) {
      search[searchType] = this.#searchQuery;
    }

    return Request.get({
      url: `/api/${type}/list`,
      params: {
        page: this.#startPage,
        ...search,
      },
      signal: this.#abortController.signal,
    });
  }

  #addResultsError({ container, loading, error, list = null, timeout = null }) {
    loading.remove();
    container.append(error);

    if (timeout) {
      setTimeout(() => {
        error.remove();
        list.scrollTop -= 25;
        list.style.overflow = "auto";
      }, 3000);
    }
  }

  #closeAllSelects() {
    const results = document.querySelectorAll(`.${this.#resultsClass}`);
    results.forEach((result) => {
      result.classList.remove(this.#resultsOpenClass);
      result.querySelector(`.${this.#resultsClass}--wrapper`).innerHtml = "";
    });

    const arrows = document.querySelectorAll(`.${this.#searchArrowClass}`);
    arrows.forEach((arrow) => {
      arrow.classList.remove(this.#searchArrowOpenClass);
    });

    const selects = document.querySelectorAll(`.${this.#searchSelectClass}`);
    selects.forEach((select) => {
      select.classList.remove(this.#searchSelectFocusClass);
    });
  }

  #searchInit(container, type) {
    const searchContainer = container.closest(this.#searchClass);
    const absoluteLoading = new ModalStatus().loading(
      this.#absoluteLoadingErrorPosition,
    );
    const absoluteError = new ModalStatus().error(
      this.#absoluteLoadingErrorPosition,
    );
    const absoluteNothingFound = new ModalStatus().nothingFound(
      this.#absoluteLoadingErrorPosition,
    );

    const select = searchContainer.querySelector(`.${this.#searchSelectClass}`);
    select.classList.add(this.#searchSelectFocusClass);

    const input = select.querySelector(`.${this.#searchInputClass}`);

    const list = document.createElement("ul");
    list.classList.add(
      this.#resultsListClass,
      `${this.#resultsListClass}--${type}`,
      "overscroll-container",
    );

    const results = searchContainer.querySelector(`.${this.#resultsClass}`);
    results.classList.add(this.#resultsOpenClass);

    const arrowIcon = searchContainer.querySelector(
      `.${this.#searchArrowClass}`,
    );
    arrowIcon.classList.add(`${this.#searchArrowOpenClass}`);

    const wrapper = results.querySelector("div");

    this.#abortController = new AbortController();
    this.#startPage = 1;
    this.#searchQuery = input.value;

    return {
      absoluteLoading,
      absoluteError,
      absoluteNothingFound,
      select,
      list,
      wrapper,
    };
  }

  #filter({ array, select, fieldName, list, type }) {
    const createSelectItem = ({ checked, name, type }) => {
      return `
        <li class="${this.#itemClass} ${this.#itemClass}--${type}">
          <input type="checkbox"${checked ? " checked" : ""} disabled>
          <span>${name}</span>
          <div></div>
        </li>
      `;
    };

    array.forEach((item) => {
      let inputChecked = false;

      const selectedItems = select.querySelectorAll(
        `.${this.#searchSelectedClass}`,
      );
      selectedItems.forEach((selectedItem) => {
        if (
          selectedItem.querySelector("input").value.toLowerCase() ===
          item[fieldName].toLowerCase()
        ) {
          inputChecked = true;
        }
      });

      list.innerHTML += createSelectItem({
        checked: inputChecked,
        name: item[fieldName],
        type,
      });
    });
  }

  async #getFirstPageResults({
    container,
    select,
    fieldName,
    list,
    searchType,
    type,
    loading,
    error,
    nothingFound,
  }) {
    container.innerHTML = "";
    container.append(loading);

    const { ok, data } = await this.#getSearchResults({
      type,
      searchType,
    });

    if (ok) {
      loading.remove();

      if (data.data.length > 0) {
        container.append(list);

        this.#filter({
          array: data.data,
          select,
          fieldName,
          list,
          type,
        });

        list.addEventListener(
          "scroll",
          async (e) => {
            if (isScrolledToBottom(e)) {
              this.#startPage++;

              if (this.#startPage <= data.last_page) {
                list.style.overflow = "hidden";
                container.append(loading);

                const { ok, data } = await this.#getSearchResults({
                  type,
                  searchType,
                });

                if (ok) {
                  loading.remove();
                  list.scrollTop -= 25;

                  this.#filter({
                    array: data.data,
                    select,
                    fieldName,
                    list,
                    type,
                  });

                  list.style.overflow = "auto";
                } else {
                  this.#addResultsError({
                    container,
                    loading,
                    error,
                    list,
                    timeout: true,
                  });
                }
              }
            }
          },
          false,
        );
      } else {
        container.prepend(nothingFound);
      }
    } else {
      this.#addResultsError({
        container,
        loading,
        error,
      });
    }
  }

  async #inputSearch({ searchField, fieldName, searchType, type }) {
    const {
      absoluteLoading,
      absoluteError,
      absoluteNothingFound,
      select,
      list,
      wrapper,
    } = this.#searchInit(searchField, type);

    if (this.#searchQuery && this.#searchQuery.length > 2) {
      this.#getFirstPageResults({
        container: wrapper,
        select,
        fieldName,
        list,
        searchType,
        type,
        loading: absoluteLoading,
        error: absoluteError,
        nothingFound: absoluteNothingFound,
      });
    }

    if (!this.#searchQuery) {
      this.#startPage = 1;
      this.#getFirstPageResults({
        container: wrapper,
        select,
        fieldName,
        list,
        searchType,
        type,
        loading: absoluteLoading,
        error: absoluteError,
        nothingFound: absoluteNothingFound,
      });
    }
  }

  #inputSearchAction = (e) => {
    const key = e.key;

    if (key !== "Tab" && key !== "Enter") {
      const target = e.target;

      if (
        target &&
        target.classList.contains(
          `${this.#searchInputClass}--${this.#categoriesTypeName}`,
        )
      ) {
        clearTimeout(this.#categoriesTimeout);

        this.#categoriesTimeout = setTimeout(() => {
          this.#inputSearch({
            searchField: target,
            type: this.#categoriesTypeName,
            fieldName: "category_name",
            searchType: "category",
          });
        }, this.#inputTimeoutTime);
      }

      if (
        target &&
        target.classList.contains(
          `${this.#searchInputClass}--${this.#tagsTypeName}`,
        )
      ) {
        clearTimeout(this.#tagsTimeout);

        this.#tagsTimeout = setTimeout(() => {
          this.#inputSearch({
            searchField: target,
            type: this.#tagsTypeName,
            fieldName: "tag",
            searchType: "tag",
          });
        }, this.#inputTimeoutTime);
      }

      if (
        target &&
        target.classList.contains(
          `${this.#searchInputClass}--${this.#pornstarsTypeName}`,
        )
      ) {
        clearTimeout(this.#pornstarsTimeout);

        this.#pornstarsTimeout = setTimeout(() => {
          this.#inputSearch({
            searchField: target,
            type: this.#pornstarsTypeName,
            fieldName: "name",
            searchType: "pornstar",
          });
        }, this.#inputTimeoutTime);
      }
    }
  };

  async #openSearch({ searchField, fieldName, searchType, type }) {
    const {
      absoluteLoading,
      absoluteError,
      absoluteNothingFound,
      select,
      list,
      wrapper,
    } = this.#searchInit(searchField, type);

    this.#getFirstPageResults({
      container: wrapper,
      select,
      fieldName,
      list,
      searchType,
      type,
      loading: absoluteLoading,
      error: absoluteError,
      nothingFound: absoluteNothingFound,
    });
  }

  #openSearchAction = (e) => {
    const target = e.target;

    const searchInputs = [
      {
        searchType: "category",
        fieldName: "category_name",
        type: this.#categoriesTypeName,
      },
      {
        searchType: "tag",
        fieldName: "tag",
        type: this.#tagsTypeName,
      },
      {
        searchType: "pornstar",
        fieldName: "name",
        type: this.#pornstarsTypeName,
      },
    ];

    searchInputs.forEach((input) => {
      const { fieldName, searchType, type } = input;

      if (
        target &&
        target.classList.contains(`${this.#searchInputClass}--${type}`)
      ) {
        const isSearchResults = target
          .closest(this.#searchClass)
          .querySelector(`.${this.#resultsOpenClass}`);

        if (!isSearchResults) {
          this.#closeAllSelects();
          this.#openSearch({
            searchType,
            fieldName,
            searchField: target,
            type,
          });
        }
      }
    });
  };

  #closeSearch = (e) => {
    const target = e.target;

    if (target && !target.closest(this.#searchClass)) {
      this.#closeAllSelects();

      const searchInputs = document.querySelectorAll(
        `.${this.#searchInputClass}`,
      );
      searchInputs.forEach((input) => input.blur());
    }
  };

  #createSelectedItem(name, type) {
    const layout = `
      <p>${name}</p>
      <input type="hidden" name="${type}[]" value="${name}" form="uploadForm">
      <button class="${this.#removeButtonClass}" type="button">
        <img src="${assets_url}/images/cross-mini.svg" alt="Cross button icon">
      </button>
    `;

    const div = document.createElement("div");
    div.classList.add(
      this.#searchSelectedClass,
      `${this.#searchSelectedClass}--${type}`,
    );
    div.innerHTML = layout;

    return div;
  }

  #addNewItemByPressEnter = ({ event, name, type }) => {
    if (event.key === "Enter") {
      const searchContainer = event.target.closest(this.#searchClass);
      const select = searchContainer.querySelector(
        `.${this.#searchSelectClass}`,
      );
      const results = searchContainer
        .querySelector(`.${this.#resultsClass}`)
        .querySelectorAll("li");

      if (name.length > 2) {
        let flag = true;

        const addedItems = select.querySelectorAll(
          `.${this.#searchSelectedClass}`,
        );
        addedItems.forEach((item) => {
          if (
            item.querySelector("input").value.toLowerCase() ===
            name.toLowerCase()
          ) {
            flag = false;
          }
        });

        results.forEach((item) => {
          if (
            item.querySelector("span").textContent.toLowerCase() ===
            name.toLowerCase()
          ) {
            item.querySelector("input").checked = true;
          }
        });

        if (flag) {
          select.prepend(this.#createSelectedItem(name, type));
          new DisenableMediaPublish();
        }
      }
    }
  };

  #addNewItemByPressEnterAction = (event) => {
    const target = event.target;

    this.#searchInputsForItems.forEach((input) => {
      const { type, limit } = input;
      const selectedItemsByType = document.querySelectorAll(
        `.${this.#searchSelectedClass}--${type}`,
      );

      if (
        target &&
        target.classList.contains(`${this.#searchInputClass}--${type}`) &&
        selectedItemsByType.length < limit
      ) {
        this.#addNewItemByPressEnter({
          event,
          name: target.value,
          type,
        });
      }
    });
  };

  #addFoundItemByClick = ({ target, name, type, limit }) => {
    const searchContainer = target.closest(this.#searchClass);
    const selected = target.closest("li");
    const select = searchContainer.querySelector(`.${this.#searchSelectClass}`);
    const selectedItems = select.querySelectorAll(
      `.${this.#searchSelectedClass}`,
    );

    let flag = true;

    selectedItems.forEach((item) => {
      if (
        item.querySelector("input").value.toLowerCase() === name.toLowerCase()
      ) {
        flag = false;
      }
    });

    const checkbox = selected.querySelector("input");

    if (flag && limit) {
      checkbox.checked = true;
      select.prepend(this.#createSelectedItem(name, type));
      new DisenableMediaPublish();
    } else {
      selectedItems.forEach((item) => {
        if (
          item.querySelector("input").value.toLowerCase() === name.toLowerCase()
        ) {
          item.remove();
          checkbox.checked = false;
        }
      });
    }
  };

  #addFoundItemByClickAction = (e) => {
    const target = e.target;

    this.#searchInputsForItems.forEach((input) => {
      const { type, limit } = input;
      const selectedItemsByType = document.querySelectorAll(
        `.${this.#searchSelectedClass}--${type}`,
      );

      if (
        target &&
        (target.classList.contains(`${this.#itemClass}--${type}`) ||
          target.closest(`.${this.#itemClass}--${type}`))
      ) {
        this.#addFoundItemByClick({
          target,
          name: target.closest("li").querySelector("span").textContent,
          type,
          limit: selectedItemsByType.length < limit,
        });
      }
    });
  };

  #removeSelectedItem = (e) => {
    const target = e.target;

    if (
      target &&
      (target.classList.contains(this.#removeButtonClass) ||
        target.closest(`.${this.#removeButtonClass}`))
    ) {
      const searchContainer = target.closest(this.#searchClass);
      const resultsList = searchContainer.querySelector(
        `.${this.#resultsListClass}`,
      );
      const selectedItem = target.closest(`.${this.#searchSelectedClass}`);
      const resultItems = resultsList.querySelectorAll("li");

      resultItems.forEach((item) => {
        if (
          item.querySelector("span").textContent.toLowerCase() ===
          selectedItem.querySelector("p").textContent.toLowerCase()
        ) {
          item.querySelector("input").checked = false;
        }
      });

      selectedItem.remove();

      new DisenableMediaPublish();
    }
  };

  #init() {
    const searchInputs = document.querySelectorAll(
      `.${this.#searchInputClass}`,
    );

    window.addEventListener("keyup", this.#inputSearchAction, false);
    searchInputs.forEach((input) =>
      input.addEventListener("focus", this.#openSearchAction, false),
    );
    window.addEventListener("click", this.#closeSearch, false);
    window.addEventListener(
      "keydown",
      this.#addNewItemByPressEnterAction,
      false,
    );
    window.addEventListener("click", this.#addFoundItemByClickAction, false);
    window.addEventListener("click", this.#removeSelectedItem, false);
  }

  removeActions() {
    const searchInputs = document.querySelectorAll(
      `.${this.#searchInputClass}`,
    );

    window.removeEventListener("keyup", this.#inputSearchAction, false);
    searchInputs.forEach((input) =>
      input.removeEventListener("focus", this.#openSearchAction, false),
    );
    window.removeEventListener("click", this.#closeSearch, false);
    window.removeEventListener(
      "keydown",
      this.#addNewItemByPressEnterAction,
      false,
    );
    window.removeEventListener("click", this.#addFoundItemByClickAction, false);
    window.removeEventListener("click", this.#removeSelectedItem, false);
  }
}
