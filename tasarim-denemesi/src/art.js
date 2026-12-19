// Katmanlı kâğıt çizimleri. Her parça { w, h, layers:[{d, s}] }:
// d = kâğıdın alttakinden yüksekliği (gölge boyu), 0 = kâğıda basılı ayrıntı.
// Görseller tools/pisir.mjs ile bir kez işlenir, sitede hazır resim olarak açılır.
export const T = { // açıktan koyuya tonlar
  green: ['#D5E36F', '#9FC653', '#5FA655', '#2E7F50', '#1A5A43'], fresh: ['#E6EE9C', '#BBD95F', '#86BF55', '#4C9C56', '#2B7350'],
  teal: ['#C5EAE7', '#80CDD2', '#3DA5B8', '#1F7A94', '#135871'], coral: ['#FFD3BD', '#FFA58B', '#F4705A', '#CF4739', '#9A302E'],
  sun: ['#FFF0BC', '#FFD95C', '#FFB900', '#F08A00', '#B96200'], plum: ['#DCC3E8', '#AC80C1', '#7C4C8F', '#56326B', '#38204B'],
  night: ['#8FA3DB', '#5670B7', '#364B86', '#253565', '#172146'], wood: ['#E3B57C', '#C58A4B', '#9C6230', '#74451E', '#4F2D13'],
  snow: ['#FFFFFF', '#F3F6F7', '#DDE7EB', '#BFD0D8', '#9DB3BF'], rose: ['#FFE0DA', '#FBBDB6', '#F2918C', '#D9656A', '#A9434F'],
  sand: ['#FFF3D6', '#F8E0AC', '#EBC67E', '#CFA054', '#A0763A'], fox: ['#FFC08A', '#FF9A4D', '#F57A22', '#D65B12', '#A43F0A'],
};
export const C = { ink: '#141C2B', white: '#FFFFFF', duck: '#FFB900', duckDark: '#F29A00', beak: '#FF6B12' };
export const rng = (s) => () => { s |= 0; s = s + 0x6D2B79F5 | 0; let t = Math.imul(s ^ s >>> 15, 1 | s); t = t + Math.imul(t ^ t >>> 7, 61 | t) ^ t; return ((t ^ t >>> 14) >>> 0) / 4294967296; };
const r1 = (n) => Math.round(n * 10) / 10;
export const L = (d, s) => ({ d, s });
export const piece = (w, h, ...layers) => ({ w, h, layers: layers.flat(9).filter(Boolean) });
export const wrapSvg = (w, h, s) => `<svg xmlns="http://www.w3.org/2000/svg" width="${w}" height="${h}" viewBox="0 0 ${w} ${h}">${s}</svg>`;
export const wrap = (a) => wrapSvg(a.w, a.h, a.layers.map((l) => l.s).join(''));

const path = (d, f, o = '') => `<path d="${d}" fill="${f}" ${o}/>`;
const line = (d, c, w, o = '') => `<path d="${d}" fill="none" stroke="${c}" stroke-width="${w}" stroke-linecap="round" stroke-linejoin="round" ${o}/>`;
const circ = (x, y, r, f, o = '') => `<circle cx="${r1(x)}" cy="${r1(y)}" r="${r1(r)}" fill="${f}" ${o}/>`;
const ell = (x, y, a, b, f, o = '') => `<ellipse cx="${r1(x)}" cy="${r1(y)}" rx="${r1(a)}" ry="${r1(b)}" fill="${f}" ${o}/>`;
const rect = (x, y, w, h, f, r = 0, o = '') => `<rect x="${r1(x)}" y="${r1(y)}" width="${r1(w)}" height="${r1(h)}" rx="${r}" fill="${f}" ${o}/>`;
const g = (s, t) => `<g transform="${t}">${s}</g>`;

// Noktalardan yumuşak eğri
export function smooth(p, closed = true) {
  const n = p.length, at = (i) => closed ? p[(i + n) % n] : p[Math.max(0, Math.min(n - 1, i))]; let s = `M${r1(p[0][0])} ${r1(p[0][1])}`;
  for (let i = 0; i < (closed ? n : n - 1); i++) { const [a, b, c, d] = [at(i - 1), at(i), at(i + 1), at(i + 2)]; s += `C${r1(b[0] + (c[0] - a[0]) / 6)} ${r1(b[1] + (c[1] - a[1]) / 6)} ${r1(c[0] - (d[0] - b[0]) / 6)} ${r1(c[1] - (d[1] - b[1]) / 6)} ${r1(c[0])} ${r1(c[1])}`; }
  return s + (closed ? 'Z' : '');
}
export function blob(cx, cy, rx, ry, { n = 14, amp = .07, seed = 1 } = {}) {
  const r = rng(seed), a0 = r() * 6, p = [];
  for (let i = 0; i < n; i++) { const a = a0 + i / n * Math.PI * 2, k = 1 + (r() - .5) * 2 * amp; p.push([cx + Math.cos(a) * rx * k, cy + Math.sin(a) * ry * k]); }
  return smooth(p);
}
// İç içe geçen kâğıt halkaları: yapraklık, gölet, güneş hep bundan
export const nest = (cx, cy, rx, ry, cols, { d = 7, shrink = .2, dx = -.05, dy = -.08, amp = .07, seed = 1, n = 14 } = {}) =>
  cols.map((c, i) => L(d, path(blob(cx + dx * rx * i, cy + dy * ry * i, rx * (1 - shrink * i), ry * (1 - shrink * i), { amp, seed: seed + i, n }), c)));
