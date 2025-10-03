import axios from 'axios';

export const reelBookmarkLike = (e, url, reelData, userData, like = false) => {
  const target = e.target;

  if (
    target &&
    target.classList.contains(like ? 'reel-like' : 'reel-bookmark')
  ) {
    const desktop = document.querySelector(
        like ? '.reel-desktop__info-like' : '.reel-desktop__info-bookmark'
      ),
      tablet = document.querySelector(
        like ? '.reel-tablet__button--like' : '.reel-tablet__button--bookmark'
      ),
      mobile = document.querySelector(
        like
          ? '.reel-page__reel-button--like'
          : '.reel-page__reel-button--bookmark'
      ),
      reelPercent = document.querySelector('.reel-like-percent'),
      reelCounters = document.querySelectorAll(
        like ? '.reel-like-counter' : '.reel-bookmark-counter'
      );

    desktop.disabled = true;
    tablet.disabled = true;
    mobile.disabled = true;

    axios
      .post(url, {
        reel_id: reelData.id,
        user_id: userData.id,
      })
      .then(({ data }) => {
        if (data.result) {
          desktop.classList.add('reel-desktop-selected');
          tablet.classList.add(
            like
              ? 'reel-mobile-selected--like'
              : 'reel-mobile-selected--bookmark'
          );
          mobile.classList.add(
            like
              ? 'reel-mobile-selected--like'
              : 'reel-mobile-selected--bookmark'
          );

          like ? (reelData.liked = 1) : (reelData.favorite = 1);
        } else {
          desktop.classList.remove(
            like ? 'reel-desktop-selected' : 'reel-desktop-selected'
          );
          tablet.classList.remove(
            like
              ? 'reel-mobile-selected--like'
              : 'reel-mobile-selected--bookmark'
          );
          mobile.classList.remove(
            like
              ? 'reel-mobile-selected--like'
              : 'reel-mobile-selected--bookmark'
          );

          like ? (reelData.liked = 0) : (reelData.favorite = 0);
        }

        if (like) {
          reelPercent.textContent = data.percent + '%';
          reelData.likes_percent = data.percent;
        }

        reelCounters.forEach((counter) => {
          counter.textContent = data.count;
        });

        like
          ? (reelData.likes = data.count)
          : (reelData.favorites = data.count);

        desktop.disabled = false;
        tablet.disabled = false;
        mobile.disabled = false;
      })
      .catch((error) => {
        desktop.disabled = false;
        tablet.disabled = false;
        mobile.disabled = false;
      });
  }
};
