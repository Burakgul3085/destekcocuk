// Açılış sahnesi: kitap açılır, içindeki kâğıt dünya sayfadan taşıp bütün ekranı kaplar.
// Sayfa kaydırıldıkça yaprak döner; gök, tepeler, ışık ve kamera birlikte değişir.
// Ne çizileceği panelden gelir (App\Support\Scene): veri.sayfalar[].parcalar kitabın üstünde, .cevre etrafında durur.
// parça: u görselin adresi · r boy/en · x,z yeri · w genişliği · y yerden yüksekliği · stem çubuk · sway, drift, slide, bob, spin hareketleri · href gittiği sayfa
import * as THREE from 'three';
import { cizici, erken, hazirla, isit, onceDerle } from './cizim.js';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';
import gsap from 'gsap';
import { makeDuck } from './duck.js';
import { Sheet, restCurve } from './sheet.js';

const PW = 3.5, PD = 4.5, Y0 = 0.22, GUT = 0.5, GLEN = 0.06, topY = Y0 - 0.1;
const tw = (t, v) => gsap.to(t, v), wait = (t) => new Promise((r) => gsap.delayedCall(t, r)), lerp = THREE.MathUtils.lerp;
const rnd = (s) => () => { s = s * 16807 % 2147483647; return (s - 1) / 2147483646; };

