// Ana sayfadaki "içine bakın" bölümünün çevresi: ağaç altında okuma saati.
// Kitabın kendisi viewer.js'tedir ve ayrı bir tuvalde, bunun üstünde durur; burası yalnız arkasını çizer.
// Kitapla konuşma: kutu 'kitap' olayıyla sayfasını bildirir (kitap.js), sahne de kitabın ışığını ve payını ayarlar.
import * as THREE from 'three';
import { cizici, erken, hazirla } from './cizim.js';
import gsap from 'gsap';
import { makeDuck } from './duck.js';
import { $, json } from './ortak.js';

const YUK = 10, FOV = 26, uzak = YUK / 2 / Math.tan(FOV * Math.PI / 360), lerp = THREE.MathUtils.lerp, PAY = .62; // sahnenin yüksekliği 10 birim
// Açık kitabın arkasından ayağa kalkan parçalar: [çizim, boy katsayısı]
const TEMA = {
  orman: [['cam1', 1.05], ['mantar', .72], ['baykus', .8], ['agac2', 1.05], ['agac1', 1.05], ['kus', .6], ['cicek', .75], ['cam2', 1.05], ['cam3', 1.05], ['ayi', .85], ['mantar', .72], ['agac3', 1.05]],
  golet: [['saz', 1], ['ordek', .6], ['kus2', .6], ['agac2', 1.05], ['agac1', 1.05], ['cicek', .75], ['bulut1', .5], ['saz', 1], ['cam1', 1.05], ['balik2', .5], ['kus', .6], ['agac2', 1.05]], // güneş ve ay sahnede zaten var, burada yinelenmez
  deniz: [['fener', 1.15], ['balik', .5], ['kus', .6], ['balina', .75], ['balina', .75], ['balik2', .5], ['bulut1', .5], ['fener', 1.15], ['kayik', .42], ['kus2', .6], ['balik', .5], ['balon', 1.1]],
  gokyuzu: [['balon', 1.1], ['bulut1', .5], ['kus', .6], ['pembebulut', .6], ['pembebulut', .6], ['yildiz', .6], ['bulut2', .5], ['balon', 1.1], ['balon', 1.1], ['kus2', .6], ['yildiz', .6], ['bulut1', .6]],
};

