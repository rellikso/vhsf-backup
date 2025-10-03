import { reelSliderHeight } from './reeSliderHeight';

export const reelDropUp = (
  e,
  player,
  openButton,
  menu,
  closeButton,
  comments = false
) => {
  const target = e.target;

  if (target && target.classList.contains(openButton)) {
    let parent = target.closest('.reel-page__reel-container'),
      list = parent.querySelector(menu),
      commentsList = null,
      contentList = parent.querySelector('.reel-page__dropup-list'),
      allLists = parent.querySelectorAll('.reel-page__dropup');
    // mobileMenu = document.querySelector('.footer-mobile');

    allLists.forEach((list) => {
      if (list.getAttribute('style')) {
        list.removeAttribute('style');
      }
    });

    if (list) {
      commentsList = parent.querySelector('.reel-page__comments-list');
      commentsList.scrollTop = commentsList.scrollHeight;
    }

    list.style.bottom = 0;

    player.disable();

    function resize() {
      if (window.innerWidth < 1024) {
        reelSliderHeight();
        // mobileMenu.style.bottom = '-100%';
      } else {
        contentList.removeAttribute('style');
        reelSliderHeight();
        // mobileMenu.removeAttribute('style');

        if (window.innerWidth > 1023) {
          allLists.forEach((list) => {
            if (list.getAttribute('style')) {
              list.removeAttribute('style');
            }
          });

          // mobileMenu.removeAttribute('style');
        }
      }
    }

    resize();

    window.addEventListener('resize', resize, false);
    window.addEventListener('orientationchange', resize, false);
  }

  if (target && target.classList.contains(closeButton)) {
    const parent = target.closest('.reel-page__reel-container'),
      list = parent.querySelector(menu);
    // mobileMenu = document.querySelector('.footer-mobile');

    list.removeAttribute('style');
    // mobileMenu.removeAttribute('style');

    player.enable();

    reelSliderHeight();

    window.addEventListener('resize', () => {
      // mobileMenu.removeAttribute('style');
      reelSliderHeight();
    });

    window.addEventListener('orientationchange', () => {
      // mobileMenu.removeAttribute('style');
      reelSliderHeight();
    });
  }
};
