// Bütün 3D sahnelerin ortak hazırlığı. Ekran kartının işi (program derleme, resim yükleme) sayfa kaydırılırken
// yapılırsa sayfa yarım saniye donar; burada küçük parçalara bölünür ve sahne ancak hazır olunca çizilir.
import * as THREE from 'three';
import { ucYok } from './ortak.js';

export { erken } from './zaman.js';

const PARCA = 8; // bir karede en çok bu kadar milisaniye hazırlık yapılır
const nefes = () => new Promise((r) => { const bit = () => { clearTimeout(z); cancelAnimationFrame(k); r(); }, k = requestAnimationFrame(bit), z = setTimeout(bit, 120); });

/** Hazır olana kadar ekrana hiçbir şey çizmeyen çizici; cihaz 3D açamıyorsa sayfa bunu öğrenir ve resimli hali kalır */
export function cizici(ayar) {
  let r; try { r = new THREE.WebGLRenderer(ayar); } catch (h) { ucYok(); throw h; } const ciz = r.render; r.debug.checkShaderErrors = import.meta.env.DEV; // hata sorgusu derlemenin bitmesini bekletir
  // Aynı ölçü yeniden verilince tuval baştan ayrılmaz
  const olcu = r.setSize, oran = r.setPixelRatio; let son = ''; r.setSize = (w, h, stil) => { const k = [w, h, r.getPixelRatio(), stil].join(); if (k !== son) { son = k; olcu.call(r, w, h, stil); } }; r.setPixelRatio = (o) => { if (o !== r.getPixelRatio()) oran.call(r, o); };
  r.userData = { hazir: false, derle: false }; r.render = (...a) => { if (r.userData.derle) r.compile(a[0], a[1]); else if (r.userData.hazir || r.getRenderTarget()) ciz.apply(r, a); };
  return r;
}

/** Ekran kartı verilen işleri bitirene kadar sayfayı kilitlemeden bekler */
async function kuyruk(renderer) {
  const gl = renderer.getContext(), f = gl.fenceSync?.(gl.SYNC_GPU_COMMANDS_COMPLETE, 0); if (!f) return; gl.flush();
  for (const t0 = performance.now(); performance.now() - t0 < 3000 && !gl.isContextLost(); ) { await nefes(); if (gl.getSyncParameter(f, gl.SYNC_STATUS) === gl.SIGNALED) break; }
  gl.deleteSync(f);
}

/** Gölge haritasının kendi programları: sahnedeki her tür için bir tane */
function golgeler(scene) {
  const turler = new Map(), ters = { [THREE.FrontSide]: THREE.BackSide, [THREE.BackSide]: THREE.FrontSide, [THREE.DoubleSide]: THREE.DoubleSide };
  scene.traverse((o) => { if (!o.isMesh || !o.castShadow) return; for (const m of [o.material].flat()) { const kesik = !!m.map && m.alphaTest > 0, ad = [m.side, kesik, !!o.isInstancedMesh].join(); if (turler.has(ad)) continue; const d = new THREE.MeshDepthMaterial({ side: m.shadowSide ?? ters[m.side], map: m.map, alphaTest: m.alphaTest }); turler.set(ad, o.isInstancedMesh ? new THREE.InstancedMesh(o.geometry, d, 1) : new THREE.Mesh(o.geometry, d)); } });
  const s = new THREE.Scene(); for (const m of turler.values()) s.add(m); return s;
}

/** Programları sayfayı kilitlemeden derletir; ara: ekrana değil bir ara yüzeye çizilecekse (gölge gibi) */
function derle(renderer, scene, camera, { ara = false, ana = null } = {}) {
  const h = ara ? new THREE.WebGLRenderTarget(4, 4) : null; if (h) renderer.setRenderTarget(h); const bitti = renderer.compileAsync(scene, camera, ana); if (h) renderer.setRenderTarget(null);
  return Promise.race([bitti, new Promise((r) => setTimeout(r, 6000))]).then(() => h?.dispose());
}

/** Bir işin kullanacağı programları önce yalnız derletir, hazır olunca işi gerçekten yapar */
export async function onceDerle(renderer, is) {
  const u = renderer.userData; u.derle = true; try { is().dispose(); } finally { u.derle = false; }
  for (const t0 = performance.now(); performance.now() - t0 < 6000 && !renderer.info.programs.every((p) => p.isReady()); ) await nefes();
  await kuyruk(renderer); return is();
}

/** Sahneye sonradan eklenen parçayı (ya da bütün sahneyi) hazırlar: programlar arka planda derlenir, resimler kare kare yüklenir */
export async function isit(renderer, scene, camera, kok = scene) {
  const ana = kok === scene ? null : scene, bekle = [derle(renderer, kok, camera, { ana })]; if (renderer.shadowMap.enabled) { await nefes(); bekle.push(derle(renderer, golgeler(kok), camera, { ara: true, ana: scene })); }
  await Promise.all(bekle);
  const resimler = new Set(); kok.traverse((o) => { for (const m of [o.material ?? []].flat()) for (const v of Object.values(m)) if (v?.isTexture && v.version > 0 && v.image) resimler.add(v); });
  await kuyruk(renderer); let bas = performance.now(); const ara = async () => { if (performance.now() - bas > PARCA) { await nefes(); bas = performance.now(); } };
  for (const p of renderer.info.programs) { p.getUniforms(); p.getAttributes(); await ara(); }
  for (const t of resimler) { renderer.initTexture(t); await ara(); }
  await kuyruk(renderer);
}

/** Sahneyi hazırlar ve ilk kareyi daha gösterilmeden çizer: ekran kartı kalan işini burada bitirir, sonra sahne donmadan akar */
export async function hazirla(renderer, scene, camera) {
  await isit(renderer, scene, camera); renderer.userData.hazir = true; renderer.shadowMap.needsUpdate = true; renderer.render(scene, camera); await kuyruk(renderer); renderer.shadowMap.needsUpdate = true;
}
