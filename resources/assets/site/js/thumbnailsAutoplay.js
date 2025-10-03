const thumbnailsAutoplay = () => {
  const thumbnails = document.querySelectorAll(
    '.video-list-template__image-wrapper'
  );

  if (thumbnails.length > 0) {
    function visible(thumb) {
      const image = thumb.querySelector('.video-list-template__image');

      let video, loader;

      let targetPosition = {
          top: window.pageYOffset + thumb.getBoundingClientRect().top,
          left: window.pageXOffset + thumb.getBoundingClientRect().left,
          right: window.pageXOffset + thumb.getBoundingClientRect().right,
          bottom: window.pageYOffset + thumb.getBoundingClientRect().bottom,
        },
        windowPosition = {
          top: window.pageYOffset,
          left: window.pageXOffset,
          right: window.pageXOffset + document.documentElement.clientWidth,
          bottom:
            window.pageYOffset + document.documentElement.clientHeight - 70,
        };

      if (
        targetPosition.bottom > windowPosition.top &&
        targetPosition.top < windowPosition.bottom &&
        targetPosition.right > windowPosition.left &&
        targetPosition.left < windowPosition.right
      ) {
        if (!thumb.querySelector('.video-list-template__video')) {
          video = document.createElement('video');
          video.classList.add('video-list-template__video');
          video.loop = 'loop';
          video.autoplay = true;
          video.setAttribute('playsinline', 'playsinline');
          video.preload = 'auto';
          video.src = thumb.getAttribute('data-video');
          video.setAttribute('type', 'video/mp4');
          video.muted = true;
          video.style.cssText = `position: absolute; top: 0; left: 0; width: 100%; height: 100%; object-fit: cover;`;

          image.style.display = 'none';

          thumb.prepend(video);

          loader = document.createElement('div');
          loader.classList.add('video-list-template__preloader');
          loader.style.cssText =
            'position: absolute; top: 0; left: 0; width: 100%; height: 100%;';
          loader.innerHTML = `<img style="width: 100%; height: 100%; object-fit: cover; flex-shrink: 1;" src=${image.src} alt=${image.alt} >`;

          thumb.append(loader);

          video.addEventListener('canplaythrough', () => {
            if (video.readyState >= 3) {
              loader.remove();
            }
          });
        }
      } else {
        const loader = thumb.querySelector('.video-list-template__preloader'),
          video = thumb.querySelector('.video-list-template__video');

        if (loader) {
          loader.remove();
        }

        if (video) {
          video.remove();
        }

        image.removeAttribute('style');
      }
    }

    function thumbnailVisible() {
      thumbnails.forEach((thumbnail) => {
        visible(thumbnail);
      });
    }

    function resize() {
      if (
        window.innerWidth < 471 &&
        /Android|webOS|iPhone|iPad|iPod|BlackBerry|BB|PlayBook|IEMobile|Windows Phone|Kindle|Silk|Opera Mini/i.test(
          navigator.userAgent
        )
      ) {
        thumbnailVisible();

        window.addEventListener('scroll', thumbnailVisible, false);
      } else {
        window.removeEventListener('scroll', thumbnailVisible, false);

        thumbnails.forEach((thumb) => {
          const loader = thumb.querySelector('.video-list-template__preloader'),
            video = thumb.querySelector('.video-list-template__video'),
            image = thumb.querySelector('.video-list-template__image');

          if (loader) {
            loader.remove();
          }

          if (video) {
            video.remove();
          }

          image.removeAttribute('style');
        });
      }
    }

    resize();

    window.addEventListener('resize', resize, false);
    window.addEventListener('orientationchange', resize, false);
  }
};

export default thumbnailsAutoplay;
