import { useState, useEffect } from "react";
import { createPortal } from "react-dom";
import { Head, router } from "@inertiajs/react";
import axios from "axios";
import autosize from "autosize";
import player from "../../../site/js/player";
import Authenticated from "@/Layouts/Authenticated";
import Title from "@/Components/Title";
import DeleteVideoModal from "@/Components/DeleteVideoModal";
import Preloader from "@/Components/Preloader";
import Message from "@/Components/Message";
import {
  FakeInputFile,
  Line,
  LabelSpan,
  Button,
} from "@/Components/styledComponents";
import reelPlayer from "../../../site/js/reelPlayer";
import { CreateTime } from "../../../scripts";

const SelectedOption = ({ name, type, handleRemove }) => {
  return (
    <div
      className={`upload-media-form__search-selected upload-media-form__search-selected--${type}`}
    >
      <p>{name}</p>
      <input
        type="hidden"
        name={type + "[]"}
        value={name}
        form="editVideoForm"
      ></input>
      <button type="button" onClick={(e) => handleRemove(e, type)}>
        <img
          src={`${assets_url}/images/cross-mini.svg`}
          alt="Cross button icon"
        />
        <div className="upload-media-form__search-remove"></div>
      </button>
    </div>
  );
};

const SearchListItem = ({ data, name, type, handleClick }) => {
  let checked = false;
  for (let item of data) {
    if (item.toLowerCase() === name.toLowerCase()) {
      checked = true;
      break;
    }
  }
  return (
    <li>
      <label>
        <input type="checkbox" defaultChecked={checked} />
        <span>{name}</span>
        <div
          className={`upload-media-form__label upload-media-form__label--${type}`}
          onClick={(e) => handleClick(e, type, data)}
        ></div>
      </label>
    </li>
  );
};

const Select = ({
  type,
  data,
  fieldName,
  handleRemove,
  items,
  handleFocus,
  open,
  value,
  handleChange,
  handleScroll,
  page,
  lastPage,
  handlePage,
  handleEnter,
  handleClick,
  closeAll,
  loaded,
  categoriesArray = false,
}) => {
  return (
    <div className="upload-media-form__input-wrapper upload-media-form__search">
      <div
        className={`modal-component__input upload-media-form__search-select upload-media-form__search-select--${type}${
          open ? " upload-media-form__search-select--focus" : null
        }`}
      >
        {data.map((item) => {
          return (
            <SelectedOption
              name={item}
              type={type}
              key={item.toLowerCase()}
              handleRemove={handleRemove}
            />
          );
        })}
        <div className="upload-media-form__search-wrapper">
          <input
            className={`modal-component__input upload-media-form__search-input upload-media-form__search-input--${type}`}
            type="text"
            placeholder={`Select ${type}`}
            autoComplete="off"
            value={value}
            onFocus={() => {
              closeAll();
              handleFocus(true);
            }}
            onChange={(e) => handleChange(e.target.value)}
            onKeyDown={(e) => {
              if (type === "categories") {
                if (categoriesArray.length < 3) {
                  handleEnter(e, value, type, data, handleChange);
                }
              } else {
                handleEnter(e, value, type, data, handleChange);
              }
            }}
          />
          <img
            className="upload-media-form__search-arrow"
            src={`${assets_url}/images/arrow-down.svg`}
            alt="arrow"
            style={
              loaded ? { transform: "translateY(-50%) rotate(180deg)" } : {}
            }
          />
        </div>
      </div>
      {loaded ? (
        <div className="upload-media-form__search-results block">
          <div className="upload-media-form__search-results--wrapper">
            <ul
              className={`upload-media-form__search-results-list upload-media-form__search-results-list--${type} overscroll-container`}
              onScroll={(e) => handleScroll(e, page, lastPage, handlePage)}
            >
              {items.map((item) => {
                return (
                  <SearchListItem
                    data={data}
                    type={type}
                    name={item[fieldName]}
                    handleClick={handleClick}
                    key={item[fieldName].toLowerCase()}
                  />
                );
              })}
            </ul>
          </div>
        </div>
      ) : null}
    </div>
  );
};

