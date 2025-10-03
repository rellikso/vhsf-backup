const alertMessage = () => {
  const alert = document.querySelector('.alert');

  if (alert) {
    alert.style.top = '88px';

    new Promise((resolve, reject) => {
      const timeOut = setTimeout(() => {
        alert.removeAttribute('style');
        clearTimeout(timeOut);
        resolve();
      }, 5000);
    }).then((data) => {
      const timeOut = setTimeout(() => {
        alert.remove();
        clearTimeout(timeOut);
      }, 2000);
    });
  }
};

export default alertMessage;
