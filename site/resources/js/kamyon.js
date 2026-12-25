// Ana sayfadaki toplu alım bölümü: seçilen kitaplar 3D kamyona atlar, kamyon okula gider.
// Seçim, sayı ve düğmeler ana.js'in işidir; sahne yalnız çizer. Kamyonun ölçüleri "u" ile yazıldı (kamyonun boyu 6,3 u); u kaç piksel, boyut() karar verir.
import * as THREE from 'three';
import { cizici, erken, hazirla } from './cizim.js';
import gsap from 'gsap';
import { aletler, KASA, korna, makeArac, RENK, TEKER } from './arac.js';
import { $ } from './ortak.js';

const YUK = 10, FOV = 26, uzak = YUK / 2 / Math.tan(FOV * Math.PI / 360), EGIM = .2, lerp = THREE.MathUtils.lerp, clamp = THREE.MathUtils.clamp, yumusak = (x) => { x = clamp(x, 0, 1); return x * x * (3 - 2 * x); };
const OKUL = 26.5, ARKA = -3.1;

export async function createKamyon(kok) {
  const yolD = $('.yolda b', kok), small = innerWidth < 760, stil = getComputedStyle(kok), zemin = new THREE.Color(getComputedStyle(kok.parentElement).getPropertyValue('--r').trim() || '#FFB99D'), baslik = stil.getPropertyValue('--baslik') || 'sans-serif';
  const renderer = cizici({ canvas: $('canvas', kok), antialias: true, alpha: true, powerPreference: 'high-performance' }); renderer.shadowMap.enabled = true; renderer.shadowMap.type = THREE.PCFShadowMap; renderer.shadowMap.autoUpdate = false;
  const scene = new THREE.Scene(), camera = new THREE.PerspectiveCamera(FOV, 1, 1, 80); camera.position.set(0, 0, uzak); scene.add(new THREE.HemisphereLight('#ffffff', '#ffd9c4', 2.2));
  const isik = new THREE.DirectionalLight('#fff3dc', 2.1); isik.position.set(-6, 10, 12); isik.castShadow = true; isik.shadow.mapSize.setScalar(small ? 1024 : 2048); isik.shadow.bias = -.0007; isik.shadow.normalBias = .025; isik.shadow.radius = 5; scene.add(isik);
  const alet = await aletler(renderer, ['ordek', 'agac1', 'agac2', 'cam1', 'cali']), { mat, karis, ciz, blok, silindir, yaz, kalin, resim, kagit, resimD: [ordekR, ...agacR] } = alet;

  /* ---- yer: kaldırım, yol, çizgiler ---- */
  const dunya = new THREE.Group(); dunya.rotation.x = EGIM; scene.add(dunya); const yolRenk = karis(zemin, '#5F150F', .58);
  const yol = new THREE.Mesh(new THREE.PlaneGeometry(130, 12), mat({ color: yolRenk })); yol.rotation.x = -Math.PI / 2; yol.position.set(30, 0, 4.2); yol.receiveShadow = true; dunya.add(yol);
  const kaldirim = blok(130, .16, 2.9, [0, 1, 2, 3, 4, 5].map((i) => mat({ color: i === 2 ? karis(zemin, '#fff3e6', .42) : karis(zemin, '#7C3A34', .5) })), 30, .06, -3.2); dunya.add(kaldirim);
  const serit = new THREE.InstancedMesh(new THREE.PlaneGeometry(.85, .12), new THREE.MeshLambertMaterial({ color: '#FFE3D3' }), 84), gec = new THREE.Object3D(); gec.rotation.x = -Math.PI / 2; for (let i = 0; i < 84; i++) { gec.position.set(i * 1.55 - 34, .012, 1.95); gec.updateMatrix(); serit.setMatrixAt(i, gec.matrix); } serit.receiveShadow = true; serit.frustumCulled = false; dunya.add(serit);

  /* ---- kamyon ---- */
  const { kamyon, govde, kasa, raflar, kapak, kapakM, tekerler, farM, huzmeM, ordek, lacivert, beyaz, siyah } = await makeArac(alet, ordekR), { w: kw, h: kh } = KASA; dunya.add(kamyon);
  const duman = Array.from({ length: 7 }, () => { const m = new THREE.Mesh(new THREE.SphereGeometry(.2, 14, 10), new THREE.MeshBasicMaterial({ color: '#FFF6EE', transparent: true, opacity: 0, depthWrite: false })); m.visible = false; dunya.add(m); return { m, o: 0 }; }); let dumanSira = 0, dumanAn = 0;

  /* ---- kasaba ve okul ---- */
  const kasaba = new THREE.Group(); dunya.add(kasaba); const PX = 110, pencere = (x, a, b, w, h, ici, cerc) => { x.fillStyle = cerc; x.fillRect(a - 6, b - 6, w + 12, h + 12); x.fillStyle = ici; x.fillRect(a, b, w, h); x.fillStyle = cerc; x.fillRect(a + w / 2 - 2.5, b, 5, h); x.fillRect(a, b + h / 2 - 2.5, w, 5); };
  // Cephe resmi ve yanan pencereleri; gece lambası gibi yalnız ışık resmi parlar
  const cephe = (w, h, renk, kat, sutun, kapi, atla = () => false, gunduz = true) => { const yer = []; for (let k = 0; k < kat; k++) for (let s = 0; s < sutun; s++) if (!atla(k, s)) yer.push([(s + .5) * w * PX / sutun - .19 * PX, (h - .5 - k * (h - 1.1) / kat - (kapi && kat < 3 ? .55 : .75)) * PX * -1 + h * PX - .1 * PX - .42 * PX, k]); const cizim = (yanik) => ciz(w * PX, h * PX, (x, W, H) => {
    x.fillStyle = yanik ? '#000' : renk; x.fillRect(0, 0, W, H); if (!yanik) { x.fillStyle = '#ffffff1c'; for (let y = 0; y < H; y += 15) x.fillRect(0, y, W, 2); }
    for (const [a, b] of yer) pencere(x, a, b, .38 * PX, .5 * PX, yanik ? '#E8961E' : gunduz ? (Math.round(a * 7 + b * 3) % 5 < 3 ? '#FFDB7A' : '#4FA9BC') : '#35546E', yanik ? '#000' : '#fff');
    if (kapi && !yanik) { const o = W / 2, g = .3 * PX, u = .95 * PX; x.fillStyle = '#fff'; x.beginPath(); x.roundRect(o - g - 7, H - u - 7, g * 2 + 14, u + 10, [g, g, 0, 0]); x.fill(); x.fillStyle = kapi; x.beginPath(); x.roundRect(o - g, H - u, g * 2, u + 4, [g - 4, g - 4, 0, 0]); x.fill(); x.fillStyle = '#FFD95A'; x.beginPath(); x.arc(o + g * .55, H - u * .42, 5, 0, 7); x.fill(); for (let i = 0; i < 6; i++) { x.fillStyle = i % 2 ? '#fff' : kapi; x.beginPath(); x.roundRect(o - g * 1.7 + i * g * .567, H - u - .3 * PX, g * .567 + 1, .24 * PX, [0, 0, 8, 8]); x.fill(); } }
  }); return mat({ map: cizim(false), emissiveMap: cizim(true), emissive: '#FFFFFF', emissiveIntensity: .1 }); };
  const ev = (x, w, h, renk, cati, kat, sut, kapi) => { const g = new THREE.Group(), on = cephe(w, h, renk, kat, sut, kapi, (k, s) => k === 0 && Math.abs(s - (sut - 1) / 2) < .6), yan = mat({ color: karis(renk, '#1D2B5C', .16), map: kagit }), c = new THREE.Shape(); g.add(blok(w, h, 1.7, [yan, yan, yan, yan, on, yan], 0, h / 2, 0)); c.moveTo(-w / 2 - .16, 0); c.lineTo(w / 2 + .16, 0); c.lineTo(0, w * .52); c.closePath(); const m = kalin(c, 1.8, mat({ color: cati, map: kagit }), .04); m.position.set(0, h, -.9); const p = silindir(.17, .05, mat({ color: '#FFE08A', emissive: '#FFC94A', emissiveIntensity: .4 }), 24); p.position.set(0, h + w * .19, .97); g.add(m, p, blok(.24, .6, .24, mat({ color: '#8A4B32' }), w * .3, h + w * .33, -.2)); on.emissiveIntensity = 0; g.position.set(x, .14, ARKA); kasaba.add(g); return g; };
  ev(2.6, 2.1, 3, '#3DA5B8', '#22336B', 3, 3, '#EE6350'); ev(5, 1.9, 2.2, '#FFF1D8', '#EE6350', 2, 3, '#3DA5B8'); ev(7.4, 2.2, 3.4, '#7C5CB8', '#FFB900', 3, 3, '#FFB900'); ev(OKUL + 6.4, 2.1, 2.6, '#FFB900', '#EE6350', 2, 3, '#22336B'); ev(OKUL + 9, 2, 3.2, '#5CB878', '#22336B', 3, 3, '#EE6350');
  const bitkiler = [[.4, 0, 1.5], [3.85, 3, .75], [6.2, 2, 1], [9.6, 1, 1.4], [11.4, 3, .8], [13.2, 0, 1.1], [15.4, 3, .7], [17, 2, .95], [19.2, 3, .8], [21.3, 0, 1.15], [OKUL + 3.6, 2, 1.3], [OKUL + 4.7, 3, .8], [OKUL + 11, 1, 1.5], [OKUL + 13, 2, 1.4]].map(([x, i, w], n) => { const t = agacR[i], m = resim(t, w, x, 0, ARKA + .35 + (n % 3) * .3); if (t) { m.position.y = .14 + w * t.image.height / t.image.width / 2 - .03; m.castShadow = true; } kasaba.add(m); return m; });
  const okul = new THREE.Group(); okul.position.set(OKUL, .14, ARKA - .1); kasaba.add(okul);
  const okulM = cephe(4.9, 2.35, '#FFF1D8', 2, 7, null, (k, s) => s > 1 && s < 5, false), kuleM = cephe(1.55, 3, '#EE6350', 1, 1, '#22336B', () => true), oy = mat({ color: '#EBD3AE' }), ky2 = mat({ color: '#CE4E3D' }), catiM = mat({ color: '#22336B', map: kagit });
  okul.add(blok(4.9, 2.35, 1.6, [oy, oy, oy, oy, okulM, oy], 0, 1.175, 0), blok(5.15, .16, 1.85, catiM, 0, 2.42, 0), blok(1.55, 3, .5, [ky2, ky2, ky2, ky2, kuleM, ky2], 0, 1.5, .8), blok(1.9, .1, .5, beyaz, 0, .05, 1.2));
  const uc = new THREE.Shape(); uc.moveTo(-.95, 0); uc.lineTo(.95, 0); uc.lineTo(0, .85); uc.closePath(); const ucM = kalin(uc, .6, catiM, .04); ucM.position.set(0, 3, .52); okul.add(ucM);
  const tabela = new THREE.Mesh(new THREE.PlaneGeometry(1.36, .4), mat({ map: ciz(408, 120, (x, w, h) => { x.fillStyle = '#22336B'; x.beginPath(); x.roundRect(0, 0, w, h, 24); x.fill(); x.fillStyle = '#fff'; x.textAlign = 'center'; x.textBaseline = 'middle'; x.font = `800 76px ${baslik}`; x.fillText(kok.dataset.okul || '', w / 2, h / 2 + 5, w - 44); }), transparent: true })); tabela.position.set(0, 1.62, 1.07); okul.add(tabela);
  const saat = new THREE.Mesh(new THREE.CircleGeometry(.3, 36), mat({ map: ciz(128, 128, (x) => { x.fillStyle = '#22336B'; x.fillRect(0, 0, 128, 128); x.fillStyle = '#fff'; x.beginPath(); x.arc(64, 64, 54, 0, 7); x.fill(); x.strokeStyle = '#22336B'; x.lineCap = 'round'; x.lineWidth = 9; x.beginPath(); x.moveTo(64, 28); x.lineTo(64, 64); x.lineTo(88, 74); x.stroke(); }) })); saat.position.set(0, 2.38, 1.07); okul.add(saat);
  const direk = blok(.05, 1, .05, beyaz, 0, 4.25, .8), bayrakG = new THREE.PlaneGeometry(.75, .46, 10, 1); bayrakG.translate(.375, 0, 0); const bayrak = new THREE.Mesh(bayrakG, new THREE.MeshLambertMaterial({ color: '#FFB900', side: THREE.DoubleSide })); bayrak.position.set(.03, 4.5, .8); okul.add(direk, bayrak); const bayrakX = [...bayrakG.attributes.position.array];
  const yuzM = [['#F6C9A0', '#5B3420'], ['#C98A5E', '#2A1A14'], ['#FFD9B8', '#D9862B'], ['#8E5A3C', '#1C1512'], ['#F3BE94', '#8A3F1D']], cocuklar = [-2.05, -1.25, 1.2, 1.95, 2.75].map((x, i) => {
    const g = new THREE.Group(), [ten, sac] = yuzM[i], tenM = mat({ color: ten }), giy = mat({ color: RENK[(i * 2 + 1) % 6] }), boy = [1, .88, .95, 1.04, .86][i], bas = yaz(new THREE.Mesh(new THREE.SphereGeometry(.2, 24, 18), tenM)), sacM = yaz(new THREE.Mesh(new THREE.SphereGeometry(.215, 24, 14, 0, Math.PI * 2, 0, Math.PI * .5), mat({ color: sac }))), gov = yaz(new THREE.Mesh(new THREE.CylinderGeometry(.12, .2, .42, 20), giy)); bas.position.y = .8; sacM.position.set(0, .825, -.015); sacM.rotation.x = -.32; gov.position.y = .42; g.add(bas, sacM, gov, blok(.09, .24, .1, lacivert, -.08, .11, 0), blok(.09, .24, .1, lacivert, .08, .11, 0));
    if (i % 2 === 0) for (const y of [-1, 1]) { const t = yaz(new THREE.Mesh(new THREE.SphereGeometry(.085, 14, 10), mat({ color: sac }))); t.position.set(y * .22, .84, -.02); g.add(t); }
    for (const y of [-1, 1]) { const e = new THREE.Mesh(new THREE.SphereGeometry(.026, 10, 8), siyah); e.position.set(y * .072, .8, .187); g.add(e); } const agiz = new THREE.Mesh(new THREE.TorusGeometry(.055, .012, 6, 14, Math.PI), mat({ color: '#B23A2E' })); agiz.rotation.z = Math.PI; agiz.position.set(0, .75, .187); g.add(agiz);
    const kollar = [-1, 1].map((y) => { const k = new THREE.Group(), m = yaz(new THREE.Mesh(new THREE.CapsuleGeometry(.042, .24, 4, 10), giy)), e = new THREE.Mesh(new THREE.SphereGeometry(.052, 12, 10), tenM); m.position.y = -.15; e.position.y = -.31; k.add(m, e); k.position.set(y * .14, .59, .02); g.add(k); return k; });
    g.scale.setScalar(boy * 1.08); g.position.set(OKUL + x, .14, -1.98 - (i % 2) * .16); kasaba.add(g); return { g, kollar, i };
  });

  /* ---- konfeti ---- */
  const KON = small ? 70 : 140, konfeti = new THREE.InstancedMesh(new THREE.PlaneGeometry(.11, .17), new THREE.MeshBasicMaterial({ side: THREE.DoubleSide }), KON), kp = Array.from({ length: KON }, () => ({ o: 0 })); konfeti.frustumCulled = false; konfeti.visible = false; kp.forEach((_, i) => konfeti.setColorAt(i, new THREE.Color(RENK[i % 6]))); scene.add(konfeti);
  const patlat = (x, y) => { konfeti.visible = true; kp.forEach((p) => Object.assign(p, { o: 1, x: x + (Math.random() - .5) * 2, y, z: .4 + Math.random(), vx: (Math.random() - .5) * 6.5, vy: 4 + Math.random() * 5.5, a: Math.random() * 6, h: 3 + Math.random() * 6 })); };

  /* ---- kitaplar ---- */
  const kenarM = mat({ map: ciz(8, 64, (x) => { for (let i = 0; i < 64; i++) { x.fillStyle = i % 4 < 2 ? '#fdfbf5' : '#d9d3c4'; x.fillRect(0, i, 8, 1); } }) }), kitapG = new THREE.BoxGeometry(1, 4 / 3, .1), kitaplar = new Map();
  const kapakDokusu = async (d) => {
    const asil = $('img', d); if (asil) { const im = new Image(); im.src = asil.currentSrc || asil.src; try { await im.decode(); return ciz(480, 640, (x, w, h) => { const o = Math.max(w / im.naturalWidth, h / im.naturalHeight), a = im.naturalWidth * o, b = im.naturalHeight * o; x.drawImage(im, (w - a) / 2, (h - b) / 2, a, b); }); } catch { /* yüklenemeyen kapak yazıyla çizilir */ } }
    return ciz(480, 640, (x, w, h) => { x.fillStyle = d.dataset.ton || '#2A8BA6'; x.fillRect(0, 0, w, h); x.fillStyle = '#fff'; x.textAlign = 'center'; x.font = `800 58px ${baslik}`; const s = ['']; for (const k of d.dataset.ad.split(' ')) { if (x.measureText(`${s.at(-1)} ${k}`).width > w * .8 && s.at(-1)) s.push(k); else s[s.length - 1] = `${s.at(-1)} ${k}`.trim(); } s.slice(0, 7).forEach((q, i, l) => x.fillText(q, w / 2, h / 2 + (i - (l.length - 1) / 2) * 66 + 20, w * .88)); });
  };
  const nokta = new THREE.Vector3(), yuk = () => [...kitaplar.values()].filter((b) => b.ic);
  // Kitaplar kasaya sığan en büyük boyda, bir ile üç raf arasında dizilir
  function diz(hemen) {
    const l = yuk(), n = l.length, eni = kw - .5, boyu = kh - .42; let iyi = { s: 0, r: 1 }; for (let r = 1; r <= 3; r++) { const s = Math.min(eni / Math.ceil(n / r) - .07, (boyu / r - .1) * .75, 1.2); if (s > iyi.s) iyi = { s, r }; } const { s, r } = iyi, sut = Math.ceil(n / r), kat = boyu / r;
    raflar.forEach((m, i) => { m.visible = n > 0 && i < r - 1; m.position.set(0, .12 + kat * (i + 1), -.05); }); l.forEach((b, i) => { const k = Math.floor(i / sut), bu = Math.min(sut, n - k * sut), v = { x: (i % sut - (bu - 1) / 2) * (eni / Math.max(sut, 3)), y: .17 + kat * (r - 1 - k) + s * 2 / 3, s }; gsap.killTweensOf(b, 'x,y,s'); if (hemen || b.yeni) { Object.assign(b, v); b.yeni = false; } else gsap.to(b, { ...v, duration: .5, ease: 'back.out(1.6)' }); });
  }
  let ucan = 0; const ucus = (n) => { ucan = Math.max(0, ucan + n); kok.classList.toggle('ucus', ucan > 0); };
  const sek = (g = 1) => { yay.v -= 1.5 * g; };
  function kitap(d, on) {
    let b = kitaplar.get(d); if (!b) { if (!on) return; const renk = mat({ color: d.dataset.ton || '#2A8BA6' }), on_ = mat({ color: d.dataset.ton || '#2A8BA6' }), m = yaz(new THREE.Mesh(kitapG, [kenarM, renk, kenarM, kenarM, on_, renk])); m.visible = false; kasa.add(m); b = { d, m, u: 0, x: 0, y: 0, s: .5, nx: 0, ny: 0, nz: 0, ns: 1, f: kitaplar.size }; kitaplar.set(d, b); kapakDokusu(d).then((t) => { on_.map = t; on_.color.set('#ffffff'); on_.emissive.set('#ffffff'); on_.emissiveMap = t; on_.emissiveIntensity = .22; on_.needsUpdate = true; }); }
    b.ic = on; b.yeni = on && b.u < .02; diz(); const hemen = !hazir || s.tx > .01 || !raf; gsap.killTweensOf(b, 'u'); if (b.havada) { b.havada = false; ucus(-1); } if (hemen) { b.u = on ? 1 : 0; return; }
    const q = d.getBoundingClientRect(), r = kok.getBoundingClientRect(); scene.updateMatrixWorld(true); kasa.worldToLocal(nokta.set(ux(q.left - r.left + q.width / 2), uy(q.top - r.top + q.height / 2), 0)); Object.assign(b, { nx: nokta.x, ny: nokta.y, nz: nokta.z, ns: q.width / ppu / k0, havada: true }); ucus(1);
    gsap.to(b, { u: on ? 1 : 0, duration: on ? .95 : .7, ease: on ? 'power1.inOut' : 'power1.out', onComplete: () => { b.havada = false; ucus(-1); if (on) sek(); } }); if (on) { gsap.delayedCall(.7, () => ordek.quack()); }
  }

  /* ---- yerleşim ---- */
  let W = 1, H = 1, ppu = 100, k0 = 1, yarim = 10, kalite = 1, sA = 0, sB = 0, tabanY = 0, olcek = 1, XT = 20; const ux = (px) => (px - W / 2) / ppu, uy = (py) => (H / 2 - py) / ppu;
  function boyut() {
    const r = kok.getBoundingClientRect(), b = yolD.getBoundingClientRect(); if (!r.width || !b.height) return; W = r.width; H = r.height; ppu = H / YUK; yarim = W / ppu / 2; const dar = W <= 1000, kenar = parseFloat(getComputedStyle($('.topluyazi', kok)).paddingLeft) || 20, u = dar ? W / (W < 760 ? 7.3 : Math.max(10.5, W * 4.7 / Math.max(260, innerHeight - 70))) : Math.min(W / 19.4, 116); k0 = u / ppu;
    renderer.setPixelRatio(Math.min(devicePixelRatio || 1, 1.5) * kalite); renderer.setSize(W, H, false); camera.aspect = W / H; camera.updateProjectionMatrix(); Object.assign(isik.shadow.camera, { left: -yarim - 2, right: yarim + 2, top: 9, bottom: -9, near: 1, far: 40 }); isik.shadow.camera.updateProjectionMatrix();
    tabanY = uy(b.top - r.top + b.height * (dar ? .24 : .2)); sA = ux(dar ? W / 2 : kenar + 3.85 * u); olcek = dar ? (W < 760 ? .6 : .82) : 1; sB = ux(dar ? 3.55 * u * olcek + 4 : W * .52); const okulX = ux(dar ? W - 2.55 * u * olcek : W * .82), geri_ = uzak / (uzak - ARKA * k0 * olcek);
    kasaba.position.x = (yarim - sA) / k0 * 1.18 + 2; XT = kasaba.position.x + OKUL - (okulX / geri_ - sB) / (k0 * olcek); boya();
  }

  /* ---- hareketler ---- */
  const s = { tx: 0, T: 0, gir: -15, kapak: 0, far: 0, okul: 0, hiz: 0 }, yay = { y: 0, v: 0 }; let hazir = false, basladi = false, acik = false, iptal = null, kirli = 3; const boya = () => { kirli = 3; };
  const basla = () => { if (basladi || !acik) return; basladi = true; gsap.to(s, { gir: 0, duration: 2.1, ease: 'power2.out', onComplete: () => sek(.9) }); gsap.to(s, { kapak: 1, duration: .9, delay: 1.9, ease: 'back.out(1.4)', onComplete: () => { hazir = true; } }); };
  function gonder() {
    iptal?.(); gsap.killTweensOf(s); hazir = false; s.gir = 0; korna(); ordek.flap(3);
    return new Promise((tamam) => { const ip = gsap.timeline({ onComplete: () => { iptal = null; } }); iptal = () => { ip.kill(); iptal = null; tamam(false); };
      ip.to(s, { kapak: 0, duration: .55, ease: 'power2.in' }).call(() => sek(1.3)).to(s, { far: 1, duration: .25 }, '<').to(s, { tx: XT, T: 1, duration: 4.4, ease: 'power2.inOut' }, '+=.1').to(s, { okul: 1, duration: .7 }, '-=.9').to(s, { far: 0, duration: .4 }).call(() => { ordek.quack(); ordek.wave(); patlat(ux(W * .8), tabanY + 1.4); tamam(true); }, null, '<').to(s, { kapak: 1, duration: .9, ease: 'back.out(1.4)' }, '<'); });
  }
  function geri() { iptal?.(); gsap.killTweensOf(s); hazir = false; gsap.timeline({ onComplete: () => { hazir = true; } }).to(s, { kapak: 0, far: 0, okul: 0, duration: .35 }).to(s, { tx: 0, T: 0, duration: 1.5, ease: 'power2.inOut' }).to(s, { kapak: 1, duration: .8, ease: 'back.out(1.4)' }); if (!acik) gsap.getTweensOf(s).forEach((q) => q.parent?.progress(1)); }

  /* ---- döngü ---- */
  let raf = 0, son = 0, t = 0, kare = 0, fps = [], kirp = 2, onceki = -15, gorunuyor = false;
  function adimla(now) {
    raf = requestAnimationFrame(adimla); if (erken(now, son)) return; const gecen = son ? now - son : 16, dt = Math.min(.04, gecen / 1000); son = now; t += dt; kare++; kirli--;
    fps.push(gecen); if (fps.length > 90) { const m = [...fps].sort((a, b) => a - b)[45]; fps.length = 0; if (m > 25 && kalite > .75) { kalite -= .15; boyut(); } }
    const T = yumusak(s.T), k = k0 * lerp(1, olcek, T), x = s.tx + s.gir, hiz = (x - onceki) / Math.max(dt, .001); onceki = x; const h = clamp(hiz / 9, -1, 1); s.hiz += (h - s.hiz) * .12;
    dunya.scale.setScalar(k); dunya.position.set(lerp(sA, sB, T) - s.tx * k, tabanY, 0); yay.v += (-yay.y * 190 - yay.v * 9) * dt; yay.y += yay.v * dt; const git = Math.min(1, Math.abs(s.hiz) * 2);
    kamyon.position.x = x; kamyon.rotation.y = lerp(-.2, -.07, git); govde.position.y = yay.y * .5 + Math.sin(t * 31) * .012 * git + Math.sin(t * 2.2) * .006; govde.rotation.z = yay.v * .006 + (h - s.hiz) * .05; for (const g of tekerler) g.rotation.z = -x / TEKER;
    kapak.rotation.x = -s.kapak * 1.98; kapakM.castShadow = s.kapak < .5; farM.emissiveIntensity = .15 + s.far * 1.1; huzmeM.opacity = s.far * .2; okulM.emissiveIntensity = s.okul;
    for (const b of kitaplar.values()) { const m = b.m; m.visible = b.u > .005; if (!m.visible) continue; const u = b.u, a = Math.sin(u * Math.PI); m.position.set(lerp(b.nx, b.x, u), lerp(b.ny, b.y, u) + a * .9, lerp(b.nz, .12 + (b.f % 2) * .05, u) + a * 1.4); m.scale.setScalar(lerp(b.ns, b.s, u)); m.rotation.set(lerp(-EGIM, -.06, u), (1 - u) * Math.PI * 2 * (u < 1 ? 1 : 0) + (u < 1 ? 0 : .02 * (b.f % 3 - 1)), u < 1 ? a * .25 : 0); m.castShadow = u > .99; }
    if (git > .3 && t > dumanAn) { dumanAn = t + .16; const d = duman[dumanSira++ % duman.length]; d.o = 1; d.m.position.set(x - 3.3, .55, .5); d.m.visible = true; } for (const d of duman) if (d.o > 0) { d.o -= dt * 1.1; d.m.position.y += dt * .7; d.m.position.x -= dt * .5; d.m.scale.setScalar(2.4 - d.o * 1.2); d.m.material.opacity = Math.max(0, d.o) * .75; d.m.visible = d.o > 0; }
    const ba = bayrakG.attributes.position; if (s.T > .4) { for (let i = 0; i < ba.count; i++) ba.array[i * 3 + 2] = Math.sin(t * 5 - bayrakX[i * 3] * 7) * .08 * bayrakX[i * 3]; ba.needsUpdate = true; }
    for (const c of cocuklar) { const o = s.okul, zip = Math.abs(Math.sin(t * 5 + c.i * 1.1)) * .16 * o; c.g.position.y = .14 + zip; c.g.visible = s.T > .3; c.kollar[1].rotation.z = lerp(.25, 2.65 + Math.sin(t * 9 + c.i) * .35, o); c.kollar[0].rotation.z = lerp(-.25, c.i % 2 ? -2.65 - Math.sin(t * 9 + c.i) * .35 : -.4, o); c.g.rotation.y = -.35 * o; }
    ordek.look(-.55 * (1 - git) + Math.sin(t * .7) * .25, .03); if (t > kirp) { ordek.blink(); kirp = t + 2 + Math.random() * 3; } ordek.root.position.y = 1.36 + Math.sin(t * 31) * .008 * git;
    if (konfeti.visible) { let var_ = false; kp.forEach((p, i) => { if (p.o) { var_ = true; p.vy = Math.max(p.vy - 7.5 * dt, -2.6); p.vx *= 1 - dt * .8; p.x += p.vx * dt; p.y += p.vy * dt; if (p.y < -YUK / 2 - 1) p.o = 0; gec.position.set(p.x, p.y, p.z); gec.rotation.set(t * p.h, t * p.h * .6, p.a); } gec.scale.setScalar(p.o ? 1 : .0001); gec.updateMatrix(); konfeti.setMatrixAt(i, gec.matrix); }); konfeti.instanceMatrix.needsUpdate = true; konfeti.visible = var_; }
    renderer.shadowMap.needsUpdate = kare % 2 === 0 || kirli > 0; renderer.render(scene, camera);
  }
  const isle = () => { const calis = acik && gorunuyor && !document.hidden; if (calis && !raf) { son = 0; fps.length = 0; boya(); raf = requestAnimationFrame(adimla); } else if (!calis && raf) { cancelAnimationFrame(raf); raf = 0; } };
  boyut(); await hazirla(renderer, scene, camera); new IntersectionObserver((es) => { gorunuyor = es.at(-1).isIntersecting; isle(); }).observe(kok); document.addEventListener('visibilitychange', isle); new ResizeObserver(boyut).observe(kok); document.fonts.ready.then(boyut);
  let gorundu = false; new IntersectionObserver((e, io) => { if (e.some((q) => q.isIntersecting)) { io.disconnect(); gorundu = true; basla(); } }, { rootMargin: `0px 0px ${W > 1000 ? 220 : 0}px 0px`, threshold: .04 }).observe($('.yolda', kok));
  return {
    kitap, gonder, geri, yuk: () => sek(.45), ac(on) { if (acik === on) return; acik = on; if (on) { boyut(); if (gorundu) basla(); } isle(); },
    durum: () => ({ hazir, basladi, acik, tx: +s.tx.toFixed(2), XT: +XT.toFixed(2), kapak: +s.kapak.toFixed(2), yuk: yuk().length, ucan, kalite, bitki: bitkiler.length, ucgen: renderer.info.render.triangles, cagri: renderer.info.render.calls }),
  };
}
