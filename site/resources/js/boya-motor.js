// Boyama motoru: kâğıdı, boyaları, suyu ve geri almayı ekran kartında tutar. Boyarken bütün resim değil, yalnız değişen yer hesaplanır.
// Ölçüler "kâğıt noktası"dır: resmin uzun kenarı her cihazda 2048'dir, dokular cihazın gücüne göre küçük tutulabilir.
import { KAYNAK, program, kagitDokusu, damgaDokusu } from './boya-gl.js';

/** tur: çizim programındaki fırça · carp: alttaki renkle ne kadar karışır · aralik: izlerin sıklığı (yarıçapa göre) · boy: en ince ve en kalın yarıçap */
export const ARACLAR = {
  kuru: { tur: 0, carp: .3, aralik: .2, boy: [4, 26], hiz: .35 }, pastel: { tur: 1, carp: .22, aralik: .17, boy: [10, 70], hiz: .25 }, tebesir: { tur: 2, carp: .08, aralik: .15, boy: [12, 90], hiz: .2 },
  keceli: { tur: 3, carp: .62, aralik: .12, boy: [4, 60], hiz: .18, enCok: true, ort: .94 }, fosfor: { tur: 3, carp: 1, aralik: .06, boy: [12, 70], hiz: 0, enCok: true, ort: .72, uzama: .3, aci: -.8 },
  sulu: { tur: 10, aralik: .22, boy: [12, 120], hiz: .4 }, guaj: { tur: 4, carp: 0, aralik: .1, boy: [8, 90], hiz: .3 }, parmak: { tur: 5, carp: 0, aralik: .1, boy: [16, 80], hiz: .12 },
  sprey: { tur: 6, carp: .1, aralik: .16, boy: [24, 170], hiz: 0 }, sim: { tur: 7, carp: 0, aralik: .2, boy: [6, 60], hiz: .25, sim: 1 }, gokkusagi: { tur: 8, carp: 0, aralik: .1, boy: [8, 80], hiz: .2 },
  damga: { tur: 9, carp: 0, aralik: 2.3, boy: [22, 130], hiz: 0 }, dagit: { tur: 11, aralik: .16, boy: [16, 90], hiz: 0 }, silgi: { tur: 8, carp: 0, aralik: .14, boy: [8, 110], hiz: 0 }, renklen: { tur: 12, carp: 0, aralik: .22, boy: [40, 200], hiz: 0 },
};
export const DESENLER = ['duz', 'sulu', 'pastel', 'puan', 'yildiz', 'kalp', 'cicek', 'cizgi', 'ekose', 'gokkusagi', 'sim', 'gecis', 'renklen'];

const EN = 2048, SU_KURU = .0032, SU_SURE = 330, SAKLA = { tam: 72e6, az: 30e6 }, NOKTA_SINIRI = 260000;
const bosKutu = () => [1e9, 1e9, -1e9, -1e9], buyut = (k, x, y, r) => { if (x - r < k[0]) k[0] = x - r; if (y - r < k[1]) k[1] = y - r; if (x + r > k[2]) k[2] = x + r; if (y + r > k[3]) k[3] = y + r; }, birles = (a, b) => [Math.min(a[0], b[0]), Math.min(a[1], b[1]), Math.max(a[2], b[2]), Math.max(a[3], b[3])];
const ton = (h) => [0, 4, 2].map((n) => { const k = (n + h * 6) % 6; return [.98, .93, .96][(n + 1) % 3] * (.26 + .74 * Math.max(0, Math.min(1, Math.abs(k - 3) - 1))); });

/**
 * @param canvas ekrandaki tuval
 * @param o cizgi: çizgi resmi · alan: alan haritası · alanlar: [[no, x, y, yarıçap, x0, y0, x1, y1], …] · renkli: resmin boyalı hâli (isteğe bağlı) · hafif: güçsüz cihaz
 */
