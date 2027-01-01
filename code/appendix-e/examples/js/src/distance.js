// A distance in the page's language: "9 km", or "9 km" with a
// comma for decimals in Spanish.
export function formatDistance(km, lang) {
  return new Intl.NumberFormat(lang, {
    style: 'unit',
    unit: 'kilometer',
    maximumFractionDigits: 1,
  }).format(km);
}

// Not used by main.js: a bundler leaves it out.
export function toMiles(km) {
  return km * 0.621371;
}
