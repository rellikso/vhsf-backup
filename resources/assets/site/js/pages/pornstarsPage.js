import { customSelect } from "../../../scripts";

class PornstarsPage {
  #sortSelectId = "#pornstarsSortSelect";
  #mobileOptionClass = "pornstars__mobile-option";
  #mobileOptionSelectedClass = "pornstars__mobile-option--selected";

  constructor() {
    this.#init();
  }

  #init() {
    const page = document.querySelector(".pornstars");

    if (page) {
      const select = page.querySelector(this.#sortSelectId);
      const buttons = page.querySelectorAll(`.${this.#mobileOptionClass}`);
      const currentPath = "/" + location.pathname.split("/")[1];
      const currentSort = location.pathname.split("/")[2];

      if (currentSort) {
        select.querySelectorAll("option").forEach((option) => {
          if (option.value === currentSort) {
            option.selected = true;
          }
        });
      } else {
        buttons[1].classList.add(this.#mobileOptionSelectedClass);
      }

      buttons.forEach((button) => {
        if (currentSort && button.getAttribute("data-id") === currentSort) {
          button.classList.add(this.#mobileOptionSelectedClass);
        }
      });

      customSelect(this.#sortSelectId);

      select.addEventListener(
        "change",
        function () {
          location.href = `${currentPath}/${this.value}`;
        },
        false,
      );

      window.addEventListener(
        "click",
        (e) => {
          const target = e.target;

          if (target && target.classList.contains(this.#mobileOptionClass)) {
            location.href = `${currentPath}/${target.getAttribute("data-id")}`;
          }
        },
        false,
      );
    }
  }
}

export default PornstarsPage;
