export const reelShare = (e) => {
  const target = e.target;

  if (target && target.classList.contains('reel-share')) {
    function status() {
      const buttons = document.querySelectorAll('.reel-share'),
        shareImgs = document.querySelectorAll('.reel-icon-share'),
        checkImgs = document.querySelectorAll('.reel-icon-check');

      shareImgs.forEach((img) => {
        img.style.display = 'none';
      });

      checkImgs.forEach((img) => {
        img.style.display = 'block';
      });

      buttons.forEach((btn) => {
        btn.disabled = true;
      });

      setTimeout(() => {
        shareImgs.forEach((img) => {
          img.removeAttribute('style');
        });

        checkImgs.forEach((img) => {
          img.removeAttribute('style');
        });

        buttons.forEach((btn) => {
          btn.disabled = false;
        });
      }, 3000);
    }

    navigator.clipboard.writeText(location.href).then((response) => {
      status();
    });
  }
};
