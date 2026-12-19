// Panel: PDF'den ve görsellerden sayfa ekleme, açık kapağı ön kapak + sırt + arka kapak olarak kesme.
// PDF yalnız yöneticinin tarayıcısında açılır; sunucuya hazır resim gönderilir ve orada yeniden denetlenir.
const UZUN = 2400, KAPAK_UZUN = 5200, AZAMI_PDF = 400;
let pdfjs = null;
async function pdfAc(dosya) {
  if (!pdfjs) { const [m, { default: Isci }] = await Promise.all([import('pdfjs-dist'), import('pdfjs-dist/build/pdf.worker.mjs?worker')]); m.GlobalWorkerOptions.workerPort = new Isci(); pdfjs = m; }
  return pdfjs.getDocument({ data: new Uint8Array(await dosya.arrayBuffer()), cMapUrl: '/pdfjs/cmaps/', cMapPacked: true, standardFontDataUrl: '/pdfjs/standard_fonts/', wasmUrl: '/pdfjs/wasm/', iccUrl: '/pdfjs/iccs/', isEvalSupported: false }).promise;
}
const pdfMi = (d) => d.type === 'application/pdf' || /\.pdf$/i.test(d.name);
const tuval = (w, h) => { const c = document.createElement('canvas'); c.width = Math.max(1, Math.round(w)); c.height = Math.max(1, Math.round(h)); const x = c.getContext('2d'); x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height); return c; };
async function pdfSayfa(belge, n) {
  const s = await belge.getPage(n), v = s.getViewport({ scale: 1 });
  return { en: v.width, boy: v.height, ciz: async (uzun) => { const g = s.getViewport({ scale: uzun / Math.max(v.width, v.height) }), c = tuval(g.width, g.height); await s.render({ canvas: c, viewport: g }).promise; s.cleanup(); return c; } };
}
async function resimSayfa(dosya) {
  const url = URL.createObjectURL(dosya), im = new Image(); im.src = url;
  try { await im.decode(); } catch { URL.revokeObjectURL(url); throw new Error(`“${dosya.name}” açılamadı. Dosya bozuk ya da desteklenmeyen türde.`); }
  return { en: im.naturalWidth, boy: im.naturalHeight, birak: () => URL.revokeObjectURL(url), ciz: async (uzun) => { const o = Math.min(1, uzun / Math.max(im.naturalWidth, im.naturalHeight)), c = tuval(im.naturalWidth * o, im.naturalHeight * o); c.getContext('2d').drawImage(im, 0, 0, c.width, c.height); return c; } };
}
const kes = (c, x, y, w, h) => { const o = tuval(w, h); o.getContext('2d').drawImage(c, x, y, w, h, 0, 0, o.width, o.height); return o; };
const dosyaYap = (c, ad) => new Promise((ok, hata) => c.toBlob((b) => b ? ok(new File([b], `${ad}.jpg`, { type: 'image/jpeg' })) : hata(new Error('Resim hazırlanamadı.')), 'image/jpeg', .94));
const pdfHata = (e) => e?.name === 'PasswordException' ? 'PDF şifreli. Şifresiz kaydedip yeniden deneyin.' : e?.name === 'InvalidPDFException' ? 'PDF bozuk görünüyor, açılamadı.' : e?.message || 'Dosya açılamadı.';

