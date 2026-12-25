// Ana sayfadaki bülten: kâğıt denizde yüzen cam şişe. Dokununca mektubu çıkar; üye olununca mektup şişeye girer, şişe fenere yüzer.
// Düğme, mektup kutusu ve form ana.js ile sayfanındır; sahne yalnız çizer. Şişe .sisedokun düğmesinin, fener .siseyer alanının sağında durur.
import * as THREE from 'three';
import { cizici, erken, hazirla } from './cizim.js';
import gsap from 'gsap';
import { makeDuck } from './duck.js';
import { $ } from './ortak.js';

const YUK = 10, FOV = 26, uzak = YUK / 2 / Math.tan(FOV * Math.PI / 360), lerp = THREE.MathUtils.lerp, clamp = THREE.MathUtils.clamp, yumusak = (x) => { x = clamp(x, 0, 1); return x * x * (3 - 2 * x); };
const EGIK = -1.08, BOY = 3.1, SZ = -.6, FZ = -3.2, HZ = 2.6; // şişenin yatıklığı, boyu ve derinliği; fenerin ve uçan mektubun derinliği

export async function createSise(kok) {
  const dokunD = $('.sisedokun', kok), yerD = $('.siseyer', kok), small = innerWidth < 760, zemin = new THREE.Color(getComputedStyle(kok.parentElement).getPropertyValue('--r').trim() || '#3DA5B8');
  const renderer = cizici({ canvas: $('canvas', kok), antialias: true, alpha: true, powerPreference: 'high-performance' }); renderer.shadowMap.enabled = true; renderer.shadowMap.type = THREE.PCFShadowMap; renderer.shadowMap.autoUpdate = false;
  const scene = new THREE.Scene(), camera = new THREE.PerspectiveCamera(FOV, 1, 1, 80); camera.position.set(0, 0, uzak); scene.add(new THREE.HemisphereLight('#ffffff', '#cfeef2', 2.2));
  const isik = new THREE.DirectionalLight('#fff3dc', 2.1); isik.position.set(-6, 10, 12); isik.castShadow = true; isik.shadow.mapSize.setScalar(small ? 1024 : 2048); isik.shadow.bias = -.0007; isik.shadow.normalBias = .025; isik.shadow.radius = 6; scene.add(isik);
  const mat = (o) => new THREE.MeshLambertMaterial(o), karis = (a, b, t) => new THREE.Color(a).lerp(new THREE.Color(b), t), aniso = Math.min(8, renderer.capabilities.getMaxAnisotropy()), yaz_ = (m) => { m.castShadow = m.receiveShadow = true; return m; };
  const yukle = (a) => new THREE.TextureLoader().loadAsync(a).then((t) => { t.colorSpace = THREE.SRGBColorSpace; t.anisotropy = aniso; return t; }).catch(() => null);
  const [kagit, ...bulutR] = await Promise.all(['/gorsel/kagit.webp', '/gorsel/sahne/bulut1.webp', '/gorsel/sahne/bulut2.webp'].map(yukle)); if (kagit) { kagit.wrapS = kagit.wrapT = THREE.RepeatWrapping; kagit.repeat.setScalar(.22); }
  const silindir = (a, b, h, m, y = 0, n = 36) => { const s = yaz_(new THREE.Mesh(new THREE.CylinderGeometry(a, b, h, n), m)); s.position.y = y; return s; };

  /* ---- deniz: dört kat kâğıt dalga; en öndeki bölümün kendi rengidir, alt kenarda ek yeri görünmez ---- */
  const dalgalar = [[-4.2, -.115, .36, .16, 3.1], [-2.3, -.05, .24, .2, 3.9], [.5, .055, .12, .22, 4.6], [1.5, .17, 0, .2, 5.4]].map(([z, kay, koyu, gen, boy], i) => {
    const s = new THREE.Shape(); s.moveTo(-34, -16); for (let x = -34; x <= 34; x += .3) s.lineTo(x, gen * Math.sin(x * Math.PI * 2 / boy + i * 1.9) + gen * .35 * Math.sin(x * 1.1 + i)); s.lineTo(34, -16);
    const renk = karis(zemin, '#0A3A55', koyu), m = new THREE.Mesh(new THREE.ExtrudeGeometry(s, { depth: .12, bevelEnabled: false }), koyu ? [mat({ color: renk, map: kagit }), mat({ color: karis(renk, '#ffffff', .4) })] : [new THREE.MeshBasicMaterial({ color: renk }), mat({ color: karis(renk, '#ffffff', .4) })]); m.receiveShadow = true; m.castShadow = true; m.position.z = z; scene.add(m); return { m, z, kay, i };
  });

  /* ---- bulutlar ---- */
  const bulutlar = [[.58, .12, 1.9, 0], [.8, .22, 1.4, 1]].map(([x, y, w, k], i) => { const t = bulutR[k]; if (!t) return null; const m = new THREE.Mesh(new THREE.PlaneGeometry(w, w * t.image.height / t.image.width), new THREE.MeshBasicMaterial({ map: t, transparent: true, opacity: .85, depthWrite: false })); m.renderOrder = -1; scene.add(m); return { m, x, y, i }; }).filter(Boolean);

  // Işık hüzmesi lambadan uzaklaştıkça söner
  const solma = () => { const c = document.createElement('canvas'); c.width = 4; c.height = 128; const x = c.getContext('2d'), g = x.createLinearGradient(0, 0, 0, 128); g.addColorStop(0, '#fff'); g.addColorStop(.45, '#ffffffa0'); g.addColorStop(1, '#fff0'); x.fillStyle = g; x.fillRect(0, 0, 4, 128); return new THREE.CanvasTexture(c); };
  /* ---- fener: boyu 5 birim, taban suda ---- */
  const fener = new THREE.Group(), beyaz = mat({ color: '#FFFFFF', map: kagit }), kirmizi = mat({ color: '#EE6350', map: kagit }), lacivert = mat({ color: '#22336B' }), lambaM = mat({ color: '#FFE38A', emissive: '#FFC93C', emissiveIntensity: .5 }), huzmeM = new THREE.MeshBasicMaterial({ color: '#FFF2B0', map: solma(), transparent: true, opacity: .2, depthWrite: false, side: THREE.DoubleSide }); scene.add(fener);
  const ada = yaz_(new THREE.Mesh(new THREE.SphereGeometry(1.25, 32, 16, 0, Math.PI * 2, 0, Math.PI / 2), lacivert)), cim = yaz_(new THREE.Mesh(new THREE.SphereGeometry(1, 32, 16, 0, Math.PI * 2, 0, Math.PI / 2), mat({ color: '#2F8A5B', map: kagit }))); ada.scale.set(1.15, .5, .8); cim.scale.set(1, .74, .8); cim.position.z = .16; fener.add(ada, cim);
  const yar = (y) => lerp(.56, .4, (y - .6) / 2.7); for (let i = 0; i < 5; i++) { const y = .6 + i * .54; fener.add(silindir(yar(y + .54), yar(y), .54, i % 2 ? kirmizi : beyaz, y + .27)); }
  for (const [y, h, w] of [[1.42, .26, .15], [2.5, .26, .15], [.86, .44, .26]]) { const p = yaz_(new THREE.Mesh(new THREE.BoxGeometry(w, h, .08), lacivert)); p.position.set(.02, y, yar(y)); fener.add(p); }
  fener.add(silindir(.62, .62, .16, lacivert, 3.38), silindir(.3, .3, .56, lambaM, 3.72)); for (let i = 0; i < 6; i++) { const d = silindir(.025, .025, .56, lacivert, 3.72, 8); d.position.x = Math.cos(i * 1.047 + .3) * .36; d.position.z = Math.sin(i * 1.047 + .3) * .36; fener.add(d); } const cati = yaz_(new THREE.Mesh(new THREE.ConeGeometry(.62, .7, 36), kirmizi)); cati.position.y = 4.34; const topuz = yaz_(new THREE.Mesh(new THREE.SphereGeometry(.1, 16, 12), mat({ color: '#FFB900' }))); topuz.position.y = 4.74; fener.add(cati, topuz);
  const huzme = new THREE.Group(); for (const y of [-1, 1]) { const g = new THREE.ConeGeometry(.62, 4.2, 28, 1, true); g.translate(0, -2.1, 0); const h = new THREE.Mesh(g, huzmeM); h.rotation.z = y * Math.PI / 2; h.renderOrder = 2; huzme.add(h); } huzme.position.y = 3.72; fener.add(huzme);

  /* ---- mektup kâğıdı: enine kıvrılır; k eğrilik ---- */
  const cizgi = document.createElement('canvas'); cizgi.width = 512; cizgi.height = 320; const cizgiD = new THREE.CanvasTexture(cizgi); cizgiD.colorSpace = THREE.SRGBColorSpace; cizgiD.anisotropy = aniso; let yazilan = -1;
  const yaz = (p) => { p = clamp(p, 0, 1); if (Math.abs(p - yazilan) < .01) return; yazilan = p; const x = cizgi.getContext('2d'); x.fillStyle = '#FFF3D2'; x.fillRect(0, 0, 512, 320); x.strokeStyle = '#C08A2E'; x.lineWidth = 15; x.lineCap = 'round'; const n = lerp(1.6, 4, p); for (let i = 0; i < 4; i++) { const o = clamp(n - i, 0, 1) * (i === 3 ? .55 : 1); if (o < .04) continue; x.beginPath(); for (let a = 0; a <= 40; a++) { const q = 52 + a / 40 * 400 * o, b = 66 + i * 62 + Math.sin(a * 1.1 + i * 2) * 5; if (a) x.lineTo(q, b); else x.moveTo(q, b); } x.stroke(); } cizgiD.needsUpdate = true; }; yaz(0);
  const kagitM = () => new THREE.MeshLambertMaterial({ map: cizgiD, color: '#fbf5ef', side: THREE.DoubleSide });
  const sayfa = (w, h, n = 26) => { const g = new THREE.PlaneGeometry(w, h, 1, n), y0 = Array.from({ length: g.attributes.position.count }, (_, i) => g.attributes.position.getY(i)), m = new THREE.Mesh(g, kagitM()); m.castShadow = true; let eski = null; m.kivir = (k) => { if (eski !== null && Math.abs(k - eski) < .004) return; eski = k; const p = g.attributes.position; y0.forEach((y, i) => { if (k < .01) p.setXYZ(i, p.getX(i), y, 0); else p.setXYZ(i, p.getX(i), Math.sin(k * y) / k, (1 - Math.cos(k * y)) / k); }); p.needsUpdate = true; g.computeVertexNormals(); }; return m; };

  /* ---- şişe: +y boyunca, sonra yatırılır ---- */
  const sise = new THREE.Group(), govde = new THREE.Group(); scene.add(sise); sise.add(govde); govde.position.y = -BOY / 2;
  const kesit = [[0, .03], [.34, 0], [.5, .06], [.57, .2], [.58, .5], [.58, 1.7], [.54, 1.94], [.42, 2.18], [.27, 2.36], [.22, 2.52], [.22, 2.84], [.28, 2.87], [.28, 2.99], [.2, 3]].map(([x, y]) => new THREE.Vector2(x, y)), camG = new THREE.LatheGeometry(new THREE.SplineCurve(kesit).getPoints(70), 48);
  const camO = { color: '#D6FBF6', transparent: true, depthWrite: false, shininess: 140, specular: '#ffffff' }, arka = new THREE.Mesh(camG, new THREE.MeshPhongMaterial({ ...camO, opacity: .5, side: THREE.BackSide })), on = new THREE.Mesh(camG, new THREE.MeshPhongMaterial({ ...camO, opacity: .26, side: THREE.FrontSide })); arka.renderOrder = 3; on.renderOrder = 6; govde.add(arka, on);
  const parlak = new THREE.Mesh(new THREE.LatheGeometry([[.585, .35], [.587, 1.66], [.55, 1.9]].map(([x, y]) => new THREE.Vector2(x, y)), 10, -.62, .2), new THREE.MeshBasicMaterial({ color: '#fff', transparent: true, opacity: .62, depthWrite: false, side: THREE.DoubleSide })); parlak.renderOrder = 7; govde.add(parlak);
  const golge = new THREE.Mesh(new THREE.CapsuleGeometry(.42, 1.7, 4, 14), new THREE.MeshBasicMaterial({ colorWrite: false, depthWrite: false })); golge.position.y = 1.3; golge.castShadow = true; govde.add(golge);
  const icKagit = sayfa(1.32, .92); icKagit.kivir(1.9); icKagit.rotation.z = Math.PI / 2; icKagit.position.set(0, 1.1, -.2); icKagit.renderOrder = 4; govde.add(icKagit);
  const mantarM = mat({ color: '#A8703C', map: kagit }), mantar = new THREE.Group(); mantar.add(silindir(.25, .19, .44, mantarM)); scene.add(mantar);
  const mek = sayfa(1.5, .95); mek.visible = false; scene.add(mek);
  // Uçuşta sahne formun üstüne çıkar; görünmez örtü, formun olduğu yere dalga çizilmesini önler
  const kartD = $('.denizmektup', kok), ortu = new THREE.Mesh(new THREE.PlaneGeometry(1, 1), new THREE.MeshBasicMaterial({ colorWrite: false })); ortu.renderOrder = -5; ortu.visible = false; scene.add(ortu);

  /* ---- ördek ---- */
  await new Promise((r) => (window.requestIdleCallback || setTimeout)(r, { timeout: 400 })); const ordek = makeDuck({ detail: .72 }), ord = new THREE.Group(); ord.add(ordek.root); ord.visible = false; scene.add(ord);

  /* ---- yerleşim ---- */
  let W = 1, H = 1, ppu = 100, kalite = 1, su = 0, olcek = 1, fx = 0, fs = 1, ox = 0, suPx = 0; const ux = (px) => (px - W / 2) / ppu, uy = (py) => (H / 2 - py) / ppu, oran = (z) => (uzak - z) / uzak, evi = new THREE.Vector3(), liman = new THREE.Vector3();
  function boyut() {
    const r = kok.getBoundingClientRect(), d = dokunD.getBoundingClientRect(), y = yerD.getBoundingClientRect(); if (!r.width || !d.width) return; W = r.width; H = r.height; ppu = H / YUK; const yarim = W / ppu / 2, dar = W <= 1000;
    renderer.setPixelRatio(Math.min(devicePixelRatio || 1, 1.5) * kalite); renderer.setSize(W, H, false); camera.aspect = W / H; camera.updateProjectionMatrix(); Object.assign(isik.shadow.camera, { left: -yarim - 2, right: yarim + 2, top: 9, bottom: -9, near: 1, far: 40 }); isik.shadow.camera.updateProjectionMatrix();
    olcek = d.width / ppu / 3.1; suPx = d.top - r.top + d.height * .62; su = uy(suPx); evi.set(ux(d.left - r.left + d.width / 2) * oran(SZ), uy(d.top - r.top + d.height * .5) * oran(SZ), SZ);
    const fh = dar ? y.height * .74 : Math.min(y.height * .74, 430), fp = y.right - r.left - (dar ? y.width * .1 : Math.min(90, y.width * .13)); fs = fh / ppu / 4.8 * oran(FZ); fx = ux(fp) * oran(FZ); fener.scale.setScalar(fs); fener.position.set(fx, uy(suPx - .045 * d.height) * oran(FZ) - .12 * fs, FZ); liman.set(fx - 1.5 * fs, fener.position.y + .32 * fs, FZ + .5);
    ox = ux(dar ? d.left - r.left + d.width * .02 : Math.max(d.left - r.left - d.width * .06, y.left - r.left + d.width * .19)) * oran(-.9); boya();
  }

  /* ---- durum ---- */
  const s = { mantar: 0, u: 0, yol: 0, dal: 0, ord: 0, parla: 0 }, hedef = new THREE.Vector3(); let hedefW = 3, hedefH = 2, disarida = false, akis = null, acik = false, kirli = 3; const boya = () => { kirli = 3; }, ucus = (on) => kok.classList.toggle('ucus', on);
  const pop = () => { try { pop.a ??= new AudioContext(); const a = pop.a; a.resume(); const o = a.createOscillator(), g = a.createGain(), z = a.currentTime + .02; o.type = 'sine'; o.frequency.setValueAtTime(240, z); o.frequency.exponentialRampToValueAtTime(720, z + .07); g.gain.setValueAtTime(0, z); g.gain.linearRampToValueAtTime(.09, z + .01); g.gain.exponentialRampToValueAtTime(.001, z + .13); o.connect(g).connect(a.destination); o.start(z); o.stop(z + .15); } catch { /* ses açılamıyorsa sessiz */ } };
  const hedefle = (q) => { const r = kok.getBoundingClientRect(); hedef.set(ux(q.left - r.left + q.width / 2) * oran(HZ), uy(q.top - r.top + q.height / 2) * oran(HZ), HZ); hedefW = q.width / ppu * oran(HZ); hedefH = Math.min(q.height, q.width * .75) / ppu * oran(HZ); };
  // Yarım kalan hareket önce sonuna götürülür; böylece şişe hiçbir zaman arada kalmaz
  const yeni = () => { akis?.progress(1); return (akis = gsap.timeline({ onComplete: () => { akis = null; } })); };
  const mektup = (on, q) => new Promise((tamam) => { const a = yeni(); hedefle(q); disarida = true; mek.visible = true; ucus(true); const son = () => { if (!on) { disarida = false; mek.visible = false; ucus(false); } tamam(); };
    if (on) { s.u = 0; a.to(s, { mantar: 1, duration: .5, ease: 'power2.out', onStart: pop }).to(s, { u: 1, duration: 1, ease: 'power1.inOut' }, .18).call(son); } else { s.u = 1; a.to(s, { u: 0, duration: .85, ease: 'power1.inOut' }).to(s, { mantar: 0, duration: .4, ease: 'power2.in' }, '-=.1').call(son); } });
  function gonder(q) {
    const a = yeni(); hedefle(q); yaz(1); disarida = true; mek.visible = true; ucus(true); s.u = 1; s.yol = s.dal = 0;
    a.to(s, { mantar: 1, duration: .4, ease: 'power2.out', onStart: pop }).to(s, { u: 0, duration: 1.35, ease: 'power1.inOut' }, .1).call(() => { disarida = false; mek.visible = false; ucus(false); }).to(s, { mantar: 0, duration: .35, ease: 'power2.in' })
      .to(s, { ord: 1, duration: .8, ease: 'back.out(1.8)' }, '-=.1').call(() => { ordek.quack(); ordek.wave(); }).to(s, { yol: 1, duration: 4.4, ease: 'power1.inOut' }, '-=.4').to(s, { parla: 1, duration: .5, yoyo: true, repeat: 3 }, '-=1.2').call(() => { ordek.flap(3); }, null, '-=1.2').set(s, { yol: 0, dal: 1 }, '+=.7').call(() => yaz(0)).to(s, { dal: 0, duration: 1.5, ease: 'back.out(1.5)' });
  }

  /* ---- döngü ---- */
  let raf = 0, son = 0, t = 0, kare = 0, fps = [], kirp = 2, gorunuyor = false; const P0 = new THREE.Vector3(), P1 = new THREE.Vector3(), yon = new THREE.Vector3(), M = new THREE.Vector3(), orta = new THREE.Vector3();
  function ciz() {
    dalgalar.forEach(({ m, z, kay, i }) => { m.position.x = Math.sin(t * .45 + i * 1.7) * .55; m.position.y = (su - kay * dokunD.offsetHeight / ppu * 2.1) * oran(z) + Math.sin(t * .9 + i * 1.3) * .055; });
    bulutlar.forEach(({ m, x, y, i }) => { const z = -6; m.position.set(ux(x * W) * oran(z) + Math.sin(t * .12 + i * 2) * .5, uy((W <= 1000 ? yerD.offsetTop + y * yerD.offsetHeight : y * suPx) + 30) * oran(z), z); m.scale.setScalar(clamp(W / 1300, .55, 1.15)); });
    huzme.rotation.y = t * .7; huzmeM.opacity = .3 + s.parla * .3; lambaM.emissiveIntensity = .5 + s.parla * .8;
    const y = yumusak(s.yol), sal = 1 - y * .6; sise.position.lerpVectors(evi, liman, y); sise.position.y += Math.sin(y * Math.PI) * .95 + Math.sin(t * 1.15) * .1 * sal - s.dal * 3.6; sise.scale.setScalar(Math.max(.001, olcek * lerp(1, .2, y) * (s.yol > .97 ? (1 - s.yol) / .03 : 1))); sise.rotation.set(.1, -.18, EGIK + Math.sin(t * .95 + .6) * .07 * sal + Math.sin(y * Math.PI * 2) * .14); sise.updateMatrixWorld(true);
    icKagit.visible = !disarida; icKagit.position.x = Math.sin(t * 1.2) * .02;
    // Mantar: ağızdan fırlar, şişenin yanında suda yüzer
    govde.localToWorld(P1.set(0, 3.02, 0)); const c = s.mantar; M.set(P1.x + .55 * olcek, su * oran(SZ) + .1 * olcek + Math.sin(t * 1.4 + 2) * .06, SZ + .5); mantar.position.lerpVectors(P1, M, c); mantar.position.y += Math.sin(c * Math.PI) * 1.5 * olcek; mantar.rotation.set(0, 0, sise.rotation.z + c * (Math.PI * 2 - .5)); mantar.scale.copy(sise.scale);
    ortu.visible = mek.visible; if (mek.visible) {
      ortu.scale.set(kartD.offsetWidth / ppu * oran(1.7), kartD.offsetHeight / ppu * oran(1.7), 1); ortu.position.set(ux(kartD.offsetLeft + kartD.offsetWidth / 2) * oran(1.7), uy(kartD.offsetTop + kartD.offsetHeight / 2) * oran(1.7), 1.7);
      const u = s.u, v = yumusak((u - .34) / .66), aci = sise.rotation.z + Math.PI / 2; govde.localToWorld(P0.set(0, 1.1, 0)); govde.localToWorld(P1.set(0, 3.7, 0)); yon.subVectors(P1, P0).normalize(); if (u < .34) mek.position.lerpVectors(P0, P1, u / .34); else { orta.copy(P1).addScaledVector(yon, 1.6 * olcek); orta.z = 2.6; const b = 1 - v; mek.position.set(0, 0, 0).addScaledVector(P1, b * b).addScaledVector(orta, 2 * b * v).addScaledVector(hedef, v * v); }
      mek.rotation.set(0, 0, lerp(aci, -.02, v)); mek.scale.set(lerp(sise.scale.x * .86, hedefW / 1.5, v), lerp(sise.scale.x * .86, hedefH / .95, v), lerp(sise.scale.x * .86, hedefW / 1.5, v)); mek.kivir(lerp(7.4, 0, yumusak((v - .3) / .7)));
    }
    ord.visible = s.ord > .01; if (ord.visible) { const k = olcek * .62; ord.scale.setScalar(k); ord.position.set(ox, su * oran(-.9) - k * .55 - (1 - s.ord) * 2.4 * k + Math.sin(t * 1.3 + 1) * .07, -.9); ord.rotation.set(0, -.75, Math.sin(t * 1.1) * .04); }
  }
  function adimla(now) {
    raf = requestAnimationFrame(adimla); if (erken(now, son)) return; const gecen = son ? now - son : 16; son = now; t += Math.min(.04, gecen / 1000); kare++; kirli--;
    fps.push(gecen); if (fps.length > 90) { const m = [...fps].sort((a, b) => a - b)[45]; fps.length = 0; if (m > 25 && kalite > .75) { kalite -= .15; boyut(); } }
    if (ord.visible) { ordek.look(Math.sin(t * .7) * .3, .04); if (t > kirp) { ordek.blink(); kirp = t + 2 + Math.random() * 3; } } ciz(); renderer.shadowMap.needsUpdate = kare % 2 === 0 || kirli > 0; renderer.render(scene, camera);
  }
  const isle = () => { const calis = acik && gorunuyor && !document.hidden; if (calis && !raf) { son = 0; fps.length = 0; boya(); raf = requestAnimationFrame(adimla); } else if (!calis && raf) { cancelAnimationFrame(raf); raf = 0; } };
  boyut(); await hazirla(renderer, scene, camera); new IntersectionObserver((es) => { gorunuyor = es.at(-1).isIntersecting; isle(); }).observe(kok); document.addEventListener('visibilitychange', isle); new ResizeObserver(boyut).observe(kok); document.fonts.ready.then(boyut);
  return {
    yaz, mektup, gonder, birak: () => { mek.visible = false; ucus(false); },
    ac(on) { if (acik === on) return; acik = on; if (on) boyut(); else akis?.progress(1); isle(); },
    durum: () => ({ acik, u: +s.u.toFixed(2), yol: +s.yol.toFixed(2), mantar: +s.mantar.toFixed(2), disarida, ordek: s.ord > .5, akis: !!akis, yazilan: +yazilan.toFixed(2), kalite, ucgen: renderer.info.render.triangles, cagri: renderer.info.render.calls }),
  };
}
