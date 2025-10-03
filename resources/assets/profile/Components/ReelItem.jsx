const ReelItem = ({
  reel,
  storagePath,
  user,
  reelTab,
  menu,
  following,
  favorites,
}) => {
  return (
    <div className="swiper-slide">
      <div
        className={`reel-template${reelTab ? " reel-template--flexible" : ""}`}
      >
        <a
          className="reel-template__top-container"
          href={`/account/reel/${reel.slug}`}
        >
          <div
            className={`reel-template__preview${
              reelTab
                ? " reel-template__preview--flexible reel-template__preview--center"
                : ""
            }`}
            data-video={storagePath + reel.reel_path}
          >
            <img
              className="reel-template__preview-img"
              src={storagePath + reel.preview}
              alt={reel.title}
            />
            <div className="regular-over-display"></div>
          </div>
        </a>
        <div className="reel-template__middle-container">
          {menu ? (
            <>
              <ul className="poster-menu poster-menu--reel">
                <li>
                  <button
                    className={`poster-menu__button poster-menu__button--authorized${
                      favorites || reel.favorite
                        ? " poster-menu__button--favorite"
                        : ""
                    }`}
                    type="button"
                    data-name="bookmark"
                    data-video-id={reel.id}
                    data-user-id={user.id}
                  >
                    <div className="poster-menu__img">
                      <svg
                        width="16"
                        height="20"
                        viewBox="0 0 12 16"
                        fill="none"
                        xmlns="http://www.w3.org/2000/svg"
                      >
                        <path
                          d="M0.5 15.5L6 11.5L11.5 15.5V2C11.5 1.172 10.828 0.5 10 0.5H2C1.172 0.5 0.5 1.172 0.5 2V15.5Z"
                          stroke="white"
                          strokeLinecap="round"
                          strokeLinejoin="round"
                        />
                        <path
                          d="M6 4.5V8.5"
                          stroke="white"
                          strokeLinecap="round"
                          strokeLinejoin="round"
                        />
                        <path
                          d="M4 6.5H8"
                          stroke="white"
                          strokeLinecap="round"
                          strokeLinejoin="round"
                        />
                      </svg>
                    </div>
                    <span>
                      {favorites || reel.favorite
                        ? "Unfavorite reel"
                        : "Favorite reel"}
                    </span>
                    <div className="poster-menu__button-display poster-menu__button-display--reel"></div>
                  </button>
                </li>
                <li>
                  <button
                    className={`poster-menu__button poster-menu__button--authorized${
                      following || reel.following
                        ? "poster-menu__button--follow"
                        : ""
                    }`}
                    type="button"
                    data-name="follow"
                    data-author-id={user.id}
                  >
                    <div className="poster-menu__img">
                      <svg
                        width="20"
                        height="20"
                        viewBox="0 0 16 16"
                        fill="none"
                        xmlns="http://www.w3.org/2000/svg"
                      >
                        <path
                          d="M2.562 10C1.93708 10.3461 1.41625 10.8533 1.05363 11.4688C0.691016 12.0843 0.499851 12.7856 0.5 13.5V15.5H15.5V13.5C15.5001 12.7856 15.309 12.0843 14.9464 11.4688C14.5838 10.8533 14.0629 10.3461 13.438 10"
                          stroke="white"
                          strokeLinecap="round"
                          strokeLinejoin="round"
                        />
                        <path
                          d="M11.5 4C11.5 2.067 9.933 0.5 8 0.5C6.067 0.5 4.5 2.067 4.5 4V6C4.5 7.933 6.067 9.5 8 9.5C9.933 9.5 11.5 7.933 11.5 6V4Z"
                          stroke="white"
                          strokeLinecap="round"
                          strokeLinejoin="round"
                        />
                      </svg>
                    </div>
                    <span>
                      {following || reel.following
                        ? "Unsubscribe to user"
                        : "Subscribe to user"}
                    </span>
                    <div className="poster-menu__button-display"></div>
                  </button>
                </li>
                <li>
                  <button
                    className="poster-menu__button poster-menu__button--authorized"
                    type="button"
                    data-name="share"
                  >
                    <div className="poster-menu__img">
                      <img
                        className="poster-menu__img-share"
                        src={`${assets_url}/images/share-icon-white.svg`}
                        alt="share"
                      />
                      <img
                        className="poster-menu__img-checkmark"
                        src={`${assets_url}/images/checkmark-icon-green.svg`}
                        alt="checkmark"
                      />
                    </div>
                    Share
                    <div className="poster-menu__button-display"></div>
                  </button>
                </li>
                <li>
                  <a
                    className="poster-menu__button"
                    href={`/create-reel/reel/${reel.slug}`}
                  >
                    <div className="poster-menu__img">
                      <img
                        src={`${assets_url}/images/reel-icon-white.svg`}
                        alt="reel"
                      />
                    </div>
                    Create reel
                    <div className="poster-menu__button-display"></div>
                  </a>
                </li>
              </ul>
            </>
          ) : null}
          <a
            className="interactive-link--regular reel-template__title"
            href={`/account/reel/${reel.slug}`}
            style={!menu ? { width: "100%" } : {}}
          >
            {reel.title}
          </a>
          {menu ? (
            <button
              className="reel-template__show-menu show-poster-menu"
              type="button"
            >
              <img
                className="show-poster-menu-img"
                src={`${assets_url}/images/circles-icon.svg`}
                alt="three circles"
              />
            </button>
          ) : null}
        </div>
        <div className="reel-template__bottom-container">
          <div className="reel-template__description">
            <a
              className="interactive-link--regular reel-template__author"
              href={`/author/${menu ? reel.user_slug : user.slug}`}
            >
              {menu ? reel.user_name : user.name}
            </a>
            <img src={`${assets_url}/images/verified.svg`} alt="verified" />
          </div>
          <div className="reel-template__description">
            <img
              src={`${assets_url}/images/like${reel.liked ? "d" : ""}-icon.svg`}
              alt={`like${reel.liked ? "d" : ""}`}
            />
            <span>{reel.likes_percent}%</span>
          </div>
          <div className="reel-template__description">
            <img src={`${assets_url}/images/eye.svg`} alt="eye" />
            <span>{reel.views}</span>
          </div>
        </div>
      </div>
    </div>
  );
};

export default ReelItem;
