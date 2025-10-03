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
import VideoItem from "@/Components/VideoItem";
import ReelItem from "@/Components/ReelItem";
import {
  customSelect,
  LiveVideosThumbnails,
  regularSlider,
} from "../../../scripts";
import FollowModal from "@/Components/FollowModal";

const Quantity = ({ text }) => {
  return (
    <p className="mt-1 text-[14px] leading-[22px] text-[#C4BFD0]">{text}</p>
  );
};

const ContentHeader = ({
  title,
  quantity,
  name,
  currentSort,
  selectClass,
  handleChange,
  video,
}) => {
  const sorts = [
    { name: "Most recent", value: "created_at" },
    { name: "Top rated", value: "likes_percent" },
    { name: "Most viewed", value: "views" },
  ];

  if (video) {
    sorts.push({ name: "Longest", value: "duration" });
  }

  return (
    <>
      <div className="hidden lg:flex lg:justify-between lg:items-center">
        <div>
          <Subtitle text={title} />
          <Quantity text={quantity} />
        </div>
        <div className="w-[165px]">
          <select
            className={`subscriptions__select ${selectClass}`}
            name={name}
            defaultValue={currentSort}
            onChange={(e) => handleChange(e.target.value)}
          >
            {sorts.map((sort, i) => {
              return (
                <option value={sort.value} key={i}>
                  {sort.name}
                </option>
              );
            })}
          </select>
        </div>
      </div>
      <div className="videos-page__mobile-top mt-0">
        <div className="videos-page__mobile-options">
          {sorts.map((sort, i) => {
            return (
              <button
                className={`videos-page__mobile-option${
                  sort.value === currentSort
                    ? " videos-page__mobile-option--selected"
                    : ""
                }`}
                name={name}
                data-id={sort.value}
                onClick={(e) => handleChange(e.target.getAttribute("data-id"))}
                key={i}
              >
                {sort.name}
              </button>
            );
          })}
        </div>
      </div>
    </>
  );
};

const TabContent = ({
  loadingStatus,
  loadingError,
  reelData,
  reelTotal,
  reelSort,
  reelHandleFunction,
  storagePath,
  user,
  following,
  favorites,
  videoData,
  videoPerPage,
  videoCurrentPage,
  videoTotal,
  videoSort,
  videoHandleFunction,
  toVideosOnPage,
  handleReloadData,
}) => {
  return loadingStatus ? (
    <Preloader error={loadingError} />
  ) : (
    <div className="account__content pt-8">
      {reelData.length > 0 ? (
        <>
          <ContentHeader
            title="New reels"
            quantity={`${reelTotal} reels`}
            name="followingReelSort"
            currentSort={reelSort}
            selectClass="subscriptions__select--reel"
            handleChange={reelHandleFunction}
            video={false}
          />
          <div className="reel-container-template mt-8">
            <div className="swiper-reels-template swiper-reels-template--big">
              <div className="swiper-wrapper">
                {reelData.map((reel, i) => {
                  return (
                    <ReelItem
                      reel={reel}
                      storagePath={storagePath}
                      user={user}
                      menu={true}
                      following={following}
                      favorites={favorites}
                      handleReloadData={handleReloadData}
                      key={reel.id}
                    />
                  );
                })}
              </div>
            </div>
            <button className="reels-pagination-button reels-pagination-button--big-prev">
              <img src={`${assets_url}/images/slide-arrow.svg`} alt="prev" />
            </button>
            <button className="reels-pagination-button reels-pagination-button--big-next">
              <img src={`${assets_url}/images/slide-arrow.svg`} alt="next" />
            </button>
          </div>
        </>
      ) : null}
      {reelData.length > 0 && videoData.length > 0 ? (
        <div
          className="account__line h-px my-8"
          style={{
            backgroundColor: "rgba(255, 255, 255, 0.1)",
          }}
        ></div>
      ) : null}
      {videoData.length > 0 ? (
        <>
          <ContentHeader
            title="New videos"
            quantity={`Showing ${
              videoPerPage * videoCurrentPage - videoPerPage + 1
            }-${toVideosOnPage(
              videoTotal,
              videoCurrentPage,
              videoData.length,
              videoPerPage,
            )} of ${videoTotal}`}
            name="followingVideoSort"
            currentSort={videoSort}
            selectClass="subscriptions__select--video"
            handleChange={videoHandleFunction}
            video={true}
          />
          <div className="video-list-template video-list-template--full mt-8">
            {videoData.map((video, i) => {
              return (
                <VideoItem
                  video={video}
                  storagePath={storagePath}
                  user={user}
                  menu={true}
                  following={following}
                  favorites={favorites}
                  handleReloadData={handleReloadData}
                  key={video.id}
                />
              );
            })}
          </div>
        </>
      ) : null}
    </div>
  );
};

