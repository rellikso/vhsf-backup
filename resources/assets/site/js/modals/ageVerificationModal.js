class AgeVerificationModal {
  constructor() {
    this.#init();
  }

  #init() {
    const container = document.querySelector(".age-verification--open");

    if (container) {
      const body = document.body;
      body.style.cssText = "overflow: hidden; touch-action: none;";

      const saveButton = container.querySelector(".age-verification__save");
      saveButton.focus();

      saveButton.addEventListener(
        "click",
        () => {
          localStorage.setItem("ageVerification", true);
          body.removeAttribute("style");
          container.classList.remove("age-verification--open");
        },
        false,
      );
    }
  }
}

export default AgeVerificationModal;
