import { formatDistance } from '../js/src/distance.js';

const unused = 7;

document.querySelectorAll('[data-km]').forEach((element) => {
  element.textContent = formatDistanse(Number(element.dataset.km));
});
