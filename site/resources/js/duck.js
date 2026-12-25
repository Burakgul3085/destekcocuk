// Logodaki banyo ördeğinin 3D hali. Yumuşak hatlar için biçim bir uzaklık
// fonksiyonuyla tanımlanır ve tek parça yüzeye çevrilir (dışarıdan model dosyası yok).
import * as THREE from 'three';
import gsap from 'gsap';

const len = Math.hypot;
const smin = (a, b, k) => { const h = Math.max(k - Math.abs(a - b), 0) / k; return Math.min(a, b) - h * h * k * 0.25; };
const ellip = (x, y, z, rx, ry, rz) => { const k0 = len(x / rx, y / ry, z / rz), k1 = len(x / rx / rx, y / ry / ry, z / rz / rz); return k1 < 1e-6 ? -Math.min(rx, ry, rz) : k0 * (k0 - 1) / k1; };
function cone(px, py, pz, ax, ay, az, bx, by, bz, r1, r2) {
  const dx = bx - ax, dy = by - ay, dz = bz - az, t = Math.min(1, Math.max(0, ((px - ax) * dx + (py - ay) * dy + (pz - az) * dz) / (dx * dx + dy * dy + dz * dz)));
  return len(px - ax - dx * t, py - ay - dy * t, pz - az - dz * t) - (r1 + (r2 - r1) * t);
}

// Surface nets: f < 0 içeride
const yapilan = new Map();
/** Aynı parça bir sayfada bir kez hesaplanır; birkaç sahnedeki ördekler onu paylaşır */
function mesh(f, min, max, step) { const y = yapilan.get(f) ?? new Map(); yapilan.set(f, y); if (!y.has(step)) y.set(step, yuzey(f, min, max, step)); return y.get(step); }
function yuzey(f, min, max, step) {
  const n = [0, 1, 2].map((i) => Math.ceil((max[i] - min[i]) / step) + 1), [nx, ny, nz] = n;
  const v = new Float32Array(nx * ny * nz), id = (i, j, k) => i + nx * (j + ny * k);
  for (let k = 0; k < nz; k++) for (let j = 0; j < ny; j++) for (let i = 0; i < nx; i++) v[id(i, j, k)] = f(min[0] + i * step, min[1] + j * step, min[2] + k * step);
  const cell = new Int32Array(v.length).fill(-1), pos = [], idx = [];
  const corners = []; for (let c = 0; c < 8; c++) corners.push([c & 1, (c >> 1) & 1, c >> 2]);
  const yan = corners.map(([a, b, c]) => id(a, b, c)), edges = []; for (let a = 0; a < 8; a++) for (let b = a + 1; b < 8; b++) if ([1, 2, 4].includes(a ^ b)) edges.push([a, b]);
  for (let k = 0; k < nz - 1; k++) for (let j = 0; j < ny - 1; j++) for (let i = 0; i < nx - 1; i++) {
    // Köşelerin hepsi içeride ya da hepsi dışarıdaysa burada yüzey yoktur
    const o = id(i, j, k); let ic = 0; for (let c = 0; c < 8; c++) if (v[o + yan[c]] < 0) ic++; if (ic === 0 || ic === 8) continue;
    const g = corners.map(([a, b, c]) => v[id(i + a, j + b, k + c)]); let s = [0, 0, 0], m = 0;
    for (const [a, b] of edges) if ((g[a] < 0) !== (g[b] < 0)) { const t = g[a] / (g[a] - g[b]); for (let q = 0; q < 3; q++) s[q] += corners[a][q] + (corners[b][q] - corners[a][q]) * t; m++; }
    if (m) { cell[id(i, j, k)] = pos.length / 3; pos.push(min[0] + (i + s[0] / m) * step, min[1] + (j + s[1] / m) * step, min[2] + (k + s[2] / m) * step); }
  }
  const quad = (a, b, c, d, flip) => flip ? idx.push(a, c, b, a, d, c) : idx.push(a, b, c, a, c, d);
  for (let k = 1; k < nz - 1; k++) for (let j = 1; j < ny - 1; j++) for (let i = 1; i < nx - 1; i++) {
    const o = v[id(i, j, k)] < 0;
    if (o !== v[id(i + 1, j, k)] < 0) quad(cell[id(i, j - 1, k - 1)], cell[id(i, j, k - 1)], cell[id(i, j, k)], cell[id(i, j - 1, k)], !o);
    if (o !== v[id(i, j + 1, k)] < 0) quad(cell[id(i - 1, j, k - 1)], cell[id(i - 1, j, k)], cell[id(i, j, k)], cell[id(i, j, k - 1)], !o);
    if (o !== v[id(i, j, k + 1)] < 0) quad(cell[id(i - 1, j - 1, k)], cell[id(i, j - 1, k)], cell[id(i, j, k)], cell[id(i - 1, j, k)], !o);
  }
  const g = new THREE.BufferGeometry(); g.setAttribute('position', new THREE.Float32BufferAttribute(pos, 3)); g.setIndex(idx);
  // Normaller fonksiyonun eğiminden: ağ seyrek olsa da yüzey pürüzsüz görünür
  const nrm = new Float32Array(pos.length), e = step * 0.5;
  for (let i = 0; i < pos.length; i += 3) {
    const [x, y, z] = [pos[i], pos[i + 1], pos[i + 2]];
    const a = f(x + e, y, z) - f(x - e, y, z), b = f(x, y + e, z) - f(x, y - e, z), c = f(x, y, z + e) - f(x, y, z - e), l = len(a, b, c) || 1;
    nrm[i] = a / l; nrm[i + 1] = b / l; nrm[i + 2] = c / l;
  }
  g.setAttribute('normal', new THREE.BufferAttribute(nrm, 3));
  return g;
}

