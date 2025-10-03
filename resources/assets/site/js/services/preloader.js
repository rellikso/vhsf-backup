export class Preloader {
  #body = document.body;
  #preloaderId = "preloader-element";
  #dotsAnimationTag =
    "<div class='main-dots-animation main-dots-animation--big main-dots-animation--static'></div>";

  #createLoader() {
    const element = document.createElement("div");
    element.id = this.#preloaderId;
    element.style.paddingRight = `${+window.innerWidth - +document.documentElement.clientWidth}px`;
    element.innerHTML = this.#dotsAnimationTag;

    return element;
  }

  #getPreloaderElement() {
    return document.querySelector(`#${this.#preloaderId}`);
  }

  regular(container) {
    const element = this.#createLoader();
    container.append(element);
  }

  unload(parentElement, isUnload) {
    const element = this.#createLoader();
    element.classList.add("preloader-unload");
    element.innerHTML = `
      <strong>Please wait a moment. We're working with your file.</strong>
      ${this.#dotsAnimationTag}
    `;

    this.#body.style.cssText = "overflow: hidden; touch-action: none;";
    parentElement.append(element);

    if (isUnload) {
      window.addEventListener("unload", () => {
        const element = document.querySelector(
          "#preloader-big.preloader-unload",
        );

        if (element) {
          element.remove();
          this.#body.removeAttribute("style");
        }
      });
    }
  }

  error(container) {
    const preloader = this.#getPreloaderElement();

    if (preloader) {
      preloader.querySelector("div").remove();
      const element = document.createElement("strong");
      element.id = `${this.#preloaderId}Error`;
      element.textContent =
        "Something went wrong... Please try reloading the page";
      preloader.append(element);

      setTimeout(() => {
        preloader.remove();
        container.remove();
      }, 3000);
    }
  }

  remove() {
    this.#getPreloaderElement().remove();
  }
}
