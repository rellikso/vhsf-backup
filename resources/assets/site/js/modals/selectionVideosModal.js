import {
  isScrolledToBottom,
  Request,
  searchElementBySelector,
} from "../../../scripts";
import { ModalStatus, Preloader } from "../services";

class SelectionVideosModal {
  #body = document.body;
  #selectionVideoButtonId = "selectionVideoButton";
  #mobileSelectionVideoButtonId = "mobileUserMenuSelectionVideo";
  #videoItemClass = "selection-video__item";
  #absoluteLoadingErrorPosition = true;
  #abortController = null;

  constructor() {
    this.#init();
  }

  #createUploadButton(container) {
    const button = document.createElement("button");
    button.classList.add(
      "regular-button",
      "regular-button--dark",
      "modal-component__button",
      "selection-video__upload",
    );

    const innerLayout = `
      <img src="${assets_url}/images/plus.svg" alt="Plus icon">
      Upload first video
    `;

    button.innerHTML = innerLayout;

    button.addEventListener(
      "click",
      () => {
        container.remove();
        this.#body.removeAttribute("style");

        const uploadButton = document.querySelector("#uploadButton");
        uploadButton.click();
      },
      false,
    );

    return button;
  }

  #createVideoItems(list, videoList) {
    videoList.forEach((video) => {
      const { preview, slug, title, created_at } = video;
      const innerLayout = `
        <label class="selection-video__wrapper">
          <div class="selection-video__preview">
            <img src="/storage/${preview}" alt="${title}">
            <input class="selection-video__input" type="radio" name="video_id" value="${slug}">
          </div>
          <div class="selection-video__info">
            <h3 class="selection-video__name">${title}</h3>
            <span class="selection-video__created">${created_at}</span>
          </div>
        </label>
      `;

      const li = document.createElement("li");
      li.classList.add(this.#videoItemClass);
      li.innerHTML = innerLayout;

      list.append(li);
    });
  }

  #selectVideoItem(container) {
    const linkButton = container.querySelector(".selection-video__link");

    container.addEventListener(
      "click",
      (e) => {
        const target = e.target;

        if (
          target &&
          (target.classList.contains(this.#videoItemClass) ||
            target.closest(`.${this.#videoItemClass}`))
        ) {
          const videoItem = target.closest(`.${this.#videoItemClass}`),
            input = videoItem.querySelector(".selection-video__input");

          linkButton.href = `/create-reel/video/${input.value}`;
          linkButton.classList.remove("regular-button--disabled");
        }
      },
      false,
    );
  }

  async #getVideoItems(page) {
    return await Request.get({
      url: `/library/get`,
      params: { page },
      signal: this.#abortController.signal,
    });
  }

  #listScroll(list, page, lastPage, middle, loading, error) {
    list.addEventListener("scroll", async (e) => {
      if (isScrolledToBottom(e)) {
        page++;

        if (page <= lastPage) {
          list.style.overflow = "hidden";
          middle.append(loading);

          const { ok, data } = await this.#getVideoItems(page);

          list.scrollTop -= 25;

          if (ok) {
            loading.remove();
            this.#createVideoItems(list, data.videoData.data);
            list.style.overflow = "auto";
          } else {
            page--;

            loading.remove();
            middle.append(error);

            setTimeout(() => {
              error.remove();
              list.scrollTop -= 25;
              list.style.overflow = "auto";
            }, 3000);
          }
        }
      }
    });
  }

  async #addVideos(container, list) {
    const middle = container.querySelector(".selection-video__middle-wrapper");
    const absoluteLoading = new ModalStatus().loading(
      this.#absoluteLoadingErrorPosition,
    );
    const absoluteError = new ModalStatus().error(
      this.#absoluteLoadingErrorPosition,
    );

    middle.append(absoluteLoading);

    const { ok, data } = await this.#getVideoItems(1);

    if (ok) {
      const { videoData } = data;
      absoluteLoading.remove();

      if (videoData.data.length > 0) {
        let page = 1;

        this.#createVideoItems(list, videoData.data);
        this.#selectVideoItem(container);
        this.#listScroll(
          list,
          page,
          videoData.last_page,
          middle,
          absoluteLoading,
          absoluteError,
        );
      } else {
        middle.append(this.#createUploadButton());
      }
    } else {
      absoluteLoading.remove();
      middle.append(absoluteError);
    }
  }

  #closeModal(container, list) {
    const button = container.querySelector(".selection-video__close");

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

    this.#createUploadButton(container);

    const { ok, data } = await Request.get({
      url: "/api/selection-videos-modal",
    });

    if (ok) {
      new Preloader().remove();

      container.innerHTML = data;

      const list = container.querySelector(".selection-video__list");

      this.#addVideos(container, list);
      this.#closeModal(container, list);
    } else {
      new Preloader().error(container);
    }
  }

  #init() {
    window.addEventListener(
      "click",
      async (e) => {
        const target = e.target;

        const selectionVideoButton = searchElementBySelector({
          target,
          id: this.#selectionVideoButtonId,
        });
        const mobileSelectionVideoButton = searchElementBySelector({
          target,
          id: this.#mobileSelectionVideoButtonId,
        });

        if (target && (selectionVideoButton || mobileSelectionVideoButton)) {
          const container = document.createElement("div");
          container.classList.add("selection-video", "modal-component");

          this.#abortController = new AbortController();

          this.#body.append(container);
          this.#body.style.cssText = "overflow: hidden; touch-action: none;";

          this.#getModal(container);
        }
      },
      false,
    );
  }
}

export default SelectionVideosModal;
