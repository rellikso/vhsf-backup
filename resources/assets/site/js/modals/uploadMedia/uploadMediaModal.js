import { Request, searchElementBySelector } from "../../../../scripts";
import { Preloader } from "../../services";
import UploadReelForm from "./uploadForms/uploadReelForm";
import UploadVideoForm from "./uploadForms/uploadVideoForm";

class UploadMediaModal {
  #body = document.body;
  #uploadVideoButtonId = "uploadButton";
  #mobileUploadVideoButtonId = "mobileUserMenuUploadVideo";
  #afterUploadVideoButtonId = "afterVideoUpload";
  #defaultText = "Drag and drop file to upload";
  #uploadText = "Uploading file...";
  #uploadTextError = "Oops, something went wrong...";
  #uploadTextCanceled = "The upload was cancelled...";
  #errorUploadFileTimeoutTime = 3000;
  #errorColor = "#BD1125";
  #abortController = null;

  constructor() {
    this.#init();
  }

  #closeModal(container) {
    this.#abortController.abort();
    container.remove();
    this.#body.removeAttribute("style");
  }

  async #getFileTypeModal(fileData, container) {
    const fileType = fileData.video_type;

    const { ok, data } = await Request.get({
      url: `/api/upload-type-${fileType}-form-modal`,
      signal: this.#abortController.signal,
    });

    if (ok) {
      new Preloader().remove();

      container.innerHTML = data;

      if (fileType === "reel") {
        new UploadReelForm(fileData);
      } else {
        new UploadVideoForm(fileData);
      }
    } else {
      new Preloader().error(container);
    }
  }

  async #uploadFile(dropFile, container, closeButton) {
    const progressBar = document.querySelector("#uploadFormVideoProgress");
    const uploadLoading = document.querySelector("#uploadFormVideoLoading");
    const fileName = document.querySelector("#uploadFormVideoName");
    const inputFile = document.querySelector(
      ".upload-media-form__input-file--video",
    );
    const selectFile = document.querySelector(".modal-component__select-file");
    const cancelButton = document.querySelector(
      ".upload-media-form__cancel--video",
    );
    const uploadBlock = document.querySelector(
      ".upload-media-form__upload-block--video",
    );

    [fileName, progressBar, selectFile, cancelButton, uploadBlock].forEach(
      (element) => element.removeAttribute("style"),
    );
    uploadLoading.textContent = this.#defaultText;
    inputFile.disabled = false;

    this.#abortController = new AbortController();

    const formData = new FormData();
    formData.append(
      "token",
      document.querySelector('meta[name="csrf-token"]').content,
    );
    formData.append("video_file", dropFile);

    const { ok, data } = await Request.post({
      url: "/uploadfile",
      data: formData,
      onUploadProgress: ({ loaded, total }) => {
        const percentCompleted = Math.round((loaded * 100) / total) * 2;

        [fileName, selectFile].forEach((element) => {
          element.style.display = "none";
        });
        [progressBar, cancelButton].forEach((element) => {
          element.style.display = "block";
        });
        uploadLoading.textContent = this.#uploadText;
        inputFile.disabled = true;

        const progressValue = progressBar.querySelector(
          ".upload-media-form__progress-value",
        );

        progressValue.style.width = `${percentCompleted}px`;

        cancelButton.addEventListener(
          "click",
          () => this.#abortController.abort(),
          false,
        );
      },
      signal: this.#abortController.signal,
    });

    const fileData = data;

    if (ok) {
      new Preloader().regular(this.#body);

      container.style.overflow = "hidden";

      closeButton.removeEventListener(
        "click",
        () => this.#closeModal(container),
        false,
      );

      this.#getFileTypeModal(fileData, container);
    } else {
      [fileName, progressBar, selectFile, cancelButton].forEach((element) =>
        element.removeAttribute("style"),
      );
      uploadLoading.style.color = this.#errorColor;
      uploadLoading.textContent =
        fileData === "canceled"
          ? this.#uploadTextCanceled
          : this.#uploadTextError;

      setTimeout(() => {
        uploadLoading.removeAttribute("style");
        uploadLoading.textContent = this.#defaultText;
        inputFile.disabled = false;
      }, this.#errorUploadFileTimeoutTime);
    }
  }

  #selectFile(container, closeButton) {
    const input = document.querySelector("#uploadFormVideo");
    const uploadField = document.querySelector(
      ".upload-media-form__input-field--video",
    );

    input.addEventListener(
      "change",
      (e) => {
        this.#uploadFile(e.target.files[0], container, closeButton);
        e.target.value = "";
      },
      false,
    );

    ["dragenter", "dragover", "dragleave", "drop"].forEach((eventName) =>
      uploadField.addEventListener(
        eventName,
        (e) => {
          e.preventDefault();
          e.stopPropagation();
        },
        false,
      ),
    );

    uploadField.addEventListener(
      "drop",
      (e) => {
        this.#uploadFile(e.dataTransfer.files[0], container, closeButton);
        e.target.value = "";
      },
      false,
    );
  }

  async #getModal(container) {
    new Preloader().regular(container);

    const { ok, data } = await Request.get({
      url: "/api/upload-media-form-modal",
    });

    if (ok) {
      new Preloader().remove();

      container.innerHTML = data;

      const closeButton = document.querySelector(".upload-media-form__close");

      this.#selectFile(container, closeButton);

      closeButton.addEventListener(
        "click",
        () => this.#closeModal(container),
        false,
      );
    } else {
      new Preloader().error(container);
    }
  }

  #init() {
    window.addEventListener(
      "click",
      async (e) => {
        const target = e.target;

        const uploadVideoButton = searchElementBySelector({
          target,
          id: this.#uploadVideoButtonId,
        });
        const mobileUploadVideoButton = searchElementBySelector({
          target,
          id: this.#mobileUploadVideoButtonId,
        });
        const afterUploadVideoButton = searchElementBySelector({
          target,
          id: this.#afterUploadVideoButtonId,
        });
        const buttonCondition =
          uploadVideoButton ||
          mobileUploadVideoButton ||
          afterUploadVideoButton;

        if (target && buttonCondition) {
          const container = document.createElement("div");
          container.classList.add(
            "upload-media-form",
            "modal-component",
            "modal-component--px-0",
          );

          this.#abortController = new AbortController();

          this.#body.append(container);
          this.#body.style.cssText = "overflow: hidden; touch-action: none;";

          this.#getModal(container);
        }
      },
      false,
    );
  }
}

export default UploadMediaModal;
