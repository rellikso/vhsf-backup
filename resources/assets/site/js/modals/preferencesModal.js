import { isScrolledToBottom, Request } from "../../../scripts";
import { Preloader } from "../services";
import { ModalStatus } from "../services";

class PreferencesModal {
  #container = document.querySelector(".preferences--open");
  #body = document.body;
  #categoriesSet = new Set();
  #tagsSet = new Set();
  #selectedPreferences = [];
  #timeout = null;
  #categoriesDataType = "categories";
  #tagsDataType = "tags";
  #absoluteLoadingErrorPosition = true;
  #closeButtonClass = "preferences__close";
  #inputFocusClass = "preferences__search-input--focus";
  #removeFocusClass = "preferences__search-remove--focus";
  #loupeFocusClass = "preferences__search-loupe--focus";
  #startPage = 1;
  #lastPage = 1;
  #searchQuery = null;
  #scrollCategories = true;
  #isLoading = false;
  #firstLoad = true;
  #abortController = null;

  constructor() {
    this.#init();
  }

  async #getPreferences(dataType) {
    return await Request.get({
      url: "/preferences",
      params: this.#searchQuery
        ? {
            dataType,
            filter: this.#searchQuery,
            discoverScrollPage: this.#startPage,
          }
        : { dataType, discoverScrollPage: this.#startPage },
      signal: this.#abortController.signal,
    });
  }

  #createPreferenceItem(item, list, checked = false) {
    const { name, type, id } = item;
    const innerLayout = `
      <label class="preferences__item">
        <input class="preferences__checkbox" type="checkbox" name="${type}" value="${id}"${checked ? " checked>" : ">"}
        <span>${name}</span>
      </label>
    `;

    const li = document.createElement("li");
    li.innerHTML = innerLayout;

