import axios from "axios";
import Swiper from "swiper";
import { Manipulation, Mousewheel, Navigation } from "swiper/modules";
import autosize from "autosize";
import {
  slide,
  innerSlideLayout,
  commentLayout,
  hintLayout,
  desktopLayout,
  loadMoreButtonLayout,
} from "./slideLayout";
import { reelBookmarkLike } from "./utils/reelBookmarkLike";
import { reelShare } from "./utils/reelShare";
import { reelSliderHeight } from "./utils/reeSliderHeight";
import { reelDropUp } from "./utils/reelDropUp";
import { reelUnauthorized } from "./utils/reelUnauthorized";
import { reelShowHide } from "./utils/reelShowHide";
import { commentSend, commentsLoad } from "./utils/reelComments";
import { reelFollow } from "./utils/reelFollow";

const reelSlider = () => {
  const swiper = document.querySelector(".reel-page__swiper");

  let sliderWrapper = swiper.querySelector(".swiper-wrapper"),
    page = 1,
    counter,
    startCommentsScrollPage = 2,
    mobilePlatform =
      /Android|webOS|iPhone|iPad|iPod|BlackBerry|BB|PlayBook|IEMobile|Windows Phone|Kindle|Silk|Opera Mini/i.test(
        navigator.userAgent,
      ),
    applePlatform = /iPhone|iPad|iPod|Opera Mini/i.test(navigator.userAgent),
    firstLoad = true,
    volumeState = false,
    fullHeightMobileReelTags = null;

  axios
    .get(`?page=${page}`)
    .then(
      ({
        data: {
          reelData: { current_page, data, last_page, per_page },
          user,
        },
      }) => {
        let currentPage,
          lastPage,
          dataArray = [],
          prevRequest = [],
          prevVideos,
          userData = { ...user },
          reelsPerPage = per_page;

        const newData = Array.isArray(data) ? data : Object.values(data);

        currentPage = current_page;
        lastPage = last_page;
        prevRequest = [...newData];
        prevVideos = (currentPage - 1) * reelsPerPage;
        dataArray = [...Array(prevVideos), ...newData];

        dataArray.forEach((item, i) => {
          if (item) {
            sliderWrapper.append(slide(i, item.id, currentPage));
          }
        });

        const sw = new Swiper(swiper, {
          direction: "vertical",
          modules: [Manipulation, Mousewheel, Navigation],
          spaceBetween: 0,
          slidesPerView: 1,
          mousewheel: {
            forceToAxis: true,
            thresholdTime: 1000,
          },
          navigation: {
            nextEl: document.querySelector(".reel-page__swiper-button--next"),
            prevEl: document.querySelector(".reel-page__swiper-button--prev"),
          },
          breakpoints: {
            551: {
              spaceBetween: 32,
            },
          },
          // effect: "fade",
        });

        const reelPage = document.querySelector(".reel-page"),
          leftSide = document.querySelector(".reel-page__left"),
          rightSide = document.querySelector(".reel-page__right");

        let activeSlide = sliderWrapper.querySelector(".swiper-slide-active"),
          prev = document.querySelector(".swiper-slide-prev"),
          next = document.querySelector(".swiper-slide-next");

        reelSliderHeight();

        window.addEventListener("resize", reelSliderHeight, false);
        window.addEventListener("orientationchange", reelSliderHeight, false);

        function nextLoad() {
          if (prev) {
            if (prev.querySelector(".reel-page__reel-container")) {
              prev.querySelector(".reel-page__reel-video").pause();
              prev.querySelector(".reel-page__reel-container").remove();
            }
          } else {
            page = +activeSlide.getAttribute("data-page") - 1;
            if (page !== 0) {
              axios.get(`?page=${page}`).then(
                ({
                  data: {
                    reelData: { current_page, data, last_page },
                  },
                }) => {
                  lastPage = last_page;

                  const prevVideos = (current_page - 1) * reelsPerPage;

                  const newData = Array.isArray(data)
                    ? data
                    : Object.values(data);

                  dataArray = [...Array(prevVideos), ...newData];

                  for (let i = newData.length - 1; i >= 0; i--) {
                    sw.prependSlide(
                      slide(
                        document
                          .querySelector(".swiper-slide")
                          .getAttribute("data-index") - 1,
                        newData[i].id,
                        current_page,
                      ),
                    );
                  }

                  dataArray = [
                    ...Array(prevVideos),
                    ...newData,
                    ...prevRequest,
                  ];

                  if (!dataArray[0]) {
                    prevRequest = [...newData, ...prevRequest];
                  } else {
                    prevRequest = null;
                  }
                },
              );
            }
          }

          if (next) {
            if (next.querySelector(".reel-page__reel-container")) {
              next.querySelector(".reel-page__reel-video").pause();
              next.querySelector(".reel-page__reel-container").remove();
            }
          } else {
            page = +activeSlide.getAttribute("data-page") + 1;
            if (page <= lastPage) {
              axios.get(`?page=${page}`).then(
                ({
                  data: {
                    reelData: { current_page, data, last_page },
                  },
                }) => {
                  lastPage = last_page;

                  const newData = Array.isArray(data)
                    ? data
                    : Object.values(data);

                  dataArray = [...dataArray, ...newData];

                  if (!dataArray[0]) {
                    prevRequest = [...prevRequest, ...newData];
                  }

                  newData.forEach((item, i) => {
                    sw.appendSlide(
                      slide(
                        +activeSlide.getAttribute("data-index") + i + 1,
                        item.id,
                        current_page,
                      ),
                    );
                  });
                },
              );
            }
          }
        }

        reelPage.addEventListener("click", (e) => {
          reelDropUp(
            e,
            sw,
            "reel-mobile-comments",
            ".reel-page__dropup--comments",
            "reel-page__dropup-close--comments",
            true,
          );

          reelDropUp(
            e,
            sw,
            "reel-mobile-share",
            ".reel-page__dropup--share",
            "reel-page__dropup-close--share",
          );

          reelDropUp(
            e,
            sw,
            "reel-mobile-pornstars",
            ".reel-page__dropup--pornstars",
            "reel-page__dropup-close--pornstars",
          );

          reelDropUp(
            e,
            sw,
            "reel-mobile-other",
            ".reel-page__dropup--other",
            "reel-page__dropup-close--other",
          );

          reelUnauthorized(e);
        });

        function reelHideOpenControl() {
          const playBtn = activeSlide.querySelector(".reel-page__button-play");

          playBtn.style.cssText = "opacity: 1; transition: opacity .3s;";
          playBtn.disabled = false;

          clearTimeout(counter);

          if (!activeSlide.querySelector("video").paused) {
            counter = setTimeout(() => {
              playBtn.removeAttribute("style");
              playBtn.disabled = true;
              clearTimeout(counter);
            }, 3000);
          }
        }

        function playToggle() {
          const video = activeSlide.querySelector("video"),
            playImg = activeSlide.querySelector(".reel-page__play-img"),
            playBtn = activeSlide.querySelector(".reel-page__button-play");

          if (video.paused) {
            if (video.currentTime >= Math.floor(video.duration)) {
              video.currentTime = 0;
            }

            video.play();
            playImg.src = `${assets_url}/images/player/pause.svg`;
            playImg.alt = "pause";

            if (mobilePlatform) {
              counter = setTimeout(() => {
                playBtn.removeAttribute("style");
                clearTimeout(counter);
              }, 3000);
            }
          } else {
            video.pause();
            playImg.src = `${assets_url}/images/player/play.svg`;
            playImg.alt = "play";

            if (!mobilePlatform) {
              clearTimeout(counter);
            }
          }
        }

        function volumeToggle() {
          const video = activeSlide.querySelector("video"),
            volumeImg = activeSlide.querySelector(".reel-page__volume-img");

          if (video.muted) {
            video.muted = false;
            volumeImg.src = `${assets_url}/images/player/volume-high.svg`;
            volumeImg.alt = "high volume";
            !applePlatform ? (volumeState = true) : null;
          } else {
            video.muted = true;
            volumeImg.src = `${assets_url}/images/player/volume-mute.svg`;
            volumeImg.alt = "mute";
            !applePlatform ? (volumeState = false) : null;
          }
        }

        function commentsScroll() {
          const commentsList = activeSlide.querySelector(
              ".reel-page__comments-list",
            ),
            lastCommentsPage = Math.ceil(
              dataArray[activeSlide.getAttribute("data-index")].num_comments /
                dataArray[activeSlide.getAttribute("data-index")].comments.data
                  .length,
            );

          if (
            commentsList.scrollTop === 0 &&
            startCommentsScrollPage <= lastCommentsPage
          ) {
            commentsLoad(
              startCommentsScrollPage,
              activeSlide,
              document.querySelector(".reel-desktop__load-more"),
              startCommentsScrollPage === lastCommentsPage,
            );
            startCommentsScrollPage++;
          }
        }

        function commentsClick(e) {
          const target = e.target,
            lastCommentsPage = Math.ceil(
              dataArray[activeSlide.getAttribute("data-index")].num_comments /
                dataArray[activeSlide.getAttribute("data-index")].comments.data
                  .length,
            );

          if (startCommentsScrollPage <= lastCommentsPage) {
            target.disabled = true;
            target.innerHTML = loadMoreButtonLayout(true);
            commentsLoad(
              startCommentsScrollPage,
              activeSlide,
              target,
              startCommentsScrollPage === lastCommentsPage,
            );
            startCommentsScrollPage++;
          }
        }

        function commentSendClick(e) {
          commentSend(e, activeSlide, dataArray, userData);
        }

        function likeClick(e) {
          reelBookmarkLike(
            e,
            "/api/likereel",
            dataArray[activeSlide.getAttribute("data-index")],
            userData,
            true,
          );
        }

        function bookmarkClick(e) {
          reelBookmarkLike(
            e,
            "/api/favoritereel",
            dataArray[activeSlide.getAttribute("data-index")],
            userData,
          );
        }

        function followClick(e) {
          reelFollow(e, dataArray[activeSlide.getAttribute("data-index")]);
        }

        function createTime(seconds) {
          function addZero(time) {
            return time < 10 ? `0${time}` : time;
          }

          let h = Math.floor(seconds / 60 / 60);
          let m = Math.floor(seconds / 60) - h * 60;
          let s = Math.floor(seconds % 60);

          return h ? h + ":" : "" + m + ":" + addZero(s);
        }

        function getMobileReelTagsHeight() {
          if (activeSlide.querySelector(".reel-page__categories-list")) {
            let height = +window
              .getComputedStyle(
                activeSlide.querySelector(".reel-page__categories-list"),
              )
              .height.replace("px", "");

            if (height > 300) {
              return 300;
            } else {
              return height;
            }
          } else {
            return 0;
          }
        }

        function showHideMobileReelTags(close = false) {
          const list = activeSlide.querySelector(".reel-page__categories-list"),
            button = activeSlide.querySelector(".reel-page__categories-more"),
            playButton = document.querySelector(".reel-page__button-play");

          if (close) {
            list.classList.remove("reel-page__categories-list--open");
            button.classList.remove("reel-page__categories-more--open");
          } else {
            if (list.getAttribute("style")) {
              list.removeAttribute("style");
            }
            list.classList.toggle("reel-page__categories-list--open");
            button.classList.toggle("reel-page__categories-more--open");
          }

          if (list.classList.contains("reel-page__categories-list--open")) {
            list.style.maxHeight = fullHeightMobileReelTags + "px";
            playButton.classList.add("reel-page__button-play--hide");
          } else {
            list.style.maxHeight = "44px";
            playButton.classList.remove("reel-page__button-play--hide");
          }

          if (button.classList.contains("reel-page__categories-more--open")) {
            button.textContent = "less";
          } else {
            button.textContent = "more";
          }
        }

        function resizeMobileReelTags() {
          const list = activeSlide.querySelector(".reel-page__categories-list"),
            button = activeSlide.querySelector(".reel-page__categories-more");

          if (list && list.getAttribute("style")) {
            list.removeAttribute("style");
          }

          if (getMobileReelTagsHeight() > 44) {
            fullHeightMobileReelTags = getMobileReelTagsHeight();

            button.classList.remove("reel-page__categories-more--hide");

            showHideMobileReelTags(true);
          } else {
            if (button) {
              button.classList.add("reel-page__categories-more--hide");
            }
          }
        }

        function createPreloader(desktop) {
          const div = document.createElement("div");
          div.classList.add("reel-page__preloader-wrapper");
          div.style.position = desktop ? "fixed" : "absolute";
          div.innerHTML = `<div class="reel-page__preloader main-dots-animation main-dots-animation--static"></div>`;
          return div;
        }

        function dataSrc() {
          rightSide.classList.add("reel-page__right--overflow-hidden");

          const slideIndex = dataArray[activeSlide.getAttribute("data-index")];

          axios.post("/api/update-reel-views", { reel_id: slideIndex.id });
          slideIndex.views += 1;

          activeSlide.innerHTML = innerSlideLayout(slideIndex, userData);
          rightSide.innerHTML = desktopLayout(slideIndex, userData);

          document.querySelector(
            ".reel-page__background-image",
          ).style.background =
            `url(${slideIndex.preview}) center center/cover no-repeat`;

          if (firstLoad) {
            document.querySelector(".reel-page-preloader").remove();
            leftSide.classList.remove("reel-page-hide");
            rightSide.classList.remove("reel-page-hide");
            firstLoad = false;
          }

          if (window.innerWidth > 1023) {
            reelPage.append(createPreloader());
          } else {
            activeSlide
              .querySelector(".reel-page__reel")
              .append(createPreloader());
          }

          const newPathname =
            location.pathname.split("/")[1] === "author"
              ? "/author"
              : location.pathname.split("/")[1] === "account"
                ? "/account"
                : "";

          let sortPath = null;

          if (
            location.pathname.split("/")[4] === "popular" ||
            location.pathname.split("/")[4] === "newest"
          ) {
            sortPath = `/${location.pathname.split("/")[4]}`;
          } else if (
            location.pathname.split("/")[5] === "popular" ||
            location.pathname.split("/")[5] === "newest"
          ) {
            sortPath = `/${location.pathname.split("/")[5]}`;
          } else {
            sortPath = "";
          }

          history.pushState(
            null,
            null,
            `${location.protocol}//${location.hostname}${newPathname}/reel/${slideIndex.slug}${sortPath}`,
          );

          if (!localStorage.getItem("animationHint")) {
            sw.disable();
            activeSlide
              .querySelector(".reel-page__reel")
              .prepend(hintLayout(!mobilePlatform ? true : false));

            const hint = activeSlide.querySelector(".reel-page__hint");

            const timeout = setTimeout(() => {
              sw.enable();
              hint.remove();
              localStorage.setItem("animationHint", true);
              clearTimeout(timeout);
            }, 5000);

            hint.addEventListener("click", () => {
              sw.enable();
              hint.remove();
              localStorage.setItem("animationHint", true);
              clearTimeout(timeout);
            });
          }

          if (window.innerWidth < 1024 && window.innerWidth > 550) {
            activeSlide
              .querySelectorAll(".reel-page__dropup-list")
              .forEach((list) => {
                const activeSlideHeight = window
                  .getComputedStyle(activeSlide)
                  .height.replace("px", "");
                list.style.maxHeight =
                  activeSlideHeight - (activeSlideHeight / 100) * 50 + "px";
              });
          } else if (window.innerWidth < 551) {
            activeSlide
              .querySelectorAll(".reel-page__dropup-list")
              .forEach((list) => {
                list.style.maxHeight =
                  window.innerHeight - 58 - 81 - 56 - 48 + "px";
              });
          }

          if (slideIndex.pornstars.length > 0) {
            slideIndex.pornstars.forEach((pornstar) => {
              activeSlide.querySelector("#reelMobilePornstars").innerHTML += `
              <li>
                <a href="/author/${pornstar.slug}">
                  <div class="reel-page__avatar reel-page__avatar--big">
                    <img src=${pornstar.avatar} alt=${pornstar.name}>
                  </div>
                  <div class="reel-page__pornstars-name">
                    <img src="${assets_url}/images/unverified.svg" alt="unverified">
                    <h3>${pornstar.name}</h3>
                  </div>
                </a>
              </li>
            `;
              rightSide.querySelector("#reelDesktopPornstars").innerHTML += `
              <li>
                <a class="interactive-link--regular reel-desktop__list-pornstar" href="/author/${pornstar.slug}">
                  <div class="reel-page__avatar">
                    <img src=${pornstar.avatar} alt=${pornstar.name}>
                  </div>
                  ${pornstar.name}
                </a>
              </li>
            `;
            });
          }

          if (slideIndex.categories.length > 0) {
            slideIndex.categories.forEach((category) => {
              rightSide.querySelector(
                ".reel-desktop__list-wrapper--categories",
              ).innerHTML += `
                <li class="reel-desktop__list-cattags">
                  <a href="/categories/${category.category_slug}" rel="category">${category.category_name}</a>
                </li>
              `;
            });
          }

          if (slideIndex.tags.length > 0) {
            slideIndex.tags.forEach((tag) => {
              activeSlide.querySelector(
                ".reel-page__categories-list",
              ).innerHTML += `
                <li>
                  <a href="/tags/${tag.slug}">#${tag.tag}</a>
                </li>
              `;

              rightSide.querySelector(
                ".reel-desktop__list-wrapper--tags",
              ).innerHTML += `
                <li class="reel-desktop__list-cattags">
                  <a href="/tags/${tag.slug}" rel="tag">${tag.tag}</a>
                </li>
              `;
            });
          }

          if (
            document.querySelector(".reel-page__categories") &&
            +window
              .getComputedStyle(
                document.querySelector(".reel-page__categories-list"),
              )
              .height.replace("px", "") > 44
          ) {
            document.querySelector(
              ".reel-page__categories-list",
            ).style.maxHeight = "44px";
          }

          if (window.innerWidth > 1023) {
            reelShowHide();
          }

          if (slideIndex.comments.data.length > 0) {
            slideIndex.comments.data_reversed.forEach((comment) => {
              activeSlide.querySelector(
                ".reel-page__comments-list",
              ).innerHTML += commentLayout(comment);
            });

            slideIndex.comments.data.forEach((comment) => {
              rightSide.querySelector(
                ".reel-desktop__comments-list",
              ).innerHTML += commentLayout(comment);
            });
          }

          autosize(document.querySelector(".reel-desktop__comments-input"));

          fullHeightMobileReelTags = getMobileReelTagsHeight();

          if (activeSlide.querySelector(".reel-page__categories-list")) {
            activeSlide.querySelector(
              ".reel-page__categories-list",
            ).style.maxHeight = "44px";

            resizeMobileReelTags();
          }

          activeSlide.querySelector("video").addEventListener(
            "playing",
            function () {
              if (this.readyState >= 3) {
                if (!applePlatform) {
                  const volumeImg = activeSlide.querySelector(
                    ".reel-page__volume-img",
                  );

                  if (volumeState) {
                    this.muted = false;
                    volumeImg.src = `${assets_url}/images/player/volume-high.svg`;
                  } else {
                    this.muted = true;
                    volumeImg.src = `${assets_url}/images/player/volume-mute.svg`;
                  }
                }

                const preloader = document.querySelector(
                  ".reel-page__preloader-wrapper",
                );

                if (preloader) {
                  preloader.remove();
                }

                const timeline = activeSlide.querySelector(
                    ".reel-page__timeline",
                  ),
                  currentTime = activeSlide.querySelector(
                    ".reel-page__control-time",
                  );

                timeline.max = Math.floor(this.duration);

                if (!/firefox/.test(navigator.userAgent.toLowerCase())) {
                  timeline.style.background =
                    "linear-gradient(to right, #5EF2E3 0%, #5EF2E3 0%, rgba(0, 0, 0, 0.25) 0%, rgba(0, 0, 0, 0.25) 100%);";
                }

                this.addEventListener("timeupdate", function () {
                  if (this.currentTime > Math.floor(this.duration)) {
                    this.currentTime = 0;
                  }

                  timeline.value = this.currentTime;
                  currentTime.textContent = createTime(this.currentTime);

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
                  activeSlide.querySelector("video").currentTime = this.value;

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
              }
            },
            { once: true },
          );
        }

        window.addEventListener("resize", () => {
          if (window.innerWidth < 1024 && window.innerWidth > 550) {
            const activeSlideHeight = window
              .getComputedStyle(activeSlide)
              .height.replace("px", "");
            document.querySelector(".reel-page__dropup-list").style.maxHeight =
              activeSlideHeight - (activeSlideHeight / 100) * 50 + "px";
          } else if (window.innerWidth < 551) {
            document.querySelector(".reel-page__dropup-list").style.maxHeight =
              window.innerHeight - 58 - 81 - 56 - 48 + "px";
          } else {
            document
              .querySelector(".reel-page__dropup-list")
              .removeAttribute("style");
          }
        });

        dataSrc();
        nextLoad();
        document
          .querySelector(".reel-page__button-play")
          .addEventListener("click", playToggle);

        if (!mobilePlatform) {
          document
            .querySelector(".reel-page__reel-video")
            .addEventListener("click", playToggle);
        }

        document
          .querySelector(".reel-page__control-volume")
          .addEventListener("click", volumeToggle);
        document
          .querySelector(".reel-page__comments-list")
          .addEventListener("scroll", commentsScroll);

        if (document.querySelector(".reel-desktop__load-more")) {
          document
            .querySelector(".reel-desktop__load-more")
            .addEventListener("click", commentsClick);
        }

        document
          .querySelector(".reel-page__timeline")
          .addEventListener("input", reelHideOpenControl);

        if (!mobilePlatform) {
          document
            .querySelector(".reel-page__reel-video")
            .addEventListener("mousemove", reelHideOpenControl);
        } else {
          document
            .querySelector(".reel-page__reel-video")
            .addEventListener("click", reelHideOpenControl);
        }

        reelPage.addEventListener("click", likeClick, false);
        reelPage.addEventListener("click", bookmarkClick, false);
        reelPage.addEventListener("click", reelShare, false);
        reelPage.addEventListener("click", commentSendClick, false);
        reelPage.addEventListener("click", followClick, false);

        if (document.querySelector(".reel-page__categories-more")) {
          document
            .querySelector(".reel-page__categories-more")
            .addEventListener(
              "click",
              () => {
                showHideMobileReelTags();
              },
              false,
            );
        }
        window.addEventListener("resize", resizeMobileReelTags, false);
        window.addEventListener(
          "orientationchange",
          resizeMobileReelTags,
          false,
        );

        sw.on("slideChange", () => {
          setTimeout(() => {
            startCommentsScrollPage = 2;
            (activeSlide = document.querySelector(".swiper-slide-active")),
              (prev = document.querySelector(".swiper-slide-prev")),
              (next = document.querySelector(".swiper-slide-next"));

            document
              .querySelector(".reel-page__button-play")
              .removeEventListener("click", playToggle);

            document
              .querySelector(".reel-page__reel-video")
              .removeEventListener("click", playToggle);

            document
              .querySelector(".reel-page__control-volume")
              .removeEventListener("click", volumeToggle);
            document
              .querySelector(".reel-page__comments-list")
              .removeEventListener("scroll", commentsScroll);

            if (document.querySelector(".reel-desktop__load-more")) {
              document
                .querySelector(".reel-desktop__load-more")
                .removeEventListener("click", commentsClick);
            }

            document
              .querySelector(".reel-page__timeline")
              .removeEventListener("input", reelHideOpenControl);

            if (!mobilePlatform) {
              document
                .querySelector(".reel-page__reel-video")
                .removeEventListener("mousemove", reelHideOpenControl);
            } else {
              document
                .querySelector(".reel-page__reel-video")
                .removeEventListener("click", reelHideOpenControl);
            }

            reelPage.removeEventListener("click", likeClick, false);
            reelPage.removeEventListener("click", bookmarkClick, false);
            reelPage.removeEventListener("click", reelShare, false);
            reelPage.removeEventListener("click", commentSendClick, false);
            reelPage.removeEventListener("click", followClick, false);

            if (document.querySelector(".reel-page__categories-more")) {
              document
                .querySelector(".reel-page__categories-more")
                .removeEventListener(
                  "click",
                  () => {
                    showHideMobileReelTags();
                  },
                  false,
                );
            }
            window.removeEventListener("resize", resizeMobileReelTags, false);
            window.removeEventListener(
              "orientationchange",
              resizeMobileReelTags,
              false,
            );

            dataSrc();
            nextLoad();
            document
              .querySelector(".reel-page__button-play")
              .addEventListener("click", playToggle);

            if (!mobilePlatform) {
              document
                .querySelector(".reel-page__reel-video")
                .addEventListener("click", playToggle);
            }

            document
              .querySelector(".reel-page__control-volume")
              .addEventListener("click", volumeToggle);
            document
              .querySelector(".reel-page__comments-list")
              .addEventListener("scroll", commentsScroll);

            if (document.querySelector(".reel-desktop__load-more")) {
              document
                .querySelector(".reel-desktop__load-more")
                .addEventListener("click", commentsClick);
            }

            document
              .querySelector(".reel-page__timeline")
              .addEventListener("input", reelHideOpenControl);

            if (!mobilePlatform) {
              document
                .querySelector(".reel-page__reel-video")
                .addEventListener("mousemove", reelHideOpenControl);
            } else {
              document
                .querySelector(".reel-page__reel-video")
                .addEventListener("click", reelHideOpenControl);
            }

            reelPage.addEventListener("click", likeClick, false);
            reelPage.addEventListener("click", bookmarkClick, false);
            reelPage.addEventListener("click", reelShare, false);
            reelPage.addEventListener("click", commentSendClick, false);
            reelPage.addEventListener("click", followClick, false);

            if (document.querySelector(".reel-page__categories-more")) {
              document
                .querySelector(".reel-page__categories-more")
                .addEventListener(
                  "click",
                  () => {
                    showHideMobileReelTags();
                  },
                  false,
                );
            }
            window.addEventListener("resize", resizeMobileReelTags, false);
            window.addEventListener(
              "orientationchange",
              resizeMobileReelTags,
              false,
            );
          });
        });
      },
    )
    .catch((error) => {
      document.querySelector(".reel-page-preloader").textContent =
        "Something went wrong... Please, try to reload page.";
    });
};

export default reelSlider;