export const ridge = (w, h, y, amp, seed, freq = 3, step = 40) => {
  const r = rng(seed), ph = [r() * 6, r() * 6, r() * 6], p = [];
  for (let x = 0; x <= w + step; x += step) { const t = x / w * Math.PI * 2; p.push([x, y - amp * (Math.sin(t * freq * .5 + ph[0]) * .6 + Math.sin(t * freq + ph[1]) * .3 + Math.sin(t * freq * 2.1 + ph[2]) * .1)]); }
  return smooth(p, false) + `L${w + step} ${h}L0 ${h}Z`;
};
const leaf = (x, y, s, rot, f, vein) => g(path('M0 0C13-14 13-36 0-54C-13-36-13-14 0 0Z', f) + (vein ? line('M0-4V-42', vein, 1.6, 'opacity=".45"') : ''), `translate(${r1(x)} ${r1(y)}) rotate(${r1(rot)}) scale(${r1(s * 10) / 10})`);

/* ---------- gök ---------- */
export function sun() {
  let a = '', b = '';
  for (let i = 0; i < 20; i++) { a += g(path('M-17-126L0-196L17-126Z', i % 2 ? T.sun[3] : T.coral[2]), `translate(200 200) rotate(${i * 18})`); b += g(path('M-13-118L0-164L13-118Z', T.sun[2]), `translate(200 200) rotate(${i * 18 + 9})`); }
  return piece(400, 400, L(5, a), L(6, b), L(8, circ(200, 200, 124, T.sun[2])), L(7, circ(200, 200, 102, T.sun[1])), L(6, circ(200, 200, 78, '#FFE58A')), L(4, circ(200, 200, 52, T.sun[0])));
}
export function moon() {
  const c = (r, o) => `M${200 + r * .34} ${200 - r * .94}A${r} ${r} 0 1 0 ${200 + r * .94} ${200 + r * .34}A${r * .84 + o} ${r * .84 + o} 0 1 1 ${200 + r * .34} ${200 - r * .94}Z`;
  return piece(400, 400, L(9, path(c(190, 0), T.sun[1])), L(7, g(path(c(168, 6), '#FFE79A'), 'translate(-2 4)')), L(5, g(path(c(140, 12), T.sun[0]), 'translate(-8 8)')),
    L(2, circ(96, 196, 13, '#F4D169') + circ(128, 276, 20, '#F4D169') + circ(196, 330, 11, '#F4D169') + circ(84, 250, 8, '#F4D169')));
}
export function star(c = T.sun) {
  const s = (k) => { let d = ''; for (let i = 0; i < 10; i++) { const a = -Math.PI / 2 + i * Math.PI / 5, r = (i % 2 ? 42 : 88) * k; d += `${i ? 'L' : 'M'}${r1(100 + Math.cos(a) * r)} ${r1(100 + Math.sin(a) * r)}`; } return d + 'Z'; };
  const j = (f) => `stroke="${f}" stroke-width="9" stroke-linejoin="round"`;
  return piece(200, 200, L(6, path(s(1), c[1], j(c[1]))), L(5, path(s(.62), c[0], j(c[0]))));
}
export function cloud(seed = 1, cols = [T.snow[2], T.snow[1], T.snow[0]]) {
  const r = rng(seed * 7), k = [[.15, .7, .13], [.32, .52, .19], [.51, .42, .24], [.7, .54, .19], [.86, .71, .13]].map(([x, y, s]) => [x * 560, y * 240 + (r() - .5) * 16, s * 400]);
  const one = (col, s, dy, b, i) => `<clipPath id="k${seed}${i}"><rect x="-50" y="-50" width="700" height="${b + 50}"/></clipPath><g clip-path="url(#k${seed}${i})">${k.map(([x, y, q]) => circ(x, y + dy, q * s, col)).join('')}${rect(k[0][0], 140 + dy, k[4][0] - k[0][0], 100, col)}</g>`;
  return piece(560, 232, L(8, one(cols[0], 1, 4, 226, 0)), L(7, one(cols[1], .82, 18, 218, 1)), L(6, one(cols[2], .6, 36, 210, 2)));
}