document.addEventListener('alpine:init', () => window.Alpine.data('sayfaAraci', () => {
  // Ayarlar her açılışta kutunun üstünden okunur: panel ekranı yenilenince yükleme yarıda kalmaz
  let belgeler = [], tur = 0, kutu = null; // PDF nesneleri Alpine'ın izlemesine girmemeli, bozulur
  const cizer = new Map();
  return {
    ayar: {}, mod: null, hata: '', durum: '', yukleniyor: false, sayfalar: [], kirp: 0, bol: true, kapak: null, cizgiler: [], ters: false,

    init() { kutu = this.$el; },

    /* ---- ortak ---- */
    ac(mod) { tur++; this.ayar = JSON.parse(kutu.dataset.ayar); Object.assign(this, { mod, hata: '', durum: 'Dosya açılıyor', sayfalar: [], kirp: 0, bol: true, kapak: null, ters: false }); this.$refs.pencere.showModal(); return tur; },
    kapat() { if (this.yukleniyor) return; tur++; this.$refs.pencere.close(); this.mod = null; this.sayfalar = []; this.kapak = null; for (const c of cizer.values()) c.birak?.(); cizer.clear(); belgeler.forEach((b) => b.loadingTask?.destroy?.()); belgeler = []; },
    birak(e) { if (this.yukleniyor) e.preventDefault(); },
    gonder(dosya) { return new Promise((ok, hata) => this.$wire.upload('upload', dosya, ok, () => hata(new Error('Dosya gönderilemedi. İnternet bağlantınızı kontrol edip yeniden deneyin.')))); },

    /* ---- sayfa ekleme ---- */
    async sayfaAc(e) {
      const dosyalar = [...e.target.files]; e.target.value = ''; if (!dosyalar.length) return; const bu = this.ac('sayfa'); let no = 0;
      try {
        for (const d of dosyalar) {
          if (pdfMi(d)) {
            const b = await pdfAc(d); if (bu !== tur) return; belgeler.push(b); if (b.numPages > AZAMI_PDF) throw new Error(`“${d.name}” ${b.numPages} sayfa. En fazla ${AZAMI_PDF} sayfalık PDF açılabilir; önce ilk sayfaları ayrı kaydedin.`);
            for (let i = 1; i <= b.numPages; i++) { const s = await pdfSayfa(b, i); if (bu !== tur) return; cizer.set(++no, s); this.sayfalar.push({ no, ad: dosyalar.length > 1 ? `${d.name.slice(0, 14)}, ${i}` : `${i}. sayfa`, en: s.en, boy: s.boy, sec: b.numPages <= 16, kucuk: null }); }
          } else { const s = await resimSayfa(d); if (bu !== tur) return; cizer.set(++no, s); this.sayfalar.push({ no, ad: d.name, en: s.en, boy: s.boy, sec: true, kucuk: null }); }
        }
        this.durum = '';
        for (const s of this.sayfalar) { const c = await cizer.get(s.no).ciz(320); if (bu !== tur) return; s.kucuk = c.toDataURL('image/jpeg', .8); }
      } catch (h) { console.error(h); if (bu === tur) { this.durum = ''; this.hata = pdfHata(h); } }
    },
    hepsi(x) { this.sayfalar.forEach((s) => { s.sec = x; }); },
    genis(s) { return s.en / s.boy > this.ayar.oran * 1.45; },
    cift(s) { return this.bol && this.genis(s); },
    get genisVar() { return this.sayfalar.some((s) => this.genis(s)); },
    get adet() { return this.sayfalar.reduce((n, s) => n + (s.sec ? (this.cift(s) ? 2 : 1) : 0), 0); },
    get ozet() { return this.adet > this.ayar.kalan ? `${this.adet} sayfa seçili. Bir baskıya en fazla ${this.ayar.azami} sayfa eklenir, ${this.ayar.kalan} sayfalık yer var.` : `${this.adet} sayfa eklenecek.`; },
    async sayfaYukle() {
      this.yukleniyor = true; this.hata = ''; const toplam = this.adet; let biten = 0;
      try {
        for (const s of this.sayfalar.filter((x) => x.sec)) {
          const cift = this.cift(s), c = await cizer.get(s.no).ciz(cift ? UZUN * 1.6 : UZUN), p = Math.min(c.width, c.height) * this.kirp / 100, w = c.width - p * 2, h = c.height - p * 2;
          for (const x of cift ? [0, 1] : [0]) {
            this.durum = `Yükleniyor: ${biten + 1} / ${toplam}`; const y = cift ? w / 2 : w;
            await this.gonder(await dosyaYap(kes(c, p + x * y, p, y, h), `sayfa-${biten + 1}`)); const r = await this.$wire.addPage(); if (r?.hata) throw new Error(r.hata); biten++;
          }
          s.sec = false;
        }
        this.yukleniyor = false; this.kapat();
      } catch (h) { console.error(h); this.hata = `${h.message}${biten ? ` ${biten} sayfa eklendi, kalanlar seçili duruyor.` : ''}`; this.durum = ''; } finally { this.yukleniyor = false; this.ayar.kalan -= biten; await this.$wire.finish(); }
    },

    /* ---- açık kapağı kesme ---- */
    async kapakAc(e) {
      const d = e.target.files[0]; e.target.value = ''; if (!d) return; const bu = this.ac('kapak');
      try {
        let s; if (pdfMi(d)) { const b = await pdfAc(d); belgeler.push(b); s = await pdfSayfa(b, 1); } else s = await resimSayfa(d); const c = await s.ciz(1600); if (bu !== tur) return; cizer.set('kapak', s);
        // Ölçüler biliniyorsa sırtın yeri oradan bulunur, bilinmiyorsa ortaya konur
        const { en, sirt } = this.ayar, yari = sirt && en ? sirt / (en * 2 + sirt) / 2 : .02;
        this.cizgiler = [['sol', 'Sol kırpma çizgisi', 0], ['s1', 'Sırtın sol kenarı', .5 - yari], ['s2', 'Sırtın sağ kenarı', .5 + yari], ['sag', 'Sağ kırpma çizgisi', 1], ['ust', 'Üst kırpma çizgisi', 0, true], ['alt', 'Alt kırpma çizgisi', 1, true]].map(([ad, etiket, yer, yatay = false]) => ({ ad, etiket, yer, yatay }));
        this.kapak = { en: c.width, boy: c.height, resim: c.toDataURL('image/jpeg', .88) }; this.durum = '';
      } catch (h) { console.error(h); if (bu === tur) { this.durum = ''; this.hata = pdfHata(h); } }
    },
    yer(ad) { return this.cizgiler.find((c) => c.ad === ad)?.yer ?? 0; },
    koy(c, v) { const sira = this.cizgiler.filter((x) => x.yatay === c.yatay), i = sira.indexOf(c), en = .004; c.yer = Math.min((sira[i + 1]?.yer ?? 1 + en) - en, Math.max((sira[i - 1]?.yer ?? -en) + en, v)); },
    tut(c, e) {
      const k = this.$refs.kes.getBoundingClientRect(), el = e.currentTarget; el.focus(); el.setPointerCapture(e.pointerId);
      const oyna = (h) => this.koy(c, c.yatay ? (h.clientY - k.top) / k.height : (h.clientX - k.left) / k.width), son = () => { el.removeEventListener('pointermove', oyna); el.removeEventListener('pointerup', son); el.removeEventListener('pointercancel', son); };
      el.addEventListener('pointermove', oyna); el.addEventListener('pointerup', son); el.addEventListener('pointercancel', son);
    },
    it(c, e) { const y = { ArrowLeft: -1, ArrowUp: -1, ArrowRight: 1, ArrowDown: 1 }[e.key]; if (!y) return; e.preventDefault(); this.koy(c, c.yer + y * (e.shiftKey ? .01 : .001)); },
    get parcalar() {
      const [a, b, c, d, y, z] = ['sol', 's1', 's2', 'sag', 'ust', 'alt'].map((x) => this.yer(x)), p = (ad, etiket, x, w) => ({ ad, etiket, x, w, y, h: z - y }), on = (x, w) => p('front', 'Ön kapak', x, w), arka = (x, w) => p('back', 'Arka kapak', x, w);
      return [this.ters ? on(a, b - a) : arka(a, b - a), p('spine', 'Sırt', b, c - b), this.ters ? arka(c, d - c) : on(c, d - c)];
    },
    async kapakYukle() {
      this.yukleniyor = true; this.hata = '';
      try {
        this.durum = 'Kapak kesiliyor'; const c = await cizer.get('kapak').ciz(KAPAK_UZUN);
        for (const p of this.parcalar) { this.durum = `${p.etiket} kaydediliyor`; await this.gonder(await dosyaYap(kes(c, p.x * c.width, p.y * c.height, p.w * c.width, p.h * c.height), p.ad)); const r = await this.$wire.setCover(p.ad); if (r?.hata) throw new Error(r.hata); }
        this.yukleniyor = false; this.kapat();
      } catch (h) { console.error(h); this.hata = h.message; this.durum = ''; } finally { this.yukleniyor = false; await this.$wire.finish(); }
    },
  };
}));
