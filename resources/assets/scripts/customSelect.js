import Choices from "choices.js";

export function customSelect(selector) {
  const elements = document.querySelectorAll(selector);

  if (elements) {
    elements.forEach((element) => {
      new Choices(element, {
        searchEnabled: false,
        itemSelectText: "",
        allowHTML: true,
        position: "bottom",
      });
    });
  }
}
