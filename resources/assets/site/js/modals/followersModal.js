import { isScrolledToBottom, Request } from "../../../scripts/";
import { ModalStatus, Preloader } from "../services";

class FollowersModal {
  #body = document.body;
  #absoluteLoadingErrorPosition = true;
  #abortController = null;

  constructor() {
    this.#init();
  }

  #createFollows(array, list) {
    array.forEach((item) => {
      const { avatar, role_name, name, slug } = item;
      const isCreator =
        role_name !== "user" && role_name !== "external_creator";
      const isVerified = `${isCreator ? "" : "un"}verified`;
      const innerLayout = `
        <a class="follow__target" href="/author/${slug}">
          <div class="follow__avatar">
            <img src="/storage/${avatar}" alt="${name} avatar">
          </div>
          <div class="follow__name">
            <img src="${assets_url}/images/${isVerified}.svg" alt="${isVerified} icon">
            <span>${name}</span>
          </div>
        </a>
      `;

      const li = document.createElement("li");
      li.innerHTML = innerLayout;

      list.append(li);
    });
  }

  async #getFollowers(page) {
    const authorId = document
      .querySelector(".author-page__follow")
      .getAttribute("data-author-id");

    return await Request.get({
      url: `/author/followers`,
      params: {
        id: authorId,
        page,
      },
      signal: this.#abortController.signal,
    });
  }

  #listScroll(list, page, lastPage, bottom, loading, error) {
    list.addEventListener("scroll", async (e) => {
      if (isScrolledToBottom(e)) {
        page++;

        if (page <= lastPage) {
          list.style.overflow = "hidden";
          bottom.append(loading);

          const { ok, data } = await this.#getFollowers(page);

          list.scrollTop -= 25;

          if (ok) {
            loading.remove();
            this.#createFollows(data.data, list);
            list.removeAttribute("style");
          } else {
            page--;

            loading.remove();
            bottom.append(error);

            setTimeout(() => {
              error.remove();
              list.scrollTop -= 25;
              list.removeAttribute("style");
            }, 3000);
          }
        }
      }
    });
  }

  async #addFollowers(container, list) {
    const bottom = container.querySelector(".follow__bottom-wrapper");
    const absoluteLoading = new ModalStatus().loading(
      this.#absoluteLoadingErrorPosition,
    );
    const absoluteError = new ModalStatus().error(
      this.#absoluteLoadingErrorPosition,
    );
    let page = 1;

    bottom.append(absoluteLoading);

    const { ok, data } = await this.#getFollowers(page);

    if (ok) {
      absoluteLoading.remove();

      this.#createFollows(data.data, list);
      this.#listScroll(
        list,
        page,
        data.last_page,
        bottom,
        absoluteLoading,
        absoluteError,
      );
    } else {
      absoluteLoading.remove();
      bottom.append(absoluteError);
    }
  }

  #closeModal(container) {
    const button = container.querySelector(".follow__close");

    button.addEventListener(
      "click",
      () => {
        this.#abortController.abort();
        container.remove();
        this.#body.removeAttribute("style");
      },
      false,
    );
  }

  async #getModal(container) {
    new Preloader().regular(container);

    const { ok, data } = await Request.get({ url: "/api/follow-modal" });

    if (ok) {
      new Preloader().remove();

      container.innerHTML = data;

      const list = container.querySelector(".follow__list");

      this.#addFollowers(container, list);
      this.#closeModal(container, list);
    } else {
      new Preloader().error(container);
    }
  }

  #init() {
    const container = document.createElement("div");
    container.classList.add("follow", "modal-component");

    this.#body.append(container);
    this.#body.style.cssText = "overflow: hidden; touch-action: none;";

    this.#abortController = new AbortController();

    this.#getModal(container);
  }
}

export default FollowersModal;
