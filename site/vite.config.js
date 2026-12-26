import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

const yazilar = ['grandstander', 'dynapuff', 'baloo-2', 'andika', 'nunito'].map((y) => `resources/css/yazi/${y}.css`);

export default defineConfig({
    plugins: [laravel({ input: ['resources/css/site.css', 'resources/js/site.js', 'resources/js/kitap.js', 'resources/css/panel.css', 'resources/css/rapor.css', 'resources/js/panel-kapak.js', 'resources/css/ana.css', 'resources/js/ana.js', 'resources/js/panel-sahne.js', 'resources/js/iletisim.js', 'resources/js/toplu.js', 'resources/js/blog.js', 'resources/js/kisiler.js', 'resources/js/setler.js', 'resources/js/seriler.js', 'resources/js/tanitim.js', 'resources/css/giris.css', 'resources/js/giris.js', 'resources/css/boyama.css', 'resources/js/boyama.js', 'resources/js/boyamalar.js', ...yazilar], refresh: true })],
    server: { watch: { ignored: ['**/storage/framework/views/**'] } },
    build: { chunkSizeWarningLimit: 900 },
});