/* ---------- toprak ---------- */
export function hills(cols = T.green, seed = 3) {
  const w = 1800, h = 460, o = [];
  [[150, 70, 1], [205, 66, 0], [248, 58, 2], [300, 50, 1], [346, 42, 3], [394, 30, 2]].forEach(([y, a, c], i) => o.push(L(11, path(ridge(w, h, y, a, seed + i * 5, 3 + (i % 3)), cols[c]))));
  const r = rng(seed + 9); let t = '';
  for (let i = 0; i < 26; i++) { const x = 30 + r() * 1740, y = 330 + r() * 100, s = .5 + r() * .5; t += leaf(x, y, s, -24, cols[4]) + leaf(x + 12, y + 2, s * .8, 12, cols[3]); }
  return piece(w, h, o, L(3, t));
}
const trunk = (x, top, bot, w, c) => L(6, path(`M${x - w * .5} ${bot}C${x - w * .34} ${bot - 70} ${x - w * .3} ${top + 80} ${x - w * .26} ${top}H${x + w * .26}C${x + w * .3} ${top + 80} ${x + w * .34} ${bot - 70} ${x + w * .5} ${bot}Z`, c[3]));
const bark = (x, top, bot, w, c) => L(0, [[-.12, .1, .8], [.08, .3, .95], [.18, .05, .5]].map(([dx, a, b]) => line(`M${x + dx * w} ${top + (bot - top) * a}V${top + (bot - top) * b}`, c[2], 3, 'opacity=".8"')).join(''));
const scatter = (cx, cy, rx, ry, n, cols, seed, s = .62) => { const r = rng(seed); let o = ''; for (let i = 0; i < n; i++) { const a = r() * 6.28, q = Math.sqrt(r()) * .86; o += leaf(cx + Math.cos(a) * rx * q, cy + Math.sin(a) * ry * q + 16, s * (.7 + r() * .6), r() * 90 - 45, cols[Math.floor(r() * cols.length)], '#fff'); } return o; };
export function roundTree(c = T.green, seed = 2) {
  return piece(440, 640, trunk(220, 330, 640, 84, T.wood), bark(220, 330, 640, 84, T.wood), L(5, path('M214 452L120 352L132 342L224 420ZM226 470L318 366L306 356L218 440Z', T.wood[3])),
    nest(220, 214, 196, 196, [c[4], c[3], c[2], c[1]], { seed, shrink: .17, d: 11, amp: .08, dy: -.07 }), L(4, scatter(206, 200, 160, 150, 15, [c[0], c[1], c[0]], seed + 4)));
}
export function pine(c = T.green) {
  const tier = (y, w, h, f) => { const n = 7; let d = `M220 ${y}L${220 + w} ${y + h}`; for (let i = 0; i < n; i++) { const x0 = 220 + w - i * 2 * w / n, x1 = x0 - 2 * w / n; d += `Q${r1((x0 + x1) / 2)} ${y + h + 30} ${r1(x1)} ${y + h}`; } return path(d + 'Z', f, `stroke="${f}" stroke-width="8" stroke-linejoin="round"`); };
  const o = [trunk(220, 500, 680, 56, T.wood)];
  [[350, 186, 250], [262, 160, 220], [176, 132, 190], [98, 102, 160], [30, 70, 130]].forEach(([y, w, h], i) => o.push(L(10, tier(y, w, h, c[[4, 3, 4, 3, 2][i]])), L(4, g(tier(y + 8, w * .6, h * .6, c[[3, 2, 3, 2, 1][i]]), `translate(${-w * .07} 0)`))));
  return piece(440, 680, o);
}
// Yaş ağacı: gövdesinde kapı ve pencere olan ev-ağaç; boyu yaşla uzar
export function ageTree(label, height, c, seed) {
  const w = 500, ch = Math.min(410, height * .66), cy = 14 + ch / 2, tt = ch * .72;
  const win = (x, y) => circ(x, y, 17, T.wood[4]) + circ(x, y, 12.5, T.sun[1]) + line(`M${x - 12} ${y}H${x + 12}M${x} ${y - 12}V${y + 12}`, T.wood[4], 3);
  return piece(w, height, trunk(250, tt, height, height > 600 ? 130 : 112, T.wood), bark(250, tt, height, 96, T.wood),
    L(3, path(`M222 ${height}V${height - 46}A28 28 0 0 1 278 ${height - 46}V${height}Z`, c[3]) + (height > 600 ? win(250, height - 118) : '')), L(0, circ(268, height - 28, 4, T.sun[1])),
    nest(250, cy, 222, ch / 2, [c[4], c[3], c[2], c[1]], { seed, shrink: .14, d: 12, amp: .06, dy: -.03, dx: -.02 }), L(4, scatter(250, cy - 10, 190, ch * .42, 16, [c[0], c[2], c[0]], seed + 3, .7)),
    L(7, circ(250, cy - 6, 92, C.white)), L(4, circ(250, cy - 6, 80, T.sun[0])), { ...L(0, ''), text: { label, x: 250, y: cy - 6, size: label.length > 3 ? 62 : 74, color: C.ink } });
}
export function bush(c = T.green, seed = 5) { return piece(420, 210, nest(210, 160, 200, 140, [c[4], c[3], c[2]], { seed, shrink: .2, d: 9, amp: .12, dy: .05, n: 11 }), L(3, scatter(200, 130, 140, 70, 9, [c[0], c[1]], seed, .55))); }
export function reeds() {
  let a = '', b = '', c = '';
  [[70, 70, -9], [120, 26, 1], [178, 56, 8], [226, 104, 14]].forEach(([x, y, r]) => { const t = `rotate(${r} ${x} 420)`; a += g(rect(x - 3.5, y + 40, 7, 360 - y, T.green[4]), t); b += g(rect(x - 15, y, 30, 100, T.wood[3], 15) + rect(x - 2.5, y - 24, 5, 30, T.wood[2], 2), t); c += g(rect(x - 9, y + 8, 9, 78, T.wood[2], 4), t); });
  return piece(310, 420, L(3, a), L(6, b), L(2, c), L(7, path('M24 420C34 310 2 240 14 180C56 250 66 330 68 420ZM210 420C216 340 254 270 292 236C286 310 262 370 250 420Z', T.green[3])), L(6, path('M112 420C104 310 140 220 178 160C184 260 164 340 152 420Z', T.green[2])));
}
export function grass(c = T.green, seed = 4) {
  const w = 900, h = 150, mk = (base, hh, sd) => { const r = rng(sd); let d = `M0 ${h}`; for (let x = 0; x < w; x += 22) { const t = base - r() * hh, k = (r() - .5) * 16; d += `L${x} ${base + 18}Q${r1(x + 6 + k * .3)} ${r1((t + base) / 2)} ${r1(x + 11 + k)} ${r1(t)}Q${r1(x + 14 + k * .2)} ${r1((t + base) / 2)} ${x + 22} ${base + 18}`; } return d + `L${w} ${h}Z`; };
  return piece(w, h, L(6, path(mk(64, 50, seed), c[3])), L(6, path(mk(90, 44, seed + 1), c[2])), L(5, path(mk(116, 32, seed + 2), c[1])));
}
export function flowers(cs = [T.coral, T.sun, T.plum, T.rose], seed = 2) {
  const o = [];
  [[66, 96], [160, 50], [256, 104], [344, 62]].forEach(([x, y], i) => {
    const c = cs[i % cs.length], p = (n, s, f, k) => { let q = ''; for (let j = 0; j < n; j++) q += g(path('M0 0C15-9 17-32 0-40C-17-32-15-9 0 0Z', f), `translate(${x} ${y}) rotate(${j * 360 / n + k}) scale(${s})`); return q; };
    o.push(L(3, line(`M${x} 300C${x + 8} 220 ${x - 6} 160 ${x} ${y}`, T.green[4], 7) + leaf(x, 250, 1, 52, T.green[3], '#fff') + leaf(x, 222, .9, -50, T.green[2], '#fff')), L(5, p(9, 1.15, c[2], seed)), L(4, p(9, .74, c[1], 20)), L(3, circ(x, y, 11, i === 1 ? T.wood[3] : T.sun[1])));
  });
  return piece(410, 300, o);
}
export function mushroom(c = T.coral) {
  return piece(260, 260, L(5, path('M96 260C106 210 102 170 94 130H166C158 170 154 210 164 260Z', T.sand[0])), L(3, path('M84 140C100 160 160 160 176 140L166 124H94Z', T.sand[1])), L(9, path('M14 138C10 60 70 12 130 12C190 12 250 60 246 138C210 156 50 156 14 138Z', c[2])), L(6, path('M34 120C36 64 82 30 128 30C150 30 172 36 188 48C140 50 70 70 34 120Z', c[1])), L(4, circ(86, 84, 17, C.white) + circ(150, 56, 13, C.white) + circ(178, 104, 19, C.white) + circ(122, 116, 11, C.white)));
}
// Ön plan çerçevesi: köşeden uzanan büyük yapraklar
export function branch(c = T.green, seed = 1) {
  const r = rng(seed), mk = (n, s, f, dd) => {
    let q = '';
    for (let i = 0; i < n; i++) { const t = (i + .4) / n, x = t * 560, y = 560 - 310 * Math.pow(t, .8); q += g(path('M0 0C46-26 60-112 0-178C-60-112-46-26 0 0Z', f) + line('M0-10V-150', c[0], 3, 'opacity=".35"'), `translate(${r1(x)} ${r1(y)}) rotate(${r1((i % 2 ? 108 : -6) + r() * 26)}) scale(${r1(s * (.85 + r() * .4) * 10) / 10})`); }
    return L(dd, q);
  };
  return piece(820, 760, L(6, line('M0 560C130 470 330 330 600 250', c[4], 14)), mk(8, 1.2, c[3], 12), mk(7, 1, c[2], 11), mk(5, .8, c[1], 9));
}

