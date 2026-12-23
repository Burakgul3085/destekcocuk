// Hikâye ağacının parçaları: tek parçaya toplanan ev, yaprak öbeği, kemerli pencere. agac.js (bütün ağaç) ile oda.js (evin içi) kullanır.
import * as THREE from 'three';
import { mergeGeometries } from 'three/addons/utils/BufferGeometryUtils.js';

const PI = Math.PI;
export const EV = [{ d: '#E4604A', k: '#FFD27A', c: '#3C93A8' }, { d: '#3FA3B5', k: '#FFB900', c: '#E4604A' }, { d: '#F2A93F', k: '#7C5CB8', c: '#7C5CB8' }, { d: '#8C68C4', k: '#FF9DB0', c: '#F2A93F' }], KALEM = ['#F2674A', '#FFB900', '#5CB878', '#3DA5B8', '#7C5CB8', '#FF8FA3', '#F28C28'];
export const rastgele = (q = 7) => () => (q = (q * 16807) % 2147483647) / 2147483647;

// Renkleri köşelerinde taşıyan parçaları tek örgüde toplar: bir ev bir kerede çizilir
export class Yigin {
  constructor() { this.p = []; }
  ekle(g, renk, { x = 0, y = 0, z = 0, rx = 0, ry = 0, rz = 0, sx = 1, sy = 1, sz = 1 } = {}, ust = null) {
    const k = g.index ? g.toNonIndexed() : g.clone(), m = new THREE.Matrix4().compose(new THREE.Vector3(x, y, z), new THREE.Quaternion().setFromEuler(new THREE.Euler(rx, ry, rz)), new THREE.Vector3(sx, sy, sz)), c = new THREE.Color(renk), n = k.attributes.position.count, a = new Float32Array(n * 3);
    k.applyMatrix4(ust ? m.premultiply(ust) : m); for (let i = 0; i < n; i++) a.set([c.r, c.g, c.b], i * 3); k.setAttribute('color', new THREE.BufferAttribute(a, 3)); k.clearGroups?.(); for (const ad of Object.keys(k.attributes)) if (!['position', 'normal', 'uv', 'color'].includes(ad)) k.deleteAttribute(ad); this.p.push(k); return this;
  }
  kutu(w, h, d, renk, o, ust) { return this.ekle(new THREE.BoxGeometry(w, h, d), renk, o, ust); }
  bitir() { const g = mergeGeometries(this.p); this.p.forEach((k) => k.dispose()); return g; }
}

// Üstü yuvarlak pencere biçimi; alt kenarı y'de
export const kemer = (S, w, h, k, x = 0, y = 0) => { const s = new S(); s.moveTo(x - w / 2, y); s.lineTo(x + w / 2, y); s.lineTo(x + w / 2, y + h - k); s.absellipse(x, y + h - k, w / 2, k, 0, PI, false); s.lineTo(x - w / 2, y); return s; };
export const kalip = (s, depth, n = 18) => new THREE.ExtrudeGeometry(s, { depth, bevelEnabled: false, curveSegments: n });
export const EV_EN = 1.13; // sayfadaki ev kutusunun eni, evin tabanının kaç katı (çatı taşar)
export const PEN = { w: .48, h: .47, k: .19, y: .125, z: .24 };
export const kalemG = (() => { let g; return () => g ??= { govde: new THREE.CylinderGeometry(.5, .5, 1, 6), uc: new THREE.CylinderGeometry(.13, .5, 1, 6), grafit: new THREE.ConeGeometry(.13, 1, 6), silgi: new THREE.SphereGeometry(.5, 12, 6, 0, 2 * PI, 0, PI / 2) }; })();
// Boya kalemi: ucu +y yönünde, dibi sıfırda
export function kalem(y, renk, r, boy, o = {}, ust = null) {
  const m = new THREE.Matrix4().compose(new THREE.Vector3(o.x || 0, o.y || 0, o.z || 0), new THREE.Quaternion().setFromEuler(new THREE.Euler(o.rx || 0, o.ry || 0, o.rz || 0)), new THREE.Vector3(1, 1, 1)); if (ust) m.premultiply(ust); const g = kalemG(), u = r * 2.5;
  y.ekle(g.govde, renk, { y: (boy - u) / 2, sx: r * 2, sz: r * 2, sy: boy - u }, m).ekle(g.uc, '#F6D9A8', { y: boy - u + u * .36, sx: r * 2, sz: r * 2, sy: u * .72 }, m).ekle(g.grafit, renk, { y: boy - u + u * .85, sx: r * 2, sz: r * 2, sy: u * .28 }, m).ekle(g.govde, '#D9DEE6', { y: -r * .3, sx: r * 2.08, sz: r * 2.08, sy: r * .7 }, m).ekle(g.silgi, '#FF9DB0', { y: -r * .6, rx: PI, sx: r * 2, sz: r * 2, sy: r * 1.5 }, m);
}

