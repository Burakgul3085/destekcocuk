// Ana sayfadaki seri bölümü: kitaplar kâğıt denize düşer, dalgalarda sallanır; ördek kitaptan kitaba zıplar.
// Yerleşim sayfadaki listeden gelir: her kitap kendi <li>'sinin üstünde durur. Tıklama, klavye ve yana kaydırma tarayıcınındır.
import * as THREE from 'three';
import { cizici, erken, hazirla } from './cizim.js';
import gsap from 'gsap';
import { makeDuck } from './duck.js';
import { $, $$ } from './ortak.js';

const YUK = 10, FOV = 26, KAL = 0.15, lerp = THREE.MathUtils.lerp, clamp = THREE.MathUtils.clamp; // sahnenin yüksekliği 10 birim; kitabın eni 1, kalınlığı KAL
const rnd = (s) => () => { s = s * 16807 % 2147483647; return (s - 1) / 2147483646; };

export async function createYuzen(kok) {
  const canvas = $('canvas', kok), liste = $('.yuzenler', kok), ordekD = $('.yuzenordek', kok), ogeler = $$('li', liste), small = innerWidth < 760;
  const css = getComputedStyle(kok), ton = [0, 1, 2, 3, 4].map((i) => new THREE.Color(css.getPropertyValue(`--t${i}`).trim() || '#3DA5B8')), baslik = css.getPropertyValue('--baslik') || 'sans-serif';
  const renderer = cizici({ canvas, antialias: true, alpha: true, powerPreference: 'high-performance' }); renderer.shadowMap.enabled = true; renderer.shadowMap.type = THREE.PCFShadowMap;
  const scene = new THREE.Scene(), camera = new THREE.PerspectiveCamera(FOV, 1, 1, 60), uzak = YUK / 2 / Math.tan(FOV * Math.PI / 360);
  scene.add(new THREE.HemisphereLight('#ffffff', ton[1], 2.1)); const isik = new THREE.DirectionalLight('#fff3dc', 2.3); isik.position.set(-5, 9, 11); isik.castShadow = true; isik.shadow.mapSize.setScalar(small ? 1024 : 2048);
  Object.assign(isik.shadow.camera, { left: -14, right: 14, top: 9, bottom: -9, near: 1, far: 34 }); isik.shadow.bias = -0.0006; isik.shadow.normalBias = 0.03; isik.shadow.radius = 5; scene.add(isik);
  const mat = (o) => new THREE.MeshLambertMaterial(o), aniso = Math.min(8, renderer.capabilities.getMaxAnisotropy());
  const doku = (kaynak) => { const t = kaynak instanceof HTMLCanvasElement ? new THREE.CanvasTexture(kaynak) : new THREE.Texture(kaynak); t.needsUpdate = true; t.colorSpace = THREE.SRGBColorSpace; t.anisotropy = aniso; return t; };
  const ciz = (w, h, f) => { const c = document.createElement('canvas'); c.width = w; c.height = h; f(c.getContext('2d'), w, h); return doku(c); };
  const kagit = await new THREE.TextureLoader().loadAsync('/gorsel/kagit.webp').catch(() => null); if (kagit) { kagit.wrapS = kagit.wrapT = THREE.RepeatWrapping; kagit.repeat.setScalar(.22); kagit.colorSpace = THREE.SRGBColorSpace; }

  /* ---- kâğıt dalgalar: her katın kenarı kendini tekrar eder, kaydıkça ek yeri görünmez ---- */
  const deniz = new THREE.Group(); scene.add(deniz);
  const karis = (a, b, t) => a.clone().lerp(b, t), beyaz = new THREE.Color('#fff');
  const dalga = ([z, y, genlik, boy, renk, hiz], no) => {
    const s = new THREE.Shape(), en = 60, pts = []; s.moveTo(-en / 2, -14);
    for (let x = -en / 2; x <= en / 2 + .01; x += boy / 28) { const a = x / boy * Math.PI * 2; pts.push(new THREE.Vector2(x, genlik * (Math.sin(a) + .32 * Math.sin(2 * a + .9)))); } pts.forEach((q) => s.lineTo(q.x, q.y)); s.lineTo(pts.at(-1).x, -14);
    const m = new THREE.Mesh(new THREE.ExtrudeGeometry(s, { depth: .09, bevelEnabled: false }), [mat({ color: renk, map: kagit }), mat({ color: karis(renk, beyaz, .45) })]);
    m.castShadow = no > 0; m.receiveShadow = true; m.userData = { y, boy, hiz, faz: no * 1.7 }; m.position.z = z; deniz.add(m); return m;
  };
  const dalgalar = [
    [-3.6, 1.05, .2, 3.6, karis(ton[4], ton[3], .75), .16], [-2.5, .72, .19, 3, karis(ton[3], ton[2], .35), -.2], [-1.4, .4, .17, 2.7, karis(ton[3], ton[2], .85), .24],
    [.75, .06, .15, 2.4, karis(ton[2], ton[1], .3), -.28], [1.6, -.5, .15, 2.8, karis(ton[2], ton[1], .65), .24], [2.5, -1.15, .16, 3.2, ton[1], -.2], [3.4, -1.9, .17, 3.6, karis(ton[1], ton[0], .5), .16],
  ].map(dalga);

  /* ---- bulutlar: yazının arkasına girmez, kenarlarda süzülür ---- */
  const bulutlar = (await Promise.all([['bulut1', -.41, .31, 2.5], ['bulut2', .42, .36, 2.9], ['bulut3', -.3, .1, 1.5], ['bulut1', .3, .08, 1.7]].slice(0, small ? 2 : 4).map(async ([ad, x, y, w], i) => {
    const t = await new THREE.TextureLoader().loadAsync(`/gorsel/sahne/${ad}.webp`).catch(() => null); if (!t) return null; t.colorSpace = THREE.SRGBColorSpace;
    const m = new THREE.Mesh(new THREE.PlaneGeometry(1, t.image.height / t.image.width), new THREE.MeshBasicMaterial({ map: t, transparent: true, color: karis(ton[1], beyaz, .25), depthWrite: false })); m.scale.setScalar(w * (small ? .55 : 1)); m.position.z = -5 - i * .2; m.renderOrder = -5; m.userData = { x, y, i, alt: i % 2 ? .1 : -.01 }; scene.add(m); return m;
  }))).filter(Boolean);

  /* ---- kitaplar ---- */
  const kenar = ciz(8, 64, (x) => { for (let i = 0; i < 64; i++) { x.fillStyle = i % 4 < 2 ? '#fdfbf5' : '#d9d3c4'; x.fillRect(0, i, 8, 1); } }), kenarYan = kenar.clone(); kenarYan.center.set(.5, .5); kenarYan.rotation = Math.PI / 2; kenarYan.needsUpdate = true;
  const icSayfa = (a, b) => ciz(384, 512, (x, w, h) => { // kapak aralanınca görünen ilk sayfa: ışınlar ve yıldız
    x.fillStyle = '#FFF9EA'; x.fillRect(0, 0, w, h); x.translate(w / 2, h / 2); x.fillStyle = a; x.globalAlpha = .35; for (let i = 0; i < 12; i++) { x.beginPath(); x.moveTo(0, 0); x.arc(0, 0, h, i * Math.PI / 6, i * Math.PI / 6 + .26); x.fill(); }
    x.globalAlpha = 1; x.fillStyle = b; x.beginPath(); for (let i = 0; i < 10; i++) { const r = i % 2 ? 58 : 128, q = i * Math.PI / 5 - Math.PI / 2; x.lineTo(Math.cos(q) * r, Math.sin(q) * r); } x.fill(); });
  const kapakDokusu = async (li) => {
    const asil = $('img', li); if (asil) { const im = new Image(); im.src = asil.currentSrc || asil.src; try { await im.decode(); return [doku(im), im.naturalHeight / im.naturalWidth]; } catch { /* yüklenemeyen kapak yazıyla çizilir */ } }
    return [ciz(480, 640, (x, w, h) => { x.fillStyle = li.dataset.ton || '#2A8BA6'; x.fillRect(0, 0, w, h); x.fillStyle = '#fff'; x.textAlign = 'center'; x.font = `800 58px ${baslik}`; const s = ['']; for (const k of li.dataset.ad.split(' ')) { if (x.measureText(`${s.at(-1)} ${k}`).width > w * .8 && s.at(-1)) s.push(k); else s[s.length - 1] = `${s.at(-1)} ${k}`.trim(); } s.slice(0, 7).forEach((q, i, l) => x.fillText(q, w / 2, h * .46 + (i - (l.length - 1) / 2) * 66 + 20, w * .88)); }), 4 / 3];
  };
  const rast = rnd(41), kitaplar = await Promise.all(ogeler.map(async (li, i) => {
    const [kapak, r] = await kapakDokusu(li), renk = new THREE.Color(li.dataset.ton || ton[3]), g = new THREE.Group(), yaz = (m) => { m.castShadow = m.receiveShadow = true; return m; }, kutu = (w, h, d, ms, x, y, z) => { const m = yaz(new THREE.Mesh(new THREE.BoxGeometry(w, h, d), ms)); m.position.set(x, y, z); return m; };
    const tahta = mat({ color: renk }), kk = mat({ map: kenarYan }), ky = mat({ map: kenar });
    g.add(kutu(1, r, .02, tahta, 0, r / 2, -KAL / 2), kutu(.022, r, KAL, tahta, -.489, r / 2, 0), kutu(.95, r - .05, KAL - .025, [kk, kk, ky, ky, mat({ map: icSayfa(`#${renk.getHexString()}`, '#FFB900') }), ky], 0, r / 2, 0));
    const mente = new THREE.Group(); mente.position.set(-.5, 0, KAL / 2); mente.add(kutu(1, r, .02, [tahta, tahta, tahta, tahta, mat({ map: kapak }), mat({ color: karis(renk, beyaz, .72) })], .5, r / 2, 0)); g.add(mente);
    const no = yaz(new THREE.Mesh(new THREE.CylinderGeometry(.13, .13, .035, 40), [mat({ color: '#D99700' }), mat({ map: ciz(128, 128, (x) => { x.fillStyle = '#FFB900'; x.fillRect(0, 0, 128, 128); x.fillStyle = '#141C2B'; x.font = `800 ${li.dataset.no.length > 1 ? 62 : 82}px ${baslik}`; x.textAlign = 'center'; x.textBaseline = 'middle'; x.fillText(li.dataset.no, 64, 70); }) }), mat({ color: '#D99700' })])); no.rotation.set(Math.PI / 2, Math.PI / 2, 0); no.position.set(.07, r - .06, .035); mente.add(no);
    const sal = new THREE.Group(); sal.add(g); sal.visible = false; scene.add(sal); // sal: sudaki yeri ve eğimi
    return { li, i, r, sal, g, mente, renk, yon: [.3, .16, .24, .34, .2][i % 5], egim: [-.055, .04, -.025, .06, -.045][i % 5], faz: rast() * 6, y: 0, v: 0, a: 0, av: 0, ac: 0, one: 0, dus: 0, indi: false, x: 0, w: 1 };
  }));

  /* ---- ördek ---- */
  await new Promise((r) => (window.requestIdleCallback || setTimeout)(r, { timeout: 400 }));
  const duck = makeDuck({ detail: .72 }), ord = new THREE.Group(); ord.add(duck.root); ord.visible = false; scene.add(ord);
  const od = { no: -1, onceki: -1, t: 1, donus: -.6, takla: 0, sonra: 0 };

  /* ---- saçılan yıldızlar ve su damlaları ---- */
  const yildizBicim = (() => { const s = new THREE.Shape(); for (let i = 0; i < 10; i++) { const r = i % 2 ? .45 : 1, a = i * Math.PI / 5 + Math.PI / 2; s[i ? 'lineTo' : 'moveTo'](Math.cos(a) * r, Math.sin(a) * r); } return new THREE.ExtrudeGeometry(s, { depth: .18, bevelEnabled: false }); })();
  const havuz = (geo, n) => { const m = new THREE.InstancedMesh(geo, mat({ color: '#fff' }), n); m.frustumCulled = false; m.castShadow = true; m.userData = { p: Array.from({ length: n }, () => ({ o: 0 })), sira: 0 }; for (let i = 0; i < n; i++) m.setColorAt(i, beyaz); scene.add(m); return m; };
  const yildiz = havuz(yildizBicim, 70), damla = havuz(new THREE.CylinderGeometry(1, 1, .3, 14).rotateX(Math.PI / 2), 90), YR = ['#FFB900', '#FFD75E', '#FF8A5C', '#FFFFFF', '#7FD1C7'].map((c) => new THREE.Color(c)), SR = [ton[0], ton[1], beyaz];
  const sac = (h, adet, f, renkler) => { const u = h.userData; for (let k = 0; k < adet; k++) { const i = u.sira++ % u.p.length; u.p[i] = { o: 1, d: Math.random() * 6, dv: (Math.random() - .5) * 9, ...f(k / adet) }; h.setColorAt(i, renkler[k % renkler.length]); } h.instanceColor.needsUpdate = true; };
  const sicrat = (b, guc = 1) => sac(damla, Math.round(16 * guc), (q) => ({ x: b.x + (q - .5) * b.w * 1.1, y: su + .1, z: .95, vx: (q - .5) * 5 * guc, vy: (2.6 + Math.random() * 2.8) * guc, vz: Math.random(), s: .05 + Math.random() * .07, sur: 1.1 }), SR);
  const yildizSac = (b) => sac(yildiz, 16, () => ({ x: b.x + (Math.random() - .3) * b.w * .5, y: b.sal.position.y + b.r * b.w * (.45 + Math.random() * .3), z: 2.3, vx: (Math.random() - .4) * 4.4, vy: 2.4 + Math.random() * 3.6, vz: Math.random() * 1.4, s: .08 + Math.random() * .09, sur: 1.7 }), YR);
  const gec = new THREE.Object3D(), oynat = (h, dt) => { h.userData.p.forEach((p, i) => { if (p.o > 0) { p.o = Math.max(0, p.o - dt / p.sur); p.vy -= 8.5 * dt; p.x += p.vx * dt; p.y += p.vy * dt; p.z += p.vz * dt; p.d += p.dv * dt; gec.position.set(p.x, p.y, p.z); gec.rotation.set(p.d * .4, p.d * .6, p.d); } gec.scale.setScalar(p.o > 0 ? Math.max(.0001, p.s * Math.min(1, p.o * 4)) : .0001); gec.updateMatrix(); h.setMatrixAt(i, gec.matrix); }); h.instanceMatrix.needsUpdate = true; };

  /* ---- yerleşim: sayfadaki kutulardan ---- */
  let su = -2, ppu = 100, yarim = 10, W = 1, H = 1, kalite = 1, kayar = false, acik = -1;
  function boyut() {
    const r = kok.getBoundingClientRect(); if (!r.width) return; W = r.width; H = r.height; ppu = H / YUK; yarim = W / ppu / 2; kayar = liste.scrollWidth > liste.clientWidth + 4;
    renderer.setPixelRatio(Math.min(devicePixelRatio || 1, small ? 1.6 : 1.5) * kalite); renderer.setSize(W, H, false); camera.aspect = W / H; camera.updateProjectionMatrix();
    const l = liste.getBoundingClientRect(); let alt = 0; for (const b of kitaplar) { const k = $('.yuzenkapak', b.li), q = k.getBoundingClientRect(); b.px = q.left - l.left + liste.scrollLeft + q.width / 2 + (l.left - r.left); b.w = q.width / ppu; alt = Math.max(alt, q.bottom - r.top); } su = (H / 2 - alt) / ppu + .12 * kitaplar[0].w * kitaplar[0].r; deniz.position.y = su;
    bulutlar.forEach((m) => { const u = m.userData; u.dx = u.x * W / ppu; u.dy = W < 1200 ? u.alt : u.y; /* dar ekranda yazı kenarlara dayanır, bulutlar aşağı iner */ });
  }

  /* ---- olaylar ---- */
  const ac = (i) => { if (i === acik || (i >= 0 && !kitaplar[i].indi)) return; acik = i; kitaplar.forEach((b) => { b.li.classList.toggle('acik', b.i === i); gsap.to(b, { ac: b.i === i ? 1 : 0, one: b.i === i ? 1 : 0, duration: b.i === i ? .7 : .45, ease: b.i === i ? 'back.out(1.5)' : 'power2.out', overwrite: 'auto' }); }); if (i >= 0) { gsap.delayedCall(.22, () => acik === i && yildizSac(kitaplar[i])); zipla(i); } };
  function zipla(i) { if (i === od.no || od.no < 0 || od.t < 1 || !kitaplar[i].indi) { od.sonraki = i !== od.no ? i : undefined; return; } od.sonraki = undefined; od.onceki = od.no; od.no = i; od.t = 0; od.donus = kitaplar[i].x >= kitaplar[od.onceki].x ? -.6 : -2.55; kitaplar[od.onceki].v -= 1.6; duck.flap(3); gsap.to(od, { t: 1, duration: .72, ease: 'sine.inOut', onComplete: () => { const b = kitaplar[i]; b.v -= 3.4; b.av += (i % 2 ? 1 : -1) * .5; sicrat(b, .55); gsap.timeline().to(duck.rig.scale, { y: .78, x: 1.12, z: 1.12, duration: .09 }).to(duck.rig.scale, { y: 1, x: 1, z: 1, duration: .6, ease: 'elastic.out(1,.45)' }); if (od.sonraki !== undefined) zipla(od.sonraki); } }); }
  kitaplar.forEach((b) => { const a = $('a', b.li); a.addEventListener('pointerenter', (e) => { if (e.pointerType === 'mouse') ac(b.i); }); a.addEventListener('pointerleave', (e) => { if (e.pointerType === 'mouse') ac(-1); }); a.addEventListener('focus', () => a.matches(':focus-visible') && ac(b.i)); a.addEventListener('blur', () => ac(-1)); });
  ordekD.addEventListener('click', () => { if (od.t < 1 || gsap.isTweening(od)) return; duck.quack(); duck.flap(4); gsap.timeline().to(duck.rig.position, { y: 1.9, duration: .34, ease: 'power2.out' }).to(duck.rig.position, { y: 0, duration: .32, ease: 'power2.in' }).add(() => { const b = kitaplar[od.no]; if (b) { b.v -= 3; sicrat(b, .6); } }); gsap.fromTo(od, { takla: 0 }, { takla: Math.PI * 2, duration: .66, ease: 'sine.inOut', onComplete: () => { od.takla = 0; } }); });
  const ortadaki = () => { let en = -1, uz = 1e9; for (const b of kitaplar) { const m = Math.abs(b.x); if (m < uz) { uz = m; en = b.i; } } return en; };
  let dur; liste.addEventListener('scroll', () => { clearTimeout(dur); dur = setTimeout(() => kayar && basladi && ac(ortadaki()), 160); }, { passive: true });
  const bak = { x: 0, y: 0, hx: 0, hy: 0 }; kok.parentElement.addEventListener('pointermove', (e) => { if (e.pointerType !== 'mouse') return; const r = kok.getBoundingClientRect(); bak.hx = (e.clientX - r.left) / r.width * 2 - 1; bak.hy = (e.clientY - r.top) / r.height * 2 - 1; });

  /* ---- giriş: kitaplar sırayla düşer, en son ördek gelir ---- */
  let basladi = false;
  function basla() {
    if (basladi) return; basladi = true; const gorunur = kitaplar.filter((b) => Math.abs(b.x) < yarim + b.w);
    for (const b of kitaplar) { const q = gorunur.indexOf(b), in_ = () => { b.indi = true; b.li.classList.add('geldi'); }; b.sal.visible = true; if (q < 0) { in_(); continue; } b.dus = 1; gsap.to(b, { dus: 0, duration: .62, delay: .1 + q * .24, ease: 'power2.in', onComplete: () => { in_(); b.v = -5.2; b.av = (q % 2 ? 1 : -1) * 1.5; sicrat(b, 1.5); } }); }
    gsap.delayedCall(.75 + gorunur.length * .24, () => { od.no = kayar ? ortadaki() : 0; od.t = 1; ord.visible = true; od.yuk = 1; ordekD.hidden = false; gsap.to(od, { yuk: 0, duration: .6, ease: 'power2.in', onComplete: () => { const b = kitaplar[od.no]; b.v -= 4; sicrat(b, .9); od.sonra = 3; if (kayar) ac(ortadaki()); } }); });
  }

  /* ---- döngü ---- */
  const v = new THREE.Vector3(), v2 = new THREE.Vector3(); let raf = 0, son = 0, t = 0, kare = 0, fps = [], kirp = 2, yon = 1, etkin = false, gorunuyor = false;
  const tepe = (b, o) => b.sal.localToWorld(o.set(0, b.r, -.01)); // kitabın üst kenarının ortası
  function adim(now) {
    raf = requestAnimationFrame(adim); if (erken(now, son)) return; const gecen = son ? now - son : 16; son = now; const dt = Math.min(.04, gecen / 1000); t += dt; kare++;
    if (basladi) { fps.push(gecen); if (fps.length > 90) { const m = [...fps].sort((a, b) => a - b)[45]; fps.length = 0; if (m > 25 && kalite > .75) { kalite -= .15; boyut(); } } }
    bak.x += (bak.hx - bak.x) * .05; bak.y += (bak.hy - bak.y) * .05; camera.position.set(bak.x * .7, .5 - bak.y * .35, uzak); camera.lookAt(0, 0, 0);
    for (const m of dalgalar) { const u = m.userData; m.position.x = ((t * u.hiz - liste.scrollLeft / ppu * (.2 + (m.position.z + 4) * .06)) % u.boy); m.position.y = u.y + Math.sin(t * .9 + u.faz) * .07; }
    for (const m of bulutlar) { const u = m.userData, k = (uzak - m.position.z) / uzak; m.position.x = (u.dx + Math.sin(t * .12 + u.i * 2) * .5) * k; m.position.y = u.dy * YUK * k + Math.sin(t * .3 + u.i) * .08; }
    for (const b of kitaplar) {
      b.x = (b.px - liste.scrollLeft - W / 2) / ppu; b.v += (-b.y * 34 - b.v * 3.2) * dt; b.y += b.v * dt; b.av += (-b.a * 26 - b.av * 2.4) * dt; b.a += b.av * dt; const o = b.one, s = b.sal;
      s.position.set(b.x * (1 - o * 1.7 / uzak), su - .12 * b.w * b.r + Math.sin(t * 1.15 + b.faz) * .06 * (1 - o * .6) + clamp(b.y, -.7, .5) + o * .34 + b.dus * (YUK + 2), o * 1.7); s.scale.setScalar(b.w * (1 - o * .03));
      s.rotation.set(-.03 + Math.sin(t * .8 + b.faz) * .02, lerp(b.yon, .12, o) + bak.x * .08, (b.egim + Math.sin(t * .95 + b.faz * 2) * .028) * (1 - o * .8) + b.a * .14 + b.dus * b.egim * 5); b.mente.rotation.y = -(b.ac * .98 + (o > 0 ? Math.sin(t * 2.2) * .03 * o : 0)); s.updateMatrixWorld();
    }
    if (ord.visible) {
      const b = kitaplar[od.no], os = b.w * .235; tepe(b, v); if (od.t < 1) { tepe(kitaplar[od.onceki], v2); const k = od.t; v.lerpVectors(v2, v, k); v.y += Math.sin(k * Math.PI) * (.42 * b.w); v.z += Math.sin(k * Math.PI) * .5; }
      ord.position.set(v.x, v.y - .02 + (od.yuk || 0) * (YUK * .8), v.z); ord.scale.setScalar(os); const fark = od.donus - ord.rotation.y; ord.rotation.y += fark * Math.min(1, dt * 9); duck.root.rotation.z = Math.sin(t * 1.4) * .04; duck.rig.rotation.z = od.takla; duck.rig.position.x = 0; if (t > kirp) { duck.blink(); kirp = t + 2 + Math.random() * 3; } duck.look(Math.sin(t * .6) * .25, 0);
      if (!od.yuk && od.t >= 1 && acik < 0 && !kayar && (od.sonra -= dt) < 0 && kitaplar.length > 1) { if (od.no + yon < 0 || od.no + yon >= kitaplar.length) yon = -yon; od.sonra = 2.6 + Math.random() * 1.4; zipla(od.no + yon); }
      v.y += os * 1.05; v.project(camera); ordekD.style.transform = `translate(${((v.x + 1) / 2 * W).toFixed(1)}px,${((1 - v.y) / 2 * H).toFixed(1)}px) translate(-50%,-50%)`;
    }
    oynat(yildiz, dt); oynat(damla, dt); renderer.shadowMap.needsUpdate = kare % 2 === 0; renderer.render(scene, camera);
  }
  renderer.shadowMap.autoUpdate = false; await hazirla(renderer, scene, camera);
  const isle = () => { const calis = etkin && gorunuyor && !document.hidden; if (calis && !raf) { son = 0; fps.length = 0; raf = requestAnimationFrame(adim); } else if (!calis && raf) { cancelAnimationFrame(raf); raf = 0; } };
  new IntersectionObserver((es) => { gorunuyor = es.at(-1).isIntersecting; isle(); }).observe(kok); document.addEventListener('visibilitychange', isle);
  new IntersectionObserver((e, io) => { if (e.some((q) => q.isIntersecting) && etkin) { io.disconnect(); basla(); } }, { threshold: .35 }).observe(liste);
  kok.classList.add('uc'); boyut(); new ResizeObserver(boyut).observe(kok); document.fonts.ready.then(boyut);
  return {
    ac: (on) => { etkin = on; kok.classList.toggle('uc', on); if (on) { boyut(); if (!basladi) { const r = liste.getBoundingClientRect(); if (r.top < innerHeight * .75 && r.bottom > innerHeight * .2) basla(); } } isle(); },
    durum: () => ({ basladi, acik, ordek: od.no, kitap: kitaplar.length, ucgen: renderer.info.render.triangles, cagri: renderer.info.render.calls, kalite }),
  };
}
