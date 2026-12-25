// Ana sayfadaki setler: her set kurdeleli bir hediye kutusu; dokununca açılır, kitapları dışarı fırlar.
// Yerleşim sayfadaki listeden gelir: kutu .hkutu düğmesinin, kitaplar .hkitap bağlantılarının üstünde durur. Tıklama ve klavye tarayıcınındır.
import * as THREE from 'three';
import { cizici, erken, hazirla } from './cizim.js';
import gsap from 'gsap';
import { makeDuck } from './duck.js';
import { $, $$ } from './ortak.js';

const YUK = 10, FOV = 26, uzak = YUK / 2 / Math.tan(FOV * Math.PI / 360), lerp = THREE.MathUtils.lerp, clamp = THREE.MathUtils.clamp, yumusak = (x) => { x = clamp(x, 0, 1); return x * x * (3 - 2 * x); };
const GOV = .62, DER = .8; // kutunun gövde boyu ve derinliği; eni 1
const RENK = ['#FFB900', '#F2674A', '#3DA5B8', '#7C5CB8', '#5CB878', '#FF8FA3'];

export async function createHediye(kok, { motion = true } = {}) {
  const liste = $('.hediyeler', kok), ogeler = $$('li', liste), small = innerWidth < 760, stil = getComputedStyle(kok), zemin = new THREE.Color(getComputedStyle(kok.parentElement).getPropertyValue('--r').trim() || '#FFE3D3'), baslik = stil.getPropertyValue('--baslik') || 'sans-serif', beyaz = new THREE.Color('#fff');
  const renderer = cizici({ canvas: $('canvas', kok), antialias: true, alpha: true, powerPreference: 'high-performance' }); renderer.shadowMap.enabled = true; renderer.shadowMap.type = THREE.PCFShadowMap; renderer.shadowMap.autoUpdate = false;
  const scene = new THREE.Scene(), camera = new THREE.PerspectiveCamera(FOV, 1, 1, 60); scene.add(new THREE.HemisphereLight('#ffffff', '#ffd9c4', 2.2));
  const isik = new THREE.DirectionalLight('#fff3dc', 2.1); isik.position.set(-5, 9, 12); isik.castShadow = true; isik.shadow.mapSize.setScalar(small ? 1024 : 2048); isik.shadow.bias = -0.0007; isik.shadow.normalBias = 0.025; isik.shadow.radius = 5; scene.add(isik);
  let still = !motion, kirli = 3; const boya = () => { kirli = 3; };
  // Hareket kapalıyken her şey doğrudan yerine geçer
  const git = (o, { duration, delay = 0, ease, onComplete, ...v }) => { gsap.killTweensOf(o, Object.keys(v).join(',')); if (still) { Object.assign(o, v); boya(); onComplete?.(); } else gsap.to(o, { ...v, duration, delay, ease, onComplete }); };
  const mat = (o) => new THREE.MeshLambertMaterial(o), karis = (a, b, t) => new THREE.Color(a).lerp(new THREE.Color(b), t), aniso = Math.min(8, renderer.capabilities.getMaxAnisotropy()), yaz = (m) => { m.castShadow = m.receiveShadow = true; return m; };
  const doku = (k) => { const t = k instanceof HTMLCanvasElement ? new THREE.CanvasTexture(k) : new THREE.Texture(k); t.needsUpdate = true; t.colorSpace = THREE.SRGBColorSpace; t.anisotropy = aniso; return t; }, ciz = (w, h, f) => { const c = document.createElement('canvas'); c.width = w; c.height = h; f(c.getContext('2d'), w, h); return doku(c); };
  const kagit = await new THREE.TextureLoader().loadAsync('/gorsel/kagit.webp').catch(() => null); if (kagit) { kagit.wrapS = kagit.wrapT = THREE.RepeatWrapping; kagit.repeat.setScalar(.22); kagit.colorSpace = THREE.SRGBColorSpace; }
  const blok = (w, h, d, m, x = 0, y = 0, z = 0) => { const b = yaz(new THREE.Mesh(new THREE.BoxGeometry(w, h, d), m)); b.position.set(x, y, z); return b; };

  /* ---- oda: yer, flamalar, balonlar ---- */
  const yerRenk = karis(zemin, '#8A4632', .3), yerS = new THREE.Shape(); yerS.moveTo(-32, -14); for (let x = -32; x <= 32; x += .4) yerS.lineTo(x, .07 * Math.sin(x * .8) + .04 * Math.sin(x * 1.9 + 1)); yerS.lineTo(32, -14);
  const yer = new THREE.Mesh(new THREE.ExtrudeGeometry(yerS, { depth: .1, bevelEnabled: false }), [mat({ color: yerRenk, map: kagit }), mat({ color: karis(yerRenk, '#ffffff', .4) })]); yer.receiveShadow = yer.castShadow = true; scene.add(yer);
  const flamaS = new THREE.Shape(); flamaS.moveTo(-.5, 0); flamaS.lineTo(.5, 0); flamaS.lineTo(0, -1.15); const flamaG = new THREE.ExtrudeGeometry(flamaS, { depth: .04, bevelEnabled: false }), flamaM = RENK.map((c) => mat({ color: c, map: kagit })); let flamalar = [], ip = null; const ipM = mat({ color: '#FFFFFF' });
  const balonG = new THREE.SphereGeometry(1, 28, 22), dugumG = new THREE.ConeGeometry(.16, .2, 12), balonlar = [[.045, .3, .52, 0], [.1, .47, .42, 1], [.955, .27, .5, 2], [.9, .45, .44, 3], ...(small ? [] : [[.015, .56, .36, 4], [.985, .58, .38, 5]])].map(([x, y, b, i]) => {
    const g = new THREE.Group(), m = new THREE.MeshPhongMaterial({ color: RENK[i], shininess: 90, specular: '#8a8a8a' }), k = new THREE.Mesh(balonG, m), d = new THREE.Mesh(dugumG, m); k.scale.set(1, 1.16, 1); k.castShadow = true; d.position.y = -1.22; g.add(k, d);
    const c = new THREE.CatmullRomCurve3([0, 1, 2, 3, 4].map((q) => new THREE.Vector3(Math.sin(q * 1.7 + i) * .14 * (q ? 1 : 0), -1.3 - q * .85, 0))), s = new THREE.Mesh(new THREE.TubeGeometry(c, 20, .022, 5), ipM); g.add(s); scene.add(g); return { g, x, y, b, i };
  });

  /* ---- kitaplar ve set görseli ---- */
  const kenar = ciz(8, 64, (x) => { for (let i = 0; i < 64; i++) { x.fillStyle = i % 4 < 2 ? '#fdfbf5' : '#d9d3c4'; x.fillRect(0, i, 8, 1); } }), kenarM = mat({ map: kenar });
  const kapakDokusu = async (a) => {
    const asil = $('img', a); if (asil) { const im = new Image(); im.src = asil.currentSrc || asil.src; try { await im.decode(); return [doku(im), im.naturalHeight / im.naturalWidth]; } catch { /* yüklenemeyen kapak yazıyla çizilir */ } }
    return [ciz(480, 640, (x, w, h) => { x.fillStyle = a.dataset.ton || '#2A8BA6'; x.fillRect(0, 0, w, h); x.fillStyle = '#fff'; x.textAlign = 'center'; x.font = `800 58px ${baslik}`; const s = ['']; for (const k of a.dataset.ad.split(' ')) { if (x.measureText(`${s.at(-1)} ${k}`).width > w * .8 && s.at(-1)) s.push(k); else s[s.length - 1] = `${s.at(-1)} ${k}`.trim(); } s.slice(0, 7).forEach((q, i, l) => x.fillText(q, w / 2, h / 2 + (i - (l.length - 1) / 2) * 66 + 20, w * .88)); }), 4 / 3];
  };

  /* ---- kutular ---- */
  const setler = await Promise.all(ogeler.map(async (li, i) => {
    const s = getComputedStyle(li), t = [0, 1, 2, 3].map((k) => new THREE.Color(s.getPropertyValue(`--t${k}`).trim() || '#3DA5B8')), hsl = t[2].getHSL({}), sari = Math.abs(hsl.h - .12) < .07 && hsl.s > .35, kur = mat({ color: sari ? '#E4572E' : '#FFB900' }), koyu = mat({ color: sari ? '#C24421' : '#E39A00' });
    const kirp_ = (d, a, b) => { d.wrapS = d.wrapT = THREE.RepeatWrapping; d.repeat.set(a, b); return d; }, benek = (ters) => ciz(256, 256, (x) => { x.fillStyle = `#${(ters ? t[1] : t[2]).getHexString()}`; x.fillRect(0, 0, 256, 256); x.fillStyle = `#${(ters ? t[2] : t[1]).getHexString()}`; for (let a = 0; a < 5; a++) for (let b = 0; b < 5; b++) { x.beginPath(); x.arc(a * 64 + (b % 2) * 32, b * 64, 11, 0, 7); x.fill(); } });
    const dis = mat({ map: kirp_(benek(false), 1, GOV) }), ic = mat({ color: t[3] }), g = new THREE.Group(), sar = new THREE.Group(), on = GOV / 2;
    g.add(blok(1, GOV, .03, [dis, dis, ic, dis, dis, ic], 0, on, DER / 2), blok(1, GOV, .03, [dis, dis, ic, dis, ic, dis], 0, on, -DER / 2), blok(.03, GOV, DER, [ic, dis, ic, dis, dis, dis], -.485, on, 0), blok(.03, GOV, DER, [dis, ic, ic, dis, dis, dis], .485, on, 0), blok(.97, .03, DER, ic, 0, .015, 0));
    sar.add(blok(.17, GOV, .012, kur, 0, on, DER / 2 + .02), blok(.012, GOV, .17, kur, -.506, on, 0), blok(.012, GOV, .17, kur, .506, on, 0)); g.add(sar);
    const kapak = new THREE.Group(), kd = mat({ map: kirp_(benek(true), 1.09, DER + .1) }), ky = mat({ map: kirp_(benek(true), 1.09, .25) }); kapak.add(blok(1.09, .17, DER + .1, [ky, ky, kd, kd, ky, ky], 0, .085, 0), blok(.17, .172, .012, kur, 0, .085, DER / 2 + .058), blok(.17, .012, DER + .13, kur, 0, .176, 0), blok(1.12, .012, .17, kur, 0, .177, 0));
    const fiyonk = new THREE.Group(); fiyonk.position.y = .19; for (const y of [-1, 1]) { const h = yaz(new THREE.Mesh(new THREE.TorusGeometry(.125, .042, 12, 28), kur)); h.scale.set(1.25, .85, 1.5); h.position.set(y * .15, .085, 0); h.rotation.z = y * .45; const k = blok(.075, .26, .014, koyu, y * .12, -.02, DER / 2 + .075); k.rotation.z = y * .5; fiyonk.add(h, k); } const dugum = yaz(new THREE.Mesh(new THREE.SphereGeometry(.068, 18, 14), koyu)); dugum.position.y = .07; fiyonk.add(dugum); kapak.add(fiyonk); g.add(kapak); scene.add(g);
    const hali = new THREE.Group(); [[1, t[2]], [.84, t[0]], [.66, t[1]]].forEach(([b, c], k) => { const m = new THREE.Mesh(new THREE.CircleGeometry(b, 48), mat({ color: c, map: kagit })); m.position.z = k * .02; m.receiveShadow = true; hali.add(m); }); scene.add(hali);
    const kitaplar = await Promise.all($$('.hkitap', li).map(async (a, k) => { const [d, r] = await kapakDokusu(a), renk = mat({ color: a.dataset.ton || '#2A8BA6' }), resim = a.classList.contains('gorsel'), m = resim ? new THREE.Mesh(new THREE.PlaneGeometry(1, r), new THREE.MeshBasicMaterial({ map: d, transparent: true, side: THREE.DoubleSide })) : yaz(new THREE.Mesh(new THREE.BoxGeometry(1, r, .1), [kenarM, renk, kenarM, kenarM, mat({ map: d }), renk])); m.visible = m.castShadow = false; scene.add(m); const b = { a, m, r, k, u: 0, one: 0, f: k * 1.3 + i }; a.addEventListener('pointerenter', (e) => e.pointerType === 'mouse' && git(b, { one: 1, duration: .35, ease: 'back.out(2)' })); a.addEventListener('pointerleave', () => git(b, { one: 0, duration: .3 })); a.addEventListener('focus', () => git(b, { one: 1, duration: .3 })); a.addEventListener('blur', () => git(b, { one: 0, duration: .3 })); return b; }));
    return { li, i, g, kapak, fiyonk, sar, hali, kitaplar, d: $('.hkutu', li), acik: false, L: 0, S: 0, O: 0, dus: 0, sars: 0, faz: i * 1.45, yon: -1, don: i % 2 ? -1 : 1, x: 0, w: 1 };
  }));

  /* ---- ördek: ilk açılan kutudan çıkar ---- */
  await new Promise((r) => (window.requestIdleCallback || setTimeout)(r, { timeout: 400 }));
  const duck = makeDuck({ detail: .72 }), ord = new THREE.Group(); ord.add(duck.root); ord.visible = false; scene.add(ord); let evi = null;

  /* ---- konfeti ---- */
  const KON = small ? 90 : 160, konfeti = new THREE.InstancedMesh(new THREE.PlaneGeometry(.11, .17), new THREE.MeshBasicMaterial({ side: THREE.DoubleSide }), KON), kp = Array.from({ length: KON }, () => ({ o: 0 })), gec = new THREE.Object3D(); let sira = 0; konfeti.frustumCulled = false; konfeti.visible = false; kp.forEach((_, i) => konfeti.setColorAt(i, new THREE.Color(RENK[i % RENK.length]))); scene.add(konfeti);
  const patlat = (s) => { if (still) return; konfeti.visible = true; for (let k = 0; k < 46; k++) Object.assign(kp[sira++ % KON], { o: 1, x: s.x + (Math.random() - .5) * s.w * .5, y: s.y + GOV * s.w, z: .2 + Math.random(), vx: (Math.random() - .5) * 6, vy: 4.5 + Math.random() * 5, a: Math.random() * 6, h: 3 + Math.random() * 6 }); };

  /* ---- açma ve kapama ---- */
  const ipucu = () => kok.classList.add('denendi');
  function ac(s, hemen = false) {
    if (s.acik) return; if (s.dus || !basladi) { gsap.killTweensOf(s, 'dus'); s.dus = 0; } s.acik = true; s.li.classList.add('acik'); s.d.setAttribute('aria-expanded', 'true'); s.d.setAttribute('aria-label', s.d.dataset.kapat); if (!hemen) ipucu();
    git(s, { S: 1, duration: .3, ease: 'power2.in' }); git(s, { L: 1, duration: 1.05, delay: .22, ease: 'power1.inOut' }); if (!hemen && !still) gsap.delayedCall(.36, () => patlat(s));
    s.kitaplar.forEach((b, k) => git(b, { u: 1, duration: .95, delay: .42 + k * .13, ease: 'power2.out' }));
    evi ??= s; if (evi === s) { ord.visible = true; git(s, { O: 1, duration: .7, delay: 1.05 + s.kitaplar.length * .1, ease: 'back.out(2.2)' }); if (!still) gsap.delayedCall(1.35 + s.kitaplar.length * .1, () => { if (s.acik) { duck.quack(); duck.flap(4); } }); }
  }
  function kapat(s) {
    if (!s.acik) return; s.acik = false; s.li.classList.remove('acik'); s.d.setAttribute('aria-expanded', 'false'); s.d.setAttribute('aria-label', s.d.dataset.ac); const n = s.kitaplar.length;
    git(s, { O: 0, duration: .3, ease: 'power2.in' }); s.kitaplar.forEach((b, k) => git(b, { u: 0, duration: .6, delay: (n - 1 - k) * .07, ease: 'power2.in' })); git(s, { L: 0, duration: .8, delay: .4 + n * .07, ease: 'power1.inOut' }); git(s, { S: 0, duration: .3, delay: 1.15 + n * .07, onComplete: () => { if (!still && !s.acik) gsap.fromTo(s.fiyonk.scale, { y: .5 }, { y: 1, duration: .6, ease: 'elastic.out(1,.4)' }); } });
  }
  setler.forEach((s) => { s.d.addEventListener('click', () => s.acik ? kapat(s) : ac(s)); s.d.addEventListener('pointerenter', (e) => e.pointerType === 'mouse' && git(s, { sars: 1, duration: .2 })); s.d.addEventListener('pointerleave', () => git(s, { sars: 0, duration: .3 })); });

  /* ---- yerleşim ---- */
  let W = 1, H = 1, ppu = 100, yarim = 10, kalite = 1, tabanPx = 0; const ux = (px) => (px - W / 2) / ppu, uy = (py) => (H / 2 - py) / ppu, oran = (z) => (uzak - z) / uzak;
  function boyut() {
    const r = kok.getBoundingClientRect(); if (!r.width) return; W = r.width; H = r.height; ppu = H / YUK; yarim = W / ppu / 2; const kay = liste.scrollLeft;
    renderer.setPixelRatio(Math.min(devicePixelRatio || 1, 1.5) * kalite); renderer.setSize(W, H, false); camera.aspect = W / H; camera.updateProjectionMatrix(); Object.assign(isik.shadow.camera, { left: -yarim - 2, right: yarim + 2, top: 8, bottom: -8, near: 1, far: 36 }); isik.shadow.camera.updateProjectionMatrix();
    for (const s of setler) { const k = s.d.getBoundingClientRect(); s.px = k.left - r.left + kay + k.width / 2; s.w = k.width / ppu * .84; s.y = uy(k.bottom - r.top) + .06 * s.w; tabanPx = k.bottom - r.top; s.bosluk = Math.max(.55, Math.min(.8, (s.li.getBoundingClientRect().width / ppu - .3) / s.w / 2)); for (const b of s.kitaplar) { const q = b.a.getBoundingClientRect(); b.dx = (q.left + q.width / 2 - k.left - k.width / 2) / ppu; b.py = uy(q.bottom - r.top); b.w = q.width / ppu; } }
    const kh = setler[0].w * ppu; yer.position.set(0, uy(tabanPx - kh * .3) * oran(-2), -2);
    const n = Math.max(2, Math.round(W / 420)), dar = W < 1000, adim = dar ? 34 : 52, ust = dar ? 14 : 20, sark = dar ? 26 : 44, ipY = (px) => { const q = (px / W * n) % 1; return ust + sark * 4 * q * (1 - q); }, z = -1.2, nokta = []; flamalar.forEach((f) => scene.remove(f.m)); flamalar = []; if (ip) { scene.remove(ip); ip.geometry.dispose(); }
    for (let px = -20; px <= W + 20; px += 14) nokta.push(new THREE.Vector3(ux(px) * oran(z), uy(ipY(Math.max(0, px))) * oran(z), z)); ip = new THREE.Mesh(new THREE.TubeGeometry(new THREE.CatmullRomCurve3(nokta), nokta.length * 2, .02, 5), ipM); scene.add(ip);
    for (let px = adim / 2, i = 0; px < W; px += adim, i++) { const m = yaz(new THREE.Mesh(flamaG, flamaM[i % 6])); m.scale.setScalar(adim * .8 / ppu); m.position.set(ux(px) * oran(z), uy(ipY(px)) * oran(z), z); m.rotation.z = -(ipY(px + 3) - ipY(px - 3)) / 6; scene.add(m); flamalar.push({ m, i }); }
    boya(); if (basladi && !raf) renderer.render(scene, camera);
  }

  /* ---- giriş ---- */
  let basladi = false;
  function basla() { if (basladi) return; basladi = true; kok.classList.add('basladi'); setler.forEach((s) => { if (still) return ac(s, true); if (s.acik) return; s.dus = 1; gsap.to(s, { dus: 0, duration: .9, delay: .1 + s.i * .18, ease: 'bounce.out' }); }); boya(); }

  /* ---- döngü ---- */
  const bak = { x: 0, y: 0, hx: 0, hy: 0 }; kok.addEventListener('pointermove', (e) => { if (e.pointerType !== 'mouse') return; const r = kok.getBoundingClientRect(); bak.hx = (e.clientX - r.left) / r.width * 2 - 1; bak.hy = (e.clientY - r.top) / r.height * 2 - 1; });
  let raf = 0, son = 0, t = 0, kare = 0, fps = [], kirp = 2, gorunuyor = false;
  function adimla(now) {
    raf = requestAnimationFrame(adimla); if (erken(now, son)) return; const gecen = son ? now - son : 16; son = now; if (still && kirli <= 0) return; kirli--; const dt = still ? 0 : Math.min(.04, gecen / 1000); t += dt; kare++;
    if (!still) { fps.push(gecen); if (fps.length > 90) { const m = [...fps].sort((a, b) => a - b)[45]; fps.length = 0; if (m > 25 && kalite > .75) { kalite -= .15; boyut(); } } }
    bak.x += (still ? 0 : bak.hx - bak.x) * .05; bak.y += (still ? 0 : bak.hy - bak.y) * .05; camera.position.set(bak.x * .5, .25 - bak.y * .25, uzak); camera.lookAt(0, 0, 0);
    for (const { m, i } of flamalar) m.rotation.x = Math.sin(t * 1.4 + i * .5) * .22;
    for (const { g, x, y, b, i } of balonlar) { const z = -1.5 - i * .1, k = small ? .55 : 1; g.position.set(ux(x * W) * oran(z) + Math.sin(t * .6 + i * 2) * .1, uy(y * tabanPx) * oran(z) + Math.sin(t * .8 + i) * .14, z); g.scale.setScalar(b * k); g.rotation.z = Math.sin(t * .7 + i * 1.7) * .1; }
    for (const s of setler) {
      s.x = ux(s.px - liste.scrollLeft); const w = s.w, kip = !s.acik && !s.dus && s.L === 0 && basladi && !still ? Math.max(0, 1 - ((t + s.faz) % 4.4) / .75) : 0, tit = Math.sin(t * 38) * .035 * kip, g = s.g, L = s.L, hop = Math.abs(Math.sin(t * 19)) * .07 * kip + s.sars * .07 * (1 - L);
      g.position.set(s.x, s.y + s.dus * YUK, 0); g.scale.setScalar(w); g.rotation.set(.16, .3 * s.don + bak.x * .1, tit); s.hali.position.set(s.x * oran(-.9), (s.y + .02 * w) * oran(-.9), -.9); s.hali.scale.set(w * .92, w * .17, 1);
      const e = yumusak(L); s.kapak.position.set(s.bosluk * s.yon * e, lerp(GOV, .3, e) + Math.sin(L * Math.PI) * 1.15 + hop, lerp(0, -.3, e)); s.kapak.rotation.set(0, 0, -s.yon * L * (Math.PI * 2 + 1.32) + tit); s.sar.scale.y = Math.max(.001, 1 - s.S); s.sar.visible = s.S < .99;
      const ust = s.y + GOV * w; for (const b of s.kitaplar) {
        const m = b.m; m.visible = b.u > .005 && !s.dus; if (!m.visible) continue; const u = b.u, yan = yumusak((u - .3) / .7), olc = lerp(Math.min(.34 * w, b.w), b.w, yan) * (1 + b.one * .16), son_ = b.py + b.r * b.w / 2, bas = s.y + .3 * w;
        m.position.set(s.x + b.dx * yan, lerp(bas, Math.max(son_, ust), Math.sin(u * Math.PI / 2)) + (son_ - Math.max(son_, ust)) * yan + Math.sin(u * Math.PI) * .7 + Math.sin(t * 1.2 + b.f) * .05 * yan + b.one * .1, lerp(0, .7, yan) + b.one * .6); m.scale.setScalar(olc); m.rotation.set(0, (1 - u) * 5 + (b.k % 2 ? .2 : -.2) * (1 - b.one) * yan, Math.sin(t * .9 + b.f) * .03 + (b.k % 2 ? .035 : -.035) * yan);
      }
    }
    if (evi) { const s = evi, os = s.w * .24; ord.visible = s.O > .01; ord.position.set(s.x - .05 * s.yon * s.w, s.y + lerp(-.02, .47, s.O) * s.w + Math.sin(t * 1.6) * .015 * s.w, .02); ord.scale.setScalar(os * lerp(.6, 1, clamp(s.O, 0, 1))); ord.rotation.y = -.7; if (!still) { duck.look(Math.sin(t * .7) * .35, .05); if (t > kirp) { duck.blink(); kirp = t + 2 + Math.random() * 3; } } }
    if (konfeti.visible) { let var_ = false; kp.forEach((p, i) => { if (p.o) { var_ = true; p.vy -= 7.5 * dt; p.vx *= 1 - dt * .8; p.vy = Math.max(p.vy, -2.6); p.x += p.vx * dt; p.y += p.vy * dt; if (p.y < -YUK / 2 - 1) p.o = 0; gec.position.set(p.x, p.y, p.z); gec.rotation.set(t * p.h, t * p.h * .6, p.a); } gec.scale.setScalar(p.o ? 1 : .0001); gec.updateMatrix(); konfeti.setMatrixAt(i, gec.matrix); }); konfeti.instanceMatrix.needsUpdate = true; konfeti.visible = var_; }
    renderer.shadowMap.needsUpdate = still || kare % 2 === 0; renderer.render(scene, camera);
  }
  const isle = () => { const calis = gorunuyor && !document.hidden; if (calis && !raf) { son = 0; fps.length = 0; boya(); raf = requestAnimationFrame(adimla); } else if (!calis && raf) { cancelAnimationFrame(raf); raf = 0; } };
  await hazirla(renderer, scene, camera); kok.classList.add('uc'); boyut(); new IntersectionObserver((es) => { gorunuyor = es.at(-1).isIntersecting; isle(); }).observe(kok); document.addEventListener('visibilitychange', isle); new ResizeObserver(boyut).observe(kok); document.fonts.ready.then(boyut); liste.addEventListener('scroll', boya, { passive: true });
  new IntersectionObserver((e, io) => { if (e.some((q) => q.isIntersecting)) { io.disconnect(); basla(); } }, { threshold: .3 }).observe(liste);
  return {
    setMotion(on) { still = !on; if (still) { kp.forEach((p) => { p.o = 0; }); konfeti.visible = false; setler.forEach((s) => { gsap.killTweensOf(s); s.dus = 0; s.kitaplar.forEach((b) => gsap.killTweensOf(b)); if (s.acik) { Object.assign(s, { L: 1, S: 1, O: evi === s ? 1 : 0 }); s.kitaplar.forEach((b) => { b.u = 1; }); } else ac(s, true); }); } boya(); },
    durum: () => ({ basladi, set: setler.length, acik: setler.filter((s) => s.acik).map((s) => s.i), kitap: setler.map((s) => s.kitaplar.filter((b) => b.m.visible).length), ordek: evi?.i ?? null, kalite, ucgen: renderer.info.render.triangles, cagri: renderer.info.render.calls }),
  };
}
