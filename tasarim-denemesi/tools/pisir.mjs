// node tools/pisir.mjs [süzgeç]  -> public/ altına hazır görselleri yazar (geliştirme sunucusu açık olmalı)
import { chromium } from 'playwright-core'; import { mkdirSync, writeFileSync, readFileSync, existsSync } from 'node:fs'; import { dirname } from 'node:path';
const f = process.argv[2] ? new RegExp(process.argv[2]) : /./, b = await chromium.launch({ channel: 'chrome', headless: true }), p = await b.newPage(); p.on('pageerror', (e) => console.log('HATA', e.message)); p.on('console', (m) => m.type() === 'error' && console.log(m.text()));
await p.goto('http://localhost:5180/pisir.html'); await p.waitForFunction(() => window.hazir, null, { timeout: 30000 });
const mf = 'src/olcu.json', olcu = existsSync(mf) ? JSON.parse(readFileSync(mf, 'utf8')) : {}; let n = 0, kb = 0;
for (const k of (await p.evaluate(() => liste())).filter((k) => f.test(k))) { const r = await p.evaluate((k) => pisir(k), k), buf = Buffer.from(r.data.split(',')[1], 'base64'); mkdirSync(dirname('public/' + r.path), { recursive: true }); writeFileSync('public/' + r.path, buf); olcu[k] = [r.w, r.h]; n++; kb += buf.length / 1024; }
writeFileSync(mf, JSON.stringify(olcu)); console.log(n, 'görsel,', Math.round(kb), 'KB'); await b.close();
