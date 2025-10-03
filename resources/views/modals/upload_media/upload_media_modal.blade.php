<div class="modal-component__modal modal-component__modal--wide">
	<div class="modal-component__top upload-media-form__top">
		<h2 class="modal-component__main-title upload-media-form__title">Publish reel or video</h2>
		<button class="modal-component__close upload-media-form__close">
			<img src="{{ staticAsset('/images/cross-small.svg') }}" alt="Cross button icon">
		</button>
	</div>
	<div class="upload-media-form__middle upload-media-form__middle--upload">
		<h2 class="upload-media-form__subtitle">Upload reel or video</h2>
		<div class="upload-media-form__file-wrapper">
			<div class="upload-media-form__upload-block upload-media-form__upload-block--video">
				<label class="upload-media-form__input-field upload-media-form__input-field--video" for="uploadFormVideo">
					<img class="upload-media-form__icon upload-media-form__icon--video" src="{{ staticAsset('/images/upload.svg') }}" alt="Upload icon" />
					<span class="upload-media-form__span upload-media-form__span--white" id="uploadFormVideoLoading">Drag and drop file to upload</span>
					<span class="upload-media-form__span" id="uploadFormVideoName">.mp4 or .mov with a maximum file size of {{ ini_get('upload_max_filesize') }}B</span>
					<div class="upload-media-form__progress upload-media-form__progress--video" id="uploadFormVideoProgress">
						<div class="upload-media-form__progress-value"></div>
					</div>
					<span class="regular-button regular-button--dark modal-component__select-file modal-component__button modal-component__button--mt-24 modal-component__button--w-auto">Select file</span>
					<button class="regular-button regular-button--dark upload-media-form__cancel upload-media-form__cancel--video modal-component__button modal-component__button--w-auto">Cancel upload</button>
				</label>
				<input class="upload-media-form__input-file upload-media-form__input-file--video" type="file" id="uploadFormVideo" name="video" accept="video/mp4, video/quicktime" ondrop="handleFiles(this.files)">
			</div>
		</div>
	</div>
</div>
