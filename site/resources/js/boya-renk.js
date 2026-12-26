// Boyama atölyesinin renkleri: hazır kutular, çark, gerçek boya gibi karıştırma, renklerin adı ve gruplanması
export const PALET = {
  canli: ['#e8352e', '#f2662b', '#f9992c', '#fdc82f', '#f7ea3b', '#a6cf3a', '#3fae49', '#13a89e', '#29a8e0', '#2268c9', '#4b3fa8', '#8e3fb0', '#d9358f', '#f583b0', '#7a4a2b', '#1f2430'],
  pastel: ['#f7b7b2', '#fbcdb0', '#fde0ac', '#fcf3b4', '#dcedb5', '#bfe3c0', '#b3e2d9', '#b7def0', '#bccdf0', '#c9c1ea', '#dcbfe6', '#f3c1dc', '#f7cfd6', '#e6d5c3', '#d5dbe1', '#fdfaf2'],
  doga: ['#2f5d31', '#4b8b3b', '#7bb24a', '#b4cf66', '#dfe59a', '#e9c46a', '#d98e3f', '#b5562d', '#8a4a2b', '#5c3a24', '#a78b6a', '#d9c7a3', '#8c9b8a', '#7fb7c9', '#bfdfe8', '#e4725c'],
  deniz: ['#0b2e4f', '#114b7a', '#1a73a8', '#2e9cc6', '#63c3dc', '#a5e0e8', '#0f7c7c', '#2fb3a3', '#8fd9c2', '#f3e3c0', '#e6c88e', '#ff8a73', '#ff6f91', '#f9b4a8', '#7a5ea8', '#e9f6f7'],
  gece: ['#0d1330', '#1b2352', '#2d3a7d', '#4a4fa3', '#6b57b5', '#9068c4', '#c08bd8', '#eab8e4', '#ffd97a', '#fff1b8', '#8fb4e8', '#4f7fc4', '#2a5a78', '#3a3550', '#6f6a8a', '#f4f2ff'],
  ten: ['#fbe3d0', '#f5cfb0', '#eab88f', '#d99d70', '#c07f52', '#a1623a', '#7d4727', '#5a321c', '#3a2116', '#f2a69a', '#f7e08c', '#d9a441', '#a8622b', '#6b3d22', '#2a2322', '#9a9ea6'],
};
const s1 = (x) => Math.max(0, Math.min(1, x)), dog = (c) => c <= .04045 ? c / 12.92 : ((c + .055) / 1.055) ** 2.4, ters = (c) => c <= .0031308 ? c * 12.92 : 1.055 * c ** (1 / 2.4) - .055;
export const oku = (h) => [1, 3, 5].map((i) => parseInt(h.slice(i, i + 2), 16) / 255), yaz = (r) => `#${r.map((c) => Math.round(s1(c) * 255).toString(16).padStart(2, '0')).join('')}`;
export const hsl = ([r, g, b]) => { const u = Math.max(r, g, b), a = Math.min(r, g, b), d = u - a, l = (u + a) / 2; return [!d ? 0 : (u === r ? ((g - b) / d + 6) % 6 : u === g ? (b - r) / d + 2 : (r - g) / d + 4) / 6, d ? d / (1 - Math.abs(2 * l - 1)) : 0, l]; };
export const rgb = ([h, s, l]) => [0, 8, 4].map((n) => { const k = (n + h * 12) % 12; return l - s * Math.min(l, 1 - l) * Math.max(-1, Math.min(k - 3, 9 - k, 1)); });
export const lab = (c) => { const [r, g, b] = c.map(dog), l = Math.cbrt(.4122 * r + .5363 * g + .0515 * b), m = Math.cbrt(.2119 * r + .6807 * g + .1074 * b), s = Math.cbrt(.0883 * r + .2817 * g + .63 * b); return [.2105 * l + .7936 * m - .0041 * s, 1.978 * l - 2.4286 * m + .4506 * s, .0259 * l + .7828 * m - .8087 * s]; };
const labdan = ([L, A, B]) => { const l = (L + .3963 * A + .2158 * B) ** 3, m = (L - .1056 * A - .0639 * B) ** 3, s = (L - .0895 * A - 1.2915 * B) ** 3; return [4.0767 * l - 3.3077 * m + .231 * s, -1.2685 * l + 2.6098 * m - .3413 * s, -.0042 * l - .7034 * m + 1.7076 * s].map((c) => s1(ters(s1(c)))); };
/** Üstüne yazılacak yazının rengi */
export const ustu = (c) => lab(c)[0] > .66 ? '#1b2433' : '#fff';
/** Işık değil boya karışımı: sarıyla mavi yeşil, kırmızıyla beyaz pembe olur */
export function karistir(a, b, o) {
  if (o <= 0) return a; if (o >= 1) return b; const A = a.map(dog), B = b.map(dog), g = lab(A.map((x, i) => ters(Math.max(.012, x) ** (1 - o) * Math.max(.012, B[i]) ** o))), p = lab(a), q = lab(b), uc = Math.min(1, 4 * o * (1 - o)), r = Math.hypot(g[1], g[2]);
  // Çarpım renkleri karartıp soldurur; gerçek boyada karışım daha aydınlık ve canlı kalır
  const L = g[0] + (p[0] * (1 - o) + q[0] * o - g[0]) * .4 * uc, k = r < .012 ? 1 : 1 + Math.min(.6, Math.max(0, (Math.hypot(p[1], p[2]) * (1 - o) + Math.hypot(q[1], q[2]) * o) * .78 / r - 1)) * uc; return labdan([L, g[1] * k, g[2] * k]);
}
/** Rengin okunuşu; adlar sırayla kırmızı, turuncu, sarı, yeşil, turkuaz, mavi, mor, pembe, kahverengi, gri, siyah, beyaz */
export function adi(c, m) {
  const ad = m.renk_adlari.split(',').map((x) => x.trim()), [h, s, l] = hsl(c), [L, A, B] = lab(c), don = Math.hypot(A, B); if (l < .09 || L < .24) return ad[10] ?? ''; if (don < .025) return L > .95 ? ad[11] ?? '' : ad[9] ?? '';
  const d = h * 360; let i = d < 14 || d >= 345 ? 0 : d < 42 ? 1 : d < 68 ? 2 : d < 160 ? 3 : d < 192 ? 4 : d < 252 ? 5 : d < 290 ? 6 : 7; if (i < 3 && L < .62 && don < .15 && s < .75) i = 8; if (i === 0 && L > .74) i = 7;
  return `${L > .82 && i !== 2 ? `${m.acik_renk} ` : L < .45 && i !== 8 ? `${m.koyu_renk} ` : ''}${ad[i] ?? ''}`;
}
/** Birbirine yakın renkleri birleştirir. @param l [[renk, ağırlık, ...], …] @return grup listesi: { renk, uye } */
export function kume(l, enCok = 16, yakin = .06) {
  const g = l.map(([c, w], i) => ({ c: lab(c), renk: c, w, uye: [i] }));
  while (g.length > 1) {
    let en = 1e9, p = 0, q = 0; for (let i = 0; i < g.length; i++) for (let j = i + 1; j < g.length; j++) { const d = Math.hypot(...g[i].c.map((x, k) => x - g[j].c[k])); if (d < en) { en = d; p = i; q = j; } }
    if (en > yakin && g.length <= enCok) break; const [a, b] = g[p].w >= g[q].w ? [g[p], g[q]] : [g[q], g[p]]; a.uye.push(...b.uye); a.w += b.w; g.splice(g.indexOf(b), 1);
  }
  return g.sort((a, b) => b.w - a.w);
}
/** Kapak resminin öne çıkan renkleri */
export async function kapaktan(src) {
  const i = new Image(); i.src = src; await i.decode(); const c = document.createElement('canvas'); c.width = 40; c.height = 56; const x = c.getContext('2d', { willReadFrequently: true }); x.drawImage(i, 0, 0, 40, 56); const d = x.getImageData(0, 0, 40, 56).data, say = new Map();
  for (let k = 0; k < d.length; k += 4) { const a = (d[k] >> 4) << 8 | (d[k + 1] >> 4) << 4 | d[k + 2] >> 4, e = say.get(a) ?? [0, 0, 0, 0]; e[0] += d[k]; e[1] += d[k + 1]; e[2] += d[k + 2]; e[3]++; say.set(a, e); }
  const l = [...say.values()].sort((a, b) => b[3] - a[3]).slice(0, 90).map(([r, g, b, n]) => { const q = [r, g, b].map((v) => v / n / 255); return [q, n * (1 + hsl(q)[1])]; });
  return kume(l, 14, .075).map((g) => yaz(g.renk));
}
