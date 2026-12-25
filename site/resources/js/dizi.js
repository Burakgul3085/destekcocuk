// Seri sayfasının açılışı: kitaplar sırayla ayağa kalkar, kumaş ayraç şeridi birinciden sonuncuya hepsinin önünden geçip aşağıdaki okuma yoluna iner.
import * as THREE from 'three';
import { cizici, erken, hazirla } from './cizim.js';
import gsap from 'gsap';
import { $, $$ } from './ortak.js';
import { dongu } from './kurulu.js';
import { UZAK, clamp, isiklar, kadraj, kitaplik, lerp, yumusak } from './takim-parca.js';

const P = 100, BOL = 420, EN = .3, ON = .62; // EN: şeridin eni, ON: kitapların önünden geçtiği derinlik
export async function createDizi(kok, cikis) {
  const tuval = $('canvas', kok), liste = $('.dizi', kok), linkler = $$('a', liste), v = JSON.parse(kok.dataset.dizi), kucuk = innerWidth < 760, v3 = (x, y, z) => new THREE.Vector3(x, y, z);
  const renderer = cizici({ canvas: tuval, antialias: true, alpha: true, powerPreference: 'high-performance' }); renderer.shadowMap.enabled = true; renderer.shadowMap.type = THREE.PCFShadowMap; renderer.shadowMap.autoUpdate = false;
  const scene = new THREE.Scene(), camera = new THREE.PerspectiveCamera(), gun = isiklar(scene, kucuk), K = await kitaplik(renderer), golge = () => { const m = new THREE.Mesh(new THREE.PlaneGeometry(1, 1), new THREE.ShadowMaterial({ color: '#4A3520', opacity: .17 })); m.receiveShadow = true; return m; }, duvar = golge(), yer = golge(), raflar = new THREE.Group(); scene.add(duvar, yer, raflar); const rafM = K.mat({ color: '#FFF9EA', map: K.kagit });
  const kitaplar = await Promise.all(linkler.map(async (a, i) => { const b = await K.kitap(v.kitaplar[i], 1), t = new THREE.Group(); b.g.position.y = .5; t.add(b.g); scene.add(t); return { ...b, a, t, i, li: a.parentElement, u: 0, ust: 0, o: 0 }; }));

  /* ---- şerit: dikişli kumaş, iki yüzlü ---- */
  const kumas = K.ciz(256, 64, (x, w, h) => { x.fillStyle = v.ton[3]; x.fillRect(0, 0, w, h); for (let i = 0; i < w; i += 4) { x.fillStyle = i % 8 ? '#ffffff10' : '#00000012'; x.fillRect(i, 0, 2, h); } x.fillStyle = v.ton[1]; for (const y of [7, h - 11]) for (let i = 6; i < w; i += 32) x.fillRect(i, y, 19, 4); }); kumas.wrapS = THREE.RepeatWrapping;
  const sg = new THREE.BufferGeometry(), ix = []; for (let i = 0; i < BOL; i++) { const a = i * 2; ix.push(a, a + 1, a + 2, a + 1, a + 3, a + 2); } for (const [ad, n] of [['position', 3], ['normal', 3], ['uv', 2]]) sg.setAttribute(ad, new THREE.BufferAttribute(new Float32Array((BOL + 1) * 2 * n), n)); sg.setIndex(ix);
  const serit = new THREE.Mesh(sg, K.mat({ map: kumas, side: THREE.DoubleSide })); serit.castShadow = serit.receiveShadow = true; serit.frustumCulled = false; scene.add(serit); const yol = { u: 0 };
  let W = 1, H = 1, goz = null;

  function boyut() {
    const r = tuval.getBoundingClientRect(), l = liste.getBoundingClientRect(); if (!r.width || !l.width) return; W = r.width / P; H = r.height / P;
    renderer.setPixelRatio(Math.min(devicePixelRatio || 1, 1.75, Math.sqrt(4.2e6 / (r.width * r.height))) * s.kalite); renderer.setSize(r.width, r.height, false);
    const kw = linkler.map((a) => { const q = a.getBoundingClientRect(); return { x: (q.left + q.width / 2 - r.left) / P, y: -(q.bottom - r.top) / P, w: q.width / P }; }), taban = Math.min(...kw.map((q) => q.y)), arka = -2.6, sol = (l.left - r.left) / P, sag = (l.right - r.left) / P;
    goz = v3((l.left + l.width / 2 - r.left) / P, taban + Math.min(2.6, l.height / P * .62), 0); kadraj(camera, { sol: 0, sag: W, ust: 0, alt: -H }, goz.x, goz.y); gun.alan(goz.x, taban + 1.6, Math.max(7, l.width / P + 2), 7);
    duvar.scale.set(W * 3, H * 3, 1); duvar.position.set(W / 2, -H / 2, arka); yer.scale.set(W * 3, 9, 1); yer.rotation.x = -Math.PI / 2; yer.position.set(W / 2, taban - .01, arka + 4.5);
    const satirlar = new Map(); kitaplar.forEach((b, i) => { const q = kw[i], ust = q.y - taban > .3, z = ust ? -.5 : 0, on = z + .15, c = (UZAK - on) / UZAK; b.k = q.w / b.w * c; b.yer = v3(goz.x + (q.x - goz.x) * c, goz.y + (q.y - goz.y) * c, z); const a = Math.round(q.y * 5), d = satirlar.get(a) ?? { l: [], y: b.yer.y, z, ust }; d.l.push(b); satirlar.set(a, d); });
    raflar.traverse((m) => m.geometry?.dispose()); raflar.clear(); const sira = [...satirlar.values()], nokta = [], ek = (x, y, z, d = 0) => nokta.push({ p: v3(x, y, z), d }); // d: 0 şerit dik durur, 1 aşağı sarkar
    sira.forEach((q, n) => {
      const x0 = Math.min(...q.l.map((b) => b.yer.x - b.w * b.k / 2)), x1 = Math.max(...q.l.map((b) => b.yer.x + b.w * b.k / 2)), y = q.y + EN * .5 + .015, z = q.z + ON; if (q.ust) { const pay = clamp(x0 - sol, .15, .55); raflar.add(K.blok(x1 - x0 + pay * 2, .14, 1.5, rafM, (x0 + x1) / 2, q.y - .075, q.z + .15)); }
      if (!n) { const uc = clamp(x0 - sol, .35, 1.5); ek(x0 - uc, y + uc * .33, z - 1.1); ek(x0 - uc * .47, y + uc * .08, z - .5); }
      q.l.forEach((b, i) => { ek(b.yer.x - b.w * b.k * .3, y, z + .1); ek(b.yer.x + b.w * b.k * .3, y, z + .1); if (i < q.l.length - 1) { const o = q.l[i + 1]; ek((b.yer.x + b.w * b.k / 2 + o.yer.x - o.w * o.k / 2) / 2, y, z - .42); } });
      if (n < sira.length - 1) { const alt = sira[n + 1], a0 = Math.min(...alt.l.map((b) => b.yer.x - b.w * b.k / 2)), ya = alt.y + EN / 2 + .015; ek(x1 + .42, y - .3, z - .3); ek(x1 + .1, lerp(y, ya, .3), -1.2); ek((x0 + x1) / 2, lerp(y, ya, .42), -1.6); ek(a0 - .1, lerp(y, ya, .7), -1.1); ek(a0 - .4, ya + .1, alt.z + ON - .4); }
      else { const X = cikis() / P - r.left / P; ek(Math.max(x1 + .25, Math.min(X - .3, x1 + .5)), y, z - .1, .1); ek(lerp(x1 + .4, X, .75), y - .12, z + .35, .5); ek(X, lerp(y, -H, .42), .55, 1); ek(X, -H + .45, .06, 1); ek(X, -H - .35, 0, 1); }
    });
    const egri = new THREE.CatmullRomCurve3(nokta.map((q) => q.p), false, 'centripetal'), N = nokta.length - 1, p = sg.attributes.position, nr = sg.attributes.normal, uv = sg.attributes.uv, ust = v3(0, 1, 0), g = v3(), t = v3(), m = v3(); let boy = 0, once = null;
    // Şeridin her noktası: yön, en ve yüzey dikmesi
    for (let i = 0; i <= BOL; i++) { const u = i / BOL, q = egri.getPoint(u), f = u * N, a = Math.min(N - 1, Math.floor(f)), d = yumusak(lerp(nokta[a].d, nokta[a + 1].d, f - a)); egri.getTangent(u, t); g.set(lerp(0, 1, d), 1 - d, 0).addScaledVector(t, -g.dot(t)).normalize(); if (g.lengthSq() < .1) g.copy(ust); m.crossVectors(t, g).normalize(); if (m.z < 0) m.negate(); if (once) boy += once.distanceTo(q); once = q; for (const [k, e] of [[0, .5], [1, -.5]]) { p.setXYZ(i * 2 + k, q.x + g.x * EN * e, q.y + g.y * EN * e, q.z + g.z * EN * e); nr.setXYZ(i * 2 + k, m.x, m.y, m.z); uv.setXY(i * 2 + k, boy / 1.2, k ? 0 : 1); } }
    p.needsUpdate = nr.needsUpdate = uv.needsUpdate = true; for (const b of kitaplar) { let en = 1e9; for (let i = 0; i <= BOL; i += 2) { const d = Math.abs(p.getX(i * 2) - b.yer.x) + Math.abs(p.getY(i * 2) - b.yer.y) * 3; if (d < en) { en = d; b.o = i / BOL; } } const on = b.yer.z + ON + .1; b.li.style.setProperty('--ky', `${Math.round(-(goz.y + (b.yer.y + EN * .5 - goz.y) * UZAK / (UZAK - on)) * P - (b.li.getBoundingClientRect().bottom - r.top))}px`); }
    s.boya();
  }
  function ciz() {
    for (const b of kitaplar) { const e = yumusak(b.ust), u = b.u; b.t.visible = u > .01; b.t.position.set(b.yer.x, b.yer.y + e * .1, b.yer.z - (1 - Math.min(1, u)) * .8 + e * .25); b.t.rotation.x = (1 - u) * -1.5; b.t.scale.setScalar(b.k * (1 + e * .045)); b.g.rotation.y = lerp(.16, .4, e); }
    sg.setDrawRange(0, Math.round(BOL * clamp(yol.u, 0, 1)) * 6); renderer.shadowMap.needsUpdate = true; renderer.render(scene, camera);
  }
  const git = (o, x) => gsap.to(o, { onUpdate: s.boya, ...x });
  // Şerit ilerler, uğradığı kitap ayağa kalkar
  const s = dongu(kok, { ciz, boyut, basla() { const sure = 1.5 + kitaplar.length * .12; git(yol, { u: 1, duration: sure, delay: .25, ease: 'none', onComplete: () => kok.classList.add('bagli') }); for (const b of kitaplar) git(b, { u: 1, duration: .8, delay: .1 + b.o * sure * .8, ease: 'back.out(1.35)' }); } });
  for (const b of kitaplar) for (const [o, d] of [['pointerenter', 1], ['focus', 1], ['pointerleave', 0], ['blur', 0]]) b.a.addEventListener(o, () => git(b, { ust: d, duration: .4, ease: 'power2.out', overwrite: 'auto' }));
  boyut(); await hazirla(renderer, scene, camera); ciz(); s.izle();
  return { ac(on) { if (!on && s.durum().basladi) { gsap.killTweensOf([yol, ...kitaplar]); yol.u = 1; kok.classList.add('bagli'); kitaplar.forEach((b) => { b.u = 1; b.ust = 0; }); } s.ac(on); }, boyut, durum: () => ({ ...s.durum(), serit: yol.u, u: kitaplar.map((b) => +b.u.toFixed(2)), ucgen: renderer.info.render.triangles }) };
}
