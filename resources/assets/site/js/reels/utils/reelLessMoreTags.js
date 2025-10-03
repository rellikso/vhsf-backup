export const reelLessMoreTags = (e, player) => {
  const target = e.target;

  if (target && target.classList.contains('reel-page__categories-more')) {
    const parent = target.closest('.reel-page__categories'),
      list = parent.querySelector('.reel-page__categories-list'),
      playButton = document.querySelector('.reel-page__button-play');

    let fullHeight = getHeight();

    function getHeight() {
      return +window.getComputedStyle(list).height.replace('px', '');
    }

    function showHide(close = false) {
      if (close) {
        list.classList.remove('reel-page__categories-list--open');
        target.classList.remove('reel-page__categories-more--open');
      } else {
        if (list.getAttribute('style')) {
          list.removeAttribute('style');
        }
        list.classList.toggle('reel-page__categories-list--open');
        target.classList.toggle('reel-page__categories-more--open');
      }

      if (list.classList.contains('reel-page__categories-list--open')) {
        list.style.maxHeight = fullHeight + 'px';
      } else {
        list.style.maxHeight = '44px';
      }

      if (target.classList.contains('reel-page__categories-more--open')) {
        target.textContent = 'less';
      } else {
        target.textContent = 'more';
      }
    }

    function resize() {
      console.log('yep');
      if (list.getAttribute('style')) {
        list.removeAttribute('style');
      }

      if (getHeight() > 44) {
        console.log(1);
        fullHeight = getHeight();

        target.classList.remove('reel-page__categories-more--hide');

        showHide(true);
      } else {
        console.log(2);
        target.classList.add('reel-page__categories-more--hide');
      }
    }

    target.addEventListener(
      'click',
      () => {
        showHide();
      },
      false
    );

    list.style.maxHeight = '44px';

    resize();

    window.addEventListener('resize', resize, false);
    window.addEventListener('orientationchange', resize, false);
  }
};

// export const reelLessMoreTags = (player) => {
//   const parent = document.querySelector('.reel-page__categories'),
//     list = parent.querySelector('.reel-page__categories-list'),
//     moreButton = parent.querySelector('.reel-page__categories-more'),
//     playButton = document.querySelector('.reel-page__button-play');

//   let fullHeight = getHeight();

//   function getHeight() {
//     return +window.getComputedStyle(list).height.replace('px', '');
//   }

//   function showHide(close = false) {
//     if (close) {
//       list.classList.remove('reel-page__categories-list--open');
//       moreButton.textContent = 'less';
//     } else {
//       if (description.getAttribute('style')) {
//         description.removeAttribute('style');
//       }
//       description.classList.toggle('author-page__description--open');
//       showHideButton.classList.toggle('author-page__showhide--open');
//     }

//     if (description.classList.contains('author-page__description--open')) {
//       description.style.maxHeight = fullHeight + 'px';
//     } else {
//       clearTimeout(timeOut);
//       description.style.maxHeight = '44px';
//       timeOut = setTimeout(() => {
//         description.style.cssText = 'max-height: 44px; -webkit-line-clamp: 2;';
//       }, 500);
//     }

//     if (showHideButton.classList.contains('author-page__showhide--open')) {
//       showHideText.textContent = 'Show less';
//     } else {
//       showHideText.textContent = 'Show more';
//     }
//   }

//   function resize() {
//     console.log('yep');
//     if (list.getAttribute('style')) {
//       list.removeAttribute('style');
//     }

//     if (getHeight() > 44) {
//       console.log(1);
//       fullHeight = getHeight();

//       moreButton.classList.remove('reel-page__categories-more--hide');

//       showHide(true);
//     } else {
//       console.log(2);
//       moreButton.classList.add('reel-page__categories-more--hide');
//     }
//   }

//   moreButton.addEventListener(
//     'click',
//     () => {
//       showHide();
//     },
//     false
//   );

//   list.style.maxHeight = '44px';

//   resize();

//   window.addEventListener('resize', resize, false);
//   window.addEventListener('orientationchange', resize, false);

//   // list.classList.toggle('reel-page__categories-list--open');

//   // function showButton() {
//   //   if (+window.getComputedStyle(list).height.replace('px', '') > 44) {
//   //     list.classList.remove('reel-page__categories-list--open');
//   //     list.style.maxHeight = '44px';
//   //     target.display = 'block';
//   //     target.textContent = 'more';
//   //     playButton.classList.remove('reel-page__button-play--hide');
//   //   } else {
//   //     if (target.getAttribute('style')) {
//   //       target.removeAttribute('style');
//   //       target.textContent = 'more';
//   //       player.enable();
//   //       list.removeAttribute('style');
//   //     }
//   //   }
//   // }

//   // if (+window.getComputedStyle(list).height.replace('px', '') > 44) {
//   //   list.style.maxHeight = '44px';
//   //   target.display = 'block';
//   // } else {
//   //   list.removeAttribute('style');
//   //   target.removeAttribute('style');
//   // }

//   // if (target.textContent === 'more') {
//   //   target.textContent = 'less';
//   //   list.removeAttribute('style');
//   //   player.disable();
//   //   playButton.classList.add('reel-page__button-play--hide');
//   // } else {
//   //   target.textContent = 'more';
//   //   player.enable();
//   //   playButton.classList.remove('reel-page__button-play--hide');
//   // }

//   // showButton();

//   // window.addEventListener('resize', showButton, false);
//   // window.addEventListener('orientationchange', showButton, false);
// };
