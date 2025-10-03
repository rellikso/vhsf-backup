export class ModalStatus {
  #createWrapper(className, child, absolutePosition) {
    const div = document.createElement("div");

    if (absolutePosition) {
      div.classList.add(className, "modal-status-absolute");
    } else {
      div.classList.add(className);
    }

    div.innerHTML = child;

    return div;
  }

  loading(absolutePosition = null) {
    return this.#createWrapper(
      "modal-status-loading",
      '<div class="main-dots-animation"></div>',
      absolutePosition,
    );
  }

  error(absolutePosition = null) {
    return this.#createWrapper(
      "modal-status-error",
      "<strong>Oops! Something went wrong...</strong>",
      absolutePosition,
    );
  }

  nothingFound(absolutePosition = null) {
    return this.#createWrapper(
      "modal-status-nothing-found",
      "<p>Nothing found...</p>",
      absolutePosition,
    );
  }
}