export default function Dashboard(props) {
  const [messageTop, setMessageTop] = useState("-100%");
  const [messageText, setMessageText] = useState("");

  const [numberOfFollowing, setNumberOfFollowing] = useState(0);
  const [numberOfFavorite, setNumberOfFavorite] = useState(0);

  const [tabId, setTabId] = useState("0");
  const [activePage, setActivePage] = useState(1);

  const [followingReelData, setFollowingReelData] = useState([]);
  const [followingVideoData, setFollowingVideoData] = useState([]);
  const [favoriteReelData, setFavoriteReelData] = useState([]);
  const [favoriteVideoData, setFavoriteVideoData] = useState([]);

  const [followingReelTotal, setFollowingReelTotal] = useState(null);
  const [followingVideoTotal, setFollowingVideoTotal] = useState(null);
  const [favoriteReelTotal, setFavoriteReelTotal] = useState(null);
  const [favoriteVideoTotal, setFavoriteVideoTotal] = useState(null);

  const [followingVideoCurrentPage, setFollowingVideoCurrentPage] =
    useState(null);
  const [favoriteVideoCurrentPage, setFavoriteVideoCurrentPage] =
    useState(null);

  const [followingVideoLastPage, setFollowingVideoLastPage] = useState(null);
  const [favoriteVideoLastPage, setFavoriteVideoLastPage] = useState(null);

  const [followingVideoPerPage, setFollowingVideoPerPage] = useState(null);
  const [favoriteVideoPerPage, setFavoriteVideoPerPage] = useState(null);

  const [numberOfPages, setNumberOfPages] = useState(1);
  const [loadingStatus, setLoadingStatus] = useState(false);
  const [loadingError, setLoadingError] = useState(false);
  const [firstLoading, setFirstLoading] = useState(true);

  const [followingReelSort, setFollowingReelSort] = useState("created_at");
  const [followingVideoSort, setFollowingVideoSort] = useState("created_at");
  const [favoriteReelSort, setFavoriteReelSort] = useState("created_at");
  const [favoriteVideoSort, setFavoriteVideoSort] = useState("created_at");

  const [flag, setFlag] = useState(true);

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

    const url = `/library/get?orderby=${
      followingVideoSort || favoriteVideoSport
    }&rorderby=${followingReelSort || favoriteReelSport}&page=${activePage}`;

    axios
      .get(url, {
        categoryPage: tabId,
        page: activePage,
      })
      .then(({ data }) => {
        let lastPage = 1;

        switch (tabId) {
          case "0":
            lastPage = Math.max(
              data.followingReelData.last_page,
              data.followingVideoData.last_page,
            );
            break;
          case "1":
            lastPage = Math.max(
              data.favoriteReelData.last_page,
              data.favoriteVideoData.last_page,
            );
            break;
        }

        setNumberOfFollowing(
          data.followingReelData.total + data.followingVideoData.total,
        );
        setNumberOfFavorite(
          data.favoriteReelData.total + data.favoriteVideoData.total,
        );

        setLoadingStatus(false);
        setNumberOfPages(lastPage > 1 ? lastPage : 0);

        setFollowingReelData(data.followingReelData.data);
        setFollowingVideoData(data.followingVideoData.data);
        setFavoriteReelData(data.favoriteReelData.data);
        setFavoriteVideoData(data.favoriteVideoData.data);

        setFollowingReelTotal(data.followingReelData.total);
        setFollowingVideoTotal(data.followingVideoData.total);
        setFavoriteReelTotal(data.favoriteReelData.total);
        setFavoriteVideoTotal(data.favoriteVideoData.total);

        setFollowingVideoCurrentPage(data.followingVideoData.current_page);
        setFavoriteVideoCurrentPage(data.favoriteVideoData.current_page);

        setFollowingVideoLastPage(data.followingVideoData.last_page);
        setFavoriteVideoLastPage(data.favoriteVideoData.last_page);

        setFollowingVideoPerPage(data.followingVideoData.per_page);
        setFavoriteVideoPerPage(data.favoriteVideoData.per_page);

        setFirstLoading(false);
      })
      .catch((error) => {
        setLoadingError(true);
      });
  }

  function currentPage(e) {
    setActivePage(e + 1);
  }

  function toVideosOnPage(total, currentPage, dataLength, perPage) {
    const formula =
      total -
      (total - currentPage * (dataLength < +perPage ? +perPage : dataLength));

    return formula < total ? formula : total;
  }

  useEffect(() => {
    setActivePage(1);
  }, [
    followingReelSort,
    followingVideoSort,
    favoriteReelSort,
    favoriteVideoSort,
  ]);

  useEffect(() => {
    getRequest();
  }, [
    tabId,
    activePage,
    followingReelSort,
    followingVideoSort,
    favoriteReelSort,
    favoriteVideoSort,
  ]);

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
  }, [
    followingReelData,
    followingVideoData,
    favoriteReelData,
    favoriteVideoData,
  ]);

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
  }, [
    followingReelData,
    followingVideoData,
    favoriteReelData,
    favoriteVideoData,
    activePage,
  ]);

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

  useEffect(() => {
    if (!loadingStatus) {
      [".subscriptions__select--reel", ".subscriptions__select--video"].forEach(
        customSelect,
      );
    }
  }, [loadingStatus]);

  return (
    <Authenticated auth={props.auth} errors={props.errors}>
      <Head title="Subscriptions" />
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
              <div className="account_content mt-8">
                <div className="account__out-wrapper">
                  <div className="account__inner-wrapper">
                    <Tabs
                      handlerFunction={setTabId}
                      activeTab={tabId}
                      activePage={setActivePage}
                      tabs={["Following", "Favorites"]}
                      subscriptions={true}
                    />
                    {tabId === "0" ? (
                      <TabContent
                        loadingStatus={loadingStatus}
                        loadingError={loadingError}
                        reelData={followingReelData}
                        reelTotal={followingReelTotal}
                        reelSort={followingReelSort}
                        reelHandleFunction={setFollowingReelSort}
                        storagePath={props.storagePath}
                        user={props.auth.user}
                        following={true}
                        videoData={followingVideoData}
                        videoPerPage={followingVideoPerPage}
                        videoCurrentPage={followingVideoCurrentPage}
                        videoTotal={followingVideoTotal}
                        videoSort={followingVideoSort}
                        videoHandleFunction={setFollowingVideoSort}
                        toVideosOnPage={toVideosOnPage}
                        handleReloadData={getRequest}
                      />
                    ) : (
                      <TabContent
                        loadingStatus={loadingStatus}
                        loadingError={loadingError}
                        reelData={favoriteReelData}
                        reelTotal={favoriteReelTotal}
                        reelSort={favoriteReelSort}
                        reelHandleFunction={setFavoriteReelSort}
                        storagePath={props.storagePath}
                        user={props.auth.user}
                        favorites={true}
                        videoData={favoriteVideoData}
                        videoPerPage={favoriteVideoPerPage}
                        videoCurrentPage={favoriteVideoCurrentPage}
                        videoTotal={favoriteVideoTotal}
                        videoSort={favoriteVideoSort}
                        videoHandleFunction={setFavoriteVideoSort}
                        toVideosOnPage={toVideosOnPage}
                        handleReloadData={getRequest}
                      />
                    )}
                  </div>
                </div>
                {numberOfPages > 1 ? (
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
                        backgroundImage: `url({"${assets_url}/images/ad-770x76.svg"})`,
                      }}
                    ></a> */}
                  </>
                ) : (
                  ""
                )}
              </div>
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
