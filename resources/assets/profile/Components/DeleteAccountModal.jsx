import { router } from '@inertiajs/react';
import CustomButton from '@/Components/CustomButton';

const ConfirmDelete = ({ handleFunction }) => {
  function handleDeleteAccount(e) {
    e.preventDefault();
    router.post('/account/delete', [], {
      method: 'put'
    });
  }

  let csrfToken = document.querySelector("meta[name='csrf-token']").content;

  document.body.style.overflow = 'hidden';

  return (
    <div className="confirm-delete modal-component">
      <div
        className="confirm-delete__modal  w-full max-w-[432px] rounded-lg pt-12 pb-8 px-8 relative flex justify-center items-center bg-[#181922]"
        style={{ border: '1px solid rgba(255, 255, 255, 0.1)' }}
      >
        <button
          className="confirm-delete__close absolute top-[17px] right-[17px] cursor-pointer bg-transparent"
          style={{ border: 'none' }}
          onClick={() => {
            handleFunction();
            document.body.removeAttribute('style');
          }}
        >
          <img src={`${assets_url}/images/cross.svg`} alt="cross" />
        </button>
        <div className="confirm-delete__info-wrapper">
          <h2 className="confirm-delete__title text-white text-2xl text-center">
            Are you sure you want to delete your account?
          </h2>
          <p className="confirm-delete__text text-[#c4bfd0] text-base text-center mt-2">
            Deleting your account will remove all of your content and your
            profile. This cannot be undone.
          </p>
          <form
            className="confirm-delete__form mt-8 flex flex-col justify-center items-center flex-wrap gap-x-4 gap-y-4"
            method="POST"
            action="/account/delete"
          >
            <input type="hidden" name="_token" value={csrfToken} />
            <button
              className="confirm-delete__cancel w-full block py-3 px-4 rounded-lg font-semibold text-white text-base cursor-pointer border-0 bg-[#262836]"
              type="button"
              onClick={() => {
                handleFunction();
                document.body.removeAttribute('style');
              }}
            >
              Cancel
            </button>
            <CustomButton
              text="Delete account"
              type="submit"
              name="deleteAccount"
              classes="w-full"
            />
          </form>
        </div>
      </div>
    </div>
  );
};

export default ConfirmDelete;
