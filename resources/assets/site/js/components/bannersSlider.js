import Swiper from "swiper";
import { Autoplay } from "swiper/modules";

export class BannersSlider {
  #swiper = null;

  constructor() {
    this.#init();
  }

  #createSlider() {
    this.swiper = new Swiper(".swiper", {
      modules: [Autoplay],
      slidesPerView: 3,
      spaceBetween: 32,
      loop: true,
      autoplay: {
        delay: 4000,
        disableOnInteraction: false,
      },
      breakpoints: {
        250: {
          slidesPerView: 1,
        },
        690: {
          slidesPerView: 2,
        },
        1024: {
          slidesPerView: 1,
        },
        1050: {
          slidesPerView: 2,
        },
        1366: {
          slidesPerView: 3,
          autoplay: false,
          loop: false,
        },
      },
    });
  }

  #init() {
    if (document.querySelector(".swiper")) {
      this.#createSlider();

      window.addEventListener(
        "resize",
        () => {
          this.#swiper.destroy(false, false);
          this.#createSlider();
        },
        false,
      );
    }
  }
}