export async function createOkuma(kok, { motion = true } = {}) {
  const veri = json('okuma-veri'), kutu = $('.inceleme', kok), masa = $('.masa', kok), fenerD = $('.okumafener', kok), ordekD = $('.okumaordek', kok), notu = $('.okumanot', kok), bastan = $('.bastan', kok), dizi = $('.yildizlik', kok), bolum = kok.parentElement;
  const small = innerWidth < 760, zemin = new THREE.Color(getComputedStyle(bolum).getPropertyValue('--r').trim() || '#E6F5F2');
  const renderer = cizici({ canvas: $('.ormanlik', kok), antialias: true, alpha: true, powerPreference: 'high-performance' }); renderer.shadowMap.enabled = true; renderer.shadowMap.type = THREE.PCFShadowMap; renderer.shadowMap.autoUpdate = false;
  const scene = new THREE.Scene(), camera = new THREE.PerspectiveCamera(FOV, 1, 1, 60), hemi = new THREE.HemisphereLight('#ffffff', '#cfe6cf', 2.2), gunesI = new THREE.DirectionalLight('#fff1d8', 2.2); scene.add(hemi, gunesI, gunesI.target);
  gunesI.position.set(-6, 9, 12); gunesI.castShadow = true; gunesI.shadow.mapSize.setScalar(small ? 1024 : 2048); gunesI.shadow.bias = -0.0008; gunesI.shadow.normalBias = 0.03; gunesI.shadow.radius = 5;
  let still = !motion, kirli = 3; const sure = (s) => still ? 0 : s, boya = () => { kirli = 3; }, git = (o, { duration, delay = 0, ease, ...v }) => { if (still) { gsap.killTweensOf(o); Object.assign(o, v); boya(); return Promise.resolve(); } return gsap.to(o, { ...v, duration, delay, ease, onUpdate: boya }); }; // hareket kapalıyken her şey doğrudan yerine geçer

  /* ---- çizimler ---- */
  const loader = new THREE.TextureLoader(), cache = new Map(), aniso = Math.min(8, renderer.capabilities.getMaxAnisotropy()), mat = (o) => new THREE.MeshLambertMaterial(o), karis = (a, b, t) => new THREE.Color(a).lerp(new THREE.Color(b), t);
  const yukle = (ad) => { if (!cache.has(ad)) cache.set(ad, loader.loadAsync(`/gorsel/${ad}.webp`).then((t) => { t.colorSpace = THREE.SRGBColorSpace; t.anisotropy = aniso; return t; }).catch(() => null)); return cache.get(ad); };
  const kagit = await yukle('kagit'); if (kagit) { kagit.wrapS = kagit.wrapT = THREE.RepeatWrapping; kagit.repeat.setScalar(.22); }
  const bicim = new THREE.PlaneGeometry(1, 1).translate(0, .5, 0); // tabanı yerde, boyu 1
  const resimler = await Promise.all([...new Set(['agac1', 'agac2', 'cam1', 'cam2', 'cali', 'cicek', 'mantar', 'cimen', 'dal1', 'gunes', 'ay', 'bulut1', 'bulut2', 'tilki', 'baykus', ...(TEMA[veri.tema] ?? TEMA.orman).map(([a]) => a)])].map(async (a) => [a, await yukle(`sahne/${a}`)])), doku = Object.fromEntries(resimler);
  const parca = (ad, golge = true) => { const t = doku[ad], m = new THREE.Mesh(bicim, mat({ map: t, transparent: true, alphaTest: .3, side: THREE.DoubleSide, visible: !!t })); m.castShadow = golge; m.receiveShadow = false; m.userData.en = t ? t.image.width / t.image.height : 1; scene.add(m); return m; };
  const boyla = (m, h, ayna = 1) => m.scale.set(h * m.userData.en * ayna, h, 1);

  /* ---- kâğıt tepeler ---- */
  const tepe = (renk, genlik, boy, faz) => {
    const s = new THREE.Shape(), en = 64; s.moveTo(-en / 2, -16); for (let x = -en / 2; x <= en / 2; x += .4) s.lineTo(x, genlik * (Math.sin(x / boy * 6.283 + faz) + .35 * Math.sin(x / boy * 14.1 + faz * 2))); s.lineTo(en / 2, -16);
    const m = new THREE.Mesh(new THREE.ExtrudeGeometry(s, { depth: .12, bevelEnabled: false }), [mat({ color: renk, map: kagit }), mat({ color: karis(renk, '#ffffff', .4) })]); m.receiveShadow = true; m.castShadow = true; scene.add(m); return m;
  };
  const tepeler = [[-7, .3, tepe(karis('#7FC79B', zemin, .55), .34, 13, 1.2)], [-5, .48, tepe(karis('#6DBE86', zemin, .22), .3, 10, 3.4)], [-3, .66, tepe('#57AE72', .24, 11, .3)], [-1, .86, tepe('#3E9A5E', .16, 12, 2.2)]]; // [z, masadaki yüksekliği, tepe]

  /* ---- orman: [parça, x (0 sol, 1 sağ), masadaki taban, z, boy, ayna] ---- */
  const orman = [['cam2', .045, .62, -4.4, 3.3], ['agac1', .135, .74, -2.6, 4.3], ['cam1', .225, .6, -4.3, 2.5], ['cam1', .955, .62, -4.4, 3.5], ['agac2', .885, .75, -2.6, 4.6, -1], ['cam2', .785, .6, -4.3, 2.6],
    ['cali', .02, .92, -.7, 1], ['mantar', .075, .98, -.5, .75], ['cicek', .2, .99, -.6, .85], ['cali', .985, .95, -.7, 1.15, -1], ['cicek', .8, .985, -.6, .8, -1], ['mantar', .94, 1.02, -.4, .6]].map(([ad, x, y, z, h, a = 1]) => ({ m: parca(ad), x, y, z, h, a, f: x * 9 }));
  const cimenler = [-1, 0, 1].map((i) => { const m = parca('cimen', false); m.userData.i = i; return m; }), dallar = [[1, -1], [0, 1]].map(([x, a]) => ({ m: parca('dal1'), x, a })), tilki = parca('tilki'), baykus = parca('baykus');
  const gunes = parca('gunes', false), ay = parca('ay', false), bulutlar = [['bulut1', .3, -.02, 1.05], ['bulut2', .68, .1, .85], ['bulut1', .1, .16, .7]].map(([ad, x, y, h]) => ({ m: parca(ad, false), x, y, h }));

  /* ---- fener ---- */
  const parilti = (() => { const c = document.createElement('canvas'); c.width = c.height = 128; const x = c.getContext('2d'), g = x.createRadialGradient(64, 64, 0, 64, 64, 64); g.addColorStop(0, '#fff'); g.addColorStop(.25, '#ffffffaa'); g.addColorStop(1, '#ffffff00'); x.fillStyle = g; x.fillRect(0, 0, 128, 128); return new THREE.CanvasTexture(c); })();
  const fener = new THREE.Group(), cam = mat({ color: '#FFF3CC', emissive: '#FFB52E', emissiveIntensity: .12 }), metal = mat({ color: '#33406B' }), sari = mat({ color: '#FFB900' }), silindir = (a, b, h, m, y, n = 20) => { const s = new THREE.Mesh(new THREE.CylinderGeometry(a, b, h, n), m); s.position.y = y; s.castShadow = true; fener.add(s); return s; };
  silindir(.012, .012, 6, metal, 3.62, 6); silindir(.05, .34, .22, metal, .5); silindir(.34, .34, .05, metal, .37); silindir(.25, .29, .56, cam, .07); silindir(.34, .34, .07, metal, -.24); for (let i = 0; i < 6; i++) { const c = silindir(.014, .014, .58, metal, .07, 6); c.position.x = Math.cos(i * 1.047) * .3; c.position.z = Math.sin(i * 1.047) * .3; }
  const ip = new THREE.Group(); ip.position.y = -.27; fener.add(ip); const ipi = new THREE.Mesh(new THREE.CylinderGeometry(.013, .013, .5, 6), metal), boncuk = new THREE.Mesh(new THREE.SphereGeometry(.095, 18, 14), sari); ipi.position.y = -.25; boncuk.position.y = -.55; boncuk.castShadow = true; ip.add(ipi, boncuk);
  const hale = new THREE.Sprite(new THREE.SpriteMaterial({ map: parilti, color: '#FFC65A', transparent: true, opacity: 0, depthWrite: false, blending: THREE.AdditiveBlending })); hale.scale.setScalar(4.6); fener.add(hale);
  const lamba = new THREE.PointLight('#FFC163', 0, 0, 1.5), okumaI = new THREE.PointLight('#FFD08A', 0, 0, 1.6); lamba.position.z = 1.2; fener.add(lamba); scene.add(fener, okumaI);

  /* ---- gece: yıldızlar ve ateş böcekleri ---- */
  const nokta = (n, renk, boy) => { const g = new THREE.BufferGeometry(); g.setAttribute('position', new THREE.BufferAttribute(new Float32Array(n * 3), 3)); g.setAttribute('color', new THREE.BufferAttribute(new Float32Array(n * 3).fill(1), 3)); const p = new THREE.Points(g, new THREE.PointsMaterial({ map: parilti, color: renk, size: boy, transparent: true, opacity: 0, depthWrite: false, vertexColors: true, blending: THREE.AdditiveBlending })); p.frustumCulled = false; scene.add(p); return p; };
  const gok = nokta(small ? 40 : 90, '#ffffff', .2), bocek = nokta(small ? 14 : 30, '#FFE36B', .34), rast = Array.from({ length: 400 }, (_, i) => { const s = Math.sin(i * 127.1 + 3.7) * 43758.5453; return s - Math.floor(s); });

  /* ---- ördek ---- */
  await new Promise((r) => (window.requestIdleCallback || setTimeout)(r, { timeout: 400 }));
  const duck = makeDuck({ detail: .72 }), ord = new THREE.Group(); ord.add(duck.root); scene.add(ord); const od = { takla: 0, bak: .1 };

  /* ---- kitabın arkasından kalkan parçalar ---- */
  const liste = TEMA[veri.tema] ?? TEMA.orman, YUVA = [[-.84, .3, 1.15, .3], [-.36, 1, 1, .08], [.36, 1, 1, -.08], [.84, .3, 1.15, -.3]]; // [x, taban, boy, eğim]; ortadakiler kısa kalır, yazıya değmez
  const kitaplik = new Map(); let ayakta = [];
  const kalkan = (s) => { if (!kitaplik.has(s)) kitaplik.set(s, YUVA.map((q, i) => { const [ad, h] = liste[(s * 4 + [0, 1, 2, 3][i]) % liste.length], m = parca(ad); m.visible = false; m.rotation.x = -Math.PI / 2; return { m, h, q, i }; })); return kitaplik.get(s); };
  function kaldir(s) {
    if (ayakta.sayfa === s) return; for (const p of ayakta) { gsap.killTweensOf(p.m.rotation); git(p.m.rotation, { x: -Math.PI / 2, duration: .32, ease: 'power2.in' }).then(() => { if (!ayakta.includes(p)) p.m.visible = false; boya(); }); }
    ayakta = s < 0 ? [] : kalkan(s % 3); ayakta.sayfa = s; yerlestirKalkan(); ayakta.forEach((p, i) => { gsap.killTweensOf(p.m.rotation); p.m.visible = true; p.m.rotation.x = -Math.PI / 2; git(p.m.rotation, { x: 0, duration: .95, delay: .28 + i * .11, ease: 'back.out(1.7)' }); });
  }

  /* ---- yıldız oyunu ---- */
  const yildizG = (() => { const s = new THREE.Shape(); for (let i = 0; i < 10; i++) { const r = i % 2 ? .46 : 1, a = i * Math.PI / 5 + Math.PI / 2; s[i ? 'lineTo' : 'moveTo'](Math.cos(a) * r, Math.sin(a) * r); } return new THREE.ExtrudeGeometry(s, { depth: .22, bevelEnabled: true, bevelSize: .09, bevelThickness: .09, bevelSegments: 2 }).translate(0, 0, -.11); })(), yildizM = mat({ color: '#FFC21A', emissive: '#FFB000', emissiveIntensity: .35 });
  const GENIS = [[.905, .9], [.065, .5], [.96, .34], [.035, .86], [.965, .62], [.17, .2], [.83, .72], [.13, .84]], DAR = [[.86, .985], [.14, .07], [.36, .985], [.8, .06], [.64, .985], [.32, .04], [.6, .05], [.5, .985]]; // [x, masadaki y]; açık kitabın dışında kalır
  let yildizlar = [], bulunan = 0, oyunN = 0, bitti = false;
  const yaz = (m) => m.replace(':bulunan', bulunan).replace(':toplam', yildizlar.length);
  function oyunKur(n) {
    yildizlar.forEach((y) => { scene.remove(y.m, y.ort); y.d.remove(); }); yildizlar = []; bulunan = 0; oyunN = n; bitti = false; bastan.hidden = true; notu.textContent = veri.oyun ? veri.metin.ipucu : ''; dizi.replaceChildren(); dizi.hidden = !veri.oyun; if (!veri.oyun) return;
    const adet = Math.min(8, n); for (let j = 0; j < adet; j++) {
      const m = new THREE.Mesh(yildizG, yildizM), ort = parca((dar ? DAR : GENIS)[j][1] > .55 ? 'cali' : 'bulut1'), d = document.createElement('button'); m.castShadow = true; m.visible = ort.visible = false; scene.add(m); d.type = 'button'; d.className = 'okumayildiz'; d.hidden = true; d.setAttribute('aria-label', veri.metin.yildiz); fenerD.after(d);
      const y = { m, ort, d, sayfa: adet > 1 ? Math.round(j * (n - 1) / (adet - 1)) : 0, j, durum: 0, b: 0, u: 0 }; d.addEventListener('click', () => topla(y)); yildizlar.push(y); dizi.append(document.createElement('li'));
    }
  }
  const goster = (s) => yildizlar.forEach((y) => { if (y.durum || y.sayfa > s) return; y.durum = 1; y.m.visible = y.ort.visible = true; y.d.hidden = false; yerlestirYildiz(y); git(y, { b: 1, duration: .8, delay: .7, ease: 'back.out(2)' }); });
  function topla(y) {
    if (y.durum !== 1) return; y.durum = 2; const odakta = document.activeElement === y.d; y.d.hidden = true; const li = dizi.children[bulunan], a = li.getBoundingClientRect(), r = kok.getBoundingClientRect(); bulunan++; y.x0 = y.m.position.clone(); y.x1 = yer(a.left + a.width / 2 - r.left, a.top + a.height / 2 - r.top, 2); if (odakta) (yildizlar.find((q) => q.durum === 1)?.d ?? $('.ileri:not(:disabled),.geri', kutu))?.focus({ preventScroll: true });
    git(y.ort.scale, { y: .001, duration: .4, ease: 'back.in(2)' }); git(y, { u: 1, duration: .95, ease: 'power2.inOut' }).then(() => { y.m.visible = y.ort.visible = false; li.classList.add('dolu'); boya(); if (bulunan === yildizlar.length) { notu.textContent = yaz(veri.metin.hepsi); kutla(1); } else notu.textContent = yaz(bitti ? veri.metin.bitti : veri.metin.sayac); });
    if (!still) { duck.quack(); duck.flap(2); }
  }

  /* ---- bitiş ---- */
  const KON = small ? 60 : 130, konfeti = new THREE.InstancedMesh(new THREE.PlaneGeometry(.13, .2), new THREE.MeshBasicMaterial({ side: THREE.DoubleSide }), KON), kp = Array.from({ length: KON }, () => ({ o: 0 })), gec = new THREE.Object3D(), RENK = ['#FFB900', '#F24E06', '#3DA5B8', '#7C4DA0', '#5CB85C', '#FF8FA3'].map((c) => new THREE.Color(c)); konfeti.frustumCulled = false; konfeti.visible = false; kp.forEach((_, i) => konfeti.setColorAt(i, RENK[i % RENK.length])); scene.add(konfeti);
  function takla() { if (still || od.takla) return; duck.quack(); duck.flap(4); gsap.timeline().to(duck.rig.position, { y: 1.9, duration: .34, ease: 'power2.out' }).to(duck.rig.position, { y: 0, duration: .32, ease: 'power2.in' }).to(duck.rig.scale, { y: .82, x: 1.1, z: 1.1, duration: .08 }).to(duck.rig.scale, { y: 1, x: 1, z: 1, duration: .5, ease: 'elastic.out(1,.45)' }); gsap.fromTo(od, { takla: .001 }, { takla: Math.PI * 2, duration: .66, ease: 'sine.inOut', onComplete: () => { od.takla = 0; } }); }
  function kutla(guc) { takla(); if (still) return; konfeti.visible = true; kp.forEach((p, i) => { if (i / KON > guc) return; Object.assign(p, { o: 1, x: (Math.random() - .5) * yarim * 2, y: YUK / 2 + Math.random() * 4, z: 1 + Math.random() * 3, vy: -1.8 - Math.random() * 1.8, a: Math.random() * 6, h: 2 + Math.random() * 5 }); }); }
  function bitir() { if (bitti) return; bitti = true; bastan.hidden = false; if (!veri.oyun || bulunan < yildizlar.length) { notu.textContent = yaz(veri.oyun ? veri.metin.bitti : veri.metin.bitti_oyunsuz); kutla(.7); } else takla(); }

  /* ---- yerleşim: hepsi sayfadaki kutulardan ---- */
  let W = 1, H = 1, ppu = 100, yarim = 10, mR = { x: 0, y: 0, w: 1, h: 1 }, dar = false, kalite = 1, ki = { x: 0, y: 0, en: 3, boy: 2 }, tab = 0;
  const yer = (px, py, z = 0) => { const k = (uzak - z) / uzak; return new THREE.Vector3((px - W / 2) / ppu * k, (H / 2 - py) / ppu * k, z); }, koy = (m, px, py, z) => m.position.copy(yer(px, py, z)), mx = (x) => dar ? mR.x + x * mR.w : x * W, my = (y) => mR.y + y * mR.h, oran = (z) => (uzak - z) / uzak;
  function yerlestirKalkan() { const ust = Math.max(.5, (ki.ustBos / ppu)); for (const { m, h, q: [x, taban, boy, eg], i } of ayakta) { const z = -.4 - i * .05, orta = i === 1 || i === 2, gizli = .25, b = orta ? Math.min(ust + gizli, ki.boy * .8) * Math.min(1, h * 1.15) : ki.boy * boy * h, k = Math.min(1, ki.en * (orta ? .62 : .95) / (b * m.userData.en)); koy(m, ki.x + x * ki.en * ppu, ki.y - (orta ? ki.boy - gizli : ki.boy * taban) * ppu, z); boyla(m, b * k * oran(z)); m.userData.eg = eg; } }
  function yerlestirYildiz(y) { if (y.durum !== 1) return; const [x, yy] = (dar ? DAR : GENIS)[y.j], px = mx(x), py = my(yy), b = small ? .19 : .25; koy(y.m, px, py, .6); koy(y.ort, px + 4, py + b * ppu * 1.5, .8); y.bo = b; boyla(y.ort, b * 1.55); y.d.style.transform = `translate(${px}px,${py}px) translate(-50%,-50%)`; }
  function boyut() {
    const r = kok.getBoundingClientRect(), m = masa.getBoundingClientRect(); if (!r.width || document.body.classList.contains('buyuk')) return; W = r.width; H = r.height; ppu = H / YUK; yarim = W / ppu / 2; mR = { x: m.left - r.left, y: m.top - r.top, w: m.width, h: m.height };
    renderer.setPixelRatio(Math.min(devicePixelRatio || 1, 1.5) * kalite); renderer.setSize(W, H, false); camera.aspect = W / H; camera.updateProjectionMatrix(); Object.assign(gunesI.shadow.camera, { left: -yarim - 2, right: yarim + 2, top: 8, bottom: -8, near: 1, far: 36 }); gunesI.shadow.camera.updateProjectionMatrix();
    const o = kutu.kitap?.olcu(), k = o ? o.k : mR.h / 5.5, en = o ? o.w * k : mR.h * .5, boy = (o ? o.d : 4) * k / 2, asagi = o ? o.asagi * k : 0; ki = { x: mR.x + mR.w / 2, y: mR.y + mR.h / 2 + asagi, en: en / ppu, boy: boy / ppu, ustBos: mR.h / 2 + asagi - boy }; dar = W / 2 - en < Math.max(190, W * .2 + 30); kok.classList.toggle('darsahne', dar); tab = Math.min(1.25, Math.max(.62, mR.h / 560), Math.max(.8, W / 1000)) * (W < 760 ? .74 : 1);
    for (const [z, y, t] of tepeler) { const v = yer(W / 2, my(dar ? lerp(y, 1, .25) : y), z); t.position.set(0, v.y, z); }
    for (const a of orman) { const kucuk = a.z > -1, d = dar && kucuk; koy(a.m, a.x * W, my(d ? a.y + .05 : a.y + (dar ? .06 : 0)) + (kucuk ? 6 : 0), a.z); boyla(a.m, a.h * tab * oran(a.z) * (d ? .8 : 1), a.a); }
    cimenler.forEach((c) => { const g = Math.max(W / ppu * .5, 9); koy(c, W / 2, my(dar ? .99 : .955), -1.2); c.position.x = c.userData.i * g * .98 * oran(-1.2); c.scale.set(g * oran(-1.2), g / c.userData.en, 1); });
    dallar.forEach(({ m: d, x, a }) => { const h = small ? 1.5 : 2.5 * tab; koy(d, x * W + (small ? 6 : -10) * a * -1, small ? mR.y + h * .42 * ppu : h * .8 * ppu, small ? -.6 : .2); boyla(d, h, a); d.userData.a = a; });
    const fy = dar ? mR.y + (small ? 26 : 40) : Math.min(mR.y + mR.h * .16, 250), s = dar ? Math.min(tab, Math.max(.42, (mR.y + ki.ustBos - fy) / (.88 * ppu))) : tab, fx = dar ? W - (small ? 34 : 70) : Math.min(W - 60, Math.max(W - Math.max(150, W * .125), ki.x + en + 50)), fb = [Math.max(48, .8 * s * ppu), Math.max(60, 1.35 * s * ppu)]; /* fener ve düğmesi açık kitaba değmez */ koy(fener, fx, fy, .9); fener.scale.setScalar(s); fener.userData.s = s; okumaI.position.copy(yer(ki.x, ki.y, 3)); fenerD.style.cssText = `width:${fb[0]}px;height:${fb[1]}px;transform:translate(${fx - fb[0] / 2}px,${fy + .88 * s * ppu - fb[1]}px)`;
    koy(baykus, fx + 92 * s, fy - 34, .5); baykus.userData.h = .95 * tab; baykus.visible = !small;
    const ox = dar ? W * .13 : Math.max(86, ki.x - en - Math.min(190, (W / 2 - en) * .42)), alt = dar && !small ? 64 : 0, oy = my(1) + alt, os = dar ? (small ? .34 : .5) : .62 * tab; koy(ord, ox, oy, .5); ord.scale.setScalar(os); const kb = dar ? Math.max(ki.y + boy, mR.y + mR.h * .9) : 0, ou = Math.max(oy - os * ppu * 2.1, kb); ordekD.style.cssText = `width:${os * ppu * 2.1}px;height:${Math.max(0, oy - ou)}px;transform:translate(${ox - os * ppu * 1.05}px,${ou}px)`;
    koy(tilki, dar ? W * .9 : Math.min(W - 70, ki.x + en + Math.min(190, (W / 2 - en) * .42)), my(1.01) + alt, .4); tilki.userData.h = dar ? (small ? .85 : 1.2) : 1.55 * tab; boyla(tilki, tilki.userData.h, -1); tilki.visible = !small;
    const gp = gok.geometry.attributes.position; for (let i = 0; i < gp.count; i++) { const v = yer(rast[i] * W, rast[i + 100] * my(.5), -8); gp.setXYZ(i, v.x, v.y, v.z); } gp.needsUpdate = true;
    const km = $('.kumanda', kutu).getBoundingClientRect(); dizi.style.setProperty('--y', `${km.top - r.top + km.height / 2}px`); // yıldızlık geniş ekranda düğmelerle aynı hizada
    yerlestirKalkan(); yildizlar.forEach(yerlestirYildiz); boya();
  }

  /* ---- gece ve gündüz ---- */
  const hv = { g: 0, titre: 0 }; const R = { hg: new THREE.Color('#ffffff'), hn: new THREE.Color('#7F95E6'), yg: new THREE.Color('#cfe6cf'), yn: new THREE.Color('#26306b') };
  function isik() {
    const g = hv.g; hemi.color.copy(R.hg).lerp(R.hn, g); hemi.groundColor.copy(R.yg).lerp(R.yn, g); hemi.intensity = lerp(2.2, .85, g); gunesI.intensity = lerp(2.2, .4, g); cam.emissiveIntensity = lerp(.12, 1.5, g); hale.material.opacity = g * .75; lamba.intensity = g * 26; okumaI.intensity = g * 16; gok.material.opacity = g; bocek.material.opacity = g; kutu.kitap?.isik(g);
    const gx = dar ? .2 : .29, b = tab * (small ? .9 : dar ? 1 : 1.25); koy(gunes, gx * W, lerp(my(small ? .1 : dar ? .2 : .3), my(1.15), g), -7.6); koy(ay, gx * W, lerp(my(1.15), my(small ? .08 : dar ? .18 : .26), g), -7.5); boyla(gunes, 1.5 * b * oran(-7.6)); boyla(ay, 1.3 * b * oran(-7.5)); ay.material.emissive.set('#FFE9A0'); ay.material.emissiveIntensity = .55 * g; boyla(baykus, Math.max(.001, baykus.userData.h * g)); boya();
  }
  function gece(on) { bolum.classList.toggle('gece', on); fenerD.setAttribute('aria-pressed', String(on)); fenerD.classList.add('cekildi'); fenerD.setAttribute('aria-label', on ? veri.metin.sondur : veri.metin.yak); gsap.killTweensOf(hv); gsap.to(hv, { g: on ? 1 : 0, duration: sure(1.6), ease: 'sine.inOut', onUpdate: isik, onComplete: isik }); if (!still) { gsap.timeline().to(ip.position, { y: -.5, duration: .12 }).to(ip.position, { y: -.27, duration: .7, ease: 'elastic.out(1,.35)' }); hv.titre = 1; gsap.to(hv, { titre: 0, duration: 2.6, ease: 'power2.out' }); if (on) duck.hop(.35); } }
  fenerD.addEventListener('click', () => gece(!bolum.classList.contains('gece'))); ordekD.addEventListener('click', () => takla());

  /* ---- kitabın dedikleri ---- */
  let onceki = -1;
  function kitap() {
    const v = kutu.kitap; if (!v) return; const s = v.state, acik = s.open > .5; v.pay(document.body.classList.contains('buyuk') ? 0 : PAY); if (s.n !== oyunN) { oyunKur(s.n); boyut(); isik(); }
    const sayfa = acik ? s.page : -1; if (sayfa !== onceki) { if (sayfa >= 0) { od.bak = sayfa > onceki ? .35 : -.1; if (!still) { duck.flap(1); gsap.delayedCall(.5, () => { od.bak = .1; }); } goster(sayfa); } onceki = sayfa; kaldir(sayfa); if (acik && s.page === s.n - 1) gsap.delayedCall(sure(1), () => { if (kutu.kitap.state.page === s.n - 1 && kutu.kitap.state.open > .5) bitir(); }); }
  }
  kutu.addEventListener('kitap', kitap); kutu.addEventListener('buyut', () => { kutu.kitap?.pay(document.body.classList.contains('buyuk') ? 0 : PAY); requestAnimationFrame(boyut); isle(); });
  bastan.addEventListener('click', async () => { oyunKur(oyunN); $('.ac', kutu)?.focus({ preventScroll: true }); await kutu.kitap.setOpen(false); await kutu.kitap.setOpen(true); $('.ileri', kutu)?.focus({ preventScroll: true }); });
  const bak = { x: 0, y: 0, hx: 0, hy: 0 }; bolum.addEventListener('pointermove', (e) => { if (e.pointerType !== 'mouse') return; const r = kok.getBoundingClientRect(); bak.hx = (e.clientX - r.left) / r.width * 2 - 1; bak.hy = (e.clientY - r.top) / r.height * 2 - 1; });

  /* ---- döngü ---- */
  let raf = 0, son = 0, t = 0, kare = 0, fps = [], kirp = 2, etkin = false, gorunuyor = false;
  function adim(now) {
    raf = requestAnimationFrame(adim); if (erken(now, son)) return; const gecen = son ? now - son : 16; son = now; if (still && kirli <= 0) return; kirli--; const dt = still ? 0 : Math.min(.04, gecen / 1000); t += dt; kare++;
    if (!still) { fps.push(gecen); if (fps.length > 90) { const m = [...fps].sort((a, b) => a - b)[45]; fps.length = 0; if (m > 25 && kalite > .7) { kalite -= .15; boyut(); } } }
    bak.x += (still ? 0 : bak.hx - bak.x) * .05; bak.y += (still ? 0 : bak.hy - bak.y) * .05; camera.position.set(bak.x * .45, -bak.y * .2, uzak); camera.lookAt(0, 0, 0);
    for (const a of orman) a.m.rotation.z = Math.sin(t * .8 + a.f) * (a.z > -1 ? .03 : .012); for (const { m, a } of dallar.map((d) => ({ m: d.m, a: d.a }))) m.rotation.z = Math.sin(t * .7 + a) * .02;
    bulutlar.forEach(({ m, x, y, h }, i) => { koy(m, x * W + Math.sin(t * .1 + i * 2) * 40, my(dar ? y * .5 : y), -8.5 - i * .1); boyla(m, h * tab * oran(-8.5)); m.material.opacity = 1 - hv.g * .45; });
    fener.rotation.z = Math.sin(t * 1.3) * .035 + Math.sin(t * 9) * .12 * hv.titre; if (hv.g > .01) hale.material.opacity = hv.g * (.72 + Math.sin(t * 7) * .04 + Math.sin(t * 13) * .03);
    if (hv.g > .01) { const p = bocek.geometry.attributes.position, c = bocek.geometry.attributes.color; for (let i = 0; i < p.count; i++) { const f = i * 1.7, v = yer((rast[i + 200] * 1.04 - .02) * W + Math.sin(t * .35 + f) * 46, my(.25 + rast[i + 250] * .85) + Math.sin(t * .5 + f * 2) * 30, .2 + rast[i + 300] * 1.4); p.setXYZ(i, v.x, v.y, v.z); const y = .25 + .75 * Math.max(0, Math.sin(t * 1.5 + f)); c.setXYZ(i, y, y, y); } p.needsUpdate = c.needsUpdate = true; const gc = gok.geometry.attributes.color; for (let i = kare % 4; i < gc.count; i += 4) { const y = .55 + .45 * Math.sin(t * 1.2 + i); gc.setXYZ(i, y, y, y); } gc.needsUpdate = true; }
    tilki.rotation.z = Math.sin(t * .9) * .025; baykus.rotation.z = Math.sin(t * 1.1) * .03; for (const s of kitaplik.values()) for (const p of s) if (p.m.visible) p.m.rotation.z = (p.m.userData.eg ?? 0) + Math.sin(t * 1.1 + p.i) * .025;
    ord.rotation.y += (-.5 + Math.sin(t * .5) * .08 - ord.rotation.y) * .1; duck.rig.rotation.z = od.takla; duck.root.rotation.z = Math.sin(t * 1.3) * .025; if (!still) { duck.face.rotation.y += (od.bak * .5 + Math.sin(t * .6) * .12 - duck.face.rotation.y) * .08; duck.face.rotation.z += (od.bak * .5 - duck.face.rotation.z) * .08; if (t > kirp) { duck.blink(); kirp = t + 2 + Math.random() * 3; } }
    for (const y of yildizlar) { if (!y.m.visible) continue; const b = (y.bo ?? .25) * Math.max(.001, y.b); if (y.durum === 1) { const v = yer(mx((dar ? DAR : GENIS)[y.j][0]), my((dar ? DAR : GENIS)[y.j][1]), .6); y.m.position.set(v.x, v.y + (Math.sin(t * 2.4 + y.j) * .05 - (1 - y.b) * .3), .6); y.m.rotation.set(0, Math.sin(t * 1.6 + y.j) * .5, Math.sin(t * 2 + y.j) * .16); y.m.scale.setScalar(b); } else { y.m.position.lerpVectors(y.x0, y.x1, y.u); y.m.position.y += Math.sin(y.u * Math.PI) * 1.1; y.m.rotation.y = y.u * 9; y.m.scale.setScalar(b * lerp(1 + Math.sin(y.u * Math.PI) * .9, .55, y.u * y.u)); } }
    if (konfeti.visible) { let var_ = false; kp.forEach((p, i) => { if (p.o) { var_ = true; p.y += p.vy * dt; p.x += Math.sin(t * 2 + p.a) * dt * .7; if (p.y < -YUK / 2 - 1) p.o = 0; gec.position.set(p.x, p.y, p.z); gec.rotation.set(t * p.h, t * p.h * .6, p.a); } gec.scale.setScalar(p.o ? 1 : .0001); gec.updateMatrix(); konfeti.setMatrixAt(i, gec.matrix); }); konfeti.instanceMatrix.needsUpdate = true; konfeti.visible = var_; }
    renderer.shadowMap.needsUpdate = still || kare % 2 === 0; renderer.render(scene, camera);
  }
  const isle = () => { const calis = etkin && gorunuyor && !document.hidden && !document.body.classList.contains('buyuk'); if (calis && !raf) { son = 0; fps.length = 0; boya(); raf = requestAnimationFrame(adim); } else if (!calis && raf) { cancelAnimationFrame(raf); raf = 0; } };
  await hazirla(renderer, scene, camera);
  new IntersectionObserver((es) => { gorunuyor = es.at(-1).isIntersecting; isle(); }).observe(kok); document.addEventListener('visibilitychange', isle); new ResizeObserver(boyut).observe(kok); document.fonts.ready.then(boyut);
  etkin = true; boyut(); isik(); kitap(); fenerD.hidden = ordekD.hidden = false; kok.classList.add('kuruldu'); isle();
  return {
    setMotion(on) { still = !on; if (still) { kp.forEach((p) => { p.o = 0; }); konfeti.visible = false; } boya(); },
    durum: () => ({ sayfa: onceki, bulunan, toplam: yildizlar.length, acikYildiz: yildizlar.filter((y) => y.durum === 1).length, gece: hv.g, bitti, dar, kalite, ucgen: renderer.info.render.triangles, cagri: renderer.info.render.calls, ayakta: ayakta.filter((p) => p.m.visible).length }),
  };
}
