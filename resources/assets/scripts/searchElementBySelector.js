export function searchElementBySelector(data) {
  const { target, id, className } = data;

  if (id) {
    return target.id === id || target.closest(`#${id}`);
  }

  return target.classList.contains(className) || target.closest(`.${id}`);
}