/* ---------- kasaba ---------- */
function house(x, base, w, h, c, roofC, kind, seed) {
  const t = base - h, r = rng(seed), o = [], trim = T.snow[0]; let tex = '';
  for (let i = 0; i < h / 15 - 1; i++) tex += line(`M${x + 4} ${t + 12 + i * 15}H${x + w - 4}`, c[3], 1.3, 'opacity=".28"');
  o.push(L(9, rect(x, t, w, h, c[2])), L(0, tex));
  if (kind === 0) o.push(L(3, rect(x + w * .7, t - w * .5, 16, w * .42, T.wood[3])), L(10, path(`M${x - 20} ${t + 8}L${x + w / 2} ${t - w * .66}L${x + w + 20} ${t + 8}Z`, roofC[3])), L(5, path(`M${x - 2} ${t + 2}L${x + w / 2} ${t - w * .52}L${x + w + 2} ${t + 2}Z`, roofC[2])), L(3, circ(x + w / 2, t - w * .18, 13, trim)), L(0, circ(x + w / 2, t - w * .18, 8.5, T.sun[1])));
  if (kind === 1) o.push(L(10, path(`M${x - 9} ${t + 8}V${t - 22}H${x + w * .2}V${t - 46}H${x + w * .34}V${t - 70}H${x + w * .66}V${t - 46}H${x + w * .8}V${t - 22}H${x + w + 9}V${t + 8}Z`, roofC[3])), L(4, rect(x - 9, t - 8, w + 18, 12, roofC[1])), L(3, circ(x + w / 2, t - 36, 15, trim)), L(0, line(`M${x + w / 2} ${t - 36}v-9M${x + w / 2} ${t - 36}h6`, C.ink, 2.4)));
  if (kind === 2) o.push(L(3, line(`M${x + w / 2} ${t - w * .5}v-44`, C.ink, 4) + path(`M${x + w / 2} ${t - w * .5 - 44}l34 10l-34 12Z`, T.coral[2])), L(10, path(`M${x - 12} ${t + 8}C${x - 6} ${t - w * .74} ${x + w + 6} ${t - w * .74} ${x + w + 12} ${t + 8}Z`, roofC[3])), L(5, path(`M${x + 6} ${t + 4}C${x + 14} ${t - w * .56} ${x + w - 14} ${t - w * .56} ${x + w - 6} ${t + 4}Z`, roofC[2])), L(4, rect(x - 12, t, w + 24, 10, roofC[1], 3)));
  const cols = w > 135 ? 3 : 2, gap = w / cols, rows = Math.floor((h - 96) / 70); let a = '', b = '', sh = '', fl = '';
  for (let k = 0; k < rows; k++) for (let i = 0; i < cols; i++) {
    const wx = x + gap * (i + .5), wy = t + 24 + k * 70, lit = r() > .35;
    a += rect(wx - 17, wy - 2, 34, 46, trim, 4);
    b += rect(wx - 13, wy + 2, 26, 38, lit ? T.sun[1] : T.teal[3], 2) + path(`M${wx - 13} ${wy + 2}h26v9q-13 8-26 0Z`, lit ? T.sun[0] : T.teal[2]) + line(`M${wx} ${wy + 3}V${wy + 39}M${wx - 12} ${wy + 24}H${wx + 12}`, trim, 2.6);
    if (r() > .55 && gap > 52) sh += rect(wx - 26, wy - 1, 8, 43, roofC[3], 2) + rect(wx + 18, wy - 1, 8, 43, roofC[3], 2);
    if (r() > .5) fl += rect(wx - 19, wy + 41, 38, 9, T.wood[3], 2) + [-12, -4, 4, 12].map((q, j) => circ(wx + q, wy + 39, 5.4, [T.coral[2], T.sun[1], T.rose[2], T.green[2]][(j + k + i) % 4])).join('');
  }
  const dx = x + w / 2;
  o.push(L(3, a), L(0, b), L(3, sh), L(4, fl), L(4, path(`M${dx - 25} ${base}V${base - 50}a25 25 0 0 1 50 0V${base}Z`, trim)), L(0, path(`M${dx - 19} ${base}V${base - 49}a19 19 0 0 1 38 0V${base}Z`, roofC[3]) + circ(dx + 11, base - 28, 3.4, T.sun[1])));
  if (w > 118) { let q = ''; const n = 6, ww = w * .78 / n; for (let i = 0; i < n; i++) q += path(`M${r1(dx - w * .39 + i * ww)} ${base - 92}h${r1(ww)}v18a${r1(ww / 2)} ${r1(ww / 2)} 0 0 1-${r1(ww)} 0Z`, i % 2 ? trim : roofC[2]); o.push(L(7, q)); }
  return o;
}
const ivory = T.snow.map((c, i) => i === 2 ? '#F6EEDD' : c);
export const townLeft = () => piece(720, 640, house(566, 640, 124, 250, T.rose, T.plum, 0, 4), house(36, 640, 158, 360, T.coral, T.wood, 0, 1), house(214, 640, 128, 470, T.sun, T.coral, 1, 2), house(358, 640, 186, 310, ivory, T.teal, 2, 3));
export const townRight = () => piece(720, 640, house(30, 640, 138, 270, T.sun, T.coral, 2, 5), house(366, 640, 132, 330, ivory, T.coral, 0, 7), house(186, 640, 168, 410, T.teal, T.night, 0, 6), house(520, 640, 156, 450, T.plum, T.sun, 1, 8));
export const cottage = () => piece(300, 340, house(50, 340, 200, 190, T.coral, T.teal, 0, 12));

