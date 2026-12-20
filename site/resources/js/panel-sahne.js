// Panel: ana sayfadaki açılan kitabın canlı düzenleyicisi. Sahne sitedekiyle aynı koddur (stage.js).
// Ekrandaki her şey "veri"yi değiştirir; ciz() ekrandaki sahneyle farkını bulup yalnız değişeni yeniden kurar.
import { createStage } from './stage.js';

const kopya = (x) => JSON.parse(JSON.stringify(x)), yuvarla = (n) => Math.round(n * 1000) / 1000, sinir = (n, a, b) => Math.min(b, Math.max(a, n));
const OYNAK = ['sway', 'drift', 'slide', 'bob', 'spin'];

document.addEventListener('alpine:init', () => window.Alpine.data('sahneAraci', () => {
  // 3D nesneler Alpine'ın izlemesine girmemeli, bozulur
  let sahne = null, cizili = null, sira = Promise.resolve(), zaman = 0, anZaman = 0, son = '', kayitli = '', tutulan = null, kapandi = false;
  const ayar = JSON.parse(document.getElementById('sahne-ayar').textContent), temel = (g) => ayar.gorseller[g];

  // Sunucudaki Scene::pages ile aynı iş: görsel adları adrese, yaş sırası yazıya çevrilir
  const parcalar = (liste) => liste.map((p, no) => {
    const g = temel(p.g), yas = /^yas-sira:(\d+)$/.exec(p.hedef || ''), ad = yas ? ayar.yaslar[yas[1] - 1] : null; if (!g || (yas && !ad)) return null;
    return { ...p, no, u: g.u, r: g.r, tabela: g.tabela, yazi: p.yazi?.tr || (g.tabela ? ad || '' : ''), href: p.hedef ? '#' : undefined, hedef: undefined };
  }).filter(Boolean);
  const coz = (s) => ({ ...s, baski: temel(s.baski)?.u, dal: temel(s.dal)?.u, parcalar: parcalar(s.parcalar), cevre: parcalar(s.cevre) });
  const cozum = (v, hepsi = true) => { let s = v.sayfalar.filter((x) => hepsi || !x.gizli); if (!s.length) s = v.sayfalar.slice(0, 1); return { kapak: temel(v.kapak)?.u || '/gorsel/sahne/sahnekapak.webp', ordek: v.ordek, toz: v.toz, sayfalar: s.map(coz) }; };
  const kokluIz = (v) => JSON.stringify([v.kapak, v.ordek, v.toz, v.sayfalar.map((s) => [s.id, s.baski, s.dal, s.gece])]);
  const sayfaIz = (s) => JSON.stringify([s.renk, s.ordek, s.parcalar, s.cevre]);

  return {
    ayar: { ...ayar, veri: null }, veri: ayar.veri, no: 0, sekme: 'parca', secili: null, ekliyor: null, hareket: false, telefon: false, hazir: false, sorun: '', hata: '', durum: '', mesgul: false, degisik: false, gecmis: [], surum: ayar.surum,
    ordekAyar: [{ k: 'x', ad: 'Sağa sola', min: -3.3, max: 3.3, adim: .02 }, { k: 'z', ad: 'Öne arkaya', min: -2, max: 2.2, adim: .02 }, { k: 'y', ad: 'Yerden yükseklik', min: 0, max: 3, adim: .02 }, { k: 's', ad: 'Büyüklük', min: .15, max: 1.2, adim: .01 }, { k: 'don', ad: 'Baktığı yön', min: -3.2, max: 3.2, adim: .05 }],
    renkler: [
      ['Gökyüzü', [['ust', null, 'Üst'], ['orta', null, 'Orta'], ['alt', null, 'Alt'], ['parlama', null, 'Güneş parlaması'], ['sis', null, 'Uzaktaki sis']]],
      ['Tepeler', [0, 1, 2, 3].map((i) => ['tepe', i, `${i + 1}. tepe`])], ['Kitabın çevresi', [['yer', null, 'Yer'], ...[0, 1, 2, 3, 4, 5].map((i) => ['halka', i, `${i + 1}. basamak`])]],
      ['Işık', [['isik', null, 'Güneş ışığı'], ['gok', null, 'Gökten yansıyan'], ['golge', null, 'Yerden yansıyan'], ['toz', null, 'Uçuşan tozlar']]],
    ],

    get sayfa() { return this.veri.sayfalar[this.no]; },
    get parca() { return this.secili && this.secili.tur !== 'ordek' ? this.sayfa[this.secili.tur][this.secili.i] : null; },

    init() {
      for (const s of this.veri.sayfalar) this.duzenle(s); son = kayitli = JSON.stringify(this.veri);
      this.$watch('veri', () => this.degisti()); this.$watch('hareket', (x) => sahne?.setMotion(x)); this.$watch('telefon', () => this.kur());
      this.fareyiBagla(); this.kur(); const dongu = () => { if (kapandi) return; requestAnimationFrame(dongu); this.cerceveCiz(); }; dongu();
    },
    destroy() { kapandi = true; sahne?.destroy(); },
    duzenle(s) { for (const k of ['ad', 'baslik', 'metin']) s[k] = { tr: s[k]?.tr ?? '', en: s[k]?.en ?? '' }; s.dugmeler.forEach((d) => { d.yazi = { tr: d.yazi?.tr ?? '', en: d.yazi?.en ?? '' }; }); },

    /* ---- çizim ---- */
    degisti() {
      if (tutulan) return; clearTimeout(zaman); zaman = setTimeout(() => this.ciz(), 90); this.degisik = JSON.stringify(this.veri) !== kayitli;
      clearTimeout(anZaman); anZaman = setTimeout(() => this.anKaydet(), 450);
    },
    anKaydet() { clearTimeout(anZaman); const s = JSON.stringify(this.veri); if (s === son) return; this.gecmis.push(son); if (this.gecmis.length > 60) this.gecmis.shift(); son = s; },
    geriAl() { this.anKaydet(); const s = this.gecmis.pop(); if (!s) return; son = s; this.veri = JSON.parse(s); this.no = Math.min(this.no, this.veri.sayfalar.length - 1); if (!this.parca && this.secili?.tur !== 'ordek') this.secili = null; },
    ciz() { // değişiklikler sıraya girer; aynı anda iki kurulum sahneyi bozar
      sira = sira.then(async () => {
        if (kapandi || !cizili) return; if (kokluIz(this.veri) !== cizili.koklu) { await this.sahneKur(); return; }
        for (const [i, s] of this.veri.sayfalar.entries()) { const iz = sayfaIz(s); if (iz !== cizili.sayfalar[i]) { cizili.sayfalar[i] = iz; await sahne.yenile(i, coz(kopya(s))); } }
      }).catch((h) => console.error(h)); return sira;
    },
    kur() { sira = sira.then(() => this.sahneKur()).catch((h) => { console.error(h); this.sorun = 'Bu tarayıcı 3D sahneyi gösteremiyor. Güncel Chrome, Edge ya da Safari ile deneyin.'; }); return sira; },
    async sahneKur() {
      if (kapandi) return; this.hazir = false; sahne?.destroy(); sahne = null; const v = kopya(this.veri), t = document.createElement('canvas'); this.$refs.tuval.replaceChildren(t);
      cizili = { koklu: kokluIz(v), sayfalar: v.sayfalar.map(sayfaIz) }; await document.fonts.load(`800 40px ${getComputedStyle(document.documentElement).getPropertyValue('--baslik')}`, 'A').catch(() => {});
      const s = await createStage(t, { veri: cozum(v), motion: false, small: this.telefon, duzen: {} }); if (kapandi) { s.destroy(); return; }
      sahne = s; await s.hepsi; s.open(); s.goTo(this.no); if (this.hareket) s.setMotion(true); this.hazir = true; window.__duzen = this;
    },
    git(i) { this.no = i; this.secili = this.ekliyor = null; sahne?.goTo(i); },
    cerceveCiz() {
      const c = this.$refs.cerceve, k = this.hazir && this.secili && sahne && sahne.spread === this.no ? sahne.kutu(this.secili.tur, this.secili.i) : null; if (!k) { c.hidden = true; return; }
      c.hidden = false; c.style.cssText = `left:${k[0] - 5}px;top:${k[1] - 5}px;width:${k[2] - k[0] + 10}px;height:${k[3] - k[1] + 10}px`;
    },

    /* ---- fareyle taşıma ---- */
    fareyiBagla() {
      const kutu = this.$refs.tuval;
      kutu.addEventListener('pointerdown', (e) => {
        if (!sahne || !this.hazir || e.button) return; const k = sahne.sec(e); this.ekliyor = null; if (!k) { this.secili = null; return; } e.preventDefault(); kutu.focus({ preventScroll: true });
        this.secili = k.ordek ? { tur: 'ordek' } : { tur: k.tur, i: k.i }; this.sekme = 'parca'; const n = k.ordek ? this.sayfa.ordek : this.parca, havada = !k.ordek && ((n.y || 0) > .3 || n.hava !== undefined), yer = (ev) => sahne.yer(ev, n.y || 0, havada ? n.z : null), bas = yer(e); if (!bas) return;
        kutu.setPointerCapture(e.pointerId); tutulan = { yer, bas, havada, ilk: { x: n.x, y: n.y || 0, z: n.z }, n, oynadi: false };
      });
      kutu.addEventListener('pointermove', (e) => {
        const t = tutulan; if (!t) return; const p = t.yer(e); if (!p) return; const [a, b] = this.sinirlar(); t.oynadi = true;
        t.n.x = yuvarla(sinir(t.ilk.x + p.x - t.bas.x, a.x, b.x)); if (t.havada) t.n.y = yuvarla(sinir(t.ilk.y + p.y - t.bas.y, .3, b.y)); else t.n.z = yuvarla(sinir(t.ilk.z + p.z - t.bas.z, a.z, b.z));
        sahne.tasi(this.secili.tur, this.secili.i, t.n.x, t.n.y || 0, t.n.z);
      });
      const birak = () => { const t = tutulan; tutulan = null; if (t?.oynadi) this.degisti(); }; kutu.addEventListener('pointerup', birak); kutu.addEventListener('pointercancel', birak);
    },
    sinirlar() { const t = this.secili?.tur; return t === 'cevre' ? [{ x: -16, z: -14 }, { x: 16, y: 10, z: 3.5 }] : t === 'ordek' ? [{ x: -3.3, z: -2 }, { x: 3.3, y: 3, z: 2.2 }] : [{ x: -3.6, z: -2.2 }, { x: 3.6, y: 5, z: 2.2 }]; },
    tus(e) {
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'z' && !e.target.closest('input[type=text],input[type=url],textarea')) { e.preventDefault(); this.geriAl(); return; }
      if (document.activeElement !== this.$refs.tuval || !this.secili) return; const n = this.secili.tur === 'ordek' ? this.sayfa.ordek : this.parca, d = e.shiftKey ? .2 : .03, [a, b] = this.sinirlar(); if (!n) return;
      const yon = { ArrowLeft: ['x', -d], ArrowRight: ['x', d], ArrowUp: [(n.y || 0) > .3 ? 'y' : 'z', (n.y || 0) > .3 ? d : -d], ArrowDown: [(n.y || 0) > .3 ? 'y' : 'z', (n.y || 0) > .3 ? -d : d] }[e.key];
      if (yon) { e.preventDefault(); const [k, f] = yon; n[k] = yuvarla(sinir((n[k] || 0) + f, k === 'y' ? .31 : a[k], b[k])); } else if (e.key === 'Delete' && this.parca) this.parcaSil();
    },

    /* ---- parçalar ---- */
    gorsel: temel, gorselAdi: (g) => temel(g)?.ad || 'Silinmiş görsel', goster: (n) => (Math.round((n || 0) * 100) / 100).toLocaleString('tr'),
    ayarlar() {
      const c = this.secili.tur === 'cevre', [a, b] = this.sinirlar();
      return [{ k: 'x', ad: 'Sağa sola', min: a.x, max: b.x, adim: .02 }, { k: 'z', ad: 'Öne arkaya', min: a.z, max: b.z, adim: .02 }, { k: 'y', ad: 'Yerden yükseklik', min: c ? 0 : -.5, max: b.y, adim: .02 }, { k: 'w', ad: 'Büyüklük', min: .2, max: c ? 10 : 7.5, adim: .02 },
        { k: 'sway', ad: 'Rüzgârda sallanma', min: 0, max: .3, adim: .01 }, { k: 'drift', ad: 'Sağa sola süzülme', min: 0, max: 1.5, adim: .02 }, { k: 'slide', ad: 'Dalga gibi kayma', min: -1, max: 1, adim: .02 }, { k: 'bob', ad: 'İnip çıkma', min: 0, max: .5, adim: .01 }, { k: 'spin', ad: 'Kendi etrafında dönme', min: -1, max: 1, adim: .05 }, ...(c ? [] : [{ k: 'isil', ad: 'Çevresinde parıltı', min: 0, max: 5, adim: .1 }])];
    },
    ayarla(a, v) { if (v === 0 && !['x', 'z', 'w'].includes(a.k)) delete this.parca[a.k]; else this.parca[a.k] = v; if (OYNAK.includes(a.k) && v) this.hareket = true; },
    gruplar(zemin) { const m = new Map(); for (const [g, r] of Object.entries(ayar.gorseller)) { if (!zemin && ['Sayfa zeminleri', 'Öndeki dallar'].includes(r.grup)) continue; if (!m.has(r.grup)) m.set(r.grup, []); m.get(r.grup).push([g, r]); } return [...m]; },
    secenek(grup) { return this.yenilik >= 0 ? Object.entries(ayar.gorseller).filter(([, r]) => r.grup === grup || r.grup === 'Yüklediklerim') : []; }, yenilik: 0,
    parcaSec(g) {
      if (this.ekliyor === 'degistir') { this.parca.g = g; this.ekliyor = null; return; } const tur = this.ekliyor, l = this.sayfa[tur]; if (l.length >= this.ayar.enCok.parca) { this.hata = `En fazla ${this.ayar.enCok.parca} parça olabilir. Fazlası telefonları yavaşlatır.`; this.ekliyor = null; return; }
      const gok = temel(g).grup === 'Gök'; l.push({ g, x: tur === 'cevre' ? 6 : 1.4, z: gok ? -1.9 : tur === 'cevre' ? -3 : 1.1, w: tur === 'cevre' ? 2 : 1, ...(gok ? { y: 1.9, ...(tur === 'cevre' ? {} : { stem: true }) } : {}) }); this.ekliyor = null; this.secili = { tur, i: l.length - 1 };
    },
    cogalt() { const l = this.sayfa[this.secili.tur]; if (l.length >= this.ayar.enCok.parca) return; const p = kopya(this.parca); p.x = yuvarla(p.x + .35); l.push(p); this.secili = { tur: this.secili.tur, i: l.length - 1 }; },
    parcaSil() { const { tur, i } = this.secili; this.secili = null; this.sayfa[tur].splice(i, 1); },
    parcaYazi(dil, v) { const y = { tr: '', en: '', ...this.parca.yazi, [dil]: v }; if (y.tr || y.en) this.parca.yazi = y; else delete this.parca.yazi; },
    hedefSec(n, h) { if (h) n.hedef = h; else { delete n.hedef; delete n.adres; } if (h !== 'adres') delete n.adres; },
    hedefAdi(h, adres = '') { if (!h) return ''; if (h === 'adres') return (adres || '').replace(/^https?:\/\/(www\.)?|\/$/gi, '') || 'Adres'; const y = /^yas-sira:(\d+)$/.exec(h); if (y) return ayar.yaslar[y[1] - 1] || ''; for (const l of Object.values(ayar.hedefler)) if (l[h]) return l[h]; return this.veri.sayfalar.find((s) => `sahne:${s.id}` === h)?.ad.tr || ''; },

    /* ---- sayfalar ve renkler ---- */
    sayfaEkle() {
      const s = kopya(this.sayfa); s.id = Math.max(...this.veri.sayfalar.map((x) => x.id)) + 1; s.ad = { tr: `Sayfa ${this.veri.sayfalar.length + 1}`, en: '' }; s.baslik = { tr: 'Yeni başlık', en: '' }; s.metin = { tr: '', en: '' }; s.dugmeler = []; s.yaslar = false;
      this.veri.sayfalar.splice(this.no + 1, 0, s); this.no++; this.secili = null; this.sekme = 'yazi';
    },
    sayfaSil() { if (!confirm(`“${this.sayfa.ad.tr}” sayfası silinsin mi? Kaydetmeden önce “Geri al” ile dönebilirsiniz.`)) return; const i = this.no; this.secili = null; this.no = Math.max(0, i - 1); this.veri.sayfalar.splice(i, 1); },
    tasi(f) { const l = this.veri.sayfalar, i = this.no; const [s] = l.splice(i, 1); l.splice(i + f, 0, s); this.no = i + f; },
    renkVer(r) { this.sayfa.renk = kopya(r.renk); this.sayfa.gece = r.gece; this.sayfa.koyu = r.koyu; },
    renkYaz(k, i, v) { v = v.toUpperCase(); if (i === null) this.sayfa.renk[k] = v; else this.sayfa.renk[k][i] = v; },

    /* ---- sunucu ---- */
    gonder(alan, dosya) { return new Promise((ok, hata) => this.$wire.upload(alan, dosya, ok, () => hata(new Error('Dosya gönderilemedi. İnternet bağlantınızı kontrol edip yeniden deneyin.')))); },
    async resimYukle(e, bitince) {
      const d = e.target.files[0]; e.target.value = ''; if (!d || this.mesgul) return; this.mesgul = true; this.hata = ''; this.durum = 'Yükleniyor';
      try { await this.gonder('resim', d); const r = await this.$wire.addPicture(); if (r.hata) throw new Error(r.hata); ayar.gorseller[r.g] = r.bilgi; this.yenilik++; bitince?.(r.g); } catch (h) { this.hata = h.message; } finally { this.mesgul = false; }
    },
    async kaydet() {
      this.anKaydet(); this.mesgul = true; this.hata = ''; const metin = JSON.stringify(this.veri);
      try {
        const { ilkKareler } = await import('./ilk-kare.js'), k = await ilkKareler(cozum(JSON.parse(metin), false), (i, n) => { this.durum = `Hazırlanıyor ${i + 1}/${n}`; });
        this.durum = 'Gönderiliyor'; for (const [ad, b] of Object.entries(k)) await this.gonder(`kareler.${ad}`, new File([b], `${ad}.webp`, { type: 'image/webp' }));
        const r = await this.$wire.store(metin, this.surum); if (r.hata) throw new Error(r.hata); this.surum = r.surum; kayitli = metin; this.degisik = JSON.stringify(this.veri) !== kayitli;
      } catch (h) { this.hata = h.message || 'Kaydedilemedi. Yeniden deneyin.'; } finally { this.mesgul = false; }
    },
    birak(e) { if (this.degisik || this.mesgul) e.preventDefault(); },
  };
}));
