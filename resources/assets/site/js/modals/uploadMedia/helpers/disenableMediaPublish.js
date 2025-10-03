export class DisenableMediaPublish {
  constructor(isVideo = true) {
    this.#init(isVideo);
  }

  #checkTimeSections(array, isVideo, time = false) {
    if (array.length && isVideo) {
      for (const item of array) {
        const value = item.value.trim();

        if (!value || (time && value.length < 5)) {
          return false;
        }
      }
    }

    return true;
  }

  #init(isVideo) {
    const sectionTime = document.querySelectorAll(
      ".upload-media-form__section-time",
    );
    const sectionTitle = document.querySelectorAll(
      ".upload-media-form__section-title",
    );

    if (
      document.querySelector("#videoUploadFormTitle").value.trim() &&
      document
        .querySelector(".upload-media-form__search-select--categories")
        .querySelectorAll(".upload-media-form__search-selected").length > 0 &&
      this.#checkTimeSections(sectionTime, isVideo, true) &&
      this.#checkTimeSections(sectionTitle, isVideo)
    ) {
      document.querySelector("#videoUploadFormSubmit").disabled = false;
    } else {
      document.querySelector("#videoUploadFormSubmit").disabled = true;
    }
  }
}
