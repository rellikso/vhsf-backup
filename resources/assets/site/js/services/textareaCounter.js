export function textareaCounter(element) {
  const wrapper = document.querySelector(element);

  if (wrapper) {
    const textArea = wrapper.querySelector("textarea"),
      trigger = wrapper.querySelector("#messageCounter");

    textArea.addEventListener("input", function () {
      trigger.textContent = this.value.length;
    });
  }
}
