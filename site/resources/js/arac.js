// Kitap kamyonu: ana sayfadaki toplu alım bölümü (kamyon.js) ile toplu alım sayfasındaki depo (depo.js) aynı aracı kullanır
import * as THREE from 'three';
import { makeDuck } from './duck.js';

export const RENK = ['#FFB900', '#F2674A', '#3DA5B8', '#7C5CB8', '#5CB878', '#FF8FA3'], TEKER = .52, KASA = { x: -.95, y: .88, w: 4.1, h: 2.25, d: 1.8 };
export const korna = () => { try { korna.a ??= new AudioContext(); const a = korna.a; a.resume(); for (const [t, d] of [[0, .13], [.2, .26]]) for (const f of [349, 440]) { const o = a.createOscillator(), g = a.createGain(), z = a.currentTime + .03 + t; o.type = 'triangle'; o.frequency.value = f; g.gain.setValueAtTime(0, z); g.gain.linearRampToValueAtTime(.055, z + .02); g.gain.setValueAtTime(.055, z + d - .04); g.gain.linearRampToValueAtTime(0, z + d); o.connect(g).connect(a.destination); o.start(z); o.stop(z + d + .02); } } catch { /* ses açılamıyorsa sessiz gider */ } };

// Sahnelerin ortak yapı taşları: kâğıt dokusu, kutu, silindir, kalın kâğıt, resim
export async function aletler(renderer, resimler) {
  const mat = (o) => new THREE.MeshLambertMaterial(o), karis = (a, b, t) => new THREE.Color(a).lerp(new THREE.Color(b), t), aniso = Math.min(8, renderer.capabilities.getMaxAnisotropy()), yaz = (m) => { m.castShadow = m.receiveShadow = true; return m; };
  const doku = (k) => { const t = k instanceof HTMLCanvasElement ? new THREE.CanvasTexture(k) : new THREE.Texture(k); t.needsUpdate = true; t.colorSpace = THREE.SRGBColorSpace; t.anisotropy = aniso; return t; }, ciz = (w, h, f) => { const c = document.createElement('canvas'); c.width = w; c.height = h; f(c.getContext('2d'), w, h); return doku(c); };
  const yukle = (a) => new THREE.TextureLoader().loadAsync(a).then((t) => { t.colorSpace = THREE.SRGBColorSpace; t.anisotropy = aniso; return t; }).catch(() => null);
  const [kagit, ...resimD] = await Promise.all(['/gorsel/kagit.webp', ...resimler.map((a) => `/gorsel/sahne/${a}.webp`)].map(yukle)); if (kagit) { kagit.wrapS = kagit.wrapT = THREE.RepeatWrapping; kagit.repeat.setScalar(.22); }
  const blok = (w, h, d, m, x = 0, y = 0, z = 0) => { const b = yaz(new THREE.Mesh(new THREE.BoxGeometry(w, h, d), m)); b.position.set(x, y, z); return b; }, silindir = (r, h, m, n = 36) => { const s = yaz(new THREE.Mesh(new THREE.CylinderGeometry(r, r, h, n), m)); s.rotation.x = Math.PI / 2; return s; };
  const yuvar = (w, h, r, s = new THREE.Shape()) => { const x = -w / 2, y = -h / 2; s.moveTo(x + r, y); s.lineTo(x + w - r, y); s.quadraticCurveTo(x + w, y, x + w, y + r); s.lineTo(x + w, y + h - r); s.quadraticCurveTo(x + w, y + h, x + w - r, y + h); s.lineTo(x + r, y + h); s.quadraticCurveTo(x, y + h, x, y + h - r); s.lineTo(x, y + r); s.quadraticCurveTo(x, y, x + r, y); return s; };
  const kalin = (s, d, m, b = .035) => { const g = new THREE.ExtrudeGeometry(s, { depth: d, bevelThickness: b, bevelSize: b, bevelSegments: 3, curveSegments: 16 }); return yaz(new THREE.Mesh(g, m)); };
  const resim = (t, w, x, y, z) => { if (!t) return new THREE.Group(); const m = new THREE.Mesh(new THREE.PlaneGeometry(w, w * t.image.height / t.image.width), mat({ map: t, transparent: true, alphaTest: .3 })); m.position.set(x, y, z); return m; };
  return { mat, karis, yaz, doku, ciz, blok, silindir, yuvar, kalin, resim, kagit, resimD };
}

