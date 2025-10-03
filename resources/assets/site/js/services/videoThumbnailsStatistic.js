import { Request } from "../../../scripts";

export function videoThumbnailsStatistic() {
  const imageClass = ".video-list-template__image";

  window.addEventListener(
    "click",
    async (e) => {
      const target = e.target;

      if (
        target &&
        (target.classList.contains("video-list-template__display") ||
          target.classList.contains("video-list-template__title"))
      ) {
        e.preventDefault();

        const item = target.closest(".video-list-template__item");
        const link = item.querySelector(
          ".video-list-template__video-container",
        );

        await Request.post({
          url: "/thumb_click",
          data: {
            video_id: link.href.split("-")[link.href.split("-").length - 1],
            thumb_id: item
              .querySelector(imageClass)
              .src.split("/")
              [
                item.querySelector(imageClass).src.split("/").length - 1
              ].replace(".jpg", "")
              .split("_")[0],
          },
        });

        location.href = link.href;
      }
    },
    false,
  );
}