/* ---------- deniz ---------- */
export function waves(c = T.teal, seed = 1, w = 1800) {
  const h = 260, mk = (y, a, n, ph) => { let d = `M-40 ${h}V${y}`; const s = (w + 120) / n; for (let i = 0; i < n; i++) { const x = -40 + i * s - (i ? 0 : 0); d += `C${r1(x + s * .34)} ${y - a * .2} ${r1(x + s * .42)} ${y - a} ${r1(x + s * .78)} ${y - a}C${r1(x + s * .62)} ${y - a * .62} ${r1(x + s * .78)} ${y - a * .06} ${r1(x + s)} ${y}`; } return g(path(d + `V${h}Z`, '§'), `translate(${-ph} 0)`); };
  const f = (s, col) => s.replace('§', col), q = seed * 13;
  return piece(w, h, L(10, f(mk(74, 62, 13, q), c[0])), L(5, f(mk(86, 60, 13, q), c[2])), L(9, f(mk(142, 48, 16, q + 24), c[1])), L(5, f(mk(152, 46, 16, q + 24), c[3])), L(8, f(mk(204, 36, 19, q + 8), c[2])), L(4, f(mk(212, 35, 19, q + 8), c[4])));
}
export function whale() {
  return piece(760, 470, L(4, path('M250 118C246 70 206 58 180 84C176 36 238 14 264 50C282 12 344 26 340 76C314 52 276 70 276 118Z', T.teal[0])), L(11, path('M54 470C12 250 150 126 336 136C508 146 552 286 604 288C570 238 570 196 602 162C626 184 644 190 668 190C684 168 704 152 730 148C742 224 702 282 664 302C666 388 632 438 608 470Z', T.night[2])), L(6, path('M80 420C62 270 160 160 330 162C440 168 500 230 544 276C440 220 200 210 80 420Z', T.night[1])),
    L(5, path('M56 470C46 396 58 350 84 318C178 396 346 386 440 470Z', T.snow[1])), L(0, [112, 166, 220, 276, 332].map((x, i) => line(`M${x} ${356 + i * 16}Q${x + 18} ${410 + i * 10} ${x + 18} 470`, T.night[0], 6)).join('')),
    L(6, path('M300 330C350 340 386 384 384 440C330 440 286 400 280 350Z', T.night[3])), L(2, circ(176, 284, 21, C.white)), L(0, circ(180, 286, 14, C.ink) + circ(185, 280, 5, C.white) + line('M96 330Q136 360 190 340', C.ink, 6)), L(2, [[250, 196, 9], [300, 186, 6], [356, 200, 10], [410, 222, 7], [460, 240, 9]].map(([x, y, r]) => circ(x, y, r, T.night[0])).join('')));
}
export function lighthouse() {
  return piece(320, 720, L(8, path('M4 720C20 640 80 610 130 628C180 590 270 610 316 720Z', T.night[3])), L(6, path('M40 720C60 666 110 650 150 662C190 640 250 660 276 720Z', T.green[4])), L(10, path('M104 660L126 210H194L216 660Z', C.white)), L(4, path('M121 300H199L203 384H117ZM113 470H207L211 554H109Z', T.coral[2])), L(0, path('M170 210H194L216 660H182Z', '#0f1c3a', 'opacity=".12"')),
    L(8, rect(98, 184, 124, 28, T.night[4], 6)), L(3, rect(124, 110, 72, 76, T.sun[1])), L(2, circ(160, 148, 20, '#FFF8DC')), L(3, rect(132, 110, 6, 76, T.night[4]) + rect(182, 110, 6, 76, T.night[4])), L(9, path('M100 114L160 40L220 114Z', T.coral[2])), L(4, path('M124 108L160 60L170 72L148 108Z', T.coral[1])), L(3, circ(160, 38, 10, T.sun[1])), L(3, path('M146 660V610a14 14 0 0 1 28 0V660Z', T.night[3]) + rect(151, 420, 18, 28, T.night[3], 8) + rect(151, 250, 18, 28, T.night[3], 8)));
}
export function paperBoat(c = T.coral) {
  return piece(600, 210, L(8, path('M14 22L160 66H440L586 22L474 206H126Z', c[3])), L(7, path('M14 22L160 74L300 66L440 74L586 22L500 164C380 186 220 186 100 164Z', c[2])), L(5, path('M14 22L160 74L230 70L150 172L100 164Z', c[1])), L(4, path('M78 130C220 152 380 152 522 130L510 150C380 170 220 170 90 150Z', C.white)));
}
export function fish(c = T.coral) { return piece(300, 190, L(6, path('M196 96C236 60 262 40 290 34C280 76 280 116 290 158C262 152 236 132 196 96Z', c[3])), L(8, path('M10 98C40 34 140 10 226 96C140 184 40 162 10 98Z', c[2])), L(4, path('M70 46C110 80 110 118 70 150C130 160 180 140 226 96C180 54 130 36 70 46Z', c[1])), L(2, circ(54, 86, 13, C.white)), L(0, circ(52, 87, 7.5, C.ink))); }