    list.append(li);
  }

  #addPreferenceItems(items, list) {
    items.forEach((item) => {
      this.#createPreferenceItem(item, list);
    });
  }

  #selectedPreferencesFilter(items, createPreferences = null) {
    if (this.#selectedPreferences.length > 0) {
      this.#selectedPreferences.forEach((selectedItem) => {
        for (let i = 0; i < items.length; i++) {
          if (
            selectedItem.id == items[i].id &&
            selectedItem.type == items[i].type
          ) {
            items.splice(i, 1);
            break;
          }
        }

        if (createPreferences) {
          const { list, checked } = createPreferences;
          this.#createPreferenceItem(selectedItem, list, checked);
        }
      });
    }
  }

  #addListLoading({ list, container, loading }) {
    list.style.overflow = "hidden";
    container.append(loading);
  }

  #addListError({ list, container, loading, error, timeout }) {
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

  #getPreferencesByScroll = async ({
    dataType,
    list,
    container,
    loading,
    error,
    setLastPage = true,
  }) => {
    this.#addListLoading({
      list,
      container,
      loading,
    });

    const { ok, data } = await this.#getPreferences(dataType);

    if (ok) {
      loading.remove();

      if (setLastPage) {
        this.#lastPage = data.last_page;
      }

      let items = data.data;

      this.#addPreferenceItems(items, list);
      this.#selectedPreferencesFilter(items);

      list.style.overflow = "auto";
    } else {
      this.#addListError({
        container,
        list,
        loading,
        error,
        timeout: true,
      });

      this.#startPage--;
    }
  };

  async #listScroll({ event, list, container, loading, error }) {
    if (isScrolledToBottom(event) && !this.#isLoading) {
      this.#startPage++;

      if (this.#scrollCategories) {
        if (this.#startPage <= this.#lastPage) {
          list.scrollTop -= 25;

          this.#getPreferencesByScroll({
            dataType: this.#categoriesDataType,
            list,
            container,
            loading,
            error,
            setLastPage: false,
          });
        } else {
          this.#scrollCategories = false;
          this.#startPage = 1;

          this.#getPreferencesByScroll({
            dataType: this.#tagsDataType,
            list,
            container,
            loading,
            error,
          });
        }
      } else {
        if (this.#startPage <= this.#lastPage) {
          list.scrollTop -= 25;

          this.#getPreferencesByScroll({
            dataType: this.#tagsDataType,
            list,
            container,
            loading,
            error,
          });
        }
      }
    }
  }

  async #getPreferencesWithoutFilter(
    list,
    container,
    loading,
    error,
    checked = false,
  ) {
    this.#scrollCategories = true;
    this.#startPage = 1;
    this.#searchQuery = null;

    list.innerHTML = "";

    container.append(loading);

    const { ok, data } = await this.#getPreferences(this.#categoriesDataType);

    if (ok) {
      loading.remove();

      if (this.#firstLoad) {
        this.#firstLoad = false;

        if (data.checked) {
          const checkedCategories = data.checked.categories;
          const checkedTags = data.checked.tags;

          checkedCategories.forEach((item) => {
            const { category_id, name, type } = item;

            this.#categoriesSet.add(category_id);
            this.#selectedPreferences.push({
              id: category_id,
              name,
              type,
            });
          });

          checkedTags.forEach((item) => {
            const { name, tag_id, type } = item;

            this.#tagsSet.add(tag_id);
            this.#selectedPreferences.push({
              id: tag_id,
              name,
              type,
            });
          });
        }
      }

      let items = data.data;

      this.#selectedPreferencesFilter(items, { list, checked });
      this.#addPreferenceItems(items, list);

      this.#lastPage = data.last_page;
      this.#isLoading = false;
    } else {
      this.#addListError({
        container,
        list,
        loading,
        error,
        timeout: false,
      });

      this.#lastPage = 1;
    }
  }

  #clickPreference(list) {
    list.addEventListener(
      "click",
      (e) => {
        const target = e.target;

        if (target && target.classList.contains("preferences__checkbox")) {
          target.removeAttribute("checked");

          const item = target.closest(".preferences__item");
          const span = item.querySelector("span");

          if (target.checked) {
            target.name === "tags"
              ? this.#tagsSet.add(+target.value)
              : this.#categoriesSet.add(+target.value);

            this.#selectedPreferences.push({
              id: target.value,
              name: span.textContent,
              type: target.name,
            });
          } else {
            target.name === "tags"
              ? this.#tagsSet.delete(+target.value)
              : this.#categoriesSet.delete(+target.value);

            this.#selectedPreferences = this.#selectedPreferences.filter(
              (preference) => preference.id != target.value,
            );
          }
        }
      },
      false,
    );
  }

  async #postPreferences(categories = [], tags = []) {
    return await Request.post({
      url: "/preferences",
      data: {
        token: document.querySelector("meta[name='csrf-token']").content,
        preferences: {
          categories: Array.from(categories),
          tags: Array.from(tags),
        },
      },
    });
  }

  #savePreferences(container) {
    const button = this.#container.querySelector(".preferences__save");

    button.addEventListener("click", async () => {
      new Preloader().regular(this.#container);

      const { ok } = await this.#postPreferences(
        this.#categoriesSet,
        this.#tagsSet,
      );

      if (ok) {
        new Preloader().remove();
        this.#body.removeAttribute("style");
        container.remove();
        this.#container.classList.remove("preferences--open");
      } else {
        new Preloader().error(this.#container);
      }
    });
  }

  #closeModal(container) {
    this.#container.addEventListener(
      "click",
      async (e) => {
        const target = e.target;

        if (
          target &&
          (target.classList.contains(this.#closeButtonClass) ||
            target.closest(`.${this.#closeButtonClass}`))
        ) {
          this.#container.classList.remove("preferences--open");
          container.remove();
          this.#body.removeAttribute("style");

          if (location.pathname !== "/account/settings") {
            await this.#postPreferences();
          } else {
            this.#abortController.abort();
          }
        }
      },
      false,
    );
  }

  #search({ event, container, list, loading, error }) {
    const searchValue = event.target.value.trim();

    clearTimeout(this.#timeout);

    this.#timeout = setTimeout(async () => {
      if (
        searchValue &&
        searchValue.length > 2 &&
        searchValue !== this.#searchQuery
      ) {
        this.#startPage = 1;
        this.#searchQuery = searchValue;

        this.#addListLoading({
          list,
          container,
          loading,
        });

        const { ok, data } = await this.#getPreferences(
          this.#categoriesDataType,
        );

        if (ok) {
          loading.remove();

          list.innerHTML = "";

          this.#scrollCategories = true;
          const items = data.data;
          this.#lastPage = data.last_page;

          this.#selectedPreferencesFilter(items, {
            list,
            checked: true,
          });
          this.#addPreferenceItems(items, list);

          list.style.overflow = "auto";

          if (this.#lastPage === 1) {
            if (!list.childElementCount) {
              this.#addListLoading({
                list,
                container,
                loading,
              });
            }

            this.#scrollCategories = false;

            const { ok, data } = await this.#getPreferences(this.#tagsDataType);

            this.#lastPage = data.last_page;

            if (ok) {
              loading.remove();

              let items = data.data;

              if (!items.length && !list.childElementCount) {
                new ModalStatus().nothingFound(
                  this.#absoluteLoadingErrorPosition,
                );
              }

              this.#selectedPreferencesFilter(items);
              this.#addPreferenceItems(items, list);

              list.style.overflow = "auto";
            } else {
              this.#addListError({
                container,
                list,
                loading,
                error,
                timeout: true,
              });
            }
          }

          list.style.overflow = "auto";
        } else {
          this.#addListError({
            container,
            list,
            loading,
            error,
            timeout: true,
          });
        }
      } else if (!searchValue) {
        this.#isLoading = true;

        this.#getPreferencesWithoutFilter(
          list,
          container,
          loading,
          error,
          true,
        );
      }
    }, 1000);
  }

  #searchStyling({ input, removeButton, loupe }) {
    input.addEventListener(
      "input",
      (e) => {
        if (e.target.value.length > 0) {
          input.classList.add(this.#inputFocusClass);
          removeButton.classList.add(this.#removeFocusClass);
          loupe.classList.add(this.#loupeFocusClass);
        } else {
          input.classList.remove(this.#inputFocusClass);
          removeButton.classList.remove(this.#removeFocusClass);
          loupe.classList.remove(this.#loupeFocusClass);
        }
      },
      false,
    );
  }

  #removeSearchQuery({
    input,
    removeButton,
    loupe,
    list,
    container,
    loading,
    error,
  }) {
    removeButton.addEventListener("click", () => {
      if (input.value.length > 0) {
        input.value = "";

        input.classList.remove(this.#inputFocusClass);
        removeButton.classList.remove(this.#removeFocusClass);
        loupe.classList.remove(this.#loupeFocusClass);

        this.#isLoading = true;

        this.#getPreferencesWithoutFilter(
          list,
          container,
          loading,
          error,
          true,
        );
      }
    });
  }

  async #getModal() {
    new Preloader().regular(this.#container);

    const { ok, data } = await Request.get({
      url: "/api/preferences-inner-layout-modal",
    });

    if (ok) {
      new Preloader().remove();

      const modal = document.createElement("div");
      modal.classList.add("modal-component__modal", "preferences__modal");
      this.#container.append(modal);
      modal.innerHTML = data;

      const input = this.#container.querySelector(".preferences__search-input");
      const removeButton = this.#container.querySelector(
        ".preferences__search-remove",
      );
      const loupe = this.#container.querySelector(".preferences__search-loupe");
      const list = this.#container.querySelector(".preferences__list");
      const middle = this.#container.querySelector(
        ".preferences__middle-wrapper",
      );
      const absoluteLoading = new ModalStatus().loading(
        this.#absoluteLoadingErrorPosition,
      );
      const absoluteError = new ModalStatus().error(
        this.#absoluteLoadingErrorPosition,
      );

      this.#getPreferencesWithoutFilter(
        list,
        middle,
        absoluteLoading,
        absoluteError,
        true,
      );

      input.addEventListener(
        "input",
        (event) =>
          this.#search({
            event,
            container: middle,
            list,
            loading: absoluteLoading,
            error: absoluteError,
          }),
        false,
      );

      list.addEventListener(
        "scroll",
        (event) =>
          this.#listScroll({
            event,
            list,
            container: middle,
            loading: absoluteLoading,
            error: absoluteError,
          }),
        false,
      );

      this.#clickPreference(list);
      this.#savePreferences(modal);
      this.#closeModal(modal);
      this.#searchStyling({ input, removeButton, loupe });
      this.#removeSearchQuery({
        input,
        removeButton,
        loupe,
        list,
        container: middle,
        loading: absoluteLoading,
        error: absoluteError,
      });
    } else {
      new Preloader().error(this.#container);
    }
  }

  #init() {
    if (this.#container) {
      this.#abortController = new AbortController();
      this.#body.style.cssText = "overflow: hidden; touch-action: none;";
      this.#getModal();
    }
  }
}

export default PreferencesModal;
