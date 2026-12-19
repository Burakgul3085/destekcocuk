import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

const yazilar = ['grandstander', 'dynapuff', 'baloo-2', 'andika', 'nunito'].map((y) => `resources/css/yazi/${y}.css`);

export default defineConfig({
    plugins: [laravel({ input: ['resources/css/site.css', ...yazilar], refresh: true })],
    server: { watch: { ignored: ['**/storage/framework/views/**'] } },
});
