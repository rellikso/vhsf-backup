import { useState, useEffect } from 'react';
import axios from 'axios';

const FollowModal = ({ title, data, handleFunction }) => {
  const [type, setType] = useState(title.toLowerCase());
  const [list, setList] = useState(data.data);
  const [firstLoad, setFirstLoad] = useState(true);
  const [page, setPage] = useState(1);
  const [lastPage, setLastPage] = useState(data.last_page);
  const [userId, setUserId] = useState(null);
  const [target, setTarget] = useState(null);

  function modalHeight() {
    const list = document.querySelector('.follow__list');

    if (window.innerWidth < 593) {
      list.style.height = window.innerHeight - 83 + 'px';
    } else {
      list.removeAttribute('style');
    }
  }

  function changeTextAndStyleButton(follow = false) {
    document.querySelectorAll('.follow__button').forEach((button) => {
      if (
        button.getAttribute('data-user-id') ===
        target.getAttribute('data-user-id')
      ) {
        if (follow) {
          button.textContent = 'Follow';
          button.classList.add('follow__button--follow');
        } else {
          button.textContent = 'Following';
          button.classList.remove('follow__button--follow');
        }
      }
    });
  }

  function unfollow() {
    const id = userId;

    target.disabled = true;

    axios
      .post('/togglefollowing', {
        user_id: id,
      })
      .then(({ data }) => {
        if (data.result == 1) {
          changeTextAndStyleButton();
        }

        if (data.result == 0) {
          changeTextAndStyleButton(true);
        }

        target.disabled = false;

        setUserId(null);
      })
      .catch((error) => {
        target.disabled = false;

        setUserId(null);
      });
  }

  function removeFollower() {
    const id = userId;

    axios
      .post('/togglefollower', {
        follower_id: id,
      })
      .then(({ data }) => {
        setList((list) => list.filter((item) => item.id !== id));
      });
  }

  function scrollList(e) {
    setFirstLoad(false);
    if (e.target.scrollHeight - e.target.offsetHeight === e.target.scrollTop) {
      if (page <= lastPage) {
        setPage((page) => page + 1);
      }
    }
  }

  useEffect(() => {
    if (!firstLoad) {
      axios
        .get(
          `/account/${title.toLowerCase()}?${title.toLowerCase()}Page=${page}`
        )
        .then(({ data }) => {
          setList((list) => [...list, ...data.data]);
        })
        .catch((error) => {
          setPage((page) => page - 1);
        });
    }
  }, [page]);

  useEffect(() => {
    if (type === 'following' && userId) {
      unfollow();
    }

    if (type === 'followers' && userId) {
      removeFollower();
    }
  }, [userId]);

  useEffect(() => {
    window.addEventListener('resize', modalHeight, false);
    window.addEventListener('orientationchange', modalHeight, false);

    return () => {
      window.removeEventListener('resize', modalHeight, false);
      window.removeEventListener('orientationchange', modalHeight, false);
    };
  }, []);

  return (
    <div className="follow modal-component modal-component--px-0">
      <div className="modal-component__modal modal-component__modal--y-auto follow__modal">
        <div className="modal-component__top follow__top">
          <h2 className="modal-component__main-title follow__title">{title}</h2>
          <button
            className="follow__close modal-component__close"
            onClick={handleFunction}
          >
            <img src={`${assets_url}/images/cross-small.svg`} alt="cross" />
          </button>
        </div>
        <div className="follow__bottom">
          <ul className="follow__list" onScroll={scrollList}>
            {list.map((item) => {
              return (
                <li key={item.id}>
                  <a className="follow__target" href={`/author/${item.slug}`}>
                    <div className="follow__avatar">
                      <img src={`/storage/${item.avatar}`} alt={item.name} />
                    </div>
                    <div className="follow__name">
                      {item.role?.name === 'creator' ? (
                        <img
                          src={`${assets_url}/images/verified.svg`}
                          alt="verified"
                        />
                      ) : (
                        <img
                          src={`${assets_url}/images/unverified.svg`}
                          alt="unverified"
                        />
                      )}
                      <span>{item.name}</span>
                    </div>
                  </a>
                  {type === 'following' ? (
                    <button
                      className="poster-menu__button poster-menu__button--follow poster-menu__button--authorized follow__button"
                      data-user-id={item.id}
                      onClick={(e) => {
                        setTarget(e.target);
                        setUserId(item.id);
                      }}
                    >
                      Following
                    </button>
                  ) : (
                    <button
                      className="poster-menu__button poster-menu__button--follow poster-menu__button--authorized follow__button follow__button--remove"
                      data-follower-id={item.id}
                      onClick={(e) => setUserId(item.id)}
                    >
                      Remove
                    </button>
                  )}
                </li>
              );
            })}
          </ul>
        </div>
      </div>
    </div>
  );
};

export default FollowModal;
