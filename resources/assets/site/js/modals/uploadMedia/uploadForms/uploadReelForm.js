import autosize from "autosize";
import { Request } from "../../../../../scripts";
import { Preloader } from "../../../services";
import reelPlayer from "../../../reelPlayer";
import UploadVideoForm from "./uploadVideoForm";
import {
  closeUploadMediaForm,
  DisenableMediaPublish,
  SearchSelects,
} from "../helpers";

class UploadReelForm {
  #body = document.body;
  #token = document.querySelector('meta[name="csrf-token"]').content;
  #container = document.querySelector(".upload-media-form");
  #defaultText = "Drag and drop file to upload";
  #postersItemClass = "upload-media-form__posters-item";
  #postersItemActiveClass = "upload-media-form__posters-item--active";
  #uploadText = "Uploading file...";
  #uploadTextError = "Oops, something went wrong...";
  #uploadTextCanceled = "The upload was cancelled...";
  #errorUploadFileTimeoutTime = 3000;
  #errorColor = "#BD1125";
  #fileType = "reel";
  #publishFlag = true;
  #abortController = null;
  #searchSelects = new SearchSelects();

  constructor({ video_id, playlist, path, posters }) {
    this.#init({ video_id, playlist, path, posters });
  }

  #createPlayer(url) {
    return `
      <div class="upload-media-form__content-play" data-visible="true">
        <img src="${url}/images/player/play.svg" alt="Pause icon">
      </div>
      <video class="upload-media-form__upload-reel" id="videoUploadPlayer" src="" type="video/mp4" preload="auto" playsinline loop muted></video>
      <div class="upload-media-form__content-control">
        <button class="upload-media-form__content-volume">
          <img src="${url}/images/player/volume-mute.svg" alt="Volume icon">
        </button>
        <input class="upload-media-form__content-timeline" type="range" min="0" max="1" step="1" value="0">
        <p class="upload-media-form__content-time">0:00</p>
      </div>
    `;
  }

  #createPosters(posters, inputCustomPreview) {
    const postersList = document.querySelector(
      ".upload-media-form__posters-list",
    );

    postersList.innerHTML = "";

    posters.forEach((poster, i) => {
      const li = document.createElement("li");
      li.classList.add(this.#postersItemClass);
      li.setAttribute("data-path", poster);

      if (i === 0) {
        li.classList.add(this.#postersItemActiveClass);
      }

      const layout = `
        <img src="/storage/${poster}" alt="Custom poster ${i + 1}">
      `;

      li.innerHTML = layout;

      postersList.append(li);
    });

    const posterSelection = (e) => {
      const target = e.target;

      if (
        target &&
        (target.classList.contains(this.#postersItemClass) ||
          target.closest(`.${this.#postersItemClass}`))
      ) {
        const poster = target.closest(`.${this.#postersItemClass}`);

        document
          .querySelectorAll(`.${this.#postersItemClass}`)
          .forEach((item) => {
            item.classList.remove(this.#postersItemActiveClass);
          });

        poster.classList.add(this.#postersItemActiveClass);

        inputCustomPreview.value = poster.getAttribute("data-path");
      }
    };

    window.removeEventListener("click", posterSelection, false);
    window.addEventListener("click", posterSelection, false);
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
            type: this.#fileType,
            path,
            container: this.#container,
          });
        },
        false,
      ),
    );
  }

  async #getVideoModal(fileData) {
    const { ok, data } = await Request.get({
      url: `/api/upload-type-video-form-modal`,
      signal: this.#abortController.signal,
    });

    if (ok) {
      new Preloader().remove();

      this.#container.innerHTML = data;

      new UploadVideoForm(fileData);
    } else {
      new Preloader().error(this.#container);
    }
  }

  async #uploadFile({
    dropFile,
    inputVideo,
    inputPlaylist,
    inputCustomPreview,
    inputPath,
    formSubmit,
  }) {
    const progressBar = document.querySelector("#uploadFormVideoProgress");
    const uploadLoading = document.querySelector("#uploadFormVideoLoading");
    const fileName = document.querySelector("#uploadFormVideoName");
    const cancelButton = document.querySelector(
      ".upload-media-form__cancel--video",
    );
    const contentBlock = document.querySelector(
      ".upload-media-form__content--reel",
    );
    const replaceButton = document.querySelector(
      ".upload-media-form__replace--video",
    );
    const uploadVideoPosters = document.querySelector(
      ".upload-media-form__posters",
    );
    const postersTitle = document.querySelector(
      ".upload-media-form__subtitle--posters",
    );
    const inputFileVideo = document.querySelector(
      ".upload-media-form__input-file--video",
    );
    const uploadBlock = document.querySelector(
      ".upload-media-form__upload-block--video",
    );

    [
      fileName,
      progressBar,
      cancelButton,
      contentBlock,
      replaceButton,
      uploadBlock,
    ].forEach((element) => element.removeAttribute("style"));
    uploadLoading.textContent = this.#defaultText;
    inputFileVideo.disabled = false;

    this.#abortController = new AbortController();

    const formData = new FormData();
    formData.append("token", this.#token);
    formData.append("video_file", dropFile);
    formData.append("custom_preview", inputCustomPreview.value);

    if (inputVideo.value) {
      formData.append("video_id", inputVideo.value);
      formData.append("path", inputPath.value);
      formData.append("playlist", inputPlaylist.value);
    }

    formSubmit.disabled = true;
    postersTitle.style.display = "none";
    uploadVideoPosters.style.display = "none";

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

    const { ok, data } = await Request.post({
      url: "/uploadfile",
      data: formData,
      onUploadProgress: ({ loaded, total }) => {
        const percentCompleted = Math.round((loaded * 100) / total) * 2;
        fileName.style.display = "none";
        [progressBar, cancelButton].forEach(
          (element) => (element.style.display = "block"),
        );
        uploadLoading.textContent = this.#uploadText;
        inputFileVideo.disabled = true;
        progressBar.querySelector(
          ".upload-media-form__progress-value",
        ).style.width = percentCompleted + "px";

        cancelButton.addEventListener("click", () => {
          this.#abortController.abort();
        });
      },
      signal: this.#abortController.signal,
    });

    if (ok) {
      if (data.video_type === "video") {
        new Preloader().regular(this.#body);
        this.#container.style.overflow = "hidden";
        this.#searchSelects.removeActions();
        this.#getVideoModal(data);
      } else {
        const { video_id, path, playlist, posters } = data;

        inputVideo.value = video_id;
        inputPath.value = path;
        inputPlaylist.value = playlist;
        inputCustomPreview.value = "";
        inputCustomPreview.value = `/storage/${posters[0]}`;
        contentBlock.innerHTML = this.#createPlayer(assets_url);
        document.querySelector("#videoUploadPlayer").src =
          `/storage/${playlist}`;
        document.querySelector("#videoUploadPlayer").load();

        reelPlayer(
          "#videoUploadPlayer",
          ".upload-media-form__content-play",
          ".upload-media-form__content-volume",
          ".upload-media-form__content-timeline",
          ".upload-media-form__content-time",
        );

        this.#createPosters(posters, inputCustomPreview);

        postersTitle.removeAttribute("style");
        uploadVideoPosters.removeAttribute("style");
      }
      removeBlocksStyles();
      restylingBlocks();
      uploadLoading.textContent = this.#defaultText;
      inputFileVideo.disabled = false;
      new DisenableMediaPublish(false);
    } else {
      removeBlocksStyles();
      uploadLoading.style.color = this.#errorColor;
      uploadLoading.textContent =
        data === "canceled" ? this.#uploadTextCanceled : this.#uploadTextError;

      setTimeout(() => {
        uploadLoading.removeAttribute("style");
        restylingBlocks();
        uploadLoading.textContent = this.#defaultText;
        inputFileVideo.disabled = false;
        new DisenableMediaPublish(false);
      }, this.#errorUploadFileTimeoutTime);
    }
  }

  #selectFile(elements) {
    const uploadInput = document.querySelector("#uploadFormVideo");
    const replaceButton = document.querySelector(
      ".upload-media-form__replace--video",
    );

    [uploadInput, replaceButton].forEach((element) =>
      element.addEventListener(
        "change",
        (e) => {
          this.#uploadFile({
            dropFile: e.target.files[0],
            ...elements,
          });
          e.target.value = "";
        },
        false,
      ),
    );
  }

  #init({ video_id, playlist, path, posters }) {
    this.#container.removeAttribute("style");
    document.querySelector("#uploadFormVideoToken").value = this.#token;

    const inputVideo = document.querySelector("#uploadFormVideoId");
    const inputPlaylist = document.querySelector("#uploadFormPlaylist");
    const inputCustomPreview = document.querySelector(
      "#uploadFormCustomPreview",
    );
    const inputPath = document.querySelector("#uploadFormPath");
    const formTitle = document.querySelector("#videoUploadFormTitle");
    const formSubmit = document.querySelector("#videoUploadFormSubmit");

    this.#abortController = new AbortController();

    inputVideo.value = video_id;
    inputPath.value = path;
    inputPlaylist.value = playlist;
    inputCustomPreview.value = posters[0];

    document.querySelector("#videoUploadPlayer").src = `/storage/${playlist}`;
    document.querySelector("#videoUploadPlayer").load();

    reelPlayer(
      "#videoUploadPlayer",
      ".upload-media-form__content-play",
      ".upload-media-form__content-volume",
      ".upload-media-form__content-timeline",
      ".upload-media-form__content-time",
    );
    this.#createPosters(posters, inputCustomPreview);

    formTitle.addEventListener(
      "input",
      (e) => {
        e.target.value = e.target.value.trimLeft();
        new DisenableMediaPublish(false);
      },
      false,
    );
    formSubmit.addEventListener(
      "click",
      () => {
        new Preloader().regular(this.#body);
        this.#publishFlag = false;
      },
      false,
    );

    autosize(formTitle);
    this.#closeModal(inputVideo.value, inputPath.value);
    this.#selectFile({
      inputVideo,
      inputPlaylist,
      inputCustomPreview,
      inputPath,
      formSubmit,
      formTitle,
    });

    window.addEventListener(
      "unload",
      () => {
        if (this.#publishFlag) {
          this.#searchSelects.removeActions();

          closeUploadMediaForm({
            id: inputVideo.value,
            type: this.#fileType,
            path: inputPath.value,
            container: this.#container,
          });
        }
      },
      false,
    );
  }
}

export default UploadReelForm;