export async function createStage(canvas, { veri, motion = true, small = false, onLink = () => {}, duzen = null, oran = 0, engel = null } = {}) {
  const spreads = veri.sayfalar.map((s) => ({ ...s })), baslik = getComputedStyle(document.documentElement).getPropertyValue('--baslik') || 'sans-serif';
  const renderer = cizici({ canvas, antialias: true, powerPreference: 'high-performance' });
  renderer.shadowMap.enabled = true; renderer.shadowMap.type = THREE.PCFShadowMap;
  const scene = new THREE.Scene(), camera = new THREE.PerspectiveCamera(30, 1, 0.5, 160); scene.add(camera);
  const pm = new THREE.PMREMGenerator(renderer), oda = new RoomEnvironment(), env = (await onceDerle(renderer, () => pm.fromScene(oda, 0.04))).texture;

  /* ---- resimler ---- */
  const bos = () => { const c = document.createElement('canvas'); c.width = c.height = 2; return new THREE.CanvasTexture(c); }; // yüklenemeyen görsel sahneyi durdurmaz
  const loader = new THREE.TextureLoader(), cache = new Map(), aniso = Math.min(8, renderer.capabilities.getMaxAnisotropy());
  const load = (url) => { if (!cache.has(url)) cache.set(url, loader.loadAsync(url).catch(() => bos()).then((t) => { t.colorSpace = THREE.SRGBColorSpace; t.anisotropy = aniso; return t; })); return cache.get(url); };
  const paper = await load('/gorsel/kagit.webp'); paper.wrapS = paper.wrapT = THREE.RepeatWrapping;
  const mat = (o) => new THREE.MeshLambertMaterial(o);

  /* ---- renk durumu: iki sahne arasında yumuşak geçer ---- */
  const col = (c) => new THREE.Color(c), palet = (s) => ({ ...s.renk, ...Object.fromEntries(['ust', 'orta', 'alt', 'sis', 'yer', 'isik', 'gok', 'golge', 'parlama', 'toz'].map((k) => [k, col(s.renk[k])])), halka: s.renk.halka.map(col), tepe: s.renk.tepe.map(col), gece: s.gece ? 1 : 0 }), pal = spreads.map(palet);
  const hemi = new THREE.HemisphereLight(); scene.add(hemi);
  const key = new THREE.DirectionalLight(); key.position.set(-5.2, 8.6, 6.2); key.castShadow = true; key.shadow.mapSize.setScalar(small ? 1024 : 2048);
  Object.assign(key.shadow.camera, { left: -10.5, right: 10.5, top: 8, bottom: -6, near: 1, far: 28 }); key.shadow.bias = -0.0007; key.shadow.normalBias = 0.025; key.shadow.radius = 4; scene.add(key);
  const sky = new THREE.Mesh(new THREE.SphereGeometry(50, 32, 24), new THREE.ShaderMaterial({
    side: THREE.BackSide, depthWrite: false, fog: false, uniforms: { a: { value: col('#fff') }, b: { value: col('#fff') }, c: { value: col('#fff') }, g: { value: col('#fff') }, s: { value: col('#fff') }, night: { value: 0 } },
    vertexShader: 'varying vec3 p; void main(){ p = normalize(position); gl_Position = projectionMatrix * modelViewMatrix * vec4(position,1.); }',
    fragmentShader: `varying vec3 p; uniform vec3 a,b,c,g,s; uniform float night;
      float h(vec2 q){ return fract(sin(dot(q, vec2(12.98,78.23))) * 43758.5); }
      void main(){ float y = p.y; vec3 k = mix(c, b, smoothstep(-.02,.2,y)); k = mix(k, a, smoothstep(.12,.52,y));
        vec3 gun = normalize(vec3(mix(.14,.07,night), .24, -1.)); float d = max(dot(p, gun), 0.); k = mix(k, g, pow(d, 26.) * mix(.55,.07,night) + pow(d, 5.) * mix(.16,.03,night));
        k = mix(s, k, smoothstep(-.01, .16, y)); // ufukta yerle aynı sise karışır, çizgi kalmaz
        k += (h(gl_FragCoord.xy) - .5) / 160.; gl_FragColor = vec4(k, 1.); #include <colorspace_fragment>
      }`.replace('#include', '\n#include'),
  })); sky.renderOrder = -10; scene.add(sky); scene.fog = new THREE.Fog('#fff', 13, 34);

  /* ---- kitabın çevresi: basamak basamak kâğıt vadi ---- */
  const world = new THREE.Group(); scene.add(world); const paperMat = (rep) => { const t = paper.clone(); t.repeat.setScalar(rep); t.needsUpdate = true; return mat({ map: t }); };
  const yer = new THREE.Mesh(new THREE.PlaneGeometry(70, 50), paperMat(14)); yer.rotation.x = -Math.PI / 2; yer.receiveShadow = true; scene.add(yer);
  const wob = (seed, rx, rz, cz) => { const r = rnd(seed * 97 + 3), k = Array.from({ length: 18 }, () => 1 + (r() - .5) * .13), p = []; for (let i = 0; i < 18; i++) { const a = i / 18 * Math.PI * 2; p.push(new THREE.Vector2(Math.cos(a) * rx * k[i], Math.sin(a) * rz * k[i] + cz)); } return new THREE.Path().setFromPoints(new THREE.SplineCurve([...p, p[0]]).getPoints(90)); };
  const halkalar = Array.from({ length: 6 }, (_, i) => {
    const s = new THREE.Shape([[-34, -26], [34, -26], [34, 26], [-34, 26]].map(([x, y]) => new THREE.Vector2(x, y))); s.holes.push(wob(i + 2, 5.0 + i * 1.5, 3.75 + i * 0.95, 0.1 + i * 0.12));
    const ge = new THREE.ExtrudeGeometry(s, { depth: 0.16, bevelEnabled: true, bevelThickness: 0.015, bevelSize: 0.015, bevelSegments: 1, curveSegments: 12 }); const m = new THREE.Mesh(ge, paperMat(0.3)); m.rotation.x = -Math.PI / 2; m.position.y = m.userData.y = i * 0.19; m.castShadow = i < 5; m.receiveShadow = i < 4; world.add(m); return m;
  });
  const tepeler = [[-7.6, 1.25, 0.3, 4], [-10, 1.9, 0.5, 3], [-13, 2.7, 0.75, 2.6], [-17, 3.7, 1.0, 2.1]].map(([z, h, amp, f], i) => {
    const s = new THREE.Shape(), r = rnd(i * 31 + 11), ph = [r() * 6, r() * 6, r() * 6]; s.moveTo(-34, -1); const pts = []; for (let x = -34; x <= 34; x += .8) pts.push(new THREE.Vector2(x, h + amp * (Math.sin(x * .16 * f + ph[0]) * .6 + Math.sin(x * .31 * f + ph[1]) * .3 + Math.sin(x * .07 * f + ph[2]) * .8) + Math.min(1.8, x * x * .006))); s.splineThru(pts); s.lineTo(34, -1);
    const m = new THREE.Mesh(new THREE.ExtrudeGeometry(s, { depth: 0.14, bevelEnabled: false }), paperMat(0.22)); m.position.z = z; m.userData.y = 0; world.add(m); return m;
  });
  function paint(a, b, t) {
    const A = pal[a], B = pal[b], m = (o, k) => o.copy(A[k]).lerp(B[k], t), n = lerp(A.gece, B.gece, t), u = sky.material.uniforms;
    m(u.a.value, 'ust'); m(u.b.value, 'orta'); m(u.c.value, 'alt'); m(u.g.value, 'parlama'); u.night.value = n; m(scene.fog.color, 'sis'); m(u.s.value, 'sis'); m(yer.material.color, 'yer'); m(key.color, 'isik'); key.intensity = lerp(A.guc, B.guc, t); m(hemi.color, 'gok'); m(hemi.groundColor, 'golge'); hemi.intensity = lerp(A.dolgu, B.dolgu, t);
    halkalar.forEach((h, i) => h.material.color.copy(A.halka[i]).lerp(B.halka[i], t)); tepeler.forEach((h, i) => h.material.color.copy(A.tepe[i]).lerp(B.tepe[i], t)); m(dust.material.color, 'toz'); dust.material.opacity = lerp(.75, 1, n); night = n;
  }
  let night = 0;

  /* ---- kâğıt parça: üst üste dört kat, yandan kalınlığı görünür ---- */
  function cut(tex, w, h, flip, thick = 0.016, kat = small ? 2 : 3) {
    const n = kat, p = [], u = [], c = [], nr = [], ix = []; for (let i = n - 1; i >= 0; i--) { const z = -i * thick, b = (n - 1 - i) * 4, k = i ? .74 : 1; p.push(-w / 2, 0, z, w / 2, 0, z, w / 2, h, z, -w / 2, h, z); u.push(...(flip ? [1, 0, 0, 0, 0, 1, 1, 1] : [0, 0, 1, 0, 1, 1, 0, 1])); for (let q = 0; q < 4; q++) { c.push(k, k, k); nr.push(0, 0.1, 1); } ix.push(b, b + 1, b + 2, b, b + 2, b + 3); }
    const g = new THREE.BufferGeometry(); g.setAttribute('position', new THREE.Float32BufferAttribute(p, 3)); g.setAttribute('uv', new THREE.Float32BufferAttribute(u, 2)); g.setAttribute('color', new THREE.Float32BufferAttribute(c, 3)); g.setAttribute('normal', new THREE.Float32BufferAttribute(nr, 3)); g.setIndex(ix);
    const m = new THREE.Mesh(g, mat({ map: tex, alphaTest: 0.5, vertexColors: true, side: THREE.DoubleSide })); m.material.alphaToCoverage = true; m.castShadow = m.receiveShadow = true; return m;
  }
  const glowTex = (() => { const c = document.createElement('canvas'); c.width = c.height = 128; const x = c.getContext('2d'), g = x.createRadialGradient(64, 64, 0, 64, 64, 64); g.addColorStop(0, 'rgba(255,255,255,1)'); g.addColorStop(.25, 'rgba(255,255,255,.45)'); g.addColorStop(1, 'rgba(255,255,255,0)'); x.fillStyle = g; x.fillRect(0, 0, 128, 128); return new THREE.CanvasTexture(c); })();
  const beamTex = (() => { const c = document.createElement('canvas'); c.width = 256; c.height = 128; const x = c.getContext('2d'), g = x.createLinearGradient(256, 0, 0, 0); g.addColorStop(0, 'rgba(255,255,255,.95)'); g.addColorStop(1, 'rgba(255,255,255,0)'); x.filter = 'blur(5px)'; x.fillStyle = g; x.beginPath(); x.moveTo(252, 60); x.lineTo(252, 68); x.lineTo(0, 122); x.lineTo(0, 6); x.fill(); return new THREE.CanvasTexture(c); })();
  const add = (map, color, o) => new THREE.MeshBasicMaterial({ map, color, transparent: true, opacity: o, blending: THREE.AdditiveBlending, depthWrite: false, fog: false, side: THREE.DoubleSide });

  /* ---- kitap gövdesi ---- */
  const book = new THREE.Group(); scene.add(book);
  const cover = await load(veri.kapak);
  const edgeTex = (() => { const c = document.createElement('canvas'); c.width = 16; c.height = 64; const x = c.getContext('2d'); for (let i = 0; i < 64; i++) { x.fillStyle = i % 4 < 2 ? '#fdfbf5' : '#d9d3c4'; x.fillRect(0, i, 16, 1); } const t = new THREE.CanvasTexture(c); t.colorSpace = THREE.SRGBColorSpace; t.wrapS = t.wrapT = THREE.RepeatWrapping; return t; })();
  const CW = PW + 0.12, CD = PD + 0.24, board = mat({ color: '#135871' });
  const mkHalf = (side, outer) => {
    const g = new THREE.Group(), sh = new THREE.Shape(), base = 0.05, cv0 = restCurve(PW - 0.02, GUT, GLEN); sh.moveTo(0, base); cv0.forEach(([x, y]) => sh.lineTo(side * x, topY + y - 0.006)); sh.lineTo(side * cv0.at(-1)[0], base); sh.closePath();
    const bg = new THREE.ExtrudeGeometry(sh, { depth: PD - 0.02, bevelEnabled: false, steps: 1 }); bg.translate(0, 0, -PD / 2 + 0.01); const u = bg.attributes.uv, p = bg.attributes.position; for (let i = 0; i < u.count; i++) u.setXY(i, p.getX(i) * .3, (p.getY(i) - base) / 0.16);
    const b = new THREE.Mesh(bg, mat({ map: edgeTex })), cv = new THREE.Mesh(new THREE.BoxGeometry(CW, 0.05, CD), [board, board, board, outer || board, board, board]); cv.position.set(side * CW / 2, 0.025, 0);
    for (const m of [b, cv]) { m.castShadow = m.receiveShadow = true; g.add(m); } return g;
  };
  book.add(mkHalf(1)); const hinge = new THREE.Group(); hinge.position.y = Y0; book.add(hinge);
  const left = mkHalf(-1, mat({ map: cover })); left.position.y = -Y0; hinge.add(left); { const uv = left.children[1].geometry.attributes.uv; for (let i = 12; i < 16; i++) uv.setXY(i, 1 - uv.getX(i), 1 - uv.getY(i)); uv.needsUpdate = true; }
  const spine = new THREE.Mesh(new THREE.BoxGeometry(Y0 * 2, 0.05, CD), board), spineH = new THREE.Group(); spineH.position.y = Y0; spine.position.y = -Y0 + 0.024; spine.castShadow = true; spineH.add(spine); book.add(spineH);

  /* ---- sayfa baskıları ---- */
  const prints = await Promise.all(spreads.map(async (s) => { const im = (await load(s.baski)).image, O = 2000 / 1286, kw = Math.min(im.width, im.height * O), kh = kw / O, kx = (im.width - kw) / 2, ky = (im.height - kh) / 2; return [0, 1].map((i) => { const c = document.createElement('canvas'); c.width = small ? 700 : 1000; c.height = Math.round(c.width * 1.286); const x = c.getContext('2d'); x.drawImage(im, kx + i * kw / 2, ky, kw / 2, kh, 0, 0, c.width, c.height); const g = x.createLinearGradient(i ? 0 : c.width, 0, i ? c.width * .1 : c.width * .9, 0); g.addColorStop(0, 'rgba(10,22,45,.42)'); g.addColorStop(1, 'rgba(10,22,45,0)'); x.fillStyle = g; x.fillRect(0, 0, c.width, c.height); const t = new THREE.CanvasTexture(c); t.colorSpace = THREE.SRGBColorSpace; t.anisotropy = aniso; return t; }); }));
  const mkSheet = (f, b, t) => { const s = new Sheet({ w: PW, d: PD, front: f, back: b, gutter: GUT, gutterLen: GLEN }); s.group.position.y = topY; s.set(t); return s; };
  const leftPage = mkSheet(prints[0][1], prints[0][0], 1); leftPage.group.position.y = topY - Y0; hinge.add(leftPage.group);
  const last = prints.length - 1, restRight = mkSheet(prints[last][1], prints[last][0], 0); book.add(restRight.group);
  const sheets = []; for (let i = 0; i < last; i++) { const s = mkSheet(prints[i][1], prints[i + 1][0], 0); book.add(s.group); sheets.push(s); }
  const setSheet = (i, t, dir = 1) => { const s = sheets[i]; s.set(t, dir); s.group.position.y = topY + 0.004 * ((last - i) * (1 - t) + (i + 1) * t); }; sheets.forEach((_, i) => setSheet(i, 0));

  /* ---- sayfadaki ve dünyadaki parçalar ---- */
  const pickable = [], white = mat({ color: '#f6f3ea', side: THREE.DoubleSide });
  function setFold(o, v) { o.fold.v = v; o.hinge.rotation.x = (o.z < -0.2 ? 1 : -1) * v * Math.PI / 2 * 0.985; o.hinge.scale.y = v > 0.97 ? 0.001 : 1; }
  const groups = [], around = [];
  const HIZ = ['ay', 'yildiz']; // kendi ışığı olan parçalar gölgede kararmaz
  async function doku(L) { // tabelalı ağaçta yazı görselin üstüne çizilir
    const t = await load(L.u); if (!L.yazi || !L.tabela) return t; const im = t.image, c = document.createElement('canvas'); c.width = im.width; c.height = im.height; const x = c.getContext('2d'), [cx, cy, r] = L.tabela, en = r * 2 * c.width * .86;
    x.drawImage(im, 0, 0); let px = r * c.width * .82; const f = () => { x.font = `800 ${px}px ${baslik}`; }, satir = L.yazi.length > 5 && L.yazi.includes(' ') ? [L.yazi.slice(0, L.yazi.lastIndexOf(' ')), L.yazi.slice(L.yazi.lastIndexOf(' ') + 1)] : [L.yazi]; if (satir.length > 1) px *= .72; f(); while (satir.some((s) => x.measureText(s).width > en) && px > 12) { px *= .94; f(); }
    x.fillStyle = '#141C2B'; x.textAlign = 'center'; x.textBaseline = 'middle'; satir.forEach((s, i) => x.fillText(s, cx * c.width, cy * c.height + (i - (satir.length - 1) / 2) * px * 1.02 + px * .04)); const n = new THREE.CanvasTexture(c); n.colorSpace = THREE.SRGBColorSpace; n.anisotropy = aniso; return n;
  }
  const parlak = (L) => HIZ.includes(String(L.g).slice(6));
  async function buildSpread(si) {
    const sp = spreads[si], g = new THREE.Group(); g.position.y = Y0; g.visible = false; book.add(g);
    g.userData.layers = await Promise.all(sp.parcalar.map(async (L, i) => {
      const t = await doku(L), h = L.w * L.r * (L.hs || 1), hg = new THREE.Group(), inn = new THREE.Group(), m = cut(t, L.w, h, L.flip); if (L.hs) { const u = m.geometry.attributes.uv; for (let q = 0; q < u.count; q++) if (u.getY(q) < .5) u.setY(q, 1 - L.hs); }
      if (L.isil || parlak(L)) m.material = new THREE.MeshBasicMaterial({ map: t, alphaTest: .5, vertexColors: true, side: THREE.DoubleSide }); m.position.y = L.y || 0; if (L.spin) { m.geometry.translate(0, -h / 2, 0); m.position.y += h / 2; } inn.add(m); hg.add(inn); hg.position.set(L.x, 0, L.z); g.add(hg);
      if (L.stem) { const sh = (L.y || 0) + h * (L.stemTop ?? .5), st = new THREE.Mesh(new THREE.PlaneGeometry(0.028, sh), white); st.position.set(0, sh / 2, -0.055); st.castShadow = true; inn.add(st); }
      if (L.isil) { const gl = new THREE.Mesh(new THREE.PlaneGeometry(L.w * L.isil, L.w * L.isil), add(glowTex, '#FFD98A', .34)); gl.position.set(0, (L.y || 0) + h / 2, -.12); inn.add(gl); }
      const o = { ...L, i, hinge: hg, inner: inn, mesh: m, y0: m.position.y, fold: { v: 1 } };
      if (L.fener) { const b = new THREE.Mesh(new THREE.PlaneGeometry(4.2, 1.7), add(beamTex, '#FFE9A0', .5)); b.geometry.translate(-2.1, 0, 0); b.position.set(0, (L.y || 0) + h * .795, .06); inn.add(b); o.beam = b; const gl = new THREE.Mesh(new THREE.PlaneGeometry(1.2, 1.2), add(glowTex, '#FFE08A', .9)); gl.position.copy(b.position); inn.add(gl); }
      if (L.href || duzen) { m.userData.layer = o; m.userData.si = si; pickable.push(m); } o.tur = 'parcalar'; setFold(o, 1); return o;
    }));
    const w = new THREE.Group(); w.visible = false; scene.add(w); const list = small && !duzen ? sp.cevre.filter((c, i) => c.href || i % 3 !== 2) : sp.cevre;
    w.userData.items = await Promise.all(list.map(async (D, i) => { const t = await doku(D), h = D.w * D.r, m = cut(t, D.w, h, D.flip, .03, D.z < -5 ? 1 : 2), hg = new THREE.Group(); m.castShadow = D.hava === undefined && D.z > -5; m.receiveShadow = false; if (parlak(D)) m.material = new THREE.MeshBasicMaterial({ map: t, alphaTest: .5, fog: false }); const step = D.hava === undefined && D.y === undefined ? [5.0, 6.5, 8, 9.5, 11, 12.5].filter((r, k) => (D.x / r) ** 2 + ((D.z - .1) / (3.75 + k * .95)) ** 2 > 1).length * .19 : 0; hg.position.set(D.x, step + (D.y || 0), D.z); hg.add(m); w.add(hg); hg.scale.setScalar(.001); const o = { ...D, i, hg, m, mesh: m, inner: m, tur: 'cevre', adim: step }; if (D.href || duzen) { m.userData.layer = o; m.userData.si = si; pickable.push(m); } return o; }));
    if (renderer.userData.hazir) for (const o of [g, w]) await isit(renderer, scene, camera, o); // ilk sayfa bütün sahneyle birlikte hazırlanır
    groups[si] = g; around[si] = w;
  }

  /* ---- havada uçuşan toz, yaprak, ateş böceği ---- */
  const DN = small ? 60 : 130, dr = rnd(77), dp = new Float32Array(DN * 3), dk0 = Array.from({ length: DN }, (_, i) => { const o = { x: (dr() - .5) * 15, y: .3 + dr() * 6, z: -5 + dr() * 10, s: dr() * 6.28, v: .3 + dr() * .7 }; dp.set([o.x, o.y, o.z], i * 3); return o; });
  const dust = new THREE.Points(new THREE.BufferGeometry().setAttribute('position', new THREE.BufferAttribute(dp, 3)), new THREE.PointsMaterial({ map: glowTex, size: .12, transparent: true, depthWrite: false, opacity: .8, blending: THREE.AdditiveBlending, fog: false })); dust.frustumCulled = false; dust.visible = veri.toz !== false; scene.add(dust);

  /* ---- ön plandaki yapraklar: derinlik için bulanık ---- */
  const front = new THREE.Group(); camera.add(front); const dallar = await Promise.all(spreads.map(async (s) => {
    if (!s.dal) { const g = new THREE.Group(); g.visible = false; g.userData.k = 0; front.add(g); return g; }
    const im = (await load(s.dal)).image, c = document.createElement('canvas'); c.width = 450; c.height = Math.round(450 * im.height / im.width); const x = c.getContext('2d'); x.filter = 'blur(3px)'; x.drawImage(im, 8, 8, c.width - 16, c.height - 16); const t = new THREE.CanvasTexture(c); t.colorSpace = THREE.SRGBColorSpace;
    const g = new THREE.Group(); for (const [sx, rot] of [[-1, 0], [1, 0]]) { const m = new THREE.Mesh(new THREE.PlaneGeometry(1, c.height / c.width), new THREE.MeshBasicMaterial({ map: t, transparent: true, depthWrite: false, depthTest: false, fog: false, color: s.gece ? '#8fa0d0' : '#f2f2ea' })); m.scale.x = -sx < 0 ? -1 : 1; m.userData.sx = sx; m.rotation.z = rot; m.renderOrder = 5; g.add(m); } g.visible = false; g.userData.k = 0; front.add(g); return g;
  }));

  /* ---- ördek ---- */
  const duck = makeDuck({ env, detail: small ? 0.8 : 1.1 }), dk = new THREE.Group(); dk.add(duck.root); dk.position.y = Y0; dk.visible = false; book.add(dk);
  const ripple = new THREE.Mesh(new THREE.RingGeometry(0.86, 0.91, 48), new THREE.MeshBasicMaterial({ color: '#fff', transparent: true, opacity: 0, depthWrite: false })); ripple.rotation.x = -Math.PI / 2; book.add(ripple);
  const ordekVar = (i) => veri.ordek !== false && !!spreads[i]?.ordek?.acik, placeDuck = (i) => { const d = spreads[i].ordek; return { x: d.x, y: Y0 + d.y, z: d.z }; };

  /* ---- kamera ---- */
  let kalite = 1, kare = 0; // cihaz zorlanırsa çözünürlük kendiliğinden düşer
  const size = { w: 1, h: 1, port: false }, cam = { zoom: 1.0, pitch: 0.3, yaw: 0, ty: 1.2 };
  function resize() {
    const r = canvas.parentElement.getBoundingClientRect(); size.w = r.width; size.h = r.height; size.port = r.width / r.height < 0.8;
    renderer.setPixelRatio(oran || Math.min(devicePixelRatio || 1, small ? 1.6 : 1.5) * kalite); renderer.setSize(r.width, r.height, false); camera.aspect = r.width / r.height;
    const tan = Math.tan(camera.fov * Math.PI / 360), d = 2.2, hh = d * tan, hw = hh * camera.aspect, s = Math.min(.72, hw * (size.port ? 1.0 : .5)), off = size.h * (size.port ? .16 : .15); dallar.forEach((g) => g.children.forEach((m) => { m.scale.set(-m.userData.sx * s, s, 1); m.userData.p = [m.userData.sx * (hw - s * .24), -hh * (1 - 2 * off / size.h) + s * .2, -d]; }));
    camera.setViewOffset(size.w, size.h, 0, -off, size.w, size.h); dirty = true;
    if (cur >= 0 && !busy) sigdir(cur);
  }
  function kur(k, zoom, p, y, geri) { // geri: kitabın alt kenarı yerinde kalarak sahne küçülür
    const tan = Math.tan(k.fov * Math.PI / 360), needW = size.port ? 6.2 : 9.2, needH = size.port ? 7.6 : 6.1, d0 = Math.max(needW / (2 * tan * k.aspect), needH / (2 * tan)), dist = d0 * zoom * geri, ty = cam.ty + .33 * 2 * tan * d0 * (geri - 1);
    k.position.set(Math.sin(y) * Math.cos(p) * dist, ty + Math.sin(p) * dist, Math.cos(y) * Math.cos(p) * dist); k.lookAt(0, ty, 0); k.updateProjectionMatrix(); return dist;
  }
  function placeCam() { const dist = kur(camera, cam.zoom, cam.pitch + (size.port ? .1 : 0) + look.y * -.03, cam.yaw + look.x * .1, yer1.geri); scene.fog.near = dist + 2; scene.fog.far = dist + 25; }
  /* Yazı ve düğmelerin altında kalan parça olmasın: üst üste gelen varsa sahne o kadar geri çekilir */
  const yer1 = { geri: 1 };
  function sigdir(i, sure = 0) {
    const e = engel?.(i), k = new THREE.PerspectiveCamera(camera.fov, camera.aspect, camera.near, camera.far), v = new THREE.Vector3(); let geri = 1; k.view = { ...camera.view };
    if (e) for (; geri < 1.36; geri += .02) {
      kur(k, 1, .19 + (size.port ? .1 : 0), 0, geri); k.updateMatrixWorld();
      const carpan = spreads[i].parcalar.some((L) => { const ust = Y0 + (L.y || 0) + L.w * L.r * (L.hs || 1); v.set(L.x - L.w / 2, ust, L.z).project(k); const x0 = (v.x + 1) / 2 * size.w, y = (1 - v.y) / 2 * size.h; v.set(L.x + L.w / 2, ust, L.z).project(k); return y < e.alt + 8 && x0 < e.sag + 6 && (v.x + 1) / 2 * size.w > e.sol - 6; });
      if (!carpan) break;
    }
    gsap.killTweensOf(yer1); if (still || !sure) yer1.geri = geri; else tw(yer1, { geri, duration: sure, ease: 'power2.inOut' }); dirty = true;
  }

  /* ---- akış ---- */
  let cur = -1, target = 0, busy = false, still = !motion, dirty = true, visible = true, dead = false; const look = { x: 0, y: 0 }, ready = spreads.map(() => null);
  ready[0] = buildSpread(0); paint(0, 0, 0); await ready[0]; let acildi; const ilk = new Promise((r) => { acildi = r; }), later = (async () => { await ilk; for (let i = 1; i < spreads.length; i++) { ready[i] = buildSpread(i); await ready[i]; } })();
  function pop(i, fast) {
    const g = groups[i]; g.visible = true; around[i].visible = true; dallar[i].visible = true;
    for (const o of g.userData.layers) { gsap.killTweensOf(o.fold); if (still) { setFold(o, 0); continue; } tw(o.fold, { v: 0, duration: fast ? 0.35 : 1.05, delay: fast ? 0 : (o.z + 2) * 0.13 + (o.i % 3) * 0.05, ease: fast ? 'power2.out' : 'elastic.out(1,0.66)', onUpdate: () => setFold(o, o.fold.v) }); }
    for (const o of around[i].userData.items) { gsap.killTweensOf(o.hg.scale); if (still) o.hg.scale.setScalar(1); else tw(o.hg.scale, { x: 1, y: 1, z: 1, duration: fast ? .3 : .9, delay: fast ? 0 : .25 + (o.i % 6) * .07, ease: fast ? 'power2.out' : 'back.out(1.5)' }); }
    gsap.killTweensOf(dallar[i].userData); if (still) dallar[i].userData.k = 1; else tw(dallar[i].userData, { k: 1, duration: 1.4, delay: .3, ease: 'power3.out' });
  }
  async function fold(i) {
    const g = groups[i]; if (still) { g.userData.layers.forEach((o) => setFold(o, 1)); around[i].userData.items.forEach((o) => o.hg.scale.setScalar(.001)); dallar[i].userData.k = 0; } else {
      for (const o of g.userData.layers) { gsap.killTweensOf(o.fold); tw(o.fold, { v: 1, duration: 0.34, delay: (2 - o.z) * 0.03, ease: 'power2.in', onUpdate: () => setFold(o, o.fold.v) }); }
      for (const o of around[i].userData.items) { gsap.killTweensOf(o.hg.scale); tw(o.hg.scale, { x: .001, y: .001, z: .001, duration: .34, delay: (o.i % 5) * .03, ease: 'power2.in' }); }
      gsap.killTweensOf(dallar[i].userData); tw(dallar[i].userData, { k: 0, duration: .5, ease: 'power2.in', onComplete: () => { if (cur !== i) dallar[i].visible = false; } }); await wait(0.48);
    } g.visible = false; around[i].visible = false; if (still) dallar[i].visible = false;
  }
  function moveDuck(i, dur) {
    gsap.killTweensOf([dk.position, dk.rotation, dk.scale]); if (!ordekVar(i)) { dk.visible = false; return; } const p = placeDuck(i), d = spreads[i].ordek; if (!dk.visible) { dk.position.set(p.x, p.y, p.z); dk.scale.setScalar(.01); } dk.visible = true; if (still) { dk.position.set(p.x, p.y, p.z); dk.rotation.y = -d.don; dk.scale.setScalar(d.s); return; }
    tw(dk.position, { x: p.x, z: p.z, duration: dur, ease: 'sine.inOut' }); tw(dk.position, { keyframes: [{ y: Y0 + 2.3, duration: dur * .55, ease: 'power2.out' }, { y: p.y, duration: dur * .45, ease: 'power2.in' }] });
    tw(dk.rotation, { y: -d.don - Math.PI * 2 * Math.round((-d.don - dk.rotation.y) / -(Math.PI * 2)), duration: dur }); tw(dk.scale, { x: d.s, y: d.s, z: d.s, duration: dur }); duck.flap(Math.round(dur * 4));
  }
  async function run() {
    if (busy) return; busy = true;
    while (cur !== target && !dead) {
      const from = cur, dir = Math.sign(target - cur), next = cur + dir, more = next !== target; await ready[next]; if (!groups[next]) { await later; }
      if (!still) { gsap.killTweensOf(cam); tw(cam, { zoom: 1.14, pitch: .5, duration: .8, ease: 'power2.inOut' }); }
      await fold(from); sigdir(next, 1.4); moveDuck(next, 1.05); const c = { t: 0 }, dur = more ? .5 : 1.0; if (still) paint(next, next, 0); else tw(c, { t: 1, duration: dur + .35, ease: 'sine.inOut', onUpdate: () => paint(from, next, c.t) });
      const si = dir > 0 ? from : next; if (still) setSheet(si, dir > 0 ? 1 : 0); else await new Promise((r) => { const p = { t: sheets[si].t }; tw(p, { t: dir > 0 ? 1 : 0, duration: more ? 0.5 : 0.9, ease: 'power1.inOut', onUpdate: () => setSheet(si, p.t, dir), onComplete: r }); });
      cur = next; pop(cur, more); if (!more && !still) { gsap.killTweensOf(cam); tw(cam, { zoom: 1, pitch: .19, duration: 2.2, ease: 'power3.out' }); } if (more) await wait(0.12); dirty = true;
    } busy = false;
  }
  async function open() {
    busy = true; cam.pitch = .19;
    if (still) { cur = 0; sigdir(0); moveDuck(0); pop(0); } else {
      hinge.rotation.z = -Math.PI; spineH.rotation.z = -Math.PI / 2; spine.position.y = -0.02; book.position.set(-PW / 2 * .78, 1.4, 0); book.rotation.x = 0.85; book.scale.setScalar(0.75); cam.pitch = .3; cam.zoom = 1.04;
      halkalar.forEach((m) => { m.position.y = -1.6; }); tepeler.forEach((m) => { m.position.y = -8; }); await wait(0.5);
      tw(book.rotation, { x: 0, duration: 1.15, ease: 'power3.inOut' }); tw(book.position, { x: 0, y: 0, duration: 1.15, ease: 'power3.inOut' }); tw(book.scale, { x: 1, y: 1, z: 1, duration: 1.15 }); tw(cam, { pitch: .46, zoom: 1.12, duration: 1.2, ease: 'power2.inOut' });
      tw(hinge.rotation, { z: 0, duration: 1.25, delay: 0.35, ease: 'power2.inOut' }); tw(spineH.rotation, { z: 0, duration: 1.25, delay: 0.35, ease: 'power2.inOut' }); tw(spine.position, { y: -Y0 + 0.024, duration: 1.25, delay: 0.35, ease: 'power2.inOut' });
      halkalar.forEach((m, i) => tw(m.position, { y: m.userData.y, duration: 1.1, delay: .8 + i * .09, ease: 'back.out(1.4)' })); tepeler.forEach((m, i) => tw(m.position, { y: m.userData.y, duration: 1.4, delay: 1.0 + i * .13, ease: 'power3.out' }));
      await wait(1.4); cur = 0; sigdir(0, 1.4); pop(0); tw(cam, { pitch: .19, zoom: 1, duration: 2.6, ease: 'power3.inOut' }); if (!ordekVar(0)) { busy = false; dirty = true; run(); return; } const p = placeDuck(0), d = spreads[0].ordek; dk.visible = true; dk.scale.setScalar(d.s); dk.rotation.y = -d.don - 3; dk.position.set(p.x, Y0 + 4.4, p.z);
      tw(dk.rotation, { y: -d.don, duration: .9, delay: .3 }); await new Promise((r) => tw(dk.position, { y: p.y, duration: 0.75, delay: 0.45, ease: 'power2.in', onComplete: r })); splash(); duck.hop(0.16);
    } busy = false; dirty = true; run();
  }
  function splash() { const d = spreads[cur]?.ordek; if (!d?.yuz || still || d.y > .2 || !dk.visible) return; ripple.position.set(d.x, Y0 + 0.03, d.z); gsap.fromTo(ripple.scale, { x: .5, y: .34 }, { x: 1.5, y: .95, duration: 1.3, ease: 'power2.out' }); gsap.fromTo(ripple.material, { opacity: .85 }, { opacity: 0, duration: 1.3 }); }

  /* ---- etkileşim ---- */
  const ray = new THREE.Raycaster(), mouse = new THREE.Vector2(9, 9), gaze = { x: 0, y: 0 }; let hot = null;
  const hit = (e) => { const r = canvas.getBoundingClientRect(); mouse.set((e.clientX - r.left) / r.width * 2 - 1, -(e.clientY - r.top) / r.height * 2 + 1); ray.setFromCamera(mouse, camera); const a = cur >= 0 ? ray.intersectObjects(pickable.filter((m) => m.userData.si === cur), false)[0] : null, b = dk.visible && ray.intersectObject(duck.root, true)[0]; return b && (!a || b.distance < a.distance) ? 'duck' : a ? a.object.userData.layer : null; };
  const setHot = (o) => { if (o === hot) return; if (hot?.mesh) tw(hot.inner.scale, { x: 1, y: 1, duration: .3 }); hot = o; canvas.style.cursor = o ? 'pointer' : ''; if (o?.mesh) tw(o.inner.scale, { x: 1.09, y: 1.09, duration: .45, ease: 'back.out(3)' }); dirty = true; };
  canvas.addEventListener('pointermove', (e) => { if (duzen?.surukle) return; const o = hit(e); gaze.x = mouse.x; gaze.y = mouse.y; setHot(o); }); canvas.addEventListener('pointerleave', () => { gaze.x = gaze.y = 0; setHot(null); });
  let trick = 0; canvas.addEventListener('click', (e) => { if (duzen) return; const o = hit(e); if (o === 'duck') { if (still) return; duck.quack(); [() => duck.hop(0.5), () => duck.wave(), () => duck.flap(5)][trick++ % 3](); splash(); } else if (o) onLink(o); });

  const bul = (tur, no) => (tur === 'cevre' ? around[cur]?.userData.items : tur === 'parcalar' ? groups[cur]?.userData.layers : null)?.find((q) => q.no === no);

  /* ---- döngü ---- */
  const t0 = performance.now(); let blinkAt = 2, raf, fps = [], lastT = 0;
  function live(o, t, node, base) { const k = o.i * 1.7; if (o.sway) node.rotation.z = Math.sin(t * 1.1 + k) * o.sway; if (o.drift) base.position.x = o.x + Math.sin(t * .35 + k) * o.drift; if (o.slide) base.position.x = o.x + Math.sin(t * .8 + k) * o.slide; if (o.hava) base.position.x = o.x + Math.sin(t * .12 * o.hava + k) * 1.1; }
  function frame(now) {
    raf = requestAnimationFrame(frame); if (!oran && erken(now, lastT)) return; if (!visible || document.hidden) { lastT = 0; return; } if (still && !dirty) return; dirty = false;
    const t = (now - t0) / 1000; if (lastT) { fps.push(now - lastT); if (fps.length > 120) fps.shift(); } lastT = now;
    if (!still) {
      look.x += (gaze.x - look.x) * .045; look.y += (gaze.y - look.y) * .045; cam.yaw = Math.sin(t * .22) * .035;
      for (let i = 0; i < DN; i++) { const o = dk0[i]; dp[i * 3] = o.x + Math.sin(t * .3 * o.v + o.s) * .8; dp[i * 3 + 1] = ((o.y + (night > .5 ? Math.sin(t * .5 * o.v + o.s) * .4 : -t * .11 * o.v)) % 6 + 6) % 6 + .2; dp[i * 3 + 2] = o.z + Math.cos(t * .25 * o.v + o.s) * .6; } dust.geometry.attributes.position.needsUpdate = true; dust.material.size = night > .5 ? .13 + Math.sin(t * 2.4) * .02 : .1;
      if (cur >= 0) {
        for (const o of groups[cur].userData.layers) { live(o, t, o.inner, o.hinge); if (o.bob) o.mesh.position.y = o.y0 + Math.sin(t * 1.2 + o.i * 1.7) * o.bob; if (o.spin) o.mesh.rotation.z = t * o.spin; if (o.beam) { o.beam.rotation.z = .12 + Math.sin(t * .45) * .16; o.beam.material.opacity = .26 + Math.sin(t * .9) * .06; } }
        for (const o of around[cur].userData.items) { live(o, t, o.m, o.hg); if (o.bob) o.m.position.y = Math.sin(t + o.i) * o.bob; }
        const d = spreads[cur].ordek; duck.root.position.y = d.yuz ? Math.sin(t * 1.6) * 0.05 : 0; duck.root.rotation.z = d.yuz ? Math.sin(t * 1.3) * 0.045 : 0; duck.root.scale.y = 1 + Math.sin(t * 2.2) * 0.008; const f = duck.face.rotation; f.y += (gaze.x * -0.55 + Math.sin(t * .5) * .08 - f.y) * .08; f.z += (gaze.y * .3 - f.z) * .08; if (t > blinkAt) { duck.blink(); blinkAt = t + 2 + Math.random() * 3; }
      }
    }
    for (const g of dallar) if (g.visible) g.children.forEach((m) => { const [x, y, z] = m.userData.p, k = g.userData.k; m.position.set(x + m.userData.sx * (1 - k) * 1.1 - look.x * .07, y - (1 - k) * .6 - look.y * .04, z); m.rotation.z = m.userData.sx * Math.sin(t * .7 + m.userData.sx) * .018; });
    placeCam(); kare++; renderer.shadowMap.needsUpdate = still || busy || kare % 3 === 0; renderer.render(scene, camera);
    if (busy || cur < 0) fps.length = 0; else if (kare % 60 === 0 && fps.length >= 110) { const a = [...fps].sort((p, q) => p - q)[fps.length >> 1]; if (!oran && a > 24 && kalite > .75) { kalite -= .1; fps.length = 0; resize(); } }
  }
  renderer.shadowMap.autoUpdate = false; const io = new IntersectionObserver((es) => { visible = es.at(-1).isIntersecting; dirty = true; }); io.observe(canvas); const ro = new ResizeObserver(resize); ro.observe(canvas.parentElement); resize(); placeCam(); await hazirla(renderer, scene, camera); acildi(); raf = requestAnimationFrame(frame);
  return {
    open, goTo(i) { target = Math.max(0, Math.min(last, i)); if (cur >= 0) run(); }, get spread() { return cur; },
    setMotion(on) { still = !on; if (still && cur >= 0 && !busy) { groups[cur].userData.layers.forEach((o) => { gsap.killTweensOf(o.fold); setFold(o, 0); }); moveDuck(cur); } dirty = true; },
    // Yalnız paneldeki düzenleyici kullanır: sayfayı yeni hâliyle yerinde kurar, parçayı seçer, sürüklenen yeri hesaplar
    hepsi: later,
    async yenile(i, s) {
      const g0 = groups[i], w0 = around[i]; Object.assign(spreads[i], s); pal[i] = palet(s); await buildSpread(i); pickable.splice(0, pickable.length, ...pickable.filter((m) => m.userData.si !== i || groups[i].getObjectById(m.id) || around[i].getObjectById(m.id)));
      for (const g of [g0, w0]) { g.removeFromParent(); g.traverse((q) => { q.geometry?.dispose(); if (q.material !== white) q.material?.dispose(); }); } if (cur !== i) return; groups[i].visible = around[i].visible = true; groups[i].userData.layers.forEach((o) => setFold(o, 0)); around[i].userData.items.forEach((o) => o.hg.scale.setScalar(1)); paint(i, i, 0); const e = still; still = true; moveDuck(i); still = e; dirty = true;
    },
    sec(e) { const o = hit(e); return o === 'duck' ? { ordek: true } : o ? { tur: o.tur, i: o.no } : null; },
    tasi(tur, no, x, y, z) { dirty = true; if (tur === 'ordek') { dk.position.set(x, Y0 + y, z); return; } const o = bul(tur, no); if (!o) return; const g = o.hinge || o.hg; o.x = x; o.z = z; g.position.x = x; g.position.z = z; if (o.hinge) { const f = y - (o.y || 0); o.mesh.position.y += f; o.y0 += f; } else if (y) g.position.y = y; o.y = y; },
    // z verilirse o derinlikteki dik düzlemde, verilmezse yere paralel düzlemde farenin gösterdiği nokta
    yer(e, y = 0, z = null) { const r = canvas.getBoundingClientRect(); mouse.set((e.clientX - r.left) / r.width * 2 - 1, -(e.clientY - r.top) / r.height * 2 + 1); ray.setFromCamera(mouse, camera); return ray.ray.intersectPlane(z === null ? new THREE.Plane(new THREE.Vector3(0, 1, 0), -Y0 - y) : new THREE.Plane(new THREE.Vector3(0, 0, 1), -z), new THREE.Vector3()); },
    kutu(tur, no) { const o = bul(tur, no), n = tur === 'ordek' ? (dk.visible ? dk : null) : o?.mesh; if (!n) return null; n.updateWorldMatrix(true, true); const b = new THREE.Box3().setFromObject(n), v = new THREE.Vector3(), xs = [], ys = []; for (let k = 0; k < 8; k++) { v.set(k & 1 ? b.max.x : b.min.x, k & 2 ? b.max.y : b.min.y, k & 4 ? b.max.z : b.min.z).project(camera); xs.push((v.x + 1) / 2 * size.w); ys.push((1 - v.y) / 2 * size.h); } return [Math.min(...xs), Math.min(...ys), Math.max(...xs), Math.max(...ys)]; },

    stats: () => ({ kalite, fps: +(1000 / (fps.reduce((a, b) => a + b, 0) / fps.length)).toFixed(1), worst: Math.round(Math.max(...fps)), calls: renderer.info.render.calls, tris: renderer.info.render.triangles }),
    destroy() { dead = true; cancelAnimationFrame(raf); io.disconnect(); ro.disconnect(); renderer.dispose(); renderer.forceContextLoss(); },
  };
}
