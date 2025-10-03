import preloaderBig from "./preloaderBig";
import { CreateTime } from "../../scripts";

const viewingReelModal = () => {
  const modal = document.querySelector(".create-reels__modal--open");

  if (modal) {
    const header = document.querySelector("header"),
      video = document.querySelector(".create-reels__modal-video"),
      playButton = document.querySelector(".create-reels__modal-play"),
      playImage = playButton.querySelector("img"),
      volumeButton = document.querySelector(".create-reels__modal-volume"),
      volumeImage = volumeButton.querySelector("img"),
      timeline = document.querySelector(".create-reels__modal-timeline"),
      confirmButton = document.querySelector(".create-reels__post"),
      closeButtons = document.querySelectorAll(".create-reels__close"),
      closeExitButton = document.querySelector(".create-reels__close-exit"),
      cancelButton = document.querySelector(".create-reels__cancel"),
      modalCloseButton = document.querySelector(
        ".create-reels__button--modal-close",
      ),
      reelConfirm = document.querySelector(".create-reels__modal-confirm"),
      backUrlInput = document.querySelector("#createReelsBackUrl"),
      currentTime = document.querySelector(".create-reels__modal-time"),
      body = document.body;
    // mobileMenu = document.querySelector('.footer-mobile');
    // reelError = modal.querySelector(".create-reels__modal-error"),
    // reelIdValue = modal.querySelector("#createReelId").value,
    // token = document.querySelector("meta[name='csrf-token']").content;

    // mobileMenu.style.bottom = '-100%';

    const backUrl = backUrlInput.value;

    let counter;

    header.style.display = "none";
    playButton.style.cssText = "opacity: 1; transition: opacity .3s;";
    body.style.cssText =
      "overflow: hidden; touch-action: none; -ms-touch-action: none;";

    function reelHideOpenControl() {
      playButton.style.cssText = "opacity: 1; transition: opacity .3s;";
      playButton.disabled = false;

      clearTimeout(counter);

      if (!video.paused) {
        counter = setTimeout(() => {
          playButton.removeAttribute("style");
          playButton.disabled = true;
          clearTimeout(counter);
        }, 3000);
      }
    }

    function playToggle() {
      if (video.paused) {
        if (video.currentTime >= Math.floor(video.duration)) {
          video.currentTime = 0;
        }

        video.play();
        playImage.src = `${assets_url}/images/player/pause.svg`;

        counter = setTimeout(() => {
          playButton.removeAttribute("style");
          clearTimeout(counter);
        }, 3000);
      } else {
        video.pause();
        playImage.src = `${assets_url}/images/player/play.svg`;

        clearTimeout(counter);
      }
    }

    function volumeToggle() {
      if (video.muted) {
        video.muted = false;
        volumeImage.src = `${assets_url}/images/player/volume-high.svg`;
      } else {
        video.muted = true;
        volumeImage.src = `${assets_url}/images/player/volume-mute.svg`;
      }

      clearTimeout(counter);

      if (!video.paused) {
        counter = setTimeout(() => {
          playButton.removeAttribute("style");
          clearTimeout(counter);
        }, 3000);
      }
    }

    video.src = video.getAttribute("data-src");
    video.load();

    video.addEventListener("canplaythrough", function () {
      if (this.readyState >= 3) {
        timeline.max = Math.floor(this.duration);

        if (!/firefox/.test(navigator.userAgent.toLowerCase())) {
          timeline.style.background =
            "linear-gradient(to right, #5EF2E3 0%, #5EF2E3 0%, rgba(0, 0, 0, 0.25) 0%, rgba(0, 0, 0, 0.25) 100%);";
        }

        this.addEventListener("timeupdate", function () {
          if (video.currentTime > Math.floor(video.duration)) {
            video.currentTime = 0;
          }

          currentTime.textContent = new CreateTime(video.currentTime).time;

          timeline.value = this.currentTime;

          if (!/firefox/.test(navigator.userAgent.toLowerCase())) {
            let value =
              ((timeline.value - timeline.min) /
                (timeline.max - timeline.min)) *
              100;
            timeline.style.background =
              "linear-gradient(to right, #5EF2E3 0%, #5EF2E3 " +
              value +
              "%, rgba(0, 0, 0, 0.25) " +
              value +
              "%, rgba(0, 0, 0, 0.25) 100%)";
          }
        });

        timeline.addEventListener("input", function (e) {
          video.currentTime = this.value;

          if (!/firefox/.test(navigator.userAgent.toLowerCase())) {
            let value =
              ((timeline.value - timeline.min) /
                (timeline.max - timeline.min)) *
              100;
            timeline.style.background =
              "linear-gradient(to right, #5EF2E3 0%, #5EF2E3 " +
              value +
              "%, rgba(0, 0, 0, 0.25) " +
              value +
              "%, rgba(0, 0, 0, 0.25) 100%)";
          }
        });

        playButton.addEventListener("click", playToggle, false);
        video.addEventListener("click", playToggle, false);
        volumeButton.addEventListener("click", volumeToggle, false);
        video.addEventListener("mousemove", reelHideOpenControl, false);
      }
    });

    closeExitButton.addEventListener(
      "click",
      () => {
        backUrlInput.value = "/";
        reelConfirm.style.display = "flex";
        modal.style.cssText =
          "overflow: hidden; touch-action: none; -ms-touch-action: none;";
      },
      false,
    );

    modalCloseButton.addEventListener(
      "click",
      () => {
        playButton.removeEventListener("click", playToggle);
        volumeButton.removeEventListener("click", volumeToggle);
        video.removeEventListener("mousemove", reelHideOpenControl);
        reelConfirm.removeAttribute("style");
        header.removeAttribute("style");
        body.removeAttribute("style");
        modal.classList.remove("create-reels__modal--open");
        // mobileMenu.removeAttribute('style');
      },
      false,
    );

    closeButtons.forEach((button) => {
      button.addEventListener("click", () => {
        reelConfirm.style.display = "flex";
        modal.style.cssText =
          "overflow: hidden; touch-action: none; -ms-touch-action: none;";
      });
    });

    cancelButton.addEventListener("click", () => {
      backUrlInput.value = backUrl;
      reelConfirm.removeAttribute("style");
      modal.removeAttribute("style");
    });

    preloaderBig(confirmButton, body, true);

    // confirmButton.addEventListener("click", function () {
    //   const loader = document.createElement("div");
    //   loader.classList.add("videos-page__loader");
    //   loader.innerHTML = "<div></div>";
    //   document.body.style.overflow = "hidden";
    //   modal.append(loader);

    //   // axios
    //   //   .post("/deletevideo", {
    //   //     token,
    //   //     video_id: reelIdValue,
    //   //     video_type: "reel",
    //   //     back_url: document.referrer,
    //   //   })
    //   //   .then((response) => {
    //   //     // playButton.removeEventListener("click", playToggle);
    //   //     // volumeButton.removeEventListener("click", volumeToggle);
    //   //     // video.removeEventListener("mousemove", reelHideOpenControl);
    //   //     // reelConfirm.removeAttribute("style");
    //   //     // header.removeAttribute("style");
    //   //     // modal.classList.remove("create-reels__modal--open");
    //   //     location.replace(document.referrer);
    //   //     // loader.remove();
    //   //     // document.body.removeAttribute("style");
    //   //   })
    //   //   .catch((error) => {
    //   //     loader.remove();
    //   //     document.body.removeAttribute("style");
    //   //     reelConfirm.removeAttribute("style");
    //   //     reelError.style.display = "flex";

    //   //     const timeout = setTimeout(() => {
    //   //       reelError.removeAttribute("style");
    //   //       clearTimeout(timeout);
    //   //     }, 5000);
    //   //   });
    // });

    // window.addEventListener("unload", () => {
    //   const loader = document.querySelector(".videos-page__loader");
    //   if (loader) {
    //     loader.remove();
    //     document.body.removeAttribute("style");
    //   }
    // });
  }
};

export default viewingReelModal;
