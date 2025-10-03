import Swiper from "swiper";
import { Navigation } from "swiper/modules";
import { MOBILE_PLATFORM } from "../constants";

export function regularSlider({ slider, buttonNext, buttonPrevious, space }) {
  if (document.querySelector(slider)) {
    new Swiper(slider, {
      modules: [Navigation],
      navigation: {
        nextEl: buttonNext,
        prevEl: buttonPrevious,
      },
      slidesPerView: "auto",
      spaceBetween: space,
      cssMode: MOBILE_PLATFORM,
    });
  }
}