export async function createMotor(canvas, { cizgi, alan, alanlar = [], renkli = null, hafif = false, enBoy = 0, golge = 1, kagit = [1, .994, .98], cizgisiz = false, onDegis = () => {}, onKare = () => {}, onKayip = () => {} }) {
  const gl = canvas.getContext('webgl2', { alpha: true, antialias: false, depth: false, stencil: false, powerPreference: 'high-performance', premultipliedAlpha: true });
  if (!gl) throw new Error('WebGL2 yok');
  const suOlur = !!(gl.getExtension('EXT_color_buffer_float') || gl.getExtension('EXT_color_buffer_half_float'));
  const pr = Object.fromEntries(Object.entries(KAYNAK).map(([ad, k]) => [ad, program(gl, k, ad)])), par = gl.getExtension('KHR_parallel_shader_compile');
  if (par) for (let i = 0; i < 200 && !Object.values(pr).every((x) => gl.getProgramParameter(x.p, par.COMPLETION_STATUS_KHR)); i++) await new Promise((r) => setTimeout(r, 12));
  for (const x of Object.values(pr)) x.bitir();

  /* ---- dokular ---- */
  const oran = cizgi.width / cizgi.height, W = oran >= 1 ? EN : Math.round(EN * oran), H = oran >= 1 ? Math.round(EN / oran) : EN, ol = Math.min(enBoy ? enBoy / EN : hafif ? .68 : 1, gl.getParameter(gl.MAX_TEXTURE_SIZE) / EN), tw = Math.round(W * ol), th = Math.round(H * ol), sw = Math.round(tw / 2), sh = Math.round(th / 2);
  const doku = (w, h, ic, bicim, tip, suz, veri = null, sar = gl.CLAMP_TO_EDGE) => { const t = gl.createTexture(); gl.bindTexture(gl.TEXTURE_2D, t); gl.texStorage2D(gl.TEXTURE_2D, suz === gl.LINEAR_MIPMAP_LINEAR ? Math.floor(Math.log2(Math.max(w, h))) + 1 : 1, ic, w, h); if (veri) veri.buffer ? gl.texSubImage2D(gl.TEXTURE_2D, 0, 0, 0, w, h, bicim, tip, veri) : gl.texSubImage2D(gl.TEXTURE_2D, 0, 0, 0, w, h, bicim, tip, veri); if (suz === gl.LINEAR_MIPMAP_LINEAR) gl.generateMipmap(gl.TEXTURE_2D); gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, suz); gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, suz === gl.NEAREST ? gl.NEAREST : gl.LINEAR); gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, sar); gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, sar); return t; };
  const hedef = (w, h, ic, bicim, tip) => { const t = doku(w, h, ic, bicim, tip, gl.LINEAR), f = gl.createFramebuffer(); gl.bindFramebuffer(gl.FRAMEBUFFER, f); gl.framebufferTexture2D(gl.FRAMEBUFFER, gl.COLOR_ATTACHMENT0, gl.TEXTURE_2D, t, 0); return { t, f, w, h, ic, bicim, tip }; };
  gl.pixelStorei(gl.UNPACK_COLORSPACE_CONVERSION_WEBGL, gl.NONE); gl.pixelStorei(gl.UNPACK_PREMULTIPLY_ALPHA_WEBGL, false); gl.pixelStorei(gl.UNPACK_ALIGNMENT, 1); gl.pixelStorei(gl.PACK_ALIGNMENT, 1);
  const sekiz = [gl.RGBA8, gl.RGBA, gl.UNSIGNED_BYTE], on6 = [gl.RGBA16F, gl.RGBA, gl.HALF_FLOAT];
  const T = {
    cizgi: doku(cizgi.width, cizgi.height, gl.RGBA8, gl.RGBA, gl.UNSIGNED_BYTE, gl.LINEAR_MIPMAP_LINEAR, cizgi), alan: doku(alan.width, alan.height, gl.RGBA8, gl.RGBA, gl.UNSIGNED_BYTE, gl.NEAREST, alan),
    kagit: doku(512, 512, gl.R8, gl.RED, gl.UNSIGNED_BYTE, gl.LINEAR_MIPMAP_LINEAR, kagitDokusu(), gl.REPEAT), damga: (() => { const c = damgaDokusu(); return doku(c.width, c.height, gl.RGBA8, gl.RGBA, gl.UNSIGNED_BYTE, gl.LINEAR_MIPMAP_LINEAR, c); })(),
    renkli: renkli && doku(renkli.width, renkli.height, gl.RGBA8, gl.RGBA, gl.UNSIGNED_BYTE, gl.LINEAR, renkli),
  };
  const taban = hedef(tw, th, ...sekiz), ara = hedef(tw, th, ...sekiz), vurus = hedef(tw, th, ...sekiz); let suA = null, suB = null, suOnce = null;
  const suKur = () => { if (!suA) { suA = hedef(sw, sh, ...on6); suB = hedef(sw, sh, ...on6); suOnce = hedef(sw, sh, ...on6); for (const s of [suA, suB, suOnce]) sil(s); } };
  const sil = (h, r = [0, 0, 0, 0], k = null) => { gl.bindFramebuffer(gl.FRAMEBUFFER, h.f); if (k) { gl.enable(gl.SCISSOR_TEST); gl.scissor(...k); } gl.clearColor(...r); gl.clear(gl.COLOR_BUFFER_BIT); if (k) gl.disable(gl.SCISSOR_TEST); };
  sil(taban, [1, 1, 1, 0]); sil(vurus);

  /* ---- çizim düzeni ---- */
  const kare = gl.createVertexArray(), vb = gl.createBuffer(); gl.bindVertexArray(kare); gl.bindBuffer(gl.ARRAY_BUFFER, vb); gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 1, -1, -1, 1, 1, 1]), gl.STATIC_DRAW); gl.enableVertexAttribArray(0); gl.vertexAttribPointer(0, 2, gl.FLOAT, false, 0, 0);
  const izler = gl.createVertexArray(), IZ = 2048, izVeri = new Float32Array(IZ * 12), izTampon = gl.createBuffer(); let izSay = 0;
  gl.bindVertexArray(izler); gl.bindBuffer(gl.ARRAY_BUFFER, vb); gl.enableVertexAttribArray(0); gl.vertexAttribPointer(0, 2, gl.FLOAT, false, 0, 0); gl.bindBuffer(gl.ARRAY_BUFFER, izTampon); gl.bufferData(gl.ARRAY_BUFFER, izVeri.byteLength, gl.DYNAMIC_DRAW); for (let i = 0; i < 3; i++) { gl.enableVertexAttribArray(i + 1); gl.vertexAttribPointer(i + 1, 4, gl.FLOAT, false, 48, i * 16); gl.vertexAttribDivisor(i + 1, 1); }
  const kur = (ad, tanim) => { // bir programı değerleriyle hazırlar
    const { p, u } = pr[ad]; gl.useProgram(p); let b = 0;
    for (const [n, v] of Object.entries(tanim)) { const l = u[n]; if (l === undefined) continue; if (v instanceof WebGLTexture) { gl.activeTexture(gl.TEXTURE0 + b); gl.bindTexture(gl.TEXTURE_2D, v); gl.uniform1i(l, b++); } else if (Array.isArray(v)) gl[`uniform${v.length}f`](l, ...v); else if (typeof v === 'object') gl.uniform1i(l, v.i); else gl.uniform1f(l, v); }
  };
  const tam = (i) => ({ i }), bosDoku = T.damga;
  const kes = (k, w = tw, h = th) => { const ox = w / W, oy = h / H, x0 = Math.max(0, Math.floor(k[0] * ox) - 1), y0 = Math.max(0, Math.floor(k[1] * oy) - 1), x1 = Math.min(w, Math.ceil(k[2] * ox) + 1), y1 = Math.min(h, Math.ceil(k[3] * oy) + 1); return x1 > x0 && y1 > y0 ? [x0, y0, x1 - x0, y1 - y0] : null; };
  const dortgen = (h, w, y) => { gl.bindFramebuffer(gl.FRAMEBUFFER, h); gl.viewport(0, 0, w, y); gl.bindVertexArray(kare); gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4); };
  const kopya = (a, b, k) => { gl.bindFramebuffer(gl.READ_FRAMEBUFFER, a.f); gl.bindFramebuffer(gl.DRAW_FRAMEBUFFER, b.f); const [x, y, w, h] = k; gl.blitFramebuffer(x, y, x + w, y + h, x, y, x + w, y + h, gl.COLOR_BUFFER_BIT, gl.NEAREST); };
  // Geri alma için küçük kopya: yalnız değişen dikdörtgen
  let sakli = 0; const parca = (h, k) => { const t = doku(k[2], k[3], h.ic, h.bicim, h.tip, gl.NEAREST); gl.bindFramebuffer(gl.READ_FRAMEBUFFER, h.f); gl.bindTexture(gl.TEXTURE_2D, t); gl.copyTexSubImage2D(gl.TEXTURE_2D, 0, 0, 0, k[0], k[1], k[2], k[3]); const b = k[2] * k[3] * (h.tip === gl.HALF_FLOAT ? 8 : 4); sakli += b; return { t, k, b }; };
  const fbo = gl.createFramebuffer(), koy = (h, p) => { gl.bindFramebuffer(gl.READ_FRAMEBUFFER, fbo); gl.framebufferTexture2D(gl.READ_FRAMEBUFFER, gl.COLOR_ATTACHMENT0, gl.TEXTURE_2D, p.t, 0); gl.bindFramebuffer(gl.DRAW_FRAMEBUFFER, h.f); const [x, y, w, y2] = p.k; gl.blitFramebuffer(0, 0, w, y2, x, y, x + w, y + y2, gl.COLOR_BUFFER_BIT, gl.NEAREST); }, birak = (p) => { if (p?.t) { gl.deleteTexture(p.t); sakli -= p.b; p.t = null; } };

  /* ---- durum ---- */
  const ayar = { arac: 'pastel', renk: [.93, .27, .27], renk2: [1, 1, 1], boy: .4, yogun: .7, kilit: true, desen: 'duz', damga: 0 };
  const bak = { olcek: 1, x: 0, y: 0 }; let ew = 1, eh = 1, dpr = 1, kalite = 1, oldu = false, raf = 0, sonT = 0, kirli = true, isik = [.5, .5], surekli = 0;
  let v = null; // sürmekte olan vuruş
  let dolgu = null, su = null; // su: { kutu, adim, taban: önceki kâğıt, son: kurumadan önceki su, girdi: kaç geri alma adımı ona bağlı }
  const geri = [], ileri = [], isler = []; let noktaSay = 0, filmde = false;
  const iste = () => { kirli = true; if (!raf && !oldu) raf = requestAnimationFrame(kareCiz); };

  /* ---- alanlar ---- */
  const harita = (() => { let d = null; return () => { if (!d) { const c = document.createElement('canvas'); c.width = alan.width; c.height = alan.height; const x = c.getContext('2d', { willReadFrequently: true, colorSpace: 'srgb' }); x.imageSmoothingEnabled = false; x.drawImage(alan, 0, 0); const p = x.getImageData(0, 0, c.width, c.height).data; d = new Uint16Array(c.width * c.height); for (let i = 0; i < d.length; i++) d[i] = p[i * 4] + p[i * 4 + 1] * 256; } return d; }; })();
  const alanBul = (x, y) => { if (x < 0 || y < 0 || x >= W || y >= H) return -1; return harita()[(y / H * alan.height | 0) * alan.width + (x / W * alan.width | 0)]; };
  const kutular = new Map(alanlar.map((a) => [a[0], a])), alanDeger = { uAlan: T.alan, uAlanBoy: [alan.width, alan.height], uBoy: [W, H] };

  /* ---- geri alma ---- */
  const at = (g) => { birak(g.once); birak(g.sonra); birak(g.suOnce); birak(g.suSonra); if (g.oturum && --g.oturum.girdi <= 0 && g.oturum !== su) { birak(g.oturum.taban); birak(g.oturum.son); } };
  const ekle = (g, is) => { g.is = is; geri.push(g); while (ileri.length) at(ileri.pop()); if (is) { isler.push(is); noktaSay += is.p?.length ?? 0; } while (geri.length > 1 && (sakli > (hafif ? SAKLA.az : SAKLA.tam) || geri.length > 80)) at(geri.shift()); onDegis(); };

  /* ---- vuruş ---- */
  const cap = (a = ayar) => { const [i, j] = ARACLAR[a.arac].boy; return i + (j - i) * a.boy ** 1.6; };
  function izKoy(x, y, r, aci, bas, uzama, renk) { const s = izSay * 12, d = izVeri; d[s] = x; d[s + 1] = y; d[s + 2] = r; d[s + 3] = aci; d[s + 4] = bas; d[s + 5] = uzama; d[s + 6] = (v.sira * .6180339) % 1; d[s + 7] = v.a.damga; d[s + 8] = renk[0]; d[s + 9] = renk[1]; d[s + 10] = renk[2]; d[s + 11] = v.t.tur === 9 ? 1 : v.dolu; v.sira++; buyut(v.kutu, x, y, r * Math.max(1, uzama) * 1.12); if (++izSay === IZ) izBas(); }
  function izBas() {
    if (!izSay || !v) return; const { t } = v, sulu = t.tur === 10, dagit = t.tur === 11, h = sulu ? suA : dagit ? taban : vurus;
    gl.bindBuffer(gl.ARRAY_BUFFER, izTampon); gl.bufferSubData(gl.ARRAY_BUFFER, 0, izVeri, 0, izSay * 12);
    if (dagit) { const k = kes([v.cek[0] - v.cek[2], v.cek[1] - v.cek[2], v.cek[0] + v.cek[2], v.cek[1] + v.cek[2]]); if (k) kopya(taban, ara, k); }
    kur('iz', { ...alanDeger, uHedef: [W, H], uTur: tam(t.tur), uMaske: tam(v.maske), uKagit: T.kagit, uDamga: T.damga, uKaynak: dagit ? ara.t : T.renkli ?? bosDoku, uCek: v.cek ? [v.cek[3], v.cek[4]] : [0, 0], uTohum: v.tohum });
    gl.bindFramebuffer(gl.FRAMEBUFFER, h.f); gl.viewport(0, 0, h.w, h.h); gl.enable(gl.BLEND);
    if (sulu) { gl.blendEquationSeparate(gl.FUNC_ADD, gl.MAX); gl.blendFunc(gl.ONE, gl.ONE); } else if (t.enCok) { gl.blendEquation(gl.MAX); gl.blendFunc(gl.ONE, gl.ONE); } else { gl.blendEquation(gl.FUNC_ADD); gl.blendFunc(gl.ONE, gl.ONE_MINUS_SRC_ALPHA); }
    if (dagit) gl.colorMask(true, true, true, false); gl.bindVertexArray(izler); gl.drawArraysInstanced(gl.TRIANGLE_STRIP, 0, 4, izSay); if (dagit) gl.colorMask(true, true, true, true); gl.disable(gl.BLEND); gl.blendEquation(gl.FUNC_ADD); izSay = 0;
  }
  function yolda(x, y, bas) { // iki nokta arasını eğriyle doldurur
    const s = v.son, m = [(s[0] + x) / 2, (s[1] + y) / 2, (s[2] + bas) / 2], a = v.orta; const uz = Math.hypot(s[0] - a[0], s[1] - a[1]) + Math.hypot(m[0] - s[0], m[1] - s[1]); parcaCiz(a, s, m, uz); v.orta = m; v.son = [x, y, bas];
  }
  function parcaCiz(a, s, m, uz) {
    if (uz < .01) return; const n = Math.max(2, Math.min(64, Math.ceil(uz / 4))); let px = a[0], py = a[1];
    for (let i = 1; i <= n; i++) {
      const t = i / n, k = 1 - t, x = k * k * a[0] + 2 * k * t * s[0] + t * t * m[0], y = k * k * a[1] + 2 * k * t * s[1] + t * t * m[1], bas = a[2] + (m[2] - a[2]) * t, dx = x - px, dy = y - py, d = Math.hypot(dx, dy); if (!d) continue; const aci = Math.atan2(dy, dx); v.yon = v.yon === null ? aci : v.yon + Math.atan2(Math.sin(aci - v.yon), Math.cos(aci - v.yon)) * Math.min(1, d / (v.r * .5));
      let g = 0; while (d - g >= v.kalan) { g += v.kalan; const q = g / d; damla(px + dx * q, py + dy * q, bas); v.kalan = Math.max(.6, v.rs * v.t.aralik); } v.kalan -= d - g; px = x; py = y;
    }
  }
  function damla(x, y, bas) {
    const { t, a } = v, h = t.hiz, r = v.rs = Math.max(1.2, v.r * (1 - h + h * 1.45 * bas)) * (v.egik || 1), yol = v.yol += r * t.aralik; let renk = a.renk, aci = t.aci ?? v.yon ?? 0, uz = t.uzama ?? 1, b = .35 + bas * .65;
    if (a.arac === 'gokkusagi') renk = ton((yol / 900) % 1); else if (t.tur === 9) { const q = (v.sira * .7548776) % 1; aci = (q - .5) * .9; if (v.sira) { const s = v.r * .35; x += (q - .5) * s; y += ((v.sira * .5698402) % 1 - .5) * s; } izKoy(x, y, r * (.78 + q * .32), aci, 1, 1, renk); return; }
    if (t.tur === 10) b = (.02 + a.yogun * .085) * (.6 + bas * .6); else if (t.tur === 11) { const o = v.cekSon ?? [x, y], dx = Math.max(-r, Math.min(r, x - o[0])), dy = Math.max(-r, Math.min(r, y - o[1])); v.cekSon = [x, y]; if (!dx && !dy) return; izBas(); v.cek = [x - dx / 2, y - dy / 2, r * 1.6 + Math.hypot(dx, dy), dx, dy]; izKoy(x, y, r, 0, .5 + a.yogun * .5, 1, renk); izBas(); return; } else if (t.tur < 3) b = Math.min(1, bas * (.55 + a.yogun * .75));
    izKoy(x, y, r, aci, b, uz, renk);
  }
  function basla(x, y, bas, { egik = 0, maske = null, tohum = Math.random(), a = ayar } = {}) {
    bitir(); let arac = a.arac; if (arac === 'sulu' && !suOlur) arac = 'keceli'; const t = ARACLAR[arac]; if (arac === 'sulu') { suKur(); suBasla(); } else suKurut(); dolguBitir();
    const m = maske ?? (a.kilit ? alanBul(x, y) : -1);
    v = { a: { ...a, arac, renk: arac === 'silgi' ? [1, 1, 1] : a.renk }, t, r: cap({ ...a, arac }), rs: 1, yon: null, kalan: 0, sira: 0, yol: (tohum * 900) | 0, kutu: bosKutu(), maske: m > 0 || !a.kilit ? m : -1, tohum, orta: [x, y, bas], son: [x, y, bas], egik: 1 + egik * 1.4, dolu: t.tur > 2 && t.tur !== 9 ? .35 + a.yogun * .65 : 1, p: [] };
    if (t.enCok || t.tur === 8) v.dolu = .4 + a.yogun * .6; if (arac === 'silgi') v.dolu = 1; if (t.tur === 11) { gl.bindFramebuffer(gl.READ_FRAMEBUFFER, taban.f); kopya(taban, vurus, [0, 0, tw, th]); }
    if (t.tur !== 11) damla(x, y, bas); else v.cekSon = [x, y]; v.kalan = v.rs * t.aralik; v.p.push(x, y, bas); iste();
  }
  const sur = (x, y, bas) => { if (!v) return; if (Math.hypot(x - v.son[0], y - v.son[1]) < .4) return; yolda(x, y, bas); v.p.push(x, y, bas); iste(); };
  function bitir() {
    if (!v) return; const s = v.son; parcaCiz(v.orta, [(v.orta[0] + s[0]) / 2, (v.orta[1] + s[1]) / 2, s[2]], s, Math.hypot(s[0] - v.orta[0], s[1] - v.orta[1])); izBas(); const e = v; v = null; const kayit = { a: e.a, m: e.maske, n: e.tohum, e: (e.egik - 1) / 1.4, p: Float32Array.from(e.p) }; if (e.kutu[2] < e.kutu[0]) return;
    if (e.t.tur === 10) { const pay = birles(e.kutu, [e.kutu[0] - 60, e.kutu[1] - 60, e.kutu[2] + 60, e.kutu[3] + 60]), k = su.kutu; su.adim = 0; const once = k && kes(k, sw, sh) ? parca(suOnce, kes(k, sw, sh)) : null; su.kutu = k ? birles(k, pay) : pay; su.girdi++; ekle({ oturum: su, suOnce: once, suKutu: k }, kayit); }
    else { const k = kes(e.kutu); if (!k) return; if (e.t.tur === 11) { ekle({ once: parca(vurus, k) }, kayit); sil(vurus); } else { const once = parca(taban, k); isle(k, { uOrt: e.t.ort ?? 1, uCarp: e.t.carp, uSim: e.t.sim ?? 0 }); sil(vurus, [0, 0, 0, 0], k); ekle({ once }, kayit); } } iste();
  }
  /** Vuruştan vazgeç: ikinci parmak değdi, kullanıcı aslında yakınlaştırıyor */
  function vazgec() { if (!v) return; const e = v; izSay = 0; v = null; if (e.t.tur === 10) { kopya(suOnce, suA, [0, 0, sw, sh]); if (!su.kutu) su = null; } else if (e.t.tur === 11) { kopya(vurus, taban, [0, 0, tw, th]); sil(vurus); } else sil(vurus); iste(); }
  function isle(k, d) { kopya(taban, ara, k); kur('isle', { uHedef: [W, H], uBoy: [W, H], uKutu: [0, 0, W, H], uAlt: ara.t, uVurus: vurus.t, uKagit: T.kagit, uIslak: suA?.t ?? bosDoku, uIslakAdim: [1 / sw, 1 / sh], uSu: tam(0), ...d }); gl.enable(gl.SCISSOR_TEST); gl.scissor(...k); dortgen(taban.f, tw, th); gl.disable(gl.SCISSOR_TEST); }

  /* ---- su ---- */
  const suBasla = () => { if (!su) su = { kutu: null, adim: 0, taban: null, son: null, girdi: 0 }; kopya(suA, suOnce, [0, 0, sw, sh]); };
  function suYurut(n) {
    if (!su || (!su.kutu && !v)) return; const k = su.kutu ? (v ? birles(su.kutu, v.kutu) : su.kutu) : v.kutu; if (k[2] < k[0]) return; const s = kes([k[0] - 40, k[1] - 40, k[2] + 40, k[3] + 40], sw, sh); if (!s) return;
    for (let i = 0; i < n; i++) { kopya(suA, suB, s); kur('aksin', { ...alanDeger, uHedef: [sw, sh], uKutu: [0, 0, sw, sh], uSuDoku: suB.t, uKagit: T.kagit, uKuru: v ? .0006 : SU_KURU, uDuvar: tam(ayar.kilit ? 1 : 0) }); gl.enable(gl.SCISSOR_TEST); gl.scissor(...s); dortgen(suA.f, sw, sh); gl.disable(gl.SCISSOR_TEST); }
    if (!v) { su.adim += n; if (su.adim > SU_SURE) suKurut(); }
  }
  /** Kuruyan su kâğıda geçer. Geri alınırsa su, kurumadan önceki hâliyle yeniden açılır. */
  function suKurut() {
    if (!su) return; const o = su; su = null; if (!o.kutu) return; const k = kes([o.kutu[0] - 40, o.kutu[1] - 40, o.kutu[2] + 40, o.kutu[3] + 40]), s = kes([o.kutu[0] - 40, o.kutu[1] - 40, o.kutu[2] + 40, o.kutu[3] + 40], sw, sh); if (!k) return;
    birak(o.taban); birak(o.son); o.taban = parca(taban, k); o.son = parca(suA, s); isle(k, { uSu: tam(1) }); sil(suA); if (!o.girdi) { birak(o.taban); birak(o.son); } iste();
  }
  const suAc = (o) => { if (su === o) return; suKurut(); if (o.taban?.t) { koy(taban, o.taban); birak(o.taban); } sil(suA); if (o.son?.t) { koy(suA, o.son); birak(o.son); } su = o; o.adim = SU_SURE - 40; };

  /* ---- alan doldurma ---- */
  function doldur(x, y, { no = alanBul(x, y), hizli = false, a = ayar, tohum = Math.random() * 50, renkler = null } = {}) {
    bitir(); suKurut(); dolguBitir(); const k = kutular.get(no); if (!k) return false; const [, , , , x0, y0, x1, y1] = k; if (no !== alanBul(x, y)) { x = k[1]; y = k[2]; }
    const R = Math.max(...[[x0, y0], [x1, y0], [x0, y1], [x1, y1]].map(([p, q]) => Math.hypot(p - x, q - y))) * 1.35 + 40, desen = DESENLER.indexOf(a.desen);
    dolgu = { no, x, y, R, t: 0, sure: hizli ? 0 : Math.min(900, 260 + R * .42), kutu: [x0 - 2, y0 - 2, x1 + 2, y1 + 2], desen: Math.max(0, desen), renk: renkler?.[0] ?? a.renk, renk2: renkler?.[1] ?? a.renk2, tohum: a.desen === 'gecis' ? y1 - y0 : tohum, sim: a.desen === 'sim' ? 1 : 0, kayit: { a: { arac: 'dolgu', desen: a.desen, renk: a.renk, renk2: a.renk2, sayi: a.sayi }, d: [x, y, no], n: tohum } };
    if (hizli || surekli) dolguBitir(); else iste(); return true;
  }
  function dolguCiz(d, r) { const k = kes(d.kutu); if (!k) return; sil(vurus, [0, 0, 0, 0], k); kur('dolgu', { ...alanDeger, uHedef: [W, H], uKutu: d.kutu, uMaske: tam(d.no), uDesen: tam(d.desen), uRenk: d.renk, uRenk2: d.renk2, uMerkez: [d.x, d.y], uYari: r, uTohum: d.tohum, uKagit: T.kagit, uDamga: T.damga, uKaynak: T.renkli ?? bosDoku }); dortgen(vurus.f, tw, th); }
  function dolguBitir() { if (!dolgu) return; const d = dolgu; dolgu = null; dolguCiz(d, 1e5); const k = kes(d.kutu); if (!k) return; const once = parca(taban, k); isle(k, { uOrt: 1, uCarp: 0, uSim: d.sim }); sil(vurus, [0, 0, 0, 0], k); ekle({ once }, d.kayit); iste(); }

  /* ---- kare ---- */
  let kareSay = 0, olcum = [];
  function kareCiz(t) {
    raf = 0; if (oldu) return; const dt = sonT ? Math.min(60, t - sonT) : 16; sonT = t; let devam = false;
    if (v && izSay) izBas(); if (dolgu) { dolgu.t += dt; const p = Math.min(1, dolgu.t / dolgu.sure), e = 1 - (1 - p) ** 2.2; if (p >= 1) dolguBitir(); else { dolguCiz(dolgu, 20 + dolgu.R * e); devam = true; } }
    if (su) { suYurut(Math.max(1, Math.min(3, Math.round(dt / 16.7)))); devam = devam || !!su; } if (surekli) devam = true;
    if (kirli || devam) { kirli = false; ekranaCiz(); kareSay++; }
    // Ağır gelen cihazda ekran çözünürlüğü biraz düşer, boyama akıcı kalır
    if (devam || v) { olcum.push(dt); if (olcum.length > 40) { const m = olcum.sort((a, b) => a - b)[20]; olcum = []; if (m > 23 && kalite > .5) { kalite -= .17; boyut(); } } } else sonT = 0;
    onKare(t); if (devam && !raf) raf = requestAnimationFrame(kareCiz);
  }
  const ekranDeger = () => ({ uBoy: [W, H], uAlt: taban.t, uVurus: vurus.t, uKagit: T.kagit, uCizgi: T.cizgi, uIslak: suA?.t ?? bosDoku, uIslakAdim: [1 / sw, 1 / sh], uKagitRenk: kagit, uKoyu: .06, uCizgisiz: tam(cizgisiz ? 1 : 0), uSuVar: tam(su ? 1 : 0), uVar: tam((v && v.t.tur < 10) || v?.t.tur === 12 || dolgu ? 1 : 0), uOrt: dolgu ? 1 : v?.t.ort ?? 1, uCarp: dolgu ? 0 : v?.t.carp ?? 0, uSim: dolgu ? dolgu.sim : v?.t.sim ?? 0 });
  function ekranaCiz() { const o = dpr * kalite; kur('ekran', { ...ekranDeger(), uTers: 1, uEkran: [canvas.width, canvas.height], uOlcek: bak.olcek * o, uKonum: [bak.x * o, bak.y * o], uIsik: isik, uGolge: golge, uSade: tam(kalite < .6 ? 1 : 0) }); dortgen(null, canvas.width, canvas.height); }
  function boyut() { const r = canvas.getBoundingClientRect(); if (!r.width || !r.height) return; ew = r.width; eh = r.height; dpr = Math.min(devicePixelRatio || 1, 2); canvas.width = Math.round(ew * dpr * kalite); canvas.height = Math.round(eh * dpr * kalite); ekranaCiz(); iste(); }

  /* ---- dışarı ve içeri ---- */
  async function oku(h, w, y) { // ekran kartından okurken sayfa beklemez
    const b = gl.createBuffer(), d = new Uint8Array(w * y * 4); gl.bindFramebuffer(gl.FRAMEBUFFER, h); gl.bindBuffer(gl.PIXEL_PACK_BUFFER, b); gl.bufferData(gl.PIXEL_PACK_BUFFER, d.length, gl.STREAM_READ); gl.readPixels(0, 0, w, y, gl.RGBA, gl.UNSIGNED_BYTE, 0); gl.bindBuffer(gl.PIXEL_PACK_BUFFER, null); const s = gl.fenceSync(gl.SYNC_GPU_COMMANDS_COMPLETE, 0); gl.flush();
    for (let i = 0; i < 400; i++) { const q = gl.clientWaitSync(s, 0, 0); if (q === gl.ALREADY_SIGNALED || q === gl.CONDITION_SATISFIED) break; if (q === gl.WAIT_FAILED || oldu) break; await new Promise((r) => setTimeout(r, 4)); }
    gl.deleteSync(s); if (oldu) return null; gl.bindBuffer(gl.PIXEL_PACK_BUFFER, b); gl.getBufferSubData(gl.PIXEL_PACK_BUFFER, 0, d); gl.bindBuffer(gl.PIXEL_PACK_BUFFER, null); gl.deleteBuffer(b); return d;
  }
  /** Bitmiş resim, olduğu gibi: kâğıt, boya ve çizgiler */
  async function resim(en = tw) { bitir(); dolguBitir(); suKurut(); const o = en / W, w = Math.round(en), y = Math.round(H * o), h = hedef(w, y, ...sekiz); kur('ekran', { ...ekranDeger(), uTers: -1, uEkran: [w, y], uOlcek: o, uKonum: [0, 0], uIsik: isik, uGolge: 0, uSade: tam(0) }); dortgen(h.f, w, y); const d = await oku(h.f, w, y); gl.deleteTexture(h.t); gl.deleteFramebuffer(h.f); if (!d) return null; const c = document.createElement('canvas'); c.width = w; c.height = y; c.getContext('2d').putImageData(new ImageData(new Uint8ClampedArray(d.buffer), w, y), 0, 0); return c; }
  async function kaydet() { if (filmde) return null; const canli = su || v || dolgu; if (canli) return null; const d = await oku(taban.f, tw, th); return d && { w: tw, h: th, d, isler: noktaSay < NOKTA_SINIRI ? isler.slice() : null }; }
  function yukle(k) { if (!k || k.w !== tw || k.h !== th) return false; gl.bindTexture(gl.TEXTURE_2D, taban.t); gl.texSubImage2D(gl.TEXTURE_2D, 0, 0, 0, tw, th, gl.RGBA, gl.UNSIGNED_BYTE, k.d); isler.length = 0; noktaSay = 0; for (const i of k.isler ?? []) { isler.push(i); noktaSay += i.p?.length ?? 0; } if (!k.isler) noktaSay = NOKTA_SINIRI; iste(); onDegis(); return true; }

  /** Resmin baştan sona nasıl boyandığı. Sonunda kâğıt, boyandığı hâline noktası noktasına döner. */
  async function film(sure = 9000, dur = () => false) {
    bitir(); dolguBitir(); suKurut(); if (filmde || !isler.length || noktaSay >= NOKTA_SINIRI) return false; filmde = true; const son = hedef(tw, th, ...sekiz), eski = geri.splice(0), eskiIleri = ileri.splice(0), liste = isler.slice(), eskiNokta = noktaSay, eskiKilit = ayar.kilit; kopya(taban, son, [0, 0, tw, th]); sil(taban, [1, 1, 1, 0]);
    const agir = liste.reduce((s, i) => s + (i.p ? i.p.length / 3 + 12 : 40), 0), kare_ = Math.max(1, agir / (sure / 16.7)); let hak = 0; const bekle = async () => { iste(); await new Promise((r) => requestAnimationFrame(r)); while (geri.length) at(geri.shift()); isler.length = 0; hak += kare_; };
    try { await bekle(); for (const i of liste) { if (dur() || oldu) break; if (i.sil) { sil(taban, [1, 1, 1, 0]); continue; } if (i.d) { surekli = kare_ > 34 ? 1 : 0; doldur(i.d[0], i.d[1], { no: i.d[2], a: i.a, tohum: i.n }); hak -= 40; while (hak < 0) await bekle(); surekli = 0; continue; } ayar.kilit = i.m >= 0; basla(i.p[0], i.p[1], i.p[2], { a: i.a, maske: i.m, tohum: i.n, egik: i.e }); hak -= 12; for (let n = 3; n < i.p.length; n += 3) { sur(i.p[n], i.p[n + 1], i.p[n + 2]); if (--hak < 0) await bekle(); if (dur()) break; } bitir(); } } finally {
      surekli = 0; ayar.kilit = eskiKilit; if (!oldu) { bitir(); dolguBitir(); suKurut(); while (geri.length) at(geri.shift()); while (ileri.length) at(ileri.shift()); kopya(son, taban, [0, 0, tw, th]); gl.deleteTexture(son.t); gl.deleteFramebuffer(son.f); geri.push(...eski); ileri.push(...eskiIleri); isler.splice(0, isler.length, ...liste); noktaSay = eskiNokta; filmde = false; iste(); onDegis(); } }
    return true;
  }

  const kayip = (e) => { e.preventDefault(); oldu = true; cancelAnimationFrame(raf); onKayip(); }; canvas.addEventListener('webglcontextlost', kayip);
  const goz = new ResizeObserver(boyut); goz.observe(canvas); boyut();
  return {
    W, H, ayar, bak, suOlur, basla, sur, bitir, vazgec, doldur, alanBul, cap, resim, kaydet, yukle, film, boyut, iste, taneli: () => ({ kalite, kareSay, sakli, geri: geri.length, w: tw, h: th }),
    get boyaniyor() { return !!v; }, get islak() { return !!su; }, get geriVar() { return geri.length > 0; }, get ileriVar() { return ileri.length > 0; }, get bos() { return !isler.length && noktaSay < NOKTA_SINIRI; }, get filmVar() { return isler.length > 0 && noktaSay < NOKTA_SINIRI; }, get filmde() { return filmde; }, sayac: () => isler.length, sayilanlar: () => new Set(isler.reduce((l, i) => i.sil ? [] : (i.a?.sayi && l.push(i.d[2]), l), [])), simVar: () => isler.some((i) => i.a?.arac === 'sim' || i.a?.desen === 'sim'),
    goster(olcek, x, y) { bak.olcek = olcek; bak.x = x; bak.y = y; iste(); }, isikla(x, y) { isik = [x, y]; if (!raf) iste(); }, noktaya: (px, py) => [(px - bak.x) / bak.olcek, (py - bak.y) / bak.olcek],
    geriAl() {
      bitir(); dolguBitir(); const g = geri.pop(); if (!g) return; if (g.oturum) { suAc(g.oturum); const o = g.oturum, s = o.kutu && kes(o.kutu, sw, sh); birak(g.suSonra); g.suSonra = s ? parca(suA, s) : null; g.kutuSonra = o.kutu; sil(suA); if (g.suOnce) koy(suA, g.suOnce); o.kutu = g.suKutu; if (!o.kutu) su = null; else o.adim = SU_SURE - 40; } else { suKurut(); birak(g.sonra); g.sonra = parca(taban, g.once.k); koy(taban, g.once); }
      if (g.is) { isler.pop(); noktaSay -= g.is.p?.length ?? 0; } ileri.push(g); iste(); onDegis();
    },
    yinele() {
      bitir(); dolguBitir(); const g = ileri.pop(); if (!g) return; if (g.oturum) { const o = g.oturum; if (su !== o) { suKurut(); if (o.taban?.t) suAc(o); su = o; } sil(suA); if (g.suSonra) koy(suA, g.suSonra); o.kutu = g.kutuSonra; o.adim = SU_SURE - 40; } else { suKurut(); koy(taban, g.sonra); }
      if (g.is) { isler.push(g.is); noktaSay += g.is.p?.length ?? 0; } geri.push(g); iste(); onDegis();
    },
    temizle() { bitir(); dolguBitir(); suKurut(); const once = parca(taban, [0, 0, tw, th]); sil(taban, [1, 1, 1, 0]); ekle({ once }, { sil: 1 }); iste(); },
    renkAl(x, y) { bitir(); dolguBitir(); suKurut(); const p = new Uint8Array(4), i = Math.max(0, Math.min(tw - 1, x / W * tw | 0)), j = Math.max(0, Math.min(th - 1, y / H * th | 0)); gl.bindFramebuffer(gl.FRAMEBUFFER, taban.f); gl.readPixels(i, j, 1, 1, gl.RGBA, gl.UNSIGNED_BYTE, p); return [p[0] / 255, p[1] / 255, p[2] / 255]; },
    kurut() { bitir(); dolguBitir(); suKurut(); }, get sonIs() { return isler.at(-1); },
    kapat() { oldu = true; cancelAnimationFrame(raf); goz.disconnect(); canvas.removeEventListener('webglcontextlost', kayip); gl.getExtension('WEBGL_lose_context')?.loseContext(); },
  };
}
