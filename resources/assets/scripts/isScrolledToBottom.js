export function isScrolledToBottom(event) {
  const target = event.target;
  const height = target.scrollHeight - target.offsetHeight;
  const currentScrollLevel = target.scrollTop;

  return (
    height === Math.ceil(currentScrollLevel) ||
    height === Math.floor(currentScrollLevel)
  );
}
