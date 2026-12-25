// Dört yaşayan kitap: gözleri, elleri ve ayakları var. Dışarıdan model yok, hepsi burada çizilir. Ölçü: raf y=0, kitap boyu birkaç birim.
import * as THREE from 'three';
import { cizici, erken, hazirla } from './cizim.js';

const PI = Math.PI, { clamp, lerp } = THREE.MathUtils, YER = .34;
const KITAP = [
  { x: -3.3, z: -.15, w: 1.8, h: 3.35, d: .62, renk: '#E4604A', koyu: '#B8402D', sus: 'yildiz', don: .2, hiz: 1 },
  { x: -.95, z: .1, w: 1.95, h: 2.45, d: .74, renk: '#8C68C4', koyu: '#664499', sus: 'ay', don: .12, hiz: 1.15 },
  { x: 1.32, z: -.25, w: 1.6, h: 3, d: .52, renk: '#3FAE78', koyu: '#26805A', sus: 'yaprak', don: .06, hiz: .92 },
  { x: 3.36, z: .3, w: 1.4, h: 1.75, d: .56, renk: '#FFB900', koyu: '#D98E00', sus: 'kalp', don: -.02, hiz: 1.3, kucuk: true },
];
/** Yaylı geçiş: hedefe yumuşak gider, hafifçe esner */
class Yay { constructor(x = 0, k = 90, d = 14) { this.x = this.h = x; this.v = 0; this.k = k; this.d = d; } adim(t) { this.v += ((this.h - this.x) * this.k - this.v * this.d) * t; this.x += this.v * t; return this.x; } }

