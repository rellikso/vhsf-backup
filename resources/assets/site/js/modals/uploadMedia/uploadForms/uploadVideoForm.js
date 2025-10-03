import autosize from "autosize";
import videojs from "video.js";
import "videojs-mobile-ui";
import "videojs-hotkeys";
import { Preloader } from "../../../services";
import UploadReelForm from "./uploadReelForm";
import { CreateTime, Request } from "../../../../../scripts";
import {
  closeUploadMediaForm,
  DisenableMediaPublish,
  SearchSelects,
} from "../helpers";
import { MOBILE_PLATFORM } from "../../../../../constants";
import { isMobilePlayer, seekBarModification } from "../../../services";

class UploadVideoForm {
  #body = document.body;
  #token = document.querySelector('meta[name="csrf-token"]').content;
  #sectionClass = "upload-media-form__section";
  #sectionRemoveClass = "upload-media-form__section-remove";
  #sectionTimeClass = "upload-media-form__section-time";
  #sectionTitleClass = "upload-media-form__section-title";
  #changeActiveClass = "upload-media-form__change--active";
  #sectionsWrapperClass = ".upload-media-form__sections-wrapper";
  #videoPlayerId = "#videoUploadPlayer";
  #container = document.querySelector(".upload-media-form");
  #defaultVideoText = "Drag and drop file to upload";
  #defaultThumbnailText = "Upload custom thumbnail";
  #uploadText = "Uploading file...";
  #uploadTextError = "Oops, something went wrong...";
  #uploadTextCanceled = "The upload was cancelled...";
  #previewText = "Upload a video first";
  #errorUploadFileTimeoutTime = 3000;
  #errorColor = "#BD1125";
  #fileTypeVideo = "video";
  #fileTypeThumbnail = "thumbnail";
  #vjPlayer = null;
  #publishFlag = true;
  #abortController = null;
  #searchSelects = new SearchSelects();

