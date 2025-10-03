export const reelUnauthorized = (e) => {
  const target = e.target;

  if (target && target.classList.contains('reel-unauthorized')) {
    document.querySelector('#mainLoginButton').click();
  }
};
