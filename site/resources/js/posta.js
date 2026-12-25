// İletişim sayfasındaki posta kutusu: form doldukça mektup yazılır; mesaj alınınca mektup katlanıp zarfa girer, zarf kutuya atlar, kuş alıp götürür.
// Formla bağlantı iletisim.js'te; sahne yalnız çizer. Her şey .postayer kutusunun içine göre ölçeklenir (6,4 birim), kuş için tuval daha geniştir.
import * as THREE from 'three';
import { cizici, erken, hazirla } from './cizim.js';
import gsap from 'gsap';
import { makeDuck } from './duck.js';
import { $ } from './ortak.js';

const FOV = 24, EN = 6.4, lerp = THREE.MathUtils.lerp, clamp = THREE.MathUtils.clamp, PI = Math.PI, V = (x, y, z) => new THREE.Vector3(x, y, z);
const YER = V(.12, .92, 1.7), AGIZ = V(.02, 3.02, 1.75); // zarfın kütük üstündeki yeri, kutunun ağzının önü

export async function createPosta(kok) {
  const yerD = $('.postayer', kok), canvas = $('canvas', kok), small = innerWidth < 760;
  const renderer = cizici({ canvas, antialias: true, alpha: true, powerPreference: 'high-performance' }); renderer.shadowMap.enabled = true; renderer.shadowMap.type = THREE.PCFShadowMap; renderer.shadowMap.autoUpdate = false;
  const scene = new THREE.Scene(), camera = new THREE.PerspectiveCamera(FOV, 1, 1, 90), dunya = new THREE.Group(); scene.add(dunya, new THREE.HemisphereLight('#ffffff', '#d9efc9', 2.15));
  const isik = new THREE.DirectionalLight('#fff3dc', 2.2); isik.position.set(-5, 9, 11); isik.castShadow = true; isik.shadow.mapSize.setScalar(small ? 1024 : 2048); Object.assign(isik.shadow.camera, { left: -6, right: 6, top: 8, bottom: -4, near: 1, far: 34 }); isik.shadow.bias = -.0006; isik.shadow.normalBias = .025; isik.shadow.radius = 5; dunya.add(isik, isik.target);
  const kagit = await new THREE.TextureLoader().loadAsync('/gorsel/kagit.webp').then((t) => { t.colorSpace = THREE.SRGBColorSpace; t.wrapS = t.wrapT = THREE.RepeatWrapping; t.repeat.setScalar(.35); return t; }).catch(() => null);
  const mat = (color, ek = {}) => new THREE.MeshLambertMaterial({ color, map: kagit, ...ek }), golgeli = (m) => { m.castShadow = m.receiveShadow = true; return m; };
  const par = (g, m, x = 0, y = 0, z = 0, ust = dunya) => { const p = golgeli(new THREE.Mesh(g, m)); p.position.set(x, y, z); ust.add(p); return p; };
  const kalip = (s, d, pah = .02) => new THREE.ExtrudeGeometry(s, { depth: d, bevelEnabled: pah > 0, bevelThickness: pah, bevelSize: pah, bevelSegments: 2, curveSegments: 24 });
  const kirmizi = mat('#EE6350'), koyuK = mat('#C9473A'), sari = mat('#FFB900'), mavi = mat('#2F7FB0'), koyuM = mat('#1F4F7A'), krem = mat('#FFF4DC'), odun = mat('#A9713F'), odunK = mat('#8A572C'), yesil = [mat('#5FA34C'), mat('#7DBB55'), mat('#3F8A46')];

  /* ---- tepecik, çimen, çiçek ---- */
  const kubbe = new THREE.SphereGeometry(1, 40, 14, 0, PI * 2, 0, PI / 2);
  for (const [x, y, z, a, b, c, m] of [[-.1, -.3, -.3, 3.7, .72, 2, 0], [1.7, -.3, -1.1, 1.9, .95, 1.2, 1], [-2, -.3, .5, 1.7, .52, 1.3, 1], [.9, -.35, 1.3, 2.4, .5, 1.1, 2]]) par(kubbe, yesil[m], x, y, z).scale.set(a, b, c);
  const yaprak = new THREE.Shape(); yaprak.moveTo(-.05, 0); yaprak.quadraticCurveTo(-.05, .25, .03, .42); yaprak.quadraticCurveTo(.07, .2, .05, 0); const ot = new THREE.ShapeGeometry(yaprak), otlar = [];
  for (const [x, y, z] of [[-2.9, .05, 1.2], [-1.05, .1, 2], [.55, .08, 2.2], [2.5, .08, 1.4], [2.95, .2, .1]]) for (let i = 0; i < 5; i++) { const o = par(ot, yesil[i % 3], x + (i - 2) * .09, y, z + (i % 2) * .05); o.material = o.material.clone(); o.material.side = THREE.DoubleSide; o.rotation.z = (2 - i) * .2; o.scale.setScalar(.8 + (i % 3) * .2); otlar.push(o); }
  const cicekler = [[2.75, .1, 1.7, '#F58FB0', .95], [2.35, .1, 2, '#FFD95C', .7], [-3, .1, 1.5, '#B98AE0', .75], [-2.65, .05, 1.9, '#FF9F80', .55]].map(([x, y, z, r, h]) => { const c = new THREE.Group(); c.position.set(x, y, z); dunya.add(c); par(new THREE.CylinderGeometry(.03, .035, h, 8), yesil[2], 0, h / 2, 0, c); const m = mat(r); for (let i = 0; i < 6; i++) { const p = par(new THREE.SphereGeometry(.11, 14, 10), m, Math.cos(i * PI / 3) * .13, h + Math.sin(i * PI / 3) * .13, .02, c); p.scale.z = .45; } par(new THREE.SphereGeometry(.09, 14, 10), r === '#FFD95C' ? kirmizi : sari, 0, h, .07, c); return c; });

  /* ---- posta kutusu: önü (+z) mektuba bakar ---- */
  const kutu = new THREE.Group(); kutu.position.set(1.42, 2.35, 0); kutu.rotation.y = -.62; dunya.add(kutu);
  const direk = par(new THREE.BoxGeometry(.36, 2.5, .36), odun, 1.42, 1.25, 0); direk.rotation.y = -.62; const kol = par(new THREE.BoxGeometry(.5, .16, 2.1), odunK, 0, -.09, 0, kutu); kol.rotation.y = 0;
  const kemer = (w, h) => { const s = new THREE.Shape(), r = w / 2; s.moveTo(-r, 0); s.lineTo(r, 0); s.lineTo(r, h - r); s.absarc(0, h - r, r, 0, PI, false); s.lineTo(-r, 0); return s; };
  const W = 1.55, H = 1.72, D = 2.35, govde = par(kalip(kemer(W, H), D, .03), kirmizi, 0, 0, -D / 2, kutu);
  par(kalip(kemer(W + .1, H + .05), .16, .02), koyuK, 0, -.02, D / 2 - .16, kutu); par(kalip(kemer(W + .08, H + .04), .14, .02), koyuK, 0, -.02, -D / 2, kutu);
  const ic = new THREE.Mesh(new THREE.ShapeGeometry(kemer(W - .16, H - .12), 24), new THREE.MeshBasicMaterial({ color: '#4A1712' })); ic.position.set(0, .05, D / 2 + .035); kutu.add(ic);
  const kapak = new THREE.Group(); kapak.position.set(0, .02, D / 2 + .04); kutu.add(kapak); par(kalip(kemer(W - .06, H - .06), .07, .025), mat('#F47A67'), 0, 0, 0, kapak); par(new THREE.CylinderGeometry(.09, .11, .1, 20), sari, 0, H - .42, .13, kapak).rotation.x = PI / 2;
  const amblem = (w, ust) => { const g = new THREE.Group(), h = w * .66; ust.add(g); const s = new THREE.Shape(); s.moveTo(-w / 2, -h / 2); s.lineTo(w / 2, -h / 2); s.lineTo(w / 2, h / 2); s.lineTo(-w / 2, h / 2); par(kalip(s, .02, .012), krem, 0, 0, 0, g); const u = new THREE.Shape(); u.moveTo(-w / 2, h / 2); u.lineTo(0, -.03); u.lineTo(w / 2, h / 2); par(kalip(u, .02, .008), mat('#FFD98A'), 0, 0, .025, g); return g; };
  amblem(.7, kapak).position.set(0, .62, .1); const yan = amblem(.8, kutu); yan.rotation.y = PI / 2; yan.position.set(W / 2 + .04, .9, -.1);
  const bayrak = new THREE.Group(); bayrak.position.set(W / 2 + .1, .42, .72); kutu.add(bayrak); par(new THREE.CylinderGeometry(.09, .09, .1, 18), koyuM, 0, 0, 0, bayrak).rotation.z = PI / 2; par(new THREE.BoxGeometry(.07, 1.35, .1), sari, .03, .66, 0, bayrak); par(new THREE.BoxGeometry(.07, .42, .62), sari, .03, 1.18, -.27, bayrak);

  /* ---- kütük, zarf ve mektup ---- */
  par(new THREE.CylinderGeometry(.62, .7, .8, 26), odunK, YER.x, .42, YER.z - .1); par(new THREE.CylinderGeometry(.6, .6, .06, 26), mat('#E3B47C'), YER.x, .85, YER.z - .1); par(new THREE.CylinderGeometry(.36, .36, .02, 26), mat('#CC9658'), YER.x, .885, YER.z - .1);
  const zarf = new THREE.Group(), ZW = 1.5, ZH = 1.02; dunya.add(zarf); const pudra = mat('#FFFFFF'), ince = (nokta, m, z, ust) => { const s = new THREE.Shape(); nokta.forEach(([x, y], i) => (i ? s.lineTo(x, y) : s.moveTo(x, y))); return par(kalip(s, .015, .01), m, 0, 0, z, ust); };
  const x = ZW / 2; ince([[-x, 0], [x, 0], [x, ZH], [-x, ZH]], mat('#F1DDB8'), -.05, zarf); ince([[-x, 0], [0, ZH * .52], [-x, ZH]], pudra, .06, zarf); ince([[x, 0], [0, ZH * .52], [x, ZH]], pudra, .06, zarf); ince([[-x, 0], [x, 0], [0, ZH * .6]], krem, .085, zarf);
  for (let i = 0; i < 9; i++) { const c = [kirmizi, krem, mavi][i % 3], a = -x + i * ZW / 9; ince([[a, 0], [a + ZW / 9, 0], [a + ZW / 9, .07], [a, .07]], c, .11, zarf); }
  const dil = new THREE.Group(); dil.position.set(0, ZH, .0); zarf.add(dil); ince([[-x, 0], [x, 0], [0, ZH * .62]], mat('#FFE3B0'), -.008, dil);
  const muhur = par(new THREE.CylinderGeometry(.14, .14, .05, 24), kirmizi, 0, ZH * .42, .15, zarf); muhur.rotation.x = PI / 2;
  // Mektup iki parça: üst yarısı öne katlanır. Yazılar ortak tuvalden gelir
  const tuval = document.createElement('canvas'); tuval.width = 384; tuval.height = 512; const yazi = new THREE.CanvasTexture(tuval); yazi.colorSpace = THREE.SRGBColorSpace; yazi.anisotropy = 4; let yazilan = -1;
  const ciziktir = (p) => { if (Math.abs(p - yazilan) < .004) return; yazilan = p; const c = tuval.getContext('2d'); c.fillStyle = '#FFFDF4'; c.fillRect(0, 0, 384, 512); c.fillStyle = '#FFD95C'; c.fillRect(300, 26, 56, 64); c.fillStyle = '#EE6350'; c.beginPath(); c.arc(328, 58, 16, 0, 7); c.fill(); c.lineCap = 'round'; c.lineWidth = 15; const n = p * 7; for (let i = 0; i < 7; i++) { const o = clamp(n - i, 0, 1), son = [225, 330, 345, 310, 340, 325, 200][i]; c.strokeStyle = '#E6EDF0'; c.beginPath(); c.moveTo(38, 64 + i * 60); c.lineTo(son, 64 + i * 60); c.stroke(); if (o < .03) continue; c.strokeStyle = i ? '#3C6E9E' : '#D2503F'; c.beginPath(); for (let a = 0; a <= 36; a++) { const q = 38 + (son - 38) * o * a / 36, b = 64 + i * 60 + Math.sin(a * 1.15 + i * 2) * 5; if (a) c.lineTo(q, b); else c.moveTo(q, b); } c.stroke(); } yazi.needsUpdate = true; kirli = 3; };
  const MW = 1.24, MH = .8, sayfaM = new THREE.MeshLambertMaterial({ map: yazi, side: THREE.DoubleSide }), yaprakG = (v0, v1) => { const g = new THREE.PlaneGeometry(MW, MH); g.translate(0, MH / 2, 0); const uv = g.attributes.uv; for (let i = 0; i < uv.count; i++) uv.setY(i, lerp(v0, v1, uv.getY(i))); return g; };
  const mektup = new THREE.Group(), ust = new THREE.Group(); zarf.add(mektup); const alt = golgeli(new THREE.Mesh(yaprakG(0, .5), sayfaM)), ustM = golgeli(new THREE.Mesh(yaprakG(.5, 1), sayfaM)); mektup.add(alt, ust); ust.position.y = MH; ust.add(ustM);

  /* ---- postacı Vakvak: şapka ve çanta ---- */
  await new Promise((r) => (window.requestIdleCallback || setTimeout)(r, { timeout: 400 }));
  const ordek = makeDuck({ detail: small ? .72 : .85 }), ord = new THREE.Group(); ord.add(ordek.root); ord.position.set(-1.95, .16, .8); ord.rotation.y = -.78; ord.scale.setScalar(1.06); dunya.add(ord);
  const sapka = new THREE.Group(); sapka.position.set(-.05, .4, 0); sapka.rotation.z = .1; ordek.face.add(sapka); par(new THREE.CylinderGeometry(.5, .46, .16, 36), koyuM, 0, .02, 0, sapka); par(new THREE.CylinderGeometry(.62, .5, .24, 36), mavi, 0, .2, 0, sapka); par(new THREE.SphereGeometry(.62, 36, 10, 0, PI * 2, 0, PI / 2), mavi, 0, .315, 0, sapka).scale.y = .22;
  const siper = par(new THREE.CylinderGeometry(.42, .44, .05, 30, 1, false, 0, PI), koyuM, .3, -.05, 0, sapka); siper.rotation.z = -.16; siper.scale.set(1, 1, 1); const rozet = par(new THREE.CylinderGeometry(.11, .11, .05, 22), sari, .555, .19, 0, sapka); rozet.rotation.z = PI / 2;
  const canta = new THREE.Group(); canta.position.set(-.15, .42, .82); canta.rotation.y = .06; ordek.rig.add(canta); par(new THREE.BoxGeometry(.72, .5, .2), kirmizi, 0, 0, 0, canta); par(new THREE.BoxGeometry(.76, .26, .24), koyuK, 0, .15, .01, canta); par(new THREE.BoxGeometry(.12, .12, .05), sari, 0, .04, .14, canta); par(new THREE.BoxGeometry(.4, .3, .03), krem, .06, .3, -.03, canta).rotation.z = .12;
  const kayis = par(new THREE.TubeGeometry(new THREE.CatmullRomCurve3([V(-.42, .58, .84), V(-.2, .9, .66), V(.12, 1.12, .42), V(.42, 1.08, .32)]), 20, .035, 8), koyuK, 0, 0, 0, ordek.rig); kayis.castShadow = false;

  /* ---- kuş: +x yönüne uçar, zarfı ayaklarıyla taşır ---- */
  const kus = new THREE.Group(); kus.visible = false; dunya.add(kus); const mercan = mat('#F2705E'), acikM = mat('#FFB29F');
  par(new THREE.SphereGeometry(.5, 32, 22), mercan, 0, 0, 0, kus).scale.set(1.15, .92, .86); par(new THREE.SphereGeometry(.42, 28, 18), acikM, .1, -.14, 0, kus).scale.set(1.05, .82, .9); const gaga = par(new THREE.ConeGeometry(.13, .34, 20), sari, .7, .06, 0, kus); gaga.rotation.z = -PI / 2;
  for (const z of [-1, 1]) { const g = new THREE.Mesh(new THREE.SphereGeometry(.07, 16, 12), new THREE.MeshBasicMaterial({ color: '#14203f' })), p = new THREE.Mesh(new THREE.SphereGeometry(.022, 8, 8), new THREE.MeshBasicMaterial({ color: '#fff' })); g.position.set(.42, .16, z * .31); p.position.set(.46, .2, z * .365); kus.add(g, p); par(new THREE.CylinderGeometry(.025, .025, .26, 8), sari, .02, -.52, z * .14, kus); }
  const tuy = new THREE.Shape(); tuy.moveTo(0, 0); tuy.bezierCurveTo(-.1, .5, -.5, .95, -.85, 1.05); tuy.bezierCurveTo(-.95, .6, -.75, .15, -.42, -.05); tuy.lineTo(0, 0); const kanatG = kalip(tuy, .04, .02);
  const kanatlar = [1, -1].map((z) => { const g = new THREE.Group(); g.position.set(.2, .16, z * .34); kus.add(g); const k = par(kanatG, mat('#DB5443'), 0, 0, 0, g); k.rotation.x = z * PI / 2; return g; }); const kuyruk = par(kalip(tuy, .03, .015), mat('#DB5443'), -.42, .05, 0, kus); kuyruk.scale.set(.62, .5, 1); kuyruk.rotation.z = .75;

  /* ---- yerleşim ---- */
  let kalite = 1, kirli = 3;
  function boyut() {
    const c = canvas.getBoundingClientRect(), y = yerD.getBoundingClientRect(); if (!c.width || !y.width) return; const birim = y.width / EN, uzak = c.height / birim / 2 / Math.tan(FOV * PI / 360);
    renderer.setPixelRatio(Math.min(devicePixelRatio || 1, 1.5) * kalite); renderer.setSize(c.width, c.height, false); camera.aspect = c.width / c.height; camera.far = uzak + 40; camera.position.set(0, 0, uzak); camera.updateProjectionMatrix();
    dunya.position.set((y.left + y.width / 2 - c.left - c.width / 2) / birim, (c.top + c.height / 2 - y.bottom) / birim + .42, 0); dunya.rotation.x = .1; tasma = (c.right - y.right) / birim + EN / 2; kirli = 3;
  }

  /* ---- durum ---- */
  // yaz: yazının doluluğu, kat: mektubun katı, gir: zarfa girişi, dil: zarfın kapağı, yol: kütükten kutuya, kapak, bayrak, k*: kuş, al: zarf kuşta
  const s = { yaz: 0, kat: 0, gir: 0, dil: 0, muh: 0, yol: 0, kapak: 0, bayrak: 0, kx: 0, ky: 0, kz: 0, kd: 0, buy: 1 }; let akis = null, acik = false, tasma = 4, nerede = 'kutuk', bakis = 0;
  const saklan = () => { Object.assign(s, { yaz: 0, kat: 0, gir: 0, dil: 0, muh: 0, yol: 0 }); nerede = 'kutuk'; };
  const sar = () => { akis?.progress(1); return (akis = gsap.timeline({ onComplete: () => { akis = null; } })); }; // yarım kalan hareket önce sonuna gider
  function gonder() {
    const a = sar(); gsap.killTweensOf(s, 'yaz'); saklan(); s.yaz = 1; s.bayrak = 0; s.buy = 1; const uc = tasma + 1.6;
    a.to(s, { kat: 1, duration: .55, ease: 'power2.inOut' }, .15).to(s, { gir: 1, duration: .45, ease: 'power2.in' }).to(s, { dil: 1, duration: .4, ease: 'power2.inOut' }).to(s, { muh: 1, duration: .35, ease: 'back.out(3)' }, '-=.08')
      .to(s, { kapak: 1, duration: .4, ease: 'back.out(1.6)' }, '-=.1').to(s, { yol: 1, duration: 1, ease: 'power1.inOut' }, '-=.2').call(() => { nerede = 'kutu'; }).to(s, { kapak: 0, duration: .3, ease: 'bounce.out' }).call(() => { ordek.quack(); ordek.wave(); })
      .to(s, { bayrak: 1, duration: .6, ease: 'back.out(2.2)' }, '-=.1')
      // kuş sağdan gelir, kapının önünde durur, zarfı alıp döner
      .set(s, { kx: uc, ky: 6.2, kz: 2.4, kd: 1 }, '+=.25').to(s, { kx: AGIZ.x - .25, duration: 1.5, ease: 'power1.out' }).to(s, { ky: 4.5, duration: 1.5, ease: 'power2.inOut' }, '<').to(s, { kapak: 1, duration: .35, ease: 'back.out(1.6)' }, '-=.35')
      .to(s, { ky: 4.05, duration: .3, ease: 'sine.inOut' }).call(() => { nerede = 'kus'; }).to(s, { ky: 4.7, duration: .35, ease: 'power2.out' }).to(s, { kd: 0, duration: .4, ease: 'sine.inOut' }, '-=.15').to(s, { kapak: 0, duration: .3, ease: 'bounce.out' }, '<')
      .to(s, { kx: uc, duration: 1.7, ease: 'power1.in' }, '-=.1').to(s, { ky: 7.6, duration: 1.7, ease: 'power2.in' }, '<').call(() => { ordek.flap(3); }, null, '<').call(() => { saklan(); s.buy = 0; })
      .to(s, { buy: 1, duration: .5, ease: 'back.out(1.7)' }, '+=.3').to(s, { bayrak: 0, duration: .5, ease: 'power2.in' }, '+=1.2');
  }
  function selam() { if (akis) return; const a = sar(); ordek.hop(.35); a.call(() => { ordek.quack(); ordek.wave(); }, null, .35).to(s, { kapak: .55, duration: .35, ease: 'back.out(2)' }, .1).to(s, { bayrak: .25, duration: .18, yoyo: true, repeat: 3, ease: 'sine.inOut' }, .2).to(s, { kapak: 0, duration: .35, ease: 'bounce.out' }, 1.1); }

  /* ---- döngü ---- */
  let raf = 0, son = 0, t = 0, kare = 0, fps = [], kirp = 2, gorunuyor = false; const P = V(0, 0, 0), K = V(0, 0, 0);
  function ciz() {
    otlar.forEach((o, i) => { o.rotation.x = Math.sin(t * 1.3 + i) * .06; }); cicekler.forEach((c, i) => { c.rotation.z = Math.sin(t * .9 + i * 1.7) * .05; });
    ciziktir(s.yaz); kapak.rotation.x = s.kapak * 1.75; bayrak.rotation.x = -PI / 2 * (1 - s.bayrak) + .02;
    kus.visible = s.kx !== 0 && s.kx < tasma + 1.5; const cirp = Math.sin(t * 17); kus.position.set(s.kx, s.ky + Math.sin(t * 8.5) * .05, s.kz); kus.rotation.set(0, s.kd * (PI + .35) - .3 * (1 - s.kd), .12); kus.scale.setScalar(.86); kanatlar.forEach((k, i) => { k.rotation.x = (i ? 1 : -1) * (.25 + cirp * .7); });
    // Mektup: önce zarfın üstünden bakar; katlanınca yarı boya iner ve içeri kayar
    mektup.visible = s.dil < .98; mektup.position.set(0, lerp(lerp(.36, .28, s.kat), .1, s.gir), .012); ust.rotation.x = s.kat * (PI - .06); ust.position.z = s.kat * .012; dil.rotation.x = lerp(-.16, PI - .06, s.dil); dil.position.z = s.dil * .13; muhur.visible = s.muh > .01; muhur.scale.setScalar(Math.max(.001, s.muh));
    zarf.visible = nerede !== 'kutu' && s.buy > .01; let b = s.buy;
    if (nerede === 'kus') { zarf.position.set(kus.position.x, kus.position.y - 1.32, kus.position.z); zarf.rotation.set(0, Math.sin(t * 5) * .12, Math.sin(t * 6) * .07); b = .72; }
    else {
      const y = s.yol; K.set(AGIZ.x + .05, 4.35, 3); const g = clamp((y - .72) / .28, 0, 1), u = clamp(y / .72, 0, 1); P.copy(YER).multiplyScalar((1 - u) ** 2).addScaledVector(K, 2 * u * (1 - u)).addScaledVector(AGIZ, u * u); // önce ağzın önüne, sonra kutunun içine
      zarf.position.copy(P); zarf.position.x += g * .95; zarf.position.z -= g * 1.3; zarf.position.y += Math.sin(t * 1.6) * .012 * (y ? 0 : 1) - u * .25; zarf.rotation.set(lerp(-.08, 0, u), lerp(.1, -.62, u), Math.sin(u * PI) * -.25); b *= lerp(1, .74, u) * (1 - clamp((g - .3) / .3, 0, 1)); // karanlığa girerken küçülür, kutunun içinden taşmaz
    }
    zarf.scale.setScalar(Math.max(.001, b));
  }
  function adimla(now) {
    raf = requestAnimationFrame(adimla); if (erken(now, son)) return; const gecen = son ? now - son : 16; son = now; t += Math.min(.04, gecen / 1000); kare++; kirli--;
    fps.push(gecen); if (fps.length > 90) { const m = [...fps].sort((a, c) => a - c)[45]; fps.length = 0; if (m > 25 && kalite > .7) { kalite -= .15; boyut(); } }
    bakis = lerp(bakis, akis ? .1 : Math.sin(t * .45) > .55 ? -.5 : -.02, .04); ordek.look(bakis, Math.sin(t * .8) * .03); if (t > kirp) { ordek.blink(); kirp = t + 2 + Math.random() * 3; }
    ciz(); renderer.shadowMap.needsUpdate = kare % 2 === 0 || kirli > 0; renderer.render(scene, camera);
  }
  const isle = () => { const calis = acik && gorunuyor && !document.hidden; if (calis && !raf) { son = 0; fps.length = 0; kirli = 3; raf = requestAnimationFrame(adimla); } else if (!calis && raf) { cancelAnimationFrame(raf); raf = 0; } };
  boyut(); ciz(); await hazirla(renderer, scene, camera); renderer.shadowMap.needsUpdate = true; renderer.render(scene, camera);
  new IntersectionObserver((es) => { gorunuyor = es.at(-1).isIntersecting; isle(); }).observe(kok); document.addEventListener('visibilitychange', isle); const izle = new ResizeObserver(boyut); izle.observe(canvas); izle.observe(yerD);
  return {
    gonder, selam, bak: () => { if (!akis) ordek.flap(1); },
    yaz(p, hemen) { if (akis && !hemen) akis.progress(1); gsap.killTweensOf(s, 'yaz'); if (hemen) s.yaz = p; else gsap.to(s, { yaz: p, duration: .6, ease: 'power2.out' }); },
    ac(on) { if (acik === on) return; acik = on; if (on) boyut(); else akis?.progress(1); isle(); },
    resim(ek = {}) { cancelAnimationFrame(raf); raf = 0; acik = false; Object.assign(s, ek); ciz(); renderer.shadowMap.needsUpdate = true; renderer.render(scene, camera); return canvas.toDataURL('image/png'); }, // sabit resimler bununla alındı
    durum: () => ({ yaz: +s.yaz.toFixed(2), bayrak: +s.bayrak.toFixed(2), nerede, akis: !!akis, acik, kalite, ucgen: renderer.info.render.triangles, cagri: renderer.info.render.calls }),
  };
}
