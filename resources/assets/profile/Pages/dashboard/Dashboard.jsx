import { useState, useEffect } from "react";
import { createPortal } from "react-dom";
import { Head } from "@inertiajs/react";
import axios from "axios";
import Authenticated from "@/Layouts/Authenticated";
import UserInfo from "@/Components/UserInfo";
import Message from "@/Components/Message";
import UploadFirstVideo from "@/Components/UploadFirstVideo";
import Subtitle from "@/Components/Subtitle";
import Pagination from "@/Components/Pagination";
import { PaginateButton } from "@/Components/Pagination";
import Preloader from "@/Components/Preloader";
import Tabs from "@/Components/Tabs";
import { LiveVideosThumbnails, regularSlider } from "../../../scripts";
import VideoItem from "@/Components/VideoItem";
import ReelItem from "@/Components/ReelItem";
import FollowModal from "@/Components/FollowModal";

export default function Dashboard(props) {
  const [messageTop, setMessageTop] = useState("-100%");
  const [messageText, setMessageText] = useState("");
  const [numberOfReels, setNumberOfReels] = useState(0);
  const [numberOfVideos, setNumberOfVideos] = useState(0);
  const [tabId, setTabId] = useState("0");
  const [activePage, setActivePage] = useState(1);
  const [videosData, setVideosData] = useState([]);
  const [reelsData, setReelsData] = useState([]);
  const [numberOfPages, setNumberOfPages] = useState(1);
  const [loadingStatus, setLoadingStatus] = useState(false);
  const [loadingError, setLoadingError] = useState(false);
  const [firstLoading, setFirstLoading] = useState(true);
  const [openModal, setOpenModal] = useState(false);
  const [loadLists, setLoadLists] = useState(false);
  const [followersList, setFollowersList] = useState(
    JSON.parse(props.followers),
  );
  const [followingList, setFollowingList] = useState(
    JSON.parse(props.following),
  );
  const [modalType, setModalType] = useState(null);

  function handleOpenModal(type) {
    setOpenModal(true);
    setModalType(type);
  }

  function handleCloseModal() {
    setOpenModal(false);
    setLoadLists(true);
  }

  function getLists() {
    const pFollowers = new Promise((resolve, reject) => {
      axios.get("/account/followers?followersPage=1").then(({ data }) => {
        setFollowersList(data);
        resolve();
      });
    });

    const pFollowing = new Promise((resolve, reject) => {
      axios.get("/account/following?followingPage=1").then(({ data }) => {
        setFollowingList(data);
        resolve();
      });
    });

    Promise.all([pFollowers, pFollowing]).then((value) => {
      setLoadLists((loadLists) => false);
    });
  }

  function getRequest() {
    setLoadingStatus(true);
    axios
      .get(`/library/get?page=${activePage}`, {
        categoryPage: tabId,
        page: activePage,
      })
      .then(({ data }) => {
        let lastPage = 1;

        switch (tabId) {
          case "1":
            lastPage = data.reelData.last_page;
            break;
          case "2":
            lastPage = data.videoData.last_page;
            break;
        }

        setNumberOfVideos(data.videoData.total);
        setNumberOfReels(data.reelData.total);
        setLoadingStatus(false);
        setNumberOfPages(lastPage > 1 ? lastPage : 0);
        setVideosData(data.videoData.data);
        setReelsData(data.reelData.data);
        setFirstLoading(false);
      })
      .catch((error) => {
        setLoadingError(true);
      });
  }

  function currentPage(e) {
    setActivePage(e + 1);
  }

  useEffect(() => {
    getRequest();
  }, [tabId, activePage]);

  useEffect(() => {
    regularSlider({
      slider: ".swiper-reels-template--big",
      buttonNext: ".reels-pagination-button--big-next",
      buttonPrevious: ".reels-pagination-button--big-prev",
      space: 24,
    });

    [
      {
        thumbnailClass: ".video-list-template__image-wrapper",
        imageClass: ".video-list-template__image",
        videoClass: "video-list-template__video",
        preloaderClass: "video-list-template__preloader",
      },
      {
        thumbnailClass: ".reel-template__preview",
        imageClass: ".reel-template__preview-img",
        videoClass: "reel-template__video",
        preloaderClass: "reel-template__preloader",
      },
    ].forEach((thumbnail) => new LiveVideosThumbnails(thumbnail));
  }, [reelsData, videosData]);

  function hiddenPaginateButton(originB, newB) {
    const paginationWrapper = document.querySelector(
      ".profile-pagination-wrapper",
    );

    if (paginationWrapper) {
      const originButton = paginationWrapper.querySelector(`li${originB}`),
        newButton = document.querySelector(newB);

      newButton.style.display = originButton.classList.contains("disabled")
        ? "none"
        : "";
    }
  }

  function paginateClick(paginate) {
    const paginationWrapper = document.querySelector(
      ".profile-pagination-wrapper",
    );

    if (paginationWrapper) {
      const button = paginationWrapper.querySelector(`li${paginate} a`);

      button.click();
    }
  }

  useEffect(() => {
    hiddenPaginateButton(".previous", ".profile-pagination__prev");
    hiddenPaginateButton(".next", ".profile-pagination__next");
  }, [reelsData, videosData, activePage]);

  useEffect(() => {
    if (loadLists) {
      getLists();
    }
  }, [loadLists]);

  useEffect(() => {
    openModal
      ? (document.body.style.overflow = "hidden")
      : document.body.removeAttribute("style");
  }, [openModal]);

  useEffect(() => {
    if (
      props.success &&
      props.success.split(" ")[1] !== "video" &&
      props.success.split(" ")[1] !== "reel"
    ) {
      setMessageTop("88px");
      setMessageText(props.success);
      const messageCounter = setTimeout(() => {
        setMessageTop("-100%");
        clearTimeout(messageCounter);
      }, 5000);
    }
  }, []);

  return (
    <Authenticated auth={props.auth} errors={props.errors}>
      <Head title="Account" />
      <Message text={messageText} style="success" top={messageTop} />

      <section className="account w-full pt-8 pb-[157px] lg:pb-16 m-auto relative px-4 lg:px-12">
        <UserInfo
          user={props.auth.user}
          storagePath={props.storagePath}
          followers={followersList}
          following={followingList}
          settingsRoute={route("settings")}
          creator={props.creator}
          rank={props.rank}
          handleFunction={handleOpenModal}
        />
        <div className="videos w-full max-w-[1344px] m-auto">
          {loadingStatus && firstLoading ? (
            <Preloader
              error={loadingError}
              style={{ border: "none", height: "500px" }}
            />
          ) : (
            <>
              {numberOfReels > 0 || numberOfVideos > 0 ? (
                <div className="account_content mt-8">
                  <div className="account__out-wrapper">
                    <div className="account__inner-wrapper">
                      <Tabs
                        handlerFunction={setTabId}
                        activeTab={tabId}
                        activePage={setActivePage}
                        tabs={["All", "Reels", "Videos"]}
                      />
                      {tabId === "0" ? (
                        <>
                          {loadingStatus ? (
                            <Preloader error={loadingError} />
                          ) : (
                            <div className="account__content pt-8">
                              {reelsData.length > 0 ? (
                                <>
                                  <Subtitle text="Reels" />
                                  <div className="reel-container-template mt-8">
                                    <div className="swiper-reels-template swiper-reels-template--big">
                                      <div className="swiper-wrapper">
                                        {reelsData.map((reel, i) => {
                                          return (
                                            <ReelItem
                                              reel={reel}
                                              storagePath={props.storagePath}
                                              user={props.auth.user}
                                              key={reel.id}
                                            />
                                          );
                                        })}
                                      </div>
                                    </div>
                                    <button className="reels-pagination-button reels-pagination-button--big-prev">
                                      <img
                                        src={`${assets_url}/images/slide-arrow.svg`}
                                        alt="prev"
                                      />
                                    </button>
                                    <button className="reels-pagination-button reels-pagination-button--big-next">
                                      <img
                                        src={`${assets_url}/images/slide-arrow.svg`}
                                        alt="next"
                                      />
                                    </button>
                                  </div>
                                </>
                              ) : (
                                ""
                              )}
                              {reelsData.length > 0 && videosData.length > 0 ? (
                                <div
                                  className="account__line h-px my-8"
                                  style={{
                                    backgroundColor: "rgba(255, 255, 255, 0.1)",
                                  }}
                                ></div>
                              ) : (
                                ""
                              )}
                              {videosData.length > 0 ? (
                                <>
                                  <Subtitle text="Recent videos" />
                                  <div className="video-list-template video-list-template--full mt-8">
                                    {videosData.map((video, i) => {
                                      if (i < 9) {
                                        return (
                                          <VideoItem
                                            video={video}
                                            storagePath={props.storagePath}
                                            user={props.auth.user}
                                            key={video.id}
                                          />
                                        );
                                      }
                                    })}
                                  </div>
                                </>
                              ) : (
                                ""
                              )}
                            </div>
                          )}{" "}
                        </>
                      ) : tabId === "1" ? (
                        <>
                          {loadingStatus ? (
                            <Preloader error={loadingError} />
                          ) : (
                            <div className="videos-page__reels-wrapper videos-page__reels-wrapper--reels-page">
                              {reelsData.map((reel, i) => {
                                return (
                                  <ReelItem
                                    reel={reel}
                                    storagePath={props.storagePath}
                                    user={props.auth.user}
                                    reelTab={true}
                                    key={reel.id}
                                  />
                                );
                              })}
                            </div>
                          )}
                        </>
                      ) : (
                        <>
                          {loadingStatus ? (
                            <Preloader error={loadingError} />
                          ) : (
                            <div className="video-list-template video-list-template--full pt-8">
                              {videosData.map((video, i) => {
                                return (
                                  <VideoItem
                                    video={video}
                                    storagePath={props.storagePath}
                                    user={props.auth.user}
                                    key={video.id}
                                  />
                                );
                              })}
                            </div>
                          )}
                        </>
                      )}
                    </div>
                  </div>
                  {tabId > 0 && numberOfPages > 1 ? (
                    <>
                      <div className="profile-pagination-wrapper m-0 m-auto mt-12 w-full flex justify-center items-start gap-1.5">
                        <PaginateButton
                          className="profile-pagination__prev"
                          onClick={() => paginateClick(".previous")}
                        >
                          <svg
                            width="8"
                            height="14"
                            viewBox="0 0 8 14"
                            fill="none"
                            xmlns="http://www.w3.org/2000/svg"
                          >
                            <g transform="matrix(-1 0 0 -1 8 14)">
                              <path
                                d="M1 13L7 7L1 1"
                                stroke="#080a1c"
                                strokeLinecap="round"
                                strokeLinejoin="round"
                              />
                            </g>
                          </svg>
                        </PaginateButton>
                        <div className="profile-pagination-container overflow-x-auto">
                          <Pagination
                            forcePage={activePage - 1}
                            pages={numberOfPages}
                            handlerFunction={currentPage}
                          />
                        </div>
                        <PaginateButton
                          className="profile-pagination__next"
                          onClick={() => paginateClick(".next")}
                        >
                          <svg
                            width="8"
                            height="14"
                            viewBox="0 0 8 14"
                            fill="none"
                            xmlns="http://www.w3.org/2000/svg"
                          >
                            <path
                              d="M1 13L7 7L1 1"
                              stroke="#080a1c"
                              strokeLinecap="round"
                              strokeLinejoin="round"
                            />
                          </svg>
                        </PaginateButton>
                      </div>
                      {/* <a
                        className="videos-page__bottom-banner mt-6"
                        href="#"
                        target="_blank"
                        style={{
                          backgroundImage:
                            `url("${assets_url}/images/ad-770x76.svg"})`,
                        }}
                      ></a> */}
                    </>
                  ) : (
                    ""
                  )}
                </div>
              ) : (
                <UploadFirstVideo
                  creator={props.creator}
                  external_creator={props.external_creator}
                />
              )}
            </>
          )}
        </div>
      </section>
      {openModal
        ? createPortal(
            <FollowModal
              title={modalType}
              data={
                modalType.toLowerCase() === "followers"
                  ? followersList
                  : followingList
              }
              handleFunction={handleCloseModal}
            />,
            document.body,
          )
        : null}
    </Authenticated>
  );
}