/* ---------- hayvanlar ---------- */
export function duckFlat(flip = false) {
  const a = piece(460, 332, L(9, path('M36 330C8 270-2 200 18 130C50 190 110 200 176 186C140 160 128 120 136 84C150 24 222-2 284 22C340 44 360 100 340 150C330 178 338 186 350 204C380 250 366 300 336 330Z', C.duck)), L(5, path('M170 56C200 24 262 22 296 52C250 44 204 60 184 108C176 92 168 72 170 56Z', T.sun[1])), L(6, path('M352 122C376 118 390 104 398 80C420 70 448 80 446 92C440 130 404 152 356 144C348 138 346 128 352 122Z', C.beak)), L(1, ell(296, 86, 14, 19, C.ink)), L(0, circ(300, 79, 5, C.white)), L(7, path('M110 246C150 312 240 312 272 232C220 250 160 250 110 246Z', C.duckDark)));
  if (flip) a.layers = a.layers.map((l) => L(l.d, g(l.s, 'translate(460 0) scale(-1 1)'))); return a;
}
const eye = (x, y, r = 13) => ell(x, y, r * .9, r * 1.1, C.ink) + circ(x + r * .3, y - r * .4, r * .32, C.white);
export function fox(scarf = true) {
  const c = T.fox;
  return piece(460, 560, L(8, path('M318 540C450 536 466 380 392 300C402 390 356 436 292 462Z', c[3])), L(5, path('M392 300C414 330 424 356 422 390C398 388 378 376 370 358C386 342 392 322 392 300Z', C.white)), L(9, path('M128 560C104 430 138 300 230 300C322 300 354 430 332 560Z', c[2])), L(5, path('M172 560C160 460 188 360 230 360C272 360 300 460 288 560Z', C.white)), L(6, path('M140 560C134 520 152 496 176 496C198 496 208 520 204 560ZM256 560C252 520 264 496 286 496C310 496 326 520 320 560Z', c[3])),
    scarf && L(8, path('M120 326C180 372 284 372 342 326L350 366C290 408 176 408 114 366Z', T.teal[2]) + path('M288 384L340 372L356 470L312 482Z', T.teal[2])), scarf && L(0, line('M160 352L154 386M200 364L198 400M244 366L246 402M290 356L300 392M318 400L326 470', T.teal[0], 7)),
    L(6, path('M62 34L150 110L80 170C56 130 52 80 62 34ZM398 34L310 110L380 170C404 130 408 80 398 34Z', c[3])), L(3, path('M84 74L132 116L96 144ZM376 74L328 116L364 144Z', T.wood[4])), L(11, path('M72 148C110 92 170 78 230 78C290 78 350 92 388 148C376 226 300 296 230 336C160 296 84 226 72 148Z', c[2])), L(6, path('M74 158C130 166 190 206 230 334C150 290 90 232 74 158ZM386 158C330 166 270 206 230 334C310 290 370 232 386 158Z', C.white)), L(4, path('M206 84C216 120 244 120 254 84C240 78 220 78 206 84Z', c[1])), L(1, eye(160, 190, 14) + eye(300, 190, 14)), L(4, ell(230, 318, 21, 16, C.ink)), L(0, ell(224, 312, 6, 4, '#fff', 'opacity=".5"') + circ(126, 236, 15, T.coral[1], 'opacity=".55"') + circ(334, 236, 15, T.coral[1], 'opacity=".55"')));
}
export function bear(c = T.wood, sweater = T.sun) {
  return piece(460, 560, L(7, circ(112, 82, 52, c[2]) + circ(348, 82, 52, c[2])), L(4, circ(112, 82, 28, c[0]) + circ(348, 82, 28, c[0])), L(9, path('M92 560C66 420 130 300 230 300C330 300 394 420 368 560Z', sweater[2])), L(0, [390, 430, 470, 510, 548].map((y, i) => line(`M${120 - i * 3} ${y}Q230 ${y + 22} ${340 + i * 3} ${y}`, i % 2 ? sweater[0] : C.white, 9, 'opacity=".85"')).join('')), L(8, path('M96 380C40 430 40 510 84 530C116 510 122 440 128 400ZM364 380C420 430 420 510 376 530C344 510 338 440 332 400Z', sweater[3])), L(5, ell(84, 520, 27, 25, c[2]) + ell(376, 520, 27, 25, c[2])),
    L(11, path(blob(230, 190, 168, 150, { n: 12, amp: .02, seed: 3 }), c[2])), L(6, path('M120 110C170 60 290 60 340 110C280 96 180 96 120 110Z', c[1])), L(7, ell(230, 240, 78, 60, c[0])), L(4, ell(230, 212, 27, 19, C.ink)), L(0, ell(222, 206, 8, 4, '#fff', 'opacity=".5"') + line('M230 228V250M198 254Q230 280 262 254', C.ink, 6) + circ(124, 226, 18, T.coral[1], 'opacity=".5"') + circ(336, 226, 18, T.coral[1], 'opacity=".5"')), L(1, eye(156, 172, 14) + eye(304, 172, 14)));
}
export function owl(c = T.plum) {
  let f = ''; for (let r = 0; r < 5; r++) for (let i = 0; i < 5 - (r % 2); i++) f += path(`M${116 + i * 34 + (r % 2) * 17} ${286 + r * 30}a17 17 0 0 0 34 0Z`, r % 2 ? T.rose[1] : T.rose[2]);
  return piece(400, 500, L(5, line('M150 470q-6 14-20 20M164 474v18M236 474v18M250 470q6 14 20 20', T.sun[3], 11)), L(11, path('M52 28C92 40 112 62 136 78H264C288 62 308 40 348 28C384 150 386 476 200 480C14 476 16 150 52 28Z', c[2])), L(6, path('M108 280C150 250 250 250 292 280C300 390 262 450 200 454C138 450 100 390 108 280Z', T.rose[0])), L(3, f), L(9, path('M40 200C6 300 34 400 88 440C104 350 88 260 40 200ZM360 200C394 300 366 400 312 440C296 350 312 260 360 200Z', c[3])), L(5, path('M46 250C30 320 48 370 78 400C86 340 74 290 46 250ZM354 250C370 320 352 370 322 400C314 340 326 290 354 250Z', c[4])),
    L(8, circ(136, 172, 70, T.sun[1]) + circ(264, 172, 70, T.sun[1])), L(5, circ(136, 172, 52, C.white) + circ(264, 172, 52, C.white)), L(2, circ(146, 176, 29, C.ink) + circ(254, 176, 29, C.ink)), L(0, circ(156, 165, 10, C.white) + circ(264, 165, 10, C.white) + circ(138, 188, 5, C.white) + circ(246, 188, 5, C.white)), L(6, path('M200 188L226 222L200 254L174 222Z', T.sun[3])), L(3, path('M200 188L226 222L200 228L174 222Z', T.sun[2])));
}
export function bird(c = T.coral) { return piece(300, 220, L(6, path('M14 90C50 76 80 82 112 112L96 138C60 136 34 118 14 90Z', c[3])), L(8, path('M84 128C96 66 176 44 224 84C248 104 250 130 236 154C210 200 110 200 84 128Z', c[2])), L(4, path('M110 160C140 186 200 182 226 154C196 164 146 160 110 160Z', c[0])), L(4, path('M240 108L284 120L240 134Z', T.sun[2])), L(7, path('M116 124C118 70 160 30 208 14C210 70 180 120 136 142Z', c[3])), L(4, path('M132 118C138 80 164 52 192 38C190 76 166 108 140 126Z', c[1])), L(0, eye(212, 104, 9))); }
export function balloon(c = T.coral) {
  const top = (a, f) => path(`M200 14C${200 + a} 14 ${200 + a * 1.06} 130 ${200 + a * .86} 220C${200 + a * .7} 300 ${200 + a * .4} 350 ${200 + a * .3} 396H${200 - a * .3}C${200 - a * .4} 350 ${200 - a * .7} 300 ${200 - a * .86} 220C${200 - a * 1.06} 130 ${200 - a} 14 200 14Z`, f);
  let f = ''; for (let i = 0; i < 9; i++) f += path(`M${60 + i * 31} 214h31l-15.500 34Z`, i % 2 ? T.sun[1] : T.teal[2]);
  return piece(400, 620, L(2, line('M146 392L162 520M254 392L238 520', T.wood[4], 5)), L(10, top(186, c[3])), L(7, top(146, C.white)), L(7, top(98, c[2])), L(6, top(42, C.white)), L(6, f), L(5, rect(138, 388, 124, 18, T.sun[2], 6)), L(8, rect(148, 508, 104, 88, T.wood[2], 14)), L(4, rect(142, 506, 116, 18, T.wood[1], 8)), L(0, [536, 552, 568].map((y) => line(`M154 ${y}H246`, T.wood[3], 4)).join('')));
}

