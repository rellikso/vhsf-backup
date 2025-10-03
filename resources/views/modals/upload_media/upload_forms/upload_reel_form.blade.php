<div class="modal-component__modal modal-component__modal--wide">
  <div class="modal-component__top upload-media-form__top">
    <h2 class="modal-component__main-title upload-media-form__title">Publish reel</h2>
    <button class="modal-component__close upload-media-form__close">
      <img src="{{ staticAsset('/images/cross-small.svg') }}" alt="Cross button icon">
    </button>
  </div>
  <div class="upload-media-form__middle">
    <div class="upload-media-form__file-wrapper">
      <div class="upload-media-form__upload-block upload-media-form__upload-block--video" style="display: none;">
				<label class="upload-media-form__input-field upload-media-form__input-field--video">
					<img class="upload-media-form__icon upload-media-form__icon--video" src="{{ staticAsset('/images/upload.svg') }}" alt="Upload icon" />
					<span class="upload-media-form__span upload-media-form__span--white" id="uploadFormVideoLoading">Drag and drop file to upload</span>
					<span class="upload-media-form__span" id="uploadFormVideoName">.mp4 or .mov with a maximum file size of {{ ini_get('upload_max_filesize') }}B</span>
					<div class="upload-media-form__progress upload-media-form__progress--video" id="uploadFormVideoProgress">
						<div class="upload-media-form__progress-value"></div>
					</div>
					<button class="regular-button regular-button--dark upload-media-form__cancel upload-media-form__cancel--video modal-component__button modal-component__button--w-auto">Cancel upload</button>
				</label>
				<input class="upload-media-form__input-file upload-media-form__input-file--video" type="file" id="uploadFormVideo" name="video" accept="video/mp4, video/quicktime" ondrop="handleFiles(this.files)">
			</div>
      <div class="upload-media-form__content upload-media-form__content--reel" style="display: flex;">
				<div class="upload-media-form__content-play" data-visible="true">
					<img src="{{ staticAsset('/images/player/play.svg') }}" alt="Pause button icon">
				</div>
        <video class="upload-media-form__upload-reel" id="videoUploadPlayer" type="video/mp4" preload="auto" playsinline loop muted></video>
				<div class="upload-media-form__content-control">
					<button class="upload-media-form__content-volume">
						<img src="{{ staticAsset('/images/player/volume-mute.svg') }}" alt="Volume button icon">
					</button>
					<input class="upload-media-form__content-timeline" type="range" min="0" max="1" step="1" value="0">
					<p class="upload-media-form__content-time">0:00</p>
				</div>
      </div>
    </div>
    <label class="regular-button regular-button--dark upload-media-form__replace--video modal-component__button modal-component__button--mt-16 modal-component__button--w-auto modal-component__button--dn" for="uploadFormVideo" style="display: inline-block;">Replace video</label>
		<h2 class="upload-media-form__subtitle upload-media-form__subtitle--mt24 upload-media-form__subtitle--posters">Custom thumbnail</h2>
		<div class="upload-media-form__posters">
			<ul class="upload-media-form__posters-list"></ul>
		</div>
  </div>
  <form class="upload-media-form__form" id="uploadForm" method="post" action="{{ route('library.add') }}" >
    <input id="uploadFormVideoToken" type="hidden" name="_token" value="">
    <input id="uploadFormVideoId" type="hidden" name="video_id" value="">
    <input id="uploadFormPlaylist" type="hidden" name="playlist" value="">
    <input id="uploadFormCustomPreview" type="hidden" name="custom_preview" value="">
    <input id="uploadFormPath" type="hidden" name="path" value="">
    <input id="uploadFormCustomThumb" type="hidden" name="custom_thumb" value="1">
    <input id="uploadFormVideoType" type="hidden" name="video_type" value="reel">
    <h2 class="upload-media-form__subtitle upload-media-form__subtitle--mt24">Title</h2>
    <div class="upload-media-form__subtitle-wrapper upload-media-form__input-wrapper">
      <textarea class="modal-component__input modal-component__input--title" id="videoUploadFormTitle" name="title" autocomplete="off" rows="1" contenteditable></textarea>
    </div>
  </form>
  <div class="upload-media-form__form">
    <h2 class="upload-media-form__subtitle upload-media-form__subtitle--mt24">Select up to 3 categories</h2>
    <div class="upload-media-form__input-wrapper upload-media-form__search">
			<div class="modal-component__input upload-media-form__search-select upload-media-form__search-select--categories">
				<div class="upload-media-form__search-wrapper">
					<input class="modal-component__input upload-media-form__search-input upload-media-form__search-input--categories" type="text" placeholder="Select categories" autocomplete="off">
					<img class="upload-media-form__search-arrow" src="{{ staticAsset('/images/arrow-down.svg') }}" alt="Arrow select icon">
				</div>
			</div>
			<div class="upload-media-form__search-results">
				<div class="upload-media-form__search-results--wrapper"></div>
			</div>
		</div>
    <h2 class="upload-media-form__subtitle upload-media-form__subtitle--mt24">Tags (optional)</h2>
    <div class="upload-media-form__input-wrapper upload-media-form__search">
			<div class="modal-component__input upload-media-form__search-select">
				<div class="upload-media-form__search-wrapper">
					<input class="modal-component__input upload-media-form__search-input upload-media-form__search-input--tags" type="text" placeholder="Select tags" autocomplete="off">
					<img class="upload-media-form__search-arrow" src="{{ staticAsset('/images/arrow-down.svg') }}" alt="Arrow select icon">
				</div>
			</div>
			<div class="upload-media-form__search-results">
				<div class="upload-media-form__search-results--wrapper"></div>
			</div>
		</div>
    <h2 class="upload-media-form__subtitle upload-media-form__subtitle--mt24">Pornstars (optional)</h2>
    <div class="upload-media-form__input-wrapper upload-media-form__search">
			<div class="modal-component__input upload-media-form__search-select">
				<div class="upload-media-form__search-wrapper">
					<input class="modal-component__input upload-media-form__search-input upload-media-form__search-input--pornstars" type="text" placeholder="Select pornstars" autocomplete="off">
					<img class="upload-media-form__search-arrow" src="{{ staticAsset('/images/arrow-down.svg') }}" alt="Arrow select icon">
				</div>
			</div>
			<div class="upload-media-form__search-results">
				<div class="upload-media-form__search-results--wrapper"></div>
			</div>
		</div>
  </div>
  <div class="upload-media-form__bottom">
    <button class="regular-button regular-button--dark upload-media-form__back modal-component__button" type="button">Back</button>
    <button class="regular-button regular-button--light modal-component__button" id="videoUploadFormSubmit" type="submit" form="uploadForm" disabled>Publish</button>
  </div>
</div>