export async function createKitaplar(kok) {
  const tuval = kok.querySelector('canvas'), renderer = cizici({ canvas: tuval, alpha: true, antialias: true, powerPreference: 'low-power' });
  renderer.shadowMap.enabled = true; renderer.shadowMap.type = THREE.PCFShadowMap; renderer.setClearColor(0, 0);
  const scene = new THREE.Scene(), kamera = new THREE.PerspectiveCamera(24, 1.5, 1, 60); kamera.position.set(0, 3.2, 16.4); kamera.lookAt(0, 2.05, 0);
  scene.add(new THREE.HemisphereLight('#FFFFFF', '#C9A27A', 2)); const g = new THREE.DirectionalLight('#FFF1DA', 2.1); g.position.set(-4.5, 8, 9); g.castShadow = true; g.shadow.mapSize.setScalar(1024); g.shadow.radius = 5; g.shadow.bias = -.0005; g.shadow.normalBias = .025; Object.assign(g.shadow.camera, { left: -6, right: 6, top: 6, bottom: -3, near: 1, far: 26 }); scene.add(g);
  const zemin = new THREE.Mesh(new THREE.PlaneGeometry(40, 12), new THREE.ShadowMaterial({ opacity: .3, color: '#3A1E08' })); zemin.rotation.x = -PI / 2; zemin.receiveShadow = true; scene.add(zemin);

  const boya = (color, o = {}) => new THREE.MeshStandardMaterial({ color, roughness: .62, ...o }), ag = (geo, m, ana, golge = true) => { const e = new THREE.Mesh(geo, m); e.castShadow = golge; e.receiveShadow = golge; ana.add(e); return e; };
  const beyaz = boya('#FFFFFF', { roughness: .3 }), murekkep = boya('#1B2233', { roughness: .25 }), parlak = new THREE.MeshBasicMaterial({ color: '#FFFFFF' }), eldiven = boya('#FFF3DC', { roughness: .75 }), yanak = new THREE.MeshBasicMaterial({ color: '#FF7E6E', transparent: true, opacity: .45, depthWrite: false }), dil = boya('#F0705F');
  const kure = new THREE.SphereGeometry(1, 32, 24), daire = new THREE.CircleGeometry(1, 32), parmakG = new THREE.CapsuleGeometry(.068, .17, 6, 12);
  const doku = (w, h, f) => { const c = document.createElement('canvas'); c.width = w; c.height = h; f(c.getContext('2d'), w, h); const t = new THREE.CanvasTexture(c); t.colorSpace = THREE.SRGBColorSpace; t.anisotropy = 4; return t; };
  const sayfa = doku(8, 128, (q) => { q.fillStyle = '#FFF6E2'; q.fillRect(0, 0, 8, 128); q.fillStyle = '#DCC9A4'; for (let i = 3; i < 128; i += 6) q.fillRect(0, i, 8, 1.6); });

  const SUS = {
    yildiz: (q, r) => { q.beginPath(); for (let i = 0; i < 10; i++) { const a = i * PI / 5 - PI / 2, u = i % 2 ? r * .45 : r; q.lineTo(Math.cos(a) * u, Math.sin(a) * u); } q.closePath(); q.fill(); },
    ay: (q, r) => { q.beginPath(); q.arc(0, 0, r, .6, 2 * PI - .6); q.quadraticCurveTo(-r * .45, 0, r * Math.cos(.6), r * Math.sin(.6)); q.fill(); },
    yaprak: (q, r) => { q.beginPath(); q.moveTo(0, -r); q.quadraticCurveTo(r, -r * .1, 0, r); q.quadraticCurveTo(-r, -r * .1, 0, -r); q.fill(); },
    kalp: (q, r) => { q.beginPath(); q.moveTo(0, r * .9); q.bezierCurveTo(-r * 1.5, -r * .2, -r * .6, -r * 1.2, 0, -r * .35); q.bezierCurveTo(r * .6, -r * 1.2, r * 1.5, -r * .2, 0, r * .9); q.fill(); },
  };
  /** Kapağın altın baskısı: önde çerçeve ve süs, arkada tanıtım satırları */
  const baski = (k, arka) => doku(512, Math.round(512 * k.h / k.w), (q, w, h) => {
    q.strokeStyle = q.fillStyle = '#FFF0C4'; q.globalAlpha = .8; q.lineWidth = 6; q.beginPath(); q.roundRect(34, 34, w - 68, h - 68, 26); q.stroke(); q.globalAlpha = .45; q.lineWidth = 3; q.beginPath(); q.roundRect(48, 48, w - 96, h - 96, 18); q.stroke(); q.globalAlpha = .85;
    q.save(); q.translate(w / 2, arka ? h * .24 : h - 104); SUS[k.sus](q, arka ? 54 : 30); q.restore();
    if (arka) for (let i = 0; i < 5; i++) { const en = [.62, .7, .66, .7, .4][i] * w; q.globalAlpha = .55; q.beginPath(); q.roundRect((w - en) / 2, h * .46 + i * 38, en, 13, 7); q.fill(); }
  });
  const levha = (w, h, kal, r) => { const s = new THREE.Shape(), a = w / 2 - .03, b = h / 2 - .03; s.moveTo(-a, -b); s.lineTo(a - r, -b); s.quadraticCurveTo(a, -b, a, -b + r); s.lineTo(a, b - r); s.quadraticCurveTo(a, b, a - r, b); s.lineTo(-a, b); s.closePath(); const e = new THREE.ExtrudeGeometry(s, { depth: kal - .04, bevelThickness: .02, bevelSize: .03, bevelSegments: 3, curveSegments: 8 }); e.translate(0, 0, -kal / 2 + .02); return e; };
  const yay = (r, kalin, aci) => { const e = new THREE.TorusGeometry(r, kalin, 10, 24, aci); e.rotateZ(-PI / 2 - aci / 2); return e; };

  function el(s, olcu) {
    const e = new THREE.Group(), avuc = ag(kure, eldiven, e); avuc.scale.set(.235, .22, .12); const parmaklar = [-1.5, -.5, .5, 1.5].map((i) => { const p = new THREE.Group(); p.position.set(i * .108, .13 - Math.abs(i) * .02, 0); ag(parmakG, eldiven, p).position.y = .13; e.add(p); return [p, i]; });
    const bas = new THREE.Group(); bas.position.set(-s * .17, -.03, .02); bas.rotation.z = s * .95; ag(parmakG, eldiven, bas).position.y = .12; e.add(bas); e.scale.setScalar(olcu); e.ac = (a) => { for (const [p, i] of parmaklar) p.rotation.z = -i * (.07 + a * .27); }; e.ac(0); return e;
  }
  /** Kol: omuzdan ele giden, dirsekten bükülen lastik boru; her karede yalnız noktaları yenilenir */
  const KN = 14, KM = 9; function kol(m, r) {
    const b = new THREE.BufferGeometry(), p = new Float32Array((KN + 1) * KM * 3), n = new Float32Array(p.length), ix = []; for (let i = 0; i < KN; i++) for (let j = 0; j < KM; j++) { const a = i * KM + j, c = i * KM + (j + 1) % KM; ix.push(a, c, a + KM, c, c + KM, a + KM); }
    b.setAttribute('position', new THREE.BufferAttribute(p, 3)); b.setAttribute('normal', new THREE.BufferAttribute(n, 3)); b.setIndex(ix); const o = new THREE.Mesh(b, m); o.castShadow = true; o.frustumCulled = false; const c = new THREE.Vector3(), t = new THREE.Vector3(), u = new THREE.Vector3(), v = new THREE.Vector3(), Z = new THREE.Vector3(.05, .1, 1);
    o.ciz = (A, D, B) => { for (let i = 0; i <= KN; i++) { const k = i / KN, q = 1 - k; for (const e of ['x', 'y', 'z']) { c[e] = q * q * A[e] + 2 * q * k * D[e] + k * k * B[e]; t[e] = 2 * q * (D[e] - A[e]) + 2 * k * (B[e] - D[e]); } t.normalize(); u.crossVectors(Z, t).normalize(); v.crossVectors(t, u); for (let j = 0; j < KM; j++) { const a = j / KM * 2 * PI, C = Math.cos(a), S = Math.sin(a), y = (i * KM + j) * 3; for (let e = 0; e < 3; e++) { const d = u.getComponent(e) * C + v.getComponent(e) * S; n[y + e] = d; p[y + e] = c.getComponent(e) + d * r; } } } b.attributes.position.needsUpdate = b.attributes.normal.needsUpdate = true; }; return o;
  }

  const kitaplar = KITAP.map((k, sira) => {
    const kokG = new THREE.Group(), govde = new THREE.Group(), don = new THREE.Group(); kokG.position.set(k.x, 0, k.z); kokG.add(govde); govde.add(don); scene.add(kokG);
    const kapak = boya(k.renk), koyu = boya(k.koyu), kitap = new THREE.Group(); kitap.position.y = YER + k.h / 2; don.add(kitap); const kal = .09, on = k.d / 2;
    const kapakG = levha(k.w, k.h, kal, .14); ag(kapakG, kapak, kitap).position.z = on - kal / 2; ag(kapakG, kapak, kitap).position.z = -on + kal / 2;
    const ic = ag(new THREE.BoxGeometry(k.w - .16, k.h - .16, k.d - kal * 2 + .02), new THREE.MeshStandardMaterial({ map: sayfa, roughness: .9 }), kitap); ic.position.x = -.02; const u = ic.geometry.attributes.uv, nr = ic.geometry.attributes.normal, ps = ic.geometry.attributes.position; for (let i = 0; i < u.count; i++) if (Math.abs(nr.getZ(i)) < .5) u.setXY(i, 0, (ps.getZ(i) / k.d + .5) * 1.6);
    const sirtS = new THREE.Shape(); sirtS.absellipse(0, 0, .17, on, PI / 2, PI * 1.5); sirtS.closePath(); const sirtG = new THREE.ExtrudeGeometry(sirtS, { depth: k.h, bevelEnabled: false, curveSegments: 20 }); sirtG.rotateX(PI / 2); sirtG.translate(-k.w / 2 + .02, k.h / 2, 0); ag(sirtG, koyu, kitap);
    for (const [arka, z, r] of [[false, on + .004, 0], [true, -on - .004, PI]]) { const b = ag(new THREE.PlaneGeometry(k.w - .02, k.h - .02), new THREE.MeshStandardMaterial({ map: baski(k, arka), transparent: true, roughness: .5, polygonOffset: true, polygonOffsetFactor: -1 }), kitap, false); b.receiveShadow = true; b.position.z = z; b.rotation.y = r; }

    // yüz
    const o = k.kucuk ? .92 : 1, ex = Math.min(.42, k.w * .235) * (k.kucuk ? 1.05 : 1), ey = k.h * (k.kucuk ? .12 : .17), yuz = new THREE.Group(); yuz.position.set(.03, ey, on); kitap.add(yuz);
    const gozler = [-1, 1].map((s) => { const a = new THREE.Group(), ak = ag(kure, beyaz, a); a.position.x = s * ex; ak.scale.set(.265 * o, .29 * o, .12); const b = new THREE.Group(); b.position.z = .1; a.add(b); const bebek = ag(kure, murekkep, b, false); bebek.scale.set(.15 * o, .165 * o, .055); const i1 = ag(kure, parlak, b, false); i1.scale.setScalar(.045 * o); i1.position.set(-.05, .065, .045); const i2 = ag(kure, parlak, b, false); i2.scale.setScalar(.022 * o); i2.position.set(.05, -.05, .05); yuz.add(a); const kapali = ag(yay(.2 * o, .026, PI * .75), murekkep, yuz, false); kapali.position.set(s * ex, .13 * o, .03); return { a, b, kapali }; });
    for (const s of [-1, 1]) { const y = ag(daire, yanak, yuz, false); y.position.set(s * (ex + .2), -.4 * o, .012); y.scale.set(.15, .1, 1); }
    const gulen = ag(yay(.17 * o, .03, PI * .8), murekkep, yuz, false); gulen.position.set(0, -.3 * o, .02); const uzgun = ag(yay(.14 * o, .03, PI * .8), murekkep, yuz, false); uzgun.rotation.z = PI; uzgun.position.set(0, -.52 * o, .02);
    const sen = new THREE.Group(), yarim = new THREE.CircleGeometry(.21 * o, 28, PI, PI); ag(yarim, murekkep, sen, false); const di = ag(new THREE.CircleGeometry(.11 * o, 20, 0, PI), dil, sen, false); di.position.set(0, -.19 * o, .004); sen.position.set(0, -.34 * o, .02); yuz.add(sen);

    for (const s of [-1, 1]) { const b = ag(new THREE.CylinderGeometry(.075, .075, YER, 12), koyu, don); b.position.set(s * k.w * .23, YER / 2 + .06, 0); const a = ag(kure, eldiven, don); a.scale.set(.2, .12, .29); a.position.set(s * k.w * .23, .12, .1); }
    const eller = [-1, 1].map((s) => { const e = el(s, k.kucuk ? 1.02 : 1.14), c = kol(koyu, .068); don.add(e, c); return { s, e, c }; });
    const Y = { kapa: new Yay(0, 130, 17), don: new Yay(0, 62, 11), aralik: new Yay(0, 90, 16), bx: new Yay(0, 70, 15), by: new Yay(0, 70, 15), sevinc: new Yay(0, 120, 15) };
    return { k, sira, govde, don, yuz, gozler, gulen, uzgun, sen, eller, ex, ey: YER + k.h / 2 + ey, on, Y, kirp: 1.5 + sira * 1.3, bas: 0, hop: -9, ekran: new THREE.Vector3() };
  });

  let hal = 'bekle', halZaman = 0, zaman = 0, son = 0, istek = 0; const fare = { x: null, y: 0 }, A = new THREE.Vector3(), B = new THREE.Vector3(), D = new THREE.Vector3();
  function hesapla(dt) {
    zaman += dt; const kutu = tuval.getBoundingClientRect();
    for (const q of kitaplar) {
      const { k, Y } = q, gec = zaman - halZaman > q.sira * .06, kapa = hal === 'kapa' || (hal === 'arka' && k.kucuk);
      if (gec) { Y.kapa.h = kapa ? 1 : 0; Y.don.h = hal === 'arka' && !k.kucuk ? 1 : 0; Y.aralik.h = hal === 'arka' && k.kucuk ? 1 : 0; Y.sevinc.h = hal === 'dogru' ? 1 : 0; }
      // bakış yönü: hedefin ekranda kitaba göre yeri
      q.ekran.set(k.x, q.ey, k.z).project(kamera); let bx = 0, by = 0; if (fare.x !== null && kutu.width) { const px = kutu.left + (q.ekran.x + 1) / 2 * kutu.width, py = kutu.top + (1 - q.ekran.y) / 2 * kutu.height, dx = fare.x - px, dy = py - fare.y, u = Math.hypot(dx, dy) || 1, g = Math.min(1, u / 260); bx = dx / u * g; by = dy / u * g; }
      if (kapa && !k.kucuk) bx = by = 0; if (hal === 'arka' && k.kucuk) { bx = .9; by = .1; } Y.bx.h = bx; Y.by.h = by; for (const y of Object.values(Y)) y.adim(dt);
      const kp = clamp(Y.kapa.x, 0, 1.06), ar = clamp(Y.aralik.x, 0, 1), sv = clamp(Y.sevinc.x, 0, 1.1), h = zaman * k.hiz * 1.7 + q.sira * 1.9;

      // zıplama: sevinçte art arda, tıklanınca bir kez
      let z = 0; const t1 = zaman - q.hop; if (t1 < .55) z = Math.sin(t1 / .55 * PI) * .42; if (hal === 'dogru' && gec) z = Math.max(z, Math.abs(Math.sin((zaman - halZaman) * 6.2 + q.sira * .8)) * .55);
      const ez = z > .02 ? 1.03 : 1 - Math.sin(h) * .008; q.govde.position.y = z; q.govde.scale.set(1 / Math.sqrt(ez), ez, 1 / Math.sqrt(ez));
      const salla = hal === 'yanlis' ? Math.sin((zaman - halZaman) * 17) * .34 * Math.max(0, 1 - (zaman - halZaman) / 1.1) : 0;
      q.don.rotation.set(-Y.by.x * .07 + kp * .05, k.don + Y.bx.x * .2 + salla + Y.don.x * (PI - k.don * 2 + .12), Math.sin(h * .5) * .012 + Y.don.x * .02);

      // göz kırpma ve kapama
      if ((q.kirp -= dt) < -.13) q.kirp = 2.2 + Math.random() * 3.4; const kapanik = Math.max(q.kirp < 0 ? 1 : 0, kp > .55 && ar < .4 ? 1 : 0, hal === 'dogru' && sv > .5 ? 1 : 0); q.bas += (kapanik - q.bas) * Math.min(1, dt * 26);
      for (const i of q.gozler) { i.a.scale.y = Math.max(.02, 1 - q.bas); i.a.visible = q.bas < .9; i.kapali.visible = q.bas > .75 && kp < .7; i.kapali.rotation.z = sv > .4 ? PI : 0; i.kapali.position.y = (sv > .4 ? -.1 : .13) * (k.kucuk ? .92 : 1); i.b.position.set(Y.bx.x * .095, Y.by.x * .105, .1 - Math.hypot(Y.bx.x, Y.by.x) * .025); }
      q.sen.visible = sv > .4; q.uzgun.visible = hal === 'yanlis'; q.gulen.visible = !q.sen.visible && !q.uzgun.visible;

      // eller: yanda durur, gözü kapatır, aralar, havaya kalkar
      for (const { s, e, c } of q.eller) {
        const o = k.kucuk ? .92 : 1, yan = k.w / 2; A.set(s * (yan - (s < 0 ? -.06 : .06)), YER + k.h * .4, 0); const dx = s * (yan + .3), dy = YER + k.h * .17 + Math.sin(h + s) * .015, yay = Math.sin(clamp(kp, 0, 1) * PI);
        B.set(lerp(dx, s * q.ex + .03, kp) + s * yay * .22, lerp(dy, q.ey - .14 * o - ar * .02, kp), lerp(.12, q.on + .3, kp) + yay * .3); let r = lerp(2.75, -.2, kp);
        if (sv > .001) { B.x = lerp(B.x, s * (yan + .42), sv); B.y = lerp(B.y, YER + k.h * .92 + Math.sin(zaman * 13 + s + q.sira) * .08, sv); B.z = lerp(B.z, .2, sv); r = lerp(r, .35, sv); }
        e.position.copy(B); e.rotation.set(0, 0, -s * r); e.ac(ar + sv * .6);
        D.set((A.x + B.x) / 2 + s * lerp(.2, .55, kp), Math.min(A.y, B.y) - lerp(-.02, .12, kp), (A.z + B.z) / 2 + .12 + kp * .2); if (sv > 0) D.x += s * sv * .15; B.x -= s * Math.sin(r) * .15; B.y -= Math.cos(r) * .15; c.ciz(A, D, B); // bilek, avucun altında
      }
    }
  }
  const boyut = () => { const w = kok.clientWidth, h = kok.clientHeight; if (!w || !h) return; renderer.setPixelRatio(Math.min(devicePixelRatio, 2)); renderer.setSize(w, h, false); kamera.aspect = w / h; kamera.updateProjectionMatrix(); };
  const dongu = (t) => { istek = requestAnimationFrame(dongu); if (erken(t, son)) return; const dt = Math.min(.05, (t - son) / 1000 || .016); son = t; for (let i = 0; i < 2; i++) hesapla(dt / 2); renderer.render(scene, kamera); };
  const calis = () => { cancelAnimationFrame(istek); if (!document.hidden) { son = performance.now(); istek = requestAnimationFrame(dongu); } };
  new ResizeObserver(() => { boyut(); renderer.render(scene, kamera); }).observe(kok); document.addEventListener('visibilitychange', calis);
  tuval.addEventListener('webglcontextlost', (e) => { e.preventDefault(); cancelAnimationFrame(istek); tuval.closest('.canli')?.classList.remove('canli'); });
  tuval.addEventListener('pointerdown', (e) => { const r = tuval.getBoundingClientRect(), x = (e.clientX - r.left) / r.width * 2 - 1; const q = kitaplar.reduce((a, b) => Math.abs(a.ekran.x - x) < Math.abs(b.ekran.x - x) ? a : b); if (zaman - q.hop > .55) q.hop = zaman; });
  boyut(); for (let i = 0; i < 30; i++) hesapla(1 / 60); await hazirla(renderer, scene, kamera); renderer.render(scene, kamera); calis();
  return {
    durum(h) { if (h !== hal) { hal = h; halZaman = zaman; } }, bak(x, y) { fare.x = x; fare.y = y; },
    /** Durağan resim için: tek kare, saydam zemin */
    kare(h = 'bekle', sn = 2) { hal = h; halZaman = zaman; for (let i = 0; i < sn * 60; i++) { hesapla(1 / 60); for (const q of kitaplar) q.kirp = 2; } renderer.render(scene, kamera); return tuval.toDataURL('image/png'); },
  };
}
