import { useState, useEffect } from 'react';
import { createPortal } from 'react-dom';
import { Head } from '@inertiajs/react';
import axios from 'axios';
import Authenticated from '@/Layouts/Authenticated';
import Title from '@/Components/Title';
import UploadFirstVideo from '@/Components/UploadFirstVideo';
import DeleteVideoModal from '@/Components/DeleteVideoModal';
import VideosItem from '@/Components/VideosItem';
import Pagination from '@/Components/Pagination';
import { PaginateButton } from '@/Components/Pagination';
import Preloader from '@/Components/Preloader';
import Tabs from '@/Components/Tabs';
import Message from '@/Components/Message';

const VideosListSubtitle = ({ text, styles = {} }) => {
  return (
    <h2
      className="videos-list__subtitle text-[12px] leading-[18px] text-white font-medium block text-right w-[104px]"
      style={styles}
    >
      {text}
    </h2>
  );
};

const Videos = (props) => {
  const [messageTop, setMessageTop] = useState('-100%');
  const [messageText, setMessageText] = useState('');
  const [numberOfReels, setNumberOfReels] = useState(0);
  const [numberOfVideos, setNumberOfVideos] = useState(0);
  const [tabId, setTabId] = useState('0');
  const [activePage, setActivePage] = useState(1);
  const [allData, setAllData] = useState([]);
  const [videosData, setVideosData] = useState([]);
  const [reelsData, setReelsData] = useState([]);
  const [numberOfPages, setNumberOfPages] = useState(1);
  const [loadingStatus, setLoadingStatus] = useState(false);
  const [loadingError, setLoadingError] = useState(false);
  const [openModal, setOpenModal] = useState(false);
  const [deletingVideoId, setDeletingVideoId] = useState(null);
  const [deletingVideoType, setDeletingVideoType] = useState(null);
  const [firstLoading, setFirstLoading] = useState(true);

  function openCloseModal(id, type) {
    setOpenModal(!openModal);
    setDeletingVideoId(id);
    setDeletingVideoType(type);
  }

  function createVideos(array) {
    if (array) {
      const items = array.map((item, i) => {
        let normalTitle = item.title;

        if (item.title.length > 60) {
          normalTitle = item.title.slice(0, 60) + '...';
        }

        return (
          <VideosItem
            item={item}
            previewSrc={props.storagePath + item.preview}
            title={normalTitle}
            handlerFunction={openCloseModal}
            key={i}
          />
        );
      });

      return items;
    }
  }

  function getRequest() {
    setLoadingStatus(true);
    axios
      .get(`/library/get?page=${activePage}&videoWidth=145&videoHeight=80`, {
        categoryPage: tabId,
        page: activePage
      })
      .then(({ data }) => {
        let lastPage = 1;

        switch (tabId) {
          case '0':
            lastPage =
              data.reelData.last_page > data.videoData.last_page
                ? data.reelData.last_page
                : data.videoData.last_page;
            break;
          case '1':
            lastPage = data.reelData.last_page;
            break;
          case '2':
            lastPage = data.videoData.last_page;
            break;
        }

        setNumberOfVideos(data.videoData.total);
        setNumberOfReels(data.reelData.total);
        setLoadingStatus(false);
        setNumberOfPages(lastPage > 1 ? lastPage : 0);
        setAllData([...data.reelData.data, ...data.videoData.data]);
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

  function hiddenPaginateButton(originB, newB) {
    const paginationWrapper = document.querySelector(
      '.profile-pagination-wrapper'
    );

    if (paginationWrapper) {
      const originButton = paginationWrapper.querySelector(`li${originB}`),
        newButton = document.querySelector(newB);

      newButton.style.display = originButton.classList.contains('disabled')
        ? 'none'
        : '';
    }
  }

  function paginateClick(paginate) {
    const paginationWrapper = document.querySelector(
      '.profile-pagination-wrapper'
    );

    if (paginationWrapper) {
      const button = paginationWrapper.querySelector(`li${paginate} a`);

      button.click();
    }
  }

  useEffect(() => {
    openModal
      ? (document.body.style.overflow = 'hidden')
      : document.body.removeAttribute('style');
  }, [openModal]);

  useEffect(() => {
    getRequest();
  }, [tabId, activePage]);

  useEffect(() => {
    hiddenPaginateButton('.previous', '.profile-pagination__prev');
    hiddenPaginateButton('.next', '.profile-pagination__next');
  }, [allData, reelsData, videosData, activePage]);

  useEffect(() => {
    if (
      props.success === 'Your video has been successfully updated.' ||
      props.success === 'Your reel has been successfully updated.'
    ) {
      setMessageTop('88px');
      setMessageText(props.success);
      const messageCounter = setTimeout(() => {
        setMessageTop('-100%');
        clearTimeout(messageCounter);
      }, 5000);
    }
  }, []);

  return (
    <Authenticated auth={props.auth} errors={props.errors}>
      <Head title="Videos" />
      <Message text={messageText} style="success" top={messageTop} />

      <section className="px-4 lg:px-8 min-h-screen">
        <div className="videos w-full max-w-[1376px] m-auto pt-8 pb-16">
          <Title text="Your uploads" classes="videosTitle" />

          {loadingStatus && firstLoading ? (
            <Preloader
              error={loadingError}
              style={{ border: 'none', height: '500px' }}
            />
          ) : (
            <>
              {numberOfReels > 0 || numberOfVideos > 0 ? (
                <div className="videos-list mt-8">
                  <Tabs
                    handlerFunction={setTabId}
                    activeTab={tabId}
                    activePage={setActivePage}
                    tabs={['All', 'Reels', 'Videos']}
                  />
                  <div className="videos-list__out-wrapper overflow-x-auto">
                    <div className="videos-list__videos-wrapper pb-1.5 w-[1376px]">
                      <div
                        className="videos-list__header flex justify-center items-center gap-x-8 px-4 py-4"
                        style={{
                          borderBottom: '1px solid rgba(255, 255, 255, 0.1)'
                        }}
                      >
                        <VideosListSubtitle
                          text="Video"
                          styles={{ width: '528px', textAlign: 'left' }}
                        />
                        <VideosListSubtitle text="Upload date" />
                        <VideosListSubtitle text="Views" />
                        <VideosListSubtitle text="Rating" />
                        <VideosListSubtitle text="Favorites" />
                        <VideosListSubtitle text="Comments" />
                        <VideosListSubtitle text="Actions" />
                      </div>
                      <div className="videos-list__videos-wrapper">
                        {loadingStatus ? (
                          <Preloader error={loadingError} />
                        ) : (
                          createVideos(
                            tabId === '0'
                              ? allData
                              : tabId === '1'
                              ? reelsData
                              : videosData
                          )
                        )}
                      </div>
                    </div>
                  </div>
                  {numberOfPages > 1 ? (
                    <div className="profile-pagination-wrapper m-0 m-auto mt-12 w-full flex justify-center items-start gap-1.5">
                      <PaginateButton
                        className="profile-pagination__prev"
                        onClick={() => paginateClick('.previous')}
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
                        onClick={() => paginateClick('.next')}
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
                  ) : (
                    ''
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
            <DeleteVideoModal
              handleFunction={openCloseModal}
              videoId={deletingVideoId}
              videoType={deletingVideoType}
            />,
            document.body
          )
        : ''}
    </Authenticated>
  );
};

export default Videos;
