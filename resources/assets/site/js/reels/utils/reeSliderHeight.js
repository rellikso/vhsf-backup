export const reelSliderHeight = () => {
  const slider = document.querySelector('.reel-page__slider'),
    rightSide = document.querySelector('.reel-page__right');

  if (window.innerWidth < 551) {
    slider.removeAttribute('style');
    slider.style.height = window.innerHeight + 'px';
    rightSide.removeAttribute('style');
  } else {
    const innerHeight =
      window.innerWidth > 1023 ? window.innerHeight : window.innerHeight - 101;

    const tabletAdditionals = window.innerWidth > 1023 ? 0 : 140;

    // slider.style.height =
    //   innerHeight > 900
    //     ? '900px'
    //     : innerHeight < 600
    //     ? '600px'
    //     : innerHeight + 'px';
    // slider.style.width =
    //   innerHeight > 900
    //     ? 450 + tabletAdditionals + 'px'
    //     : innerHeight < 600
    //     ? 300 + tabletAdditionals + 'px'
    //     : innerHeight / 2 + tabletAdditionals + 'px';
    // rightSide.style.height = innerHeight > 900 ? '900px' : innerHeight + 'px';
    if (innerWidth > 1023) {
      slider.style.height = innerHeight + 'px';
      slider.style.width = innerHeight / 2 + tabletAdditionals + 'px';
    } else {
      slider.style.height = innerHeight < 500 ? '500px' : innerHeight + 'px';
      slider.style.width =
        innerHeight < 500
          ? 250 + tabletAdditionals + 'px'
          : innerHeight / 2 + tabletAdditionals + 'px';
    }
    rightSide.style.height = innerHeight + 'px';
  }
};
