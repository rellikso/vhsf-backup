import { MOBILE_PLATFORM } from "../constants";

export class LiveVideosThumbnails {
  #video = null;
  #loader = null;
  #timer = null;
  #timerTime = 300;
  #cssText = "position: absolute; top: 0; left: 0; width: 100%; height: 100%;";

  constructor(thumbnail) {
    this.#init(thumbnail);
  }

  #playVideoThumbnail({
    image,
    thumbnail,
    videoClass,
    preloaderClass,
    imageClass,
  }) {
    this.#video = document.createElement("video");
    this.#video.classList.add(videoClass);
    this.#video.loop = "loop";
    this.#video.autoplay = true;
    this.#video.setAttribute("playsinline", "playsinline");
    this.#video.preload = "auto";
    this.#video.src = thumbnail.getAttribute("data-video");
    this.#video.setAttribute("type", "video/mp4");
    this.#video.muted = true;
    this.#video.style.cssText = `${this.#cssText} object-fit: cover;`;

    if (document.querySelector(`.${videoClass}`)) {
      document.querySelectorAll(`.${videoClass}`).forEach((item) => {
        item.remove();
      });
    }

    if (document.querySelector(`.${preloaderClass}`)) {
      document.querySelectorAll(`.${preloaderClass}`).forEach((item) => {
        item.remove();
      });
    }

    document.querySelectorAll(imageClass).forEach((item) => {
      if (item.hasAttribute("style")) {
        item.removeAttribute("style");
      }
    });

    image.style.display = "none";

    thumbnail.prepend(this.#video);

    this.#loader = document.createElement("div");
    this.#loader.classList.add(preloaderClass);
    this.#loader.style.cssText = this.#cssText;
    this.#loader.innerHTML = `<img style="width: 100%; height: 100%; object-fit: cover; flex-shrink: 1;" src=${image.src} alt=${image.alt}>`;

    thumbnail.append(this.#loader);

    this.#video.addEventListener("canplaythrough", () => {
      if (this.#video.readyState >= 3) {
        this.#loader.remove();
      }
    });
  }

  #removeVideoThumbnail(image) {
    if (this.#loader) {
      this.#loader.remove();
    }

    if (this.#video) {
      this.#video.remove();
    }

    image.removeAttribute("style");
  }

  #removeAllVideoThumbnails(imageClass) {
    if (this.#video) {
      this.#video.remove();

      document.querySelectorAll(imageClass).forEach((image) => {
        if (image.hasAttribute("style")) {
          image.removeAttribute("style");
        }
      });
    }
  }

  #init({ thumbnailClass, imageClass, videoClass, preloaderClass }) {
    const thumbnails = document.querySelectorAll(thumbnailClass);

    if (thumbnails.length) {
      thumbnails.forEach((thumbnail) => {
        const image = thumbnail.querySelector(imageClass);

        if (MOBILE_PLATFORM) {
          thumbnail.addEventListener(
            "touchstart",
            () => {
              if (!thumbnail.querySelector("video")) {
                clearTimeout(this.#timer);

                this.#timer = setTimeout(() => {
                  this.#removeAllVideoThumbnails();
                  this.#playVideoThumbnail({
                    image,
                    thumbnail,
                    videoClass,
                    preloaderClass,
                    imageClass,
                  });
                }, this.#timerTime);
              }
            },
            false,
          );
          thumbnail.addEventListener(
            "click",
            this.#removeAllVideoThumbnails,
            false,
          );
        } else {
          thumbnail.addEventListener(
            "mouseenter",
            () =>
              this.#playVideoThumbnail({
                image,
                thumbnail,
                videoClass,
                preloaderClass,
                imageClass,
              }),
            false,
          );
          thumbnail.addEventListener(
            "mouseleave",
            () => this.#removeVideoThumbnail(image),
            false,
          );
        }
      });
    }
  }
}
