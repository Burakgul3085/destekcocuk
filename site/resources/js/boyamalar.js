// Resimlerin duvarı: kime göre süzgeci ve bu cihazda yarım kalanlar
import { $, $$ } from './ortak.js';
import { ozetler } from './boya-kayit.js';

const kartlar = $$('.basili>li');
$$('.bsuz button').forEach((b) => b.addEventListener('click', () => { $$('.bsuz button').forEach((x) => x.setAttribute('aria-pressed', String(x === b))); for (const k of kartlar) k.hidden = !!b.dataset.seviye && k.dataset.seviye !== b.dataset.seviye; }));

async function yarimlar() {
  let l = []; try { l = await ozetler(); } catch { return; } // özel pencerede depo kapalı olabilir
  const eski = new Map(l.map((o) => [String(o.no), o]));
  for (const k of kartlar) {
    const o = eski.get(k.dataset.no), var_ = !!o && o.surum === k.dataset.surum && !!o.kucuk; k.classList.toggle('yarim', var_); $('.bdevam', k).hidden = !var_; $('.bbenim', k)?.remove();
    if (var_) $('.bkagit', k).append(Object.assign(new Image(), { className: 'bbenim', src: o.kucuk, alt: '' }));
  }
  const ul = $('.basili'), ilk = kartlar.filter((k) => k.classList.contains('yarim')).sort((a, b) => eski.get(b.dataset.no).zaman - eski.get(a.dataset.no).zaman); ul?.prepend(...ilk);
}
yarimlar(); addEventListener('pageshow', (e) => { if (e.persisted) yarimlar(); });