/* ---------- kişiler: yazar ve çizer portreleri ---------- */
export function portrait({ skin = '#F2C19C', hair = T.wood, style = 0, top = T.teal, glasses = false, beard = false, scarf = null } = {}) {
  const dk = { '#F2C19C': '#E3A37A', '#D99A6C': '#BF7C4F', '#F8D5B8': '#EBB590' }[skin] || '#D9986B', o = [];
  if (style === 0) o.push(L(7, path('M92 250C60 110 130 50 210 50C290 50 360 110 328 250C340 330 330 380 300 400H120C90 380 80 330 92 250Z', hair[3])));
  if (style === 3) o.push(L(7, circ(210, 56, 46, hair[3])));
  o.push(L(9, path('M40 520C50 420 120 384 210 384C300 384 370 420 380 520Z', top[2])), L(5, path('M160 330H260V396C240 430 180 430 160 396Z', dk)), L(4, path('M150 388L210 446L270 388L292 400L226 478H194L128 400Z', top[0])));
  o.push(L(6, circ(110, 236, 24, dk) + circ(310, 236, 24, dk)), L(9, path('M110 214C108 120 160 96 210 96C260 96 312 120 310 214C310 310 262 356 210 356C158 356 110 310 110 214Z', skin)));
  if (beard) o.push(L(5, path('M112 236C112 330 160 376 210 376C260 376 308 330 308 236C290 292 262 286 210 286C158 286 130 292 112 236Z', hair[3])));
  o.push(L(0, circ(152, 272, 20, '#F08A78', 'opacity=".4"') + circ(268, 272, 20, '#F08A78', 'opacity=".4"') + ell(170, 226, 10, 12, C.ink) + ell(250, 226, 10, 12, C.ink) + circ(173, 222, 3.4, '#fff') + circ(253, 222, 3.4, '#fff') + line('M150 198Q168 188 186 196M234 196Q252 188 270 198', hair[3], 7) + line('M210 234Q220 258 206 262', dk, 6) + line('M180 304Q210 330 240 304', beard ? '#fff' : '#B5463C', 7)));
  if (glasses) o.push(L(3, line('M134 226a36 36 0 1 0 72 0a36 36 0 1 0-72 0M214 226a36 36 0 1 0 72 0a36 36 0 1 0-72 0M206 222Q210 216 214 222', C.ink, 7)));
  if (style === 0) o.push(L(8, path('M100 220C96 120 150 70 214 70C284 70 326 120 320 220C300 180 280 160 250 140C210 170 140 170 100 220Z', hair[2])));
  if (style === 1) o.push(L(8, path('M98 210C70 110 140 54 214 60C300 56 344 120 322 212C312 180 306 162 296 150C240 168 170 160 128 146C112 164 104 184 98 210Z', hair[3])), L(5, path('M124 130C150 80 220 70 260 84C210 92 160 106 124 130Z', hair[1])));
  if (style === 2) { const k = [[104, 190, 34], [104, 138, 38], [142, 94, 40], [196, 74, 42], [252, 80, 42], [300, 116, 40], [318, 170, 36], [318, 220, 28], [100, 236, 28]]; o.push(L(8, k.map(([x, y, r]) => circ(x, y, r, hair[3])).join('')), L(4, [[146, 92, 20], [204, 74, 21], [262, 84, 20], [104, 146, 17]].map(([x, y, r]) => circ(x, y, r, hair[2])).join(''))); }
  if (style === 3) o.push(L(8, path('M98 220C92 120 150 76 210 76C270 76 328 120 322 220C314 170 280 138 210 138C140 138 106 170 98 220Z', hair[3])), L(4, path('M120 160C140 110 180 96 220 98C180 112 150 130 120 160Z', hair[1])));
  if (scarf) o.push(L(6, path('M128 378C170 420 250 420 292 378L300 414C250 452 170 452 120 414Z', scarf[2])));
  return piece(420, 520, o);
}

