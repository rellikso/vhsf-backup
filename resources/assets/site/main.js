import AgeVerificationModal from "./js/modals/ageVerificationModal";
import PreferencesModal from "./js/modals/preferencesModal";
import BurgerMenu from "./js/mobileMenus/burgerMenu";
import SearchMenu from "./js/mobileMenus/searchMenu";
import UserMenu from "./js/mobileMenus/userMenu";
import BecomeCreatorModal from "./js/modals/becomeCreatorModal";
import SelectionVideosModal from "./js/modals/selectionVideosModal";
import UploadMediaModal from "./js/modals/uploadMedia/uploadMediaModal";
import AuthModal from "./js/modals/authModal";
import PornstarsPage from "./js/pages/pornstarsPage";
import VideoViewPage from "./js/pages/videoViewPage";
import AuthorPage from "./js/pages/authorPage";
import VideosPage from "./js/pages/videosPage";
import { customSelect, LiveVideosThumbnails, regularSlider } from "../scripts";
import {
  AddNewInfoPagesUrlInput,
  adminLoggingDatePicker,
  BannersSlider,
  MainSearch,
} from "./js/components";
import { textareaCounter, videoThumbnailsStatistic } from "./js/services";

import player from "./js/player";
import alertMessage from "./js/alertMessage";
import createReels from "./js/createReels";
import reel from "./js/reels/reel";
import viewingReelModal from "./js/viewingReelModal";
import thumbnailsAutoplay from "./js/thumbnailsAutoplay";
import postersMenu from "./js/postersMenu";

new AgeVerificationModal();
new PreferencesModal();
new MainSearch();
new BurgerMenu();
new SearchMenu();
new UserMenu();
new BecomeCreatorModal();
new SelectionVideosModal();
new AuthModal();
new UploadMediaModal();

new PornstarsPage();
new VideoViewPage();
new AuthorPage();
new VideosPage();

customSelect(".info__select");
[
  {
    slider: ".swiper-categories",
    buttonNext: ".home__top-categories-button--next",
    buttonPrevious: ".home__top-categories-button--prev",
    space: 12,
  },
  {
    slider: ".swiper-reels-template--small",
    buttonNext: ".reels-pagination-button--small-next",
    buttonPrevious: ".reels-pagination-button--small-prev",
    space: 24,
  },
  {
    slider: ".swiper-reels-template--big",
    buttonNext: ".reels-pagination-button--big-next",
    buttonPrevious: ".reels-pagination-button--big-prev",
    space: 24,
  },
].forEach(regularSlider);
[
  {
    thumbnailClass: ".video-list-template__image-wrapper",
    imageClass: ".video-list-template__image",
    videoClass: "video-list-template__video",
    preloaderClass: "video-list-template__preloader",
  },
  {
    thumbnailClass: ".reel-template__preview",
    imageClass: ".reel-template__preview-img",
    videoClass: "reel-template__video",
    preloaderClass: "reel-template__preloader",
  },
  {
    thumbnailClass: ".video-page__hidden-preview",
    imageClass: ".video-page__hidden-preview--img",
    videoClass: "video-page__hidden-video",
    preloaderClass: "video-page__hidden-preloader",
  },
].forEach((thumbnail) => new LiveVideosThumbnails(thumbnail));

new AddNewInfoPagesUrlInput();
adminLoggingDatePicker();
new BannersSlider();

[".contact__textarea-wrapper", ".content-removal__textarea-wrapper"].forEach(
  textareaCounter,
);
videoThumbnailsStatistic();

player();

createReels();

reel();

alertMessage();

viewingReelModal();

thumbnailsAutoplay();

postersMenu();
