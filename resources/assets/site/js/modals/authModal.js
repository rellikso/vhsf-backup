import { Request, searchElementBySelector } from "../../../scripts";
import { Preloader } from "../services";

class AuthModal {
  #body = document.body;
  #desktopLoginButtonClass = "mainLoginButton";
  #mobileLoginButtonClass = "mobileUnauthorized";
  #uploadLoginButtonClass = "uploadButtonWithoutLogin";

  constructor() {
    this.#init();
  }

  #closeModal = () => {
    this.#body.removeAttribute("style");
    document.querySelector(".auth").remove();
  };

  async #getModal(url, container) {
    let { ok, data } = await Request.get({ url });

    if (ok) {
      new Preloader().remove();

      if (container.getAttribute("style")) {
        container.removeAttribute("style");
      }

      container.innerHTML = data;

      const csrfToken = document.querySelector(
        'meta[name="csrf-token"]',
      ).content;

      document.querySelector(".auth__token").value = csrfToken;

      const closeButton = document.querySelector(".auth__close");
      closeButton.addEventListener("click", this.#closeModal, false);

      const firstInput = container.querySelectorAll("input")[1];
      firstInput.focus();
    } else {
      new Preloader().error(container);
    }
  }

  #openModal(container, url) {
    new Preloader().regular(this.#body);
    container.style.cssText = "overflow: hidden; touch-action: none;";
    this.#getModal(url, container);
  }

  #changeModal(container) {
    container.addEventListener(
      "click",
      (e) => {
        const target = e.target;

        switch (target.id) {
          case "toForgotPassword":
            this.#openModal(container, "/api/forgot-password-modal");
            break;
          case "toSignUp":
            this.#openModal(container, "/api/sign-up-modal");
            break;
          case "toLogin":
            this.#openModal(container, "/api/login-modal");
            break;
        }
      },
      false,
    );
  }

  #init() {
    window.addEventListener(
      "click",
      (e) => {
        const target = e.target;

        const desktopLoginButton = searchElementBySelector({
          target,
          id: this.#desktopLoginButtonClass,
        });
        const mobileLoginButton = searchElementBySelector({
          target,
          id: this.#mobileLoginButtonClass,
        });
        const uploadLoginButton = searchElementBySelector({
          target,
          id: this.#uploadLoginButtonClass,
        });

        if (
          target &&
          (desktopLoginButton || mobileLoginButton || uploadLoginButton)
        ) {
          const container = document.createElement("div");

          container.classList.add("auth", "modal-component");

          this.#body.append(container);
          this.#body.style.cssText = "overflow: hidden; touch-action: none;";

          const mobileDropdown = document.querySelector(".burger-menu");
          const footer = document.querySelector("footer");
          const burgerButton = document.querySelector(
            ".top-mobile-menu__burger",
          );

          mobileDropdown.classList.remove("burger-menu--open");
          footer.removeAttribute("style");
          burgerButton.removeAttribute("style");

          new Preloader().regular(container);
          this.#getModal("/api/login-modal", container);
          this.#changeModal(container);
        }
      },
      false,
    );
  }
}

export default AuthModal;
