import axios from "axios";
import videojs from "video.js";
import "videojs-contrib-quality-levels";
import "@eban5/videojs-hls-quality-selector";
require("@silvermine/videojs-quality-selector")(videojs);
import "videojs-mobile-ui";
import "videojs-hotkeys";
import "videojs-landscape-fullscreen";
import { WebVTTParser } from "webvtt-parser";
import { MOBILE_PLATFORM } from "../../constants";
import { isMobilePlayer, seekBarModification } from "./services";

const player = (element = "#player") => {
  const video = document.querySelector(element);
  const overlayOptions = {
    fullscreen: {
      enterOnRotate: true,
      exitOnRotate: true,
      lockOnRotate: true,
    },
    touchControls: {
      seekSeconds: 10,
      tapTimeout: 300,
      disableOnEnd: false,
    },
  };
  const controlButtons = [
    "playToggle",
    "muteToggle",
    "volumeControl",
    "spacer",
    "progressControl",
    "remainingTimeDisplay",
    "fullscreenToggle",
  ];
  const mobileControlButtons = controlButtons.filter(
    (button) => button !== "volumeControl",
  );

  seekBarModification(videojs.getComponent("SeekBar"));

  function createTime(seconds) {
    function addZero(time) {
      return time < 10 ? `0${time}` : time;
    }

    let h = Math.floor(seconds / 60 / 60);
    let m = Math.floor(seconds / 60) - h * 60;
    let s = Math.floor(seconds % 60);

    return h ? h + ":" : "" + m + ":" + addZero(s);
  }

  function markerTips(player) {
    const parser = new WebVTTParser(),
      track = video.querySelector("track[name='captions']");

    if (track) {
      axios
        .get(video.querySelector("track[name='captions']").src)
        .then((response) => {
          const tips = parser.parse(response.data, "metadata").cues;

          if (tips.length > 0) {
            player.on("loadedmetadata", function () {
              const total = player.duration();
              const progressBar =
                player.controlBar.progressControl.children_[1].el_;

              tips.forEach((item) => {
                const el = document.createElement("div");
                el.classList.add("vjs-marker");
                el.style.left = (item.endTime / total) * 100 + "%";
                el.setAttribute("data-time", item.endTime);
                el.setAttribute("data-text", item.text);
                el.innerHTML = `<span>${item.text}</span>`;

                progressBar.append(el);

                el.addEventListener(
                  "click",
                  () => {
                    axios.post("/api/caption_click", {
                      video_id: videoId,
                      caption: item.text,
                      second: item.endTime,
                    });
                  },
                  false,
                );
              });
            });
          }
        });
    }
  }

  function createThumbnailTips(arrTips, arrImages) {
    arrTips.forEach((item) => {
      const image = new Image();
      image.src =
        local_storage_url.indexOf("storage") >= 0
          ? local_storage_url +
            item.text
              .split("#")[0]
              .replace("/storage", "")
              .replace("100x56", "150x85")
          : item.text.split("#")[0].replace("100x56", "150x85");

      const newObj = {
        startTime: item.startTime,
        endTime: item.endTime,
        text: image,
      };

      arrImages.push(newObj);
    });
  }

  function changeThumbnail(arrImages, tag, time) {
    for (let item of arrImages) {
      if (item.startTime < time && item.endTime > time) {
        tag.querySelector("img").remove();
        tag.querySelector("div").append(item.text);
        break;
      }
    }
  }

  function searchMarkers(arrMarkers, tip, time) {
    for (let item of arrMarkers) {
      if (
        item.time === time ||
        item.time - 1 === time ||
        item.time - 2 === time ||
        item.time + 1 === time ||
        item.time + 2 === time
      ) {
        tip.textContent = item.text;
        tip.style.display = "block";
        break;
      } else {
        tip.textContent = "";
        tip.removeAttribute("style");
      }
    }
  }

  function timelineClick(tag) {
    axios.post("/api/timeline_click", {
      video_id: videoId,
      thumb_id: tag
        .querySelector("img")
        .src.split("/")
        [
          tag.querySelector("img").src.split("/").length - 1
        ].replace(".jpg", ""),
    });
  }

  function mobileThumbnailTips(player) {
    const parser = new WebVTTParser(),
      track = video.querySelector("track[name='thumbnails']");

    if (track) {
      axios
        .get(video.querySelector("track[name='thumbnails']").src)
        .then((response) => {
          const tips = parser.parse(response.data, "metadata").cues;

          let width = 0,
            height = 0,
            images = [];

          createThumbnailTips(tips, images);

          player.on("loadedmetadata", function () {
            const progressBar = document.querySelector(".vjs-progress-holder");
            const progressBarContainer =
              player.controlBar.progressControl.children_[1].el_;

            const el = document.createElement("div");
            el.classList.add("vjs-thumbnail-display");
            el.innerHTML = `
              <strong></strong>
              <div>
                <span></span>
                <img src="">
              </div>
            `;

            progressBarContainer.append(el);

            const thumbnailDisplay = document.querySelector(
              ".vjs-thumbnail-display",
            );

            function changeThumbnailSize() {
              if (window.innerWidth > 767) {
                width = 150;
                height = 85;
                thumbnailDisplay.querySelector("div").style.cssText =
                  "width: 150px; height: 85px";
              } else {
                width = 90;
                height = 50;
                thumbnailDisplay.querySelector("div").style.cssText =
                  "width: 90px; height: 50px";
              }
            }

            const markerTip = thumbnailDisplay.querySelector("strong");
            let markers = [];

            document.querySelectorAll(".vjs-marker").forEach((marker) => {
              markers.push({
                text: marker.getAttribute("data-text"),
                time: +marker.getAttribute("data-time"),
              });
            });

            function touchStartAndMove(e) {
              const secondToPx =
                progressBar.getBoundingClientRect().width / player.duration();
              const xCoord =
                e.touches[0].clientX - progressBar.getBoundingClientRect().x;
              const currentTime = Math.floor(xCoord / secondToPx);

              thumbnailDisplay.querySelector("span").textContent = createTime(
                currentTime < 0
                  ? 0
                  : currentTime > player.duration()
                    ? player.duration()
                    : currentTime,
              );

              thumbnailDisplay.style.display = "flex";
              thumbnailDisplay.style.left = xCoord - (width + 10) / 2 + "px";

              if (xCoord < (width + 10) / 2) {
                thumbnailDisplay.style.left = 0;
              }

              if (
                progressBar.getBoundingClientRect().width - xCoord <
                (width + 10) / 2
              ) {
                thumbnailDisplay.style.left =
                  progressBar.getBoundingClientRect().width -
                  (width + 10) +
                  "px";
              }

              changeThumbnail(images, thumbnailDisplay, currentTime);
              searchMarkers(markers, markerTip, currentTime);
            }

            function touchEnd(e) {
              if (thumbnailDisplay.getAttribute("style")) {
                thumbnailDisplay.removeAttribute("style");
              }

              thumbnailDisplay.querySelector("strong").textContent = "";
              thumbnailDisplay.querySelector("strong").removeAttribute("style");

              timelineClick(thumbnailDisplay);
            }

            function resize() {
              changeThumbnailSize();

              progressBar.removeEventListener(
                "touchstart",
                touchStartAndMove,
                false,
              );
              progressBar.removeEventListener("touchend", touchEnd, false);
              progressBar.removeEventListener(
                "touchmove",
                touchStartAndMove,
                false,
              );

              progressBar.addEventListener(
                "touchstart",
                touchStartAndMove,
                false,
              );
              progressBar.addEventListener("touchend", touchEnd, false);
              progressBar.addEventListener(
                "touchmove",
                touchStartAndMove,
                false,
              );
            }

            changeThumbnailSize();

            progressBar.addEventListener(
              "touchstart",
              touchStartAndMove,
              false,
            );
            progressBar.addEventListener("touchend", touchEnd, false);
            progressBar.addEventListener("touchmove", touchStartAndMove, false);

            window.addEventListener("resize", resize, false);
            window.addEventListener("orientationchange", resize, false);
          });
        });
    }
  }

  function thumbnailTips(player) {
    const parser = new WebVTTParser(),
      track = video.querySelector("track[name='thumbnails']");

    if (track) {
      axios
        .get(video.querySelector("track[name='thumbnails']").src)
        .then((response) => {
          const tips = parser.parse(response.data, "metadata").cues;

          let width = 0,
            height = 0,
            images = [];

          createThumbnailTips(tips, images);

          player.on("loadedmetadata", function () {
            const progressBar = document.querySelector(".vjs-progress-holder");
            const progressBarContainer =
              player.controlBar.progressControl.children_[1].el_;

            const el = document.createElement("div");
            el.classList.add("vjs-thumbnail-display");
            el.innerHTML = `
              <strong></strong>
              <div>
                <span></span>
                <img src="">
              </div>
            `;

            progressBarContainer.append(el);

            const thumbnailDisplay = document.querySelector(
              ".vjs-thumbnail-display",
            );

            function changeThumbnailSize() {
              if (window.innerWidth > 767) {
                width = 150;
                height = 85;
                thumbnailDisplay.querySelector("div").style.cssText =
                  "width: 150px; height: 85px";
              } else {
                width = 90;
                height = 50;
                thumbnailDisplay.querySelector("div").style.cssText =
                  "width: 90px; height: 50px";
              }
            }

            const markerTip = thumbnailDisplay.querySelector("strong");
            let markers = [];

            document.querySelectorAll(".vjs-marker").forEach((marker) => {
              markers.push({
                text: marker.getAttribute("data-text"),
                time: +marker.getAttribute("data-time"),
              });
            });

            function mouseEnterAndMove(e) {
              const secondToPx =
                progressBar.getBoundingClientRect().width / player.duration();
              const xCoord = e.clientX - progressBar.getBoundingClientRect().x;
              const currentTime = Math.floor(xCoord / secondToPx);

              thumbnailDisplay.querySelector("span").textContent = createTime(
                currentTime < 0
                  ? 0
                  : currentTime > player.duration()
                    ? player.duration()
                    : currentTime,
              );

              thumbnailDisplay.style.display = "flex";
              thumbnailDisplay.style.left = xCoord - (width + 10) / 2 + "px";

              if (xCoord < (width + 10) / 2) {
                thumbnailDisplay.style.left = 0;
              }

              if (
                progressBar.getBoundingClientRect().width - xCoord <
                (width + 10) / 2
              ) {
                thumbnailDisplay.style.left =
                  progressBar.getBoundingClientRect().width -
                  (width + 10) +
                  "px";
              }

              changeThumbnail(images, thumbnailDisplay, currentTime);
            }

            function mouseLeave() {
              if (thumbnailDisplay.getAttribute("style")) {
                thumbnailDisplay.removeAttribute("style");
              }
            }

            function mouseUp() {
              timelineClick(thumbnailDisplay);
            }

            function mouseMoveAfterMouseDown(event) {
              const secondToPx =
                progressBar.getBoundingClientRect().width / player.duration();
              const xCoord =
                event.clientX - progressBar.getBoundingClientRect().x;
              const currentTime = Math.floor(xCoord / secondToPx);

              mouseEnterAndMove(event);
              searchMarkers(markers, markerTip, currentTime);
            }

            function resize() {
              changeThumbnailSize();

              progressBar.removeEventListener(
                "mouseenter",
                mouseEnterAndMove,
                false,
              );
              progressBar.removeEventListener("mouseleave", mouseLeave, false);
              progressBar.removeEventListener(
                "mousemove",
                mouseEnterAndMove,
                false,
              );

              progressBar.addEventListener(
                "mouseenter",
                mouseEnterAndMove,
                false,
              );
              progressBar.addEventListener("mouseleave", mouseLeave, false);
              progressBar.addEventListener(
                "mousemove",
                mouseEnterAndMove,
                false,
              );
            }

            changeThumbnailSize();

            document.querySelector(".vjs-progress-holder").addEventListener(
              "mousedown",
              (e) => {
                mouseEnterAndMove(e);

                document.body.addEventListener(
                  "mousemove",
                  mouseMoveAfterMouseDown,
                  false,
                );
              },
              false,
            );
            progressBar.addEventListener("mousemove", mouseEnterAndMove, false);
            progressBar.addEventListener("mouseleave", mouseLeave, false);
            progressBar.addEventListener("mousemove", mouseEnterAndMove, false);
            document.body.addEventListener(
              "mouseup",
              () => {
                if (thumbnailDisplay.getAttribute("style")) {
                  mouseLeave();
                  mouseUp();

                  document.body.removeEventListener(
                    "mousemove",
                    mouseMoveAfterMouseDown,
                    false,
                  );
                }
              },
              false,
            );

            window.addEventListener("resize", resize, false);
            window.addEventListener("orientationchange", resize, false);
          });
        });
    }
  }

  function showTips() {
    window.addEventListener(
      "mouseover",
      (e) => {
        const target = e.target;

        if (target && target.classList.contains("vjs-marker")) {
          const thumbnail = document
            .querySelector(".vjs-thumbnail-display")
            .querySelector("strong");

          thumbnail.textContent = target.getAttribute("data-text");
          thumbnail.style.display = "block";
        }
      },
      false,
    );

    window.addEventListener(
      "mouseout",
      (e) => {
        const target = e.target;

        if (target && target.classList.contains("vjs-marker")) {
          const thumbnail = document
            .querySelector(".vjs-thumbnail-display")
            .querySelector("strong");

          thumbnail.textContent = "";
          thumbnail.removeAttribute("style");
        }
      },
      false,
    );
  }

  function sections(player) {
    window.addEventListener(
      "click",
      (e) => {
        const target = e.target;

        if (
          target &&
          (target.classList.contains("video-page__list-section") ||
            target.closest(".video-page__list-section"))
        ) {
          if (target.getAttribute("data-point")) {
            player.currentTime(target.getAttribute("data-point"));
          } else {
            player.currentTime(
              target
                .closest(".video-page__list-section")
                .getAttribute("data-point"),
            );
          }

          window.scrollTo(0, 0);
        }
      },
      false,
    );
  }

  function hideQualitySelectorMenu(player) {
    if (player) {
      player.on("userinactive", () => {
        const qualitySelectorMenu = document.querySelector(
          ".vjs-quality-selector .vjs-menu.vjs-lock-showing",
        );

        if (qualitySelectorMenu) {
          qualitySelectorMenu.classList.remove("vjs-lock-showing");
          qualitySelectorMenu.classList.add("vjs-hidden");
        }
      });
    }
  }

  showTips();

  if (video) {
    if (video.muted) {
      video.volume = 0;
    }

    const sources = video.querySelectorAll("source");
    if (sources[0].getAttribute("label")) {
      const vj = videojs(
        video,
        {
          aspectRatio: "16:9",
          html5: {
            vhs: {
              // withCredentials: true,
              overrideNative: true,
              useDevicePixelRatio: true,
              limitRenditionByPlayerDimensions: false,
            },
          },
          controlBar: {
            pictureInPictureToggle: false,
            fullscreenToggle: false,
            children: MOBILE_PLATFORM ? mobileControlButtons : controlButtons,
          },
          bigPlayButton: !MOBILE_PLATFORM,
          plugins: {
            hotkeys: {
              volumeStep: 0.1,
              seekStep: 10,
              enableModifiersForNumbers: true,
              enableVolumeScroll: false,
            },
          },
        },
        function () {
          const pl = this;
          pl.controlBar.addChild("QualitySelector");
          // pl.controlBar.addChild("pictureInPictureToggle");
          pl.controlBar.addChild("fullscreenToggle");
        },
      );

      vj.controlBar.progressControl.addChild("currentTimeDisplay", {}, 0).el();
      vj.controlBar.progressControl.addChild("durationDisplay").el();

      vj.mobileUi(overlayOptions);
      vj.landscapeFullscreen({
        fullscreen: {
          enterOnRotate: false,
          exitOnRotate: false,
          alwaysInLandscapeMode: true,
          iOS: false,
        },
      });
      markerTips(vj);
      hideQualitySelectorMenu(vj);

      if (!MOBILE_PLATFORM) {
        thumbnailTips(vj);
      } else {
        mobileThumbnailTips(vj);
        isMobilePlayer(video);
      }

      sections(vj);
    } else {
      const vj = videojs(video, {
        aspectRatio: "16:9",
        controlBar: {
          pictureInPictureToggle: false,
          children: MOBILE_PLATFORM ? mobileControlButtons : controlButtons,
        },
        bigPlayButton: !MOBILE_PLATFORM,
        html5: {
          vhs: {
            // withCredentials: true,
            overrideNative: true,
            useDevicePixelRatio: true,
            limitRenditionByPlayerDimensions: false,
          },
        },
        // playbackRates: [0.5, 1, 1.5, 2],
        plugins: {
          hlsQualitySelector: {
            displayCurrentQuality: false,
          },
          hotkeys: {
            volumeStep: 0.1,
            seekStep: 10,
            enableModifiersForNumbers: true,
            enableVolumeScroll: false,
          },
        },
      });

      vj.controlBar.progressControl.addChild("currentTimeDisplay", {}, 0).el();
      vj.controlBar.progressControl.addChild("durationDisplay").el();

      vj.mobileUi(overlayOptions);
      vj.landscapeFullscreen({
        fullscreen: {
          enterOnRotate: false,
          exitOnRotate: false,
          alwaysInLandscapeMode: true,
          iOS: false,
        },
      });
      markerTips(vj);
      hideQualitySelectorMenu(vj);

      if (!MOBILE_PLATFORM) {
        thumbnailTips(vj);
      } else {
        mobileThumbnailTips(vj);
        isMobilePlayer(video);
      }

      sections(vj);
    }
  }
};

export default player;
