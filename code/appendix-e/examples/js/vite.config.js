import { defineConfig } from 'vite';

// Vite builds a whole site from an index.html by default. For a Drupal
// theme, which has no index.html, it builds one script as a library.
export default defineConfig({
  build: {
    outDir: 'build/vite',
    lib: { entry: 'src/main.js', formats: ['iife'], name: 'clubDistance', fileName: () => 'main.js' },
  },
});
