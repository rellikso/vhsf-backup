import { useState, useEffect } from "react";
import { createPortal } from "react-dom";
import { Head, router } from "@inertiajs/react";
import styled from "styled-components";
import Authenticated from "@/Layouts/Authenticated";
import Title from "@/Components/Title";
import CustomLabel from "@/Components/CustomLabel";
import CustomInput from "@/Components/CustomInput";
import CustomButton from "@/Components/CustomButton";
import InputFile from "@/Components/InputFile";
import DeleteAccountModal from "@/Components/DeleteAccountModal";
import Message from "@/Components/Message";
import { PasswordMatch } from "../../../scripts";
import { FakeInputFile } from "@/Components/styledComponents";
import PreferencesModal from "../../../site/js/modals/preferencesModal";

const Subtitle = styled.h2`
  font-weight: 400;
  font-size: 24px;
  line-height: 24px;
  color: #ffffff;
`;

const Settings = (props) => {
  const [messageTop, setMessageTop] = useState("-100%");
  const [messageText, setMessageText] = useState("");
  const [avatarUpload, setAvatarUpload] = useState(
    props.storagePath + props.auth.user.avatar,
  );
  const [bannerUpload, setBannerUpload] = useState(
    props.auth.user.banner ? props.storagePath + props.auth.user.banner : null,
  );
  const [dropZoneHidden, setDropZoneHidden] = useState(false);
  const [openModal, setOpenModal] = useState(false);
  const [account, setAccount] = useState({
    token: document.querySelector("meta[name='csrf-token']").content,
    avatar: props.storagePath + props.auth.user.avatar,
    banner: props.auth.user.banner,
    name: props.auth.user.name,
    username: props.auth.user.username,
    email: props.auth.user.email,
    bio: props.auth.user.bio ? props.auth.user.bio : "",
    link: props.auth.user.link ? props.auth.user.link : "",
    favorite: props.auth.user.favorite,
  });
  const [resetPassword, setResetPassword] = useState({
    token: document.querySelector("meta[name='csrf-token']").content,
    old_password: "",
    password: "",
    password_confirmation: "",
  });
  const [avatarText, setAvatarText] = useState("");
  const [bannerText, setBannerText] = useState(
    props.auth.user.banner ? "" : "Recommend size is 2048x1152 px.",
  );
  const [failed, setFailed] = useState(false);

  function handleChangeAccount(e) {
    const key = e.target.name;
    const value = e.target.value;

    setAccount((account) => ({
      ...account,
      [key]: value,
    }));
  }

  function handleChangeResetPassword(e) {
    const key = e.target.name;
    const value = e.target.value;
    setResetPassword((resetPassword) => ({
      ...resetPassword,
      [key]: value,
    }));

    new PasswordMatch("#password", "#password_confirmation");
  }

  function handleSubmitAccount(e) {
    e.preventDefault();
    router.post("/account/update", account, {
      method: "put",
    });
  }

  function handleSubmitResetAccount(e) {
    e.preventDefault();
    router.post("/account/reset-password", resetPassword, {
      _method: "put",
    });
  }

  function openCloseModal() {
    setOpenModal(!openModal);
  }

  function checkingFile(key, file) {
    if (file) {
      if (
        file.type !== "image/jpeg" &&
        file.type !== "image/png" &&
        file.type !== "image/jpg"
      ) {
        const startText = key === "avatar" ? avatarText : bannerText;

        if (key === "avatar") {
          setAvatarText("Wrong file extension...");
        } else {
          setBannerText("Wrong file extension...");
          setFailed(true);
        }

        setTimeout(() => {
          if (key === "avatar") {
            setAvatarText(startText);
          } else {
            setBannerText(startText);
            setFailed(false);
          }
        }, 3000);
      } else {
        setAccount((account) => ({
          ...account,
          [key]: file,
        }));

        if (key === "banner") {
          setBannerText("");
          setFailed(false);
          setBannerUpload(URL.createObjectURL(file));
        }

        if (key === "avatar") {
          setAvatarUpload(URL.createObjectURL(file));
        }
      }
    }
  }

  function handleChangeFiles(e) {
    if (e.target.tagName !== "INPUT") {
      checkingFile(e.target.name, e.dataTransfer.files[0]);
    } else {
      checkingFile(e.target.name, e.target.files[0]);
    }

    e.target.value = "";
  }

  function defaultDND(e) {
    e.preventDefault();
    e.stopPropagation();
  }

  function handleDrop(e) {
    e.preventDefault();
    e.stopPropagation();

    handleChangeFiles(e);
  }

  useEffect(() => {
    openModal
      ? (document.body.style.overflow = "hidden")
      : document.body.removeAttribute("style");
  }, [openModal]);

  useEffect(() => {
    if (Object.values(props.errors)[0]) {
      setMessageTop("88px");
      setMessageText(Object.values(props.errors)[0]);
      const messageCounter = setTimeout(() => {
        setMessageTop("-100%");
        clearTimeout(messageCounter);
      }, 5000);
    }
  }, [props]);

  return (
    <Authenticated auth={props.auth} errors={props.errors}>
      <Head title="Settings" />
      <Message text={messageText} style="error" top={messageTop} />

      <section className="settings w-full max-w-[672px] m-auto relative pt-8 pb-24 px-4">
        <Title
          text="Settings"
          style={{ marginBottom: "32px" }}
          classes="settings__title"
        />

        <Subtitle>Profile</Subtitle>
        <form className="settings__form mt-6" onSubmit={handleSubmitAccount}>
          <CustomLabel text="Avatar" />
          <p
            className="settings__description text-white leading-[22px]"
            style={{ color: "#c4bfd0" }}
          >
            Upload an avatar. Recommend size is 256x256 px.
          </p>
          <div className="settings__upload mt-4 mb-6">
            <div className="flex justify-start items-center gap-x-4 gap-y-4">
              <div className="settings__uploaded-avatar w-24 h-24 border border-solid border-white rounded-[50%] overflow-hidden flex justify-center items-center bg-[#c4bfd0]">
                <img
                  src={avatarUpload}
                  alt="avatar"
                  className="settings__avatar w-full object-contain"
                />
              </div>
              <div className="settings__upload-avatar w-[119px]">
                <label
                  className="settings__upload-label"
                  htmlFor="uploadAvatar"
                >
                  <img src={`${assets_url}/images/plus.svg`} alt="plus" />
                  Upload
                </label>
                <InputFile
                  id="uploadAvatar"
                  name="avatar"
                  handleChange={handleChangeFiles}
                  accept="image/jpeg, image/jpg, image/png"
                />
              </div>
            </div>
            {avatarText ? (
              <span className="block text-[#BD1125] text-[14px] leading-[22px] mt-2">
                {avatarText}
              </span>
            ) : null}
          </div>
          {!account.banner ? (
            <>
              <CustomLabel text="Banner" />
              <p
                className="settings__description text-white leading-[22px]"
                style={{ color: "#c4bfd0" }}
              >
                Upload a banner to display on your profile.
              </p>
              <label
                className="settings__upload-banner w-full max-w-[416px] h-[234px] rounded-lg flex justify-center items-center flex-col cursor-pointer px-4 mt-2 mb-6"
                htmlFor="banner"
                style={{
                  border: "1px solid #35363e",
                }}
                onDragEnter={defaultDND}
                onDragOver={defaultDND}
                onDragLeave={defaultDND}
                onDrop={handleDrop}
              >
                <img src={`${assets_url}/images/upload.svg`} alt="upload" />
                <span className="text-white text-sm mt-3 font-medium">
                  Upload Banner
                </span>
                {failed ? (
                  <span className="text-[#BD1125] text-[14px] leading-[22px] mt-2 text-center">
                    {bannerText}
                  </span>
                ) : (
                  <span className="text-[#c4bfd0] text-[14px] leading-[22px] mt-2 text-center">
                    {bannerText}
                  </span>
                )}
                <span className="settings__upload-button block py-3 px-4 rounded-lg font-semibold text-white text-base text-center mt-3 bg-[#262836]">
                  Select file
                </span>
              </label>
              <InputFile
                id="banner"
                name="banner"
                handleChange={handleChangeFiles}
                accept="image/jpeg, image/jpg, image/png"
                style={{ display: "none" }}
              />
            </>
          ) : (
            <>
              <div className="settings__upload-banner w-full max-w-[416px] h-[234px] rounded-lg flex justify-center items-center mt-2 overflow-hidden text-white">
                <img
                  className="w-full h-full object-cover"
                  src={bannerUpload}
                  alt="Custom banner"
                />
              </div>
              <div className="settings__replace-wrapper mb-6">
                <input
                  className="hidden"
                  id="banner"
                  name="banner"
                  type="file"
                  accept="image/jpeg, image/jpg, image/png"
                  style={{ height: 0 }}
                  onChange={handleChangeFiles}
                />
                <FakeInputFile htmlFor="banner">Replace banner</FakeInputFile>
                {bannerText ? (
                  <span className="block text-[#BD1125] text-[14px] leading-[22px] mt-2">
                    {bannerText}
                  </span>
                ) : null}
              </div>
            </>
          )}
          <CustomLabel forInput="name" text="Display name" />
          <CustomInput
            id="name"
            name="name"
            value={account.name}
            autoComplete="name"
            placeholder="Name"
            handleChange={handleChangeAccount}
            style={{ maxWidth: "416px" }}
          />
          <CustomLabel forInput="username" text="Username" />
          <CustomInput
            id="username"
            name="username"
            value={account.username}
            autoComplete="username"
            placeholder="Username"
            handleChange={handleChangeAccount}
            style={{ maxWidth: "416px" }}
          />
          <CustomLabel forInput="email" text="E-mail" />
          <CustomInput
            id="email"
            name="email"
            value={account.email}
            autoComplete="email"
            placeholder="E-mail"
            handleChange={handleChangeAccount}
            style={{ maxWidth: "416px" }}
          />
          <CustomLabel forInput="bio" text="Bio" />
          <textarea
            className="customInput w-full h-36 py-3 px-4 rounded-lg mt-2 mb-6 text-white font-regular text-base outline-none resize-none"
            id="bio"
            name="bio"
            value={account.bio}
            placeholder="Add a bio to your profile"
            required={false}
            style={{
              backgroundColor: "transparent",
              border: "1px solid #35363e",
              maxWidth: "416px",
            }}
            onChange={handleChangeAccount}
          />
          <CustomLabel forInput="link" text="Link" />
          <CustomInput
            id="link"
            name="link"
            value={account.link}
            placeholder="Link"
            required={false}
            handleChange={handleChangeAccount}
            style={{ maxWidth: "416px" }}
          />
          <CustomLabel text="Favorites" />
          <label className="mt-2 flex items-center gap-x-2 text-base text-[#c4bfd0]">
            <input
              className="customInput"
              id="private"
              type="radio"
              name="favorite"
              value={0}
              checked={account.favorite == 0}
              onChange={handleChangeAccount}
            />
            Private
          </label>
          <label className="mt-2 flex items-center gap-x-2 text-base text-[#c4bfd0]">
            <input
              className="customInput"
              id="public"
              type="radio"
              name="favorite"
              value={1}
              checked={account.favorite == 1}
              onChange={handleChangeAccount}
            />
            Public
          </label>
          <CustomButton
            text="Save changes"
            type="submit"
            style={{
              marginTop: 24,
            }}
          />
        </form>

        <div
          className="settings__line h-px my-12"
          style={{ backgroundColor: "rgba(255, 255, 255, 0.1)" }}
        ></div>

        <Subtitle>Reset password</Subtitle>
        <form
          className="settings__form mt-6"
          onSubmit={handleSubmitResetAccount}
        >
          <CustomLabel forInput="old_password" text="Current password" />
          <CustomInput
            type="password"
            id="old_password"
            name="old_password"
            value={resetPassword.old_password}
            autoComplete="off"
            placeholder="Current password"
            handleChange={handleChangeResetPassword}
            minlength={8}
            style={{ maxWidth: "416px" }}
          />
          <CustomLabel forInput="password" text="New password" />
          <CustomInput
            type="password"
            id="password"
            name="password"
            value={resetPassword.password}
            autoComplete="off"
            placeholder="New password"
            handleChange={handleChangeResetPassword}
            minlength={8}
            style={{ maxWidth: "416px" }}
          />
          <CustomLabel
            forInput="password_confirmation"
            text="Confirm new password"
          />
          <CustomInput
            type="password"
            id="password_confirmation"
            name="password_confirmation"
            value={resetPassword.password_confirmation}
            autoComplete="off"
            placeholder="Confirm new password"
            handleChange={handleChangeResetPassword}
            style={{ maxWidth: "416px" }}
          />
          <CustomButton text="Save changes" type="submit" />
        </form>

        <div
          className="settings__line h-px my-12"
          style={{ backgroundColor: "rgba(255, 255, 255, 0.1)" }}
        ></div>

        <Subtitle>Preferences</Subtitle>
        <CustomLabel
          text="Video preferences"
          style={{ marginTop: "24px", marginBottom: "8px" }}
          classes="settings__label"
        />
        <button
          className="settings__preferences block py-3 px-4 rounded-lg font-semibold text-white text-base cursor-pointer border-0 bg-[#262836]"
          onClick={() => {
            document
              .querySelector(".preferences")
              .classList.add("preferences--open");
            new PreferencesModal();
          }}
        >
          Change
        </button>

        <div
          className="settings__line h-px my-12"
          style={{ backgroundColor: "rgba(255, 255, 255, 0.1)" }}
        ></div>

        <Subtitle>Account</Subtitle>
        <CustomLabel
          text="Verification"
          style={{ marginTop: "24px", marginBottom: "8px" }}
          classes="settings__label"
        />
        <a
          className="settings__link inline-block py-3 px-4 rounded-lg font-semibold text-white text-base cursor-pointer bg-[#262836] hover:bg-[#262836] active:bg-[#2F313F] lg:hover:bg-[#2F313F]"
          href={route("get-verified")}
        >
          Request verification
        </a>

        <div
          className="settings__line h-px my-12"
          style={{ backgroundColor: "rgba(255, 255, 255, 0.1)" }}
        ></div>

        <button
          className="settings__delete-account flex justify-center items-center gap-x-3 py-3 px-4 rounded-lg font-semibold text-white text-base cursor-pointer border-0 bg-[#262836]"
          onClick={() => openCloseModal()}
        >
          <img src={`${assets_url}/images/trash-can.svg`} alt="trash can" />
          Delete account
        </button>
      </section>
      {openModal
        ? createPortal(
            <DeleteAccountModal handleFunction={openCloseModal} />,
            document.body,
          )
        : ""}
    </Authenticated>
  );
};

export default Settings;
