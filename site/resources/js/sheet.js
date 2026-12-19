// Bükülebilen kâğıt yaprak. Sırt ekseni z, genişlik x, yukarı y.
// t=0 sağda düz, t=1 solda düz.
import * as THREE from 'three';

// Duran sayfanın kenar eğrisi: kitap gövdesi de aynı eğriyle kesilir
export function restCurve(w, gutter, gutterLen, segs = 22) {
  const out = [[0, 0]]; let x = 0, y = 0;
  for (let i = 0; i < segs; i++) { const a = gutter * Math.exp(-(i / segs) / gutterLen); x += Math.cos(a) * w / segs; y += Math.sin(a) * w / segs; out.push([x, y]); }
  return out;
}

export class Sheet {
  constructor({ w, d, front, back, segs = 22, gutter = 0.5, gutterLen = 0.1, curl = 1.1, material }) {
    Object.assign(this, { w, d, segs, gutter, gutterLen, curl, lift: 1 }); // lift: altındaki blok inceldikçe sırt kıvrımı azalır
    const g = this.geo = new THREE.BufferGeometry(), n = segs + 1;
    this.pos = new Float32Array(n * 2 * 3); this.nrm = new Float32Array(n * 2 * 3);
    const uv = [], uvB = [], idx = [];
    for (let r = 0; r < 2; r++) for (let i = 0; i < n; i++) { uv.push(i / segs, 1 - r); uvB.push(1 - i / segs, 1 - r); }
    for (let i = 0; i < segs; i++) idx.push(i, n + i, i + 1, i + 1, n + i, n + i + 1);
    g.setAttribute('position', new THREE.BufferAttribute(this.pos, 3)); g.setAttribute('normal', new THREE.BufferAttribute(this.nrm, 3));
    g.setAttribute('uv', new THREE.Float32BufferAttribute(uv, 2)); g.setIndex(idx);
    const gb = this.geoB = new THREE.BufferGeometry();
    gb.setAttribute('position', g.attributes.position);
    this.nrmB = new Float32Array(n * 2 * 3); gb.setAttribute('normal', new THREE.BufferAttribute(this.nrmB, 3));
    gb.setAttribute('uv', new THREE.Float32BufferAttribute(uvB, 2));
    gb.setIndex(idx.map((_, i) => idx[i - i % 3 + [0, 2, 1][i % 3]]));
    const mk = material || ((map) => new THREE.MeshLambertMaterial({ map }));
    this.group = new THREE.Group();
    this.front = new THREE.Mesh(g, mk(front)); this.back = new THREE.Mesh(gb, mk(back));
    for (const m of [this.front, this.back]) { m.castShadow = m.receiveShadow = true; m.frustumCulled = false; this.group.add(m); }
    this.set(0);
  }
  // grab: kenardan tutulunca sayfanın kıvrılma yönü (-1..1)
  set(t, grab = 1) {
    this.t = t;
    const { w, d, segs, pos, nrm, nrmB } = this, n = segs + 1, th = Math.PI * t, ds = w / segs, sn = Math.sin(th), cs = Math.cos(th);
    let x = 0, y = 0;
    for (let i = 0; i < n; i++) {
      const s = i / segs, a = th + cs * this.gutter * this.lift * Math.exp(-s / this.gutterLen) - this.curl * sn * (s - 0.35) * grab;
      for (let r = 0; r < 2; r++) {
        const k = (r * n + i) * 3; pos[k] = x; pos[k + 1] = y; pos[k + 2] = r ? d / 2 : -d / 2;
        nrm[k] = -Math.sin(a); nrm[k + 1] = Math.cos(a); nrm[k + 2] = 0; nrmB[k] = Math.sin(a); nrmB[k + 1] = -Math.cos(a); nrmB[k + 2] = 0;
      }
      x += Math.cos(a) * ds; y += Math.sin(a) * ds;
    }
    this.geo.attributes.position.needsUpdate = this.geo.attributes.normal.needsUpdate = this.geoB.attributes.normal.needsUpdate = true;
  }
  dispose() { this.geo.dispose(); this.geoB.dispose(); this.front.material.dispose(); this.back.material.dispose(); }
}
