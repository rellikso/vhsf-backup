import { useState, useEffect } from 'react';
import CustomButton from '@/Components/CustomButton';
// import { Inertia } from "@inertiajs/inertia";

const DeleteVideoModal = ({
  handleFunction,
  videoId,
  videoType,
  prevent = false
}) => {
  // function handleDeleteVideo(e) {
  //   if (prevent) {
  //     e.preventDefault();
  //   }

  //   Inertia.post(
  //     "/deletevideo",
  //     { video_id: videoId },
  //     {
  //       _method: "put",
  //     }
  //   );
  // }
  /*
  const [deleted, setDeleted] = useState(false);

  function deleteVideo() {
    axios.post("/deletevideo", { video_id: videoId }).then((response) => {
      window.location.reload();
    });
  }

  useEffect(() => {
    if (deleted) {
      deleteVideo();
    }
  }, [deleted]);
  */

  const [token, setToken] = useState(
    document.querySelector("meta[name='csrf-token']").content
  );

  document.body.style.overflow = 'hidden';

  return (
    <div className="edit-video__modal-wrapper modal-component">
      <div
        className="edit-video__modal  w-full max-w-[432px] rounded-lg pt-16 pb-8 px-8 relative flex justify-center items-center bg-[#181922]"
        style={{ border: '1px solid rgba(255, 255, 255, 0.1)' }}
      >
        <button
          className="edit-video__close absolute top-[17px] right-[17px] cursor-pointer bg-transparent"
          style={{ border: 'none' }}
          onClick={() => {
            handleFunction();
            document.body.removeAttribute('style');
          }}
        >
          <img src={`${assets_url}/images/cross.svg`} alt="cross" />
        </button>
        <div className="edit-video__info-wrapper">
          <h2 className="edit-video__subtitle text-white text-2xl text-center">
            Are you sure you want to delete this video?
          </h2>
          <p className="edit-video__text text-[#c4bfd0] text-base text-center mt-2">
            You can’t undo this action.
          </p>
          <div className="edit-video__form mt-8 flex flex-col justify-center items-center flex-wrap gap-y-4">
            <button
              className="edit-video__modal-cancel block py-3 px-4 rounded-lg font-semibold text-white text-base w-full cursor-pointer border-0 bg-[#262836]"
              type="button"
              onClick={() => {
                handleFunction();
                document.body.removeAttribute('style');
              }}
            >
              Cancel
            </button>
            <form className="w-full" method="POST" action="/deletevideo">
              <input type="hidden" name="_token" value={token} />
              <input type="hidden" name="video_id" value={videoId} />
              <input type="hidden" name="video_type" value={videoType} />
              <CustomButton
                text="Delete video"
                type="submit"
                name="deleteVideo"
                classes="w-full"
              />
            </form>
          </div>
        </div>
      </div>
    </div>
  );
};

export default DeleteVideoModal;
