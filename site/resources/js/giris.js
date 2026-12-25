// Panel girişindeki yaşayan kitaplar. Şifrenin kendisi hiç okunmaz: yalnız hangi kutuda olunduğuna ve şifrenin açık yazılıp yazılmadığına bakılır.
import { $, motionOn } from './ortak.js';

const kok = $('[data-giris]');
if (kok) {
  const soz = $('.girissoz', kok), gizli = (e) => e instanceof HTMLInputElement && (/password/i.test(e.id) || e.type === 'password' || e.autocomplete === 'one-time-code'), alan = $('.fi-simple-main');
  const soyle = (k) => { if (soz.textContent !== soz.dataset[k]) soz.textContent = soz.dataset[k]; };
  let sahne = null, durum = 'bekle', gecici = 0;

  const bak = () => {
    if (gecici) return; const acik = [...alan.querySelectorAll('input[id*="assword"]')].some((e) => e.type === 'text');
    durum = acik ? 'arka' : gizli(document.activeElement) ? 'kapa' : 'bekle'; sahne?.durum(durum); soyle(durum);
  };
  /** Kısa süren tepki; sonra o anki hâle dönülür */
  const tepki = (ad, ms) => { clearTimeout(gecici); sahne?.durum(ad); soyle(ad); gecici = setTimeout(() => { gecici = 0; bak(); }, ms); };

  addEventListener('focusin', bak); addEventListener('focusout', () => setTimeout(bak));
  new MutationObserver(bak).observe(alan, { subtree: true, attributes: true, attributeFilter: ['type'] });
  // Sunucunun cevabı: hata varsa başlar sallanır; giriş doğruysa panele yönlendirir, sayfa açılana kadar kitaplar sevinir
  const izle = () => window.Livewire.hook('commit', ({ succeed }) => succeed(({ snapshot, effects }) => {
    if (effects?.redirect) tepki('dogru', 20000); else if (Object.keys((typeof snapshot === 'string' ? JSON.parse(snapshot) : snapshot)?.memo?.errors ?? {}).length) tepki('yanlis', 1900);
  }));
  if (window.Livewire) izle(); else document.addEventListener('livewire:init', izle, { once: true });

  // Bakış: fare nereye giderse oraya; e-posta yazarken yazının ucuna
  addEventListener('pointermove', (e) => { if (e.pointerType === 'mouse') sahne?.bak(e.clientX, e.clientY); }, { passive: true });
  const yazi = (e) => { const g = e.target; if (!(g instanceof HTMLInputElement) || gizli(g) || g.type === 'checkbox') return; const r = g.getBoundingClientRect(); sahne?.bak(r.left + Math.min(1, g.value.length / 30) * r.width, r.top + r.height / 2); };
  addEventListener('input', yazi); addEventListener('focusin', yazi);

  const kur = async () => {
    if (!motionOn() || sahne || !kok.offsetHeight) return;
    try { const { createKitaplar } = await import('./yasayan.js'); sahne = await createKitaplar($('.girisraf', kok)); kok.sahne = sahne; bak(); kok.classList.add('canli'); if (alan.contains(document.activeElement)) yazi({ target: document.activeElement }); } catch (h) { console.warn(h); kok.classList.remove('canli'); }
  };
  // Önce form hazır olsun; 3D sonra
  if (document.readyState === 'complete') kur(); else addEventListener('load', kur, { once: true });
  addEventListener('resize', kur);
}
