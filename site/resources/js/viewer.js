// Kitap inceleyici: kapalıyken çevrilir, açıkken sayfaları tutup çevrilir.
// Biçimi gerçek kitaptan gelir: en/boy oranı, sırt kalınlığı, cilt türü.
import * as THREE from 'three';
import gsap from 'gsap';
import { Sheet, restCurve } from './sheet.js';
import { cizici, erken, hazirla } from './cizim.js';

const GLEN = 0.06, YAKIN = 2, UZAK = 4; // açık sayfanın çevresinde kaç yaprağın resmi yüklü durur

export function createViewer(canvas, { motion = true, small = false, onChange = () => {}, onHint = () => {}, sound = () => {}, duvarGolge = .16 }) {
  let W = 3, D = 4, B = 0.045, OV = 0.05, GUT = 0.42;
  const renderer = cizici({ canvas, antialias: true, alpha: true }); renderer.shadowMap.enabled = true; renderer.shadowMap.type = THREE.PCFShadowMap;
  const scene = new THREE.Scene(), cam = new THREE.PerspectiveCamera(24, 1, 1, 60);
  const hemi = new THREE.HemisphereLight('#fff', '#e8edf0', 2.35); scene.add(hemi); const key = new THREE.DirectionalLight('#fff6e6', 1.75); key.position.set(-2.6, 4.6, 11); key.castShadow = true; key.shadow.mapSize.setScalar(small ? 1024 : 2048);
  Object.assign(key.shadow.camera, { left: -5, right: 5, top: 5, bottom: -5, near: 1, far: 24 }); key.shadow.bias = -0.0005; key.shadow.normalBias = 0.015; scene.add(key);
  const wall = new THREE.Mesh(new THREE.PlaneGeometry(40, 40), new THREE.ShadowMaterial({ opacity: duvarGolge, color: '#0b1a2b' })); wall.position.z = -0.62; wall.receiveShadow = true; scene.add(wall);
  // Yaprak düzeninde yukarı y; kitabı izleyene çevirmek için x ekseninde döndürülür
  const spin = new THREE.Group(), stand = new THREE.Group(); stand.rotation.x = Math.PI / 2; spin.add(stand); scene.add(spin);

  // Resim yüzeye oturmuyorsa esnetilmez, ortası alınır
  const tex = (c, oran = 0) => { const t = c instanceof HTMLCanvasElement ? new THREE.CanvasTexture(c) : new THREE.Texture(c); t.needsUpdate = true; t.colorSpace = THREE.SRGBColorSpace; t.anisotropy = 8; if (oran) { const r = c.width / c.height; if (r > oran) { t.repeat.x = oran / r; t.offset.x = (1 - t.repeat.x) / 2; } else { t.repeat.y = r / oran; t.offset.y = (1 - t.repeat.y) / 2; } } return t; }, mat = (o) => new THREE.MeshLambertMaterial(o);
  const edge = (() => { const c = document.createElement('canvas'); c.width = 8; c.height = 64; const x = c.getContext('2d'); for (let i = 0; i < 64; i++) { x.fillStyle = i % 4 < 2 ? '#fdfcf8' : '#dcd7ca'; x.fillRect(0, i, 8, 1); } const t = tex(c); t.wrapS = t.wrapT = THREE.RepeatWrapping; return t; })();
  const bos = (() => { const c = document.createElement('canvas'); c.width = c.height = 4; const x = c.getContext('2d'); x.fillStyle = '#fbfaf6'; x.fillRect(0, 0, 4, 4); return tex(c); })();

  let book = null, st = { page: 0, n: 0, open: 0 }, still = !motion, dirty = true, visible = true, rot = { x: -.06, y: -.42 }, vel = 0, don = 0, drag = null, canOpen = true, gel = 0, yer = null, pay = 0; // pay: açıkken kitabın üstünde bırakılan boşluk (ana sayfadaki sahne için)
  const T = () => book.T, gecehemi = new THREE.Color('#ffe2b0'), geceisik = new THREE.Color('#ffc978');

  function build({ front, back, spine, spineDraw, color, endp, pages, ratio, heightMm, thickMm, pageCount, binding }) {
    canOpen = pages.length > 0; const kart = binding === 'board', ince = binding === 'paperback';
    if (book) { book.dead = true; gsap.killTweensOf(st); book.tw.forEach((f) => f?.()); book.sheets.forEach((s) => s.dispose()); stand.clear(); book.trash.forEach((d) => d.dispose()); book.maps.forEach((t) => t?.dispose?.()); }
    D = Math.min(4, 3.6 / ratio); W = D * ratio; [B, OV] = ince ? [.014, 0] : kart ? [.03, 0] : [.045, .05]; GUT = kart ? .16 : .42;
    // Sırt kalınlığı: ölçü girildiyse o, yoksa sayfa sayısından
    const T = thickMm ? Math.min(1.3, Math.max(.06, thickMm / (heightMm || 240) * D)) : kart ? Math.min(.7, Math.max(.3, (pageCount || 16) * .022)) : Math.min(.5, Math.max(.14, (pageCount || 40) * .0042));
    const trash = [], keep = (o) => (trash.push(o), o), cw = W + OV, cd = D + OV * 2, board = keep(mat({ color })), FM = keep(mat({ map: keep(tex(front, W / D)) })), BM = keep(mat({ map: keep(tex(back, W / D)) }));
    const EP = keep(mat({ map: keep(tex(endp)) })), SM = keep(mat({ map: keep(tex(spine ?? spineDraw((T + B * 2) / cd))) }));
    const boxG = () => keep(new THREE.BoxGeometry(cw, B, cd)), ters = (g) => { const u = g.attributes.uv; for (let i = 12; i < 16; i++) u.setXY(i, 1 - u.getX(i), 1 - u.getY(i)); };
    // Sağ kapak (arka kapak): altta durur
    const bc = new THREE.Mesh(boxG(), [board, board, board, BM, board, board]); bc.position.set(cw / 2, B / 2, 0); ters(bc.geometry);
    // Ön kapak: sırtta menteşeli
    const ch = new THREE.Group(), fc = new THREE.Mesh(boxG(), [board, board, FM, EP, board, board]); fc.position.set(cw / 2, B / 2, 0); ch.add(fc); ters(fc.geometry);
    const sp = new THREE.Group(), sm = new THREE.Mesh(keep(new THREE.BoxGeometry(T + B * 2, B, cd)), [board, board, board, SM, board, board]); ters(sm.geometry); sp.add(sm);
    for (const m of [bc, fc, sm]) m.castShadow = m.receiveShadow = true;
    // Sayfa blokları: okunan (sol) ve kalan (sağ)
    const blockMat = keep(mat({ map: edge })); const mk = () => { const m = new THREE.Mesh(new THREE.BufferGeometry(), blockMat); m.castShadow = m.receiveShadow = true; return m; }; const bl = mk(), br = mk();
    stand.add(bc, ch, sp, bl, br);
    // yaprak k: ön yüz kaynak[2k], arka yüz kaynak[2k+1]; resimler yaklaştıkça yüklenir
    const src = [...pages]; if (src.length % 2 || !src.length) src.push(endp); if (src.length % 2) src.push(endp);
    const sheets = []; for (let k = 0; k < src.length / 2; k++) { const s = new Sheet({ w: W, d: D, front: bos, back: bos, gutter: GUT, gutterLen: GLEN, curl: kart ? .12 : 1.25, segs: 26 }); stand.add(s.group); sheets.push(s); }
    book = { T, trash, ch, sp, sm, bl, br, sheets, src, maps: [], t: sheets.map(() => 0), tw: [], bc, fc, lastL: -1, dead: false };
    st = { page: 0, n: sheets.length, open: 0 }; rot = { x: -.06, y: -.42 }; vel = 0; yukle(); layout(); dirty = true; onChange(st);
  }

  function yukle() {
    const bk = book;
    bk.src.forEach((s, i) => {
      const uzak = Math.abs((i >> 1) - st.page), mesh = bk.sheets[i >> 1][i % 2 ? 'back' : 'front'];
      if (uzak <= YAKIN && !bk.maps[i]) {
        bk.maps[i] = {}; const tak = (c) => { if (bk.dead || !bk.maps[i]) return; const t = bk.maps[i] = tex(c, W / D); mesh.material.map = t; dirty = true; };
        if (typeof s !== 'string') return tak(s); const im = new Image(); im.src = s; im.decode().then(() => tak(im), () => { if (!bk.dead) bk.maps[i] = null; });
      } else if (uzak > UZAK && bk.maps[i]?.dispose) { mesh.material.map = bos; bk.maps[i].dispose(); bk.maps[i] = null; }
    });
  }

  // Blok biçimi, duran sayfanın kıvrımıyla aynı eğriyi izler
  const rise = () => restCurve(W, GUT, GLEN).at(-1)[1], lift = (h) => Math.min(1, h / rise());
  function block(m, side, h, y0) {
    m.geometry.dispose(); if (h < .012) { m.visible = false; return; } m.visible = true;
    const s = new THREE.Shape(), cv = restCurve(W - .02, GUT * lift(h), GLEN), top = cv.at(-1)[1]; s.moveTo(0, y0); cv.forEach(([x, y]) => s.lineTo(side * x, y0 + Math.max(.004, h - top + y) - .005)); s.lineTo(side * cv.at(-1)[0], y0); s.closePath();
    const g = new THREE.ExtrudeGeometry(s, { depth: D - .03, bevelEnabled: false, steps: 1 }); g.translate(0, 0, -D / 2 + .015); const u = g.attributes.uv, p = g.attributes.position; for (let i = 0; i < u.count; i++) u.setXY(i, p.getX(i), (p.getY(i) - y0) / .13); m.geometry = g;
  }
  // Her kare yerleşim: kapak açısı, blok kalınlıkları, yaprak yükseklikleri
  function layout() {
    const { ch, sp, bl, br, sheets, t, bc } = book, o = st.open, total = T(), read = t.reduce((a, b) => a + b, 0), n = sheets.length, yuk = rise(),
      ara = Math.min(.003, .045 / n) * Math.min(1, o * 4); // yaprak arası pay: çok sayfada birikip kapaktan taşmasın, kapalıyken hiç olmasın
    const L = o > 0 ? Math.max((read / n) * .62 * total, 0) : 0, R = total - L, topR = B + R, topL = B + L; // önizlemede blok yavaş incelir
    book.ust = [topL, topR]; bc.position.y = B / 2;
    ch.rotation.z = Math.PI * o; ch.position.set(0, THREE.MathUtils.lerp(B + total, B, o), 0); // kapalıyken üstte, açıkken solda altta
    sp.rotation.z = -Math.PI / 2 * (1 - o); sp.position.set(THREE.MathUtils.lerp(-B / 2, 0, o), THREE.MathUtils.lerp(B + total / 2, B / 2, o), 0);
    const q = Math.round(L * 400); if (q !== book.lastL) { block(br, 1, R, B); block(bl, -1, L, B); book.lastL = q; }
    sheets.forEach((s, k) => { const p = t[k]; s.group.visible = (o > .02 || k === 0) && Math.abs(k - st.page) <= UZAK; if (!s.group.visible) return; s.lift = THREE.MathUtils.lerp(lift(R), lift(L), p); s.set(p, drag?.mode === 'page' ? .6 : 1); s.group.position.y = THREE.MathUtils.lerp(topR - yuk * lift(R) + ara * (n - k), topL - yuk * lift(L) + ara * (k + 1), p); });
    // Kapalıyken kitabın ortası, açıkken sırt merkeze gelir
    stand.position.x = THREE.MathUtils.lerp(-W / 2, 0, o); stand.position.z = -total / 2;
  }

  function resize() { const r = canvas.parentElement.getBoundingClientRect(); if (!r.width || !r.height) return; renderer.setPixelRatio(Math.min(devicePixelRatio || 1, 2)); renderer.setSize(r.width, r.height, false); cam.aspect = r.width / r.height; dirty = true; }
  const tan = Math.tan(cam.fov * Math.PI / 360), mesafe = (o) => Math.max(THREE.MathUtils.lerp(W + 1.3, W * 2 + .75, o) / (2 * tan * cam.aspect), THREE.MathUtils.lerp(D + 1.1, D + .9 + pay, o) / (2 * tan));
  function frameCam() {
    const d = mesafe(st.open);
    // gel: 1 iken ön kapak ekrandaki düz kapağın tam üstünde durur, 0'a inerken kitap kendi duruşuna eğilir
    const boy = D + OV * 2, yakin = gel ? boy / (yer.h * 2 * tan) + T() / 2 + B * 2 : 0;
    cam.position.set(0, 0, THREE.MathUtils.lerp(d, yakin, gel)); cam.lookAt(0, 0, 0); cam.updateProjectionMatrix();
    spin.position.x = gel ? gel * (yer.x * boy - OV / 2) : 0; spin.position.y = (gel ? gel * yer.y * boy : 0) - pay / 2 * st.open;
  }

  const go = (target, key_, vars) => still ? (Object.assign(target, { [key_]: vars[key_] }), vars.onUpdate?.(), Promise.resolve()) : new Promise((r) => gsap.to(target, { ...vars, overwrite: 'auto', onComplete: r }));
  async function setOpen(v) {
    if (v && !canOpen) return; const bk = book;
    if (v && st.open === 0) sound('kapak');
    if (!v) { for (let k = st.page - 1; k >= 0; k--) flip(k, 0, .35); st.page = 0; yukle(); onChange(st); }
    onHint(false);
    const p = go(st, 'open', { open: v ? 1 : 0, duration: 1.05, ease: 'power2.inOut', onUpdate: () => { dirty = true; } }); go(rot, 'x', { x: v ? -.16 : -.06, duration: 1 }); go(rot, 'y', { y: v ? 0 : -.42, duration: 1 }); vel = 0; onChange(st); await p; if (bk.dead) return; dirty = true; onChange(st);
  }
  function flip(k, v, dur = .8) { const o = { v: book.t[k] }; const b = book; b.tw[k]?.(); b.tw[k] = () => gsap.killTweensOf(o); return go(o, 'v', { v, duration: dur * Math.max(.35, Math.abs(v - o.v)), ease: 'power1.inOut', onUpdate: () => { if (b === book) { book.t[k] = o.v; dirty = true; } } }); }
  function turn(dir) {
    if (!canOpen) return; if (st.open < .5) { if (dir > 0) setOpen(true); return; }
    if (dir > 0 && st.page < st.n - 1) { flip(st.page, 1); st.page++; sound('sayfa'); } else if (dir < 0 && st.page > 0) { st.page--; flip(st.page, 0); sound('sayfa'); } else if (dir < 0) return setOpen(false);
    yukle(); onChange(st);
  }

  /** Kitabı istenen açık sayfaya getirir: kapalıysa açar, aradaki yaprakları art arda çevirir */
  async function sayfaya(k) {
    if (!canOpen || !book) return; const bk = book; k = Math.max(0, Math.min(st.n - 1, k)); if (st.open < .5) await setOpen(true); if (bk !== book || k === st.page) return;
    const ileri = k > st.page, yol = []; for (let i = st.page; i !== k; i += ileri ? 1 : -1) yol.push(ileri ? i : i - 1); st.page = k; yukle(); onChange(st); sound('sayfa');
    yol.forEach((i, s) => { if (still) flip(i, ileri ? 1 : 0); else setTimeout(() => bk === book && (ileri ? i < st.page : i >= st.page) && flip(i, ileri ? 1 : 0, .7), s * 90); });
  }

  /* ---- tutma ve çevirme ---- */
  const px = (e) => { const r = canvas.getBoundingClientRect(); return { x: (e.clientX - r.left) / r.width * 2 - 1, y: (e.clientY - r.top) / r.height * 2 - 1 }; };
  const halfW = () => { const d = cam.position.z, vw = 2 * d * Math.tan(cam.fov * Math.PI / 360) * cam.aspect; return W / (vw / 2); };
  canvas.addEventListener('pointerdown', (e) => {
    if (e.button || !book) return; const p = px(e); canvas.setPointerCapture(e.pointerId); drag = { x: p.x, y: p.y, lx: p.x, moved: 0, mode: st.open > .5 ? 'page' : 'spin', rx: rot.x, ry: rot.y };
    if (drag.mode === 'page') { const right = p.x > 0; drag.k = right ? (st.page < st.n - 1 ? st.page : -1) : st.page - 1; drag.from = right ? 0 : 1; }
  });
  canvas.addEventListener('pointermove', (e) => {
    if (!drag) { const p = px(e); canvas.style.cursor = st.open > .5 ? (Math.abs(p.x) < halfW() ? 'grab' : '') : 'grab'; return; }
    const p = px(e), dx = p.x - drag.x; drag.moved = Math.max(drag.moved, Math.hypot(dx, p.y - drag.y)); if (drag.moved > .015) onHint(false);
    if (drag.mode === 'spin') { vel = (p.x - drag.lx) * 2.2; rot.y = drag.ry + dx * 2.6; rot.x = Math.max(-.7, Math.min(.7, drag.rx + (p.y - drag.y) * 1.1)); dirty = true; canvas.style.cursor = 'grabbing'; }
    else if (drag.k >= 0 && drag.moved > .02) { book.tw[drag.k]?.(); const hw = halfW(), c = Math.max(-1, Math.min(1, (drag.from ? -1 : 1) + dx / hw)); book.t[drag.k] = Math.acos(c) / Math.PI; dirty = true; canvas.style.cursor = 'grabbing'; }
    drag.lx = p.x;
  });
  const end = (e) => {
    if (!drag) return; const d = drag, iptal = e.type === 'pointercancel'; drag = null; canvas.style.cursor = '';
    if (d.mode === 'spin') { if (d.moved < .015 && !iptal) setOpen(true); return; }
    if (d.moved < .02) return iptal ? undefined : turn(d.x > 0 ? 1 : -1); if (d.k < 0) { if (d.from && d.lx - d.x > .2) setOpen(false); return; }
    const t = book.t[d.k], done = d.from ? t < .72 : t > .28; if (done) { st.page += d.from ? -1 : 1; sound('sayfa'); yukle(); } flip(d.k, done ? (d.from ? 0 : 1) : d.from, .7); onChange(st);
  };
  canvas.addEventListener('pointerup', end); canvas.addEventListener('pointercancel', end);

  const t0 = performance.now();
  let sonKare = 0;
  function frame(now) {
    requestAnimationFrame(frame); if (!visible || document.hidden || !book || erken(now, sonKare)) return; sonKare = now; ciz((now - t0) / 1000);
  }
  function ciz(t) {
    if (!drag && Math.abs(vel) > .0005) { rot.y += vel; vel *= .93; dirty = true; }
    const idle = !still && st.open === 0 && !drag, k = 1 - gel; if (!dirty && !idle) return; dirty = false;
    layout(); frameCam(); spin.rotation.set((rot.x + (idle ? Math.sin(t * .9) * .015 : 0)) * k, (rot.y + (idle ? Math.sin(t * .7) * .06 : 0)) * k + don, 0, 'XYZ'); if (idle) spin.position.y += Math.sin(t * 1.1) * .03 * k;
    renderer.render(scene, cam);
  }
  new IntersectionObserver((es) => { visible = es.at(-1).isIntersecting; dirty = true; }).observe(canvas); new ResizeObserver(resize).observe(canvas.parentElement); resize(); requestAnimationFrame(frame);
  return {
    /** İlk çizimden önce: programlar arka planda derlenir, resimler kare kare yüklenir */
    hazirla: () => hazirla(renderer, scene, cam), build, turn, setOpen, sayfaya,
    /** Kitabı düz kapağın yerine oturtup hemen çizer; dönen işlev kitabı kendi duruşuna getirir. pay: yolda ne kadar fazladan dönüp sırtını göstereceği */
    giris(r, fazla = 0) {
      const c = canvas.getBoundingClientRect(); if (still || !book || !r.height || !c.height) { dirty = true; ciz(0); return () => {}; }
      yer = { h: r.height / c.height, x: (r.left + r.width / 2 - c.left - c.width / 2) / r.height, y: -(r.top + r.height / 2 - c.top - c.height / 2) / r.height }; gel = 1; dirty = true; ciz(0);
      const o = { v: 1 }; return () => gsap.to(o, { v: 0, duration: fazla ? 1.5 : 1, ease: 'power3.inOut', onUpdate: () => { gel = o.v; don = Math.sin(Math.PI * o.v) * -fazla; dirty = true; } });
    },
    get state() { return st; }, get yuklu() { return book.maps.filter((m) => m?.isTexture).length; },
    showBack() { if (st.open) return false; const isBack = Math.abs(Math.sin(rot.y / 2)) > .7; go(rot, 'y', { y: isBack ? -.42 : Math.PI - .42, duration: .9, ease: 'power2.inOut', onUpdate: () => { dirty = true; } }); vel = 0; onHint(false); dirty = true; return !isBack; },
    pay(v) { if (v !== pay) { pay = v; dirty = true; } },
    /** Gece: gün ışığı kısılır, sıcak bir okuma ışığı kalır (0 gündüz, 1 gece); sayfalar okunur kalır */
    isik(g) { hemi.color.set('#ffffff').lerp(gecehemi, g); hemi.intensity = 2.35 - g * .75; key.color.set('#fff6e6').lerp(geceisik, g); key.intensity = 1.75 - g * .25; dirty = true; },
    /** Açık kitabın ekrandaki ölçüleri: k birimin piksel karşılığı, w yarım en, d boy, asagi ne kadar aşağıda durduğu */
    olcu() { return { k: canvas.clientHeight / (2 * mesafe(1) * tan), w: W, d: D, asagi: pay / 2 }; },
    /* Büyüteç için: kitap açık ve kıpırtısız mı, ekrandaki nokta açık sayfaların neresi (x: -1 sol kenar, 0 sırt, 1 sağ kenar; y: 0 üst, 1 alt), sayfanın yüklü resmi */
    get sakin() { return !!book && st.open === 1 && !drag && book.t.every((v, k) => Math.abs(v - (k < st.page ? 1 : 0)) < .001); },
    nokta(px_, py_) {
      const c = canvas.getBoundingClientRect(), a = stand.worldToLocal(cam.position.clone()), b = stand.worldToLocal(new THREE.Vector3((px_ - c.left) / c.width * 2 - 1, 1 - (py_ - c.top) / c.height * 2, .5).unproject(cam)).sub(a);
      const kes = (y) => { const s = (y - a.y) / b.y; return { x: (a.x + b.x * s) / W, y: (a.z + b.z * s) / D + .5 }; }, n = kes(book.ust[1]); return n.x < 0 ? kes(book.ust[0]) : n;
    },
    ekran(x, y) { const c = canvas.getBoundingClientRect(), p = stand.localToWorld(new THREE.Vector3(x * W, book.ust[x < 0 ? 0 : 1], (y - .5) * D)).project(cam); return { x: c.left + (p.x + 1) / 2 * c.width, y: c.top + (1 - p.y) / 2 * c.height }; },
    yuz(i) { return book?.maps[i]?.image ?? null; },
    setMotion(on) { still = !on; dirty = true; },
  };
}
