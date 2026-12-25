// Blog girişindeki dergi köşkü: baykuş satıcı, Vakvak müşteri. Askılarda blogdaki öteki yazıların gerçek kapakları durur; basınca yazı açılır.
// En yeni yazının dergisi sayfanın kendi bağlantısıdır (.tezgah), sahne yalnız çevresini çizer.
import * as THREE from 'three';
import { cizici, erken, hazirla } from './cizim.js';
import gsap from 'gsap';
import { aletler } from './arac.js';
import { makeDuck } from './duck.js';

const FOV = 24, EN = 9.2, YER = .7, EGIM = .1, PI = Math.PI, clamp = THREE.MathUtils.clamp, lerp = THREE.MathUtils.lerp;

export async function createKosk(kanvas, yer, alan, { tabela, dergiler }) {
  const small = innerWidth < 760, baslik = getComputedStyle(document.documentElement).getPropertyValue('--baslik') || 'sans-serif';
  const renderer = cizici({ canvas: kanvas, antialias: true, alpha: true, powerPreference: 'high-performance' }); renderer.shadowMap.enabled = true; renderer.shadowMap.type = THREE.PCFShadowMap; renderer.shadowMap.autoUpdate = false;
  const scene = new THREE.Scene(), camera = new THREE.PerspectiveCamera(FOV, 1, 1, 90); scene.add(new THREE.HemisphereLight('#eceaff', '#d69c90', 2.1));
  const isik = new THREE.DirectionalLight('#ffe2c4', 1.75); isik.position.set(-5, 9, 12); isik.castShadow = true; isik.shadow.mapSize.setScalar(small ? 1024 : 2048); Object.assign(isik.shadow.camera, { left: -7, right: 7, top: 8, bottom: -4, near: 1, far: 34 }); isik.shadow.bias = -.0007; isik.shadow.normalBias = .025; isik.shadow.radius = 5; scene.add(isik);
  const lamba = new THREE.PointLight('#FFC765', 9, 7, 1.5); lamba.position.set(.9, 3.5, 1); const dunya = new THREE.Group(); dunya.rotation.x = EGIM; dunya.add(lamba); scene.add(dunya);
  const alet = await aletler(renderer, ['ordek']), { mat, karis, ciz, blok, silindir, yuvar, kalin, yaz, kagit, resim, resimD: [ordekR] } = alet;
  const k = (color, o) => mat({ color, map: kagit, ...o }), krem = k('#FFF1D6'), mercan = k('#F2674A'), sari = k('#FFB900'), lacivert = k('#2B376E'), turkuaz = k('#3DA5B8'), koyuTur = k('#2C8397'), ahsap = k('#C98A4E'), beyaz = mat({ color: '#FFFDF6' });
  const zemin = new THREE.Mesh(new THREE.PlaneGeometry(40, 8), new THREE.ShadowMaterial({ color: '#3A1E4A', opacity: .34 })); zemin.rotation.x = -PI / 2; zemin.position.z = 1; zemin.receiveShadow = true; dunya.add(zemin);

  /* ---- gövde: ayaklık, tezgâh, içerisi, direkler ---- */
  const G = 5.3, D = 1.7, TZ = 1.24; dunya.add(blok(G + .3, .14, D + .3, lacivert, 0, .07, 0), blok(G, 1.05, D, turkuaz, 0, .66, 0));
  for (let i = 0; i < 5; i++) { const p = kalin(yuvar(.88, .72, .1), .03, i % 2 ? sari : krem, .025); p.position.set((i - 2) * 1.04, .66, D / 2 + .02); dunya.add(p); const n = i % 2 ? '#F2674A' : '#3DA5B8', m = kalin(yildiz(.23, .115), .02, k(n), .015); m.position.set((i - 2) * 1.04, .66, D / 2 + .1); m.rotation.z = .2 * (i - 2); dunya.add(m); }
  dunya.add(blok(G + .42, .13, D + .62, ahsap, 0, TZ, .12), blok(G + .46, .05, D + .66, sari, 0, TZ - .08, .12));
  function yildiz(r, q) { const s = new THREE.Shape(); for (let i = 0; i < 10; i++) { const a = PI / 2 + i * PI / 5, d = i % 2 ? q : r; s[i ? 'lineTo' : 'moveTo'](Math.cos(a) * d, Math.sin(a) * d); } s.closePath(); return s; }
  const RENK = ['#FFB900', '#F2674A', '#3DA5B8', '#7C5CB8', '#5CB878', '#FF8FA3'];
  const ici = ciz(1060, 660, (x, w, h) => {
    const g = x.createRadialGradient(w * .6, h * .15, 40, w * .5, h * .5, w * .62); g.addColorStop(0, '#FFDF9A'); g.addColorStop(.55, '#E9A860'); g.addColorStop(1, '#B9713F'); x.fillStyle = g; x.fillRect(0, 0, w, h); let q = 11; const r = () => (q = (q * 16807) % 2147483647) / 2147483647;
    for (let s = 0; s < 3; s++) { const y = 206 + s * 205; for (let a = 24; a < w - 100;) { const dergi = r() > .45, e = dergi ? 92 : 20 + r() * 16, b = dergi ? 122 : 88 + r() * 36, c = RENK[Math.floor(r() * 6)]; x.fillStyle = c; x.beginPath(); x.roundRect(a, y - b, e, b, 5); x.fill(); if (dergi) { x.fillStyle = '#FFFDF6'; x.fillRect(a + 8, y - b + 10, e - 16, 16); x.beginPath(); x.arc(a + e / 2, y - b / 2 + 12, 25, 0, 7); x.fill(); x.fillStyle = '#0002'; x.fillRect(a, y - b, 5, b); } else { x.fillStyle = '#ffffff77'; x.fillRect(a + 4, y - b + 14, e - 8, 6); } a += e + (dergi ? 13 : 3); } x.fillStyle = '#8A5427'; x.fillRect(0, y, w, 15); x.fillStyle = '#0003'; x.fillRect(0, y + 15, w, 10); }
  });
  const TAVAN = 4.55, arka = new THREE.Mesh(new THREE.PlaneGeometry(G - .1, TAVAN - TZ), mat({ map: ici, emissive: '#FFD08A', emissiveMap: ici, emissiveIntensity: .3 })); arka.position.set(0, (TAVAN + TZ) / 2, -D / 2 + .08); arka.receiveShadow = true; dunya.add(arka, blok(G, TAVAN - TZ, .1, koyuTur, 0, (TAVAN + TZ) / 2, -D / 2));
  for (const y of [-1, 1]) dunya.add(blok(.12, TAVAN - TZ, D - .1, k('#E9A860'), y * (G / 2 - .06), (TAVAN + TZ) / 2, 0), blok(.2, TAVAN - TZ + .1, .2, beyaz, y * (G / 2 - .08), (TAVAN + TZ) / 2, D / 2 - .06));
  dunya.add(blok(G + .3, .34, D + .24, turkuaz, 0, TAVAN + .12, 0), blok(G + .5, .1, D + .44, sari, 0, TAVAN + .33, 0));

  /* ---- tente: çizgili, ucu yarım daire dilimli ---- */
  const N = 11, te = (G + .7) / N, tente = new THREE.Group(); tente.position.set(0, TAVAN + .06, D / 2 + .06); dunya.add(tente);
  const dilim = new THREE.Shape(); dilim.absarc(0, 0, te / 2, PI, 2 * PI, false); dilim.closePath(); const uclar = [];
  for (let i = 0; i < N; i++) { const m = i % 2 ? krem : mercan, x = (i - (N - 1) / 2) * te, s = blok(te, .06, 1.12, m, x, -.26, .46); s.rotation.x = .52; const u = kalin(dilim, .03, m, .012); u.position.set(x, -.53, .94); tente.add(s, u); uclar.push(u); }

  /* ---- tabela ---- */
  const levha = kalin(yuvar(4.1, .78, .3), .1, sari, .04); levha.position.set(0, TAVAN + .86, .3); const cer = kalin(yuvar(4.32, .98, .38), .08, lacivert, .03); cer.position.set(0, TAVAN + .86, .2); dunya.add(cer, levha);
  const yazi = new THREE.Mesh(new THREE.PlaneGeometry(3.86, .66), mat({ transparent: true, map: ciz(1236, 212, (x, w, h) => { x.fillStyle = '#17203A'; x.textAlign = 'center'; x.textBaseline = 'middle'; x.font = `800 118px ${baslik}`; x.fillText(tabela, w / 2, h / 2 + 8, w - 40); }) })); yazi.position.set(0, TAVAN + .86, .47); dunya.add(yazi);

  /* ---- ampuller ---- */
  const isiltiD = ciz(128, 128, (x) => { const g = x.createRadialGradient(64, 64, 2, 64, 64, 64); g.addColorStop(0, '#FFE9A8'); g.addColorStop(.25, '#FFD35A99'); g.addColorStop(1, '#FFB90000'); x.fillStyle = g; x.fillRect(0, 0, 128, 128); });
  const ampuller = [], ampG = new THREE.SphereGeometry(.085, 16, 12); const amp = (x, y, z, b = .62) => { const m = new THREE.Mesh(ampG, mat({ color: '#FFF0BE', emissive: '#FFC94A', emissiveIntensity: .9 })), h = new THREE.Sprite(new THREE.SpriteMaterial({ map: isiltiD, transparent: true, depthWrite: false, opacity: .8 })); h.scale.setScalar(b); m.position.set(x, y, z); h.position.set(x, y, z + .05); dunya.add(m, h); ampuller.push({ m, h, b, f: ampuller.length * 1.7 }); };
  for (let i = 0; i < 9; i++) amp((i - 4) * .47, TAVAN + 1.37 - .06 * Math.abs(i - 4) ** 1.2 * .35, .34, .5);
  for (const x of [-1.05, .9]) { dunya.add(blok(.03, .5, .03, lacivert, x, TAVAN - .3, .3)); const a = yaz(new THREE.Mesh(new THREE.ConeGeometry(.3, .24, 28, 1, true), new THREE.MeshLambertMaterial({ color: '#F2674A', side: THREE.DoubleSide }))); a.position.set(x, TAVAN - .6, .3); dunya.add(a); amp(x, TAVAN - .73, .3, 1.5); }
  await new Promise((r) => setTimeout(r));

  /* ---- yan askılar ve asılı dergiler ---- */
  const dergiG = new THREE.BoxGeometry(1.02, 1.34, .05), asili = [], bosluk = [['#7C5CB8', 0], ['#FFB900', 1], ['#5CB878', 2], ['#F2674A', 0]];
  const kapakCiz = (d, i, im) => (x, w, h) => {
    x.fillStyle = d?.ton || bosluk[i][0]; x.fillRect(0, 0, w, h);
    if (im) { const o = Math.max(w / im.naturalWidth, h / im.naturalHeight), p = im.naturalWidth * o, q = im.naturalHeight * o; x.drawImage(im, (w - p) / 2, (h - q) * .4, p, q); }
    else { x.fillStyle = '#ffffff40'; x.beginPath(); x.arc(w / 2, h * .56, w * .33, 0, 7); x.fill(); x.fillStyle = '#FFFDF6'; const cx = w / 2, cy = h * .56, s = i % 3; x.beginPath(); if (s === 0) for (let j = 0; j < 10; j++) { const a = -PI / 2 + j * PI / 5, r = j % 2 ? w * .11 : w * .24; x.lineTo(cx + Math.cos(a) * r, cy + Math.sin(a) * r); } else if (s === 1) { x.arc(cx, cy, w * .22, .7, 5.2); x.arc(cx + w * .1, cy - w * .04, w * .18, 5, .9, true); } else { x.moveTo(cx, cy + w * .2); x.bezierCurveTo(cx - w * .4, cy - w * .06, cx - w * .14, cy - w * .3, cx, cy - w * .1); x.bezierCurveTo(cx + w * .14, cy - w * .3, cx + w * .4, cy - w * .06, cx, cy + w * .2); } x.fill(); }
    x.fillStyle = '#FFFDF6'; x.fillRect(0, 0, w, h * .14); x.fillStyle = d?.serit || '#FFB900'; x.fillRect(w * .07, h * .045, w * .46, h * .05); x.fillStyle = '#17203A55'; x.fillRect(w * .62, h * .05, w * .3, h * .035);
    if (d?.ad) { x.font = `800 ${w * .105}px ${baslik}`; const l = ['']; for (const s of d.ad.split(/\s+/)) { const a = `${l.at(-1)} ${s}`.trim(); if (x.measureText(a).width > w * .86 && l.at(-1)) l.push(s); else l[l.length - 1] = a; } const sat = l.slice(0, 3), b = sat.length * w * .125 + w * .1; x.fillStyle = `#${karis(d.ton || '#3DA5B8', '#0b1a3a', .62).getHexString()}`; x.fillRect(0, h - b, w, b); x.fillStyle = '#fff'; x.textBaseline = 'top'; sat.forEach((s, j) => x.fillText(j === 2 && l.length > 3 ? `${s}…` : s, w * .07, h - b + w * .05 + j * w * .125, w * .88)); }
    x.fillStyle = '#0c173330'; x.fillRect(w * .035, 0, w * .012, h);
  };
  for (const y of [-1, 1]) {
    const kanat = new THREE.Group(); kanat.position.set(y * (G / 2 + .06), 0, .7); kanat.rotation.y = -y * .36; dunya.add(kanat); const cx = y * .78;
    kanat.add(blok(1.42, 3.5, .1, y < 0 ? k('#54479A') : k('#54479A'), cx, 2.05, 0), blok(1.56, .12, .18, sari, cx, 3.84, .02), blok(1.56, .12, .18, sari, cx, .3, .02), blok(.12, 3.6, .16, sari, cx - .74, 2.06, .02), blok(.12, 3.6, .16, sari, cx + .74, 2.06, .02));
    for (const s of [0, 1]) {
      const i = asili.length, d = dergiler[i], g = new THREE.Group(); g.position.set(cx, 3.62 - s * 1.7, .14); const cizgi = blok(1.2, .035, .035, beyaz, cx, 3.63 - s * 1.7, .1); kanat.add(cizgi, g);
      const t = ciz(306, 402, kapakCiz(d, i)), on = mat({ map: t, emissive: '#ffffff', emissiveMap: t, emissiveIntensity: .12 }), m = yaz(new THREE.Mesh(dergiG, [beyaz, beyaz, beyaz, beyaz, on, beyaz])); m.position.set(0, -.75, .02); g.add(m); for (const u of [-.3, .3]) g.add(blok(.07, .2, .1, ahsap, u, -.06, .04));
      const a = { g, m, d, f: i * 1.9, it: 0, v: 0, x: 0, b: 0 }; m.userData.a = a; asili.push(a);
      if (d?.resim) { const im = new Image(); im.src = d.resim; im.decode().then(() => { kapakCiz(d, i, im)(t.image.getContext('2d'), 306, 402); t.needsUpdate = true; boya(); }).catch(() => {}); }
    }
  }

  /* ---- baykuş: şapkalı satıcı ---- */
  const bay = new THREE.Group(), mor = k('#8A5CB0'), koyuMor = k('#6B3C86'), top = (r, m, x, y, z, sx = 1, sy = 1, sz = 1, p = bay) => { const s = yaz(new THREE.Mesh(new THREE.SphereGeometry(r, 32, 24), m)); s.position.set(x, y, z); s.scale.set(sx, sy, sz); p.add(s); return s; }; bay.position.set(1.42, TZ + .06, .28); dunya.add(bay);
  top(.72, mor, 0, .72, 0, 1, 1.16, .8); const karin = top(.5, k('#FFD9DC'), 0, .55, .3, .96, 1.08, .62); karin.castShadow = false; for (let s = 0; s < 3; s++) for (let i = 0; i < 4 - s % 2; i++) { const p = top(.105, k('#F2979B'), (i - (3 - s % 2) / 2) * .2, .74 - s * .2, .585 - Math.abs(i - (3 - s % 2) / 2) * .035 - (s === 2 ? .015 : 0), 1, .55, .3); p.castShadow = false; }
  const kafa = new THREE.Group(); kafa.position.set(0, 1.3, .04); bay.add(kafa); top(.66, mor, 0, .1, 0, 1.12, .84, .84, kafa); for (const y of [-1, 1]) { const c = yaz(new THREE.Mesh(new THREE.ConeGeometry(.2, .5, 20), mor)); c.position.set(y * .52, .58, 0); c.rotation.z = -y * .42; kafa.add(c); }
  const parlak = mat({ color: '#10151f' }), gozler = [-1, 1].map((y) => { const g = new THREE.Group(); g.position.set(y * .29, .13, .46); g.rotation.y = y * .2; kafa.add(g); const disk = (r, m, z) => { const c = silindir(r, .06, m, 36); c.position.z = z; c.castShadow = false; g.add(c); return c; }; disk(.31, sari, .03); disk(.245, beyaz, .07); const b = new THREE.Group(); b.position.z = .12; const c = silindir(.14, .05, parlak, 30); c.castShadow = false; const i = new THREE.Mesh(new THREE.CircleGeometry(.05, 18), new THREE.MeshBasicMaterial({ color: '#fff' })); i.position.set(.045, .055, .03); b.add(c, i); g.add(b); return { g, b }; });
  const gaga = yaz(new THREE.Mesh(new THREE.ConeGeometry(.1, .24, 4), k('#FF9A1F'))); gaga.position.set(0, -.08, .62); gaga.rotation.x = PI - .3; kafa.add(gaga);
  const kanatB = [-1, 1].map((y) => { const g = new THREE.Group(); g.position.set(y * .66, 1.0, .08); bay.add(g); top(.34, koyuMor, y * .05, -.36, .04, .42, 1.3, .8, g); return g; });
  const sapka = new THREE.Group(); sapka.position.set(0, .56, .04); sapka.rotation.set(-.1, 0, .07); kafa.add(sapka); const kubbe = yaz(new THREE.Mesh(new THREE.SphereGeometry(.44, 30, 16, 0, 2 * PI, 0, PI / 2), mercan)); kubbe.scale.set(1, .74, 1); const bant = yaz(new THREE.Mesh(new THREE.CylinderGeometry(.45, .45, .1, 32), lacivert)), sip = yaz(new THREE.Mesh(new THREE.CylinderGeometry(.36, .36, .05, 30), lacivert)); sip.position.set(0, -.04, .3); sip.rotation.x = .16; top(.06, sari, 0, .34, 0, 1, 1, 1, sapka); sapka.add(kubbe, bant, sip);

  /* ---- tezgâhın üstündekiler, yerdekiler ---- */
  const deste = (x, y, z, n, w, a = 0) => { const g = new THREE.Group(); for (let i = 0; i < n; i++) { const b = blok(w, .065, w * .74, k(RENK[(i * 2 + n) % 6]), (i % 2) * .03, .035 + i * .068, 0); b.rotation.y = (i % 3 - 1) * .05; g.add(b); } g.position.set(x, y, z); g.rotation.y = a; dunya.add(g); return g; };
  deste(2.24, TZ + .06, .72, 4, .56, -.2); const yigin = deste(-3.12, 0, 1.75, 8, 1.02, .22); yigin.add(blok(.06, .57, .8, beyaz, .01, .28, 0), blok(1.07, .57, .06, beyaz, .01, .28, 0));
  const saksi = yaz(new THREE.Mesh(new THREE.CylinderGeometry(.27, .19, .42, 26), mercan)); saksi.position.set(3.72, .21, 1.35); dunya.add(saksi); [[0, .74, .34], [-.22, .58, .25], [.22, .6, .26]].forEach(([x, y, r], i) => { const m = yaz(new THREE.Mesh(new THREE.SphereGeometry(r, 22, 16), k(i ? '#4F9A5B' : '#5CB878'))); m.position.set(3.72 + x, y, 1.35); dunya.add(m); });
  await new Promise((r) => (window.requestIdleCallback || setTimeout)(r, { timeout: 400 }));
  const ordek = makeDuck({ detail: .72 }), ord = new THREE.Group(); ord.add(ordek.root); ordek.root.scale.setScalar(.5); ordek.root.position.y = .04; ord.position.set(2.5, .02, 2.15); ord.rotation.y = PI * .82; dunya.add(ord); ordek.root.traverse((o) => { o.userData.ordek = true; });

  /* ---- görüntü ---- */
  let kalite = 1, W = 0, H = 0, kirli = 3; const boya = () => { kirli = 3; };
  function boyut() {
    const c = kanvas.getBoundingClientRect(), y = yer.getBoundingClientRect(); if (!c.width || !y.width) return; const birim = y.width / EN, dpr = Math.min(devicePixelRatio || 1, 1.5) * kalite, uzak = c.height / birim / 2 / Math.tan(FOV * PI / 360);
    if (W !== c.width || H !== c.height || renderer.getPixelRatio() !== dpr) { W = c.width; H = c.height; renderer.setPixelRatio(dpr); renderer.setSize(W, H, false); }
    // Sayfadaki kutunun ortası sahnenin sıfır noktasıdır: kamera kaymaz, görüntü kayar; köşk hep karşıdan görünür
    camera.aspect = W / H; camera.far = uzak + 40; camera.position.set(0, 0, uzak); const kx = (y.left + y.width / 2 - c.left - c.width / 2), ky = c.top + c.height / 2 - (y.bottom - YER * birim); camera.setViewOffset(W, H, -kx, 0, W, H); dunya.position.set(0, ky / birim, 0); camera.updateProjectionMatrix(); boya();
  }
  const ciziyor = () => renderer.render(scene, camera);

  /* ---- fare: gözler bakar, dergiler sallanır, basınca yazı açılır ---- */
  const f = { x: 0, y: 0 }, isin = new THREE.Raycaster(), hedefler = [...asili.map((a) => a.m), ordek.root], b2 = new THREE.Vector2(); let ustunde = null, sevinc = 0;
  const bul = (e) => { const c = kanvas.getBoundingClientRect(); b2.set((e.clientX - c.left) / c.width * 2 - 1, 1 - (e.clientY - c.top) / c.height * 2); isin.setFromCamera(b2, camera); const h = isin.intersectObjects(hedefler, true)[0]?.object; return h ? h.userData.a?.d ? h.userData.a : h.userData.ordek ? 'ordek' : null : null; };
  const vak = () => { ordek.quack(); ordek.hop(.35); ordek.flap(2); };
  alan.addEventListener('pointermove', (e) => { if (!raf) return; const y = yer.getBoundingClientRect(); f.x = clamp((e.clientX - y.left - y.width * .65) / (y.width * .5), -1, 1); f.y = clamp((e.clientY - y.top - y.height * .5) / (y.height * .5), -1, 1); const u = e.target === kanvas ? bul(e) : null; if (u !== ustunde) { ustunde = u; if (u?.g) u.v += 1.6; alan.classList.toggle('tikla', !!u); kanvas.title = u?.d?.ad || ''; } }, { passive: true });
  alan.addEventListener('pointerleave', () => { f.x = f.y = 0; ustunde = null; alan.classList.remove('tikla'); });
  kanvas.addEventListener('click', (e) => { if (!raf) return; const u = bul(e); if (u === 'ordek') vak(); else if (u) location.assign(u.d.adres); });

  /* ---- döngü ---- */
  let raf = 0, son = 0, t = 0, kare = 0, fps = [], kirp = 2, ruzgar = 1.2, acik = false, gorunur = false, vakti = 5;
  function sahne(dt) {
    sevinc += ((acil ? 1 : 0) - sevinc) * Math.min(1, dt * 6);
    for (const a of asili) { a.v += (-a.x * 46 - a.v * 2.4 + Math.sin(t * ruzgar + a.f) * .5) * dt; a.x += a.v * dt; a.b += ((ustunde === a ? 1 : 0) - a.b) * Math.min(1, dt * 9); a.g.rotation.z = a.x * .16; a.g.rotation.x = -a.b * .16; a.m.position.z = .02 + a.b * .14; }
    for (const [i, u] of uclar.entries()) u.rotation.x = Math.sin(t * 1.7 + i * .55) * .09;
    for (const a of ampuller) { const p = .82 + Math.sin(t * 1.9 + a.f) * .1 + sevinc * .25; a.m.material.emissiveIntensity = p; a.h.scale.setScalar(a.b * (.92 + p * .14)); a.h.material.opacity = .72 * p; } lamba.intensity = 9 + Math.sin(t * 1.9) * .5 + sevinc * 4;
    const bx = lerp(f.x, -.9, sevinc), by = lerp(f.y, .35, sevinc); for (const g of gozler) { g.b.position.x += (bx * .085 - g.b.position.x) * Math.min(1, dt * 8); g.b.position.y += (-by * .07 - g.b.position.y) * Math.min(1, dt * 8); }
    kafa.rotation.y += (bx * .4 - kafa.rotation.y) * Math.min(1, dt * 5); kafa.rotation.z = Math.sin(t * .8) * .03 - sevinc * .1; bay.position.y = TZ + .06 + Math.abs(Math.sin(t * 5)) * .08 * sevinc; bay.scale.y = 1 + Math.sin(t * 2) * .012;
    kanatB[0].rotation.z = -.12 - sevinc * (1.55 + Math.sin(t * 11) * .3); kanatB[1].rotation.z = .12 + Math.sin(t * 1.3) * .05;
    if (t > kirp) { gsap.fromTo(gozler.map((g) => g.g.scale), { y: 1 }, { y: .08, duration: .08, yoyo: true, repeat: 1 }); ordek.blink(); kirp = t + 2.4 + Math.random() * 3; }
    ordek.look(-.25 + Math.sin(t * .6) * .35, .16 + Math.sin(t * .9) * .05); if (t > vakti) { ordek.hop(.18); vakti = t + 7 + Math.random() * 5; }
  }
  let acil = false;
  function adimla(now) {
    raf = requestAnimationFrame(adimla); if (erken(now, son)) return; const gecen = son ? now - son : 16, dt = Math.min(.04, gecen / 1000); son = now; t += dt; kare++; kirli--;
    fps.push(gecen); if (fps.length > 90) { const m = [...fps].sort((a, b) => a - b)[45]; fps.length = 0; if (m > 25 && kalite > .7) { kalite -= .15; boyut(); } }
    sahne(dt); renderer.shadowMap.needsUpdate = kare % 2 === 0 || kirli > 0; ciziyor();
  }
  const isle = () => { const calis = acik && gorunur && !document.hidden; if (calis && !raf) { son = 0; fps.length = 0; boya(); raf = requestAnimationFrame(adimla); } else if (!calis && raf) { cancelAnimationFrame(raf); raf = 0; } };
  new IntersectionObserver((es) => { gorunur = es.at(-1).isIntersecting; isle(); }).observe(kanvas); document.addEventListener('visibilitychange', isle); const ro = new ResizeObserver(() => { boyut(); if (!raf) { renderer.shadowMap.needsUpdate = true; ciziyor(); } }); ro.observe(kanvas); ro.observe(yer);
  boyut(); sahne(0); await hazirla(renderer, scene, camera); renderer.shadowMap.needsUpdate = true; ciziyor();
  return {
    ac(on) { if (acik === on) return; acik = on; if (on) boyut(); isle(); }, sevin(on) { acil = on; if (on && raf) { for (const a of asili) a.v += .5; ordek.flap(1); } },
    // Hareketsiz resim için: yazısız tabela ve boş kapaklarla
    resim() { yazi.visible = false; sahne(0); renderer.shadowMap.needsUpdate = true; ciziyor(); const r = kanvas.toDataURL('image/png'); yazi.visible = true; return r; },
    yerler: () => asili.map((a) => { const v = a.m.getWorldPosition(new THREE.Vector3()).project(camera), c = kanvas.getBoundingClientRect(); return { x: c.left + (v.x + 1) / 2 * c.width, y: c.top + (1 - v.y) / 2 * c.height, adres: a.d?.adres }; }),
    durum: () => ({ acik, calisiyor: !!raf, kalite, ucgen: renderer.info.render.triangles }),
  };
}
