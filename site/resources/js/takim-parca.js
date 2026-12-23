// Setler: kitapçı rafı (vitrin.js) ile set sayfasındaki masa (takim.js) aynı kitapları kullanır. Ölçü: 100 piksel = 1 birim; z=0 düzlemi sayfayla birebir çakışır.
import * as THREE from 'three';

export const UZAK = 16, TUT = .3, PI = Math.PI, clamp = THREE.MathUtils.clamp, lerp = THREE.MathUtils.lerp, yumusak = (x) => { x = clamp(x, 0, 1); return x * x * (3 - 2 * x); };

/** Kamerayı yana kaydırır ama z=0 düzlemini sayfada yerinde tutar: kenarlar sol, sag, ust, alt; göz x, y */
export function kadraj(k, { sol, sag, ust, alt }, x, y, d = UZAK) {
  const n = 1, f = 60, o = n / d; k.position.set(x, y, d); k.rotation.set(0, 0, 0); k.updateMatrixWorld(); k.projectionMatrix.makePerspective((sol - x) * o, (sag - x) * o, (ust - y) * o, (alt - y) * o, n, f); k.projectionMatrixInverse.copy(k.projectionMatrix).invert();
}

export async function kitaplik(renderer) {
  const baslik = getComputedStyle(document.documentElement).getPropertyValue('--baslik').trim() || 'sans-serif', aniso = Math.min(8, renderer.capabilities.getMaxAnisotropy()); await document.fonts.load(`800 60px ${baslik}`, 'Kitap ğşİ').catch(() => {});
  const doku = (k) => { const t = k instanceof HTMLCanvasElement ? new THREE.CanvasTexture(k) : new THREE.Texture(k); t.needsUpdate = true; t.colorSpace = THREE.SRGBColorSpace; t.anisotropy = aniso; return t; }, mat = (o) => new THREE.MeshLambertMaterial(o), yaz = (m) => { m.castShadow = m.receiveShadow = true; return m; };
  const ciz = (w, h, f) => { const c = document.createElement('canvas'); c.width = Math.round(w); c.height = Math.round(h); f(c.getContext('2d'), c.width, c.height); return doku(c); }, resim = async (a) => { if (!a) return null; const i = new Image(); i.src = a; try { await i.decode(); return i; } catch { return null; } };
  const kagit = await resim('/gorsel/kagit.webp').then((i) => { if (!i) return null; const t = doku(i); t.wrapS = t.wrapT = THREE.RepeatWrapping; t.repeat.setScalar(.22); return t; });
  const blok = (w, h, d, m, x = 0, y = 0, z = 0) => { const b = yaz(new THREE.Mesh(new THREE.BoxGeometry(w, h, d), m)); b.position.set(x, y, z); return b; };
  // Resim yüzeye oturmuyorsa esnetilmez, ortası alınır
  const oturt = (t, oran) => { const r = t.image.width / t.image.height; if (r > oran) { t.repeat.x = oran / r; t.offset.x = (1 - t.repeat.x) / 2; } else { t.repeat.y = r / oran; t.offset.y = (1 - t.repeat.y) / 2; } return t; };
  const sar = (x, yazi, en) => { const o = ['']; for (const k of yazi.split(/\s+/)) { const a = `${o.at(-1)} ${k}`.trim(); if (x.measureText(a).width > en && o.at(-1)) o.push(k); else o[o.length - 1] = a; } return o; };
  function baski(x, yazi, w, h, px, renk) { let s; for (; px > 20; px -= 4) { x.font = `800 ${px}px ${baslik}`; s = sar(x, yazi, w * .8); if (s.length * px * 1.12 < h * .62 && s.every((q) => x.measureText(q).width < w * .84)) break; } x.fillStyle = renk; x.textAlign = 'center'; x.textBaseline = 'middle'; s.forEach((q, i) => x.fillText(q, w / 2, h / 2 + (i - (s.length - 1) / 2) * px * 1.12, w * .9)); }
  const kenar = ciz(8, 64, (x) => { for (let i = 0; i < 64; i++) { x.fillStyle = i % 4 < 2 ? '#FDFBF4' : '#DDD5C3'; x.fillRect(0, i, 8, 1); } }), kenarD = kenar.clone(); kenarD.center.set(.5, .5); kenarD.rotation = PI / 2; const yanM = mat({ map: kenarD }), ustM = mat({ map: kenar });
  // Ahşap: boyuna damarlar ve birkaç budak
  const ahsap = ciz(1024, 256, (x, w, h) => { x.fillStyle = '#D9AE79'; x.fillRect(0, 0, w, h); for (let i = 0; i < 90; i++) { const y = (i * 97.3) % h, a = 2 + (i * 13) % 7; x.strokeStyle = i % 3 ? '#B98A5230' : '#F3D3A540'; x.lineWidth = 1 + (i % 4) * .8; x.beginPath(); for (let q = 0; q <= w; q += 32) x[q ? 'lineTo' : 'moveTo'](q, y + Math.sin(q / w * PI * 2 + i) * a); x.stroke(); } if (kagit) { x.globalCompositeOperation = 'multiply'; x.globalAlpha = .55; x.drawImage(kagit.image, 0, 0, w, h); } });
  ahsap.wrapS = ahsap.wrapT = THREE.RepeatWrapping; const ahsapMat = (rx, ry, renk = '#fff') => { const t = ahsap.clone(); t.repeat.set(rx, ry); return mat({ map: t, color: renk }); };

  /** Kitap: gövdenin ortası sıfırda, kapağı +z'ye, sırtı -x'e bakar. h: boyu */
  async function kitap(v, h) {
    const w = h * v.oran, B = .022, g = new THREE.Group(), kap = mat({ color: v.ton[4] }), [on, arka, sirt] = await Promise.all([resim(v.on), resim(v.arka), resim(v.sirt)]);
    // Kalınlık: panelde yazan, yoksa yüklenen sırtın oranı, o da yoksa sayfa sayısı; adı okunsun diye çok ince olmaz
    const T = clamp(v.kalinMm && v.boyMm ? v.kalinMm / v.boyMm * h : sirt ? sirt.width / sirt.height * h : (v.sayfa || 32) * .0017 * h, (sirt ? .09 : .118) * h, .3 * h);
    const onM = mat({ map: on ? oturt(doku(on), v.oran) : ciz(480, 480 / v.oran, (x, a, b) => { x.fillStyle = v.ton[3]; x.fillRect(0, 0, a, b); x.fillStyle = v.ton[2]; x.fillRect(0, b * .93, a, b); baski(x, v.ad, a, b, 74, '#fff'); }) }), arkaM = arka ? mat({ map: oturt(doku(arka), v.oran) }) : mat({ color: v.ton[3] });
    const sirtM = mat({ map: sirt ? ciz(Math.max(72, 1024 * T / h), 1024, (x, a, b) => { const o = Math.min(a, b * sirt.width / sirt.height * 1.3), s = (a - o) / 2; if (s > 0) { x.drawImage(sirt, 0, 0, 1, sirt.height, 0, 0, s + 1, b); x.drawImage(sirt, sirt.width - 1, 0, 1, sirt.height, a - s - 1, 0, s + 1, b); } x.drawImage(sirt, s, 0, o, b); }) : ciz(Math.max(72, 1024 * T / h), 1024, (x, a, b) => { x.fillStyle = v.ton[4]; x.fillRect(0, 0, a, b); x.fillStyle = v.ton[1]; for (const y of [44, b - 56]) x.fillRect(0, y, a, 12); const e = x.createLinearGradient(0, 0, a, 0); e.addColorStop(0, '#0004'); e.addColorStop(.18, '#fff2'); e.addColorStop(.8, '#0000'); e.addColorStop(1, '#0004'); x.fillStyle = e; x.fillRect(0, 0, a, b); x.translate(a / 2, b / 2); x.rotate(PI / 2); let px = a * .56; x.font = `800 ${px}px ${baslik}`; const en = x.measureText(v.ad).width; if (en > b * .8) { px *= b * .8 / en; x.font = `800 ${px}px ${baslik}`; } x.fillStyle = '#fff'; x.textAlign = 'center'; x.textBaseline = 'middle'; x.fillText(v.ad, 0, px * .04); }) });
    g.add(blok(w, h, B, [kap, kap, kap, kap, onM, kap], 0, 0, T / 2 - B / 2), blok(w, h, B, [kap, kap, kap, kap, kap, arkaM], 0, 0, -T / 2 + B / 2), blok(B, h, T - .004, [kap, sirtM, kap, kap, kap, kap], -w / 2 + B / 2 - .001), blok(w - .07, h - .07, T - B * 2, [yanM, yanM, ustM, ustM, yanM, yanM], -.012)); return { g, w, h, T };
  }
  /** Karton takım kutusu: önü açık, kitapların sırtı görünür; yan yüzünde setin adı. Tabanı sıfırda, önü z=0'da */
  function kutu(v, w, h, d) {
    const g = new THREE.Group(), K = .05, [t0, t1, t2, t3] = v.ton, dis = mat({ color: t2, map: kagit }), ic = mat({ color: t0 }), yuz = (ters) => mat({ map: ciz(512, 512 * h / d, (x, a, b) => { x.fillStyle = t2; x.fillRect(0, 0, a, b); [[t1, .72], [t3, .86]].forEach(([r, y], i) => { x.fillStyle = r; x.beginPath(); x.moveTo(0, b); for (let q = 0; q <= a; q += 16) x.lineTo(q, b * y + Math.sin(q / a * 7 + i * 2 + (ters ? 3 : 0)) * b * .03); x.lineTo(a, b); x.fill(); }); baski(x, v.ad, a, b * .8, 82, '#fff'); if (kagit) { x.globalCompositeOperation = 'multiply'; x.globalAlpha = .4; x.drawImage(kagit.image, 0, 0, a, b); } }) });
    const W = w + K * 2, H = h + K * 2; g.add(blok(K, H, d, [yuz(false), ic, dis, dis, ic, dis], W / 2 - K / 2, H / 2, -d / 2), blok(K, H, d, [ic, yuz(true), dis, dis, ic, dis], -W / 2 + K / 2, H / 2, -d / 2), blok(w, K, d, [dis, dis, ic, dis, ic, dis], 0, K / 2, -d / 2), blok(w, K, d, [dis, dis, dis, ic, ic, dis], 0, H - K / 2, -d / 2), blok(w, h, K, [dis, dis, dis, dis, ic, dis], 0, H / 2, -d + K / 2)); g.userData = { K, W, H }; return g;
  }
  /** Çeyrek daire biçimli düz ahşap tutacak; dik yüzü (x=0) kitaba dayanır, önü z=0'dadır */
  const tutS = new THREE.Shape(); tutS.moveTo(0, 0); tutS.lineTo(1, 0); tutS.quadraticCurveTo(1, 1, 0, 1); tutS.closePath(); const tutM = ahsapMat(.6, .6, '#C98F55'); function tutacak(h) { const g = new THREE.ExtrudeGeometry(tutS, { depth: h * .5, bevelEnabled: false, curveSegments: 24 }); g.scale(TUT * h, h * .5, 1); g.translate(0, 0, -h * .5); return yaz(new THREE.Mesh(g, tutM)); }
  return { mat, yaz, blok, doku, ciz, resim, ahsapMat, kagit, kitap, kutu, tutacak, oturt };
}

/** Yumuşak sıcak ışık; gölge kutusu verilen alanı kaplar */
export function isiklar(scene, kucuk) {
  scene.add(new THREE.HemisphereLight('#FFFFFF', '#EBD3B4', 2.15)); const g = new THREE.DirectionalLight('#FFF0D8', 1.75); g.castShadow = true; g.shadow.mapSize.setScalar(kucuk ? 1024 : 2048); g.shadow.bias = -.0006; g.shadow.normalBias = .02; g.shadow.radius = 6; scene.add(g, g.target);
  g.alan = (x, y, en, boy) => { g.target.position.set(x, y, 0); g.position.set(x - 3.5, y + 4.8, 13); g.target.updateMatrixWorld(); const r = Math.max(en, boy * 1.3) / 2 + 2; Object.assign(g.shadow.camera, { left: -r, right: r, top: r, bottom: -r, near: 1, far: 34 }); g.shadow.camera.updateProjectionMatrix(); }; return g;
}
