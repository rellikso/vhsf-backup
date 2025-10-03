import { useState, useEffect } from 'react';
import axios from 'axios';

const Status = ({ text }) => {
  return (
    <div
      className="videos-list__status py-1 px-1.5 rounded text-xs text-white"
      style={{
        border: '1px solid rgba(255, 255, 255, 0.1)',
      }}
    >
      {text}
    </div>
  );
};

const InfoParagraph = ({ text }) => {
  return (
    <p className="videos-list__date block w-[104px] text-[14px] leading-5 font-medium text-white text-right h-full">
      {text}
    </p>
  );
};

const VideosItem = ({ item, previewSrc, title, handlerFunction }) => {
  const [hidden, setHidden] = useState(item.hidden);
  const [hiddenReload, setHiddenReload] = useState(false);

  function hiddenChange() {
    axios
      .post(route(`show.hide.${item.reel ? 'reel' : 'video'}`), { id: item.id })
      .then(({ data }) => {
        setHidden(data.hidden);
      });
  }

  function cuttingTitle(name) {
    if (name.length > 70) {
      name = name.slice(0, 67) + '...';
    }

    return name;
  }

  useEffect(() => {
    if (hiddenReload) {
      hiddenChange();
      setHiddenReload(false);
    }
  }, [hiddenReload]);

  return (
    <div
      className="videos-list__video px-4 py-3 flex justify-center items-center gap-x-8 h-[104px]"
      style={{ borderBottom: '1px solid rgba(255, 255, 255, 0.1)' }}
      id={item.id}
    >
      <div className="videos-list__video-wrapper flex justify-between items-start w-[528px] h-full gap-x-4">
        {item.reel ? (
          <div
            className="videos-list__preview flex justify-center items-center overflow-hidden rounded min-w-[142px] h-20 relative"
            style={{ backgroundColor: 'rgba(255, 255, 255, 0.04)' }}
          >
            <div className="videos-list__preview-wrapper overflow-hidden rounded-lg w-[45px] h-full">
              <img
                className="w-full h-full object-cover"
                src={previewSrc}
                alt="reel preview"
              />
            </div>
          </div>
        ) : (
          <div
            className="videos-list__preview flex justify-center items-center overflow-hidden rounded-lg min-w-[142px] h-20 relative"
            style={{ backgroundColor: 'rgba(255, 255, 255, 0.04)' }}
          >
            <img
              className="w-full object-contain"
              src={previewSrc}
              alt="video preview"
            />
            <span
              className="videos-list__duration block absolute py-px px-[7px] rounded-[14px] font-medium text-white text-[10px] leading-5 top-1.5 right-1.5"
              style={{ backgroundColor: 'rgba(0, 0, 0, 0.5)' }}
            >
              {item.duration}
            </span>
          </div>
        )}
        <div className="videos-list__info-wrapper w-full h-full">
          <p className="videos-list__title text-[14px] text-white leading-5 mb-2 break-all">
            {cuttingTitle(title)}
          </p>
          <div className="videos-list__video-status flex justify-start items-center gap-x-2 w-[370px]">
            {item.processing ? (
              <Status text="Processing" />
            ) : item.moderation ? (
              <Status text="Moderation pending" />
            ) : (
              ''
            )}
          </div>
        </div>
      </div>
      <InfoParagraph text={item.created_at} />
      <InfoParagraph text={item.views} />
      <InfoParagraph text={`${item.likes_percent}% (${item.likes} likes)`} />
      <InfoParagraph text={item.favorites} />
      <InfoParagraph text={item.comments} />
      <div className="videos-list__buttons w-[104px] h-full flex justify-end items-start gap-x-1">
        <button
          className={`videos-list__hidden flex justify-center items-center w-8 h-8 rounded-lg cursor-pointer bg-[#262836]${
            hidden ? ' opacity-50' : ''
          }`}
          name="hiddenVideo"
          style={{
            border: '1px solid rgba(255, 255, 255, 0.05)',
          }}
          disabled={item.processing || item.moderation}
          onClick={() => setHiddenReload(true)}
        >
          <img src={`${assets_url}/images/eye.svg`} alt="eye" />
        </button>
        <a
          className="videos-list__control-button flex justify-center items-center w-8 h-8 rounded-lg bg-[#262836] hover:bg-[#262836] active:bg-[#2F313F] lg:hover:bg-[#2F313F]"
          href={route('edit-video', {
            id: item.id,
            video_type: item.reel ? 'reel' : 'video',
          })}
          style={{
            border: '1px solid rgba(255, 255, 255, 0.05)',
          }}
        >
          <img src={`${assets_url}/images/pencil.svg`} alt="pencil" />
        </a>
        <button
          className="videos-list__submit flex justify-center items-center w-8 h-8 rounded-lg cursor-pointer bg-[#262836]"
          style={{
            border: '1px solid rgba(255, 255, 255, 0.05)',
          }}
          onClick={() => handlerFunction(item.id, item.reel ? 'reel' : 'video')}
        >
          <img src={`${assets_url}/images/trash-can.svg`} alt="trash can" />
        </button>
      </div>
    </div>
  );
};

export default VideosItem;
