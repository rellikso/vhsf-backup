import autosize from "autosize";
import { Request } from "../../../scripts";
import { Preloader, SpinnerLoader } from "../services";

class VideoViewPage {
  #startCommentsPage = 2;
  #timeoutTime = 3000;
  #buttonLikeSelectedClass = "video-page__button-like--selected";
  #hiddenContainerVisibleClass = "video-page__hidden-container--visible";
  #buttonCreateAuthorizedClass = "video-page__button-create--authorized";
  #buttonShareClass = "video-page__button-share";
  #buttonFollowAuthorizedClass = "video-page__author-follow--authorized";
  #buttonUnauthorizedClass = "video-page__button--unauthorized";
  #buttonMenuMobileClass = "video-page__button-menu-mobile";
  #buttonSubmenuOpenClass = "video-page__button-submenu-open";
  #buttonCommentsSendVisibleClass = "video-page__comments-send--visible";
  #regularButtonLightClass = "regular-button--light";
  #regularButtonDarkClass = "regular-button--dark";

  constructor() {
    this.#init();
  }

  #hiddenContainerAction() {
    const reels = document.querySelector(".video-page__hidden-container");
    const button = document.querySelector("#videoPageShowHide");

    if (button) {
      const arrow = button.querySelector("img");

      button.addEventListener("click", () => {
        reels.classList.toggle(this.#hiddenContainerVisibleClass);

        if (reels.classList.contains(this.#hiddenContainerVisibleClass)) {
          button.querySelector("span").textContent = "Show less";
          arrow.removeAttribute("style");
        } else {
          button.querySelector("span").textContent = "Show more";
          arrow.style.transform = "rotate(-180deg)";
        }
      });
    }
  }

  #commentSendAction(input, list) {
    let counter = document.querySelector(".video-page__comments-number");
    const button = document.querySelector(
      ".video-page__comments-send--authorized",
    );

    if (button) {
      button.addEventListener("click", async () => {
        if (input.value) {
          button.disabled = true;
          button.append(new SpinnerLoader().mini());

          const { ok, data } = await Request.post({
            url: `/getcomments/${videoId}`,
            data: {
              token: document.querySelector("meta[name='csrf-token']").content,
              comment: input.value,
            },
          });

          if (ok) {
            new SpinnerLoader().removeLoader();

            input.value = "";
            list.innerHTML = data;
            list.scrollTop = 0;
            counter.textContent = +counter.textContent + 1;
            button.disabled = false;
            button.classList.remove("video-page__comments-send--visible");
          } else {
            new SpinnerLoader().removeLoader();
            button.append(new SpinnerLoader().error());

            setTimeout(() => {
              new SpinnerLoader().removeError();
              button.disabled = false;
            }, this.#timeoutTime);
          }
        }
      });
    }
  }

  #getMoreComments(commentsList) {
    const button = document.querySelector(".video-page__comments-more");

    if (button) {
      function status(content) {
        return `
          <span></span>
          ${content}
          <span></span>
        `;
      }

      button.addEventListener("click", async (e) => {
        const target = e.target;
        target.disabled = true;
        target.innerHTML = status(
          '<div class="main-dots-animation main-dots-animation--static"></div>',
        );

        const { ok, data } = await Request.get({
          url: `/getcomments/${videoId}`,
          params: { page: this.#startCommentsPage },
        });

        if (ok) {
          commentsList.innerHTML += data;
        }

        target.disabled = false;
        target.innerHTML = status("Load more");
        this.#startCommentsPage++;

        if (this.#startCommentsPage >= lastCommentsPage) {
          button.remove();
        }
      });
    }
  }

  #createReelAction(target, page) {
    if (
      target &&
      (target.classList.contains(this.#buttonCreateAuthorizedClass) ||
        target.closest(`.${this.#buttonCreateAuthorizedClass}`))
    ) {
      document.querySelector("video").pause();
      new Preloader().unload(page);
    }
  }

  #shareVideoAction(target) {
    if (
      target &&
      (target.classList.contains(this.#buttonShareClass) ||
        target.closest(`.${this.#buttonShareClass}`))
    ) {
      navigator.clipboard.writeText(location.href).then(() => {
        const shareImg = target.querySelector(".video-page__button-img--share");
        const checkmarkImg = target.querySelector(
          ".video-page__button-img--check",
        );

        shareImg.style.display = "none";
        checkmarkImg.style.display = "block";
        target.disabled = true;

        setTimeout(() => {
          shareImg.removeAttribute("style");
          checkmarkImg.removeAttribute("style");
          target.disabled = false;
        }, this.#timeoutTime);
      });
    }
  }

  async #followAuthorAction(target) {
    if (
      target &&
      (target.classList.contains(this.#buttonFollowAuthorizedClass) ||
        target.closest(`.${this.#buttonFollowAuthorizedClass}`))
    ) {
      target.disabled = true;
      target.append(new SpinnerLoader().mini());

      const { ok, data } = await Request.post({
        url: "/follow",
        data: {
          author_id: target.getAttribute("data-author-id"),
        },
      });

      if (ok) {
        new SpinnerLoader().removeLoader();

        if (data.result == 1) {
          target.textContent = "Following";
          target.classList.remove(this.#regularButtonLightClass);
          target.classList.add(
            this.#regularButtonDarkClass,
            "video-page__author-follow--following",
          );
        }

        if (data.result == 0) {
          target.textContent = "Follow";
          target.classList.remove(
            this.#regularButtonDarkClass,
            "video-page__author-follow--following",
          );
          target.classList.add(this.#regularButtonLightClass);
        }

        const followers = document.querySelector(
          ".video-page__author-followers",
        );
        followers.textContent = data.count;
        target.disabled = false;
      } else {
        new SpinnerLoader().removeLoader();
        target.append(new SpinnerLoader().error());

        setTimeout(() => {
          new SpinnerLoader().removeError();
          target.disabled = false;
        }, this.#timeoutTime);
      }
    }
  }

  #likeOrBookmarkClick({ buttons, url, buttonClassName, like = false }) {
    if (buttons.length > 0) {
      buttons.forEach((firstLvlButton) => {
        firstLvlButton.addEventListener(
          "click",
          async (e) => {
            const target = e.target;
            const button = target.closest(buttonClassName);

            buttons.forEach((button) => {
              button.disabled = true;
              button.append(new SpinnerLoader().mini());
            });

            const { ok, data } = await Request.post({
              url,
              data: {
                video_id: button.getAttribute("data-video-id"),
                user_id: button.getAttribute("data-user-id"),
              },
            });

            if (ok) {
              buttons.forEach(() => {
                new SpinnerLoader().removeLoader();
              });

              buttons.forEach((secondLvlButton) => {
                if (data.result) {
                  secondLvlButton.classList.remove("regular-button--dark");
                  secondLvlButton.classList.add(
                    "regular-button--light",
                    this.#buttonLikeSelectedClass,
                  );
                } else {
                  secondLvlButton.classList.remove(
                    "regular-button--light",
                    this.#buttonLikeSelectedClass,
                  );
                  secondLvlButton.classList.add("regular-button--dark");
                }

                secondLvlButton.querySelector("span").textContent = data.count;
                secondLvlButton.disabled = false;
              });

              if (like) {
                const indicator = document.querySelector(
                  ".video-page__indicators--like",
                );
                indicator.textContent = `${data.percent}%`;
              }
            } else {
              buttons.forEach((button) => {
                new SpinnerLoader().removeLoader();
                button.append(new SpinnerLoader().error());
              });

              setTimeout(() => {
                buttons.forEach((button) => {
                  new SpinnerLoader().removeError();
                  button.disabled = false;
                });
              }, this.#timeoutTime);
            }
          },
          false,
        );
      });
    }
  }

  #writeCommentAction(input) {
    const button = document.querySelector(".video-page__comments-send");

    input.addEventListener(
      "input",
      (e) => {
        if (e.target.value.length > 0) {
          button.classList.add(this.#buttonCommentsSendVisibleClass);
        } else {
          button.classList.remove(this.#buttonCommentsSendVisibleClass);
        }
      },
      false,
    );
  }

  #init() {
    const page = document.querySelector(".video-page");

    if (page) {
      const commentInput = document.querySelector("#videoPageInput");
      const commentsList = document.querySelector(".video-page__comments-list");

      this.#hiddenContainerAction();
      this.#commentSendAction(commentInput, commentsList);
      this.#getMoreComments(commentsList);
      autosize(commentInput);

      const mobileSubmenu = page.querySelector(
        ".video-page__submenu-outside > div",
      );

      window.addEventListener(
        "click",
        (e) => {
          const target = e.target;

          this.#createReelAction(target, page);
          this.#shareVideoAction(target);
          this.#followAuthorAction(target);

          if (
            target &&
            (target.classList.contains(this.#buttonUnauthorizedClass) ||
              target.closest(`.${this.#buttonUnauthorizedClass}`))
          ) {
            document.querySelector("#mainLoginButton").click();
          }

          if (
            target &&
            (target.classList.contains(this.#buttonMenuMobileClass) ||
              target.closest(`.${this.#buttonMenuMobileClass}`))
          ) {
            mobileSubmenu.classList.toggle(this.#buttonSubmenuOpenClass);
          }

          if (target && !target.closest(".mobile-share")) {
            mobileSubmenu.classList.remove(this.#buttonSubmenuOpenClass);
          }
        },
        false,
      );

      const likeButtons = document.querySelectorAll(
        ".video-page__button-like--authorized",
      );
      const bookmarkButtons = document.querySelectorAll(
        ".video-page__button-bookmark--authorized",
      );

      this.#likeOrBookmarkClick({
        buttons: likeButtons,
        url: "/api/likevideo",
        buttonClassName: ".video-page__button-like--authorized",
        like: true,
      });
      this.#likeOrBookmarkClick({
        buttons: bookmarkButtons,
        url: "/api/favoritevideo",
        buttonClassName: ".video-page__button-bookmark--authorized",
      });

      this.#writeCommentAction(commentInput);
    }
  }
}

export default VideoViewPage;