/* ---------- nesneler ---------- */
export function bookStack() {
  const o = [], cs = [T.coral, T.sun, T.teal, T.plum, T.green, T.night], r = rng(8); let y = 360;
  [[330, 54], [300, 42], [350, 62], [280, 40], [320, 52], [260, 46]].forEach(([w, h], i) => { y -= h; const x = 220 - w / 2 + (r() - .5) * 46, c = cs[i]; o.push(L(9, rect(x, y, w, h, c[2], 7)), L(3, rect(x + w - 26, y + 6, 30, h - 12, T.sand[0], 3)), L(0, line(`M${x + w - 24} ${y + h / 2 - 6}h26M${x + w - 24} ${y + h / 2 + 4}h26`, T.sand[2], 2)), L(2, rect(x + 24, y, 14, h, c[0]) + rect(x + 46, y, 6, h, c[0]) + rect(x + 84, y + h / 2 - 4, w * .36, 8, c[0], 4))); });
  return piece(440, 360, o);
}
export function truck() {
  return piece(860, 470, L(10, rect(20, 60, 540, 310, T.sun[2], 18)), L(5, rect(44, 84, 492, 250, T.sun[1], 12)), L(9, path('M570 370V130H700C742 130 766 160 786 206L836 236V370Z', T.coral[2])), L(4, path('M612 160H694C718 160 734 186 748 216H612Z', T.teal[0])), L(3, path('M612 160H660L636 216H612Z', C.white)), L(5, rect(10, 356, 836, 34, T.night[3], 10)), L(3, rect(802, 280, 36, 30, T.sun[0], 6)), L(9, circ(170, 396, 66, C.ink) + circ(676, 396, 66, C.ink)), L(5, circ(170, 396, 36, T.snow[1]) + circ(676, 396, 36, T.snow[1])), L(3, circ(170, 396, 14, T.coral[2]) + circ(676, 396, 14, T.coral[2])), duckFlat().layers.map((l) => L(l.d * .5, g(l.s, 'translate(180 124) scale(.48)'))));
}
export function letterBottle() {
  return piece(420, 300, L(9, path('M30 170C20 110 60 80 130 84L270 92C300 94 310 110 330 112L384 116V176L330 178C308 180 300 200 268 202L130 214C60 218 34 210 30 170Z', T.teal[1])), L(4, path('M44 168C36 120 70 96 132 98L266 106C292 108 302 122 322 124V166C302 168 292 186 264 188L132 200C72 204 48 200 44 168Z', T.teal[0])), L(5, path('M84 128L250 124L256 172L90 180Z', T.sand[0])), L(0, line('M104 142L230 138M106 154L214 151M106 166L190 164', T.sand[3], 4)), L(5, rect(376, 106, 34, 80, T.wood[2], 8)));
}
// Derin gölge kutusu: iç içe delikli kâğıt çerçeveler; en arkadaki delik en küçük
export function frame(w, h, cols, { seed = 1, inset = .02, step = .045, amp = .09, n = 18, cx = .5, cy = .5, d = 18 } = {}) {
  const o = [];
  for (let i = cols.length - 1; i >= 0; i--) { const k = w * (inset + step * i); o.push(L(d, path(`M-60-60H${w + 60}V${h + 60}H-60Z` + blob(w * cx, h * cy, w * .55 - k, h * .55 - k, { n, amp, seed: seed + i * 3 }), cols[i], 'fill-rule="evenodd"'))); }
  return o;
}
