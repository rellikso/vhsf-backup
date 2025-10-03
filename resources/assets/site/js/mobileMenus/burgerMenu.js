import { DarkOverlay } from "../components";

class BurgerMenu {
  #button = document.querySelector(".top-mobile-menu__burger");
  #menuClass = ".burger-menu";
  #burgerOpenClass = "burger-menu--open";
  #arrowClass = "burger-menu__arrow";
  #arrowOpenClass = `${this.#arrowClass}--open`;
  #menuOpenClass = "burger-menu__menu--open";
  #sublistClass = "burger-menu__sublist";
  #sublistOpenClass = `${this.#sublistClass}--open`;
  #body = document.body;

  constructor() {
    this.#init();
  }

  #openSubmenu = (e) => {
    const target = e.target;

    if (
      target &&
      (target.classList.contains("burger-menu__button-arrow") ||
        target.classList.contains(this.#arrowClass))
    ) {
      const item = target.closest("li");
      const submenu = item.querySelector(`.${this.#sublistClass}`);
      const arrow = item.querySelector(`.${this.#arrowClass}`);

      if (submenu && arrow) {
        submenu.classList.toggle(this.#sublistOpenClass);
        arrow.classList.toggle(this.#arrowOpenClass);
      }
    }
  };

  #closeSubmenus = () => {
    const burger = document.querySelector(this.#menuClass);
    const submenus = burger.querySelectorAll(`.${this.#sublistClass}`);
    const arrows = burger.querySelectorAll(`.${this.#arrowClass}`);

    submenus.forEach((submenu) => {
      submenu.classList.remove(this.#sublistOpenClass);
    });

    arrows.forEach((arrow) => {
      arrow.classList.remove(this.#arrowOpenClass);
    });
  };

  #removeEvents() {
    window.removeEventListener("resize", this.#resize, false);
    window.removeEventListener("orientationchange", this.#resize, false);
    window.removeEventListener("click", this.#openSubmenu, false);
  }

  #resize = () => {
    if (window.innerWidth > 1023) {
      const burger = document.querySelector(this.#menuClass);

      new DarkOverlay().remove();
      burger.classList.remove(this.#burgerOpenClass);
      this.#body.removeAttribute("style");
      this.#removeEvents();
      this.#closeSubmenus();
    }
  };

  #openMenu(burger, menu) {
    this.#button.addEventListener(
      "click",
      () => {
        new DarkOverlay().add();
        burger.classList.add(this.#burgerOpenClass);
        menu.classList.add(this.#menuOpenClass);
        this.#body.style.cssText = "overflow: hidden; touch-action: none;";
        window.addEventListener("resize", this.#resize, false);
        window.addEventListener("orientationchange", this.#resize, false);
        window.addEventListener("click", this.#openSubmenu, false);
      },
      false,
    );
  }

  #closeMenu(burger, menu) {
    const closeButton = menu.querySelector(".burger-menu__close");

    closeButton.addEventListener(
      "click",
      () => {
        new DarkOverlay().remove();
        burger.classList.remove(this.#burgerOpenClass);
        menu.classList.remove(this.#menuOpenClass);
        this.#body.removeAttribute("style");
        this.#removeEvents();
        this.#closeSubmenus();
      },
      false,
    );
  }

  #init() {
    if (this.#button) {
      const burger = document.querySelector(this.#menuClass);
      const menu = burger.querySelector(".burger-menu__menu");

      this.#openMenu(burger, menu);
      this.#closeMenu(burger, menu);
    }
  }
}

export default BurgerMenu;
