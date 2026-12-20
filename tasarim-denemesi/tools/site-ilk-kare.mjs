// Sitenin hazır sahnesinin ilk karelerini üretir (site/public/gorsel/sahne/ilk-*.webp). Panelde kaydedilen sahneler karesini kendi üretir.
// resources/sahne/varsayilan.json ya da sahne kodu değişince: site açıkken (8010) ve npm run build sonrası  node tools/site-ilk-kare.mjs
import { chromium } from 'playwright-core'; import { readFileSync, writeFileSync } from 'node:fs';
const site = new URL('../../site/', import.meta.url), m = JSON.parse(readFileSync(new URL('public/build/manifest.json', site)));
const b = await chromium.launch({ channel: 'chrome', args: ['--use-angle=d3d11', '--enable-gpu', '--ignore-gpu-blocklist'] }), p = await b.newPage({ viewport: { width: 1700, height: 1140 } });
await p.route('**/bos', (r) => r.fulfill({ contentType: 'text/html', body: '<body style="margin:0">' })); await p.goto('http://localhost:8010/bos');
const r = await p.evaluate(async (yol) => {
  const html = new DOMParser().parseFromString(await (await fetch('/')).text(), 'text/html'), { ilkKareler } = await import(yol), k = await ilkKareler(JSON.parse(html.getElementById('sahne-veri').textContent));
  return Promise.all(Object.entries(k).map(async ([ad, blob]) => [ad, await new Promise((s) => { const f = new FileReader(); f.onload = () => s(f.result.split(',')[1]); f.readAsDataURL(blob); })]));
}, `/build/${m['resources/js/ilk-kare.js'].file}`);
for (const [ad, v] of r) { const d = Buffer.from(v, 'base64'); writeFileSync(new URL(`public/gorsel/sahne/ilk-${ad}.webp`, site), d); console.log(ad, Math.round(d.length / 1024) + ' KB'); }
await b.close();