/** Ağaç ev: eni 1, tabanı y=0. Çatı ilk görevden gelir, öteki görevler küçük bir işaret ekler. */
export function evGeometrisi(roller, renk) {
  const y = new Yigin(), { d, k, c } = EV[renk % 4], koyu = `#${new THREE.Color(d).multiplyScalar(.72).getHexString()}`, ahsap = ['#B97C46', '#C98A4E', '#AD7140'], ana = roller[0] || 'yazar', D = .24, B = .72, H = .62;
  // taban tahtaları, köşe direkleri, alttaki kirişler
  for (let i = 0; i < 8; i++) y.kutu(.119, .05, .78, ahsap[i % 3], { x: (i - 3.5) * .124, y: -.025, z: .02 });
  y.kutu(.98, .05, .05, '#8A5630', { y: -.06, z: .34 }).kutu(.98, .05, .05, '#8A5630', { y: -.06, z: -.24 });
  for (const s of [-1, 1]) { y.kutu(.035, .2, .035, '#8A5630', { x: s * .465, y: .1, z: .37 }).kutu(.05, .025, .05, k, { x: s * .465, y: .21, z: .37 }).kutu(.025, .022, .6, '#8A5630', { x: s * .465, y: .165, z: .08 }).kutu(.035, .2, .035, '#8A5630', { x: s * .465, y: .1, z: -.2 }); }
  // gövde: ön duvarda pencere boşluğu
  const on = new THREE.Shape(); on.moveTo(-B / 2, 0); on.lineTo(B / 2, 0); on.lineTo(B / 2, H); on.lineTo(-B / 2, H); on.closePath(); on.holes.push(kemer(THREE.Path, PEN.w, PEN.h, PEN.k, 0, PEN.y));
  y.ekle(kalip(on, .04), d, { z: D - .04 }).kutu(.04, H, D * 2 - .04, d, { x: -B / 2 + .02, y: H / 2, z: -.02 }).kutu(.04, H, D * 2 - .04, d, { x: B / 2 - .02, y: H / 2, z: -.02 });
  for (const s of [.035, .085]) y.kutu(B, .008, .006, koyu, { y: s, z: D + .001 }); for (const s of [-1, 1]) y.kutu(.045, H, .02, '#FFF6E2', { x: s * (B / 2 - .012), y: H / 2, z: D + .006 });
  // çerçeve, kepenkler, çiçeklik
  const ce = kemer(THREE.Shape, PEN.w + .075, PEN.h + .065, PEN.k + .03, 0, PEN.y - .03); ce.holes.push(kemer(THREE.Path, PEN.w, PEN.h, PEN.k, 0, PEN.y)); y.ekle(kalip(ce, .035), '#FFFDF4', { z: D - .005 });
  for (const s of [-1, 1]) { const m = new THREE.Matrix4().compose(new THREE.Vector3(s * (PEN.w / 2 + .035), PEN.y, D + .02), new THREE.Quaternion().setFromEuler(new THREE.Euler(0, -s * .42, 0)), new THREE.Vector3(1, 1, 1)); y.kutu(.12, .37, .02, k, { x: s * .06, y: .185 }, m); for (const b of [.07, .3]) y.kutu(.12, .022, .012, '#FFFDF4', { x: s * .06, y: b, z: .014 }, m); }
  y.kutu(.5, .065, .075, '#A2683A', { y: .075, z: D + .06 }); const cicek = new THREE.SphereGeometry(.028, 10, 8), r = rastgele(renk * 31 + roller.length * 7 + 5); for (let i = 0; i < 9; i++) y.ekle(cicek, i % 2 ? '#4FA765' : KALEM[(i * 3 + renk) % 7], { x: (i - 4) * .055, y: .115 + r() * .02, z: D + .06 + (r() - .5) * .035, sy: i % 2 ? 1.25 : .95 });

  if (ana === 'yazar') { // çatı: ters kapanmış açık kitap
    const T = .985, E = .52, a = Math.atan2(T - H + .02, E), L = Math.hypot(E, T - H + .02) + .06, uc = new THREE.Shape(); uc.moveTo(-B / 2, H - .01); uc.lineTo(B / 2, H - .01); uc.lineTo(0, H + (B / 2) * Math.tan(a)); uc.closePath(); y.ekle(kalip(uc, .04), d, { z: D - .04 }).ekle(new THREE.CylinderGeometry(.065, .065, .02, 24), '#FFFDF4', { y: H + .1, z: D + .005, rx: PI / 2 }).ekle(new THREE.CylinderGeometry(.045, .045, .024, 24), '#FFC94D', { y: H + .1, z: D + .007, rx: PI / 2 });
    for (const s of [-1, 1]) { const m = new THREE.Matrix4().compose(new THREE.Vector3(0, T, .03), new THREE.Quaternion().setFromEuler(new THREE.Euler(0, 0, -s * a)), new THREE.Vector3(1, 1, 1)); y.kutu(L, .032, .8, c, { x: s * L / 2, y: .02 }, m).kutu(L - .05, .06, .74, '#FFF8E6', { x: s * (L - .05) / 2, y: -.026 }, m); for (const b of [-.012, -.03]) y.kutu(L - .06, .005, .004, '#D8C9A6', { x: s * (L - .05) / 2, y: b, z: .372 }, m); for (const b of [-.26, .3]) y.kutu(L * .98, .006, .03, '#FFD27A', { x: s * L / 2, y: .037, z: b }, m); }
    y.ekle(new THREE.CylinderGeometry(.045, .045, .82, 18), c, { y: T + .012, z: .03, rx: PI / 2 }).kutu(.05, .19, .008, '#E4394A', { x: .13, y: T - .2, z: .445, rz: .12 });
  } else if (ana === 'cizer') { // çatı: yan yana boya kalemleri
    const T = .97, e = .82, m = new THREE.Matrix4().compose(new THREE.Vector3(0, T, -.12), new THREE.Quaternion().setFromEuler(new THREE.Euler(PI - e, 0, 0)), new THREE.Vector3(1, 1, 1)); for (let i = 0; i < 7; i++) kalem(y, KALEM[(i + renk * 2) % 7], .073, .55 + (i % 2) * .045, { x: (i - 3) * .148 }, m);
    y.kutu(B + .02, .03, .42, '#FFF6E2', { y: H + .005, z: 0 }).kutu(B, .2, .3, d, { y: H + .1, z: -.1 }).kutu(1.0, .035, .44, '#8A5630', { y: .8, z: -.27, rx: .85 });
    const yan = new THREE.Shape(); yan.moveTo(-.26, 0); yan.lineTo(.22, 0); yan.lineTo(-.1, .3); yan.closePath(); for (const s of [-1, 1]) y.ekle(kalip(yan, .03), d, { x: s * (B / 2 - .015) + .015, y: H, ry: -PI / 2 });
  } else { // çatı: basık külah, tepede dünya küresi (küre ayrı döner)
    const kat = 3; for (let i = 0; i < kat; i++) { const a = .72 - i * .19, b = .54 - i * .19; y.ekle(new THREE.CylinderGeometry(b, a, .11, 4, 1).rotateY(PI / 4), i % 2 ? '#FFF6E2' : c, { y: H + .045 + i * .09, sz: .8 }); }
    y.ekle(new THREE.CylinderGeometry(.05, .09, .07, 20), '#8A5630', { y: H + .325 });
  }
  if (roller.length > 1) {
    if (ana !== 'cizer' && roller.includes('cizer')) kalem(y, '#FFB900', .045, .62, { x: .44, y: .03, z: .2, rz: -.08 });
    if (roller.includes('cevirmen')) y.kutu(.11, .3, .11, '#B5493A', { x: .27, y: .86, z: -.08 }).kutu(.14, .03, .14, '#FFF6E2', { x: .27, y: 1.01, z: -.08 });
  }
  return y.bitir();
}
// Saydam tuvalde ışıma: renk eklenir, saydamlık değişmez (yoksa arkadaki sayfa kararır)
export const ISIMA = { transparent: true, depthWrite: false, blending: THREE.CustomBlending, blendSrc: THREE.SrcAlphaFactor, blendDst: THREE.OneFactor, blendSrcAlpha: THREE.ZeroFactor, blendDstAlpha: THREE.OneFactor };
export const kureYeri = (roller) => roller[0] === 'cevirmen' ? { x: 0, y: 1.05, z: 0, r: .125 } : roller.includes('cevirmen') ? { x: .27, y: 1.085, z: -.08, r: .07 } : null;
export const kureCiz = (q) => { q.fillStyle = '#58BCE0'; q.fillRect(0, 0, 256, 128); q.fillStyle = '#74C878'; for (const [a, b, c, d] of [[40, 45, 24, 18], [60, 88, 14, 22], [128, 40, 20, 14], [140, 78, 20, 26], [196, 44, 34, 20], [220, 92, 16, 11]]) { q.beginPath(); q.ellipse(a, b, c, d, .3, 0, 7); q.fill(); } };

