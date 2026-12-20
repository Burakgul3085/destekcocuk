// Sahnenin ilk karesini resme çevirir: 3D yüklenirken ekranda bu durur. Panelde sahne kaydedilirken çalışır.
import { createStage } from './stage.js';

// Kadraj ekran oranına göre üç türlü kurulur (stage.js placeCam): genişte yükseklik, ötekilerde genişlik belirler
const BOYLAR = { genis: [1680, 720, 1.5], orta: [900, 1125, 1.5], dik: [520, 1130, 2] };
const kare = () => new Promise(requestAnimationFrame);

/** @returns {Promise<Record<string, Blob>>} 'genis-kapali' gibi adlarla */
export async function ilkKareler(tam, ilerleme = () => {}) {
  const veri = { ...tam, sayfalar: tam.sayfalar.slice(0, 1) }; // karede yalnız ilk sayfa görünür
  const sonuc = {}, isler = Object.keys(BOYLAR).flatMap((b) => ['kapali', 'acik'].map((h) => [b, h]));
  for (const [i, [boy, hal]] of isler.entries()) {
    ilerleme(i, isler.length); const [w, h, oran] = BOYLAR[boy], kutu = document.createElement('div'), tuval = document.createElement('canvas');
    kutu.style.cssText = `position:fixed;left:0;top:0;width:${w}px;height:${h}px;opacity:.01;pointer-events:none;z-index:-1`; tuval.style.cssText = 'display:block;width:100%;height:100%'; kutu.append(tuval); document.body.append(kutu);
    let s; try {
      s = await createStage(tuval, { veri, motion: hal === 'kapali', small: w < 760, oran }); s.open(); for (let k = 0; k < 4; k++) await kare();
      if (hal === 'acik') { await new Promise((r) => setTimeout(r, 300)); s.setMotion(false); } // duran sahne yalnız istenince çizilir
      sonuc[`${boy}-${hal}`] = await new Promise((r, x) => requestAnimationFrame(() => tuval.toBlob((b) => b ? r(b) : x(new Error('kare alınamadı')), 'image/webp', .82)));
    } finally { s?.destroy(); kutu.remove(); }
  }
  return sonuc;
}
