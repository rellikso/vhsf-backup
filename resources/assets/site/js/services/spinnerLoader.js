export class SpinnerLoader {
  #spinnerLoaderClass = "spinner-loader";
  #spinnerErrorClass = "spinner-error";

  #createLoader() {
    const div = document.createElement("div");
    div.classList.add(this.#spinnerLoaderClass);
    return div;
  }

  mini() {
    const loader = this.#createLoader();
    loader.classList.add("spinner-loader--mini");
    return loader;
  }

  error() {
    const div = document.createElement("div");
    div.classList.add("spinner-error");
    return div;
  }

  removeLoader() {
    const loaders = document.querySelectorAll(`.${this.#spinnerLoaderClass}`);
    loaders.forEach((loader) => loader.remove());
  }

  removeError() {
    const errors = document.querySelectorAll(`.${this.#spinnerErrorClass}`);
    errors.forEach((error) => error.remove());
  }
}
