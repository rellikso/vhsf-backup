import axios from 'axios';
import { loadMoreButtonLayout } from '../slideLayout';

export const commentSend = (e, slide, array, user) => {
  const target = e.target;

  if (target && target.classList.contains('reel-comment-send')) {
    let commentsCounters = document.querySelectorAll('.reel-comments-number'),
      mobileInput = document.querySelector('.reel-page__comments-input'),
      desktopInput = document.querySelector('.reel-desktop__comments-input'),
      mobileList = document.querySelector('.reel-page__comments-list'),
      desktopList = document.querySelector('.reel-desktop__comments-list');

    function send(text) {
      axios
        .post('/getreelcomments/' + slide.getAttribute('data-reel'), {
          token: document.querySelector("meta[name='csrf-token']").content,
          comment: text,
        })
        .then(({ data }) => {
          array[slide.getAttribute('data-index')].comments.data.push({
            avatar: user.avatar,
            name: user.name,
            created_at: new Date().toISOString(),
            comment: text,
            created_ago: 'today',
          });
          array[slide.getAttribute('data-index')].num_comments += 1;

          mobileInput.value = '';
          desktopInput.value = '';

          mobileList.innerHTML = data.html;
          desktopList.innerHTML = data.html_reversed;

          mobileList.scrollTop = mobileList.scrollHeight;
          desktopList.scrollTop = 0;

          commentsCounters.forEach((counter) => {
            counter = +counter.textContent++;
          });
        });
    }

    mobileInput.value ? send(mobileInput.value) : send(desktopInput.value);
  }
};

export const commentsLoad = (
  pageNumber,
  slide,
  btn = false,
  lastPage = false
) => {
  const mobileList = document.querySelector('.reel-page__comments-list'),
    desktopList = document.querySelector('.reel-desktop__comments-list');

  axios
    .get('/getreelcomments/' + slide.getAttribute('data-reel'), {
      params: { reelCommentsScrollPage: pageNumber },
    })
    .then(({ data }) => {
      const currentComments = mobileList.innerHTML;
      mobileList.innerHTML = data.html;
      mobileList.innerHTML += currentComments;
      mobileList.scrollTop = 3000;

      desktopList.innerHTML += data.html_reversed;

      if (btn) {
        btn.disabled = false;
        btn.innerHTML = loadMoreButtonLayout(false);
      }
      
      lastPage ? (btn.style.display = 'none') : null;
    });
};
