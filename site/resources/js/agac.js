// Yazarlar ve çizerler sayfasındaki hikâye ağacı. Evlerin yeri sayfadaki listeden (.agacev .ev) gelir; 100 piksel = 1 birim.
// Kamera paralel bakar: ağaç ne kadar uzarsa uzasın her ev aynı açıdan görünür. Tuval ekrandan biraz uzundur, sayfa kaydıkça yerini değiştirir.
import * as THREE from 'three';
import { cizici, erken, hazirla } from './cizim.js';
import gsap from 'gsap';
import { aletler } from './arac.js';
import { EV, EV_EN, ISIMA, KOL, PEN, dalGeometrisi, evGeometrisi, kemer, kureCiz, kureYeri, rastgele, yaprakGeometrisi } from './agac-parca.js';
import { makeDuck } from './duck.js';
import { $, $$ } from './ortak.js';

const P = 100, EGIM = .2, CE = Math.cos(EGIM), SE = Math.sin(EGIM), PI = Math.PI, clamp = THREE.MathUtils.clamp, lerp = THREE.MathUtils.lerp;

export async function createAgac(kok) {
  const tuval = $('canvas', kok), govdeD = $('.agacgovde', kok), basD = $('.agacbas', kok), linkler = $$('.agacev', kok), small = innerWidth < 760;
  const renderer = cizici({ canvas: tuval, antialias: true, alpha: true, powerPreference: 'high-performance' }); renderer.shadowMap.enabled = true; renderer.shadowMap.type = THREE.PCFShadowMap; renderer.shadowMap.autoUpdate = false;
  const scene = new THREE.Scene(), camera = new THREE.OrthographicCamera(-1, 1, 1, -1, 1, 80); camera.position.set(0, SE * 40, CE * 40); camera.lookAt(0, 0, 0);
  scene.add(new THREE.HemisphereLight('#dfe3ff', '#8f7fc0', 2)); const ay = new THREE.DirectionalLight('#fff0d6', 1.9); ay.castShadow = true; ay.shadow.mapSize.setScalar(small ? 1024 : 2048); ay.shadow.bias = -.0009; ay.shadow.normalBias = .03; ay.shadow.radius = 4; scene.add(ay, ay.target);
  const alet = await aletler(renderer, ['cicek', 'mantar']), { mat, yaz, doku, ciz, blok, kagit, resimD: [cicekR, mantarR] } = alet;
  const evM = mat({ vertexColors: true, map: kagit }), yaprakM = mat({ vertexColors: true, side: THREE.DoubleSide }), kabuk = ciz(256, 256, (x) => { x.fillStyle = '#9A6A45'; x.fillRect(0, 0, 256, 256); if (kagit) { x.globalCompositeOperation = 'multiply'; x.drawImage(kagit.image, 0, 0, 256, 256); x.globalCompositeOperation = 'source-over'; } const r = rastgele(5); for (let i = 0; i < 26; i++) { x.strokeStyle = i % 3 ? '#6f4527aa' : '#c08a5d88'; x.lineWidth = 2 + r() * 5; x.beginPath(); const a = r() * 256; x.moveTo(a, -10); x.bezierCurveTo(a + 18, 80, a - 18, 170, a, 266); x.stroke(); } }); kabuk.wrapS = kabuk.wrapT = THREE.RepeatWrapping;
  const kabukM = mat({ map: kabuk }), ahsapM = [mat({ color: '#C98A4E', map: kagit }), mat({ color: '#AD7140', map: kagit })], ipM = mat({ color: '#E8CF9E' });
  const isiltiD = ciz(128, 128, (x) => { const g = x.createRadialGradient(64, 64, 2, 64, 64, 64); g.addColorStop(0, '#FFF0BE'); g.addColorStop(.22, '#FFCF6088'); g.addColorStop(1, '#FFB90000'); x.fillStyle = g; x.fillRect(0, 0, 128, 128); });
  const obekler = [1, 2, 3].map((t) => yaprakGeometrisi(t, { sayi: small ? 420 : 700 })), sakinD = {}; await new Promise((r) => setTimeout(r));

  /* ---- evler: aynı görevde ve renkte olanlar aynı örgüyü paylaşır ---- */
  const evG = new Map(), evGeo = (roller, renk) => { const a = roller.join() + renk; if (!evG.has(a)) evG.set(a, evGeometrisi(roller, renk)); return evG.get(a); };
  const duvarD = EV.map((e, i) => ciz(192, 192, (x) => { const g = x.createRadialGradient(96, 70, 8, 96, 90, 130); g.addColorStop(0, '#FFF3C4'); g.addColorStop(.6, '#FFD777'); g.addColorStop(1, '#F0A94A'); x.fillStyle = g; x.fillRect(0, 0, 192, 192); x.fillStyle = '#ffffff44'; if (i % 2) for (let a = 6; a < 192; a += 28) x.fillRect(a, 0, 11, 192); else for (let b = 0; b < 8; b++) for (let a = 0; a < 8; a++) { x.beginPath(); x.arc(a * 26 + (b % 2) * 13, b * 26 + 8, 4.5, 0, 7); x.fill(); } }));
  const kureM = mat({ map: ciz(256, 128, kureCiz), emissive: '#2b5a6a', emissiveIntensity: .4 }), kureG = new THREE.SphereGeometry(1, 26, 18), halkaG = new THREE.TorusGeometry(1.2, .08, 8, 34, PI * 1.2), sariM = mat({ color: '#FFB900' }), duzG = new THREE.PlaneGeometry(1, 1), arkaG = new THREE.PlaneGeometry(.66, .6), zeminG = new THREE.PlaneGeometry(.66, .44).rotateX(-PI / 2);
  const kolG = (() => { const s = new THREE.Shape(); s.absellipse(0, .075, .03, .09, 0, PI * 2); return new THREE.ExtrudeGeometry(s, { depth: .008, bevelEnabled: false, curveSegments: 14 }); })(), elG = new THREE.CylinderGeometry(.034, .034, .014, 20).rotateX(PI / 2), fotoG = (() => { const g = new THREE.ShapeGeometry(kemer(THREE.Shape, PEN.w + .02, PEN.h + .02, PEN.k, 0, 0), 18), p = g.attributes.position, u = g.attributes.uv; for (let i = 0; i < p.count; i++) u.setXY(i, p.getX(i) / (PEN.w + .02) + .5, p.getY(i) / (PEN.h + .02)); return g; })();
  const yukle = async (img) => { const im = new Image(); im.src = img.currentSrc || img.src; await im.decode(); return im; };
  const evler = linkler.map((a, i) => {
    const roller = a.dataset.rol.split(' ').filter(Boolean), renk = +a.dataset.renk, g = new THREE.Group(), don = new THREE.Group(), m = evM.clone(), ic = new THREE.MeshBasicMaterial({ map: duvarD[renk % 4] }); g.add(don); const dis = yaz(new THREE.Mesh(evGeo(roller, renk), m)); don.add(dis); const arka = new THREE.Mesh(arkaG, ic); arka.position.set(0, .34, -.12); const yer = new THREE.Mesh(zeminG, new THREE.MeshBasicMaterial({ color: '#B9794A' })); yer.position.set(0, PEN.y - .012, .02); don.add(arka, yer);
    const hale = new THREE.Sprite(new THREE.SpriteMaterial({ map: isiltiD, ...ISIMA, opacity: .3 })); hale.scale.set(1.5, 1.4, 1); hale.position.set(0, .36, .36); don.add(hale);
    const o = { a, d: $('.ev', a), i, g, don, m, ic, yerM: yer.material, hale, L: .72, one: 0, el: 0, zip: 0, sonuk: false, ustunde: false, faz: i * 1.7, x: 0, y: 0, w: 1, roller, yaw: 0 }, ky = kureYeri(roller);
    if (ky) { const k = new THREE.Group(), s = yaz(new THREE.Mesh(kureG, kureM)), h = new THREE.Mesh(halkaG, sariM); s.rotation.z = -.35; h.rotation.z = -PI * .35; k.scale.setScalar(ky.r); k.position.set(ky.x, ky.y, ky.z); k.add(s, h); don.add(k); o.kure = s; }
    // pencerede: fotoğraf ya da hayvan; hayvanın kolu arkasından kalkar
    const img = $('.evici img', a), foto = a.querySelector('.ev.foto'); yukle(img).then((im) => {
      const t = foto ? doku(im) : (sakinD[img.src] ??= doku(im)), b = new THREE.Group(); b.position.set(0, PEN.y - .005, .1); don.add(b); o.beden = b;
      if (foto) { const h = (PEN.w + .02) / (PEN.h + .02), r = im.naturalWidth / im.naturalHeight; if (r > h) { t.repeat.set(h / r, 1); t.offset.x = (1 - h / r) / 2; } else { t.repeat.set(1, r / h); t.offset.y = (1 - r / h) * .94; } o.yuzM = new THREE.MeshBasicMaterial({ map: t }); b.position.z = .17; b.add(new THREE.Mesh(fotoG, o.yuzM)); }
      else { const k = KOL[a.dataset.sakin] || KOL.ayi, h = k.en * im.naturalHeight / im.naturalWidth; o.yuzM = new THREE.MeshBasicMaterial({ map: t, transparent: true, alphaTest: .05 }); const p = new THREE.Mesh(duzG, o.yuzM); p.scale.set(k.en, h, 1); p.position.y = h / 2; o.kolM = [new THREE.MeshBasicMaterial({ color: k.kol }), new THREE.MeshBasicMaterial({ color: k.el })]; o.kolR = [k.kol, k.el].map((c) => new THREE.Color(c)); const kol = new THREE.Group(), el = new THREE.Mesh(elG, o.kolM[1]); el.position.set(0, .165, .004); kol.add(new THREE.Mesh(kolG, o.kolM[0]), el); kol.position.set(k.omuz[0], k.omuz[1], -.015); kol.rotation.z = PI; o.kol = kol; b.add(kol, p); }
      isikla(o); boya();
    }).catch(() => {});
    a.addEventListener('pointerenter', (e) => { if (e.pointerType === 'mouse') { o.ustunde = true; } }); a.addEventListener('pointerleave', () => { o.ustunde = a.matches(':focus-visible'); }); a.addEventListener('focus', () => { o.ustunde = a.matches(':focus-visible'); }); a.addEventListener('blur', () => { o.ustunde = false; });
    scene.add(g); return o;
  });
  const koyuluk = new THREE.Color('#4C5590'), beyaz = new THREE.Color('#ffffff'), ara = new THREE.Color();
  function isikla(o) { const l = o.L, k = clamp(l / .72, 0, 1); o.m.color.copy(koyuluk).lerp(beyaz, .12 + .88 * k); ara.set('#4A4678').lerp(beyaz, clamp(l * 1.15, 0, 1)); o.ic.color.copy(ara); o.yerM.color.set('#B9794A').multiply(ara); o.yuzM?.color.copy(ara); o.kolM?.forEach((m, i) => m.color.copy(o.kolR[i]).multiply(ara)); o.hale.material.opacity = Math.max(0, l - .3) * .62; }

  /* ---- ördek salıncakta ---- */
  await new Promise((r) => (window.requestIdleCallback || setTimeout)(r, { timeout: 400 }));
  const ordek = makeDuck({ detail: .72 }), salincak = new THREE.Group(), ordekG = new THREE.Group(); ordekG.add(ordek.root); salincak.add(ordekG); scene.add(salincak);

  /* ---- ekrana göre kurulanlar: gövde, dallar, yapraklar, köprüler, fenerler, tepe ---- */
  let W = 1, H = 1, CH = 1, off = 0, kalite = 1, yapi = null, kirli = 3, yaprakli = [], ampuller = [], zeminY = 0, S = 1; const boya = () => { kirli = 3; }, ux = (px) => (px - W / 2) / P, uy = (py) => -py / P / CE;
  const AN = 260, hP = new Float32Array(AN * 3), hR = new Float32Array(AN * 3), haleG = new THREE.BufferGeometry(); haleG.setAttribute('position', new THREE.BufferAttribute(hP, 3)); haleG.setAttribute('color', new THREE.BufferAttribute(hR, 3)); const haleM = new THREE.PointsMaterial({ map: isiltiD, vertexColors: true, ...ISIMA, sizeAttenuation: false, size: 40 }), haleler = new THREE.Points(haleG, haleM); haleler.frustumCulled = false; haleler.renderOrder = 4; scene.add(haleler);
  const BN = small ? 16 : 34, bP = new Float32Array(BN * 3), bR = new Float32Array(BN * 3), bocekG = new THREE.BufferGeometry(); bocekG.setAttribute('position', new THREE.BufferAttribute(bP, 3)); bocekG.setAttribute('color', new THREE.BufferAttribute(bR, 3)); const bocekM = haleM.clone(); bocekM.size = 15; const bocekler = new THREE.Points(bocekG, bocekM); bocekler.frustumCulled = false; bocekler.renderOrder = 5; scene.add(bocekler);
  const ampulG = new THREE.SphereGeometry(1, 14, 10), ampulM = new THREE.MeshBasicMaterial({ color: '#FFE39A' }), renkli = ['#FFE39A', '#FFB08A', '#A9E6EF', '#FFD0DA'].map((c) => new THREE.Color(c));

  function kur() {
    const r = kok.getBoundingClientRect(); if (!r.width || !r.height) return; W = r.width; H = r.height; const once = CH; CH = Math.min(H, Math.ceil(innerHeight * 1.6)); if (once !== CH) off = 0;
    if (yapi) { scene.remove(yapi); yapi.traverse((m) => { if (m.userData.at) m.geometry.dispose(); }); } yapi = new THREE.Group(); yaprakli = []; ampuller = []; const at = (m) => { m.userData.at = true; yapi.add(m); return m; }, rs = rastgele(21);
    const g = govdeD.getBoundingClientRect(), b = basD.getBoundingClientRect(), cx = ux(g.left - r.left + g.width / 2), alt = uy(H);
    for (const o of evler) { const q = o.d.getBoundingClientRect(); o.w = q.width / P / EV_EN; o.x = ux(q.left - r.left + q.width / 2); o.y = uy(q.bottom - r.top) + .135 * o.w; o.g.position.set(o.x, o.y, 0); o.g.scale.setScalar(o.w); o.yaw = clamp((cx - o.x) / (W / P / 2), -1, 1) * .34; }
    S = evler[0]?.w || Math.min(2.6, W / P * .4); const sonY = evler.length ? Math.min(...evler.map((o) => o.y)) : uy(g.top - r.top) - S * .4, ustY = uy(b.top - r.top + b.height * .4); zeminY = uy(g.bottom - r.top) + (small ? 1.15 : 1.5); const GZ = -.66 * S, R1 = S * .17, R2 = S * .3;
    // gövde: köke doğru genişler, tepesi yaprakların içinde kalır
    const ilk = evler.length ? Math.max(...evler.map((o) => o.y + o.w)) : ustY - 1.6;
    { const bas = ilk - S * .02, son = zeminY - .5, n = Math.max(24, Math.round((bas - son) * 5)), m = 26, poz = [], uv = [], ix = []; for (let i = 0; i <= n; i++) { const t = i / n, y = lerp(bas, son, t), k = clamp((zeminY + S * .5 - y) / (S * .7), 0, 1), q = lerp(R1, R2, t) * (1 + k * k * .95), sx = Math.sin(y * .7) * S * .035; for (let j = 0; j <= m; j++) { const a = j / m * 2 * PI, d = q * (1 + (.07 + k * .16) * Math.cos(a * 5 + y * .25) + .03 * Math.cos(a * 11)); poz.push(cx + sx + Math.cos(a) * d, y, GZ + Math.sin(a) * d * .85); uv.push(j / m * 3, y * .42); if (i < n && j < m) { const e = i * (m + 1) + j; ix.push(e, e + 1, e + m + 1, e + 1, e + m + 2, e + m + 1); } } } const k = new THREE.BufferGeometry(); k.setAttribute('position', new THREE.Float32BufferAttribute(poz, 3)); k.setAttribute('uv', new THREE.Float32BufferAttribute(uv, 2)); k.setIndex(ix); k.computeVertexNormals(); at(yaz(new THREE.Mesh(k, kabukM))); }
    const dal = (n, a, c, ...z) => at(yaz(new THREE.Mesh(dalGeometrisi(n, a, c, ...z), kabukM))), obek = (x, y, z, q, n = Math.floor(rs() * 3)) => { const m = yaz(new THREE.Mesh(obekler[n % 3], yaprakM)); m.position.set(x, y, z); m.scale.set(q * (rs() > .5 ? 1 : -1), q, q); m.rotation.z = (rs() - .5) * .5; yapi.add(m); yaprakli.push({ m, r: m.rotation.z, f: rs() * 6, h: .5 + rs() * .5 }); return m; };
    // tepe: başlığın arkasında yaprak tacı
    const tacW = Math.min(W / P * .43, 6.2), tacN = small ? 7 : 11; for (let i = 0; i < tacN; i++) { const t = i / (tacN - 1) * 2 - 1, q = lerp(1.75, 1.15, Math.abs(t)) * (small ? .62 : 1); obek(cx + t * tacW, lerp(ustY + .25, ilk + .1, Math.abs(t) ** 1.6) + (i % 2 ? .28 : -.18), -4.4 - (i % 3) * .8, q, i); } for (let i = 0; i < 4; i++) obek(cx + (i - 1.5) * tacW * .42, ilk - .25 - (i % 2) * .2, -3.9, small ? .7 : 1.25, i);
    for (const s of [-1, 0, 1]) obek(cx + s * S * .34, ilk + (s ? .02 : .2) * S, GZ + .1 - Math.abs(s) * .3, S * (s ? .3 : .36));
    // her evin dalı ve yaprakları
    for (const o of evler) { const d = o.x - cx, s = Math.sign(d) || 1, w = o.w; if (Math.abs(d) > w * .3) { dal([[cx + s * R1 * .4, o.y - w * .5, GZ], [lerp(cx, o.x, .45), o.y - w * .3, GZ * .8], [o.x - s * w * .1, o.y - w * .085, -.12 * w], [o.x + s * w * .62, o.y + w * .12, -.45 * w]], w * .115, w * .03, 24, 10, .05); obek(o.x + s * w * .56, o.y + w * .72, -.75 * w, w * .42); obek(o.x + s * w * .7, o.y + w * .16, -.55 * w, w * .27); obek(o.x - s * w * .3, o.y + w * .98, -.95 * w, w * .36); }
      else { for (const k of [-1, 1]) { dal([[cx + k * R1 * .3, o.y - w * .48, GZ], [o.x + k * w * .22, o.y - w * .2, -.35 * w], [o.x + k * w * .42, o.y - w * .06, .1 * w]], w * .07, w * .035, 14, 8); obek(o.x + k * w * .6, o.y + w * .8, -.9 * w, w * .36); } }
      obek(o.x + (o.i % 2 ? 1 : -1) * w * .47, o.y - w * .055, .36 * w, w * .1, o.i); }
    // sıradaki komşular arasında asma köprü ve fener ipi
    const sirali = [...evler].sort((a, c) => (Math.abs(a.y - c.y) > a.w * .25 ? c.y - a.y : a.x - c.x)), ip = (a, c, sark, n, f) => { for (let i = 0; i <= n; i++) { const t = i / n; f(new THREE.Vector3(lerp(a[0], c[0], t), lerp(a[1], c[1], t) - sark * 4 * t * (1 - t), lerp(a[2], c[2], t)), t, i); } }, halat = (a, c, sark, q) => { const n = []; ip(a, c, sark, 8, (v) => n.push(v)); const m = yaz(new THREE.Mesh(new THREE.TubeGeometry(new THREE.CatmullRomCurve3(n), 16, q, 6), ipM)); at(m); };
    const asi = (x, y, z, q) => { const m = new THREE.Mesh(ampulG, ampulM); m.scale.set(q, q * 1.2, q); m.position.set(x, y - q, z); yapi.add(m); if (ampuller.length < AN) ampuller.push({ x, y: y - q, z: z + .1, f: rs() * 6, c: renkli[ampuller.length % 4] }); };
    sirali.forEach((a, i) => { const c = sirali[i + 1]; if (!c || Math.abs(a.y - c.y) > a.w * .25) return; const w = a.w, x1 = a.x + w * .47, x2 = c.x - w * .47, ara2 = x2 - x1; if (ara2 > w * .06) { const n = Math.max(3, Math.round(ara2 / (w * .062))); ip([x1, a.y - w * .03, .12 * w], [x2, c.y - w * .03, .12 * w], ara2 * .1, n, (v, t, k) => { const p = blok(ara2 / n * .8, w * .026, w * .3, ahsapM[k % 2], v.x, v.y, v.z); p.rotation.z = (t - .5) * .5; at(p); }); for (const z of [-.02, .27]) halat([x1, a.y + w * .15, z * w], [x2, c.y + w * .15, z * w], ara2 * .12, w * .008); }
      const u1 = [a.x + w * .5, a.y + w * .62, .3 * w], u2 = [c.x - w * .5, c.y + w * .62, .3 * w], ara3 = Math.max(0, u2[0] - u1[0]), kac = clamp(Math.round(ara3 / (w * .16)), 1, 5); halat(u1, u2, ara3 * .16, w * .006); ip(u1, u2, ara3 * .16, kac + 1, (v, t, k) => k && k <= kac && asi(v.x, v.y - w * .012, v.z, w * .026)); });
    // merdivenler: iki evin arasında gövdeye, en altta yere
    const merdiven = (y1, y2, x) => { const n = Math.max(3, Math.round((y1 - y2) / (S * .11))), w = S * .2, z = GZ + R2 * 1.15; for (const k of [-1, 1]) at(blok(S * .024, y1 - y2, S * .024, ahsapM[1], x + k * w / 2, (y1 + y2) / 2, z)); for (let i = 0; i < n; i++) at(blok(w * 1.12, S * .024, S * .03, ahsapM[0], x, y2 + (i + .5) * (y1 - y2) / n, z + .02)); };
    const bosta = (y) => !evler.some((o) => Math.abs(o.x - cx) < o.w * .3 && o.y < y + S * .6 && o.y > y - S * 1.3); for (const o of evler) if (o.x > cx && o.x - cx < o.w * 1.1 && bosta(o.y)) merdiven(o.y + S * .62, o.y - S * .5, cx); merdiven(sonY - S * .12, zeminY - .1, cx);
    // tepe: çimenli tümsek ve en altta gölün kıyısı
    const cim = (x, y, z, a, c, d, renk) => { const m = yaz(new THREE.Mesh(new THREE.SphereGeometry(1, 48, 24), mat({ color: renk, map: kagit }))); m.scale.set(a, c, d); m.position.set(x, y - c, z); at(m); return m; }, yw = W / P / 2; cim(cx - yw * .62, zeminY + .12, -6, yw * .7, 1.6, 1.4, '#25584F').receiveShadow = false; cim(cx + yw * .66, zeminY + .3, -6.6, yw * .66, 1.8, 1.4, '#1F4C4A').receiveShadow = false; cim(cx, zeminY + .02, GZ, yw * 1.12, 2.4, 3.2, '#2F7D5B');
    for (const k of [-1, 1]) for (const [a, q] of [[.8, .1], [1.5, .07]]) dal([[cx + k * R2 * .8, zeminY + S * .12, GZ], [cx + k * R2 * (1 + a * .5), zeminY + S * .02, GZ + S * .25], [cx + k * R2 * (1.4 + a), zeminY - S * .12, GZ + S * (.3 + a * .2)]], S * q, S * .02, 12, 8);
    const bitki = (t, x, z, q) => { if (!t) return; const e = (x - cx) / (yw * 1.12), m = new THREE.Mesh(duzG, mat({ map: t, transparent: true, alphaTest: .3, color: '#cfd6f2' })); m.scale.set(q * t.image.width / t.image.height, q, 1); m.position.set(x, zeminY - 2.4 * (1 - Math.sqrt(Math.max(0, 1 - e * e))) + q * .36 - z * .1, z); m.castShadow = true; yapi.add(m); };
    bitki(mantarR, cx - S * .85, .4, S * .24); bitki(mantarR, cx - S * 1.02, .7, S * .15); bitki(cicekR, cx + S * 1.55, .5, S * .24); bitki(cicekR, cx - S * 1.6, .3, S * .2); if (!small) { bitki(cicekR, cx - yw * .62, .4, S * .22); bitki(mantarR, cx + yw * .6, .5, S * .2); }
    // salıncak: en alt sıranın altındaki daldan sarkar
    const sx = cx + S * (small ? .72 : .95), dy = sonY - S * .3, boy = dy - zeminY - S * .05; dal([[cx + R2 * .3, dy - S * .14, GZ], [cx + S * .45, dy + S * .02, GZ * .55], [sx + S * .28, dy + S * .06, -.2]], S * .075, S * .028, 18, 8); obek(sx + S * .36, dy + S * .1, -.4, S * .22);
    while (salincak.children.length > 1) { const c = salincak.children.at(-1); c.geometry.dispose(); salincak.remove(c); } salincak.position.set(sx, dy, 0); const oy = S * .44; for (const k of [-1, 1]) salincak.add(blok(S * .014, boy, S * .014, ipM, k * oy * .62, -boy / 2, 0)); salincak.add(blok(oy * 1.5, S * .035, S * .22, ahsapM[0], 0, -boy, 0)); ordekG.scale.setScalar(S * .165); ordekG.position.set(0, -boy + S * .03, .02); ordekG.rotation.y = -.75;
    scene.add(yapi); boyut();
  }
  function boyut() {
    renderer.setPixelRatio(Math.min(devicePixelRatio || 1, 1.5, Math.sqrt(3.6e6 / (W * CH))) * kalite); renderer.setSize(W, CH, false); tuval.style.height = `${CH}px`; const pr = renderer.getPixelRatio(); haleM.size = S * 26 * pr; bocekM.size = (small ? 13 : 17) * pr; yerles(true);
  }
  // Tuvali ekranın olduğu yere taşır; kamera da aynı kadar kayar, görüntü yerinde kalır
  function yerles(zorla) {
    const ust = -kok.getBoundingClientRect().top, son = ust + innerHeight, pay = innerHeight * .12; if (!zorla && (off <= Math.max(0, ust - pay) || off === 0) && (off + CH >= Math.min(H, son + pay) || off + CH >= H)) return false; if (!zorla && ust > H) return false;
    off = Math.round(clamp((ust + son) / 2 - CH / 2, 0, H - CH)); tuval.style.transform = `translateY(${off}px)`; Object.assign(camera, { left: -W / P / 2, right: W / P / 2, top: -off / P, bottom: -(off + CH) / P }); camera.updateProjectionMatrix();
    const oy = uy(off + CH / 2), g = ay.shadow.camera; ay.target.position.set(0, oy, 0); ay.position.set(-7, oy + 11, 15); Object.assign(g, { left: -W / P / 2 - 1, right: W / P / 2 + 1, top: CH / P / 2 + 2, bottom: -CH / P / 2 - 3, near: 1, far: 40 }); g.updateProjectionMatrix(); boya(); return true;
  }

  /* ---- fare, düğmeler ---- */
  const f = { x: 0, y: 0 }; kok.addEventListener('pointermove', (e) => { const r = kok.getBoundingClientRect(); f.x = clamp((e.clientX - r.left) / r.width * 2 - 1, -1, 1); f.y = clamp(e.clientY / innerHeight * 2 - 1, -1, 1); }, { passive: true });
  const ordekYeri = () => { const v = ordekG.getWorldPosition(new THREE.Vector3()); v.y += S * .16; v.project(camera); const c = tuval.getBoundingClientRect(); return { x: c.left + (v.x + 1) / 2 * c.width, y: c.top + (1 - v.y) / 2 * c.height }; };
  let itme = 0; kok.addEventListener('click', (e) => { if (!raf || e.target.closest('a,button')) return; const o = ordekYeri(); if (Math.hypot(e.clientX - o.x, e.clientY - o.y) < S * 24) { ordek.quack(); ordek.flap(2); itme = 1; } });

  /* ---- döngü ---- */
  let raf = 0, son = 0, t = 0, kare = 0, fps = [], acik = false, gorunur = false, kirp = 2; const ara2 = (a, b, k) => a + (b - a) * k;
  function sahne(dt) {
    const hiz = Math.min(1, dt * 7);
    for (const o of evler) {
      const u = o.ustunde && !o.sonuk ? 1 : 0, hedef = o.sonuk ? (o.ustunde ? .5 : .1) : o.secili ? 1 : u ? 1 : .72; if (Math.abs(o.one - u) > .002) kirli = Math.max(kirli, 2); o.L = ara2(o.L, hedef, hiz); o.one = ara2(o.one, u, hiz); if (Math.abs(o.y + (off / P)) > CH / P + 3) continue; isikla(o);
      o.don.rotation.y = ara2(o.don.rotation.y, lerp(o.yaw, o.yaw * .25, o.one) + f.x * .07, hiz); o.don.rotation.x = -o.one * .05; o.g.scale.setScalar(o.w * (1 + o.one * .045)); o.g.position.z = o.one * .35; o.g.position.y = o.y + o.one * .06 * o.w + o.g.position.z * SE / CE; if (o.kure) o.kure.rotation.y += dt * (.5 + o.one * 4);
      if (o.beden) { const s = o.secili || u ? 1 : 0; o.el = ara2(o.el, s, Math.min(1, dt * 6)); o.beden.position.y = PEN.y - .005 + Math.sin(t * 1.6 + o.faz) * .004 + Math.abs(Math.sin(t * 6 + o.faz)) * .022 * o.el; if (o.kol) { o.kol.visible = o.el > .03; o.beden.rotation.z = Math.sin(t * 1.1 + o.faz) * .02 + Math.sin(t * 6 + o.faz) * .03 * o.el; o.kol.rotation.z = lerp(PI, -.55 + Math.sin(t * 10 + o.faz) * .32, o.el); } }
    }
    for (const y of yaprakli) y.m.rotation.z = y.r + Math.sin(t * .8 * y.h + y.f) * .022;
    let n = 0; for (const a of ampuller) { const p = .5 + Math.sin(t * 1.7 + a.f) * .13; hP[n * 3] = a.x; hP[n * 3 + 1] = a.y; hP[n * 3 + 2] = a.z; hR[n * 3] = a.c.r * p; hR[n * 3 + 1] = a.c.g * p; hR[n * 3 + 2] = a.c.b * p; n++; } haleG.setDrawRange(0, n); haleG.attributes.position.needsUpdate = haleG.attributes.color.needsUpdate = true;
    for (let i = 0; i < BN; i++) { const x = ((i * .618034 + t * .006 * (i % 2 ? 1 : -1)) % 1 + 1) % 1, y = (i * .754877) % 1, p = Math.max(0, Math.sin(t * (.9 + i % 4 * .2) + i * 2.1)) * .9; bP[i * 3] = (x - .5) * W / P + Math.sin(t * .7 + i) * .3; bP[i * 3 + 1] = uy(off + (y * .9 + .06) * CH) + Math.sin(t * .9 + i * 2) * .22; bP[i * 3 + 2] = 3; bR[i * 3] = .95 * p; bR[i * 3 + 1] = p; bR[i * 3 + 2] = .5 * p; } bocekG.attributes.position.needsUpdate = bocekG.attributes.color.needsUpdate = true;
    itme = Math.max(0, itme - dt * .25); salincak.rotation.z = Math.sin(t * 1.9) * (.1 + itme * .3); ordek.look(-.1 + Math.sin(t * .6) * .3, .12); if (t > kirp) { ordek.blink(); kirp = t + 2.5 + Math.random() * 3; }
  }
  const ciziyor = () => renderer.render(scene, camera);
  function adimla(now) {
    raf = requestAnimationFrame(adimla); if (erken(now, son)) return; const gecen = son ? now - son : 16, dt = Math.min(.04, gecen / 1000); son = now; t += dt; kare++; kirli--; yerles();
    fps.push(gecen); if (fps.length > 90) { const m = [...fps].sort((a, b) => a - b)[45]; fps.length = 0; if (m > 25 && kalite > .7) { kalite -= .15; boyut(); } }
    sahne(dt); renderer.shadowMap.needsUpdate = kirli > 0 || kare % 6 === 0; ciziyor();
  }
  const isle = () => { const calis = acik && gorunur && !document.hidden; if (calis && !raf) { son = 0; fps.length = 0; boya(); raf = requestAnimationFrame(adimla); } else if (!calis && raf) { cancelAnimationFrame(raf); raf = 0; } };
  new IntersectionObserver((es) => { gorunur = es.at(-1).isIntersecting; isle(); }).observe(kok); document.addEventListener('visibilitychange', isle);
  let bekle = 0, eskiW = 0, eskiH = 0, eskiV = 0; const yeniden = () => { clearTimeout(bekle); bekle = setTimeout(() => { const r = kok.getBoundingClientRect(); if (Math.abs(r.width - eskiW) < 1 && Math.abs(r.height - eskiH) < 1 && Math.abs(innerHeight - eskiV) < 140) return; eskiW = r.width; eskiH = r.height; eskiV = innerHeight; kur(); renderer.shadowMap.needsUpdate = true; ciziyor(); }, 120); }; new ResizeObserver(yeniden).observe(kok); addEventListener('resize', yeniden);
  { const r = kok.getBoundingClientRect(); eskiW = r.width; eskiH = r.height; eskiV = innerHeight; } kur(); sahne(0); await hazirla(renderer, scene, camera); renderer.shadowMap.needsUpdate = true; ciziyor();

  return {
    ac(on) { if (acik === on) return; acik = on; if (on) yerles(true); isle(); },
    // Görev düğmesi: seçilenlerin ışığı yanar, ötekiler uykuya dalar
    sec(rol) { for (const o of evler) { o.secili = !!rol && o.roller.includes(rol); o.sonuk = !!rol && !o.secili; } boya(); },
    ordekYeri, durum: () => ({ acik, calisiyor: !!raf, kalite, ucgen: renderer.info.render.triangles, cizim: renderer.info.render.calls, off, CH, H }),
    // Durağan resimler (public/gorsel/agac): 3D açılmazsa sayfada bunlar görünür
    resim(tur, a, c) {
      const s = new THREE.Scene(), k = new THREE.OrthographicCamera(-EV_EN / 2, EV_EN / 2, EV_EN * 1.107, 0, .1, 20); k.position.set(0, SE * 8, CE * 8); k.lookAt(0, 0, 0); s.add(new THREE.HemisphereLight('#dfe3ff', '#8f7fc0', 2.1)); const l = new THREE.DirectionalLight('#fff0d6', 1.9); l.position.set(-2, 4, 5); l.castShadow = true; l.shadow.mapSize.setScalar(2048); l.shadow.bias = -.0009; l.shadow.normalBias = .01; Object.assign(l.shadow.camera, { left: -1.4, right: 1.4, top: 1.6, bottom: -1, near: 1, far: 14 }); s.add(l);
      if (tur === 'ev') { const e = yaz(new THREE.Mesh(evGeometrisi([a], c), evM)); e.position.y = .135; s.add(e); if (a === 'cevirmen') { const y = kureYeri([a]), b = yaz(new THREE.Mesh(kureG, kureM)); b.scale.setScalar(y.r); b.position.set(y.x, y.y + .135, y.z); s.add(b); } renderer.setPixelRatio(1); renderer.setSize(1120, 1240, false); } else { const e = yaz(new THREE.Mesh(yaprakGeometrisi(a, { sayi: 900 }), yaprakM)); e.scale.setScalar(.54); e.position.y = .62; s.add(e); renderer.setPixelRatio(1); renderer.setSize(1000, 1107, false); }
      renderer.shadowMap.needsUpdate = true; renderer.render(s, k); const u = tuval.toDataURL('image/png'); boyut(); return u;
    },
  };
}
