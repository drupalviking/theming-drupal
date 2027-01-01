import terser from '@rollup/plugin-terser';

export default {
  input: 'src/main.js',
  output: { file: 'build/rollup/main.js', format: 'iife', plugins: [terser()] },
};
