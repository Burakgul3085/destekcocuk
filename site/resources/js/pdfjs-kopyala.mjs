// PDF okuyucunun yazı tipi ve renk dosyaları public/pdfjs altına konur; panelde PDF'den sayfa alınırken kullanılır
import { cpSync, rmSync } from 'node:fs';

rmSync('public/pdfjs', { recursive: true, force: true });
for (const d of ['cmaps', 'standard_fonts', 'wasm', 'iccs']) cpSync(`node_modules/pdfjs-dist/${d}`, `public/pdfjs/${d}`, { recursive: true });
