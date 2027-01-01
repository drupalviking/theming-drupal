import { formatDistance } from './distance.js';

document.querySelectorAll('[data-km]').forEach((element) => {
  element.textContent = formatDistance(
    Number(element.dataset.km),
    document.documentElement.lang,
  );
});
