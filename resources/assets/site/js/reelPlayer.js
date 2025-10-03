import { CreateTime } from "../../scripts";

const reelPlayer = (videoTag, playBtn, volumeBtn, line, time) => {
  const player = document.querySelector(videoTag),
    playButton = document.querySelector(playBtn),
    playImage = playButton.querySelector("img"),
    volumeButton = document.querySelector(volumeBtn),
    volumeImage = volumeButton.querySelector("img"),
    timeline = document.querySelector(line),
    currentTime = document.querySelector(time);

  let counter = null;

  playButton.style.cssText = "opacity: 1; transition: opacity .3s;";

  function reelHideOpenControl() {
    playButton.style.cssText = "opacity: 1; transition: opacity .3s;";

    clearTimeout(counter);

    if (!player.paused) {
      counter = setTimeout(() => {
        playButton.removeAttribute("style");
        clearTimeout(counter);
      }, 3000);
    }
  }

  function playToggle() {
    if (player.paused) {
      if (player.currentTime >= Math.floor(player.duration)) {
        player.currentTime = 0;
      }

      player.play();
      playImage.src = `${assets_url}/images/player/pause.svg`;
      playImage.alt = "play";

      counter = setTimeout(() => {
        playButton.removeAttribute("style");
        clearTimeout(counter);
      }, 3000);
    } else {
      player.pause();
      playImage.src = `${assets_url}/images/player/play.svg`;
      playImage.alt = "pause";

      clearTimeout(counter);
    }
  }

  function volumeToggle() {
    if (player.muted) {
      player.muted = false;
      volumeImage.src = `${assets_url}/images/player/volume-high.svg`;
    } else {
      player.muted = true;
      volumeImage.src = `${assets_url}/images/player/volume-mute.svg`;
    }

    clearTimeout(counter);

    if (!player.paused) {
      counter = setTimeout(() => {
        playButton.removeAttribute("style");
        clearTimeout(counter);
      }, 3000);
    }
  }

  function play(e) {
    if (e.target.readyState >= 3) {
      timeline.max = Math.floor(e.target.duration);

      if (!/firefox/.test(navigator.userAgent.toLowerCase())) {
        timeline.style.background =
          "linear-gradient(to right, #5EF2E3 0%, #5EF2E3 0%, rgba(0, 0, 0, 0.25) 0%, rgba(0, 0, 0, 0.25) 100%);";
      }

      e.target.addEventListener("timeupdate", function () {
        if (player.currentTime > Math.floor(player.duration)) {
          player.currentTime = 0;
        }

        currentTime.textContent = new CreateTime(e.target.currentTime).time;

        timeline.value = e.target.currentTime;

        if (!/firefox/.test(navigator.userAgent.toLowerCase())) {
          let value =
            ((timeline.value - timeline.min) / (timeline.max - timeline.min)) *
            100;
          timeline.style.background =
            "linear-gradient(to right, #5EF2E3 0%, #5EF2E3 " +
            value +
            "%, rgba(0, 0, 0, 0.25) " +
            value +
            "%, rgba(0, 0, 0, 0.25) 100%)";
        }
      });

      timeline.addEventListener("input", function (e) {
        player.currentTime = e.target.value;

        if (!/firefox/.test(navigator.userAgent.toLowerCase())) {
          let value =
            ((timeline.value - timeline.min) / (timeline.max - timeline.min)) *
            100;
          timeline.style.background =
            "linear-gradient(to right, #5EF2E3 0%, #5EF2E3 " +
            value +
            "%, rgba(0, 0, 0, 0.25) " +
            value +
            "%, rgba(0, 0, 0, 0.25) 100%)";
        }
      });

      playButton.removeEventListener("click", playToggle, false);
      player.removeEventListener("click", playToggle, false);
      volumeButton.removeEventListener("click", volumeToggle, false);
      player.removeEventListener("mousemove", reelHideOpenControl, false);

      playButton.addEventListener("click", playToggle, false);
      player.addEventListener("click", playToggle, false);
      volumeButton.addEventListener("click", volumeToggle, false);
      player.addEventListener("mousemove", reelHideOpenControl, false);
    }
  }

  player.removeEventListener("canplaythrough", play, false);

  player.addEventListener("canplaythrough", play, false);
};

export default reelPlayer;
