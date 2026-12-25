// Kitapçı rafı: setlerin kitapları sırtları görünerek durur; sete gelince raftan çekilip kapaklarını gösterir. Yerler sayfadaki listeden gelir, tıklama ve klavye tarayıcınındır.
import * as THREE from 'three';
import { cizici, erken, hazirla } from './cizim.js';
import gsap from 'gsap';
import { $, $$ } from './ortak.js';
import { PI, TUT, isiklar, kadraj, kitaplik, lerp, yumusak } from './takim-parca.js';

const P = 100;
export async function createVitrin(kok) {
  const tuval = $('canvas', kok), linkler = $$('.vset', kok), kucuk = innerWidth < 760, dokunma = matchMedia('(hover:none)').matches;
  const renderer = cizici({ canvas: tuval, antialias: true, alpha: true, powerPreference: 'high-performance' }); renderer.shadowMap.enabled = true; renderer.shadowMap.type = THREE.PCFShadowMap; renderer.shadowMap.autoUpdate = false;
  const scene = new THREE.Scene(), camera = new THREE.PerspectiveCamera(), gun = isiklar(scene, kucuk), K = await kitaplik(renderer), raflar = new THREE.Group(); scene.add(raflar);
  const duvar = new THREE.Mesh(new THREE.PlaneGeometry(1, 1), new THREE.ShadowMaterial({ color: '#6B3F12', opacity: .15 })); duvar.receiveShadow = true; scene.add(duvar); const rafM = K.ahsapMat(3, .5), onM = K.ahsapMat(3, .12, '#E9C795');
  let W = 1, H = 1, CH = 1, off = 0, kalite = 1, kirli = 3, derin = 2.6; const boya = () => { kirli = 3; };

  /* ---- setler: boy 1 iken kurulur, yerleşimde ölçeklenir ---- */
  const setler = await Promise.all(linkler.map(async (a, i) => {
    const v = JSON.parse(a.dataset.set), s = { a, v, i, u: 0, kitaplar: [], parca: [], on: null }; const boy = Math.max(...v.kitaplar.map((k) => k.boyMm || 0)), hepsi = v.kitaplar.every((k) => k.boyMm);
    s.kitaplar = await Promise.all(v.kitaplar.slice(0, 12).map(async (k) => { const b = await K.kitap(k, hepsi ? Math.max(.6, k.boyMm / boy) : 1); scene.add(b.g); return { ...b, u: 0 }; })); s.H = Math.max(...s.kitaplar.map((b) => b.h)); s.en = Math.max(...s.kitaplar.map((b) => b.w)); const kal = (l) => l.reduce((t, b) => t + b.T + .012, 0);
    if (v.kutulu) { s.ic = kal(s.kitaplar); s.kutu = K.kutu(v, s.ic, s.H + .02, s.en - .05); s.aci = -.5; scene.add(s.kutu); }
    else { if (v.resim) { const im = await K.resim(v.resim); if (im) { const o = im.width / im.height, h = Math.min(.92, 1.25 / o), g = new THREE.Group(); g.add(K.blok(h * o + .06, h + .06, .03, K.mat({ color: '#FFFDF8' }), 0, h / 2 + .03, 0)); const r = new THREE.Mesh(new THREE.PlaneGeometry(h * o, h), new THREE.MeshBasicMaterial({ map: K.doku(im) })); r.position.set(0, h / 2 + .03, .017); g.add(r); scene.add(g); s.on = g; s.onEn = h * o + .06; } } const blokta = s.on ? s.kitaplar : s.kitaplar.slice(1); s.ic = kal(blokta); if (!s.on) s.onEn = s.kitaplar[0].w; if (blokta.length) { s.tut = [K.tutacak(1), K.tutacak(1)]; s.tut[0].scale.x = -1; scene.add(...s.tut); } }
    return s;
  }));

  /* ---- yerleşim ---- */
  function boyut() {
    const r = kok.getBoundingClientRect(); if (!r.width) return; W = r.width; H = r.height; CH = Math.min(H, Math.round(innerHeight * 1.5)); renderer.setPixelRatio(Math.min(devicePixelRatio || 1, 1.75, Math.sqrt(4.2e6 / (W * CH))) * kalite); renderer.setSize(W, CH, false); tuval.style.height = `${CH}px`;
    const satir = new Map(); derin = 0;
    for (const s of setler) {
      const c = $('.vsahne', s.a).getBoundingClientRect(), blok = s.kitaplar.length - (s.kutu || s.on ? 0 : 1); s.x = (c.left - r.left + c.width / 2) / P; s.y = -(c.bottom - r.top) / P; s.w = c.width / P; const ust = c.height / P;
      const en = s.kutu ? s.ic * .9 + s.en * .52 : s.onEn + (blok ? .1 + s.ic + TUT * 2 : 0); s.k = Math.min(ust * .93 / s.H, s.w * .96 / en); s.sol = -en * s.k / 2; derin = Math.max(derin, s.en * s.k);
      const n = s.kitaplar.length; s.ack = Math.max(Math.min(1, s.w * .98 / (s.en * s.k * (1 + (n - 1) * .92))), .44); const kw = s.en * s.k * s.ack; s.ara = n > 1 ? Math.min(kw * 1.05, (s.w * .98 - kw) / (n - 1)) : 0; satir.set(Math.round(s.y * 10), s.y);
    }
    derin = derin + .25; raflar.clear(); for (const y of satir.values()) { raflar.add(K.blok(W / P + 6, .2, derin + .45, [rafM, rafM, rafM, rafM, onM, rafM], W / P / 2, y - .1, (.45 - derin) / 2)); }
    duvar.scale.set(W / P + 14, H / P + 14, 1); duvar.position.set(W / P / 2, -H / P / 2, -derin); yerles(true);
  }
  function yerles(zorla) {
    const r = kok.getBoundingClientRect(), orta = innerHeight / 2 - r.top; if (zorla || (orta - innerHeight / 2 < off && off > 0) || (orta + innerHeight / 2 > off + CH && off + CH < H)) { off = Math.round(Math.max(0, Math.min(H - CH, orta - CH / 2))); tuval.style.transform = `translateY(${off}px)`; gun.alan(W / P / 2, -(off + CH / 2) / P, W / P, CH / P); }
    kadraj(camera, { sol: 0, sag: W / P, ust: -off / P, alt: -(off + CH) / P }, W / P / 2, -Math.max(0, Math.min(H, orta)) / P); boya();
  }

  /* ---- duruşlar: rafta (sırt önde) ile elde (kapak önde) arası ---- */
  const y0 = new THREE.Vector3();
  function dur() {
    for (const s of setler) {
      const { k } = s, n = s.kitaplar.length, c = Math.cos(s.aci || 0), z_ = Math.sin(s.aci || 0), on = .12; let x = s.kutu ? -s.ic / 2 : s.onEn + .1 + TUT; const acik = Math.max(...s.kitaplar.map((b) => b.u));
      if (s.kutu) { s.kutu.position.set(s.x - s.en * .2 * k, s.y, on - .3); s.kutu.scale.setScalar(k); s.kutu.rotation.y = s.aci; }
      if (s.tut) { const e = yumusak(acik); s.tut.forEach((t, i) => { t.scale.set((i ? 1 : -1) * k, k, k); t.position.set(s.x + s.sol + (i ? x + s.ic + .012 : x - .012) * k, s.y, on - .1 * k - e * .5); }); }
      if (s.on) { const e = yumusak(acik); s.on.scale.setScalar(k); s.on.position.set(s.x + s.sol + s.onEn / 2 * k, s.y, on - .15 - e * (derin - .35)); s.on.rotation.set(-.07, .12 * (1 - e), 0); }
      s.kitaplar.forEach((b, i) => {
        const yuz = !s.kutu && !s.on && i === 0, u = b.u, cek = yumusak(u / .5), don = yumusak((u - .25) / .75), olc = k * lerp(1, s.ack, don); let rx, rz, ra;
        if (yuz) { rx = s.x + s.sol + s.onEn / 2 * k; rz = on - .1 - b.T * k; ra = .2; } else if (s.kutu) { const lx = x + b.T / 2, lz = -b.w / 2 + .05; rx = s.kutu.position.x + (lx * c + lz * z_) * k; rz = s.kutu.position.z + (-lx * z_ + lz * c) * k; ra = PI / 2 + s.aci; x += b.T + .012; } else { rx = s.x + s.sol + (x + b.T / 2) * k; rz = on - b.w / 2 * k; ra = PI / 2; x += b.T + .012; }
        const ileri = (yuz ? .3 : b.w * k * .95), hx = s.x + (i - (n - 1) / 2) * s.ara, hz = .22 + b.T * olc / 2 + i * .012 + (s.ara < b.w * olc ? i * b.T * olc * .55 : 0), kutuYon = s.kutu ? s.aci : 0;
        b.g.position.set(lerp(rx + Math.sin(kutuYon) * ileri * cek, hx, don), s.y + (s.kutu ? .05 * k * (1 - don) : 0) + b.h * olc / 2 + Math.sin(u * PI) * .12, lerp(rz + Math.cos(kutuYon) * ileri * cek, hz, don)); b.g.scale.setScalar(olc); b.g.rotation.set(yuz ? -.05 * (1 - don) : 0, lerp(ra, .12, don), 0);
      });
    }
  }
  const git = (s, v) => { if (s.hedef === v) return; s.hedef = v; s.a.classList.toggle('acik', !!v); s.kitaplar.forEach((b, i) => gsap.to(b, { u: v, duration: v ? .95 : .75, delay: (v ? i : s.kitaplar.length - 1 - i) * .085, ease: 'power1.inOut', overwrite: true, onUpdate: boya })); };

  /* ---- kim açık: fare ya da klavye önce; kimse yoksa görünen setler sırayla kendini gösterir, telefonda ekranın ortasındaki açılır ---- */
  let elde = null, sira = -1, bekle = 0; const sec = (s) => { for (const o of setler) git(o, o === s ? 1 : 0); };
  for (const s of setler) { s.a.addEventListener('pointerenter', (e) => { if (e.pointerType !== 'mouse') return; elde = s; sec(s); }); s.a.addEventListener('focus', () => { elde = s; sec(s); }); for (const o of ['pointerleave', 'blur']) s.a.addEventListener(o, () => { if (elde === s) { elde = null; bekle = 5; git(s, 0); } }); }
  function kendi(dt) {
    if (elde) return; bekle -= dt; const gor = setler.filter((s) => { const r = $('.vsahne', s.a).getBoundingClientRect(); s.orta = Math.abs(r.top + r.height / 2 - innerHeight / 2); return r.top > 40 && r.bottom < innerHeight + 40; }); if (bekle > 0 && !dokunma) return;
    if (dokunma) { if (bekle > 0) return; bekle = .3; sec(gor.sort((a, b) => a.orta - b.orta)[0]); return; } if (!gor.length) { bekle = 1; return; }
    if (setler.some((s) => s.hedef)) { sec(null); bekle = 3.2; } else { sira = (sira + 1) % gor.length; sec(gor[sira]); bekle = 4.4; }
  }

  let raf = 0, son = 0, kare = 0, fps = [], acik = false, gorunur = false;
  function adimla(now) {
    raf = requestAnimationFrame(adimla); if (erken(now, son)) return; const gecen = son ? now - son : 16; son = now; kendi(Math.min(.1, gecen / 1000)); if (kirli <= 0) { fps.length = 0; return; } kirli--; kare++;
    fps.push(gecen); if (fps.length > 60) { const m = [...fps].sort((a, b) => a - b)[30]; fps.length = 0; if (m > 26 && kalite > .7) { kalite -= .15; boyut(); } }
    dur(); renderer.shadowMap.needsUpdate = true; renderer.render(scene, camera);
  }
  const isle = () => { const calis = acik && gorunur && !document.hidden; if (calis && !raf) { son = 0; bekle = 1.4; yerles(true); raf = requestAnimationFrame(adimla); } else if (!calis && raf) { cancelAnimationFrame(raf); raf = 0; } };
  boyut(); dur(); await hazirla(renderer, scene, camera); renderer.shadowMap.needsUpdate = true; renderer.render(scene, camera);
  new IntersectionObserver((e) => { gorunur = e.at(-1).isIntersecting; isle(); }).observe(kok); document.addEventListener('visibilitychange', isle); new ResizeObserver(boyut).observe(kok); addEventListener('scroll', () => raf && yerles(), { passive: true }); document.fonts.ready.then(boyut);
  return { ac(on) { acik = on; if (!on) { gsap.killTweensOf(setler.flatMap((s) => s.kitaplar)); for (const s of setler) { s.hedef = 0; s.a.classList.remove('acik'); s.kitaplar.forEach((b) => { b.u = 0; }); } } isle(); }, sec: (i) => { elde = setler[i] ?? null; bekle = 1e9; sec(elde); }, durum: () => ({ acik: setler.map((s) => s.hedef || 0), kalite, ucgen: renderer.info.render.triangles, cizim: renderer.info.render.calls, kare, off, CH, H }) };
}
