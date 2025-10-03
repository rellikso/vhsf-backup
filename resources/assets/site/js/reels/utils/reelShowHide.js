export const reelShowHide = () => {
  const lists = document.querySelector('.reel-desktop__lists'),
    button = document.querySelector('.reel-desktop__showhide-button');

  if (button) {
    const buttonText = button.querySelector('span'),
      separator = button
        .closest('.reel-desktop__showhide')
        .querySelector('.reel-desktop__showhide-separator'),
      lines = button
        .closest('.reel-desktop__showhide')
        .querySelectorAll('.reel-desktop__showhide-line');

    let fullHeight = getHeight();

    function getHeight() {
      return +window.getComputedStyle(lists).height.replace('px', '');
    }

    function showHide(close = false) {
      if (close) {
        lists.classList.remove('reel-desktop__lists--open');
        button.classList.remove('reel-desktop__showhide-button--open');
      } else {
        lists.classList.toggle('reel-desktop__lists--open');
        button.classList.toggle('reel-desktop__showhide-button--open');
      }

      if (lists.classList.contains('reel-desktop__lists--open')) {
        lists.style.maxHeight = fullHeight + 'px';
      } else {
        lists.style.maxHeight = '208px';
      }

      if (button.classList.contains('reel-desktop__showhide-button--open')) {
        buttonText.textContent = 'Show less';
      } else {
        buttonText.textContent = 'Show more';
      }
    }

    function resize() {
      if (lists.getAttribute('style')) {
        lists.removeAttribute('style');
      }

      if (getHeight() > 208) {
        lists.removeAttribute('style');
        fullHeight = getHeight();
        button.classList.remove('reel-desktop__showhide-button--hide');
        lines.forEach((line) => {
          line.classList.remove('reel-desktop__showhide-line--hide');
        });
        separator.classList.remove('reel-desktop__showhide-separator--visible');

        showHide(true);
      } else {
        button.classList.add('reel-desktop__showhide-button--hide');
        lines.forEach((line) => {
          line.classList.add('reel-desktop__showhide-line--hide');
        });
        separator.classList.add('reel-desktop__showhide-separator--visible');
      }
    }

    button.addEventListener(
      'click',
      () => {
        showHide();
      },
      false
    );

    resize();

    window.addEventListener('resize', resize, false);
    window.addEventListener('orientationchange', resize, false);
  }
};
