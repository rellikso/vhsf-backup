const UploadFirstVideo = ({ creator, external_creator }) => {
  function openForm() {
    if (creator && !external_creator) {
      document.querySelector('#uploadButton').click();
    } else {
      document.querySelector('#headerUploadBecomeCreator').click();
    }
  }

  return (
    <div className="videos__upload mt-[152px] mb-[148px] lg:mb-24 text-center">
      <p className="video__upload-text text-base text-white font-medium">
        You don’t have any videos yet.
      </p>
      <button
        className="videos__upload-button block py-3 px-4 rounded-lg font-semibold text-white text-base flex justify-center items-center gap-x-[15px] m-auto mt-4 cursor-pointer"
        id="uploadFirstVideo"
        style={{
          background: '#262836',
          border: 'none',
        }}
        onClick={() => openForm()}
      >
        <img src={`${assets_url}/images/plus.svg`} alt="plus" />
        Upload first video
      </button>
    </div>
  );
};

export default UploadFirstVideo;
