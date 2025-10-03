export function isMobilePlayer(player) {
  player.addEventListener(
    "touchend",
    () => {
      const bigPlayButton = document.querySelector(".vjs-big-play-button");
      bigPlayButton.style.setProperty("display", "none", "important");
    },
    { once: true },
  );
}
