export const slide = (index, id, page) => {
  const div = document.createElement("div");
  div.classList.add("swiper-slide");
  div.setAttribute("data-reel", id);
  div.setAttribute("data-page", page);
  div.setAttribute("data-index", index);

  return div;
};

export const innerSlideLayout = (reel, user) => {
  const layout = `
    <div class="reel-page__reel-container">
      <div class="reel-page__reel" oncontextmenu="return false;">
        <button class="reel-page__button-play" data-visible="true" disabled>
          <img class="reel-page__play-img" src="${assets_url}/images/player/pause.svg" alt="Pause icon">
        </button>
        <video class="reel-page__reel-video" src=${
          reel.path
        } type="video/mp4" preload="auto" autoplay playsinline loop muted></video>
        <div class="reel-page__reel-info">
          ${
            reel.author
              ? `
                  <div class="reel-page__reel-author reel-page__reel-info--hide">
                    <div class="reel-page__avatar">
                      <img src=${reel.author.avatar} alt=${reel.author.name} avatar>
                    </div>
                    <div class="reel-page__reel-name">
                      <img src="${assets_url}/images/verified.svg" alt="Verified icon">
                      <a class="interactive-link--regular" href="/author/${reel.author.slug}">
                        ${reel.author.name}
                      </a>
                    </div>
                    ${
                      reel.author.id === user.id
                        ? ""
                        : `
                            <button
                              class="reel-page__reel-follow${
                                user.id ? " reel-follow" : " reel-unauthorized"
                              }"
                              type="button"
                              data-id="${
                                reel.author.slug.split("-")[
                                  reel.author.slug.split("-").length - 1
                                ]
                              }"
                            >
                              ${reel.following ? "Following" : "Follow"}
                            </button>
                          `
                    }
                  </div>
                `
              : `
                  <div class="reel-page__reel-author reel-page__reel-info--hide">
                    <div class="reel-page__avatar">
                      <img src="${assets_url}/images/anonymous.svg" alt="Anonymous avatar">
                    </div>
                    <h2 class="reel-page__reel-name">Anonymous</h2>
                  </div>
                `
          }
          ${
            reel.title && reel.title != "$nbsp;"
              ? `
                  <p class="reel-page__reel-title reel-page__reel-info--hide">
                    ${reel.title}
                  </p>
                `
              : ""
          }
          ${
            reel.tags.length > 0
              ? `
                  <div class="reel-page__categories reel-page__reel-info--hide">
                    <ul class="reel-page__categories-list"></ul>
                    <button class="reel-page__categories-more" type="button">more</button>
                  </div>
                `
              : ""
          }
          <div class="reel-page__control">
            <button class="reel-page__control-volume">
              <img class="reel-page__volume-img" src="${assets_url}/images/player/volume-mute.svg" alt="Volume icon">
            </button>
            <input class="reel-page__timeline" type="range" min="0" max="1" step="1" value="0">
            <p class="reel-page__control-time"></p>
          </div>
        </div>
        <div class="reel-page__reel-side">
          <button class="reel-page__reel-button reel-page__reel-button--like${
            reel.liked ? " reel-mobile-selected--like" : ""
          }" type="button">
            <div class="reel-page__reel-img">
              <svg width="24" height="24" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M3.5 7.5H0.5V15.5H3.5V7.5Z" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M5.5 15.5H12.4C12.855 15.4999 13.2963 15.3447 13.6512 15.06C14.0061 14.7753 14.2533 14.3781 14.352 13.934L15.463 8.934C15.5281 8.64133 15.5265 8.33778 15.4584 8.04579C15.3903 7.75381 15.2574 7.48088 15.0696 7.24717C14.8818 7.01347 14.6439 6.82498 14.3734 6.69565C14.1029 6.56632 13.8068 6.49945 13.507 6.5H9.5V2.5C9.5 1.96957 9.28929 1.46086 8.91421 1.08579C8.53914 0.710714 8.03043 0.5 7.5 0.5L5.5 6.5" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
            </div>
            <span class="reel-like-counter">${reel.likes}</span>
            <div class="${
              user.id ? "reel-like" : "reel-display reel-unauthorized"
            }"></div>
          </button>
          <button class="reel-page__reel-button reel-page__reel-button--bookmark${
            reel.favorite ? " reel-mobile-selected--bookmark" : ""
          }" type="button">
            <div class="reel-page__reel-img">
              <svg width="20" height="24" viewBox="0 0 12 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M0.5 15.5L6 11.5L11.5 15.5V2C11.5 1.172 10.828 0.5 10 0.5H2C1.172 0.5 0.5 1.172 0.5 2V15.5Z" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M6 4.5V8.5" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M4 6.5H8" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
            </div>
            <span class="reel-bookmark-counter">${reel.favorites}</span>
            <div class="${
              user.id ? "reel-bookmark" : "reel-display reel-unauthorized"
            }"></div>
          </button>
          <button class="reel-page__reel-button" type="button">
            <div class="reel-page__reel-img">
              <img src="${assets_url}/images/comments-list.svg" alt="Comments icon">
            </div>
            <span class="reel-comments-number">${reel.num_comments}</span>
            <div class="reel-mobile-comments"></div>
          </button>
          ${
            location.pathname.split("/")[1] !== "account"
              ? `
                  <button class="reel-page__reel-button" type="button">
                    <div class="reel-page__reel-img">
                      <img src="${assets_url}/images/share-icon-white.svg" alt="Share icon">
                    </div>
                    Share
                    <div class="reel-mobile-share"></div>
                  </button>
                `
              : ""
          }
          <button class="reel-page__reel-button" type="button">
            <div class="reel-page__reel-img">
              <img src="${assets_url}/images/horizontal-dots-white.svg" alt="Dots icon">
            </div>
            <div class="reel-mobile-other"></div>
          </button>
          ${
            reel.pornstars.length > 0
              ? `
                <button class="reel-page__reel-button reel-page__reel-pornstars" type="button">
                  ${
                    reel.pornstars.length > 1
                      ? `
                          <div class="reel-page__avatar reel-page__avatar--small reel-page__reel-pornstar reel-page__reel-pornstar--left">
                            <img src=${reel.pornstars[0].avatar} alt=${reel.pornstars[0].name} avatar>
                          </div>
                          <div class="reel-page__avatar reel-page__avatar--small reel-page__reel-pornstar reel-page__reel-pornstar--right">
                            <img src=${reel.pornstars[1].avatar} alt=${reel.pornstars[1].name} avatar>
                          </div>
                        `
                      : `
                          <div class="reel-page__avatar reel-page__avatar--small reel-page__reel-pornstar reel-page__reel-pornstar--middle">
                            <img src=${reel.pornstars[0].avatar} alt=${reel.pornstars[0].name} avatar>
                          </div>
                        `
                  }
                  <div class="reel-mobile-pornstars"></div>
                </button>
              `
              : ""
          }
        </div>
        <div class="reel-page__dropup reel-page__dropup--comments">
          <div class="reel-page__dropup-top">
            <p>
              <span class="reel-comments-number">${reel.num_comments}</span>
              comments
            </p>
            <button class="reel-page__dropup-close">
              <img class="reel-page__close-img" src="${assets_url}/images/cross-mini.svg" alt="Cross icon">
              <div class="reel-page__dropup-close--display reel-page__dropup-close--comments"></div>
            </button>
          </div>
          <div class="reel-page__dropup-middle">
            <ul class="reel-page__comments-list reel-page__dropup-list"></ul>
          </div>
          <div class="reel-page__comments-bottom">
            ${
              user.id
                ? `
                    <div class="reel-page__avatar">
                      <img src="${user.avatar}" alt="${user.name} avatar">
                    </div>
                  `
                : `
                    <div class="reel-page__avatar">
                      <img src="${assets_url}/images/anonymous.svg" alt="Anonymous avatar">
                    </div>
                  `
            }
            <div class="reel-page__comments-write">
              <input class="reel-page__comments-input" type="text" placeholder="Tell us what you think...">
              <button class="regular-button regular-button--light reel-page__comments-send">
                <img class="reel-page__send-img" src="${assets_url}/images/send.svg" alt="Paper plane icon">
                <div class="${
                  user.id
                    ? "reel-comment-send"
                    : "reel-display reel-unauthorized"
                }"></div>
              </button>
            </div>
          </div>
        </div>
        <div class="reel-page__dropup reel-page__dropup--share">
          <div class="reel-page__dropup-top">
            <h3>Share</h3>
            <button class="reel-page__dropup-close">
              <img class="reel-page__close-img" src="${assets_url}/images/cross-mini.svg" alt="Cross icon">
              <div class="reel-page__dropup-close--display reel-page__dropup-close--share"></div>
            </button>
          </div>
          <div class="reel-page__dropup-middle">
            <ul class="reel-page__share-list reel-page__dropup-list">
              <li>
                <button type="button">
                  <img class="reel-icon-share" src="${assets_url}/images/share-icon-color.svg" alt="Share icon">
                  <img class="reel-icon-check" src="${assets_url}/images/checkmark-green-big.svg" alt="Check icon">
                  Copy link
                  <div class="reel-page__share-display reel-share"></div>
                </button>
              </li>
              <li>
                <a href="//twitter.com/share?text=${reel.title}&url=${
                  location.protocol
                }://${location.pathname}/${
                  reel.path
                }" target="_blank" rel="noopener noreferrer nofollow">
                  <img src="${assets_url}/images/x_twitter-icon-color.svg" alt="X/Twitter icon">
                  Twitter
                </a>
              </li>
              <li>
                <a href="//www.reddit.com/submit?url=${location.protocol}://${
                  location.pathname
                }/${reel.path}&title=${
                  reel.title
                }" target="_blank" rel="noopener noreferrer nofollow">
                  <img src="${assets_url}/images/reddit-icon-color.svg" alt="Reddit icon">
                  Reddit
                </a>
              </li>
            </ul>
          </div>
        </div>
        <div class="reel-page__dropup reel-page__dropup--pornstars">
          <div class="reel-page__dropup-top">
            <h3>Pornstars</h3>
            <button class="reel-page__dropup-close">
              <img class="reel-page__close-img" src="${assets_url}/images/cross-mini.svg" alt="Cross icon">
              <div class="reel-page__dropup-close--display reel-page__dropup-close--pornstars"></div>
            </button>
          </div>
          <div class="reel-page__dropup-middle">
            <ul class="reel-page__pornstars-list reel-page__dropup-list" id="reelMobilePornstars"></ul>
          </div>
        </div>
        <div class="reel-page__dropup reel-page__dropup--other">
          <div class="reel-page__dropup-top">
            <h3>Other</h3>
            <button class="reel-page__dropup-close">
              <img class="reel-page__close-img" src="${assets_url}/images/cross-mini.svg" alt="Cross icon">
              <div class="reel-page__dropup-close--display reel-page__dropup-close--other"></div>
            </button>
          </div>
          <div class="reel-page__dropup-middle">
            <ul class="reel-page__other-list reel-page__dropup-list">
              <li>
                ${
                  user.id
                    ? `
                        <a href="/create-reel/reel/${reel.slug}">
                          <img src="${assets_url}/images/reel-icon-white.svg" alt="Reel icon">
                          Create
                        </a>
                      `
                    : `
                        <button type="button">
                          <img src="${assets_url}/images/reel-icon-white.svg" alt="Reel icon">
                          Create
                          <div class="reel-display reel-unauthorized"></div>
                        </button>
                      `
                }
              </li>
              <li>
                ${
                  user.id
                    ? `
                        <a href=${reel.path} download=${reel.slug}>
                          <img src="${assets_url}/images/download-icon-white.svg" alt="Download icon">
                          Download
                        </a>
                      `
                    : `
                        <button type="button">
                          <img src="${assets_url}/images/download-icon-white.svg" alt="Download icon">
                          Download
                          <div class="reel-display reel-unauthorized"></div>
                        </button>
                      `
                }
              </li>
              <li>
                <a href="/content-removal/reel/${reel.slug}">
                  <img src="${assets_url}/images/flag-icon-white.svg" alt="Flag icon">
                  Report
                </a>
              </li>
            </ul>
          </div>
        </div>
      </div>
      <div class="reel-tablet">
        <div class="reel-tablet__wrapper">
          <button class="regular-button regular-button--dark reel-tablet__button reel-tablet__button--like${
            reel.liked ? " reel-mobile-selected--like" : ""
          }" type="button">
            <svg width="24" height="24" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M3.5 7.5H0.5V15.5H3.5V7.5Z" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
              <path d="M5.5 15.5H12.4C12.855 15.4999 13.2963 15.3447 13.6512 15.06C14.0061 14.7753 14.2533 14.3781 14.352 13.934L15.463 8.934C15.5281 8.64133 15.5265 8.33778 15.4584 8.04579C15.3903 7.75381 15.2574 7.48088 15.0696 7.24717C14.8818 7.01347 14.6439 6.82498 14.3734 6.69565C14.1029 6.56632 13.8068 6.49945 13.507 6.5H9.5V2.5C9.5 1.96957 9.28929 1.46086 8.91421 1.08579C8.53914 0.710714 8.03043 0.5 7.5 0.5L5.5 6.5" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <div class="${
              user.id ? "reel-like" : "reel-display reel-unauthorized"
            }"></div>
          </button>
          <span class="reel-like-counter">${reel.likes}</span>
        </div>
        <div class="reel-tablet__wrapper">
          <button class="regular-button regular-button--dark reel-tablet__button reel-tablet__button--bookmark${
            reel.favorite ? " reel-mobile-selected--bookmark" : ""
          }" type="button">
            <svg width="20" height="24" viewBox="0 0 12 16" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M0.5 15.5L6 11.5L11.5 15.5V2C11.5 1.172 10.828 0.5 10 0.5H2C1.172 0.5 0.5 1.172 0.5 2V15.5Z" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
              <path d="M6 4.5V8.5" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
              <path d="M4 6.5H8" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <div class="${
              user.id ? "reel-bookmark" : "reel-display reel-unauthorized"
            }"></div>
          </button>
          <span class="reel-bookmark-counter">${reel.favorites}</span>
        </div>
        <div class="reel-tablet__wrapper">
          <button class="regular-button regular-button--dark reel-tablet__button" type="button">
            <img src="${assets_url}/images/comments-list.svg" alt="Comments icon">
            <div class="reel-mobile-comments"></div>
          </button>
          <span class="reel-comments-number">${reel.num_comments}</span>
        </div>
        <div class="reel-tablet__wrapper">
          ${
            location.pathname.split("/")[1] !== "account"
              ? `
                  <button class="regular-button regular-button--dark reel-tablet__button">
                    <img src="${assets_url}/images/share-icon-white.svg" alt="Share icon">
                    <div class="reel-mobile-share"></div>
                  </button>
                  <span>Share</span>
                `
              : ""
          }
        </div>
        <div class="reel-tablet__wrapper">
          <button class="regular-button regular-button--dark reel-tablet__button" type="button">
            <img src="${assets_url}/images/horizontal-dots-white.svg" alt="Dots icon">
            <div class="reel-mobile-other"></div>
          </button>
        </div>
        ${
          reel.pornstars.length > 0
            ? `
                <div class="reel-tablet__wrapper reel-page__reel-pornstars">
                  ${
                    reel.pornstars.length > 1
                      ? `
                          <div class="reel-page__avatar reel-page__avatar--small reel-page__reel-pornstar reel-page__reel-pornstar--left">
                            <img src="${reel.pornstars[0].avatar}" alt="${reel.pornstars[0].name} avatar">
                          </div>
                          <div class="reel-page__avatar reel-page__avatar--small reel-page__reel-pornstar reel-page__reel-pornstar--right">
                            <img src="${reel.pornstars[1].avatar}" alt="${reel.pornstars[1].name} avatar">
                          </div>
                        `
                      : `
                          <div class="reel-page__avatar reel-page__avatar--small reel-page__reel-pornstar reel-page__reel-pornstar--middle">
                            <img src="${reel.pornstars[0].avatar}" alt="${reel.pornstars[0].name} avatar">
                          </div>
                        `
                  }
                  <div class="reel-mobile-pornstars"></div>
                </div>
              `
            : ""
        }
      </div>
    </div>
  `;

  return layout;
};

