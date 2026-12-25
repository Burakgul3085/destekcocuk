// Her sayfanın kullandığı küçük yardımcılar
export const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
const KEY = 'hareket', reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
export const motionOn = () => { let v = null; try { v = localStorage.getItem(KEY); } catch { /* özel pencere */ } return v === null ? !reduced : v === '1'; };
export const setMotion = (on) => { try { localStorage.setItem(KEY, on ? '1' : '0'); } catch { /* özel pencere */ } document.documentElement.classList.toggle('hareketsiz', !on); dispatchEvent(new CustomEvent('hareket', { detail: on })); };
// 3D olanağı: sayfa açılırken deneme çizimi yapılmaz (ağırdır). Cihaz açamazsa cizim.js bildirir, sayfalar resimli hallerine döner
let uc = 'WebGL2RenderingContext' in window; export const uc3 = () => uc, ucYok = () => { uc = false; };
// Sahneler teker teker kurulur, ekrana en yakın olan önce; birkaçı aynı anda kurulursa kaydırma takılır
const sira = []; let kuruyor = false;
const uzak = (e) => { const r = e.getBoundingClientRect(); return Math.max(0, r.top - innerHeight, -r.bottom); };
// Kaydırma sürerken yeni sahne kurulmaz; görünmek üzere olan beklemez
let kaydi = -1e4; addEventListener('scroll', () => { kaydi = performance.now(); }, { passive: true });
const dursun = async (kok) => { for (let i = 0; i < 6 && performance.now() - kaydi < 160 && uzak(kok) > innerHeight; i++) await new Promise((r) => setTimeout(r, 60)); };
async function kurucu() {
  if (kuruyor) return; kuruyor = true;
  while (sira.length) {
    await dursun(sira[0].kok); const s = sira.map((x) => [uzak(x.kok), x]).sort((a, b) => a[0] - b[0])[0][1]; sira.splice(sira.indexOf(s), 1);
    const is = Promise.resolve().then(s.yap); is.then(s.ok, s.hata);
    await Promise.race([is.catch(() => {}), new Promise((r) => setTimeout(r, 9000))]); // takılan bir sahne ötekileri bekletmesin
    await new Promise((r) => (window.requestIdleCallback ?? setTimeout)(r, { timeout: 60 }));
  }
  kuruyor = false;
}
export const sirayla = (kok, yap) => new Promise((ok, hata) => { sira.push({ kok, yap, ok, hata }); kurucu(); });
export const json = (id) => JSON.parse($(`#${id}`)?.textContent || '{}');
// Aramada büyük küçük harf ve Türkçe harf farkı gözetilmez
export const duz = (s) => s.toLocaleLowerCase('tr').normalize('NFD').replace(/\p{M}/gu, '').replaceAll('ı', 'i');
