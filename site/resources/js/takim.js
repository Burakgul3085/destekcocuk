// Set sayfasının masası: kitaplar yığından (ya da kutusundan) kalkıp dizilir, seçilen öne gelir ve yerini 3D kitaba (kitap.js) bırakır.
// Dizilişin yeri ve ölçüsü sayfadaki .takim listesidir; tıklama ve klavye oradaki bağlantılarındır.
import * as THREE from 'three';
import { cizici, erken, hazirla } from './cizim.js';
import gsap from 'gsap';
import { $, $$ } from './ortak.js';
import { PI, UZAK, clamp, isiklar, kadraj, kitaplik, lerp, yumusak } from './takim-parca.js';

const P = 100;
export async function createTakim(kok) {
  const tuval = $('.takimtuval', kok), liste = $('.takim', kok), linkler = $$('a', liste), v = JSON.parse(kok.dataset.takim), kucuk = innerWidth < 760;
  const renderer = cizici({ canvas: tuval, antialias: true, alpha: true, powerPreference: 'high-performance' }); renderer.shadowMap.enabled = true; renderer.shadowMap.type = THREE.PCFShadowMap; renderer.shadowMap.autoUpdate = false;
  const scene = new THREE.Scene(), camera = new THREE.PerspectiveCamera(), gun = isiklar(scene, kucuk), K = await kitaplik(renderer);
  const duvar = new THREE.Mesh(new THREE.PlaneGeometry(1, 1), new THREE.ShadowMaterial({ color: '#6B3F12', opacity: .16 })); duvar.receiveShadow = true; const masa = new THREE.Group(), masaM = K.ahsapMat(2.4, 2.2), onM = K.ahsapMat(3, .15, '#E9C795'); scene.add(duvar, masa);
  let W = 1, H = 1, yT = -5, kalite = 1, kirli = 3, one = 1, arka = -3.4; const yan = { t: 0, k: 1 }; const boya = () => { kirli = 3; };
  const kitaplar = await Promise.all(linkler.map(async (a, i) => { const b = await K.kitap(v.kitaplar[i], 1); scene.add(b.g); return { ...b, a, i, id: v.kitaplar[i].id, u: 0, ust: 0, e: 0 }; })), n = kitaplar.length;
  // Kitaplar iki sıra duruyorsa üst sıranın altına duvara bağlı ince bir raf gelir (iki sıra mı, CSS karar verir)
  let kutu = null, basamak = null; if (v.kutulu) { kutu = K.kutu(v, kitaplar.reduce((t, b) => t + b.T + .012, 0), 1.02, Math.max(...kitaplar.map((b) => b.w)) - .05); scene.add(kutu); } if (n > 2) { basamak = K.blok(1, .16, 1, [masaM, masaM, masaM, masaM, onM, masaM]); scene.add(basamak); }
  const D = (x, y, z) => new THREE.Quaternion().setFromEuler(new THREE.Euler(x, y, z, 'YXZ')), v3 = (x, y, z) => new THREE.Vector3(x, y, z), gec = v3(), gecQ = new THREE.Quaternion();

  function boyut() {
    const r = kok.getBoundingClientRect(), l = liste.getBoundingClientRect(); if (!r.width || !l.width) return; W = r.width / P; H = r.height / P; yT = -(l.bottom - r.top) / P; const goz = v3((l.left + l.width / 2 - r.left) / P, yT + Math.min(3.6, l.height / P * .9), 0);
    renderer.setPixelRatio(Math.min(devicePixelRatio || 1, 1.75, Math.sqrt(4.2e6 / (r.width * r.height))) * kalite); renderer.setSize(r.width, r.height, false); kadraj(camera, { sol: 0, sag: W, ust: 0, alt: -H }, goz.x, goz.y); camera.goz = goz; gun.alan(goz.x, yT + 2, Math.max(8, l.width / P + 2), 8);
    // Masanın ön kenarı bölümün altından biraz yukarıda biter
    const h = goz.y - yT, bot = goz.y + H - .26; one = UZAK - h * UZAK / bot; masa.clear(); masa.add(K.blok(W * 2.6 + 8, .34, one - arka, [masaM, masaM, masaM, masaM, onM, masaM], W / 2, yT - .17, (one + arka) / 2)); duvar.scale.set(W * 3, H * 3, 1); duvar.position.set(W / 2, -H / 2, arka);
    let yig = yT; const kw = kitaplar.map((b) => { const q = b.a.getBoundingClientRect(); return { x: (q.left + q.width / 2 - r.left) / P, y: -(q.bottom - r.top) / P, w: q.width / P }; }), kk = Math.min(...kitaplar.map((b, i) => kw[i].w / b.w)), kx = (l.left + l.width / 2 - r.left) / P;
    // Bir kitap eldeyken ötekiler solda, sırtları önde ayakta bekler; kutulu sette kutu küçülüp sola çekilir. Orta kitaba yer kalsın diye ölçüleri boşluğa göredir
    const sol = (l.left - r.left) / P + .1, bos = (l.width / P - 3.9) / 2, aci = -.42, kutudaki = (b, lx, yer, k) => { const px = (lx + b.T / 2) * k, pz = (-b.w / 2 + .05) * k; return { p: v3(yer.x + px * Math.cos(aci) + pz * Math.sin(aci), yT + (.05 + b.h / 2) * k, yer.z - px * Math.sin(aci) + pz * Math.cos(aci)), q: D(0, PI / 2 + aci, 0) }; };
    if (kutu) { const gen = kutu.userData.W * Math.cos(aci) + .3; yan.k = clamp(bos / (gen * kk), .34, .85); kutu.yer = v3(kx - .5 * kk, yT, -1.1); kutu.yan = v3(sol + gen / 2 * kk * yan.k, yT, -1.7); kutu.rotation.y = aci; } let lx = kutu ? -(kutu.userData.W / 2 - kutu.userData.K) : 0;
    kitaplar.forEach((b, i) => {
      b.k = kw[i].w / b.w; b.kk = kk; const arkada = kw[i].y - yT > .4, z = arkada ? -.9 : 0;
      b.dizi = { p: v3(kw[i].x, kw[i].y + b.h * b.k / 2, z + i * .09 + b.T * b.k / 2), q: D(-.04, .13, 0) }; if (arkada) { b.dizi.p.x = goz.x + (b.dizi.p.x - goz.x) * (UZAK - z) / UZAK; b.dizi.p.y = goz.y + (b.dizi.p.y - goz.y) * (UZAK - z) / UZAK; }
      if (kutu) { b.son = kutudaki(b, lx, kutu.yer, kk); b.yan = kutudaki(b, lx, kutu.yan, kk * yan.k); lx += b.T + .012; }
    });
    // Yığın: kitaplar yatık, sırtları izleyene bakar; ilk kitap en üstte
    if (!kutu) [...kitaplar].reverse().forEach((b, i) => { b.son = { p: v3(kx + Math.sin(i * 2.3) * .09, yig + b.T * kk / 2, -1.2), q: D(0, PI / 2 + Math.sin(i * 1.7) * .09, 0).multiply(D(0, 0, 0)) }; b.son.q = new THREE.Quaternion().setFromEuler(new THREE.Euler(0, Math.sin(i * 1.7) * .09, 0)).multiply(new THREE.Quaternion().setFromRotationMatrix(new THREE.Matrix4().makeBasis(v3(0, 0, -1), v3(-1, 0, 0), v3(0, 1, 0)))); yig += (b.T + .008) * kk; });
    if (!kutu) { yan.k = clamp((bos - .5) / (kitaplar.reduce((t, b) => t + b.T + .014, 0) * kk), .45, .85); const k = kk * yan.k; let x = sol; for (const b of kitaplar) { b.yan = { p: v3(x + b.T * k / 2, yT + b.h * k / 2, -1.5), q: D(0, PI / 2 - .12, 0) }; x += (b.T + .014) * k; } }
    if (basamak) { const us = kw.filter((q) => q.y - yT > .4); basamak.visible = us.length > 0; if (us.length) { const y = goz.y + (us[0].y - goz.y) * (UZAK + .9) / UZAK, b0 = kitaplar[0]; const on = -.9 + b0.T * b0.k / 2 + .4; basamak.scale.set((us.at(-1).x - us[0].x + us[0].w * 1.35) * 1.06, 1, on - arka); basamak.position.set(goz.x, y - .08, (on + arka) / 2); } }
    boya();
  }
  /* ---- seçilen kitabın hedefi: ekrandaki düz kapağın tam üstü ---- */
  let hedef = null; function hedefle(q) { const r = kok.getBoundingClientRect(), z = 3, s = (UZAK - z) / UZAK, g = camera.goz, x = (q.left + q.width / 2 - r.left) / P, y = -(q.top + q.height / 2 - r.top) / P; hedef = { p: v3(g.x + (x - g.x) * s, g.y + (y - g.y) * s, z), w: q.width / P * s }; }
  const bas = v3(), basQ = new THREE.Quaternion();
  function dur() {
    if (kutu) { kutu.position.lerpVectors(kutu.yer, kutu.yan, yan.t); kutu.scale.setScalar(kitaplar[0].kk * lerp(1, yan.k, yan.t)); }
    for (const b of kitaplar) {
      const u = yumusak(b.u), e = yumusak(b.e), kalk = Math.sin(Math.min(1, b.u * 1.15) * PI) * (kutu ? .5 : 1.15); bas.lerpVectors(b.son.p, b.yan.p, yan.t); basQ.slerpQuaternions(b.son.q, b.yan.q, yan.t); gec.lerpVectors(bas, b.dizi.p, kutu ? yumusak((b.u - .2) / .8) : u); gec.y += kalk + b.ust * .16; gec.z += (kutu ? Math.sin(Math.min(1, b.u * 1.3) * PI) * 1.7 : Math.sin(u * PI) * .8) + b.ust * .35; gecQ.slerpQuaternions(basQ, b.dizi.q, kutu ? yumusak((b.u - .35) / .65) : u); let k = lerp(b.kk * lerp(1, yan.k, yan.t), b.k, u) * (1 + b.ust * .03);
      if (e > 0 && hedef) { gec.lerp(hedef.p, e); gec.y += Math.sin(e * PI) * .35; gecQ.slerp(D(0, 0, 0), e); k = lerp(k, hedef.w / b.w, e); }
      b.g.position.copy(gec); if (e > 0) b.g.position.z -= b.T * k / 2 * e; b.g.quaternion.copy(gecQ); b.g.scale.setScalar(k);
    }
  }

  const git = (b, o) => new Promise((r) => { gsap.to(b, { overwrite: 'auto', ease: 'power1.inOut', onUpdate: boya, onComplete: r, ...o }); });
  kitaplar.forEach((b) => { for (const [o, d] of [['pointerenter', 1], ['focus', 1], ['pointerleave', 0], ['blur', 0]]) b.a.addEventListener(o, () => git(b, { ust: d, duration: .3, ease: 'power2.out' })); });
  let secili = null; const diz = (gecik = 0) => Promise.all(kitaplar.map((b) => git(b, { u: 1, duration: 1.05, delay: gecik + b.i * .11 })));

  let raf = 0, son = 0, kare = 0, fps = [], acik = false, gorunur = false, basladi = false;
  function adimla(now) {
    raf = requestAnimationFrame(adimla); if (erken(now, son)) return; const gecen = son ? now - son : 16; son = now; if (kirli <= 0) { fps.length = 0; return; } kirli--; kare++;
    fps.push(gecen); if (fps.length > 60) { const m = [...fps].sort((a, b) => a - b)[30]; fps.length = 0; if (m > 26 && kalite > .7) { kalite -= .15; boyut(); } }
    dur(); renderer.shadowMap.needsUpdate = true; renderer.render(scene, camera);
  }
  const isle = () => { const calis = acik && gorunur && !document.hidden; if (calis && !raf) { son = 0; boya(); raf = requestAnimationFrame(adimla); if (!basladi) { basladi = true; diz(.35); } } else if (!calis && raf) { cancelAnimationFrame(raf); raf = 0; } };
  boyut(); dur(); await hazirla(renderer, scene, camera); renderer.shadowMap.needsUpdate = true; renderer.render(scene, camera);
  new IntersectionObserver((e) => { gorunur = e.at(-1).isIntersecting; isle(); }).observe(kok); document.addEventListener('visibilitychange', isle); new ResizeObserver(boyut).observe(kok); document.fonts.ready.then(boyut);
  return {
    ac(on) { acik = on; if (!on && basladi) { gsap.killTweensOf([yan, ...kitaplar]); yan.t = secili ? 1 : 0; kitaplar.forEach((b) => { b.u = secili ? 0 : 1; b.e = b === secili ? 1 : 0; b.ust = 0; }); } isle(); },
    /** Kitabı düz kapağın yerine uçurur, ötekiler yerine döner */
    async uc(id, yer) { secili = kitaplar.find((b) => b.id === id); hedefle(yer); secili.g.visible = true; gsap.killTweensOf(kitaplar); basladi = true; git(yan, { t: 1, duration: .5 }); kitaplar.forEach((b) => { b.g.visible = true; b.ust = 0; if (b !== secili) { git(b, { u: 0, duration: .8, delay: .1 + b.i * .05 }); if (b.e) git(b, { e: 0, duration: .6 }); } }); await git(secili, { e: 1, duration: .85, ease: 'power2.inOut' }); },
    gizle() { if (secili) secili.g.visible = false; for (const b of kitaplar) if (b !== secili) b.g.visible = true; boya(); },
    /** 3D kitapta başka kitaba geçilince masadaki yerler de değişir */
    degis(id, yer) { const y = kitaplar.find((b) => b.id === id); if (y === secili) return; hedefle(yer); if (secili) { secili.g.visible = true; secili.e = 0; secili.u = 0; } secili = y; gsap.killTweensOf(y); y.e = 1; y.u = 0; y.g.visible = false; boya(); },
    topla(yer) { if (!secili) return; hedefle(yer); secili.g.visible = true; secili.u = 1; const s = secili; secili = null; git(yan, { t: 0, duration: .9 }); git(s, { e: 0, duration: .8 }); kitaplar.forEach((b) => b !== s && git(b, { u: 1, duration: .95, delay: .08 + b.i * .08 })); boya(); },
    durum: () => ({ basladi, calisiyor: !!raf, u: kitaplar.map((b) => +b.u.toFixed(2)), e: kitaplar.map((b) => +b.e.toFixed(2)), gorunen: kitaplar.filter((b) => b.g.visible).length, kalite, kare, ucgen: renderer.info.render.triangles, cizim: renderer.info.render.calls }),
  };
}
