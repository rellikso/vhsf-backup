export class AddNewInfoPagesUrlInput {
  #buttonDeleteClass = "info__button--delete";

  constructor() {
    this.#init();
  }

  #createInput() {
    const newUrlLayout = `
      <input class="info__input info__input--long info__input--additional" type="url" name="url[]" value="" placeholder="Enter url here" autocomplete="off">
      <button class="regular-button regular-button--dark info__button info__button--delete" type="button">
        <img class="info__button--delete-img" src="${assets_url}/images/trash-can.svg" alt="Trash can icon">
      </button>
    `;

    const newUrl = document.createElement("div");
    newUrl.classList.add("info__url-additional");
    newUrl.innerHTML = newUrlLayout;

    return newUrl;
  }

  #init() {
    const button = document.querySelector(".info__button--plus");

    if (button) {
      const wrapper = document.querySelector(".info__url-wrapper");

      button.addEventListener(
        "click",
        () => wrapper.append(this.#createInput()),
        false,
      );

      wrapper.addEventListener("click", (e) => {
        const target = e.target;

        if (
          target &&
          (target.classList.contains(this.#buttonDeleteClass) ||
            target.closest(`.${this.#buttonDeleteClass}`))
        ) {
          target.closest(".info__url-additional").remove();
        }
      });
    }
  }
}
