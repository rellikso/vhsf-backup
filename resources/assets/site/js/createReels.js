import autosize from 'autosize';
import preloaderBig from './preloaderBig';

const createReels = () => {
  const page = document.querySelector('.create-reels');

  if (page) {
    const videoWrapper = document.querySelector('.create-reels__video-wrapper'),
      video = videoWrapper.querySelector('.create-reels__video'),
      image = videoWrapper.querySelector('.create-reels__image'),
      cutWindow = videoWrapper.querySelector('.create-reels__cut-window'),
      playButton = document.querySelector(
        '.create-reels__controls-button--play'
      ),
      videoTimeline = document.querySelector(
        '.create-reels__controls-timeline'
      ),
      volumeButton = document.querySelector(
        '.create-reels__controls-button--volume'
      ),
      buttonCentered = document.querySelector(
        '.create-reels__button--centering'
      ),
      positionDisplay = document.querySelector(
        '.create-reels__position-display'
      ),
      timeCurrent = document.querySelector('.create-reels__time-current'),
      timeAll = document.querySelector('.create-reels__time-all'),
      createShortButton = document.querySelector(
        '.create-reels__button--creating'
      ),
      newTimeButton = document.querySelector('.create-reels__button--new-time'),
      startTimeButton = document.querySelector(
        '.create-reels__button--start-time'
      ),
      durationDisplay = document.querySelector(
        '.create-reels__duration-display'
      ),
      lessButton = document.querySelector('.create-reels__button--less'),
      moreButton = document.querySelector('.create-reels__button--more'),
      lineWrapper = document.querySelector('.create-reels__line-wrapper'),
      settingsInputWidth = document.querySelector(
        '.create-reels__settings-input--width'
      ),
      stepDisplay = document.querySelector('.create-reels__step-display'),
      lessStepButton = document.querySelector(
        '.create-reels__button-step--less'
      ),
      moreStepButton = document.querySelector(
        '.create-reels__button-step--more'
      ),
      settingsInputCount = document.querySelector(
        '.create-reels__settings-input--count'
      ),
      framesLine = document.querySelector('.create-reels__frames-line'),
      videoTitle = document.querySelector('.create-reels__video-title');

    const reelHeight = document.querySelector('#reelHeight'),
      reelWidth = document.querySelector('#reelWidth'),
      reelPosition = document.querySelector('#reelPosition'),
      reelStart = document.querySelector('#reelStart'),
      reelDuration = document.querySelector('#reelDuration');

    const fakeLine = document.querySelector('.create-reels__fakeline'),
      segment = document.querySelector('.create-reels__fakeline-segment');

    const form = document.querySelector('.create-reels__form');

    const hoursInput = document.querySelector(
        '.create-reels__reel-start--hours'
      ),
      minutesInput = document.querySelector(
        '.create-reels__reel-start--minutes'
      ),
      secondsInput = document.querySelector(
        '.create-reels__reel-start--seconds'
      ),
      startTimeWrapper = document.querySelector('.create-reels__start-wrapper');

    const mobilePlatform =
      /Android|webOS|iPhone|iPad|iPod|BlackBerry|BB|PlayBook|IEMobile|Windows Phone|Kindle|Silk|Opera Mini/i.test(
        navigator.userAgent
      );

    const getData = {
      dir: incomingFramesPath,
      frames: incomingFramesNum,
      framePref: null,
      frameExt: null,
      maxLong: 60,
      secondInPx: 0
    };

    const lineSettings = {
      frameWidth: 100,
      frameStep: 10,
      frameHeight: false
    };

    let videoSideWidth;

    let videoLoadFlag = true;

    function createFrame(src, time, seconds, height, style = '') {
      const div = document.createElement('div');
      div.classList.add('create-reels__frame-wrapper');
      div.setAttribute('style', style);
      div.setAttribute('data-time', seconds);

      const innerLayout = `
        <div class="create-reels__frame" ${
          height ? 'style="height: 56px;"' : ''
        }>
          <img src=${src} alt="frame">
        </div>
        <p class="create-reels__frame-time">${time}</p>
        <div class="create-reels__frame-display" data-time=${seconds}></div>
      `;

      div.innerHTML = innerLayout;

      return div;
    }

    function highlightFrames() {
      const frames = document.querySelectorAll('.create-reels__frame-wrapper'),
        startTime = +reelStart.value,
        startFrameNum = Math.floor(startTime / lineSettings.frameStep),
        framesNum = Math.floor(+reelDuration.value / lineSettings.frameStep);

      frames.forEach((frame, i) => {
        i > startFrameNum - 1 && i <= startFrameNum + framesNum
          ? (frame.style.backgroundColor = '#5ef2e3')
          : frame.removeAttribute('style');
      });
    }

    function createFrameLine(duration) {
      Object.values(JSON.parse(incomingFrames)).forEach((frame, i) => {
        if (i === 0) {
          lineWrapper.append(
            createFrame(frame, createTime(i), i, lineSettings.frameHeight)
          );
        } else {
          const time =
            i * lineSettings.frameStep > duration
              ? duration
              : i * lineSettings.frameStep;
          lineWrapper.append(
            createFrame(frame, createTime(time), time, lineSettings.frameHeight)
          );
        }
      });

      highlightFrames();
    }

    function mouseDragElement(e) {
      const target = e.target;

      let pos1 = 0,
        pos2 = 0;

      function dragMouseDown(e) {
        target.style.cursor = 'grabbing';
        e = e || window.event;
        e.preventDefault();
        pos2 = e.clientX;
        document.addEventListener('mouseup', closeDragElement, false);
        document.addEventListener('mousemove', elementDrag, false);
      }

      function elementDrag(e) {
        e = e || window.event;
        e.preventDefault();
        pos1 = pos2 - e.clientX;
        pos2 = e.clientX;
        target.style.left = target.offsetLeft - pos1 + 'px';

        // Если лефт блока уходит в минус, то возвращаем в 0
        if (+window.getComputedStyle(target).left.replace('px', '') < 0) {
          target.style.left = '0px';
        }

        // Если лефт блока превышает сумму ширину 2х затемненных сторон, то присваивается сумма ширины 2х затемненных сторон
        if (
          +window.getComputedStyle(target).left.replace('px', '') >
          videoSideWidth * 2
        ) {
          target.style.left = videoSideWidth * 2 + 'px';
        }

        // Присваивание счетчику позиции цифры лефт обрезающего блока

        let shiftValue;

        if (video.videoWidth >= video.videoHeight) {
          shiftValue = Math.ceil(
            +reelPosition.value / ((video.videoWidth - +reelWidth.value) / 100)
          );
        } else {
          shiftValue = Math.round(
            +window.getComputedStyle(target).left.replace(/[^-\d]/g, '') /
              ((video.videoWidth - +reelWidth.value) / 100)
          );
        }

        positionDisplay.textContent =
          shiftValue >= 100 ? '100%' : shiftValue + '%';

        if (video.videoWidth >= video.videoHeight) {
          reelPosition.value = Math.floor(
            (video.videoWidth /
              +window.getComputedStyle(videoWrapper).width.replace('px', '')) *
              +window.getComputedStyle(target).left.replace(/[^-\d]/g, '')
          );
        } else {
          reelPosition.value = +window
            .getComputedStyle(target)
            .left.replace(/[^-\d]/g, '');
        }
      }

      function closeDragElement() {
        target.style.cursor = 'grab';
        document.removeEventListener('mouseup', closeDragElement, false);
        document.removeEventListener('mousemove', elementDrag, false);
      }

      dragMouseDown();
    }

    function touchDragElement(e) {
      const target = e.target;

      let pos1 = 0,
        pos2 = 0;

      function dragTouchDown(e) {
        e = e || window.event;
        e.preventDefault();
        pos2 = e.changedTouches[0].clientX;
        document.addEventListener('touchend', closeDragElement, false);
        document.addEventListener('touchmove', elementDrag, false);
      }

      function elementDrag(e) {
        e = e || window.event;
        e.preventDefault();
        pos1 = pos2 - e.changedTouches[0].clientX;
        pos2 = e.changedTouches[0].clientX;
        target.style.left = target.offsetLeft - pos1 + 'px';

        // Если лефт блока уходит в минус, то возвращаем в 0
        if (+window.getComputedStyle(target).left.replace('px', '') < 0) {
          target.style.left = '0px';
        }

        // Если лефт блока превышает сумму ширину 2х затемненных сторон, то присваивается сумма ширины 2х затемненных сторон
        if (
          +window.getComputedStyle(target).left.replace('px', '') >
          videoSideWidth * 2
        ) {
          target.style.left = videoSideWidth * 2 + 'px';
        }

        // Присваивание счетчику позиции цифры лефт обрезающего блока

        let shiftValue;

        if (video.videoWidth >= video.videoHeight) {
          shiftValue = Math.ceil(
            +reelPosition.value / ((video.videoWidth - +reelWidth.value) / 100)
          );
        } else {
          shiftValue = Math.round(
            +window.getComputedStyle(target).left.replace(/[^-\d]/g, '') /
              ((video.videoWidth - +reelWidth.value) / 100)
          );
        }

        positionDisplay.textContent =
          shiftValue >= 100 ? '100%' : shiftValue + '%';

        if (video.videoWidth >= video.videoHeight) {
          reelPosition.value = Math.floor(
            (video.videoWidth /
              +window.getComputedStyle(videoWrapper).width.replace('px', '')) *
              +window.getComputedStyle(target).left.replace(/[^-\d]/g, '')
          );
        } else {
          reelPosition.value = +window
            .getComputedStyle(target)
            .left.replace(/[^-\d]/g, '');
        }
      }

      function closeDragElement() {
        document.removeEventListener('touchend', closeDragElement, false);
        document.removeEventListener('touchmove', elementDrag, false);
      }

      dragTouchDown();
    }

    function createTime(seconds, viewTime = 'all') {
      function addZero(time) {
        return time < 10 ? `0${time}` : time;
      }

      let h = Math.floor(seconds / 60 / 60);
      let m = Math.floor(seconds / 60) - h * 60;
      let s = Math.floor(seconds % 60);

      switch (viewTime) {
        case 'hours':
          return addZero(h);
        case 'minutes':
          return addZero(m);
        case 'seconds':
          return addZero(s);
        default:
          return addZero(h) + ':' + addZero(m) + ':' + addZero(s);
      }
    }

    function timeLineActive(value) {
      if (
        value >= +reelStart.value &&
        value <= +reelStart.value + +reelDuration.value
      ) {
        videoTimeline.classList.add('create-reels__controls-timeline--active');
      } else {
        videoTimeline.classList.remove(
          'create-reels__controls-timeline--active'
        );
      }
    }

    function cutNumbers(element) {
      element.addEventListener('input', function () {
        if (this.value.length > 2) {
          this.value = this.value.slice(0, 2);
        }
      });
    }

    function changeTime(time, element) {
      let allTime = null,
        multiplyTime = null;

      switch (time) {
        case 'hours':
          allTime =
            Math.floor(video.duration) -
            +secondsInput.value -
            +minutesInput.value * 60;
          multiplyTime = 60 * 60;
          break;
        case 'minutes':
          allTime =
            Math.floor(video.duration) -
            +secondsInput.value -
            +hoursInput.value * 60 * 60;
          multiplyTime = 60;
          break;
        case 'seconds':
          allTime =
            Math.floor(video.duration) -
            +minutesInput.value * 60 -
            +hoursInput.value * 60 * 60;
          multiplyTime = 1;
          break;
      }

      if (+element.value < 0) {
        element.value = '00';
      } else if (+element.value > 59 * multiplyTime) {
        if (allTime > 59 * multiplyTime) {
          element.value = 59;
        } else {
          element.value = createTime(allTime, time);
        }
      } else {
        if (+element.value * multiplyTime > allTime) {
          element.value = createTime(allTime, time);
        } else {
          element.value = createTime(+element.value * multiplyTime, time);
        }
      }

      reelStart.value =
        +hoursInput.value * 60 * 60 +
        +minutesInput.value * 60 +
        +secondsInput.value;

      segment.style.left = getData.secondInPx * +reelStart.value + 'px';

      if (Math.floor(video.duration) - +reelStart.value < +reelDuration.value) {
        reelDuration.value = !(Math.floor(video.duration) - +reelStart.value)
          ? 1
          : Math.floor(video.duration) - +reelStart.value;
        durationDisplay.value = !(Math.floor(video.duration) - +reelStart.value)
          ? 1
          : Math.floor(video.duration) - +reelStart.value;
        segment.style.width = `${getData.secondInPx * +reelDuration.value}px`;
      }

      highlightFrames();

      timeLineActive(videoTimeline.value);
    }

    function wheelChangeTime(time, element, event) {
      let currentTime = +element.value;

      if (event.deltaY < 0) {
        currentTime++;
        element.value = currentTime;
        changeTime(time, element);
      } else {
        currentTime--;

        if (currentTime < 0) {
          currentTime++;
        }

        element.value = currentTime;
        changeTime(time, element);
      }
    }

    function durationDisplayChange(action) {
      reelDuration.value =
        action === 'up' ? +reelDuration.value + 1 : +reelDuration.value - 1;
      durationDisplay.value = reelDuration.value;
      segment.style.width = `${getData.secondInPx * +reelDuration.value}px`;

      if (
        +reelDuration.value % lineSettings.frameStep === 0 ||
        +reelDuration.value < 5
      ) {
        highlightFrames();
      }
    }

    video.src = video.getAttribute('data-src');
    video.load();

    video.addEventListener('canplaythrough', function () {
      if (videoLoadFlag && this.readyState >= 3) {
        videoLoadFlag = false;

        if (video.duration < 60) {
          getData.maxLong = Math.floor(video.duration);
          reelDuration.value = Math.floor(video.duration);
        }

        durationDisplay.value = getData.maxLong;
        getData.secondInPx =
          +window.getComputedStyle(fakeLine).width.replace('px', '') /
          Math.floor(video.duration);

        segment.style.width = `${getData.secondInPx * getData.maxLong}px`;

        if (video.videoHeight > video.videoWidth && video.videoHeight > 495) {
          videoWrapper.style.cssText = 'height: 495px';
        }
        if (video.videoHeight > video.videoWidth) {
          lineSettings.frameHeight = true;
          positionDisplay.textContent = '0%';
        }

        if (video.duration > 599) {
          lineSettings.frameStep = 10;
        } else {
          lineSettings.frameStep = 5;
        }

        reelPosition.value =
          (video.videoWidth - (video.videoHeight * 9) / 16) / 2;

        timeLineActive(videoTimeline.value);

        // Расчет ширины обрезного блока
        let cutWindowWidth;
        // Расчет ширины одной затемненной стороны
        // let videoSideWidth;

        function cutWindowSize() {
          cutWindowWidth = Math.floor(
            (+window
              .getComputedStyle(videoWrapper)
              .height.replace(/[^\d.]/g, '') *
              9) /
              16
          );

          videoSideWidth = Math.floor(
            (window.getComputedStyle(video).width.replace(/[^\d]/g, '') -
              cutWindowWidth) /
              2
          );

          let elementsWidth =
            +window.getComputedStyle(videoWrapper).width.replace('px', '') -
            (videoSideWidth * 2 + cutWindowWidth);

          if (elementsWidth && video.videoWidth >= video.videoHeight) {
            cutWindowWidth = cutWindowWidth + elementsWidth;
          }

          cutWindow.style.height = window.getComputedStyle(video).height;
          cutWindow.style.width = cutWindowWidth + 'px';
        }

        cutWindowSize();

        if (video.videoHeight > 495) {
          reelHeight.value = video.videoHeight;
        } else {
          reelHeight.value = +window
            .getComputedStyle(video)
            .height.replace(/[^\d]/g, '');
        }

        if (video.videoWidth > 880) {
          reelWidth.value = (video.videoHeight * 9) / 16;
        } else {
          reelWidth.value = cutWindowWidth;
        }

        if (video.videoHeight > video.videoWidth && video.videoHeight > 495) {
          reelHeight.value = video.videoHeight;
          reelWidth.value = video.videoWidth;
          reelPosition.value = 0;
        }

        if (video.videoWidth >= video.videoHeight) {
          // Центрирование обрезающего блока путем присвоения ему ширины одного затемненного отступа при запуске страницы
          function sideSize() {
            cutWindow.style.left = videoSideWidth + 'px';

            // dragElement(
            //   cutWindow,
            //   positionDisplay,
            //   videoSideWidth,
            //   video.videoWidth,
            //   video.videoHeight
            // );

            cutWindow.style.left = videoSideWidth + 'px';
            positionDisplay.textContent = '50%';
          }

          // Центрирование с кнопки
          buttonCentered.addEventListener('click', () => {
            cutWindow.style.left = videoSideWidth + 'px';
            positionDisplay.textContent = '50%';

            reelPosition.value =
              (video.videoWidth - (video.videoHeight * 9) / 16) / 2;
          });

          sideSize();

          if (!mobilePlatform) {
            cutWindow.addEventListener('mousedown', mouseDragElement, false);
          } else {
            cutWindow.addEventListener('touchstart', touchDragElement, false);
          }

          window.addEventListener('resize', sideSize, false);
          window.addEventListener('orientationchange', sideSize, false);
        }

        videoTimeline.max = Math.floor(video.duration);

        timeAll.textContent = createTime(video.duration);

        playButton.addEventListener('click', function () {
          if (video.paused) {
            this.querySelector(
              'img'
            ).src = `${assets_url}/images/player/mini-pause.svg`;
            this.querySelector('img').alt = 'pause';

            if (video.currentTime >= Math.floor(video.duration)) {
              video.currentTime = 0;
            }

            video.play();
          } else {
            this.querySelector(
              'img'
            ).src = `${assets_url}/images/player/mini-play.svg`;
            this.querySelector('img').alt = 'play';
            video.pause();
          }
        });

        video.addEventListener('timeupdate', function () {
          videoTimeline.value = Math.floor(this.currentTime);
          timeCurrent.textContent = createTime(this.currentTime);

          if (video.currentTime >= Math.floor(video.duration)) {
            video.pause();
          }

          if (videoTimeline.value === videoTimeline.max) {
            playButton.querySelector(
              'img'
            ).src = `${assets_url}/images/player/mini-play.svg`;
            playButton.querySelector('img').alt = 'play';
          }

          timeLineActive(videoTimeline.value);
        });

        videoTimeline.addEventListener('input', function (e) {
          video.currentTime = this.value;
          timeCurrent.textContent = createTime(this.value);
          timeLineActive(this.value);
        });

        volumeButton.addEventListener('click', function () {
          if (video.muted) {
            this.querySelector(
              'img'
            ).src = `${assets_url}/images/player/volume-high.svg`;
            this.querySelector('img').alt = 'volume-high';
            video.muted = false;
          } else {
            this.querySelector(
              'img'
            ).src = `${assets_url}/images/player/volume-mute.svg`;
            this.querySelector('img').alt = 'volume-mute';
            video.muted = true;
          }
        });

        newTimeButton.addEventListener('click', () => {
          hoursInput.value = createTime(Math.floor(video.currentTime), 'hours');
          minutesInput.value = createTime(
            Math.floor(video.currentTime),
            'minutes'
          );
          secondsInput.value = createTime(
            Math.floor(video.currentTime),
            'seconds'
          );
          reelStart.value = Math.floor(video.currentTime);
          segment.style.left = getData.secondInPx * video.currentTime + 'px';

          if (
            Math.floor(video.duration) - video.currentTime <
            +reelDuration.value
          ) {
            reelDuration.value = !(
              Math.floor(video.duration) - video.currentTime
            )
              ? 1
              : Math.floor(video.duration) - video.currentTime;
            durationDisplay.value = !(
              Math.floor(video.duration) - video.currentTime
            )
              ? 1
              : Math.floor(video.duration) - video.currentTime;
            segment.style.width = `${
              getData.secondInPx * +reelDuration.value
            }px`;
          }

          highlightFrames();

          timeLineActive(videoTimeline.value);
        });

        startTimeButton.addEventListener('click', () => {
          videoTimeline.value = reelStart.value;
          video.currentTime = reelStart.value;
        });

        lessButton.addEventListener('click', () => {
          if (+reelDuration.value > 1) {
            durationDisplayChange('down');
          }
        });

        moreButton.addEventListener('click', () => {
          if (
            +reelDuration.value < getData.maxLong &&
            Math.floor(video.duration) - video.currentTime > +reelDuration.value
          ) {
            durationDisplayChange('up');
          }
        });

        durationDisplay.addEventListener('wheel', (e) => {
          e.preventDefault();
          if (
            e.deltaY < 0 &&
            +reelDuration.value < getData.maxLong &&
            Math.floor(video.duration) - +reelStart.value > +reelDuration.value
          ) {
            durationDisplayChange('up');
          }
          if (e.deltaY > 0 && +reelDuration.value > 1) {
            durationDisplayChange('down');
          }
        });

        durationDisplay.addEventListener('change', function (e) {
          e.stopPropagation();

          if (+this.value < 1) {
            this.value = 1;
            reelDuration.value = 1;
          } else if (+this.value > 60) {
            if (Math.floor(video.duration) - video.currentTime > 60) {
              this.value = 60;
              reelDuration.value = 60;
            } else {
              const num =
                Math.floor(video.duration) - video.currentTime === 0
                  ? 1
                  : Math.floor(video.duration) - video.currentTime;

              this.value = num;
              reelDuration.value = num;
            }
          } else {
            if (
              Math.floor(video.duration) - video.currentTime >
              +reelDuration.value
            ) {
              reelDuration.value = this.value;
            } else {
              const num =
                Math.floor(video.duration) - video.currentTime === 0
                  ? 1
                  : Math.floor(video.duration) - video.currentTime;

              this.value = num;
              reelDuration.value = num;
            }
          }

          highlightFrames();

          segment.style.width = `${getData.secondInPx * +reelDuration.value}px`;
        });

        hoursInput.addEventListener('focus', function () {
          startTimeWrapper.classList.add('create-reels__start-wrapper--focus');
        });

        minutesInput.addEventListener('focus', function () {
          startTimeWrapper.classList.add('create-reels__start-wrapper--focus');
        });

        secondsInput.addEventListener('focus', function () {
          startTimeWrapper.classList.add('create-reels__start-wrapper--focus');
        });

        hoursInput.addEventListener('blur', function () {
          startTimeWrapper.classList.remove(
            'create-reels__start-wrapper--focus'
          );
        });

        minutesInput.addEventListener('blur', function () {
          startTimeWrapper.classList.remove(
            'create-reels__start-wrapper--focus'
          );
        });

        secondsInput.addEventListener('blur', function () {
          startTimeWrapper.classList.remove(
            'create-reels__start-wrapper--focus'
          );
        });

        hoursInput.addEventListener('change', function () {
          changeTime('hours', this);
        });

        minutesInput.addEventListener('change', function () {
          changeTime('minutes', this);
        });

        secondsInput.addEventListener('change', function () {
          changeTime('seconds', this);
        });

        hoursInput.addEventListener('wheel', function (e) {
          e.preventDefault();
          wheelChangeTime('hours', this, e);
        });

        minutesInput.addEventListener('wheel', function (e) {
          e.preventDefault();
          wheelChangeTime('minutes', this, e);
        });

        secondsInput.addEventListener('wheel', function (e) {
          e.preventDefault();
          wheelChangeTime('seconds', this, e);
        });

        cutNumbers(hoursInput);
        cutNumbers(minutesInput);
        cutNumbers(secondsInput);

        createFrameLine(video.duration);

        framesLine.addEventListener('click', (e) => {
          const target = e.target;

          if (
            target &&
            target.classList.contains('create-reels__frame-display')
          ) {
            video.currentTime = target.getAttribute('data-time');
            videoTimeline.value = target.getAttribute('data-time');
          }
        });

        videoTitle.addEventListener(
          'input',
          function () {
            if (this.value.trim()) {
              createShortButton.disabled = false;
            } else {
              createShortButton.disabled = true;
            }
          },
          false
        );

        preloaderBig(createShortButton, page, true);

        window.addEventListener(
          'resize',
          () => {
            cutWindowSize();
            getData.secondInPx =
              +window.getComputedStyle(fakeLine).width.replace('px', '') /
              Math.floor(video.duration);
            segment.style.width = `${
              getData.secondInPx * +reelDuration.value
            }px`;
          },
          false
        );

        window.addEventListener(
          'orientationchange',
          () => {
            cutWindowSize();
            getData.secondInPx =
              +window.getComputedStyle(fakeLine).width.replace('px', '') /
              Math.floor(video.duration);
            segment.style.width = `${
              getData.secondInPx * +reelDuration.value
            }px`;
          },
          false
        );
      }
    });

    autosize(videoTitle);
  }
};

export default createReels;
