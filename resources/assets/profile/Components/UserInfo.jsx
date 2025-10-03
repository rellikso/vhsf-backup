import { useState, useEffect } from 'react';

const FollowersButton = ({ number, text, handleFunction }) => {
  return (
    <button
      className="user-info__button-list border-0 bg-transparent outline-0 text-[#c4bfd0] cursor-pointer hover:text-[#c4bfd0]"
      type="button"
      onClick={() => handleFunction(text)}
    >
      <span className="text-[18px] leading-[24px] lg:text-[24px] lg:leading-[28px]">
        {number}
      </span>
      <p className="text-[12px] leading-[18px] lg:text-[14px] lg:leading-[22px] text-center mt-1">
        {text}
      </p>
    </button>
  );
};

const PseudoFollowersButton = ({ number, text }) => {
  return (
    <div className="text-[#c4bfd0] text-center">
      <span className="text-[18px] leading-[24px] lg:text-[24px] lg:leading-[28px]">
        {number}
      </span>
      <p className="text-[12px] leading-[18px] lg:text-[14px] lg:leading-[22px] text-center mt-1">
        {text}
      </p>
    </div>
  );
};

const UserInfo = ({
  user,
  storagePath,
  followers,
  following,
  rank,
  settingsRoute,
  creator,
  handleFunction,
}) => {
  function descriptionShowHide() {
    const description = document.querySelector('.show-hide-description'),
      button = document.querySelector('.show-hide-button'),
      buttonText = button.querySelector('span');

    let fullHeight = getHeight(),
      timeOut = null;

    function getHeight() {
      return +window.getComputedStyle(description).height.replace('px', '');
    }

    function showHide(close = false) {
      if (close) {
        description.classList.remove('show-hide-description--open');
        button.classList.remove('show-hide-button--open');
      } else {
        if (description.getAttribute('style')) {
          description.removeAttribute('style');
        }
        description.classList.toggle('show-hide-description--open');
        button.classList.toggle('show-hide-button--open');
      }

      if (description.classList.contains('show-hide-description--open')) {
        description.style.maxHeight = fullHeight + 'px';
      } else {
        clearTimeout(timeOut);
        description.style.maxHeight = '44px';
        timeOut = setTimeout(() => {
          description.style.cssText =
            'max-height: 44px; -webkit-line-clamp: 2;';
        }, 500);
      }

      if (button.classList.contains('show-hide-button--open')) {
        buttonText.textContent = 'Show less';
      } else {
        buttonText.textContent = 'Show more';
      }
    }

    function resize() {
      if (description.getAttribute('style')) {
        description.removeAttribute('style');
      }

      if (getHeight() > 44) {
        fullHeight = getHeight();

        button.classList.remove('show-hide-button--hide');

        showHide(true);
      } else {
        button.classList.add('show-hide-button--hide');
      }
    }

    button.addEventListener(
      'click',
      () => {
        showHide();
      },
      false
    );

    description.style.cssText = '-webkit-line-clamp: 2;';

    resize();

    window.addEventListener('resize', resize, false);
    window.addEventListener('orientationchange', resize, false);
  }

  useEffect(() => {
    if (user.bio) {
      descriptionShowHide();
    }
  }, []);

  return (
    <div className="user-info w-full max-w-[1344px] flex justify-between items-start gap-x-8 gap-y-6 m-auto">
      <div
        className={`w-full user-info__user flex justify-start ${
          user.bio ? 'items-start' : 'items-start lg:items-center'
        } flex-col lg:flex-row gap-x-8 gap-y-6`}
      >
        <div className="w-full lg:w-auto flex justify-between items-center">
          <div className="user-info__img-wrapper w-24 h-24 lg:w-40 lg:h-40 border border-solid border-white rounded-[50%] overflow-hidden shrink-0">
            <img
              src={storagePath + user.avatar}
              alt="user photo"
              className="user-info__img w-full h-full object-cover"
            />
          </div>
          <a
            className="user-info__settings block lg:hidden text-white text-[14px] leading-6 font-semibold py-3 px-4 rounded-lg hover:text-white shrink-0 bg-[#262836] hover:bg-[#262836] active:bg-[#2F313F]"
            href={settingsRoute}
          >
            Edit profile
          </a>
        </div>
        <div className="user-info__info-wrapper">
          <div
            className={`user-info__name-wrapper flex justify-start items-start gap-x-3`}
          >
            <h2 className="user-info__name text-[28px] leading-8 lg:text-[32px] lg:leading-9 text-white break-all text-center">
              {user.name}
            </h2>
            <div className="user__info-verified h-9 flex justify-center items-center">
              {creator ? (
                <img
                  src={`${assets_url}/images/verified-medium.svg`}
                  alt="verified icon"
                  className="user-info__verified"
                />
              ) : (
                <img
                  src={`${assets_url}/images/unverified-medium.svg`}
                  alt="unverified"
                  className="user-info__verified"
                />
              )}
            </div>
          </div>
          <div className="user-info__buttons flex lg:hidden items-center gap-x-8 mt-6">
            <PseudoFollowersButton number={rank} text="Rank" />
            {followers.total ? (
              <FollowersButton
                number={followers.total}
                text="Followers"
                handleFunction={handleFunction}
              />
            ) : (
              <PseudoFollowersButton number={0} text="Followers" />
            )}
            {following.total ? (
              <FollowersButton
                number={following.total}
                text="Following"
                handleFunction={handleFunction}
              />
            ) : (
              <PseudoFollowersButton number={0} text="Following" />
            )}
          </div>
          {user.bio ? (
            <p className="user-info__description show-hide-description mt-6 lg:mt-3 text-[14px] leading-[22px] text-[#c4bfd0] break-all">
              {user.bio}
            </p>
          ) : null}
          {user.link ? (
            <a
              className="user-info__link max-w-[855px] flex text-[14px] leading-[22px] mt-3 underline text-[#5ef2e3] break-all overflow-hidden hover:text-[#5ef2e3] active:text-[#4BC2B6] lg:active:text-[#5ef2e3] lg:hover:text-[#4BC2B6]"
              href="#"
            >
              {user.link}
            </a>
          ) : null}
          <button
            className={`user-info__showhide${
              !user.bio ? ' show-hide-button--hide' : ''
            } show-hide-button mt-3 w-full flex justify-center items-center gap-x-4 border-0 bg-transparent outline-0 cursor-pointer`}
          >
            <div
              className="h-px w-full"
              style={{ backgroundColor: 'rgba(255, 255, 255, 0.10)' }}
            ></div>
            <p className="shrink-0 flex justify-center items-center gap-x-1 text-white text-sm text-semibold">
              <img src={`${assets_url}/images/arrow-down.svg`} alt="arrow" />
              <span>Show more</span>
            </p>
            <div
              className="h-px w-full"
              style={{ backgroundColor: 'rgba(255, 255, 255, 0.10)' }}
            ></div>
          </button>
        </div>
      </div>
      <div className="hidden lg:flex justify-center items-center gap-x-8 mt-[53px] shrink-0">
        <div className="user-info__buttons flex justify-center items-center gap-x-8">
          {followers.total ? (
            <FollowersButton
              number={followers.total}
              text="Followers"
              handleFunction={handleFunction}
            />
          ) : (
            <PseudoFollowersButton number={0} text="Followers" />
          )}
          {following.total ? (
            <FollowersButton
              number={following.total}
              text="Following"
              handleFunction={handleFunction}
            />
          ) : (
            <PseudoFollowersButton number={0} text="Following" />
          )}
        </div>
        <a
          className="user-info__settings block text-white text-[14px] leading-6 font-semibold py-3 px-4 rounded-lg hover:text-white shrink-0 bg-[#262836] hover:bg-[#262836] lg:hover:bg-[#2F313F]"
          href={settingsRoute}
        >
          Edit profile
        </a>
      </div>
    </div>
  );
};

export default UserInfo;
