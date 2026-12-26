// Yarım kalan resimler yalnız bu cihazda, tarayıcının kendi deposunda durur; sunucuya hiçbir şey gitmez
const EN_COK = 24; let db;
const ac = () => db ??= new Promise((ok, hata) => { const i = indexedDB.open('boyama', 1); i.onupgradeneeded = () => { i.result.createObjectStore('resim', { keyPath: 'no' }); i.result.createObjectStore('ozet', { keyPath: 'no' }); }; i.onsuccess = () => { i.result.onversionchange = () => { i.result.close(); db = null; }; ok(i.result); }; i.onerror = () => { db = null; hata(i.error); }; });
const is = async (depo, tur, yap) => { const d = await ac(); return new Promise((ok, hata) => { const t = d.transaction(depo, tur), s = yap(t); t.oncomplete = () => ok(s?.result); t.onerror = t.onabort = () => hata(t.error); }); };
const boru = async (d, b) => new Uint8Array(await new Response(new Blob([d]).stream().pipeThrough(b)).arrayBuffer());

export const ozetler = () => is(['ozet'], 'readonly', (t) => t.objectStore('ozet').getAll());
export async function oku(no) { const k = await is(['resim'], 'readonly', (t) => t.objectStore('resim').get(no)); if (k?.sikisik) k.d = await boru(k.d, new DecompressionStream('gzip')); return k; }
export async function yaz(k, kucuk) {
  const sikisik = 'CompressionStream' in window, d = sikisik ? await boru(k.d, new CompressionStream('gzip')) : k.d;
  await is(['resim', 'ozet'], 'readwrite', (t) => { t.objectStore('resim').put({ ...k, d, sikisik }); t.objectStore('ozet').put({ no: k.no, surum: k.surum, zaman: Date.now(), kucuk }); });
  const l = (await ozetler()).sort((a, b) => b.zaman - a.zaman).slice(EN_COK); for (const o of l) await sil(o.no);
}
export const sil = (no) => is(['resim', 'ozet'], 'readwrite', (t) => { t.objectStore('resim').delete(no); t.objectStore('ozet').delete(no); });
