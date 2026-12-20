// Kitap inceleyici: kapalıyken çevrilir, açıkken sayfaları tutup çevrilir.
import * as THREE from 'three';
import gsap from 'gsap';
import { Sheet, restCurve } from './sheet.js';

const W = 3, D = 4, B = 0.045, OV = 0.05, GUT = 0.42, GLEN = 0.06;

export function createViewer(canvas, { motion = true, small = false, onChange = () => {}, onHint = () => {}, sound = () => {} }) {
  const renderer = new THREE.WebGLRenderer({ canvas, antialias: true, alpha: true }); renderer.shadowMap.enabled = true; renderer.shadowMap.type = THREE.PCFShadowMap;
  const scene = new THREE.Scene(), cam = new THREE.PerspectiveCamera(24, 1, 1, 60);
  scene.add(new THREE.HemisphereLight('#fff', '#e8edf0', 2.35)); const key = new THREE.DirectionalLight('#fff6e6', 1.75); key.position.set(-2.6, 4.6, 11); key.castShadow = true; key.shadow.mapSize.setScalar(small ? 1024 : 2048);
  Object.assign(key.shadow.camera, { left: -5, right: 5, top: 5, bottom: -5, near: 1, far: 24 }); key.shadow.bias = -0.0005; key.shadow.normalBias = 0.015; scene.add(key);
  const wall = new THREE.Mesh(new THREE.PlaneGeometry(40, 40), new THREE.ShadowMaterial({ opacity: .16, color: '#0b1a2b' })); wall.position.z = -0.62; wall.receiveShadow = true; scene.add(wall);
  // Yaprak düzeninde yukarı y; kitabı izleyene çevirmek için x ekseninde döndürülür
  const spin = new THREE.Group(), stand = new THREE.Group(); stand.rotation.x = Math.PI / 2; spin.add(stand); scene.add(spin);

  const tex = (c) => { const t = new THREE.CanvasTexture(c); t.colorSpace = THREE.SRGBColorSpace; t.anisotropy = 8; return t; }, mat = (o) => new THREE.MeshLambertMaterial(o);
  const edge = (() => { const c = document.createElement('canvas'); c.width = 8; c.height = 64; const x = c.getContext('2d'); for (let i = 0; i < 64; i++) { x.fillStyle = i % 4 < 2 ? '#fdfcf8' : '#dcd7ca'; x.fillRect(0, i, 8, 1); } const t = tex(c); t.wrapS = t.wrapT = THREE.RepeatWrapping; return t; })();

  let book = null, st = { page: 0, n: 0, open: 0 }, still = !motion, dirty = true, visible = true, rot = { x: -.06, y: -.42 }, vel = 0, drag = null, canOpen = true;
  const T = () => book.T;

  function build({ front, back, spine, endp, pages, pageCount, openable = true }) {
    canOpen = openable;
    if (book) { book.sheets.forEach((s) => s.dispose()); stand.clear(); book.trash.forEach((d) => d.dispose()); }
    const T = Math.min(.5, Math.max(.16, pageCount * .0042)), trash = []; // kalınlık sayfa sayısından; ölçü girilirse o kullanılır
    const keep = (o) => (trash.push(o), o), board = keep(mat({ color: spine })), FM = keep(mat({ map: keep(tex(front)) })), BM = keep(mat({ map: keep(tex(back)) }));
    const EP = keep(mat({ map: keep(tex(endp)) })), cw = W + OV, cd = D + OV * 2;
    const boxG = () => keep(new THREE.BoxGeometry(cw, B, cd));
    // Sağ kapak (arka kapak): altta durur
    const bc = new THREE.Mesh(boxG(), [board, board, board, BM, board, board]); bc.position.set(cw / 2, B / 2, 0);
    const uvB = bc.geometry.attributes.uv; for (let i = 12; i < 16; i++) uvB.setXY(i, 1 - uvB.getX(i), 1 - uvB.getY(i));
    // Ön kapak: sırtta menteşeli
    const ch = new THREE.Group(), fc = new THREE.Mesh(boxG(), [board, board, FM, EP, board, board]); fc.position.set(cw / 2, B / 2, 0); ch.add(fc);
    { const u = fc.geometry.attributes.uv; for (let i = 12; i < 16; i++) u.setXY(i, 1 - u.getX(i), 1 - u.getY(i)); }
    const sp = new THREE.Group(), sm = new THREE.Mesh(keep(new THREE.BoxGeometry(T + B * 2, B, cd)), board); sp.add(sm);
    for (const m of [bc, fc, sm]) m.castShadow = m.receiveShadow = true;
    // Sayfa blokları: okunan (sol) ve kalan (sağ)
    const blockMat = keep(mat({ map: edge })); const mk = () => { const m = new THREE.Mesh(new THREE.BufferGeometry(), blockMat); m.castShadow = m.receiveShadow = true; return m; }; const bl = mk(), br = mk();
    stand.add(bc, ch, sp, bl, br);
    const sheets = []; // yaprak k: ön yüz pages[2k], arka yüz pages[2k+1]
    const texs = pages.map((c) => keep(tex(c))); for (let k = 0; k < pages.length / 2; k++) { const s = new Sheet({ w: W, d: D, front: texs[2 * k], back: texs[2 * k + 1], gutter: GUT, gutterLen: GLEN, curl: 1.25, segs: 26 }); stand.add(s.group); sheets.push(s); }
    book = { T, trash, ch, sp, sm, bl, br, sheets, t: sheets.map(() => 0), tw: [], bc, fc, lastL: -1 };
    st = { page: 0, n: sheets.length, open: 0 }; layout(); dirty = true; onChange(st);
  }

  // Blok biçimi, duran sayfanın kıvrımıyla aynı eğriyi izler
  function block(m, side, h, y0) {
    m.geometry.dispose(); if (h < .012) { m.visible = false; return; } m.visible = true;
    const s = new THREE.Shape(), cv = restCurve(W - .02, GUT * lift(h), GLEN), top = cv.at(-1)[1]; s.moveTo(0, y0); cv.forEach(([x, y]) => s.lineTo(side * x, y0 + Math.max(.004, h - top + y) - .005)); s.lineTo(side * cv.at(-1)[0], y0); s.closePath();
    const g = new THREE.ExtrudeGeometry(s, { depth: D - .03, bevelEnabled: false, steps: 1 }); g.translate(0, 0, -D / 2 + .015); const u = g.attributes.uv, p = g.attributes.position; for (let i = 0; i < u.count; i++) u.setXY(i, p.getX(i), (p.getY(i) - y0) / .13); m.geometry = g;
  }
  // Her kare yerleşim: kapak açısı, blok kalınlıkları, yaprak yükseklikleri
  const rise = restCurve(W, GUT, GLEN).at(-1)[1], lift = (h) => Math.min(1, h / rise);
  function layout() {
    const { ch, sp, sm, bl, br, sheets, t, bc } = book, o = st.open, total = T(), read = t.reduce((a, b) => a + b, 0), n = sheets.length;
    const inner = (read / n) * .62 * total, L = o > 0 ? Math.max(inner, 0) : 0, R = total - L; // önizlemede blok yavaş incelir
    const topR = B + R, topL = B + L;
    bc.position.y = B / 2;
    const a = Math.PI * o; ch.rotation.z = a; ch.position.set(0, THREE.MathUtils.lerp(B + total, B, o), 0); // kapalıyken üstte, açıkken solda altta
    sp.rotation.z = -Math.PI / 2 * (1 - o); sp.position.set(THREE.MathUtils.lerp(-B / 2, 0, o), THREE.MathUtils.lerp(B + total / 2, B / 2, o), 0); sm.visible = true;
    const q = Math.round(L * 400); if (q !== book.lastL) { block(br, 1, R, B); block(bl, -1, L, B); book.lastL = q; }
    sheets.forEach((s, k) => { const p = t[k]; s.lift = THREE.MathUtils.lerp(lift(R), lift(L), p); s.set(p, drag?.mode === 'page' ? .6 : 1); s.group.position.y = THREE.MathUtils.lerp(topR - rise * lift(R) + .003 * (n - k), topL - rise * lift(L) + .003 * (k + 1), p); s.group.visible = o > .02 || k === 0; });
    // Kapalıyken kitabın ortası, açıkken sırt merkeze gelir
    stand.position.x = THREE.MathUtils.lerp(-W / 2, 0, o); stand.position.z = -total / 2;
  }

  const size = { w: 1, h: 1 }; let gel = 0, yer = null;
  function resize() { const r = canvas.parentElement.getBoundingClientRect(); size.w = r.width; size.h = r.height; renderer.setPixelRatio(Math.min(devicePixelRatio || 1, 2)); renderer.setSize(r.width, r.height, false); cam.aspect = r.width / r.height; dirty = true; }
  function frameCam() {
    const tan = Math.tan(cam.fov * Math.PI / 360), needW = THREE.MathUtils.lerp(4.3, 6.75, st.open), needH = THREE.MathUtils.lerp(5.1, 4.9, st.open), d = Math.max(needW / (2 * tan * cam.aspect), needH / (2 * tan));
    // gel: 1 iken ön kapak ekrandaki düz kapağın tam üstünde durur, 0'a inerken kitap kendi duruşuna eğilir
    const boy = D + OV * 2, yakin = gel ? boy / (yer.h * 2 * tan) + T() / 2 + B * 2 : 0;
    cam.position.set(0, 0, THREE.MathUtils.lerp(d, yakin, gel)); cam.lookAt(0, 0, 0); cam.updateProjectionMatrix();
    spin.position.x = gel ? gel * (yer.x * boy - OV / 2) : 0; spin.position.y = gel ? gel * yer.y * boy : 0;
  }

  const go = (target, key_, vars) => still ? (Object.assign(target, { [key_]: vars[key_] }), vars.onUpdate?.(), Promise.resolve()) : new Promise((r) => gsap.to(target, { ...vars, overwrite: 'auto', onComplete: r }));
  async function setOpen(v) {
    if (v && !canOpen) return;
    if (v && st.open === 0) sound('kapak');
    if (!v) { for (let k = st.page - 1; k >= 0; k--) flip(k, 0, .35); st.page = 0; onChange(st); }
    onHint(false);
    const p = go(st, 'open', { open: v ? 1 : 0, duration: 1.05, ease: 'power2.inOut', onUpdate: () => { dirty = true; } }); go(rot, 'x', { x: v ? -.16 : -.06, duration: 1 }); go(rot, 'y', { y: v ? 0 : -.42, duration: 1 }); vel = 0; onChange(st); await p; dirty = true; onChange(st);
  }
  function flip(k, v, dur = .8) { const o = { v: book.t[k] }; const b = book; b.tw[k]?.(); b.tw[k] = () => gsap.killTweensOf(o); return go(o, 'v', { v, duration: dur * Math.max(.35, Math.abs(v - o.v)), ease: 'power1.inOut', onUpdate: () => { if (b === book) { book.t[k] = o.v; dirty = true; } } }); }
  function turn(dir) {
    if (st.open < .5) { if (dir > 0) setOpen(true); return; }
    if (dir > 0 && st.page < st.n - 1) { flip(st.page, 1); st.page++; sound('sayfa'); } else if (dir < 0 && st.page > 0) { st.page--; flip(st.page, 0); sound('sayfa'); } else if (dir < 0) return setOpen(false);
    onChange(st);
  }

  /* ---- tutma ve çevirme ---- */
  const px = (e) => { const r = canvas.getBoundingClientRect(); return { x: (e.clientX - r.left) / r.width * 2 - 1, y: (e.clientY - r.top) / r.height * 2 - 1 }; };
  const halfW = () => { const d = cam.position.z, vw = 2 * d * Math.tan(cam.fov * Math.PI / 360) * cam.aspect; return W / (vw / 2); };
  canvas.addEventListener('pointerdown', (e) => {
    if (e.button) return; const p = px(e); canvas.setPointerCapture(e.pointerId); drag = { x: p.x, y: p.y, lx: p.x, moved: 0, mode: st.open > .5 ? 'page' : 'spin', rx: rot.x, ry: rot.y };
    if (drag.mode === 'page') { const right = p.x > 0; drag.k = right ? (st.page < st.n - 1 ? st.page : -1) : st.page - 1; drag.from = right ? 0 : 1; }
  });
  canvas.addEventListener('pointermove', (e) => {
    if (!drag) { const p = px(e); canvas.style.cursor = st.open > .5 ? (Math.abs(p.x) < halfW() ? 'grab' : '') : 'grab'; return; }
    const p = px(e), dx = p.x - drag.x; drag.moved = Math.max(drag.moved, Math.hypot(dx, p.y - drag.y)); if (drag.moved > .015) onHint(false);
    if (drag.mode === 'spin') { vel = (p.x - drag.lx) * 2.2; rot.y = drag.ry + dx * 2.6; rot.x = Math.max(-.7, Math.min(.7, drag.rx + (p.y - drag.y) * 1.1)); dirty = true; canvas.style.cursor = 'grabbing'; }
    else if (drag.k >= 0 && drag.moved > .02) { book.tw[drag.k]?.(); const hw = halfW(), c = Math.max(-1, Math.min(1, (drag.from ? -1 : 1) + dx / hw)); book.t[drag.k] = Math.acos(c) / Math.PI; dirty = true; canvas.style.cursor = 'grabbing'; }
    drag.lx = p.x;
  });
  const end = () => {
    if (!drag) return; const d = drag; drag = null; canvas.style.cursor = '';
    if (d.mode === 'spin') { if (d.moved < .015) setOpen(true); return; }
    if (d.moved < .02) return turn(d.x > 0 ? 1 : -1); if (d.k < 0) { if (d.from && d.lx - d.x > .2) setOpen(false); return; }
    const t = book.t[d.k], done = d.from ? t < .72 : t > .28; if (done) { st.page += d.from ? -1 : 1; sound('sayfa'); } flip(d.k, done ? (d.from ? 0 : 1) : d.from, .7); onChange(st);
  };
  canvas.addEventListener('pointerup', end); canvas.addEventListener('pointercancel', end);

  let raf; const t0 = performance.now();
  function frame(now) {
    raf = requestAnimationFrame(frame); if (!visible || document.hidden || !book) return; ciz((now - t0) / 1000);
  }
  function ciz(t) {
    if (!drag && Math.abs(vel) > .0005) { rot.y += vel; vel *= .93; dirty = true; }
    const idle = !still && st.open === 0 && !drag, k = 1 - gel; if (!dirty && !idle) return; dirty = false;
    layout(); frameCam(); spin.rotation.set((rot.x + (idle ? Math.sin(t * .9) * .015 : 0)) * k, (rot.y + (idle ? Math.sin(t * .7) * .06 : 0)) * k, 0, 'XYZ'); if (idle) spin.position.y += Math.sin(t * 1.1) * .03 * k;
    renderer.render(scene, cam);
  }
  const io = new IntersectionObserver(([e]) => { visible = e.isIntersecting; dirty = true; }); io.observe(canvas); const ro = new ResizeObserver(resize); ro.observe(canvas.parentElement); resize(); raf = requestAnimationFrame(frame);
  // Kitabı düz kapağın yerine oturtup hemen çizer; dönen işlev kitabı kendi duruşuna getirir
  function giris(r) {
    const c = canvas.getBoundingClientRect(); if (still || !book || !r.height || !c.height) { dirty = true; ciz(0); return () => {}; }
    yer = { h: r.height / c.height, x: (r.left + r.width / 2 - c.left - c.width / 2) / r.height, y: -(r.top + r.height / 2 - c.top - c.height / 2) / r.height }; gel = 1; dirty = true; ciz(0);
    const o = { v: 1 }; return () => gsap.to(o, { v: 0, duration: 1, ease: 'power3.inOut', onUpdate: () => { gel = o.v; dirty = true; } });
  }
  return { build, turn, setOpen, giris, get state() { return st; }, showBack() { if (st.open) return false; const isBack = Math.abs(Math.sin(rot.y / 2)) > .7; go(rot, 'y', { y: isBack ? -.42 : Math.PI - .42, duration: .9, ease: 'power2.inOut', onUpdate: () => { dirty = true; } }); vel = 0; onHint(false); dirty = true; return !isBack; }, setMotion(on) { still = !on; dirty = true; }, redraw() { dirty = true; } };
}