// Ördek +x yönüne bakar; taban y=0
const HEAD = [0.5, 1.5, 0];
const body = (x, y, z) => {
  let d = ellip(x + 0.02, y - 0.52, z, 1.06, 0.6, 0.76);
  d = smin(d, ellip(x - 0.52, y - 0.62, z, 0.56, 0.52, 0.6), 0.3);
  d = smin(d, cone(x, y, z, -0.62, 0.66, 0, -1.2, 1.3, 0, 0.36, 0.05), 0.34);
  d = smin(d, len(x - HEAD[0], y - HEAD[1], z) - 0.6, 0.26);
  return Math.max(d, -(y - 0.02) - 0.0);
};
const beakTop = (x, y, z) => { let d = ellip(x - 0.08, y + 0.02, z, 0.26, 0.15, 0.24); d = smin(d, ellip(x - 0.34, y - 0.07, z, 0.2, 0.07, 0.24), 0.16); return d; };
const beakLow = (x, y, z) => ellip(x - 0.16, y + 0.1, z, 0.22, 0.07, 0.18);
const wing = (x, y, z) => smin(ellip(x + 0.28, y, z, 0.42, 0.27, 0.1), cone(x, y, z, -0.5, 0.04, 0, -0.82, 0.24, 0, 0.12, 0.03), 0.18);