export const commentLayout = (comment) => {
  const layout = `
    <li class="video-page__comment">
      ${
        comment.avatar
          ? `
              <div class="video-page__avatar video-page__avatar--comments">
                <img src="${comment.avatar}" alt="${comment.name} avatar">
              </div>
            `
          : `
              <div class="video-page__avatar video-page__avatar--comments">
                <img src="${assets_url}/images/anonymous.svg" alt="Anonymous avatar">
              </div>
            `
      }
      <div class="video-page__comment-content">
        <div class="video-page__comment-author">
          <a class="interactive-link--regular video-page__comment-name" href="/author/${comment.slug}">${
            comment.name
          }</a>
          <span class="video-page__comment-date">${comment.created_ago}</span>
        </div>
        <p class="video-page__comment-text">${comment.comment}</p>
      </div>
    </li>
  `;

  return layout;
};

export const hintLayout = (computer = false) => {
  const div = document.createElement("div");
  div.classList.add("reel-page__hint");

  const innerLayout = `
    ${
      computer
        ? `<img src="${assets_url}/images/mouse.svg" alt="Mouse icon">`
        : `<img src="${assets_url}/images/hand.svg" alt="Hand icon">`
    }
  `;

  div.innerHTML = innerLayout;

  return div;
};

export const desktopLayout = (reel, user) => {
  const innerLayout = `
    <div class="reel-desktop">
      <div class="reel-desktop__author">
        <div class="reel-desktop__author-container">
          ${
            reel.author
              ? `
                  <div class="reel-page__avatar reel-page__avatar--big">
                    <img src="${reel.author.avatar}" alt="${reel.author.name} avatar">
                  </div>
                `
              : `
                  <div class="reel-page__avatar reel-page__avatar--big">
                    <img src="${assets_url}/images/anonymous.svg" alt="Anonymous avatar">
                  </div>
                `
          }
          <div class="reel-desktop__author-wrapper">
            <div>
              ${
                reel.author
                  ? `
                      <img src="${assets_url}/images/verified.svg" alt="Verified icon">
                      <a class="interactive-link--regular" href="/author/${reel.author.slug}">
                        ${reel.author.name}
                      </a>
                    `
                  : `
                      <img src="${assets_url}/images/unverified.svg" alt="Unverified icon">
                      <h2>Anonymous</h2>
                    `
              }
            </div>
            ${
              reel.author
                ? `<p>${reel.author.videos} videos • <span class="reel-followers">${reel.author.followers}</span> followers</p>`
                : ``
            }
          </div>
        </div>
        ${
          reel.author
            ? `
                ${
                  reel.author.id === user.id
                    ? ""
                    : `
                            <button class="regular-button reel-desktop__author-follow${
                              reel.following
                                ? " regular-button--dark reel-desktop__author-follow--following"
                                : " regular-button--light"
                            }${
                              user.id ? " reel-follow" : " reel-unauthorized"
                            }" type="button" data-id=${
                              reel.author.slug.split("-")[
                                reel.author.slug.split("-").length - 1
                              ]
                            }>
                              ${reel.following ? "Following" : "Follow"}
                            </button>
                          `
                }
              `
            : ``
        }
      </div>
      <div class="reel-desktop__info">
        ${reel.title && reel.title != "&nbsp;" ? `<h1>${reel.title}</h1>` : ""}
        <ul class="reel-desktop__info-parameters">
          <li>
            <img src="${assets_url}/images/like-icon.svg" alt="Like icon">
            <span class="reel-like-percent">${reel.likes_percent}%</span>
          </li>
          <li>
            <img src="${assets_url}/images/eye.svg" alt="Views icon">
            <span>${reel.views}</span>
          </li>
          <li>
            <img src="${assets_url}/images/calendar-icon.svg" alt="Calendar icon">
            <span>${reel.created_ago}</span>
          </li>
        </ul>
        <ul class="reel-desktop__info-actions">
          <li>
            <button class="regular-button regular-button--dark reel-desktop__info-action reel-desktop__info-like${
              reel.liked ? " reel-desktop-selected" : ""
            }" type="button">
              <div class="reel-desktop__info-tip">
                <div>
                  <p>
                    <strong>Like</strong>
                  </p>
                </div>
              </div>
              <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M3.5 7.5H0.5V15.5H3.5V7.5Z" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M5.5 15.5H12.4C12.855 15.4999 13.2963 15.3447 13.6512 15.06C14.0061 14.7753 14.2533 14.3781 14.352 13.934L15.463 8.934C15.5281 8.64133 15.5265 8.33778 15.4584 8.04579C15.3903 7.75381 15.2574 7.48088 15.0696 7.24717C14.8818 7.01347 14.6439 6.82498 14.3734 6.69565C14.1029 6.56632 13.8068 6.49945 13.507 6.5H9.5V2.5C9.5 1.96957 9.28929 1.46086 8.91421 1.08579C8.53914 0.710714 8.03043 0.5 7.5 0.5L5.5 6.5" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
              <span class="reel-like-counter">${reel.likes}</span>
              <div class="reel-desktop__info-display ${
                user.id ? "reel-like" : "reel-display reel-unauthorized"
              }"></div>
            </button>
          </li>
          <li>
            <button class="regular-button regular-button--dark reel-desktop__info-action reel-desktop__info-bookmark${
              reel.favorite ? " reel-desktop-selected" : ""
            }" type="button">
              <div class="reel-desktop__info-tip">
                <div>
                  <p>
                    <strong>Save</strong>
                  </p>
                </div>
              </div>
              <svg width="12" height="16" viewBox="0 0 12 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M6 4.5V8.5" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M4 6.5H8" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M0.5 15.5L6 11.5L11.5 15.5V2C11.5 1.172 10.828 0.5 10 0.5H2C1.172 0.5 0.5 1.172 0.5 2V15.5Z" stroke="white" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
              <span class="reel-bookmark-counter">${reel.favorites}</span>
              <div class="reel-desktop__info-display ${
                user.id ? "reel-bookmark" : "reel-display reel-unauthorized"
              }"></div>
            </button>
          </li>
          <li>
            <div class="regular-button regular-button--dark reel-desktop__info-menu">
              <div class="reel-desktop__info-tip">
                <div>
                  <p>
                    <strong>Share</strong>
                  </p>
                </div>
              </div>
              <img src="${assets_url}/images/share-icon-white.svg" alt="Share icon">
              <div class="reel-desktop__info-wrapper">
                <div class="reel-desktop__info-submenu reel-desktop__info-submenu--share">
                  <div>
                    <span></span>
                    <ul>
                      <li>
                        <button class="reel-desktop__info-share" type="button">
                          <img class="reel-icon-share" src="${assets_url}/images/share-icon-color.svg" alt="Share icon">
                          <img class="reel-icon-check" src="${assets_url}/images/checkmark-green-big.svg" alt="Check icon">
                          Copy link
                          <div class="reel-desktop__info-display reel-share"></div>
                        </button>
                      </li>
                      <li>
                        <a href="//twitter.com/share?text=${reel.title}&url=${
                          location.protocol
                        }://${location.pathname}/${
                          reel.path
                        }" target="_blank" rel="noopener noreferrer nofollow">
                          <img src="${assets_url}/images/x_twitter-icon-color.svg" alt="X/Twitter icon">
                          Twitter
                        </a>
                      </li>
                      <li>
                        <a href="//www.reddit.com/submit?url=${
                          location.protocol
                        }://${location.pathname}/${reel.path}&title=${
                          reel.title
                        }" target="_blank" rel="noopener noreferrer nofollow">
                          <img src="${assets_url}/images/reddit-icon-color.svg" alt="Reddit icon">
                          Reddit
                        </a>
                      </li>
                    </ul>
                  </div>
                </div>
              </div>
            </div>
          </li>
          <li>
            ${
              user.id
                ? `<a class="regular-button regular-button--dark reel-desktop__info-action" href="/create-reel/reel/${reel.slug}">`
                : '<button class="regular-button regular-button--dark reel-desktop__info-action" type="button">'
            }
              <img src="${assets_url}/images/reel-icon-white.svg" alt="Reel icon">
              Create
              ${
                user.id
                  ? ""
                  : '<div class="reel-desktop__info-display reel-unauthorized"></div>'
              }
            ${user.id ? "</a>" : "</button>"}
          </li>
          <li>
            <div class="regular-button regular-button--dark reel-desktop__info-menu">
              <img src="${assets_url}/images/horizontal-dots-white.svg" alt="Three dots icon">
              <div class="reel-desktop__info-wrapper">
                <div class="reel-desktop__info-submenu">
                  <div>
                    <span></span>
                    <ul>
                      <li>
                        ${
                          user.id
                            ? `
                              <a href=${reel.path} download=${reel.slug}>
                                <img src="${assets_url}/images/download-icon-white.svg" alt="Download icon">
                                Download
                              </a>
                            `
                            : `
                              <button type="button">
                                <img src="${assets_url}/images/download-icon-white.svg" alt="Download icon">
                                Download
                                <div class="reel-display reel-unauthorized"></div>
                              </button>
                            `
                        }
                      </li>
                      <li>
                        <a href="/content-removal/reel/${reel.slug}">
                          <img src="${assets_url}/images/flag-icon-white.svg" alt="Flag icon">
                          Report
                        </a>
                      </li>
                    </ul>
                  </div>
                </div>
              </div>
            </div>
          </li>
        </ul>
      </div>
      <div class="reel-desktop__lists">
        ${
          reel.pornstars.length > 0
            ? `
                <div class="reel-desktop__list">
                  <h2 class="reel-desktop__list-title">Pornstars</h2>
                  <ul class="reel-desktop__list-wrapper" id="reelDesktopPornstars"></ul>
                </div>
              `
            : ""
        }
        ${
          reel.categories.length > 0
            ? `
                <div class="reel-desktop__list">
                  <h2 class="reel-desktop__list-title">Categories</h2>
                  <ul class="reel-desktop__list-wrapper reel-desktop__list-wrapper--gap8 reel-desktop__list-wrapper--categories"></ul>
                </div>
              `
            : ""
        }
        ${
          reel.tags.length > 0
            ? `
                <div class="reel-desktop__list">
                  <h2 class="reel-desktop__list-title">Tags</h2>
                  <ul class="reel-desktop__list-wrapper reel-desktop__list-wrapper--gap8 reel-desktop__list-wrapper--tags"></ul>
                </div>
              `
            : ""
        }
      </div>
      ${
        reel.pornstars.length > 0 ||
        reel.categories.length > 0 ||
        reel.tags.length > 0
          ? `
              <div class="reel-desktop__showhide">
                <div class="reel-desktop__showhide-separator"></div>
                <div class="reel-desktop__showhide-line"></div>
                <button class="reel-desktop__showhide-button" type="button">
                  <img src="${assets_url}/images/arrow-down.svg" alt="Arrow icon">
                  <span>Show more</span>
                </button>
                <div class="reel-desktop__showhide-line"></div>
              </div>
            `
          : ""
      }
      <div class="reel-desktop__comments">
        <p class="reel-desktop__comments-counter">
          <span class="reel-desktop__comments-number reel-comments-number">
            ${reel.num_comments}
          </span>
          comments
        </p>
        <div class="reel-desktop__comments-writing">
          ${
            user.id
              ? `
                  <div class="reel-page__avatar reel-page__avatar--mt4">
                    <img src="${user.avatar}" alt="${user.name} avatar">
                  </div>
                `
              : `
                  <div class="reel-page__avatar reel-page__avatar--mt4">
                    <img src="${assets_url}/images/anonymous.svg" alt="Anonymous avatar">
                  </div>
                `
          }
          <div class="reel-desktop__comments-write">
            <textarea class="reel-desktop__comments-input" placeholder="Tell us what you think..." rows="1" contenteditable></textarea>
            <div class="reel-desktop__comments-pseudoinput">
              <button class="regular-button regular-button--light reel-desktop__comments-send">
                <img src="${assets_url}/images/send.svg" alt="send">
                <div class="${
                  user.id
                    ? "reel-comment-send"
                    : "reel-display reel-unauthorized"
                }"></div>
              </button>
            </div>
          </div>
        </div>
        <ul class="reel-desktop__comments-list"></ul>
        ${
          Math.ceil(reel.num_comments / reel.comments.data.length) > 1
            ? `
                <button class="reel-desktop__load-more">
                  <span></span>
                  Load more
                  <span></span>
                </button>
              `
            : ""
        }
      </div>
    </div>
  `;

  return innerLayout;
};

export const loadMoreButtonLayout = (loading) => {
  const innerLayout = `
    <span></span>
    ${
      loading
        ? `
            <div class="main-dots-animation main-dots-animation--static"></div>
          `
        : "Load more"
    }
    <span></span>
  `;

  return innerLayout;
};
