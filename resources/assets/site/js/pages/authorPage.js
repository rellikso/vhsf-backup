import { customSelect, Request } from "../../../scripts";
import FollowersModal from "../modals/followersModal";
import { SpinnerLoader } from "../services";

class AuthorPage {
  #page = document.querySelector(".author-page");
  #descriptionOpenClass = "author-page__description--open";
  #showHideOpenClass = "author-page__showhide--open";
  #showHideCloseClass = "author-page__showhide--close";
  #followUnauthorizedClass = "author-page__follow--unauthorized";
  #mobileOptionClass = "author-page__mobile-option";
  #mobileOptionSelectedClass = `${this.#mobileOptionClass}--selected`;
  #followingButtonClass = "author-page__follow--following";
  #regularButtonLightClass = "regular-button--light";
  #regularButtonDarkClass = "regular-button--dark";
  #selectClass = "author-page__select";
  #selectReelClass = `.${this.#selectClass}--reel`;
  #selectVideoClass = `.${this.#selectClass}--video`;
  #paths = {
    page: "page",
    following: "following",
    favorites: "favorites",
    videos: "videos",
    reels: "reels",
  };
  #sortTypes = {
    longest: "longest",
    top: "top-rated",
    newest: "newest",
    popular: "popular",
  };
  #descriptionHeight = 44;
  #minDescriptionLines = 2;
  #timeout = null;
  #timeoutTime = {
    following: 3000,
    description: 300,
  };

  constructor() {
    this.#init();
  }

  #descriptionAction() {
    const description = this.#page.querySelector(".author-page__description");

    if (description) {
      const button = this.#page.querySelector("#authorPageShowHide");
      const text = button.querySelector("span");

      function getHeight() {
        return Number.parseFloat(window.getComputedStyle(description).height);
      }

      let fullHeight = getHeight();

      const openClose = (close = false) => {
        if (close) {
          description.classList.remove(this.#descriptionOpenClass);
          button.classList.remove(this.#showHideOpenClass);
        } else {
          if (description.hasAttribute("style")) {
            description.removeAttribute("style");
          }
          description.classList.toggle(this.#descriptionOpenClass);
          button.classList.toggle(this.#showHideOpenClass);
        }

        if (description.classList.contains(this.#descriptionOpenClass)) {
          description.style.maxHeight = `${fullHeight}px`;
        } else {
          clearTimeout(this.#timeout);
          description.style.maxHeight = `${this.#descriptionHeight}px`;
          this.#timeout = setTimeout(() => {
            description.style.cssText = `max-height: ${this.#descriptionHeight}px; -webkit-line-clamp: ${this.#minDescriptionLines};`;
          }, this.#timeoutTime.description);
        }

        if (button.classList.contains(this.#showHideOpenClass)) {
          text.textContent = "Show less";
        } else {
          text.textContent = "Show more";
        }
      };

      const resize = () => {
        if (description.getAttribute("style")) {
          description.removeAttribute("style");
        }

        if (getHeight() > this.#descriptionHeight) {
          fullHeight = getHeight();

          button.classList.remove(this.#showHideCloseClass);

          openClose(true);
        } else {
          button.classList.add(this.#showHideCloseClass);
        }
      };

      description.style.cssText = `-webkit-line-clamp: ${this.#minDescriptionLines};`;

      resize();

      ["resize", "orientationchange"].forEach((event) =>
        window.addEventListener(event, resize, false),
      );
      button.addEventListener(
        "click",
        () => {
          openClose();
        },
        false,
      );
    }
  }

  #renameSort = (sort, type) => {
    switch (sort) {
      case `${this.#sortTypes.longest}-${type}`:
        return this.#sortTypes.longest;
      case `${this.#sortTypes.top}-${type}`:
        return this.#sortTypes.top;
      case `${this.#sortTypes.newest}-${type}`:
        return this.#sortTypes.newest;
      case `${this.#sortTypes.popular}-${type}`:
        return this.#sortTypes.popular;
      default:
        throw new Error("Unknown sort or type!");
    }
  };

  #sortAction() {
    const selects = this.#page.querySelectorAll(`.${this.#selectClass}`);
    const buttonsReel = this.#page.querySelectorAll(
      `.${this.#mobileOptionClass}[name="authorReelSort"]`,
    );
    const buttonsVideo = this.#page.querySelectorAll(
      `.${this.#mobileOptionClass}[name="authorVideoSort"]`,
    );
    const currentPath = `/${location.pathname.split("/")[1]}/${
      location.pathname.split("/")[2]
    }`;
    const pathname3 = location.pathname.split("/")[3];
    const pathname4 = location.pathname.split("/")[4];

    let videoSortIndex = 3;
    let reelSortIndex = 4;
    let videosTab = false;
    let reelsTab = false;
    let followingTab = false;
    let favoritesTab = false;

    if (pathname3 === this.#paths.page) {
      videoSortIndex = 5;
      reelSortIndex = 6;
    }

    if (
      pathname3 === this.#paths.following ||
      pathname3 === this.#paths.favorites
    ) {
      pathname3 === this.#paths.following
        ? (followingTab = true)
        : (favoritesTab = true);

      if (pathname4 === this.#paths.page) {
        videoSortIndex = 6;
        reelSortIndex = 7;
      } else {
        videoSortIndex = 4;
        reelSortIndex = 5;
      }
    }

    if (pathname3 === this.#paths.videos) {
      videosTab = true;
      if (pathname4 === this.#paths.page) {
        videoSortIndex = 6;
        reelSortIndex = 6;
      } else {
        videoSortIndex = 4;
      }
    }

    if (pathname3 === this.#paths.reels) {
      reelsTab = true;
      if (pathname4 === this.#paths.page) {
        reelSortIndex = 6;
      } else {
        reelSortIndex = 4;
      }
    }

    const selectOption = ({ sortNumber, type, element }) => {
      const sort = this.#renameSort(
        location.pathname.split("/")[sortNumber],
        type,
      );

      element.querySelectorAll("option").forEach((option) => {
        if (option.value === sort) {
          option.selected = true;
        }
      });
    };

    const selectButton = ({ sortNumber, type, element }) => {
      const sort = this.#renameSort(
        location.pathname.split("/")[sortNumber],
        type,
      );

      element.forEach((button) => {
        if (button.getAttribute("data-id") === sort) {
          button.classList.add(this.#mobileOptionSelectedClass);
        }
      });
    };

    const choiceSort = (e, className, select) => {
      const target = e.target;

      if (target && target.classList.contains(className)) {
        if (target.name === "authorReelSort") {
          let sort = location.pathname
            .split("/")
            [videoSortIndex]?.split("-")[0];
          sort = sort === "top" ? this.#sortTypes.top : sort;
          const chosenVideoSort = sort ? sort : this.#sortTypes.newest;

          if (!videosTab && !reelsTab) {
            location.href = `${currentPath}${
              followingTab
                ? `/${this.#paths.following}`
                : favoritesTab
                  ? `/${this.#paths.favorites}`
                  : ""
            }/${chosenVideoSort}-${this.#paths.videos}/${
              select ? target.value : target.getAttribute("data-id")
            }-${this.#paths.reels}`;
          }

          if (reelsTab) {
            location.href = `${currentPath}/${this.#paths.reels}/${
              select ? target.value : target.getAttribute("data-id")
            }-${this.#paths.reels}`;
          }
        } else {
          let sort = location.pathname.split("/")[reelSortIndex]?.split("-")[0];
          sort = sort === "top" ? this.#sortTypes.top : sort;
          const chosenReelSort = sort ? sort : this.#sortTypes.newest;

          if (!videosTab && !reelsTab) {
            location.href = `${currentPath}${
              followingTab
                ? `/${this.#paths.following}`
                : favoritesTab
                  ? `/${this.#paths.favorites}`
                  : ""
            }/${
              select ? target.value : target.getAttribute("data-id")
            }-${this.#paths.videos}/${chosenReelSort}-${this.#paths.reels}`;
          }

          if (videosTab) {
            location.href = `${currentPath}/${this.#paths.videos}/${
              select ? target.value : target.getAttribute("data-id")
            }-${this.#paths.videos}`;
          }
        }
      }
    };

    if (selects.length > 0) {
      if (location.pathname.split("/")[reelSortIndex]) {
        selects.forEach((select) => {
          if (select.name === "authorReelSort") {
            selectOption({
              sortNumber: reelSortIndex,
              type: this.#paths.reels,
              element: select,
            });
          } else {
            selectOption({
              sortNumber: videoSortIndex,
              type: this.#paths.videos,
              element: select,
            });
          }
        });

        if (buttonsReel.length > 0) {
          selectButton({
            sortNumber: reelSortIndex,
            type: this.#paths.reels,
            element: buttonsReel,
          });
        }

        if (buttonsVideo.length > 0) {
          selectButton({
            sortNumber: videoSortIndex,
            type: this.#paths.videos,
            element: buttonsVideo,
          });
        }
      } else {
        if (buttonsReel.length > 0) {
          buttonsReel[0].classList.add(this.#mobileOptionSelectedClass);
        }

        if (buttonsVideo.length > 0) {
          buttonsVideo[0].classList.add(this.#mobileOptionSelectedClass);
        }
      }
    }

    this.#page.addEventListener(
      "change",
      (e) => {
        choiceSort(e, this.#selectClass, true);
      },
      false,
    );
    this.#page.addEventListener(
      "click",
      (e) => {
        choiceSort(e, this.#mobileOptionClass, false);
      },
      false,
    );
  }

  #followersOpen() {
    const button = this.#page.querySelector("#authorPageFollowersButton");

    if (button) {
      button.addEventListener(
        "click",
        () => {
          new FollowersModal();
        },
        false,
      );
    }
  }

  #follow() {
    const button = this.#page.querySelector(".author-page__follow--authorized");
    const followers = document.querySelector(".author-page__author-followers");

    if (button) {
      button.addEventListener(
        "click",
        async () => {
          button.disabled = true;
          button.append(new SpinnerLoader().mini());

          const { ok, data } = await Request.post({
            url: "/follow",
            data: { author_id: button.getAttribute("data-author-id") },
          });

          if (ok) {
            if (data.result === 1) {
              button.textContent = "Following";
              button.classList.remove(this.#regularButtonLightClass);
              button.classList.add(
                this.#regularButtonDarkClass,
                this.#followingButtonClass,
              );
            } else {
              button.textContent = "Follow";
              button.classList.remove(
                this.#regularButtonDarkClass,
                this.#followingButtonClass,
              );
              button.classList.add(this.#regularButtonLightClass);
            }

            new SpinnerLoader().removeLoader();

            followers.textContent = data.count;
            button.disabled = false;
          } else {
            new SpinnerLoader().removeLoader();
            button.append(new SpinnerLoader().error());

            setTimeout(() => {
              new SpinnerLoader().removeError();
              button.disabled = false;
            }, this.#timeoutTime.following);
          }
        },
        false,
      );
    }
  }

  #login() {
    this.#page.addEventListener(
      "click",
      (e) => {
        const target = e.target;

        if (
          target &&
          (target.classList.contains(this.#followUnauthorizedClass) ||
            target.closest(`.${this.#followUnauthorizedClass}`))
        ) {
          document.querySelector("#mainLoginButton").click();
        }
      },
      false,
    );
  }

  #init() {
    if (this.#page) {
      this.#sortAction();
      if (this.#page.querySelector(this.#selectReelClass)) {
        customSelect(this.#selectReelClass);
      }
      if (this.#page.querySelector(this.#selectVideoClass)) {
        customSelect(this.#selectVideoClass);
      }
      this.#descriptionAction();
      this.#followersOpen();
      this.#follow();
      this.#login();
    }
  }
}

export default AuthorPage;
