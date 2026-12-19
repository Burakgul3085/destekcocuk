import { defineConfig } from 'vite';
export default defineConfig({
  build: { rollupOptions: { input: { ana: 'index.html', kitap: 'kitap.html',  } } },
});
