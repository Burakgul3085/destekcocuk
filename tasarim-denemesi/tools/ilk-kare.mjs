// Açılış sahnesinin ilk karesini resme çevirir: 3D yüklenirken ekranda bu durur.
// Sahne, renkler ya da kapak değişince yeniden çalıştırın: npm run dev açıkken  node tools/ilk-kare.mjs
import { chromium } from 'playwright-core'; import { writeFileSync } from 'node:fs';
// Kadraj ekran oranına göre üç türlü kurulur (stage.js placeCam): genişte yükseklik, ötekilerde genişlik belirler
const boylar = { genis: [1680, 720, 1.5], orta: [900, 1125, 1.5], dik: [520, 1130, 2] };
const b = await chromium.launch({ channel: 'chrome', args: ['--use-angle=d3d11', '--enable-gpu', '--ignore-gpu-blocklist'] });
for (const [ad, [width, height, deviceScaleFactor]] of Object.entries(boylar)) for (const hal of ['kapali', 'acik']) {
  const p = await b.newPage({ viewport: { width, height }, deviceScaleFactor }); await p.route('**/bos', (r) => r.fulfill({ contentType: 'text/html', body: '<body style="margin:0"><div style="width:100vw;height:100vh"><canvas style="display:block;width:100%;height:100%"></canvas></div>' }));
  await p.goto('http://localhost:5180/bos');
  const v = await p.evaluate(async ([hal, small]) => {
    const { createStage } = await import('/src/stage.js'), c = document.querySelector('canvas'), s = await createStage(c, { motion: hal === 'kapali', small }); s.open();
    if (hal === 'acik') await new Promise((r) => setTimeout(r, 1500));
    for (let i = 0; i < 4; i++) await new Promise(requestAnimationFrame); if (hal === 'acik') s.setMotion(false); // duran sahne yalnız istenince çizilir
    return await new Promise((r) => requestAnimationFrame(() => r(c.toDataURL('image/webp', .82))));
  }, [hal, width < 760]);
  const d = Buffer.from(v.split(',')[1], 'base64'); writeFileSync(`public/sahne/ilk-${ad}-${hal}.webp`, d); console.log(ad, hal, Math.round(d.length / 1024) + ' KB'); await p.close();
}
await b.close();
