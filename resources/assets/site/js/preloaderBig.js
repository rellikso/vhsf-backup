const preloaderBig = (button, parent, unload = false) => {
  button.addEventListener("click", () => {
    const loader = document.createElement("div");
    loader.id = "preloader-element";
    loader.innerHTML =
      "<strong>Please wait a moment. We're working with your file.</strong>";
    loader.innerHTML +=
      "<div class='main-dots-animation main-dots-animation--big main-dots-animation--static'></div>";
    loader.style.paddingRight =
      +window.innerWidth - +document.documentElement.clientWidth + "px";

    document.body.style.cssText = "overflow: hidden; touch-action: none;";

    parent.append(loader);
  });

  if (unload) {
    window.addEventListener("unload", () => {
      const loader = document.querySelector(".preloader-big");

      if (loader) {
        loader.remove();
        document.body.removeAttribute("style");
      }
    });
  }
};

export default preloaderBig;