  constructor({
    video_type,
    video_id,
    playlist,
    path,
    default_poster,
    default_preview,
  }) {
    this.#init({
      video_type,
      video_id,
      playlist,
      path,
      default_poster,
      default_preview,
    });
  }

  #player(url) {
    if (this.#vjPlayer) {
      this.#vjPlayer.dispose();
      this.#vjPlayer = null;
    }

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
    const video = document.querySelector(this.#videoPlayerId);

    seekBarModification(videojs.getComponent("SeekBar"));

    this.#vjPlayer = videojs(video, {
      aspectRatio: "16:9",
      html5: {
        vhs: {
          overrideNative: true,
          useDevicePixelRatio: true,
          limitRenditionByPlayerDimensions: false,
        },
      },
      controlBar: {
        pictureInPictureToggle: false,
        children: MOBILE_PLATFORM ? mobileControlButtons : controlButtons,
      },
      restoreEl: true,
      plugins: {
        hotkeys: {
          volumeStep: 0.1,
          seekStep: 10,
          enableModifiersForNumbers: true,
          enableVolumeScroll: false,
        },
      },
    });

    this.#vjPlayer.src({ type: "video/mp4", src: url });
    this.#vjPlayer.controlBar.progressControl
      .addChild("currentTimeDisplay", {}, 0)
      .el();
    this.#vjPlayer.controlBar.progressControl.addChild("durationDisplay").el();
    this.#vjPlayer.mobileUi(overlayOptions);

    MOBILE_PLATFORM ? isMobilePlayer(video) : null;
  }

  #addSection = () => {
    const layout = `
      <input class="modal-component__input modal-component__input--m-0 ${this.#sectionTimeClass}" type="text" name="sections_time[]" placeholder="00:00" form="uploadForm" autocomplete="off" required>
      <input class="modal-component__input modal-component__input--m-0 upload-media-form__section-title" type="text" name="sections_title[]" placeholder="Title" form="uploadForm" autocomplete="off" required>
      <button class="regular-button regular-button--dark upload-media-form__back modal-component__button modal-component__button--flex ${this.#sectionRemoveClass}" type="button">
        <img src="${assets_url}/images/trash-can.svg" alt="Trash can icon">
      </button>
    `;

    const div = document.createElement("div");
    div.classList.add(this.#sectionClass);
    div.innerHTML = layout;

    const sectionsWrapper = document.querySelector(this.#sectionsWrapperClass);
    sectionsWrapper.append(div);

    new DisenableMediaPublish();
  };

  #removeSection = (e) => {
    const target = e.target;

    if (
      target &&
      (target.classList.contains(this.#sectionRemoveClass) ||
        target.closest(`.${this.#sectionRemoveClass}`))
    ) {
      target.closest(`.${this.#sectionClass}`).remove();

      new DisenableMediaPublish();
    }
  };

  #setTimeOfSection = (e) => {
    const target = e.target;

    if (target && target.classList.contains(this.#sectionTimeClass)) {
      target.value = target.value.replace(/[^\d:]+/g, "");

      if (target.value.length > 4) {
        target.value = target.value.slice(0, 5);
      }

      if (
        target.value[target.value.length - 1] === ":" &&
        (target.value.length > 3 || target.value.length < 3)
      ) {
        target.value = target.value.replace(":", "");
      }

      if (target.value.length > 1 && target.value.length < 3) {
        target.value = target.value + ":";
      }

      if (+target.value[0] > 5) {
        target.value = 5;
      }

      if (+target.value[3] > 5) {
        target.value = target.value.slice(0, -1) + 5;
      }

      new DisenableMediaPublish();
    }
  };

  #checkTimeOfSection = (e) => {
    const target = e.target;

    if (target && target.classList.contains(this.#sectionTimeClass)) {
      const time = new CreateTime(
        Math.floor(
          document.querySelector(this.#videoPlayerId).querySelector("video")
            .duration,
        ),
      ).time;
      const durationTime = time.split(":")[0].length > 1 ? time : `0${time}`;

      const sectionTimeElements = document.querySelectorAll(
        `.${this.#sectionTimeClass}`,
      );

      function checkingDuplicationTimeInOtherTimeSections() {
        sectionTimeElements.forEach((time) => {
          if (time.value === target.value && time !== target) {
            target.value = "";
          }
        });

        new DisenableMediaPublish();
      }

      if (target.value.length === 1 && +target.value <= +durationTime[0]) {
        target.value = `${target.value}0:00`;
        checkingDuplicationTimeInOtherTimeSections();
        return;
      }

      if (
        target.value.length === 3 &&
        +target.value.slice(0, 2) <= +durationTime.slice(0, 2)
      ) {
        target.value = `${target.value}00`;
        checkingDuplicationTimeInOtherTimeSections();
        return;
      }

      if (target.value.length === 1 && +target.value > +durationTime[0]) {
        target.value = durationTime;
        checkingDuplicationTimeInOtherTimeSections();
        return;
      }

      if (
        target.value.length === 3 &&
        +target.value.slice(0, 2) > +durationTime.slice(0, 2)
      ) {
        target.value = durationTime;
        checkingDuplicationTimeInOtherTimeSections();
        return;
      }

      if (target.value.length === 4) {
        if (+target.value.slice(0, 2) === +durationTime.slice(0, 2)) {
          if (+target.value[3] <= +durationTime[3]) {
            target.value = `${target.value}0`;
          } else {
            target.value = durationTime;
          }
          checkingDuplicationTimeInOtherTimeSections();
          return;
        } else if (+target.value.slice(0, 2) < +durationTime.slice(0, 2)) {
          target.value = `${target.value}0`;
          checkingDuplicationTimeInOtherTimeSections();
          return;
        } else {
          target.value = durationTime;
          checkingDuplicationTimeInOtherTimeSections();
          return;
        }
      }

      if (target.value.length === 5) {
        if (+target.value.slice(0, 2) === +durationTime.slice(0, 2)) {
          if (+target.value.slice(3, 5) <= +durationTime.slice(3, 5)) {
            target.value = target.value;
          } else {
            target.value = durationTime;
          }
          checkingDuplicationTimeInOtherTimeSections();
          return;
        } else if (+target.value.slice(0, 2) < +durationTime.slice(0, 2)) {
          target.value = `${target.value}`;
          checkingDuplicationTimeInOtherTimeSections();
          return;
        } else {
          target.value = durationTime;
          checkingDuplicationTimeInOtherTimeSections();
          return;
        }
      }

      if (target.value.length > 5) {
        target.value = target.value.slice(0, 5);
        checkingDuplicationTimeInOtherTimeSections();
        return;
      }
    }
  };

  #removeTimeOfSection = (e) => {
    const target = e.target;

    if (target && target.classList.contains(this.#sectionTimeClass)) {
      if (e.key === "Backspace" && target.value.length === 3) {
        target.value = target.value.slice(0, 2);
      }
    }
  };

  #checkTitleOfSection = (e) => {
    const target = e.target;

    if (target && target.classList.contains(this.#sectionTitleClass)) {
      new DisenableMediaPublish();
    }
  };

  async #getReelModal(fileData) {
    const { ok, data } = await Request.get({
      url: `/api/upload-type-reel-form-modal`,
      signal: this.#abortController.signal,
    });

    if (ok) {
      new Preloader().remove();

      this.#container.innerHTML = data;

      new UploadReelForm(fileData);
    } else {
      new Preloader().error(this.#container);
    }
  }

  async #uploadFile({
    dropFile,
    progressBar,
    loadingElement,
    inputVideo,
    inputVideoType,
    inputPath,
    inputPlaylist,
    fileName,
    cancelButton,
    contentBlock,
    contentFile,
    contentPreview,
    replaceButton,
    uploadBlock,
    inputDefaultPoster,
    inputDefaultPreview,
    formSubmit,
    defaultText,
    fileType,
  }) {
    const previewName = document.querySelector("#uploadFormPreviewName");
    const contentBlockPreview = document.querySelector(
      ".upload-media-form__content--preview",
    );
    const uploadBlockPreview = document.querySelector(
      ".upload-media-form__upload-block--preview",
    );
    const inputFileVideo = document.querySelector(
      ".upload-media-form__input-file--video",
    );
    const inputFileThumbnail = document.querySelector(
      ".upload-media-form__input-file--thumbnail",
    );
    const inputCustomPoster = document.querySelector("#uploadFormCustomPoster");
    const inputCustomPreview = document.querySelector(
      "#uploadFormCustomPreview",
    );
    const inputCustomThumbnail = document.querySelector(
      "#uploadFormCustomThumb",
    );
    const previews = document.querySelectorAll(".upload-media-form__change");
    const selectThumbnail = document.querySelector(
      ".upload-media-form__select-thumbnail",
    );
    const video = document.querySelector(`${this.#videoPlayerId} video`);

    [
      fileName,
      progressBar,
      cancelButton,
      contentBlock,
      replaceButton,
      uploadBlock,
    ].forEach((element) => element.removeAttribute("style"));
    loadingElement.textContent = defaultText;
    inputFileVideo.disabled = false;
    inputFileThumbnail.disabled = false;

    if (fileType === this.#fileTypeVideo) {
      [uploadBlockPreview, contentBlockPreview].forEach((element) =>
        element.removeAttribute("style"),
      );
    }

    this.#abortController = new AbortController();

    const formData = new FormData();
    formData.append("token", this.#token);
    formData.append("custom_thumb", inputCustomThumbnail.value);

    if (fileType === this.#fileTypeVideo) {
      formData.append("video_file", dropFile);

      const inputPosterValue = inputDefaultPoster.value;
      const inputPreviewValue = inputDefaultPreview.value;

      if (inputPosterValue.length > 0 && inputPreviewValue.length > 0) {
        formData.append("default_poster", inputPosterValue);
        formData.append("default_preview", inputPreviewValue);
      }
    }

    if (fileType === this.#fileTypeThumbnail) {
      formData.append("thumb_file", dropFile);
    }

    if (inputVideo.value) {
      formData.append("video_id", inputVideo.value);
      formData.append("path", inputPath.value);
      formData.append("video_type", inputVideoType.value);
    }

    if (fileType === this.#fileTypeVideo && inputVideo.value) {
      formData.append("playlist", inputPlaylist.value);
    }

    if (fileType === this.#fileTypeThumbnail && inputVideo.value) {
      formData.append("custom_poster", inputCustomPoster.value);
      formData.append("custom_preview", inputCustomPreview.value);
      formData.append("default_poster", "");
      formData.append("default_preview", "");
    }

    formSubmit.disabled = true;

    function removeBlocksStyles() {
      [fileName, progressBar, cancelButton].forEach((element) =>
        element.removeAttribute("style"),
      );
    }

    function restylingBlocks() {
      contentBlock.style.display = "flex";
      replaceButton.style.display = "inline-block";
      uploadBlock.style.display = "none";
    }

    const previewStyling = (e) => {
      const target = e.target;

      if (
        target &&
        (target.classList.contains("upload-media-form__change") ||
          target.closest(".upload-media-form__change"))
      ) {
        const image = target.closest(".upload-media-form__change");

        previews.forEach((preview) => {
          preview.classList.remove(this.#changeActiveClass);
        });

        image.classList.add(this.#changeActiveClass);
        inputCustomThumbnail.value = target.getAttribute("data-id");
      }
    };

    video.pause();

    const { ok, data } = await Request.post({
      url: "/uploadfile",
      data: formData,
      onUploadProgress: ({ loaded, total }) => {
        const percentCompleted = Math.round((loaded * 100) / total) * 2;
        fileName.style.display = "none";
        progressBar.style.display = "block";
        cancelButton.style.display = "block";
        loadingElement.textContent = this.#uploadText;
        inputFileVideo.disabled = true;
        inputFileThumbnail.disabled = true;
        contentPreview.removeAttribute("style");

        const progressValue = progressBar.querySelector(
          ".upload-media-form__progress-value",
        );
        progressValue.style.width = percentCompleted + "px";

        cancelButton.addEventListener("click", () => {
          this.#abortController.abort();
        });

        if (fileType === this.#fileTypeVideo) {
          previewName.textContent = "Waiting for file to be processed...";
        } else {
          selectThumbnail.style.display = "none";
        }
      },
      signal: this.#abortController.signal,
    });

    const {
      video_id,
      path,
      playlist,
      video_type,
      custom_poster,
      custom_preview,
      default_poster,
      default_preview,
    } = data;

    if (ok) {
      if (playlist) {
        if (video_type === "reel") {
          new Preloader().regular(this.#body);
          this.#container.style.overflow = "hidden";
          this.#searchSelects.removeActions();
          this.#getReelModal(data);
        } else {
          inputVideo.value = video_id;
          inputPath.value = path;
          inputPlaylist.value = playlist;
          inputDefaultPoster.value = default_poster;
          inputDefaultPreview.value = default_preview;
          inputVideoType.value = video_type;
          this.#player(`/storage/${playlist}`);
          uploadBlockPreview.style.display = "none";
          contentBlockPreview.style.display = "flex";
          previewName.textContent = this.#previewText;
          contentPreview.src = "";
          contentPreview.src = `/storage/${default_preview}?${Date.now()}`;
          document.querySelector(this.#sectionsWrapperClass).innerHTML = "";
        }
      } else {
        inputVideo.value = video_id;
        inputPath.value = path;
        inputCustomPoster.value = custom_poster;
        inputCustomPreview.value = custom_preview;
        contentFile.src = "";
        contentFile.src = `/storage/${custom_preview}?${Date.now()}`;
        inputCustomThumbnail.value = 1;
        if (inputPlaylist.value.length > 0) {
          previews[1].classList.remove(this.#changeActiveClass);
          previews[0].classList.add(this.#changeActiveClass);
        }

        window.removeEventListener("click", previewStyling, false);
        window.addEventListener("click", previewStyling, false);
      }

      removeBlocksStyles();
      restylingBlocks();
      loadingElement.textContent = defaultText;
      inputFileVideo.disabled = false;
      inputFileThumbnail.disabled = false;
      new DisenableMediaPublish();
    } else {
      removeBlocksStyles();
      loadingElement.style.color = this.#errorColor;
      loadingElement.textContent =
        data === "canceled" ? this.#uploadTextCanceled : this.#uploadTextError;
      previewName.textContent = this.#previewText;
      uploadBlockPreview.style.display = "none";
      contentBlockPreview.style.display = "flex";

      setTimeout(() => {
        loadingElement.removeAttribute("style");
        if (fileType === this.#fileTypeVideo) {
          restylingBlocks();
        } else {
          if (inputCustomPoster.value) {
            restylingBlocks();
          } else {
            selectThumbnail.removeAttribute("style");
          }
        }
        loadingElement.textContent = defaultText;
        inputFileVideo.disabled = false;
        inputFileThumbnail.disabled = false;
        new DisenableMediaPublish();
      }, this.#errorUploadFileTimeoutTime);
    }
  }

  #selectFile(data) {
    const { element, field, ...other } = data;

    const uploadFileHandler = (dropFile) =>
      this.#uploadFile({
        dropFile,
        ...other,
      });

    element.addEventListener(
      "change",
      (e) => {
        uploadFileHandler(e.target.files[0]);
        e.target.value = "";
      },
      false,
    );

    if (field) {
      ["dragenter", "dragover", "dragleave", "drop"].forEach((event) => {
        field.addEventListener(
          event,
          (e) => {
            e.preventDefault();
            e.stopPropagation();

            if (event === "drop") {
              uploadFileHandler(e.dataTransfer.files[0]);
              e.target.value = "";
            }
          },
          false,
        );
      });
    }
  }

  #closeModal(value, path) {
    this.#abortController.abort();

    const formCloseButton = document.querySelector(".upload-media-form__close");
    const formBackButton = document.querySelector(".upload-media-form__back");

    [formCloseButton, formBackButton].forEach((button) =>
      button.addEventListener(
        "click",
        () => {
          this.#searchSelects.removeActions();

          closeUploadMediaForm({
            id: value,
            type: this.#fileTypeVideo,
            path,
            container: this.#container,
          });
        },
        false,
      ),
    );
  }

  #init({
    video_type,
    video_id,
    playlist,
    path,
    default_poster,
    default_preview,
  }) {
    this.#container.removeAttribute("style");
    document.querySelector("#uploadFormVideoToken").value = this.#token;

    const inputUploadVideo = document.querySelector("#uploadFormVideo");
    const inputUploadThumbnail = document.querySelector("#uploadFormThumbnail");
    const videoLoading = document.querySelector("#uploadFormVideoLoading");
    const videoName = document.querySelector("#uploadFormVideoName");
    const videoProgressBar = document.querySelector("#uploadFormVideoProgress");
    const thumbnailLoading = document.querySelector(
      "#uploadFormThumbnailLoading",
    );
    const thumbnailName = document.querySelector("#uploadFormThumbnailName");
    const thumbnailProgressBar = document.querySelector(
      "#uploadFormThumbnailProgress",
    );
    const cancelButtonVideo = document.querySelector(
      ".upload-media-form__cancel--video",
    );
    const cancelButtonThumbnail = document.querySelector(
      ".upload-media-form__cancel--thumbnail",
    );
    const contentBlockVideo = document.querySelector(
      ".upload-media-form__content--video",
    );
    const contentBlockThumbnail = document.querySelector(
      ".upload-media-form__content--thumbnail",
    );
    const contentUploadVideo = document.querySelector(
      ".upload-media-form__upload-video",
    );
    const contentUploadThumbnail = document.querySelector(
      ".upload-media-form__upload-thumbnail",
    );
    const contentUploadPreview = document.querySelector(
      ".upload-media-form__upload-preview",
    );
    const replaceButtonVideo = document.querySelector(
      ".upload-media-form__replace--video",
    );
    const replaceButtonThumbnail = document.querySelector(
      ".upload-media-form__replace--thumbnail",
    );
    const uploadBlockVideo = document.querySelector(
      ".upload-media-form__upload-block--video",
    );
    const uploadBlockThumbnail = document.querySelector(
      ".upload-media-form__upload-block--thumbnail",
    );
    const addSectionButton = document.querySelector(
      ".upload-media-form__add-section",
    );
    const inputVideo = document.querySelector("#uploadFormVideoId");
    const inputPlaylist = document.querySelector("#uploadFormPlaylist");
    const inputDefaultPoster = document.querySelector(
      "#uploadFormDefaultPoster",
    );
    const inputDefaultPreview = document.querySelector(
      "#uploadFormDefaultPreview",
    );
    const inputPath = document.querySelector("#uploadFormPath");
    const inputVideoType = document.querySelector("#uploadFormVideoType");
    const formTitle = document.querySelector("#videoUploadFormTitle");
    const formDescription = document.querySelector(
      "#videoUploadFormDescription",
    );
    const formSubmit = document.querySelector("#videoUploadFormSubmit");
    const inputFieldVideo = document.querySelector(
      ".upload-media-form__input-field--video",
    );
    const inputFieldThumbnail = document.querySelector(
      ".upload-media-form__input-field--thumbnail",
    );
    const sectionsTitles = document.querySelectorAll(
      ".upload-media-form__section-title",
    );

    this.#abortController = new AbortController();

    inputVideo.value = video_id;
    inputPath.value = path;
    inputPlaylist.value = playlist;
    inputDefaultPoster.value = default_poster;
    inputDefaultPreview.value = default_preview;
    inputVideoType.value = video_type;
    this.#player(`/storage/${playlist}`);
    contentUploadPreview.src = `/storage/${default_preview}?${Date.now()}`;

    const commonSelectFileValues = {
      inputVideo,
      inputVideoType,
      inputPath,
      inputPlaylist,
      inputDefaultPoster,
      inputDefaultPreview,
      formSubmit,
    };

    formSubmit.addEventListener(
      "click",
      () => {
        new Preloader().regular(this.#body);
        this.#publishFlag = false;
      },
      false,
    );

    [formTitle, formDescription].forEach((element) =>
      element.addEventListener(
        "input",
        (e) => {
          e.target.value = e.target.value.trimLeft();
          new DisenableMediaPublish();
        },
        false,
      ),
    );

    [formTitle, formDescription].forEach((element) => autosize(element));

    this.#closeModal(inputVideo.value, inputPath.value);

    [inputUploadVideo, replaceButtonVideo].forEach((element, i) =>
      this.#selectFile({
        element,
        progressBar: videoProgressBar,
        loadingElement: videoLoading,
        fileName: videoName,
        cancelButton: cancelButtonVideo,
        contentBlock: contentBlockVideo,
        contentFile: contentUploadVideo,
        contentPreview: contentUploadPreview,
        replaceButton: replaceButtonVideo,
        uploadBlock: uploadBlockVideo,
        defaultText: this.#defaultVideoText,
        fileType: this.#fileTypeVideo,
        field: i === 0 ? inputFieldVideo : null,
        ...commonSelectFileValues,
      }),
    );

    [inputUploadThumbnail, replaceButtonThumbnail].forEach((element, i) =>
      this.#selectFile({
        element,
        progressBar: thumbnailProgressBar,
        loadingElement: thumbnailLoading,
        fileName: thumbnailName,
        cancelButton: cancelButtonThumbnail,
        contentBlock: contentBlockThumbnail,
        contentFile: contentUploadThumbnail,
        contentPreview: contentUploadPreview,
        replaceButton: replaceButtonThumbnail,
        uploadBlock: uploadBlockThumbnail,
        defaultText: this.#defaultThumbnailText,
        fileType: this.#fileTypeThumbnail,
        field: i === 0 ? inputFieldThumbnail : null,
        ...commonSelectFileValues,
      }),
    );

    addSectionButton.removeEventListener("click", this.#addSection, false);
    window.removeEventListener("click", this.#removeSection, false);
    window.removeEventListener("keydown", this.#removeTimeOfSection, false);
    window.removeEventListener("change", this.#checkTimeOfSection, false);
    [this.#setTimeOfSection, this.#checkTitleOfSection].forEach((func) =>
      window.removeEventListener("input", func, false),
    );

    addSectionButton.addEventListener("click", this.#addSection, false);
    window.addEventListener("click", this.#removeSection, false);
    window.addEventListener("keydown", this.#removeTimeOfSection, false);
    window.addEventListener("change", this.#checkTimeOfSection, false);
    [this.#setTimeOfSection, this.#checkTitleOfSection].forEach((func) =>
      window.addEventListener("input", func, false),
    );

    window.addEventListener(
      "unload",
      () => {
        if (this.#publishFlag) {
          this.#searchSelects.removeActions();

          closeUploadMediaForm({
            id: inputVideo.value,
            type: this.#fileTypeVideo,
            path: inputPath.value,
            container: this.#container,
          });
        }
      },
      false,
    );
  }
}

export default UploadVideoForm;