/** Yaprak öbeği: yarıçapı 1; yalnız öne bakan yüzünde yaprak vardır */
export function yaprakGeometrisi(tohum, { koyu = '#1E5F4D', orta = '#2F8760', acik = '#6CC47C', sayi = 700 } = {}) {
  const r = rastgele(tohum * 97 + 13), y = new Yigin(), toplar = [[0, 0, 0, .74]]; for (let i = 0; i < 6; i++) { const a = i / 6 * 2 * PI + r() * .5; toplar.push([Math.cos(a) * .56, Math.sin(a) * .44, (r() - .4) * .3, .34 + r() * .16]); }
  const ico = new THREE.IcosahedronGeometry(1, 3); toplar.forEach(([a, b, c, q], i) => y.ekle(ico, i % 2 ? koyu : `#${new THREE.Color(koyu).lerp(new THREE.Color(orta), .6).getHexString()}`, { x: a, y: b, z: c, sx: q, sy: q * .9, sz: q * .7 })); const govde = y.bitir();
  const poz = [], nor = [], uv = [], ren = [], A = new THREE.Vector3(), N = new THREE.Vector3(), Q = new THREE.Quaternion(), Q2 = new THREE.Quaternion(), Z = new THREE.Vector3(0, 0, 1), c1 = new THREE.Color(orta), c2 = new THREE.Color(acik), c0 = new THREE.Color(koyu), c = new THREE.Color(), P = [[0, 0, 0], [.36, .34, -.09], [.3, .78, -.07], [0, 1.15, .04], [-.3, .78, -.07], [-.36, .34, -.09]].map((p) => new THREE.Vector3(...p)), t = P.map(() => new THREE.Vector3());
  for (let i = 0; i < sayi; i++) {
    const [a, b, d, q] = toplar[Math.floor(r() * toplar.length)], u = r() * 2 * PI, v = r() ** .8; N.set(Math.cos(u) * Math.sqrt(1 - v * v), Math.sin(u) * Math.sqrt(1 - v * v), v); A.set(a + N.x * q, b + N.y * q * .9, d + N.z * q * .72);
    if (toplar.some(([e, f, g, h]) => ((A.x - e) / h) ** 2 + ((A.y - f) / h / .9) ** 2 + ((A.z - g) / h / .7) ** 2 < .7)) continue; const ust = THREE.MathUtils.clamp(A.y * .62 + .45 + (r() - .5) * .5, 0, 1); c.copy(ust < .5 ? c0 : c1).lerp(ust < .5 ? c1 : c2, ust < .5 ? ust * 2 : ust * 2 - 1);
    N.z += .7; N.normalize(); Q.setFromUnitVectors(Z, N); Q2.setFromAxisAngle(Z, Math.atan2(N.y, N.x) - PI / 2 + (r() - .5) * 1.5); Q.multiply(Q2); const b2 = .115 + r() * .07; P.forEach((p, k) => t[k].copy(p).multiplyScalar(b2).applyQuaternion(Q).add(A)); N.y += .25; N.normalize();
    for (const [e, f, g] of [[0, 1, 2], [0, 2, 3], [0, 3, 4], [0, 4, 5]]) { const s = g < 4 ? 1.1 : .88; for (const k of [e, f, g]) { poz.push(t[k].x, t[k].y, t[k].z); nor.push(N.x, N.y, N.z); uv.push(0, 0); ren.push(c.r * s, c.g * s, c.b * s); } }
  }
  const g = new THREE.BufferGeometry(); for (const [ad, d, n] of [['position', poz, 3], ['normal', nor, 3], ['uv', uv, 2], ['color', ren, 3]]) g.setAttribute(ad, new THREE.Float32BufferAttribute(d, n)); return mergeGeometries([govde, g]);
}
// Ucu incelen dal: noktalar arasında yumuşak kıvrılır
export function dalGeometrisi(noktalar, r1, r2, n = 22, m = 10, pul = 0) {
  const e = new THREE.CatmullRomCurve3(noktalar.map((p) => new THREE.Vector3(...p))), g = new THREE.TubeGeometry(e, n, 1, m, false), p = g.attributes.position, c = new THREE.Vector3(); for (let i = 0; i <= n; i++) { e.getPointAt(i / n, c); const r = THREE.MathUtils.lerp(r1, r2, (i / n) ** .8); for (let j = 0; j <= m; j++) { const k = i * (m + 1) + j, q = r * (1 + pul * Math.cos(j / m * 2 * PI * 5 + i * .35)); p.setXYZ(k, c.x + (p.getX(k) - c.x) * q, c.y + (p.getY(k) - c.y) * q, c.z + (p.getZ(k) - c.z) * q); } } g.computeVertexNormals(); return g;
}
// Ağaç sakinlerinin kolu: omuz yeri çizimin enine ve boyuna göre
export const KOL = { ordek: { en: .4, omuz: [.1, .1], kol: '#F2A100', el: '#FFC933' }, tilki: { en: .33, omuz: [.1, .16], kol: '#E8701C', el: '#FFFFFF' }, ayi: { en: .34, omuz: [.11, .17], kol: '#EE8E00', el: '#8F5D38' }, baykus: { en: .34, omuz: [.12, .18], kol: '#6B3C86', el: '#8A55A3' } };