export async function makeArac({ mat, blok, silindir, yuvar, kalin, resim, kagit }, ordekR) {
  const kamyon = new THREE.Group(), govde = new THREE.Group(), sari = mat({ color: '#FFB900', map: kagit }), acikSari = mat({ color: '#FFDA5C', map: kagit }), kirmizi = mat({ color: '#EE6350', map: kagit }), lacivert = mat({ color: '#22336B' }), ic = mat({ color: '#FFF0C2', emissive: '#FFE3A0', emissiveIntensity: .1 }), beyaz = mat({ color: '#FFFFFF' }), siyah = mat({ color: '#17203A' });
  kamyon.add(govde); govde.add(blok(6.35, .28, 1.7, lacivert, .02, .74, 0));
  const { x: kx, y: ky, w: kw, h: kh, d: kd } = KASA, kasa = new THREE.Group(); kasa.position.set(kx, ky, 0); govde.add(kasa);
  kasa.add(blok(kw, .1, kd, sari, 0, .05, 0), blok(kw, .1, kd, sari, 0, kh - .05, 0), blok(.1, kh, kd, sari, -kw / 2 + .05, kh / 2, 0), blok(.1, kh, kd, sari, kw / 2 - .05, kh / 2, 0), blok(kw - .1, kh - .1, .08, ic, 0, kh / 2, -kd / 2 + .3));
  const cerceve = yuvar(kw + .12, kh + .12, .16); cerceve.holes.push(yuvar(kw - .26, kh - .26, .1, new THREE.Path())); const cer = kalin(cerceve, .06, sari, .03); cer.position.set(0, kh / 2, kd / 2 - .04); kasa.add(cer);
  const raflar = [0, 1].map(() => { const r = blok(kw - .2, .06, kd - .5, acikSari); kasa.add(r); return r; });
  // Yan kapak üstten menteşeli: açılınca kasanın üstünde tente gibi durur
  const kapak = new THREE.Group(), kapakM = kalin(yuvar(kw - .1, kh - .1, .12), .05, acikSari, .03); kapak.position.set(0, kh - .06, kd / 2 + .1); kapakM.position.y = -kh / 2 + .06; kapak.add(kapakM); kasa.add(kapak);
  kapak.add(resim(ordekR, 2, 0, -kh / 2 + .06, .1));
  // Kabin: penceresi içinden görünen tek parça; direksiyonda ördek
  const kab = new THREE.Shape(); kab.moveTo(1.24, .9); kab.lineTo(1.24, 2.72); kab.quadraticCurveTo(1.24, 2.84, 1.38, 2.84); kab.lineTo(2.2, 2.84); kab.quadraticCurveTo(2.46, 2.84, 2.6, 2.6); kab.lineTo(2.9, 1.86); kab.quadraticCurveTo(3.22, 1.8, 3.24, 1.62); kab.lineTo(3.24, .9); kab.closePath();
  const pen = new THREE.Path(); pen.moveTo(1.46, 1.72); pen.lineTo(1.46, 2.52); pen.quadraticCurveTo(1.46, 2.62, 1.56, 2.62); pen.lineTo(2.16, 2.62); pen.quadraticCurveTo(2.3, 2.62, 2.37, 2.5); pen.lineTo(2.68, 1.72); pen.closePath(); kab.holes.push(pen);
  const kabin = kalin(kab, 1.56, kirmizi, .05); kabin.position.z = -.78; govde.add(kabin);
  const cam = blok(.03, .72, 1.36, mat({ color: '#BFE6EE', emissive: '#7FC4D3', emissiveIntensity: .25 }), 2.81, 2.24, 0); cam.rotation.z = .385; govde.add(cam); const direksiyon = new THREE.Mesh(new THREE.TorusGeometry(.2, .035, 10, 24), siyah); direksiyon.position.set(2.38, 1.84, .1); direksiyon.rotation.set(0, 1.2, 0); govde.add(direksiyon);
  govde.add(blok(.5, .06, .05, acikSari, 1.62, 1.5, .85), blok(.12, .22, 1.74, beyaz, 3.3, .78, 0), blok(.05, .28, 1, mat({ color: '#C24A3A' }), 3.3, 1.25, 0)); const koltuk = blok(.16, 1, .9, lacivert, 1.42, 2, -.1); govde.add(koltuk);
  const farM = mat({ color: '#FFF3C4', emissive: '#FFD95A', emissiveIntensity: .15 }), huzmeM = new THREE.MeshBasicMaterial({ color: '#FFF0A8', transparent: true, opacity: 0, depthWrite: false }); for (const z of [-.62, .62]) { const f = silindir(.17, .1, farM, 24); f.rotation.set(0, 0, Math.PI / 2); f.position.set(3.3, 1.32, z); const h = new THREE.Mesh(new THREE.ConeGeometry(.62, 2.6, 28, 1, true), huzmeM); h.rotation.z = Math.PI / 2 + .1; h.position.set(4.62, 1.18, z); h.renderOrder = 3; govde.add(f, h); }
  const tekerler = [-2, 2.12].flatMap((x) => [-.86, .86].map((z) => { const g = new THREE.Group(), l = silindir(TEKER, .34, siyah), j = silindir(.27, .37, beyaz), o = silindir(.11, .4, mat({ color: '#EE6350' }), 20); g.add(l, j, o); for (let i = 0; i < 5; i++) { const n = silindir(.032, .39, lacivert, 10); n.position.set(Math.cos(i * 1.2566) * .19, Math.sin(i * 1.2566) * .19, 0); g.add(n); } g.position.set(x, TEKER, z); kamyon.add(g); return g; }));
  await new Promise((r) => (window.requestIdleCallback || setTimeout)(r, { timeout: 400 }));
  const ordek = makeDuck({ detail: .72 }); ordek.root.scale.setScalar(.47); ordek.root.position.set(1.72, 1.36, .22); govde.add(ordek.root);
  return { kamyon, govde, kasa, raflar, kapak, kapakM, tekerler, farM, huzmeM, ordek, lacivert, beyaz, siyah };
}
