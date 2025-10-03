import reelSlider from "./reelSlider";

const reel = () => {
  const page = document.querySelector(".reel-page");

  if (page) {
    function headerAndFooterChange() {
      const header = document.querySelector("header");
      const footer = document.querySelector("footer");

      function resize() {
        if (window.innerWidth > 1023) {
          header.style.display = "none";
          footer.style.display = "none";

          header.classList.remove("header--reel");
        } else if (window.innerWidth > 551 && window.innerWidth < 1024) {
          if (header.getAttribute("style")) {
            header.removeAttribute("style");
          }

          if (footer.getAttribute("style")) {
            footer.removeAttribute("style");
          }

          header.classList.remove("header--reel");
        } else {
          header.removeAttribute("style");
          header.classList.add("header--reel");
        }
      }

      resize();

      window.addEventListener("resize", resize, false);
      window.addEventListener("orientationchange", resize, false);
    }

    function commentSendShow(target, inputClass, buttonClass, newClass) {
      if (target && target.classList.contains(inputClass)) {
        const button = document.querySelector(buttonClass);

        target.value.length > 0
          ? button.classList.add(newClass)
          : button.classList.remove(newClass);
      }
    }

    page.addEventListener(
      "input",
      (e) => {
        const target = e.target;

        commentSendShow(
          target,
          "reel-desktop__comments-input",
          ".reel-desktop__comments-send",
          "reel-desktop__comments-send--visible",
        );

        commentSendShow(
          target,
          "reel-page__comments-input",
          ".reel-page__comments-send",
          "reel-page__comments-send--visible",
        );
      },
      false,
    );

    headerAndFooterChange();
    reelSlider();
  }
};

export default reel;
