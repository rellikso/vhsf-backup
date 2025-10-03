import { Request, searchElementBySelector } from "../../../scripts";
import { Preloader } from "../services";

class BecomeCreatorModal {
  #body = document.body;
  #selectionVideoButtonId = "headerSelectionBecomeCreator";
  #uploadVideoButtonId = "headerUploadBecomeCreator";

  constructor() {
    this.#init();
  }

  #closeModal() {
    const container = document.querySelector(".become-creator-modal");
    const closeButton = container.querySelector(".become-creator-modal__close");

    closeButton.addEventListener(
      "click",
      () => {
        container.remove();
        this.#body.removeAttribute("style");
      },
      false,
    );
  }

  async #getModal(container) {
    new Preloader().regular(container);

    let { ok, data } = await Request.get({ url: "/api/become-creator-modal" });

    if (ok) {
      new Preloader().remove();

      container.innerHTML = data;

      const becomeButton = container.querySelector(
        ".become-creator-modal__button",
      );
      becomeButton.focus();

      this.#closeModal();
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
        const uploadVideoButton = searchElementBySelector({
          target,
          id: this.#uploadVideoButtonId,
        });

        if (target && (selectionVideoButton || uploadVideoButton)) {
          const container = document.createElement("div");
          container.classList.add("become-creator-modal", "modal-component");

          this.#body.append(container);
          this.#body.style.cssText = "overflow: hidden; touch-action: none;";

          this.#getModal(container);
        }
      },
      false,
    );
  }
}

export default BecomeCreatorModal;
