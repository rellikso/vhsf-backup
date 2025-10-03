import {
  customSelect,
  LiveVideosThumbnails,
  regularSlider,
  Request,
} from "../../../scripts";
import { DarkOverlay } from "../components";
import { ModalStatus, Preloader } from "../services";

class VideosPage {
  #body = document.body;
  #page = null;
  #leftSide = null;
  #rightSide = null;
  #params = {
    created_at: null,
    duration: null,
    resolution: null,
    orderby: null,
  };
  #url = {
    nodeType: null,
    slug: null,
  };
  #bodyOverflowClass = "videos-page__body-overflow";
  #mobileFilterClass = "videos-page__mobile-filter";
  #mobileLeftCloseClass = "videos-page__mobile-left-close";
  #mobileOptionClass = "videos-page__mobile-option";
  #mobileOptionSelectedClass = `${this.#mobileOptionClass}--selected`;
  #leftClass = "videos-page__left";
  #leftOtherClass = `${this.#leftClass}-other`;
  #leftSlugClass = `.${this.#leftClass}-slug`;
  #videosPagePeriodSelectId = "videosPagePeriodSelect";
  #videosPageSortSelectId = "videosPageSortSelect";
  #videosSortsTechnicalNames = {
    createdAt: "created_at",
    likesPercent: "likes_percent",
    views: "views",
    duration: "duration",
    random: "random",
  };
  #videosSortsDisplayingNames = {
    createdAt: "newest",
    likesPercent: "top-rated",
    views: "popular",
    duration: "longest",
    random: "random",
  };
  #absoluteLoadingErrorPosition = true;
  #absoluteLoading = new ModalStatus().loading(
    this.#absoluteLoadingErrorPosition,
  );
  #absoluteError = new ModalStatus().error(this.#absoluteLoadingErrorPosition);
  #filterAbortController = null;
  #filterSearchTimeout = null;
  #filterErrorTimeout = null;

  constructor() {
    this.#init();
  }

  #getParams(className, duration = false) {
    const params = document.querySelectorAll(className);
    let checkParam = "";

    params.forEach((param) => {
      if (param.checked) {
        checkParam += param.value + (duration ? "-" : "");
      }
    });

    return checkParam;
  }

  #resize = () => {
    const filterMenu = document.querySelector(
      ".videos-page__mobile-scrollable",
    );

    if (window.innerWidth < 1024) {
      filterMenu.style.height = `${window.innerHeight - 161}px`;
    } else {
      new DarkOverlay().remove();
      this.#page.removeAttribute("style");
      this.#leftSide.removeAttribute("style");
      filterMenu.removeAttribute("style");
      this.#body.classList.remove(this.#bodyOverflowClass);
    }
  };

  #mobileMenuHeight() {
    this.#resize();

    window.removeEventListener("resize", this.#resize, false);
    window.removeEventListener("orientationchange", this.#resize, false);
    window.addEventListener("resize", this.#resize, false);
    window.addEventListener("orientationchange", this.#resize, false);
  }

  #openCloseMobileMenu() {
    this.#rightSide.addEventListener("click", (e) => {
      const target = e.target;

      if (
        target &&
        (target.classList.contains(this.#mobileFilterClass) ||
          target.closest(`.${this.#mobileFilterClass}`))
      ) {
        this.#page.style.zIndex = 101;
        new DarkOverlay().add();
        this.#leftSide.style.bottom = 0;
        this.#body.classList.add(this.#bodyOverflowClass);
      }
    });

    this.#leftSide.addEventListener("click", (e) => {
      const target = e.target;

      if (
        target &&
        (target.classList.contains(this.#mobileLeftCloseClass) ||
          target.closest(`.${this.#mobileLeftCloseClass}`))
      ) {
        this.#page.removeAttribute("style");
        new DarkOverlay().remove();
        this.#leftSide.style.bottom = "-100%";
        this.#body.classList.remove(this.#bodyOverflowClass);
      }
    });
  }

  #bodyParams() {
    let urlParams = "";

    for (let key in this.#params) {
      if (this.#params[key]) {
        if (key === this.#videosSortsTechnicalNames.createdAt) {
          urlParams +=
            this.#params[key] === "all_time" ? "" : `/${this.#params[key]}`;
        } else if (key === this.#videosSortsTechnicalNames.duration) {
          urlParams +=
            this.#params[key].length > 1
              ? `/${this.#params[key].slice(0, this.#params[key].length - 1)}`
              : "";
        } else {
          urlParams += `/${this.#params[key]}`;
        }
      }
    }

    return urlParams;
  }

  #comparisonSelectOptionsValue(value) {
    switch (value) {
      case this.#videosSortsTechnicalNames.createdAt:
        return this.#videosSortsDisplayingNames.createdAt;
      case this.#videosSortsTechnicalNames.likesPercent:
        return this.#videosSortsDisplayingNames.likesPercent;
      case this.#videosSortsTechnicalNames.random:
        return this.#videosSortsDisplayingNames.random;
      case this.#videosSortsTechnicalNames.duration:
        return this.#videosSortsDisplayingNames.duration;
      case this.#videosSortsTechnicalNames.views:
        return this.#videosSortsDisplayingNames.views;
    }
  }

  #mobileSort() {
    const options = this.#page.querySelectorAll(`.${this.#mobileOptionClass}`);

    options.forEach((option) => {
      option.classList.remove(this.#mobileOptionSelectedClass);

      if (
        this.#params.orderby ===
        this.#comparisonSelectOptionsValue(option.getAttribute("data-id"))
      ) {
        option.classList.add(this.#mobileOptionSelectedClass);
      }
    });
  }

  #categoriesFilter() {
    const filter = document.querySelector("#catTagsListFilter");

    if (filter) {
      const filteredItemsContainer = document.querySelector(
        "#categoriesFilteredItemsContainer",
      );
      const filteredItems = document.querySelector("#categoriesFilteredItems");

      filter.addEventListener("keyup", (e) => {
        if (e.key !== "Tab" && e.key !== "Enter") {
          clearTimeout(this.#filterSearchTimeout);
          clearTimeout(this.#filterErrorTimeout);

          if (this.#filterAbortController) {
            this.#filterAbortController.abort();
          }

          this.#filterAbortController = new AbortController();

          this.#filterSearchTimeout = setTimeout(async () => {
            filteredItemsContainer.append(this.#absoluteLoading);

            const { ok, data } = await Request.get({
              url: "/api/cattags/list",
              params: {
                filter: e.target.value,
                initiator: "catTagsListFilter",
                withInputs,
                id: nodeId,
                type: nodeType,
              },
              signal: this.#filterAbortController.signal,
            });

            if (ok) {
              filteredItems.innerHTML = data;
              this.#absoluteLoading.remove();
            } else {
              this.#absoluteLoading.remove();

              if (data.message !== "canceled") {
                filteredItemsContainer.append(this.#absoluteError);

                this.#filterErrorTimeout = setTimeout(() => {
                  this.#absoluteError.remove();
                }, 3000);
              }
            }
          }, 1000);
        }
      });
    }
  }

  async #dynamicChangeContent() {
    const activeTabId = document.querySelector(".videos-page__tab--active").id;

    new Preloader().regular(this.#body);
    this.#body.style.paddingRight = `${+window.innerWidth - +document.documentElement.clientWidth}px`;
    this.#body.classList.add(this.#bodyOverflowClass);

    let metaDescriptionContent = document.querySelector(
      'meta[name="description"]',
    );
    let metaKeywordsContent = document.querySelector('meta[name="keywords"]');
    let title = document.querySelector("title");

    const searchPath = location.pathname.split("/");
    const categoryUrl = `/${this.#url.nodeType}/${this.#url.slug ? this.#url.slug : ""}${
      activeTabId === "all" ? "" : "/" + activeTabId
    }${this.#bodyParams()}?nodetype=${this.#url.nodeType}`;
    const allUrl = `${activeTabId === "all" ? "" : "/" + activeTabId}${
      searchPath[1] === "search"
        ? `/${searchPath[1]}/${
            searchPath[2] === "videos" || searchPath[2] === "reels"
              ? `${searchPath[2]}/${searchPath[3]}`
              : searchPath[2]
          }`
        : ""
    }${this.#bodyParams()}?nodetype=all`;
    const address = this.#url.nodeType === "all" ? allUrl : categoryUrl;

    const { ok, data } = await Request.get({ url: address });

    if (ok) {
      this.#leftSide.innerHTML = data.left_side;
      this.#rightSide.innerHTML = data.html;

      document
        .querySelector(`#${this.#videosPagePeriodSelectId}`)
        .querySelectorAll("option")
        .forEach((option) => {
          option.selected = false;
          if (option.value === this.#params.created_at) {
            option.selected = true;
          }
        });
      document
        .querySelector(`#${this.#videosPageSortSelectId}`)
        .querySelectorAll("option")
        .forEach((option) => {
          option.selected = false;
          if (
            this.#comparisonSelectOptionsValue(option.value) ===
            this.#params.orderby
          ) {
            option.selected = true;
          }
        });

      this.#mobileSort();
      this.#categoriesFilter();
      [
        `#${this.#videosPagePeriodSelectId}`,
        `#${this.#videosPageSortSelectId}`,
      ].forEach(customSelect);
      regularSlider({
        slider: ".swiper-reels-template--big",
        buttonNext: ".reels-pagination-button--big-next",
        buttonPrevious: ".reels-pagination-button--big-prev",
        space: 24,
      });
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
      ].forEach((thumbnail) => new LiveVideosThumbnails(thumbnail));
      new Preloader().remove();

      if (window.innerWidth > 1023) {
        this.#body.classList.remove(this.#bodyOverflowClass);
      } else {
        this.#mobileMenuHeight();

        if (
          !this.#leftSide.getAttribute("style") ||
          +this.#leftSide
            .getAttribute("style")
            .replace("bottom: ", "")
            .replace("px;", "") !== 0
        ) {
          this.#body.classList.remove(this.#bodyOverflowClass);
        }
      }
      this.#body.removeAttribute("style");

      title.textContent = data.meta_title;
      metaDescriptionContent.setAttribute("content", data.meta_description);
      metaKeywordsContent.setAttribute("content", data.meta_keywords);
    } else {
      loader.remove();
      this.#body.classList.remove(this.#bodyOverflowClass);
      this.#body.removeAttribute("style");
    }
  }

  #choiceParams() {
    this.#leftSide.addEventListener("click", (e) => {
      const target = e.target;

      if (target && target.classList.contains(this.#leftOtherClass)) {
        if (target.name === this.#videosSortsTechnicalNames.createdAt) {
          this.#params.created_at = target.value;
        }

        if (target.name === this.#videosSortsTechnicalNames.duration) {
          this.#params.duration = "";
          document
            .querySelectorAll("input[type='checkbox']")
            .forEach((input) => {
              if (input.checked) {
                this.#params.duration += input.value + "-";
              }
            });
        }

        if (target.name === "resolution") {
          this.#params.resolution = target.value;
        }

        this.#dynamicChangeContent();
      }

      if (target && target.classList.contains("videos-page__reset")) {
        const path = location.pathname;

        if (path.lastIndexOf("reels") >= 0) {
          location.href = "/reels";
        } else if (path.lastIndexOf("videos") >= 0) {
          location.href = "/videos";
        } else {
          location.href = "/page/2";
        }
      }
    });
  }

  #checkedCategories() {
    const categoriesRadios = document.querySelectorAll(
      ".videos-page__left-radio",
    );

    categoriesRadios.forEach((radio) => {
      if (radio.checked) {
        const inputsWrapperTarget = radio.closest(
          ".videos-page__inputs-wrapper",
        );

        this.#url.nodeType = inputsWrapperTarget.querySelector(
          ".videos-page__left-nodetype",
        ).value;
        this.#url.slug = inputsWrapperTarget.querySelector(this.#leftSlugClass)
          ? inputsWrapperTarget.querySelector(this.#leftSlugClass).value
          : null;
      }
    });
  }

  #renameSelectOptionsValue(value) {
    switch (value) {
      case this.#videosSortsTechnicalNames.createdAt:
        this.#params.orderby = this.#videosSortsDisplayingNames.createdAt;
        break;
      case this.#videosSortsTechnicalNames.likesPercent:
        this.#params.orderby = this.#videosSortsDisplayingNames.likesPercent;
        break;
      case this.#videosSortsTechnicalNames.random:
        this.#params.orderby = this.#videosSortsDisplayingNames.random;
        break;
      case this.#videosSortsTechnicalNames.duration:
        this.#params.orderby = this.#videosSortsDisplayingNames.duration;
        break;
      case this.#videosSortsTechnicalNames.views:
        this.#params.orderby = this.#videosSortsDisplayingNames.views;
        break;
    }
  }

  #changeSorts() {
    this.#rightSide.addEventListener("change", (e) => {
      const target = e.target;

      if (target && target.id === this.#videosPageSortSelectId) {
        this.#renameSelectOptionsValue(target.value);
        this.#dynamicChangeContent();
      }

      if (target && target.id === this.#videosPagePeriodSelectId) {
        this.#params.created_at = target.value;
        this.#dynamicChangeContent();
      }
    });

    this.#rightSide.addEventListener("click", (e) => {
      const target = e.target;

      if (target && target.classList.contains(this.#mobileOptionClass)) {
        this.#renameSelectOptionsValue(target.getAttribute("data-id"));
        this.#dynamicChangeContent();
      }
    });
  }

  #init() {
    this.#page = document.querySelector(".videos-page");
    this.#leftSide = document.querySelector(`.${this.#leftClass}`);
    this.#rightSide = document.querySelector(".videos-page__right");

    if (this.#page) {
      this.#params = {
        created_at: document.querySelector(`#${this.#videosPagePeriodSelectId}`)
          .value,
        duration: this.#getParams(
          `.${this.#leftOtherClass}[name="duration"]`,
          true,
        ),
        resolution: this.#getParams(
          `.${this.#leftOtherClass}[name="resolution"]`,
        ),
        orderby: document.querySelector(`#${this.#videosPageSortSelectId}`)
          .value,
      };
      this.#url = {
        nodeType: null,
        slug: null,
      };

      [
        `#${this.#videosPagePeriodSelectId}`,
        `#${this.#videosPageSortSelectId}`,
      ].forEach(customSelect);
      this.#renameSelectOptionsValue(this.#params.orderby);
      this.#changeSorts();

      const currentPathnameSplit = location.pathname.split("/");
      if (currentPathnameSplit[1] === "tags") {
        this.#url.nodeType = currentPathnameSplit[1];
        this.#url.slug = currentPathnameSplit[2];
      }

      this.#mobileMenuHeight();
      this.#openCloseMobileMenu();
      this.#choiceParams();
      this.#checkedCategories();
      this.#mobileSort();
      this.#categoriesFilter();
    }
  }
}

export default VideosPage;
