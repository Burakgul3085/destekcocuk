// Toplu alım sayfasındaki depo: raftan seçilen kitaplar koliye girip 3D kamyona dizilir, istek ulaşınca kamyon yola çıkar.
// Tek sahne, iki görüntü: sayfanın girişi ile formun yanı aynı kamyonu gösterir. Seçim ve liste toplu.js'in işidir; sahne yalnız çizer.
import * as THREE from 'three';
import { cizici, erken, hazirla } from './cizim.js';
import gsap from 'gsap';
import { aletler, KASA, korna, makeArac, RENK, TEKER } from './arac.js';

const FOV = 24, EN = 9.4, EGIM = .13, YER = 1, lerp = THREE.MathUtils.lerp, clamp = THREE.MathUtils.clamp, PI = Math.PI, KX = .95;

// gorusler: [{ kanvas, yer }]; yer: resmin durduğu kutu, 1 birimin kaç piksel olduğunu o belirler
export async function createDepo(gorusler, { tabela }) {
  const small = innerWidth < 760, baslik = getComputedStyle(document.documentElement).getPropertyValue('--baslik') || 'sans-serif';
  const gl = document.createElement('canvas'), renderer = cizici({ canvas: gl, antialias: true, alpha: true, powerPreference: 'high-performance' }); renderer.setPixelRatio(1); renderer.setScissorTest(true); renderer.shadowMap.enabled = true; renderer.shadowMap.type = THREE.PCFShadowMap; renderer.shadowMap.autoUpdate = false;
  const scene = new THREE.Scene(), camera = new THREE.PerspectiveCamera(FOV, 1, 1, 90); scene.add(new THREE.HemisphereLight('#ffffff', '#ffd9c4', 2.2));
  const isik = new THREE.DirectionalLight('#fff3dc', 2.1); isik.position.set(-6, 11, 12); isik.castShadow = true; isik.shadow.mapSize.setScalar(small ? 1024 : 2048); Object.assign(isik.shadow.camera, { left: -9, right: 9, top: 9, bottom: -5, near: 1, far: 40 }); isik.shadow.bias = -.0007; isik.shadow.normalBias = .025; isik.shadow.radius = 5; scene.add(isik);
  const alet = await aletler(renderer, ['ordek']), { mat, karis, ciz, blok, silindir, kalin, yaz, resim, kagit, resimD: [ordekR] } = alet, dunya = new THREE.Group(); dunya.rotation.x = EGIM; scene.add(dunya);
  const zemin = new THREE.Mesh(new THREE.PlaneGeometry(60, 9), new THREE.ShadowMaterial({ color: '#4B1A15', opacity: .3 })); zemin.rotation.x = -PI / 2; zemin.position.z = 1.2; zemin.receiveShadow = true; dunya.add(zemin);

  /* ---- depo: duvar, çatı, tabela, kapı ve içindeki raflar ---- */
  const depo = new THREE.Group(), DW = 7.5, DH = 4.05, DZ = -1.75; depo.position.set(-.85, 0, DZ); dunya.add(depo);
  const duvar = ciz(900, 486, (x, w, h) => { x.fillStyle = '#3DA5B8'; x.fillRect(0, 0, w, h); for (let i = 0; i < 25; i++) { x.fillStyle = i % 2 ? '#ffffff14' : '#0c17330f'; x.fillRect(i * 36, 0, 36, h); x.fillStyle = '#0c173322'; x.fillRect(i * 36, 0, 2, h); } x.fillStyle = '#2C8397'; x.fillRect(0, h - 40, w, 40); });
  const yan = mat({ color: '#2F8FA2', map: kagit }), lacivert = mat({ color: '#22336B', map: kagit }), beyaz = mat({ color: '#ffffff' }), sari = mat({ color: '#FFB900', map: kagit }), karton = mat({ color: '#D9A566', map: kagit }), bant = mat({ color: '#F1D6A4' });
  depo.add(blok(DW, DH, 2.6, [yan, yan, yan, yan, mat({ map: duvar }), yan], 0, DH / 2, -1.3), blok(.16, DH, .1, beyaz, -DW / 2 + .06, DH / 2, .04), blok(.16, DH, .1, beyaz, DW / 2 - .06, DH / 2, .04));
  const ucgen = (g, h) => { const s = new THREE.Shape(); s.moveTo(-g / 2, 0); s.lineTo(g / 2, 0); s.lineTo(0, h); s.closePath(); return s; };
  const alin = kalin(ucgen(DW - .1, 1.75), 2.4, mat({ color: '#56B6C6', map: kagit }), .02); alin.position.set(0, DH, -2.42); depo.add(alin);
  const catiE = Math.atan2(1.75, DW / 2), catiB = Math.hypot(1.75, DW / 2) + .5; for (const y of [-1, 1]) { const c = blok(catiB, .2, 3.1, lacivert); c.position.set(y * (DW / 4 + .16), DH + .98, -1.2); c.rotation.z = -y * catiE; depo.add(c); }
  const levha = new THREE.Shape(), lw = 1.8, lh = .36; levha.moveTo(-lw + .2, -lh); levha.lineTo(lw - .2, -lh); levha.quadraticCurveTo(lw, -lh, lw, -lh + .2); levha.lineTo(lw, lh - .2); levha.quadraticCurveTo(lw, lh, lw - .2, lh); levha.lineTo(-lw + .2, lh); levha.quadraticCurveTo(-lw, lh, -lw, lh - .2); levha.lineTo(-lw, -lh + .2); levha.quadraticCurveTo(-lw, -lh, -lw + .2, -lh);
  const levhaM = kalin(levha, .08, sari, .03); levhaM.position.set(0, DH + .42, .06); depo.add(levhaM);
  const yazi = new THREE.Mesh(new THREE.PlaneGeometry(3.4, .62), mat({ transparent: true, map: ciz(1020, 186, (x, w, h) => { x.fillStyle = '#17203A'; x.textAlign = 'center'; x.textBaseline = 'middle'; x.font = `800 122px ${baslik}`; x.fillText(tabela, w / 2, h / 2 + 8, w - 40); }) })); yazi.position.set(0, DH + .42, .19); depo.add(yazi);
  const kasnak = silindir(.36, .08, beyaz, 40); kasnak.position.set(0, DH + 1.18, .06); depo.add(kasnak, resim(ordekR, .52, 0, DH + 1.18, .12));
  // Kapı aralığı: içerisi kitap dolu, ışığı yanar; üstünde toplanmış kepenk ve tente
  const ici = ciz(400, 560, (x, w, h) => {
    const g = x.createLinearGradient(0, 0, 0, h); g.addColorStop(0, '#7A4A2C'); g.addColorStop(1, '#5B3420'); x.fillStyle = g; x.fillRect(0, 0, w, h); let q = 7; const r = () => (q = (q * 16807) % 2147483647) / 2147483647;
    for (let k = 0; k < 4; k++) { const y = 150 + k * 128; for (let a = 14; a < w - 34;) { const e = 16 + r() * 18, b = 70 + r() * 34; x.fillStyle = RENK[Math.floor(r() * 6)]; x.beginPath(); x.roundRect(a, y - b, e, b, 3); x.fill(); x.fillStyle = '#ffffff66'; x.fillRect(a + 4, y - b + 12, e - 8, 5); a += e + (r() > .86 ? 22 : 3); } x.fillStyle = '#C98A4E'; x.fillRect(0, y, w, 14); x.fillStyle = '#0003'; x.fillRect(0, y + 14, w, 8); }
  });
  const KAP = -2.62; const icM = new THREE.Mesh(new THREE.PlaneGeometry(1.86, 2.6), mat({ map: ici, emissive: '#FFD08A', emissiveMap: ici, emissiveIntensity: .35 })); icM.position.set(KAP, 1.32, .03); depo.add(icM);
  depo.add(blok(.14, 2.74, .22, beyaz, KAP - 1, 1.37, .1), blok(.14, 2.74, .22, beyaz, KAP + 1, 1.37, .1), blok(2.14, .16, .24, beyaz, KAP, 2.76, .1)); for (let i = 0; i < 3; i++) depo.add(blok(1.86, .12, .08, mat({ color: i % 2 ? '#E8EEF2' : '#CBD6DD' }), KAP, 2.6 - i * .13, .08));
  for (let i = 0; i < 6; i++) { const t = blok(.4, .05, .72, mat({ color: i % 2 ? '#ffffff' : '#EE6350' }), KAP - 1 + i * .4, 3.02, .42); t.rotation.x = .5; depo.add(t); }
  for (const x of [KAP + 1.55, 3.3]) { const l = new THREE.Mesh(new THREE.SphereGeometry(.11, 18, 12), mat({ color: '#FFE9A8', emissive: '#FFC94A', emissiveIntensity: .7 })); l.position.set(x, 3.42, .22); depo.add(blok(.05, .05, .3, lacivert, x, 3.56, .1), l); }
  // Kapının önünde bekleyen koliler ve saksı
  const koli = (w, x, y, z, a = 0) => { const g = new THREE.Group(); g.add(blok(w, w * .74, w * .8, karton, 0, w * .37, 0), blok(w * .18, w * .75, w * .81, bant, 0, w * .372, 0)); g.position.set(x, y, z); g.rotation.y = a; dunya.add(g); return g; };
  koli(.74, -4.12, 0, -.72, .22); koli(.62, -3.42, 0, -.86, -.12); koli(.54, -3.86, .55, -.78, -.2);
  const saksi = yaz(new THREE.Mesh(new THREE.CylinderGeometry(.24, .17, .36, 24), mat({ color: '#EE6350' }))); saksi.position.set(3.05 + KX * .2, .18, DZ + .45); dunya.add(saksi); const yaprak = mat({ color: '#4F9A5B', map: kagit }); [[0, .62, .3], [-.17, .5, .22], [.18, .52, .23]].forEach(([x, y, r]) => { const m = yaz(new THREE.Mesh(new THREE.SphereGeometry(r, 20, 16), yaprak)); m.position.set(saksi.position.x + x, y, saksi.position.z); dunya.add(m); });
  await new Promise((r) => setTimeout(r));

  /* ---- kamyon ve kolileri ---- */
  const { kamyon, govde, kasa, raflar, kapak, kapakM, tekerler, farM, huzmeM, ordek } = await makeArac(alet, ordekR), { w: kw, h: kh } = KASA; dunya.add(kamyon); raflar.forEach((r) => { r.visible = false; });
  const duman = Array.from({ length: 7 }, () => { const m = new THREE.Mesh(new THREE.SphereGeometry(.2, 14, 10), new THREE.MeshBasicMaterial({ color: '#FFF6EE', transparent: true, opacity: 0, depthWrite: false })); m.visible = false; dunya.add(m); return { m, o: 0 }; }); let dumanSira = 0, dumanAn = 0;
  const kutuG = new THREE.BoxGeometry(1, .78, 1), koliler = new Map();
  const koliDokusu = (b) => { const { c } = b, x = c.getContext('2d'), w = c.width, h = c.height; x.fillStyle = '#D9A566'; x.fillRect(0, 0, w, h); x.fillStyle = '#F1D6A4'; x.fillRect(0, 0, w, 26); x.strokeStyle = '#A9743B'; x.lineWidth = 8; x.strokeRect(4, 4, w - 8, h - 8);
    const e = 144, y = 192, a = 26, u = 48; x.fillStyle = b.ton; x.fillRect(a, u, e, y); if (b.im) { const o = Math.max(e / b.im.naturalWidth, y / b.im.naturalHeight), p = b.im.naturalWidth * o, q = b.im.naturalHeight * o; x.save(); x.beginPath(); x.rect(a, u, e, y); x.clip(); x.drawImage(b.im, a + (e - p) / 2, u + (y - q) / 2, p, q); x.restore(); } x.strokeStyle = '#fff'; x.lineWidth = 6; x.strokeRect(a, u, e, y);
    x.fillStyle = '#4A2A12'; x.textAlign = 'center'; x.textBaseline = 'middle'; x.font = `800 ${b.adet > 999 ? 56 : 76}px ${baslik}`; x.fillText(b.adet ? `×${b.adet}` : '', a + e + (w - a - e) / 2, u + y / 2 + 4, w - a - e - 26); b.t.needsUpdate = true; };
  // Koliler kasaya sığan en büyük boyda, alttan yukarı dizilir
  function diz() {
    const l = [...koliler.values()].filter((b) => b.ic), n = l.length, eni = kw - .4, boyu = kh - .3; let s = 0, r = 1; for (let i = 1; i <= 6; i++) { const e = Math.min(eni / Math.ceil(n / i), boyu / i / .78, 1.28); if (e > s + .001) { s = e; r = i; } } const sut = Math.ceil(n / r);
    l.forEach((b, i) => { const k = Math.floor(i / sut), bu = Math.min(sut, n - k * sut), v = { x: (i % sut - (bu - 1) / 2) * s, y: .11 + (k + .5) * s * .78, s: s * .96 }; gsap.killTweensOf(b, 'x,y,s'); if (b.yeni || !raf) { Object.assign(b, v); b.yeni = false; } else gsap.to(b, { ...v, duration: .45, ease: 'back.out(1.5)' }); });
  }
  const yay = { y: 0, v: 0 }, sek = (g = 1) => { yay.v -= 1.5 * g; };
  // yukle(numara, { ad, ton, resim, adet }): adet 0 ise koli iner
  function yukle(id, k) {
    let b = koliler.get(id); if (!b) { if (!k.adet) return; const c = document.createElement('canvas'); c.width = 330; c.height = 257; const t = new THREE.CanvasTexture(c); t.colorSpace = THREE.SRGBColorSpace; t.anisotropy = 4; const on = mat({ map: t, emissive: '#ffffff', emissiveMap: t, emissiveIntensity: .16 }), m = yaz(new THREE.Mesh(kutuG, [karton, karton, karton, karton, on, karton])); m.visible = false; kasa.add(m); b = { m, on, c, t, ton: k.ton, u: 0, x: 0, y: 0, s: .5, ic: false, f: koliler.size }; koliler.set(id, b); if (k.resim) { const im = new Image(); im.src = k.resim; im.decode().then(() => { b.im = im; koliDokusu(b); boya(); }).catch(() => {}); } }
    const giriyor = k.adet > 0; if (giriyor && b.adet !== k.adet) { b.adet = k.adet; koliDokusu(b); if (b.ic) sek(.3); } boya(); if (b.ic === giriyor) return; b.ic = giriyor; b.yeni = giriyor && b.u < .02; diz(); gsap.killTweensOf(b, 'u'); if (!raf || akis) { b.u = giriyor ? 1 : 0; return; }
    gsap.to(b, { u: giriyor ? 1 : 0, duration: giriyor ? .6 : .3, delay: giriyor ? k.bekle || 0 : 0, ease: giriyor ? 'bounce.out' : 'power2.in', onComplete: () => { if (giriyor) { sek(.8); ordek.quack(); } } });
  }

  /* ---- görüntüler ---- */
  const G = gorusler.map((g) => ({ ...g, x: g.kanvas.getContext('2d'), acik: false, w: 0, h: 0 })); let kalite = 1, sag = 8, sol = -8;
  function boyut() {
    const dpr = Math.min(devicePixelRatio || 1, 1.5) * kalite; let W = 1, H = 1; sag = 5; sol = -5;
    for (const g of G) { const c = g.kanvas.getBoundingClientRect(), y = g.yer.getBoundingClientRect(); g.w = 0; if (!c.width || !y.width) continue; const birim = y.width / EN; g.uzak = c.height / birim / 2 / Math.tan(FOV * PI / 360); g.oran = c.width / c.height; g.dx = (y.left + y.width / 2 - c.left - c.width / 2) / birim; g.dy = (c.top + c.height / 2 - y.bottom) / birim + YER; g.w = Math.round(c.width * dpr); g.h = Math.round(c.height * dpr); if (g.kanvas.width !== g.w || g.kanvas.height !== g.h) { g.kanvas.width = g.w; g.kanvas.height = g.h; } W = Math.max(W, g.w); H = Math.max(H, g.h); if (g.acik) { sag = Math.max(sag, g.oran * c.height / birim / 2 - g.dx); sol = Math.min(sol, -g.oran * c.height / birim / 2 - g.dx); } }
    renderer.setSize(W, H, false); boya();
  }
  function cek(g) {
    if (!g.w) return; camera.aspect = g.oran; camera.far = g.uzak + 40; camera.position.set(0, 0, g.uzak); camera.updateProjectionMatrix(); dunya.position.set(g.dx, g.dy, 0); renderer.setViewport(0, 0, g.w, g.h); renderer.setScissor(0, 0, g.w, g.h); renderer.render(scene, camera); g.x.clearRect(0, 0, g.w, g.h); g.x.drawImage(gl, 0, gl.height - g.h, g.w, g.h, 0, 0, g.w, g.h);
  }

  /* ---- hareketler ---- */
  const s = { tx: 0, kapak: 1, far: 0, hiz: 0 }; let akis = null, acik = false, kirli = 3, yok = false; const boya = () => { kirli = 3; };
  function gonder() {
    akis?.kill(); akis = null; gsap.killTweensOf(s); boyut(); yok = false; korna(); ordek.flap(3); for (const b of koliler.values()) { gsap.killTweensOf(b, 'u'); b.u = b.ic ? 1 : 0; }
    if (!acik) { s.tx = sag + 5; yok = true; return; }
    akis = gsap.timeline({ paused: !raf, onComplete: () => { akis = null; yok = true; } }); // sahne ekranda değilse görününce başlar
    akis.to(s, { kapak: 0, duration: .55, ease: 'power2.in' }, .7).call(() => sek(1.3)).to(s, { far: 1, duration: .25 }, '<').to(s, { tx: () => sag + 5, duration: 3, ease: 'power2.in' }, '+=.15');
  }
  // Yeni istek yazılacaksa boş kamyon soldan geri gelir
  function geri() {
    akis?.kill(); akis = null; gsap.killTweensOf(s); for (const b of koliler.values()) if (!b.ic) b.u = 0; s.far = 0; if (!yok && s.tx < .1) { s.tx = 0; s.kapak = 1; return; } yok = false; if (!raf) { s.tx = 0; s.kapak = 1; boya(); return; } s.tx = sol - 5; s.kapak = 0; onceki = KX + s.tx;
    akis = gsap.timeline({ onComplete: () => { akis = null; } }).to(s, { tx: 0, duration: 1.9, ease: 'power2.out' }).call(() => sek(.9)).to(s, { kapak: 1, duration: .8, ease: 'back.out(1.4)' });
  }

  /* ---- döngü ---- */
  let raf = 0, son = 0, t = 0, kare = 0, fps = [], kirp = 2, onceki = KX;
  function sahne(dt) {
    const x = KX + s.tx, hiz = dt ? (x - onceki) / Math.max(dt, .001) : 0; onceki = x; const h = clamp(hiz / 9, -1, 1); s.hiz += (h - s.hiz) * .12; yay.v += (-yay.y * 190 - yay.v * 9) * dt; yay.y += yay.v * dt; const git = Math.min(1, Math.abs(s.hiz) * 2);
    kamyon.visible = !yok; kamyon.position.x = x; kamyon.rotation.y = lerp(-.14, -.06, git); govde.position.y = yay.y * .5 + Math.sin(t * 31) * .012 * git + Math.sin(t * 2.2) * .006; govde.rotation.z = yay.v * .006 + (h - s.hiz) * .05; for (const g of tekerler) g.rotation.z = -x / TEKER;
    kapak.rotation.x = -s.kapak * 1.98; kapakM.castShadow = s.kapak < .5; farM.emissiveIntensity = .15 + s.far * 1.1; huzmeM.opacity = s.far * .2;
    for (const b of koliler.values()) { const m = b.m, u = b.u; m.visible = u > .005; if (!m.visible) continue; m.position.set(b.x, b.y + (1 - u) * 1.5, .02 + (1 - u) * 1.25); m.scale.setScalar(b.s * lerp(.55, 1, Math.min(1, u * 1.4))); m.rotation.set(0, (1 - u) * .7 + .015 * (b.f % 3 - 1), 0); m.scale.z = Math.min(b.s, 1.1); }
    if (git > .3 && t > dumanAn) { dumanAn = t + .16; const d = duman[dumanSira++ % duman.length]; d.o = 1; d.m.position.set(x - 3.3, .55, .5); d.m.visible = true; } for (const d of duman) if (d.o > 0) { d.o -= dt * 1.1; d.m.position.y += dt * .7; d.m.position.x -= dt * .5; d.m.scale.setScalar(2.4 - d.o * 1.2); d.m.material.opacity = Math.max(0, d.o) * .75; d.m.visible = d.o > 0; }
    ordek.look(-.5 * (1 - git) + Math.sin(t * .7) * .25, .03); if (t > kirp) { ordek.blink(); kirp = t + 2 + Math.random() * 3; } ordek.root.position.y = 1.36 + Math.sin(t * 31) * .008 * git;
  }
  function adimla(now) {
    raf = requestAnimationFrame(adimla); if (erken(now, son)) return; const gecen = son ? now - son : 16, dt = Math.min(.04, gecen / 1000); son = now; t += dt; kare++; kirli--;
    fps.push(gecen); if (fps.length > 90) { const m = [...fps].sort((a, b) => a - b)[45]; fps.length = 0; if (m > 25 && kalite > .7) { kalite -= .15; boyut(); } }
    sahne(dt); renderer.shadowMap.needsUpdate = kare % 2 === 0 || kirli > 0; for (const g of G) if (g.acik) cek(g);
  }
  const isle = () => { const calis = acik && !document.hidden && G.some((g) => g.acik); if (calis && !raf) { son = 0; fps.length = 0; boya(); raf = requestAnimationFrame(adimla); akis?.play(); } else if (!calis && raf) { cancelAnimationFrame(raf); raf = 0; akis?.pause(); } };
  const io = new IntersectionObserver((es) => { for (const e of es) { const g = G.find((q) => q.kanvas === e.target); if (g) g.acik = e.isIntersecting; } boyut(); isle(); }); for (const g of G) io.observe(g.kanvas); document.addEventListener('visibilitychange', isle); const ro = new ResizeObserver(boyut); for (const g of G) { ro.observe(g.kanvas); ro.observe(g.yer); } document.fonts.ready.then(boyut);
  boyut(); sahne(0); await hazirla(renderer, scene, camera); renderer.shadowMap.needsUpdate = true; G.forEach(cek);
  return {
    yukle, gonder, geri, ac(on) { if (acik === on) return; acik = on; if (on) boyut(); isle(); if (!on && akis) akis.progress(1); },
    // Kitap kapağının uçacağı yer: kasanın ekrandaki ortası
    hedef() { const g = G.find((q) => q.kanvas.dataset.gorus === 'yan'), y = g?.yer.getBoundingClientRect(); return y?.width ? { x: y.left + y.width * .5, y: y.bottom - y.width / EN * (YER + 2.2) } : null; },
    resim(ad, kamyonsuz) { yazi.visible = false; const g = G.find((q) => q.kanvas.dataset.gorus === ad); yok = kamyonsuz; sahne(0); renderer.shadowMap.needsUpdate = true; cek(g); const r = g.kanvas.toDataURL('image/png'); yok = false; yazi.visible = true; return r; },
    durum: () => ({ acik, calisiyor: !!raf, yok, tx: +s.tx.toFixed(2), kapak: +s.kapak.toFixed(2), koli: [...koliler.values()].filter((b) => b.ic).length, kalite, gorus: G.map((g) => g.acik), sag: +sag.toFixed(1), ucgen: renderer.info.render.triangles }),
  };
}
