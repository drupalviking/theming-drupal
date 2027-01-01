import autoprefixer from 'autoprefixer';

// Autoprefixer adds the vendor prefixes the browsers in package.json's
// "browserslist" still need, and nothing else.
export default { plugins: [autoprefixer()] };
