export class DarkOverlay {
  #overlayClass = "all-page-dark-overlay";

  add() {
    const element = document.createElement("div");
    element.classList.add(
      this.#overlayClass,
      "regular-over-display",
      "regular-over-display--overlay",
    );
    document.body.append(element);
  }

  remove() {
    const overlay = document.querySelector(`.${this.#overlayClass}`);

    if (overlay) {
      overlay.remove();
    }
  }
}
