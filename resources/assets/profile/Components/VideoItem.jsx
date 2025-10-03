const VideoItem = ({
  video,
  storagePath,
  user,
  menu,
  following,
  favorites,
  handleReloadData,
}) => {
  return (
    <div className="video-list-template__item">
      <a
        className="video-list-template__video-container"
        href={`/video/${video.slug}`}
      >
        <div
          className="video-list-template__image-wrapper"
          data-video={storagePath + video.live_preview}
        >
          <img
            className="video-list-template__image"
            src={storagePath + video.preview}
          />
          <span className="video-list-template__duration">
            {video.duration}
          </span>
          <div className="regular-over-display video-list-template__display"></div>
        </div>
      </a>
      <div className="video-list-template__title-container">
        <ul className="poster-menu">
          <li>
            <button
              className={`poster-menu__button poster-menu__button--authorized${
                favorites || video.favorite
                  ? " poster-menu__button--favorite"
                  : ""
              }`}
              type="button"
              data-name="bookmark"
              data-video-id={video.id}
              data-user-id={user.id}
              onClick={handleReloadData}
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
                {favorites || video.favorite
                  ? "Unfavorite video"
                  : "Favorite video"}
              </span>
              <div className="poster-menu__button-display"></div>
            </button>
          </li>
          <li>
            <button
              className={`poster-menu__button poster-menu__button--authorized${
                following || video.following
                  ? " poster-menu__button--follow"
                  : ""
              }`}
              type="button"
              data-name="follow"
              data-author-id={user.id}
              onClick={handleReloadData}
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
                {following || video.following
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
              href={`/create-reel/video/${video.slug}`}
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
        <a
          className="interactive-link--regular video-list-template__title"
          href={`/video/${video.slug}`}
          style={!menu ? { width: "100%" } : {}}
        >
          {video.title}
        </a>
        {menu ? (
          <button
            className="video-list-template__show-menu show-poster-menu"
            type="button"
          >
            <img
              className="show-poster-menu-img"
              src={`${assets_url}/images/circles-icon.svg`}
              alt="three circles"
            />
          </button>
        ) : (
          ""
        )}
      </div>
      <div className="video-list-template__info">
        <div className="video-list-template__description">
          <a
            className="interactive-link--regular video-list-template__author"
            href={`/author/${menu ? video.user_slug : user.slug}`}
          >
            {menu ? video.user_name : user.name}
          </a>
          <img src={`${assets_url}/images/verified.svg`} alt="verified" />
        </div>
        <div className="video-list-template__description">
          <img
            src={`${assets_url}/images/like${video.liked ? "d" : ""}-icon.svg`}
            alt={`like${video.liked ? "d" : ""}`}
          />
          <span>{video.likes_percent}%</span>
        </div>
        <div className="video-list-template__description">
          <img src={`${assets_url}/images/eye.svg`} alt="eye" />
          <span>{video.views}</span>
        </div>
      </div>
    </div>
  );
};

export default VideoItem;
