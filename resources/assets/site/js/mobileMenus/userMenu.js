import { DarkOverlay } from "../components";

class UserMenu {
  #body = document.body;
  #userMenuOpenClass = "mobile-user-menu--open";

  constructor() {
    this.button = document.querySelector("#mobileAuthorized");
    this.menu = document.querySelector(".mobile-user-menu");
    this.#init();
  }

  #closeMenu(button) {
    button.addEventListener(
      "click",
      () => {
        new DarkOverlay().remove();
        this.menu.classList.remove(this.#userMenuOpenClass);
        this.#body.removeAttribute("style");

        window.removeEventListener("resize", this.#resizeWindow, false);
        window.removeEventListener(
          "orientationchange",
          this.#resizeWindow,
          false,
        );
      },
      false,
    );
  }

  #resizeWindow() {
    if (window.innerWidth > 1024) {
      new DarkOverlay().remove();
      this.menu.classList.remove(this.#userMenuOpenClass);
      this.#body.removeAttribute("style");
    }
  }

  #init() {
    if (this.button) {
      const closeButton = this.menu.querySelector(".mobile-user-menu__close");
      const uploadContainer = this.menu.querySelector(
        ".mobile-user-menu__upload",
      );
      const uploadMenu = this.menu.querySelector(
        ".mobile-user-menu__upload-list",
      );
      const uploadButton = uploadMenu.querySelector(
        "#mobileUserMenuUploadVideo",
      );
      const selectionButton = uploadMenu.querySelector(
        "#mobileUserMenuSelectionVideo",
      );
      const uploadListClass = "mobile-user-menu__upload-list--open";

      this.button.addEventListener(
        "click",
        () => {
          uploadMenu.classList.remove(uploadListClass);
          new DarkOverlay().add();
          this.menu.classList.add(this.#userMenuOpenClass);
          this.#body.style.cssText =
            "overflow: hidden; touch-action: none; -ms-touch-action: none;";

          window.addEventListener("resize", this.#resizeWindow, false);
          window.addEventListener(
            "orientationchange",
            this.#resizeWindow,
            false,
          );
        },
        false,
      );

      uploadContainer.addEventListener(
        "click",
        () => {
          uploadMenu.classList.toggle(uploadListClass);
        },
        false,
      );

      this.#closeMenu(uploadButton);
      this.#closeMenu(selectionButton);
      this.#closeMenu(closeButton);
    }
  }
}

export default UserMenu;
