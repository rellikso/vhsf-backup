import axios from 'axios';
import preloaderBig from './preloaderBig';

const postersMenu = () => {
  function favorite(target) {
    const button = target.closest('button'),
      span = button.querySelector('span'),
      reel = target.classList.contains('poster-menu__button-display--reel');

    button.disabled = true;

    axios
      .post(reel ? '/api/favoritereel' : '/api/favoritevideo', {
        [reel ? 'reel_id' : 'video_id']: button.getAttribute('data-video-id'),
        user_id: button.getAttribute('data-user-id')
      })
      .then(({ data }) => {
        if (data.result) {
          span.textContent = reel ? 'Unfavorite reel' : 'Unfavorite video';
          button.classList.add('poster-menu__button--favorite');
        } else {
          span.textContent = reel ? 'Favorite reel' : 'Favorite video';
          button.classList.remove('poster-menu__button--favorite');
        }

        button.disabled = false;
      })
      .catch((error) => {
        button.disabled = false;
      });
  }

  function follow(target) {
    const button = target.closest('button'),
      span = button.querySelector('span');

    button.disabled = true;

    axios
      .post('/follow', {
        author_id: button.getAttribute('data-author-id')
      })
      .then(({ data }) => {
        if (data.result == 1) {
          span.textContent = 'Unsubscribe to user';
          button.classList.add('poster-menu__button--follow');
        }

        if (data.result == 0) {
          span.textContent = 'Subscribe to user';
          button.classList.remove('poster-menu__button--follow');
        }

        button.disabled = false;
      })
      .catch((error) => {
        button.disabled = false;
      });
  }

  function shareLink(button, link) {
    function status() {
      const shareImg = button.querySelector('.poster-menu__img-share'),
        checkmarkImg = button.querySelector('.poster-menu__img-checkmark');

      shareImg.style.display = 'none';
      checkmarkImg.style.display = 'block';
      button.disabled = true;

      setTimeout(() => {
        shareImg.removeAttribute('style');
        checkmarkImg.removeAttribute('style');
        button.disabled = false;
      }, 3000);
    }

    navigator.clipboard.writeText(link).then((response) => {
      status();
    });
  }

  window.addEventListener(
    'click',
    (e) => {
      const target = e.target;

      if (
        target &&
        (target.classList.contains('show-poster-menu') ||
          target.classList.contains('show-poster-menu-img'))
      ) {
        const parent =
            target.closest('.video-list-template__title-container') ||
            target.closest('.reel-template__middle-container'),
          currentMenu = parent.querySelector('.poster-menu');

        document.querySelectorAll('.poster-menu').forEach((menu) => {
          if (menu !== currentMenu) {
            menu.classList.remove('poster-menu--open');
          }
        });

        currentMenu.classList.toggle('poster-menu--open');
      }

      if (target && target.classList.contains('poster-menu__button-display')) {
        const mainParent =
            target.closest('.video-list-template__item') ||
            target.closest('.reel-template'),
          videoLink =
            mainParent.querySelector('.video-list-template__video-container') ||
            mainParent.querySelector('.reel-template__top-container'),
          parentButton = target.closest('.poster-menu__button');

        if (
          parentButton.classList.contains('poster-menu__button--authorized') &&
          parentButton.tagName === 'BUTTON'
        ) {
          switch (parentButton.getAttribute('data-name')) {
            case 'bookmark':
              favorite(target);
              break;
            case 'follow':
              follow(target);
              break;
            case 'share':
              shareLink(parentButton, videoLink.href);
              break;
            default:
              throw new Error('Something went wrong...');
              break;
          }
        } else {
          if (parentButton.tagName === 'BUTTON') {
            document.querySelector('#mainLoginButton').click();
          }
        }
      }

      if (target && target.classList.contains('poster-menu__button-create')) {
        preloaderBig(target, document.body);
        target.click();
      }
    },
    false
  );
};

export default postersMenu;