const EditVideo = (props) => {
  const [type, setType] = useState(props.video_type);
  const [messageTop, setMessageTop] = useState("-100%");
  const [messageText, setMessageText] = useState("");
  const [videoSettings, setVideoSettings] = useState(
    type === "video"
      ? {
          video_id: "",
          title: "",
          description: "",
          categories: [],
          tags: [],
          pornstars: [],
          sections_time: [],
          sections_title: [],
          custom_thumb: "",
          initial_poster: "",
          video_type: "video",
        }
      : {
          video_id: "",
          title: "",
          categories: [],
          tags: [],
          pornstars: [],
          initial_poster: "",
          video_type: "reel",
        },
  );
  const [fileThumbnail, setFileThumbnail] = useState("");
  const [preview, setPreview] = useState(1);
  const [thumbnail, setThumbnail] = useState("");
  const [openModal, setOpenModal] = useState(false);
  const [poster, setPoster] = useState("");
  const [video, setVideo] = useState("");
  const [videos, setVideos] = useState([]);
  const [videoExtension, setVideoExtension] = useState("");
  const [defaultPreview, setDefaultPreview] = useState("");
  const [additionalImgs, setAdditionalImgs] = useState([]);
  const [activeAdditionalImg, setActiveAdditionalImg] = useState(false);
  const [dropZoneHidden, setDropZoneHidden] = useState(false);
  const [text, setText] = useState("Recommend size is 1920x1080 px");
  const [failed, setFailed] = useState(false);
  const [startPreview, setStartPreview] = useState("");
  const [loadingStatus, setLoadingStatus] = useState(false);
  const [loadingError, setLoadingError] = useState(false);

  const [openCategories, setOpenCategories] = useState(false);
  const [openTags, setOpenTags] = useState(false);
  const [openPornstars, setOpenPornstars] = useState(false);

  const [loadedCategories, setLoadedCategories] = useState(false);
  const [loadedTags, setLoadedTags] = useState(false);
  const [loadedPornstars, setLoadedPornstars] = useState(false);

  const [searchRequestCategories, setSearchRequestCategories] = useState("");
  const [searchRequestTags, setSearchRequestTags] = useState("");
  const [searchRequestPornstars, setSearchRequestPornstars] = useState("");

  const [itemsCategories, setItemsCategories] = useState([]);
  const [itemsTags, setItemsTags] = useState([]);
  const [itemsPornstars, setItemsPornstars] = useState([]);

  const [searchPageCategories, setSearchPageCategories] = useState(1);
  const [searchPageTags, setSearchPageTags] = useState(1);
  const [searchPagePornstars, setSearchPagePornstars] = useState(1);

  const [searchLastPageCategories, setSearchLastPageCategories] = useState(1);
  const [searchLastPageTags, setSearchLastPageTags] = useState(1);
  const [searchLastPagePornstars, setSearchLastPagePornstars] = useState(1);

  const [timeoutSearchRequest, setTimeoutSearchRequest] = useState(null);

  const [posters, setPosters] = useState([]);

  const [startReelPoster, setStartReelPoster] = useState("");

  const [captions, setCaptions] = useState([]);

  const [sections, setSections] = useState([]);

  const [pressedEnter, setPressedEnter] = useState(false);

  function checkingFile(file) {
    if (
      file.type !== "image/gif" &&
      file.type !== "image/jpeg" &&
      file.type !== "image/png" &&
      file.type !== "image/jpg"
    ) {
      setText("Wrong file extension...");
      setFailed(true);
    } else {
      setVideoSettings((videoSettings) => ({
        ...videoSettings,
        custom_thumb: file,
      }));
      setFailed(false);

      setFileThumbnail(file);
      setThumbnail(URL.createObjectURL(file));
      setPreview(0);
    }
  }

  function defaultDND(e) {
    e.preventDefault();
    e.stopPropagation();
  }

  function handleDrop(e) {
    e.preventDefault();
    e.stopPropagation();

    handleChangeSettings(e);
  }

  function getVideoData() {
    setLoadingStatus(true);
    axios
      .get(
        "/account/videos/get-video-data?id=" + props.id + "&video_type=" + type,
      )
      .then(({ data }) => {
        setLoadingStatus(false);
        setPoster(data.poster ? data.poster : data.preview);

        if (type === "video") {
          if (Array.isArray(data.frames)) {
            setAdditionalImgs([...data.frames]);
          } else {
            setAdditionalImgs([...Object.values(data.frames)]);
          }
          setCaptions(Object.entries(data.captions));
        } else {
          setPosters(data.posters);
          setStartReelPoster(data.poster);
        }

        if (data.playlist.split(".")[1] === "mp4") {
          setVideoExtension("mp4");

          let arrayToVideos = [];

          if (data.mp4s && data.mp4s.length > 0) {
            data.mp4s.forEach((video) => {
              let newArray = [];
              newArray.push(
                video.split("/")[video.split("/").length - 1].split(".")[0],
              );
              newArray.push(video);
              arrayToVideos.push(newArray);
            });
          } else {
            arrayToVideos.push(
              data.playlist
                .split("\\")
                [data.playlist.split("\\").length - 1].split(".")[0],
            );
            arrayToVideos.push(data.playlist);
          }

          setVideos([arrayToVideos]);
        } else {
          setVideoExtension("m3u8");
          setVideo(data.playlist);
        }

        let newArrayCategories = [];

        data.categories.forEach((category) => {
          newArrayCategories.push(category.category_name);
        });

        let newArrayTags = [];

        data.tags.forEach((tag) => {
          newArrayTags.push(tag.tag);
        });

        let newArrayPornstars = [];

        data.pornstars.forEach((pornstar) => {
          newArrayPornstars.push(pornstar.name);
        });

        setDefaultPreview(data.poster ? data.poster : data.preview);
        setStartPreview(data.poster ? data.poster : data.preview);

        setVideoSettings((videoSettings) =>
          type === "video"
            ? {
                ...videoSettings,
                video_id: data.id,
                title: data.title ? data.title : "",
                description: data.description ? data.description : "",
                categories: newArrayCategories,
                tags: newArrayTags,
                pornstars: newArrayPornstars,
              }
            : {
                ...videoSettings,
                video_id: data.id,
                title: data.title ? data.title : "",
                categories: newArrayCategories,
                tags: newArrayTags,
                pornstars: newArrayPornstars,
              },
        );

        autosize(document.querySelector(".edit-video__title"));
        autosize(document.querySelector(".edit-video__description"));
      })
      .catch((error) => {
        setLoadingError(true);
      });
  }

  function openCloseModal() {
    setOpenModal(!openModal);
  }

  function handleSubmitSettings(e) {
    e.preventDefault();

    if (!pressedEnter) {
      router.post(route("library.edit"), videoSettings, {
        method: "put",
      });
    } else {
      setPressedEnter(false);
    }
  }

  function handleChangeSettings(e) {
    if (
      e.target.tagName !== "INPUT" &&
      e.target.classList.contains("file-input-dropzone")
    ) {
      checkingFile(e.dataTransfer.files[0]);
      e.target.value = "";
    } else {
      const key = e.target.name;
      if (e.target.type === "file") {
        checkingFile(e.target.files[0]);
        e.target.value = "";
      } else {
        setVideoSettings((videoSettings) => ({
          ...videoSettings,
          [key]: e.target.value,
        }));
      }
    }
  }

  function changePreview() {
    const previews = document.querySelectorAll(".edit-video__preview");

    previews.forEach((preview) => {
      preview.classList.remove("edit-video__preview--active");
    });

    previews[preview].classList.add("edit-video__preview--active");

    if (preview === 0) {
      setVideoSettings((videoSettings) => ({
        ...videoSettings,
        custom_thumb: fileThumbnail,
        initial_poster: "",
      }));
    } else {
      setVideoSettings((videoSettings) => ({
        ...videoSettings,
        custom_thumb: "",
        initial_poster:
          activeAdditionalImg === 0 || activeAdditionalImg > 0
            ? defaultPreview.replace("_440x246", "")
            : "",
      }));
    }
  }

  function resizeAdditionalPreviewsBlock() {
    const additionalBlock = document.querySelector(
      ".edit-video__additional-previews",
    );

    if (window.innerWidth < 672) {
      additionalBlock.style.width = `${window.innerWidth - 32}px`;
    } else {
      additionalBlock.removeAttribute("style");
    }
  }

  function changeAdditionalImgs() {
    const imgs = document.querySelectorAll(".edit-video__additional-preview");

    if (imgs.length > 0) {
      imgs.forEach((img) => {
        img.classList.remove("edit-video__additional-preview--active");
      });
      if (activeAdditionalImg === 0 || activeAdditionalImg > 0) {
        imgs[activeAdditionalImg].classList.add(
          "edit-video__additional-preview--active",
        );
      }
    }
  }

  //-----------------------------------------------------------------------------

  function updateSections() {
    let sectionsTime = [],
      sectionsTitle = [];

    document
      .querySelectorAll(".upload-media-form__section-time")
      .forEach((time) => {
        sectionsTime.push(time.value);
      });

    document
      .querySelectorAll(".upload-media-form__section-title")
      .forEach((title) => {
        sectionsTitle.push(title.value);
      });

    setVideoSettings((videoSettings) => ({
      ...videoSettings,
      sections_time: sectionsTime,
      sections_title: sectionsTitle,
    }));
  }

  function addTimeSection() {
    const div = document.createElement("div");
    div.classList.add("upload-media-form__section");

    const layout = `
      <input class="modal-component__input modal-component__input--m-0 upload-media-form__section-time" type="text" name="sections_time[]" placeholder="00:00" autocomplete="off" form="editVideoForm" required>
      <input class="modal-component__input modal-component__input--m-0 upload-media-form__section-title" type="text" name="sections_title[]" placeholder="Title" autocomplete="off" form="editVideoForm" required>
      <button class="regular-button regular-button--dark upload-media-form__back modal-component__button modal-component__button--flex upload-media-form__section-remove" type="button">
        <img src="${assets_url}/images/trash-can.svg" alt="trash can">
        <div class="upload-media-form__section-display"></div>
      </button>
    `;

    div.innerHTML = layout;

    document.querySelector(".edit-video__sections").append(div);
  }

  function deleteTimeSection(e) {
    const target = e.target;

    if (
      target &&
      target.classList.contains("upload-media-form__section-display")
    ) {
      target.closest(".upload-media-form__section").remove();

      updateSections();
    }
  }

  function setTimeOfSection(e) {
    const target = e.target;

    if (
      target &&
      target.classList.contains("upload-media-form__section-time")
    ) {
      let value = target.value;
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

      updateSections();
    }
  }

  function checkTimeOfSection(e) {
    const target = e.target;

    if (
      target &&
      target.classList.contains("upload-media-form__section-time")
    ) {
      const time = new CreateTime(
        Math.floor(
          document.querySelector("#editVideoPlayer").querySelector("video")
            .duration,
        ),
      ).time;

      const durationTime = time.split(":")[0].length > 1 ? time : `0${time}`;

      if (target.value.length === 1 && +target.value <= +durationTime[0]) {
        target.value = `${target.value}0:00`;
      }

      if (
        target.value.length === 3 &&
        +target.value.slice(0, 2) <= +durationTime.slice(0, 2)
      ) {
        target.value = `${target.value}00`;
      }

      if (target.value.length === 1 && +target.value > +durationTime[0]) {
        target.value = durationTime;
      }

      if (
        target.value.length === 3 &&
        +target.value.slice(0, 2) > +durationTime.slice(0, 2)
      ) {
        target.value = durationTime;
      }

      if (target.value.length === 4) {
        if (+target.value.slice(0, 2) === +durationTime.slice(0, 2)) {
          if (+target.value[3] <= +durationTime[3]) {
            target.value = `${target.value}0`;
          } else {
            target.value = durationTime;
          }
        } else if (+target.value.slice(0, 2) < +durationTime.slice(0, 2)) {
          target.value = `${target.value}0`;
        } else {
          target.value = durationTime;
        }
      }

      if (target.value.length === 5) {
        if (+target.value.slice(0, 2) === +durationTime.slice(0, 2)) {
          if (+target.value.slice(3, 5) <= +durationTime.slice(3, 5)) {
            target.value = target.value;
          } else {
            target.value = durationTime;
          }
        } else if (+target.value.slice(0, 2) < +durationTime.slice(0, 2)) {
          target.value = `${target.value}0`;
        } else {
          target.value = durationTime;
        }
      }

      if (target.value.length > 5) {
        target.value = target.value.slice(0, 5);
      }

      document
        .querySelectorAll(".upload-media-form__section-time")
        .forEach((time) => {
          if (time.value === target.value && time !== target) {
            target.value = "";
          }
        });
    }
  }

  function removeTimeOfSection(e) {
    const target = e.target;

    if (
      target &&
      target.classList.contains("upload-media-form__section-time")
    ) {
      let value = target.value[0];
      if (e.key === "Backspace") {
        if (target.value.length === 3) {
          target.value = target.value.slice(0, 2);
        }
      }
    }
  }

  function pressEnterOnInput(e) {
    const target = e.target;

    if (
      target &&
      (target.classList.contains("upload-media-form__section-time") ||
        target.classList.contains("upload-media-form__section-title") ||
        target.classList.contains("upload-media-form__search-input"))
    ) {
      if (e.key === "Enter") {
        setPressedEnter(true);
      }
    }
  }

  function inputTitles(e) {
    const target = e.target;

    if (
      target &&
      target.classList.contains("upload-media-form__section-title")
    ) {
      updateSections();
    }
  }

  function selectionPosters(e) {
    const parent = e.target.closest(".upload-media-form__posters-item");

    document
      .querySelectorAll(".upload-media-form__posters-item")
      .forEach((item) => {
        item.classList.remove("upload-media-form__posters-item--active");
      });

    parent.classList.add("upload-media-form__posters-item--active");

    setVideoSettings((videoSettings) => ({
      ...videoSettings,
      custom_preview: e.target.getAttribute("data-path"),
      initial_poster:
        startReelPoster === e.target.getAttribute("data-path")
          ? e.target.getAttribute("data-path")
          : "",
    }));
  }

  function scrollSelectResults(e, page, lastPage, handlePage) {
    if (
      page <= lastPage &&
      e.target.scrollHeight - e.target.offsetHeight === e.target.scrollTop
    ) {
      handlePage((page) => page + 1);
    }
  }

  function enterAddItem(e, value, type, data, handleReset) {
    let flag = true;
    if (e.key === "Enter") {
      for (let item of data) {
        if (item.toLowerCase() === value.toLowerCase()) {
          flag = false;
          break;
        }
      }

      if (flag) {
        if (type === "categories" && data.length < 3) {
          setVideoSettings((videoSettings) => ({
            ...videoSettings,
            [type]: [value, ...videoSettings[type]],
          }));

          handleReset("");
        }

        if (type !== "categories") {
          setVideoSettings((videoSettings) => ({
            ...videoSettings,
            [type]: [value, ...videoSettings[type]],
          }));
          handleReset("");
        }
      }
    }
  }

  function clickAddItem(e, type, data) {
    const parent = e.target.closest("label"),
      value = parent.querySelector("span").textContent,
      checkbox = parent.querySelector("input");

    let flag = true;

    for (let item of data) {
      if (item.toLowerCase() === value.toLowerCase()) {
        flag = false;
        break;
      }
    }

    if (flag) {
      if (type === "categories" && data.length < 3) {
        setVideoSettings((videoSettings) => ({
          ...videoSettings,
          [type]: [value, ...videoSettings[type]],
        }));

        checkbox.setAttribute("checked", true);
      }

      if (type !== "categories") {
        setVideoSettings((videoSettings) => ({
          ...videoSettings,
          [type]: [value, ...videoSettings[type]],
        }));

        checkbox.setAttribute("checked", true);
      }
    } else {
      setVideoSettings((videoSettings) => ({
        ...videoSettings,
        [type]: videoSettings[type].filter((item) => item !== value),
      }));
    }
  }

  function removeSelectedItem(e, type) {
    const name = e.target
      .closest(".upload-media-form__search-selected")
      .querySelector("p")
      .textContent.toLowerCase();

    setVideoSettings((videoSettings) => ({
      ...videoSettings,
      [type]: videoSettings[type].filter((item) => item.toLowerCase() !== name),
    }));
  }

  function closeAllResults() {
    setOpenCategories(false);
    setOpenTags(false);
    setOpenPornstars(false);
    setLoadedCategories(false);
    setLoadedTags(false);
    setLoadedPornstars(false);
  }

  function closeResults(e) {
    const target = e.target;

    if (
      target &&
      !target.classList.contains("upload-media-form__search-input") &&
      !target.classList.contains("upload-media-form__search-results") &&
      !target.classList.contains(
        "upload-media-form__search-results--wrapper",
      ) &&
      !target.classList.contains("upload-media-form__search-results-list") &&
      !target.classList.contains("upload-media-form__label") &&
      target.type !== "checkbox"
    ) {
      closeAllResults();

      setSearchPageCategories(1);
      setSearchPageTags(1);
      setSearchPagePornstars(1);

      setItemsCategories([]);
      setItemsTags([]);
      setItemsPornstars([]);

      setSearchLastPageCategories(1);
      setSearchLastPageTags(1);
      setSearchLastPagePornstars(1);
    }
  }

  useEffect(() => {
    window.addEventListener("keydown", pressEnterOnInput, false);

    return () => {
      window.removeEventListener("keydown", pressEnterOnInput, false);
    };
  }, []);

  useEffect(() => {
    window.addEventListener("input", setTimeOfSection, false);

    return () => {
      window.removeEventListener("input", setTimeOfSection, false);
    };
  }, []);

  useEffect(() => {
    window.addEventListener("change", checkTimeOfSection, false);

    return () => {
      window.removeEventListener("change", checkTimeOfSection, false);
    };
  }, []);

  useEffect(() => {
    window.addEventListener("keydown", removeTimeOfSection, false);

    return () => {
      window.removeEventListener("keydown", removeTimeOfSection, false);
    };
  }, []);

  useEffect(() => {
    window.addEventListener("input", inputTitles, false);

    return () => {
      window.removeEventListener("input", inputTitles, false);
    };
  }, []);

  useEffect(() => {
    window.addEventListener("click", deleteTimeSection, false);

    return () => {
      window.removeEventListener("click", deleteTimeSection, false);
    };
  }, []);

  useEffect(() => {
    if (openCategories || openTags || openPornstars) {
      axios
        .get(
          `/api/${
            openCategories ? "categories" : openTags ? "tags" : "pornstars"
          }/list`,
          searchRequestCategories.length > 2 ||
            searchRequestTags.length > 2 ||
            searchRequestPornstars.length > 2
            ? {
                params: {
                  [openCategories ? "category" : openTags ? "tag" : "pornstar"]:
                    openCategories
                      ? searchRequestCategories
                      : openTags
                        ? searchRequestTags
                        : searchRequestPornstars,
                },
              }
            : {},
        )
        .then(({ data }) => {
          openCategories
            ? setLoadedCategories(true)
            : openTags
              ? setLoadedTags(true)
              : setLoadedPornstars(true);

          if (openCategories) {
            setSearchPageCategories(1);
            setItemsCategories(data.data);
            setSearchLastPageCategories(data.last_page);
          } else if (openTags) {
            setSearchPageTags(1);
            setItemsTags(data.data);
            setSearchLastPageTags(data.last_page);
          } else {
            setSearchPagePornstars(1);
            setItemsPornstars(data.data);
            setSearchLastPagePornstars(data.last_page);
          }
        });
    }
  }, [openCategories, openTags, openPornstars]);

  useEffect(() => {
    if (openCategories || openTags || openPornstars) {
      clearTimeout(timeoutSearchRequest);

      setTimeoutSearchRequest((timeoutSearchRequest) =>
        setTimeout(() => {
          axios
            .get(
              `/api/${
                openCategories ? "categories" : openTags ? "tags" : "pornstars"
              }/list`,
              searchRequestCategories.length > 2 ||
                searchRequestTags.length > 2 ||
                searchRequestPornstars.length > 2
                ? {
                    params: {
                      [openCategories
                        ? "category"
                        : openTags
                          ? "tag"
                          : "pornstar"]: openCategories
                        ? searchRequestCategories
                        : openTags
                          ? searchRequestTags
                          : searchRequestPornstars,
                    },
                  }
                : {},
            )
            .then(({ data }) => {
              if (openCategories) {
                setSearchPageCategories(1);
                setItemsCategories(data.data);
                setSearchLastPageCategories(data.last_page);
              } else if (openTags) {
                setSearchPageTags(1);
                setItemsTags(data.data);
                setSearchLastPageTags(data.last_page);
              } else {
                setSearchPagePornstars(1);
                setItemsPornstars(data.data);
                setSearchLastPagePornstars(data.last_page);
              }
            });
        }, 1000),
      );
    }
  }, [searchRequestCategories, searchRequestTags, searchRequestPornstars]);

  useEffect(() => {
    if (openCategories || openTags || openPornstars) {
      axios
        .get(
          `/api/${
            openCategories ? "categories" : openTags ? "tags" : "pornstars"
          }/list`,
          searchRequestCategories || searchRequestTags || searchRequestPornstars
            ? {
                params: {
                  page: openCategories
                    ? searchLastPageCategories
                    : openTags
                      ? searchPageTags
                      : searchPagePornstars,
                  [openCategories ? "category" : openTags ? "tag" : "pornstar"]:
                    openCategories
                      ? searchRequestCategories
                      : openTags
                        ? searchRequestTags
                        : searchRequestPornstars,
                },
              }
            : {
                params: {
                  page: openCategories
                    ? searchLastPageCategories
                    : openTags
                      ? searchPageTags
                      : searchPagePornstars,
                },
              },
        )
        .then(({ data }) => {
          if (openCategories) {
            setItemsCategories((itemsCategories) => [
              ...itemsCategories,
              ...data.data,
            ]);
          } else if (openTags) {
            setItemsTags((itemsTags) => [...itemsTags, ...data.data]);
          } else {
            setItemsPornstars((itemsPornstars) => [
              ...itemsPornstars,
              ...data.data,
            ]);
          }
        });
    }
  }, [searchPageCategories, searchPageTags, searchPagePornstars]);

  useEffect(() => {
    window.addEventListener("click", closeResults, false);

    return () => {
      window.addEventListener("click", closeResults, false);
    };
  }, []);

  //-----------------------------------------------------------------------------

  useEffect(() => {
    if (dropZoneHidden && type === "video") {
      changePreview();
    }
  }, [preview, dropZoneHidden]);

  useEffect(() => {
    openModal
      ? (document.body.style.overflow = "hidden")
      : document.body.removeAttribute("style");
  }, [openModal]);

  useEffect(() => {
    getVideoData();
  }, []);

  useEffect(() => {
    if (type === "video") {
      resizeAdditionalPreviewsBlock();

      window.addEventListener("resize", resizeAdditionalPreviewsBlock);

      return () => {
        window.removeEventListener("resize", resizeAdditionalPreviewsBlock);
      };
    }
  }, [openModal]);

  useEffect(() => {
    if (type === "video" && (videos.length > 0 || video)) {
      player("#editVideoPlayer");
    }

    if (type === "reel" && (videos.length > 0 || video)) {
      reelPlayer(
        "#editVideoReelPlayer",
        ".upload-media-form__content-play",
        ".upload-media-form__content-volume",
        ".upload-media-form__content-timeline",
        ".upload-media-form__content-time",
      );
    }
  }, [video, videos]);

  useEffect(() => {
    if (videoSettings.custom_thumb) {
      setDropZoneHidden(true);
    }
  }, [videoSettings]);

  useEffect(() => {
    changeAdditionalImgs();
  }, [activeAdditionalImg, videoSettings]);

  useEffect(() => {
    setVideoSettings((videoSettings) => ({
      ...videoSettings,
      custom_thumb: "",
      initial_poster:
        activeAdditionalImg === 0 || activeAdditionalImg > 0
          ? additionalImgs[activeAdditionalImg]
          : "",
    }));

    setDefaultPreview(additionalImgs[activeAdditionalImg]);
    setPreview(1);
  }, [activeAdditionalImg]);

  useEffect(() => {
    if (document.querySelector(".vjs-poster")) {
      if (videoSettings.custom_thumb) {
        document.querySelector(".vjs-poster").style.backgroundImage =
          `url(${thumbnail})`;
      } else if (videoSettings.initial_poster) {
        document.querySelector(".vjs-poster").style.backgroundImage =
          `url(${videoSettings.initial_poster.replace("_50x30", "")})`;
      } else {
        document.querySelector(".vjs-poster").style.backgroundImage =
          `url(${startPreview})`;
      }
    }
  }, [videoSettings]);

  useEffect(() => {
    updateSections();
  }, [captions]);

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
      <Head title="Edit video" />
      <Message text={messageText} style="error" top={messageTop} />

      <section className="edit-video w-full max-w-[672px] m-auto pt-8 pb-[112px] lg:pb-24 px-4">
        <Title text="Edit video" />

        {loadingStatus ? (
          <Preloader
            error={loadingError}
            style={{ border: "none", height: "500px" }}
          />
        ) : (
          <div className="edit-video__wrapper mt-8">
            {type === "video" ? (
              <div className="edit-video__video-wrapper mt-2 flex justify-center items-center">
                <video
                  id="editVideoPlayer"
                  className="video-js vjs-fluid rounded-lg"
                  controls
                  playsInline
                  preload="auto"
                  poster={poster}
                >
                  {videoExtension === "mp4" ? (
                    videos.map((video, i) => {
                      return (
                        <source
                          src={video[1]}
                          type="video/mp4"
                          label={`${video[0]}P`}
                          key={i}
                        ></source>
                      );
                    })
                  ) : (
                    <source src={video} type="application/x-mpegURL"></source>
                  )}
                  <p className="vjs-no-js">
                    To view this video please enable JavaScript, and consider
                    upgrading to a web browser that
                    <a
                      href="https://videojs.com/html5-video-support/"
                      target="_blank"
                    >
                      supports HTML5 video
                    </a>
                  </p>
                </video>
              </div>
            ) : (
              <div
                className="flex justify-center items-center rounded-lg m-auto relative overflow-hidden w-[234px] h-[509px]"
                style={{
                  backgroundColor: "rgba(0, 0, 0, 0.25)",
                  border: "1px solid rgba(255, 255, 255, 0.1)",
                }}
              >
                <div
                  className="upload-media-form__content-play"
                  data-visible="true"
                  style={{ opacity: 1, transition: "opacity .3s ease" }}
                >
                  <img
                    src={`${assets_url}/images/player/play.svg`}
                    alt="pause"
                  />
                </div>
                <video
                  className="w-full h-full object-cover"
                  id="editVideoReelPlayer"
                  src={video}
                  type="video/mp4"
                  preload="auto"
                  playsInline
                  poster={poster}
                ></video>
                <div className="upload-media-form__content-control">
                  <button className="upload-media-form__content-volume">
                    <img
                      src={`${assets_url}/images/player/volume-mute.svg`}
                      alt="volume"
                    />
                  </button>
                  <input
                    className="upload-media-form__content-timeline"
                    type="range"
                    min="0"
                    max="1"
                    step="1"
                    value="0"
                    onChange={() => {}}
                  />
                  <p className="upload-media-form__content-time">0:00</p>
                </div>
              </div>
            )}
            <Line></Line>
            <form
              className="edit-video__form"
              id="editVideoForm"
              onSubmit={handleSubmitSettings}
            >
              {type === "video" ? (
                <>
                  <div className="edit-video__previews flex justify-between items-start gap-x-4 gap-y-4 flex-wrap my-6">
                    <div className="edit-video__preview-wrapper">
                      <LabelSpan>Custom thumbnail</LabelSpan>
                      {dropZoneHidden ? (
                        <>
                          <div
                            className="edit-video__preview mt-4 flex justify-center items-center w-[312px] h-44 rounded-lg overflow-hidden text-white"
                            onClick={() => setPreview(0)}
                          >
                            <img
                              className="w-full h-full object-cover"
                              src={thumbnail}
                              alt="Custom preview"
                            />
                          </div>
                          <div className="edit-video__replace-wrapper">
                            <input
                              className="hidden"
                              type="file"
                              name="custom_thumb"
                              id="customThumb"
                              accept="image/gif, image/jpeg, image/png"
                              onChange={handleChangeSettings}
                            />
                            <FakeInputFile htmlFor="customThumb">
                              Replace thumbnail
                            </FakeInputFile>
                          </div>
                        </>
                      ) : (
                        <div className="edit-video__dropzone mt-4">
                          <label
                            className="edit-video__input-field flex justify-start items-center flex-col w-[312px] h-44 rounded-lg pt-[19px] cursor-pointer file-input-dropzone border border-solid border-[#35363e] bg-transparent"
                            htmlFor="dropZoneThumb"
                            onDragEnter={defaultDND}
                            onDragOver={defaultDND}
                            onDragLeave={defaultDND}
                            onDrop={handleDrop}
                          >
                            <img
                              className="edit-video__icon file-input-dropzone"
                              src={`${assets_url}/images/upload.svg`}
                              alt="upload"
                            />
                            <span className="edit-video__span mt-[14px] text-sm text-white font-medium file-input-dropzone">
                              Upload custom thumbnail
                            </span>
                            {failed ? (
                              <span className="edit-video__span text-sm text-[#BD1125] mt-2 file-input-dropzone">
                                {text}
                              </span>
                            ) : (
                              <span className="edit-video__span text-sm text-[#c4bfd0] mt-2 file-input-dropzone">
                                {text}
                              </span>
                            )}
                            <span className="edit-video__fake-button mt-3 block py-3 px-4 rounded-lg font-semibold text-white text-base file-input-dropzone bg-[#262836]">
                              Select file
                            </span>
                          </label>
                          <input
                            className="edit-video__input-file hidden"
                            name="custom_thumb"
                            type="file"
                            id="dropZoneThumb"
                            accept="image/gif, image/jpeg, image/png"
                            onChange={handleDrop}
                          />
                        </div>
                      )}
                    </div>
                    <div className="edit-video__preview-wrapper">
                      <LabelSpan>Default thumbnail</LabelSpan>
                      <div
                        className="edit-video__preview mt-4 flex justify-center items-center w-[312px] h-44 rounded-lg overflow-hidden"
                        onClick={() => setPreview(1)}
                      >
                        <img
                          className="w-full h-full object-cover"
                          src={
                            activeAdditionalImg === 0 || activeAdditionalImg > 0
                              ? `${defaultPreview.replace(
                                  "_50x30",
                                  "_440x246",
                                )}`
                              : startPreview
                          }
                          alt="Custom preview"
                        />
                      </div>
                      <div className="edit-video__additional-previews w-[312px] flex justify-start items-center mt-4 overflow-x-auto">
                        <ul className="edit-video__additional-list flex justify-start items-center mb-1 h-10">
                          {additionalImgs.map((img, i) => {
                            return (
                              <li
                                className={`edit-video__additional-preview w-[49px] h-[34px] overflow-hidden flex justify-center items-center border-y-2 border-solid${
                                  i === 0
                                    ? " border-l-2 border-r-0 rounded-l"
                                    : i === additionalImgs.length - 1
                                      ? " border-r-2 border-l-0 rounded-r"
                                      : " border-x-0"
                                }`}
                                style={{
                                  borderColor: "rgba(255, 255, 255, 0.04)",
                                }}
                                key={i}
                                onClick={() => {
                                  setActiveAdditionalImg(
                                    activeAdditionalImg === i ? false : i,
                                  );
                                }}
                              >
                                <img
                                  className="w-full h-full object-cover"
                                  src={img}
                                  alt="Additional preview"
                                />
                              </li>
                            );
                          })}
                        </ul>
                      </div>
                    </div>
                  </div>
                </>
              ) : (
                <>
                  <LabelSpan className="mt-6">Custom thumbnail</LabelSpan>
                  <div className="upload-media-form__posters">
                    <ul className="upload-media-form__posters-list">
                      {posters.map((item, i) => {
                        return (
                          <li
                            className={`upload-media-form__posters-item${
                              poster === item
                                ? " upload-media-form__posters-item--active"
                                : ""
                            }`}
                            key={i}
                          >
                            <img src={`${item}`} alt="custom poster" />
                            <div
                              className="upload-media-form__posters-display"
                              data-path={item}
                              onClick={selectionPosters}
                            ></div>
                          </li>
                        );
                      })}
                    </ul>
                  </div>
                </>
              )}
              <LabelSpan className="mt-6">Title</LabelSpan>
              <textarea
                className="edit-video__title w-full min-h-12 px-4 py-3 rounded-lg mt-2 border text-white font-regular text-base outline-none resize-none bg-transparent border-[#35363e]"
                id="title"
                name="title"
                autoComplete="off"
                maxLength="128"
                rows="1"
                value={videoSettings.title}
                onChange={handleChangeSettings}
              ></textarea>
              {type === "video" ? (
                <>
                  <LabelSpan className="mt-6">Description (optional)</LabelSpan>
                  <textarea
                    className="edit-video__description w-full min-h-12 px-4 py-3 rounded-lg mt-2 border text-white font-regular text-base outline-none resize-none bg-transparent border-[#35363e]"
                    id="description"
                    name="description"
                    autoComplete="off"
                    rows="1"
                    value={videoSettings.description}
                    onChange={handleChangeSettings}
                  ></textarea>
                </>
              ) : null}
            </form>
            <LabelSpan className="mt-6">Select up to 3 categories</LabelSpan>
            <Select
              type="categories"
              data={videoSettings.categories}
              fieldName={"category_name"}
              handleRemove={removeSelectedItem}
              items={itemsCategories}
              handleFocus={setOpenCategories}
              open={openCategories}
              value={searchRequestCategories}
              handleChange={setSearchRequestCategories}
              handleScroll={scrollSelectResults}
              page={searchPageCategories}
              lastPage={searchLastPageCategories}
              handlePage={setSearchPageCategories}
              handleEnter={enterAddItem}
              handleClick={clickAddItem}
              closeAll={closeAllResults}
              loaded={loadedCategories}
              categoriesArray={videoSettings.categories}
            />
            <LabelSpan className="mt-6">Tags (optional)</LabelSpan>
            <Select
              type="tags"
              data={videoSettings.tags}
              fieldName={"tag"}
              handleRemove={removeSelectedItem}
              items={itemsTags}
              handleFocus={setOpenTags}
              open={openTags}
              value={searchRequestTags}
              handleChange={setSearchRequestTags}
              handleScroll={scrollSelectResults}
              page={searchPageTags}
              lastPage={searchLastPageTags}
              handlePage={setSearchPageTags}
              handleEnter={enterAddItem}
              handleClick={clickAddItem}
              closeAll={closeAllResults}
              loaded={loadedTags}
            />
            <LabelSpan className="mt-6">Pornstars (optional)</LabelSpan>
            <Select
              type="pornstars"
              data={videoSettings.pornstars}
              fieldName={"name"}
              handleRemove={removeSelectedItem}
              items={itemsPornstars}
              handleFocus={setOpenPornstars}
              open={openPornstars}
              value={searchRequestPornstars}
              handleChange={setSearchRequestPornstars}
              handleScroll={scrollSelectResults}
              page={searchPagePornstars}
              lastPage={searchLastPagePornstars}
              handlePage={setSearchPagePornstars}
              handleEnter={enterAddItem}
              handleClick={clickAddItem}
              closeAll={closeAllResults}
              loaded={loadedPornstars}
            />
            {type === "video" ? (
              <>
                <LabelSpan className="mt-6">Sections</LabelSpan>
                <div className="edit-video__sections">
                  {captions.map((caption, i) => {
                    return (
                      <div className="upload-media-form__section" key={i}>
                        <input
                          className="modal-component__input modal-component__input--m-0 upload-media-form__section-time"
                          type="text"
                          name="sections_time[]"
                          placeholder="00:00"
                          form="editVideoForm"
                          required
                          autoComplete="off"
                          minLength="5"
                          defaultValue={
                            caption[0].split(":")[1] +
                            ":" +
                            caption[0].split(":")[2].split(".")[0]
                          }
                        />
                        <input
                          className="modal-component__input modal-component__input--m-0 upload-media-form__section-title"
                          type="text"
                          name="sections_title[]"
                          placeholder="Title"
                          form="editVideoForm"
                          required
                          defaultValue={caption[1]}
                        />
                        <button
                          className="regular-button regular-button--dark upload-media-form__back modal-component__button modal-component__button--flex upload-media-form__section-remove"
                          type="button"
                        >
                          <img
                            src={`${assets_url}/images/trash-can.svg`}
                            alt="trash can"
                          />
                          <div className="upload-media-form__section-display"></div>
                        </button>
                      </div>
                    );
                  })}
                </div>
                <button
                  className="edit-video__add-section flex justify-center items-center gap-x-[14px] py-3 px-4 rounded-lg font-semibold text-white text-base cursor-pointer mt-2 border-0 bg-[#262836]"
                  type="button"
                  onClick={addTimeSection}
                >
                  <img src={`${assets_url}/images/plus.svg`} alt="plus" />
                  Add section
                </button>
              </>
            ) : null}
            <Line></Line>
            <div className="edit-video__buttons flex justify-between items-center gap-x-4">
              <div className="flex justify-start items-center gap-x-4">
                <button
                  className="edit-video__save button block py-3 px-4 rounded-lg font-semibold text-[#080a1c] text-base cursor-pointer border-0 outline-0 bg-[#5ef2e3]"
                  type="submit"
                  form="editVideoForm"
                  style={{
                    boxShadow:
                      "0px 4px 8px rgba(0, 0, 0, 0.1), 0px 4px 24px rgba(94, 242, 227, 0.1)",
                  }}
                >
                  Save changes
                </button>
                <Button className="edit-video__cancel" href={route("videos")}>
                  Back
                </Button>
              </div>
              <button
                className="settings__delete-account flex justify-center items-center gap-x-[14px] py-3 px-4 rounded-lg font-semibold text-white text-base cursor-pointer border-0 bg-[#262836]"
                type="button"
                onClick={() => openCloseModal()}
              >
                <img
                  src={`${assets_url}/images/trash-can.svg`}
                  alt="trash can"
                />
                Delete
              </button>
            </div>
          </div>
        )}
      </section>
      {openModal
        ? createPortal(
            <DeleteVideoModal
              handleFunction={openCloseModal}
              videoId={videoSettings.video_id}
              videoType={videoSettings.video_type}
              prevent={true}
            />,
            document.body,
          )
        : ""}
    </Authenticated>
  );
};

export default EditVideo;
