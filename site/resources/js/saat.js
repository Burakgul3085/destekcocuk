// "Şu an açığız" ışığı: sayfa hazır kopyadan geldiği için hesap burada, İstanbul saatine göre yapılır
import { $, $$ } from './ortak.js';

const dil = document.documentElement.lang, iki = (n) => String(n).padStart(2, '0');
for (const k of $$('[data-saat]')) {
  const { gunler, kapali } = JSON.parse(k.dataset.saat), v = k.dataset, saat = (s) => (dil === 'en' ? s : s.replace(':', '.'));
  const hesapla = () => {
    const p = Object.fromEntries(new Intl.DateTimeFormat('en-GB', { timeZone: 'Europe/Istanbul', year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).formatToParts(new Date()).map((x) => [x.type, x.value]));
    const simdi = `${p.hour}:${p.minute}`, tatil = (g) => kapali.find(([a, b]) => g >= a && g <= b); let acik = false, alt = '', ad = '';
    for (let i = 0; i < 90; i++) {
      const d = new Date(Date.UTC(+p.year, +p.month - 1, +p.day + i)), g = `${d.getUTCFullYear()}-${iki(d.getUTCMonth() + 1)}-${iki(d.getUTCDate())}`, bos = tatil(g), s = gunler[d.getUTCDay() || 7];
      if (!i && bos) ad = bos[2]; if (bos || !s || (!i && simdi >= s[1])) continue;
      if (!i && simdi >= s[0]) { acik = true; alt = v.kapanis.replace(':saat', saat(s[1])); break; }
      const gun = i < 2 ? [v.bugun, v.yarin][i] : new Intl.DateTimeFormat(dil, { timeZone: 'UTC', weekday: 'long', ...(i > 6 && { day: 'numeric', month: 'long' }) }).format(d);
      alt = v.acilis.replace(':gun', gun).replace(':saat', saat(s[0])); break;
    }
    $('span', k).textContent = (acik ? v.acik : v.kapali) + (ad ? ` (${ad})` : ''); $('i', k).textContent = alt; k.classList.toggle('acik', acik); k.hidden = false;
  };
  hesapla(); setInterval(hesapla, 30000); document.addEventListener('visibilitychange', () => document.hidden || hesapla()); addEventListener('pageshow', hesapla);
}
