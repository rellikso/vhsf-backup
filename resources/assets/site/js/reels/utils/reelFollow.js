import axios from "axios";

export const reelFollow = (e, reelData) => {
  const target = e.target;

  if (target && target.classList.contains("reel-follow")) {
    const followButtons = document.querySelectorAll([".reel-follow"]),
      mobileButton = document.querySelector(".reel-page__reel-follow"),
      desktopButton = document.querySelector(".reel-desktop__author-follow"),
      followers = document.querySelector(".reel-followers");

    followButtons.forEach((btn) => {
      btn.disable = true;
    });

    axios
      .post("/follow", {
        author_id: target.getAttribute("data-id"),
      })
      .then(({ data }) => {
        followers.textContent = data.count;

        if (data.result == 1) {
          followButtons.forEach((btn) => {
            btn.textContent = "Following";
            btn.disable = false;
          });

          reelData.following = 1;
          reelData.author.followers += 1;

          desktopButton.classList.remove("regular-button--light");
          desktopButton.classList.add(
            "regular-button--dark",
            "reel-desktop__author-follow--following",
          );
        }

        if (data.result == 0) {
          followButtons.forEach((btn) => {
            btn.textContent = "Follow";
            btn.disable = false;
          });

          reelData.following = 0;
          reelData.author.followers -= 1;

          desktopButton.classList.remove(
            "regular-button--dark",
            "reel-desktop__author-follow--following",
          );
          desktopButton.classList.add("regular-button--light");
        }
      })
      .catch((error) => {
        followButtons.forEach((btn) => {
          btn.disable = false;
        });
      });
  }
};
