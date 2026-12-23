// Büyüteç: açık kitabın üstünde gezen ayrı bir parça. Kitabın hareketlerine karışmaz; kitap kıpırdarken kaybolur, durunca döner.
// Farede imleci izler ve tıklamayı alttaki kitaba bırakır; dokunmada tutulup gezdirilir, dışına dokununca sayfa yine çevrilir.
const YAKIN = 2.5, OKUNUR = 1000; // en az büyütme ve sayfa boyunun camdaki en az pikseli: küçük ekranda yazı yine okunsun

export function mercek({ masa, kitap, sayfa }) {
  const tuval = masa.querySelector('canvas'), cam = document.createElement('canvas'), kok = Object.assign(document.createElement('div'), { className: 'mercek' }), sap = document.createElement('i'), x = cam.getContext('2d');
  kok.setAttribute('aria-hidden', 'true'); kok.append(sap, cam);
  const resimler = new Map(); let acik = false, fare = matchMedia('(hover:hover) and (pointer:fine)').matches, yer = null, icinde = true, tut = null, eski = '', kare = 0;

  // Camda her zaman sayfanın büyük hâli durur; inene kadar kitaptaki resim kullanılır
  const resim = (i) => {
    const url = i >= 0 ? sayfa(i) : null; if (!url) return i >= 0 ? kitap().yuz(i) : null;
    let r = resimler.get(url); if (!r) { r = new Image(); r.src = url; resimler.set(url, r); if (resimler.size > 6) resimler.delete(resimler.keys().next().value); }
    return r.complete && r.naturalWidth ? r : kitap().yuz(i);
  };
  const boyut = () => { const c = kok.clientWidth, o = Math.min(devicePixelRatio || 1, 3); if (cam.width !== Math.round(c * o)) cam.width = cam.height = Math.round(c * o); return { c, o }; };

  function ciz(n) {
    const { c, o } = boyut(), { k, w, d } = kitap().olcu(), oran = w / d, H = Math.max(k * d * YAKIN, OKUNUR), G = H * oran, sx = c / 2 - n.x * G, sy = c / 2 - n.y * H, s = kitap().state.page;
    x.setTransform(o, 0, 0, o, 0, 0); x.imageSmoothingQuality = 'high'; x.fillStyle = getComputedStyle(masa).getPropertyValue('--t1').trim() || '#eef3f4'; x.fillRect(0, 0, c, c);
    [[2 * s - 1, sx - G], [2 * s, sx]].forEach(([i, sol]) => {
      const r = resim(i); if (!r) return; const rw = r.naturalWidth || r.width, rh = r.naturalHeight || r.height, dar = rw / rh > oran, kw = dar ? rh * oran : rw, kh = dar ? rh : rw / oran;
      x.drawImage(r, (rw - kw) / 2, (rh - kh) / 2, kw, kh, sol, sy, G, H);
    });
    if (s) { const g = x.createLinearGradient(sx - G * .05, 0, sx + G * .05, 0); g.addColorStop(0, '#0000'); g.addColorStop(.5, '#0003'); g.addColorStop(1, '#0000'); x.fillStyle = g; x.fillRect(sx - G * .05, Math.max(0, sy), G * .1, Math.min(c, sy + H) - Math.max(0, sy)); }
  }

  const goreli = (e) => { const r = masa.getBoundingClientRect(); return { x: e.clientX - r.left, y: e.clientY - r.top }; };
  const nokta = (p) => { const r = masa.getBoundingClientRect(); return kitap().nokta(p.x + r.left, p.y + r.top); };
  const ekran = (a, b) => { const r = masa.getBoundingClientRect(), p = kitap().ekran(a, b); return { x: p.x - r.left, y: p.y - r.top }; };
  const sikistir = (p) => { const a = ekran(-1, 0), b = ekran(1, 1); return { x: Math.min(b.x, Math.max(a.x, p.x)), y: Math.min(b.y, Math.max(a.y, p.y)) }; };
  // Sap boş kalan yana bakar: aşağıda düğmelerin üstüne binecekse yukarı döner
  const sapYon = () => { const as = yer.y + kok.clientWidth * .5 + 74 > masa.clientHeight, sag = yer.x > masa.clientWidth / 2; kok.style.setProperty('--yon', `${as ? (sag ? 205 : 155) : (sag ? 25 : -25)}deg`); };

  function dongu() {
    if (!acik) return; kare = requestAnimationFrame(dongu); const v = kitap(); if (!v?.sakin) { kok.classList.remove('var'); masa.classList.remove('bakiyor'); eski = ''; return; }
    if (!yer) { yer = ekran(.5, .4); sapYon(); } else if (!fare && !tut) yer = sikistir(yer);
    const n = nokta(yer), ustunde = Math.abs(n.x) < 1.03 && n.y > -.03 && n.y < 1.03, gor = ustunde && (icinde || !fare);
    kok.classList.toggle('var', gor); masa.classList.toggle('bakiyor', gor && fare); if (!gor) return;
    kok.style.translate = `${yer.x}px ${yer.y}px`; const s = v.state.page, simdi = [yer.x, yer.y, s, kok.clientWidth, v.olcu().k, resim(2 * s - 1)?.src, resim(2 * s)?.src].join('|');
    if (simdi !== eski) { eski = simdi; ciz(n); }
  }

  const dokunma = (e) => { const f = e.pointerType === 'mouse'; if (f !== fare) { fare = f; icinde = true; kok.classList.toggle('elde', !fare); if (!fare && yer) sapYon(); } };
  masa.addEventListener('pointermove', (e) => { if (!acik || tut) return; if (e.pointerType !== 'mouse') return; dokunma(e); icinde = true; yer = goreli(e); });
  masa.addEventListener('pointerleave', (e) => { if (e.pointerType === 'mouse' && !tut) icinde = false; });
  tuval.addEventListener('pointerdown', (e) => { if (acik) dokunma(e); });
  kok.addEventListener('pointerdown', (e) => { if (e.button) return; e.preventDefault(); kok.setPointerCapture(e.pointerId); const p = goreli(e); tut = { x: yer.x - p.x, y: yer.y - p.y }; kok.classList.add('tutuldu'); });
  kok.addEventListener('pointermove', (e) => { if (!tut) return; const p = goreli(e); yer = sikistir({ x: p.x + tut.x, y: p.y + tut.y }); });
  const birak = () => { if (!tut) return; tut = null; kok.classList.remove('tutuldu'); sapYon(); }; kok.addEventListener('pointerup', birak); kok.addEventListener('pointercancel', birak);

  return {
    get acik() { return acik; },
    ac(on) {
      if (on === acik) return; acik = on; cancelAnimationFrame(kare); masa.classList.remove('bakiyor');
      if (on) { yer = null; tut = null; icinde = true; eski = ''; kok.classList.toggle('elde', !fare); masa.append(kok); dongu(); } else { kok.remove(); kok.classList.remove('var', 'tutuldu'); resimler.clear(); }
    },
    /** Klavye: Shift ve oklarla gezer */
    kaydir(dx, dy) { if (!yer) return; yer = sikistir({ x: yer.x + dx, y: yer.y + dy }); icinde = true; if (!fare) sapYon(); },
  };
}