export function makeDuck({ detail = 1, env = null } = {}) {
  const st = 0.062 / detail;
  const rubber = (color, rough = 0.42) => new THREE.MeshPhysicalMaterial({ color, roughness: rough, clearcoat: 0.3, clearcoatRoughness: 0.4, envMap: env, envMapIntensity: 0.22 });
  const yellow = rubber('#FBAA00'), orange = rubber('#F24E06'), wingM = rubber('#F79C00');
  const root = new THREE.Group(), rig = new THREE.Group(); root.add(rig);
  const add = (geo, mat, parent) => { const m = new THREE.Mesh(geo, mat); m.castShadow = true; m.receiveShadow = true; parent.add(m); return m; };
  add(mesh(body, [-1.45, -0.1, -0.95], [1.25, 2.25, 0.95], st), yellow, rig);

  // Yüz, küre biçimli başın merkezinde döner: bakış yönü değişse de ek yeri görünmez
  const face = new THREE.Group(); face.position.set(...HEAD); rig.add(face);
  const bt = add(mesh(beakTop, [-0.3, -0.3, -0.36], [0.64, 0.26, 0.36], 0.04 / detail), orange, face); bt.position.set(0.55, -0.1, 0);
  const jaw = new THREE.Group(); jaw.position.set(0.5, -0.14, 0); face.add(jaw);
  const bl = add(mesh(beakLow, [-0.14, -0.26, -0.26], [0.46, 0.06, 0.26], 0.04 / detail), rubber('#E24E05'), jaw); bl.position.set(0.04, 0, 0);
  const ink = new THREE.MeshPhysicalMaterial({ color: '#10151f', roughness: 0.15, clearcoat: 1, envMap: env });
  const eyes = [1, -1].map((s) => {
    const g = new THREE.Group(), a = 0.62 * s, b = 0.22;
    g.position.set(Math.cos(a) * Math.cos(b) * 0.585, Math.sin(b) * 0.6, Math.sin(a) * Math.cos(b) * 0.585);
    g.rotation.y = -a; face.add(g);
    const e = new THREE.Mesh(new THREE.SphereGeometry(1, 20, 16), ink); e.scale.set(0.045, 0.125, 0.092); g.add(e);
    const w = new THREE.Mesh(new THREE.SphereGeometry(0.026, 10, 8), new THREE.MeshBasicMaterial({ color: '#fff' })); w.position.set(0.042, 0.05, -0.028); g.add(w);
    return g;
  });
  const wg = mesh(wing, [-1, -0.36, -0.2], [0.24, 0.4, 0.2], 0.045 / detail);
  const wings = [1, -1].map((s) => { const g = new THREE.Group(); g.position.set(0.18, 0.72, 0.7 * s); g.rotation.y = 0.12 * s; rig.add(g); add(wg, wingM, g); return g; });

  const api = {
    root, rig, face,
    look(yaw, pitch) { face.rotation.y = yaw; face.rotation.z = pitch; },
    blink() { gsap.fromTo(eyes.map((e) => e.scale), { y: 1 }, { y: 0.08, duration: 0.07, yoyo: true, repeat: 1 }); },
    quack() { return gsap.timeline().to(jaw.rotation, { z: -0.42, duration: 0.09, yoyo: true, repeat: 3 }).to(rig.scale, { y: 1.05, x: 0.97, duration: 0.09, yoyo: true, repeat: 3 }, 0); },
    hop(h = 0.5) {
      return gsap.timeline()
        .to(rig.scale, { y: 0.82, x: 1.09, z: 1.09, duration: 0.12 })
        .to(rig.position, { y: h, duration: 0.24, ease: 'power2.out' }).to(rig.scale, { y: 1.08, x: 0.95, z: 0.95, duration: 0.18 }, '<')
        .to(rig.position, { y: 0, duration: 0.22, ease: 'power2.in' }).to(rig.scale, { y: 0.86, x: 1.07, z: 1.07, duration: 0.08 })
        .to(rig.scale, { y: 1, x: 1, z: 1, duration: 0.4, ease: 'elastic.out(1,.5)' });
    },
    flap(n = 3) { const t = gsap.timeline(); wings.forEach((w, i) => t.to(w.rotation, { x: (i ? 1 : -1) * 0.95, duration: 0.1, yoyo: true, repeat: n * 2 - 1, ease: 'sine.inOut' }, 0)); return t; },
    wave() { return gsap.timeline().to(wings[0].rotation, { x: -1.5, z: -0.5, duration: 0.25, ease: 'back.out' }).to(wings[0].rotation, { z: 0.25, duration: 0.16, yoyo: true, repeat: 5, ease: 'sine.inOut' }).to(wings[0].rotation, { x: 0, z: 0, duration: 0.3 }); },
  };
  return api;
}
