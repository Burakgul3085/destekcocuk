// Seriler: büyük açık kitap. Yazılar sayfadaki HTML'dir; burada kitabın kendisi, çevrilen yaprak ve sağ sayfadan kalkan 3D kitaplar çizilir.
// Dar ekranda kitap tek sayfa görünür, sırt sayfanın sol kenarındadır.
import * as THREE from 'three';
import { cizici, erken, hazirla } from './cizim.js';
import gsap from 'gsap';
import { $, $$ } from './ortak.js';
import { dongu } from './kurulu.js';
import { PI, UZAK, clamp, isiklar, kadraj, kitaplik, lerp, yumusak } from './takim-parca.js';

const P = 100, KIVRIM = 40, EGIM = .42; // EGIM: çevrilen yaprağın izleyene doğru kalkışı kısaltılır, ekrandan taşmaz
const profil = (s) => -.17 * Math.exp(-s * 12) + .05 * Math.exp(-(((s - .2) / .15) ** 2)); // sırta doğru kıvrılan sayfa

export async function createDefter(kok) {
  const tuval = $('canvas', kok), yapraklar = $$('.defteryaprak', kok), veri = yapraklar.map((y) => JSON.parse(y.dataset.seri)), kucuk = innerWidth < 760;
  const renderer = cizici({ canvas: tuval, antialias: true, alpha: true, powerPreference: 'high-performance' }); renderer.shadowMap.enabled = true; renderer.shadowMap.type = THREE.PCFShadowMap; renderer.shadowMap.autoUpdate = false;
  const scene = new THREE.Scene(), camera = new THREE.PerspectiveCamera(), gun = isiklar(scene, kucuk), K = await kitaplik(renderer), govde = new THREE.Group(); scene.add(govde);
  const masa = new THREE.Mesh(new THREE.PlaneGeometry(1, 1), new THREE.ShadowMaterial({ color: '#5A3A18', opacity: .2 })); masa.position.z = -.75; masa.receiveShadow = true; scene.add(masa);
  let secili = Math.max(0, yapraklar.findIndex((y) => y.classList.contains('secili'))), W = 1, H = 1, PW = 6, PH = 5, sx = 0, yu = 0, tek = false, oran = 0, kadr = null; const goz = { x: 0, y: 0 }, v3 = (x, y, z) => new THREE.Vector3(x, y, z);

  /* ---- sayfa kâğıtları ---- */
  const karis = (a, b, k) => `#${new THREE.Color(a).lerp(new THREE.Color(b), k).getHexString()}`;
  function kagitYap(ton, sag) {
    return K.ciz(1024, 1024 / oran, (x, w, h) => {
      x.fillStyle = sag ? karis(ton[0], '#FFFDF6', .25) : karis('#FFFDF6', ton[0], .22); x.fillRect(0, 0, w, h);
      // Sağ sayfada üst üste kesilmiş kâğıt tepeler
      if (sag) [[.5, karis(ton[0], ton[1], .45), 1.1, .2], [.66, karis(ton[0], ton[1], .85), 1.6, 2.4], [.84, karis(ton[1], ton[2], .3), 1.3, 4.4]].forEach(([y, r, f, a]) => { x.save(); x.shadowColor = '#0c173340'; x.shadowBlur = 22; x.shadowOffsetY = -5; x.fillStyle = r; x.beginPath(); x.moveTo(-30, h + 40); for (let q = -30; q <= w + 30; q += 16) x.lineTo(q, h * y + Math.sin(q / w * PI * 2 * f + a) * h * .045); x.lineTo(w + 30, h + 40); x.fill(); x.restore(); });
      if (K.kagit) { x.globalCompositeOperation = 'multiply'; x.globalAlpha = .4; x.drawImage(K.kagit.image, 0, 0, w, h); }
      x.globalAlpha = 1; const g = x.createLinearGradient(sag ? 0 : w, 0, sag ? w * .16 : w * .84, 0); g.addColorStop(0, '#3a2a1a66'); g.addColorStop(.25, '#3a2a1a26'); g.addColorStop(1, '#3a2a1a00'); x.fillStyle = g; x.fillRect(0, 0, w, h);
    });
  }
  const kagitlar = veri.map(() => null), kagit = (i) => (kagitlar[i] ??= { sol: kagitYap(veri[i].ton, false), sag: kagitYap(veri[i].ton, true) });

  /* ---- kıvrılan yüzey: s sırttan dışa 0-1, aci 0 sağda yatık, PI solda yatık ---- */
  function yuzey(ters) {
    const g = new THREE.BufferGeometry(), n = KIVRIM + 1, uv = [], ix = []; for (let i = 0; i < n; i++) { const s = i / KIVRIM, u = ters ? 1 - s : s; uv.push(u, 1, u, 0); if (i < KIVRIM) { const a = i * 2; ters ? ix.push(a, a + 2, a + 1, a + 1, a + 2, a + 3) : ix.push(a, a + 1, a + 2, a + 1, a + 3, a + 2); } }
    g.setAttribute('position', new THREE.BufferAttribute(new Float32Array(n * 6), 3)); g.setAttribute('normal', new THREE.BufferAttribute(new Float32Array(n * 6), 3)); g.setAttribute('uv', new THREE.Float32BufferAttribute(uv, 2)); g.setIndex(ix); const m = new THREE.Mesh(g, K.mat({ color: '#fff' })); m.frustumCulled = false; m.receiveShadow = true; m.ters = ters; return m;
  }
  function kivir(m, aci, yon = 0, z0 = 0) {
    const { position: p, normal: nr } = m.geometry.attributes, ds = PW / KIVRIM, dusuk = Math.abs(Math.cos(aci)) ** 3; let x = 0, z = 0, eskiX = 0, eskiZ = 0;
    for (let i = 0; i <= KIVRIM; i++) {
      const s = i / KIVRIM, a = clamp(aci - yon * Math.sin(aci) * .95 * (s - .3), 0, PI); if (i) { x += Math.cos(a) * ds; z += Math.sin(a) * ds * EGIM; }
      const zz = z + z0 + profil(s) * dusuk, dx = i ? x - eskiX : Math.cos(a), dz = i ? zz - eskiZ : Math.sin(a) * EGIM, b = Math.hypot(dx, dz) || 1, t = m.ters ? -1 : 1; eskiX = x; eskiZ = zz;
      for (const [k, y] of [[0, yu], [1, yu - PH]]) { p.setXYZ(i * 2 + k, sx + x, y, zz); nr.setXYZ(i * 2 + k, -dz / b * t, 0, dx / b * t); }
    }
    p.needsUpdate = nr.needsUpdate = true;
  }
  const sagS = yuzey(false), solS = yuzey(true), onY = yuzey(false), arkaY = yuzey(true); scene.add(sagS, solS, onY, arkaY); onY.castShadow = true; arkaY.castShadow = false; onY.material.shadowSide = THREE.DoubleSide; onY.visible = arkaY.visible = false;
  const kapakM = K.mat({ color: veri[secili].ton[4], map: K.kagit }), kenarM = [K.mat({ color: '#FFFCF3' }), K.mat({ color: '#E2D8C2' })], yig = [];
  const giydir = (m, t) => { m.material.map = t; m.material.needsUpdate = true; };

  /* ---- sağ sayfadan kalkan kitaplar ---- */
  const takimlar = veri.map(() => null);
  const takim = (i) => (takimlar[i] ??= (async () => {
    const g = new THREE.Group(); g.visible = false; scene.add(g); const linkler = $$('.deftersira a', yapraklar[i]), rafM = K.mat({ color: veri[i].ton[1], map: K.kagit });
    const kitaplar = await Promise.all(veri[i].kitaplar.map(async (v, n) => { const b = await K.kitap(v, 1), t = new THREE.Group(); b.g.position.y = .5; t.add(b.g); g.add(t); return { ...b, t, a: linkler[n], li: linkler[n].parentElement, u: 0, ust: 0 }; }));
    const T = { g, kitaplar, raflar: [], rafM, u: 0 }; for (const b of kitaplar) for (const [o, d] of [['pointerenter', 1], ['focus', 1], ['pointerleave', 0], ['blur', 0]]) b.a.addEventListener(o, () => gsap.to(b, { ust: d, duration: .4, ease: 'power2.out', overwrite: 'auto', onUpdate: s.boya }));
    takimlar[i].hazir = T; yerles(i, T); return T;
  })());
  function yerles(i, T) {
    const r = tuval.getBoundingClientRect(), satir = new Map(), zk = .34;
    for (const b of T.kitaplar) {
      const q = b.a.getBoundingClientRect(), k = q.width / P / b.w, on = zk + b.T * k / 2, c = (UZAK - on) / UZAK, x = (q.left + q.width / 2 - r.left) / P, y = -(q.bottom - r.top) / P;
      b.k = k * c; b.yer = v3(kadr.x + (x - kadr.x) * c, kadr.y + (y - kadr.y) * c, zk); const a = Math.round(y * 5), s0 = satir.get(a) ?? { x0: 1e9, x1: -1e9, y: b.yer.y, l: [] }; s0.x0 = Math.min(s0.x0, b.yer.x - q.width / P / 2); s0.x1 = Math.max(s0.x1, b.yer.x + q.width / P / 2); s0.l.push(b); satir.set(a, s0);
    }
    for (const m of T.raflar) { T.g.remove(m); m.geometry.dispose(); } T.raflar = [...satir.values()].map((q) => { const m = K.blok(q.x1 - q.x0 + .34, .3, .72, T.rafM, 0, 0, .36), t = new THREE.Group(); t.position.set((q.x0 + q.x1) / 2, q.y - .15, 0); t.add(m); t.geometry = m.geometry; T.g.add(t); const alt = kadr.y + (q.y - .15 - kadr.y) * UZAK / (UZAK - .72); for (const b of q.l) b.li.style.setProperty('--ky', `${Math.round(-alt * P - (b.li.getBoundingClientRect().bottom - r.top))}px`); return t; });
  }

  /* ---- yerleşim ---- */
  function boyut() {
    const r = tuval.getBoundingClientRect(), k = kok.getBoundingClientRect(); if (!r.width || !k.width) return; W = r.width / P; H = r.height / P; tek = matchMedia('(max-width:860px)').matches;
    renderer.setPixelRatio(Math.min(devicePixelRatio || 1, 1.75, Math.sqrt(4.2e6 / (r.width * r.height))) * s.kalite); renderer.setSize(r.width, r.height, false);
    PW = k.width / P / (tek ? 1 : 2); PH = k.height / P; sx = (k.left - r.left) / P + (tek ? 0 : PW); yu = -(k.top - r.top) / P; kadr = { x: (k.left - r.left + k.width / 2) / P, y: yu - .25 }; masa.scale.set(W * 2, H * 2, 1); masa.position.set(W / 2, -H / 2, -.75); gun.alan(kadr.x, yu - PH / 2, W, PH);
    if (Math.abs(PW / PH - oran) > .06) { oran = PW / PH; kagitlar.forEach((q, i) => { q?.sol.dispose(); q?.sag.dispose(); kagitlar[i] = null; }); giydir(sagS, kagit(secili).sag); giydir(solS, kagit(secili).sol); }
    govde.traverse((m) => m.geometry?.dispose()); govde.clear(); yig.length = 0; const orta = yu - PH / 2;
    // Kapak sayfaların arkasında durur; her yandan aynı payla görünsün diye uzaklığına göre büyütülür
    const uz = (UZAK + .28) / UZAK, [k0, k1, k2, k3] = [sx - PW - .22, sx + PW + .22, yu + .17, yu - PH - .2].map((q, i) => { const g = i < 2 ? kadr.x : kadr.y; return g + (q - g) * uz; }); govde.add(K.blok(k1 - k0, k2 - k3, .16, kapakM, (k0 + k1) / 2, (k2 + k3) / 2, -.36));
    for (const yan of [-1, 1]) for (let j = 0; j < 7; j++) { const z = -.03 - j * .03, d = .028 * (j + 1) + PW * -z / UZAK, en = PW * .55 + d, b = K.blok(en, PH - .03, .028, kenarM[j % 2], sx + yan * (PW + d - en / 2), orta, z - .014); b.yan = yan; b.j = j; yig.push(b); govde.add(b); }
    kalinlik(); kivir(sagS, 0); kivir(solS, PI); takimlar.forEach((t, i) => t?.hazir && yerles(i, t.hazir)); s.boya();
  }
  // Sayfa çevrildikçe sağdaki yaprak destesi azalır, soldaki artar
  function kalinlik() { const o = veri.length > 1 ? secili / (veri.length - 1) : .5; for (const b of yig) b.visible = b.j < 3 + Math.round(4 * (b.yan < 0 ? o : 1 - o)); }

  function ciz() {
    for (const t of takimlar) { const T = t?.hazir; if (!T) continue; T.g.visible = T.u > .004; if (!T.g.visible) continue; T.raflar.forEach((m) => m.scale.set(1, 1, Math.max(.01, Math.min(1, T.u))));
      for (const b of T.kitaplar) { const u = b.u, e = yumusak(b.ust); b.t.visible = u > .01; b.t.position.set(b.yer.x, b.yer.y + e * .06, b.yer.z * Math.min(1, u) + e * .5); b.t.rotation.x = (1 - u) * 1.45; b.t.scale.setScalar(b.k * (1 + e * .03)); b.g.scale.z = lerp(.04, 1, clamp(u, 0, 1)); b.g.rotation.y = .13 + e * .42; } }
    kadraj(camera, { sol: 0, sag: W, ust: 0, alt: -H }, kadr.x + goz.x, kadr.y + goz.y); renderer.shadowMap.needsUpdate = true; renderer.render(scene, camera);
  }
  const s = dongu(kok, { ciz, boyut, basla: () => kaldir(secili, .15) }), git = (o, x) => new Promise((r) => { gsap.to(o, { onUpdate: s.boya, onComplete: r, ...x }); });
  const kaldir = async (i, gec = 0) => { const T = await takim(i); gsap.killTweensOf([T, ...T.kitaplar]); git(T, { u: 1, duration: .5, delay: gec, ease: 'power2.out' }); T.kitaplar.forEach((b, n) => git(b, { u: 1, duration: .95, delay: gec + .12 + n * .1, ease: 'back.out(1.5)' })); };
  const yatir = (i) => { const T = takimlar[i]?.hazir; if (!T) return; gsap.killTweensOf([T, ...T.kitaplar]); T.kitaplar.forEach((b) => { git(b, { u: 0, ust: 0, duration: .34, ease: 'power2.in' }); }); git(T, { u: 0, duration: .2, delay: .26 }); };

  boyut(); await takim(secili); await hazirla(renderer, scene, camera); ciz(); s.izle(); (window.requestIdleCallback ?? setTimeout)(() => veri.length > 1 && takim((secili + 1) % veri.length));
  if (!matchMedia('(hover:none)').matches) { kok.addEventListener('pointermove', (e) => { const k = kok.getBoundingClientRect(); gsap.to(goz, { x: ((e.clientX - k.left) / k.width - .5) * 1.7, y: -((e.clientY - k.top) / k.height - .5) * .7, duration: .8, ease: 'power2.out', overwrite: true, onUpdate: s.boya }); }); kok.addEventListener('pointerleave', () => gsap.to(goz, { x: 0, y: 0, duration: 1, overwrite: true, onUpdate: s.boya })); }
  return {
    ac(on) { if (!on) { gsap.killTweensOf([goz, onY, ...takimlar.flatMap((t) => t?.hazir ? [t.hazir, ...t.hazir.kitaplar] : [])]); onY.visible = arkaY.visible = false; takimlar.forEach((t, i) => { if (!t?.hazir) return; t.hazir.u = i === secili ? 1 : 0; t.hazir.kitaplar.forEach((b) => { b.u = i === secili ? 1 : 0; b.ust = 0; }); }); } s.ac(on); },
    /** Hareketsizken değişen sayfa: animasyonsuz yerine oturur */
    otur(i) { const eski = secili; secili = i; if (!oran) return; giydir(sagS, kagit(i).sag); giydir(solS, kagit(i).sol); kapakM.color.set(veri[i].ton[4]); kalinlik(); const T = takimlar[eski]?.hazir; if (T) { T.u = 0; T.kitaplar.forEach((b) => { b.u = 0; }); } takim(i).then((y) => { if (secili !== i) return; y.u = 1; y.kitaplar.forEach((b) => { b.u = 1; }); s.boya(); }); },
    async cevir(i) {
      const eski = secili, yon = i > eski ? 1 : -1; await takim(i); yatir(eski); secili = i; const renk = new THREE.Color(veri[i].ton[4]); gsap.to(kapakM.color, { r: renk.r, g: renk.g, b: renk.b, duration: 1.1 });
      const y = { a: yon > 0 ? 0 : PI }; await new Promise((r) => setTimeout(r, 240)); giydir(onY, kagit(yon > 0 ? eski : i).sag); giydir(arkaY, kagit(yon > 0 ? i : eski).sol); giydir(yon > 0 ? sagS : solS, yon > 0 ? kagit(i).sag : kagit(i).sol);
      const ciz1 = () => { kivir(onY, y.a, yon, .02); kivir(arkaY, y.a, yon, .02); s.boya(); }; ciz1(); onY.visible = arkaY.visible = true; if (yon > 0) kaldir(i, .5);
      await Promise.race([git(y, { a: yon > 0 ? PI : 0, duration: 1.05, ease: 'power2.inOut', onUpdate: ciz1 }), new Promise((r) => setTimeout(r, 2500))]);
      giydir(sagS, kagit(i).sag); giydir(solS, kagit(i).sol); onY.visible = arkaY.visible = false; kalinlik(); if (yon < 0) kaldir(i); s.boya();
    },
    durum: () => ({ ...s.durum(), secili, tek, u: takimlar.map((t) => t?.hazir?.u ?? null), ucgen: renderer.info.render.triangles }),
  };
}
