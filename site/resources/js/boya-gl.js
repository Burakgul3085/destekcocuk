// Boyama atölyesinin çizim programları (WebGL2). Kâğıt noktası (x sağa, y aşağı) her dokuda aynıdır; yalnız ekrana çizerken y çevrilir.

const ORTAK = `#version 300 es
precision highp float; precision highp int;
float ras(vec2 p){ p=fract(p*vec2(.1031,.1030)); p+=dot(p,p.yx+33.33); return fract((p.x+p.y)*p.x*7.13); }
float gurultu(vec2 p){ vec2 i=floor(p),f=fract(p); f=f*f*(3.-2.*f); return mix(mix(ras(i),ras(i+vec2(1,0)),f.x),mix(ras(i+vec2(0,1)),ras(i+vec2(1,1)),f.x),f.y); }
float bulut(vec2 p){ return gurultu(p)*.55+gurultu(p*2.1+7.)*.3+gurultu(p*4.3+3.)*.15; }
vec3 emme(vec3 c){ return -log(clamp(c,vec3(.035),vec3(.985))); }
`;

const ALAN = `
uniform sampler2D uAlan; uniform vec2 uAlanBoy; uniform vec2 uBoy; uniform int uMaske;
int alanNo(vec2 p){ ivec2 i=ivec2(clamp(p/uBoy,vec2(0),vec2(.99999))*uAlanBoy); vec3 c=texelFetch(uAlan,i,0).rgb; return int(c.r*255.+.5)+int(c.g*255.+.5)*256; }
`;

// Kuru boyanın alttaki renge karışması: kaydederken ve boyarken aynı hesap kullanılır, elini kaldırınca renk değişmez
const KATMAN = `
uniform float uOrt, uCarp, uSim;
vec4 ustune(vec4 alt, vec4 v){ if(v.a<.002) return alt; vec3 c=v.rgb/v.a; float a=min(v.a,1.)*uOrt; return vec4(mix(alt.rgb,mix(c,c*alt.rgb,uCarp),a),mix(alt.a,uSim,a)); }
uniform sampler2D uIslak; uniform vec2 uIslakAdim;
vec3 suyla(vec3 alt, vec2 uv, float dane){
  vec4 w=texture(uIslak,uv); if(w.r+w.g+w.b<.002) return alt;
  // Kuruyan boyada renk kenara toplanır, içi hafif dalgalı kalır
  float o=0.; for(int i=0;i<8;i++){ float t=float(i)*.785398; o+=dot(texture(uIslak,uv+vec2(cos(t),sin(t))*uIslakAdim*4.5).rgb,vec3(1)); }
  float ic=dot(w.rgb,vec3(1)), kenar=clamp((ic-o*.125)/(ic+.12),0.,1.)*(1.-w.a*.8);
  float yogun=(.86+dane*.3)*(1.+kenar*2.7); vec3 a=w.rgb*yogun; a/=1.+dot(a,vec3(1))*.12;
  return alt*exp(-a);
}
`;

const DORTGEN = `${ORTAK}
in vec2 k; uniform vec4 uKutu; uniform vec2 uHedef; out vec2 poz;
void main(){ poz=mix(uKutu.xy,uKutu.zw,k*.5+.5); gl_Position=vec4(poz/uHedef*2.-1.,0,1); }`;

export const KAYNAK = {
  /* ---- fırça izi: her iz küçük bir damladır, art arda basılır ---- */
  iz: [`${ORTAK}
in vec2 k; in vec4 d0; in vec4 d1; in vec4 d2; uniform vec2 uHedef; out vec2 q; out vec2 poz; flat out vec4 v1; flat out vec4 v2; flat out float ya;
void main(){ float c=cos(d0.w),s=sin(d0.w); vec2 e=k*1.06; q=e; vec2 r=e*vec2(d0.z*d1.y,d0.z); poz=d0.xy+vec2(c*r.x-s*r.y,s*r.x+c*r.y); v1=d1; v2=d2; ya=d0.z; gl_Position=vec4(poz/uHedef*2.-1.,0,1); }`,
  `${ORTAK}${ALAN}
in vec2 q; in vec2 poz; flat in vec4 v1; flat in vec4 v2; flat in float ya; out vec4 o;
uniform int uTur; uniform sampler2D uKagit,uDamga,uKaynak; uniform vec2 uCek; uniform float uTohum;
void main(){
  if(uMaske>=0 && alanNo(poz)!=uMaske) discard;
  float l=length(q), bas=v1.x, a=0., dane=texture(uKagit,poz/512.).r, ince=1.4/max(ya,1.); vec3 c=v2.rgb;
  if(l>1.03 && uTur!=9) discard;
  if(uTur==0){ // kuru boya: yalnız kâğıdın tepelerine değer, bastırınca çukurlara iner
    float e=1.-smoothstep(.45,1.,l), es=.86-bas*.62; a=e*smoothstep(es-.16,es+.2,dane+(ras(poz+v1.z)-.5)*.16)*(.16+bas*.34);
  } else if(uTur==1){ // pastel (mum boya)
    float p=l+(gurultu(poz*.16)-.5)*.3, e=1.-smoothstep(.74,.96,p), cizik=gurultu(vec2(q.y*7.+uTohum*9.,uTohum)), es=.74-bas*.52;
    a=e*smoothstep(es-.12,es+.16,dane*.72+cizik*.28)*(.3+bas*.4); c*=.95+dane*.1;
  } else if(uTur==2){ // tebeşir
    float e=pow(max(0.,1.-l),.8), t=dane*.6+ras(floor(poz*.8)+v1.z)*.4; a=e*smoothstep(.62-bas*.4,.92-bas*.3,t)*.34; c=mix(c,vec3(1),.06);
  } else if(uTur==3){ // keçeli, fosforlu
    a=(1.-smoothstep(1.-ince*1.6,1.,l));
  } else if(uTur==4){ // guaj: kıl izleri fırça boyunca uzar
    float kil=gurultu(vec2(q.y*11.+uTohum*31.,uTohum*7.))*.6+gurultu(vec2(q.y*27.+uTohum*13.,1.))*.4, e=1.-smoothstep(.8,1.,l+(kil-.5)*.34);
    a=e*smoothstep(.02,.4,kil+bas*.75-.3)*.92; c=clamp(c*(1.+(kil-.5)*.2)+(kil-.55)*.035,0.,1.);
  } else if(uTur==5){ // parmak boya: kalın, kenarında birikir, içinde parmak çizgileri kalır
    float e=1.-smoothstep(1.-ince*2.,1.,l+(gurultu(poz*.05+uTohum)-.5)*.08), cz=sin(q.y*21.+gurultu(poz*.03)*2.); a=e; c=clamp(c*(1.-.2*smoothstep(.72,.98,abs(q.y)))+cz*.022+(.5-abs(q.y))*.05,0.,1.);
  } else if(uTur==6){ // sprey: ince damlacıklar
    float don=v1.z*6.28; vec2 sp=mat2(cos(don),-sin(don),sin(don),cos(don))*(poz+v1.z*173.), h=floor(sp/4.6); float n=ras(h+v1.z*91.), n2=ras(h+v1.z*37.+5.), y=pow(max(0.,1.-l),1.5), R=.7+n2*n2*1.9; a=step(1.-y*.42*bas,n)*smoothstep(R,R-.9,distance(sp,(h+.28+.44*vec2(n2,fract(n2*7.)))*4.6))*.9+y*.012;
  } else if(uTur==7){ // simli
    float e=1.-smoothstep(.62,1.,l); a=e*(.55+dane*.4);
  } else if(uTur==8){ // gökkuşağı, silgi: yumuşak kenarlı dolu boya
    a=1.-smoothstep(1.-max(ince*2.,.12),1.,l);
  } else if(uTur==9){ // damga
    if(max(abs(q.x),abs(q.y))>1.) discard; vec2 t=(q*.5+.5); float n=v1.w; vec4 d=texture(uDamga,vec2((n+t.x)/8.,t.y)); a=d.a; c=mix(c*.72,c,d.r);
  } else if(uTur==10){ // suluboya: rengin kâğıtta emilen miktarı yazılır, su kanala ayrı durur
    float p=l+(bulut(poz*.035+uTohum)-.5)*.42, e=1.-smoothstep(.72,.98,p); if(e<=0.) discard; o=vec4(emme(c)*e*bas*(.75+dane*.5),e); return;
  } else if(uTur==11){ // dağıtma: parmağın geldiği yerdeki rengi sürükler
    float e=1.-smoothstep(.25,1.,l); vec4 s=texture(uKaynak,(poz-uCek)/uBoy); float g=e*.82*bas; o=vec4(s.rgb*g,g); return;
  } else { // ana sayfa: resmin kendi rengi kâğıttan çıkar
    float p=l+(bulut(poz*.02+uTohum)-.5)*.5, e=1.-smoothstep(.6,.95,p); c=texture(uKaynak,poz/uBoy).rgb; c=exp(-emme(c)*(.88+bulut(poz*.006)*.22+(dane-.5)*.2)); a=e*bas;
  }
  a*=v2.a; o=vec4(c*a,a);
}`],

  /* ---- dokununca dolan alan: boya dokunulan yerden kâğıda yayılır ---- */
  dolgu: [DORTGEN, `${ORTAK}${ALAN}
in vec2 poz; out vec4 o; uniform int uDesen; uniform vec3 uRenk,uRenk2; uniform vec2 uMerkez; uniform float uYari,uTohum; uniform sampler2D uKagit,uDamga,uKaynak;
float damga(vec2 p,float adim,float n,float buyuk){ p/=adim; if(mod(floor(p.y),2.)>.5) p.x+=.5; vec2 h=floor(p),f=fract(p)-.5; float t=ras(h+uTohum)*6.28; float c=cos(t*.12),s=sin(t*.12); f=mat2(c,-s,s,c)*f/buyuk; if(max(abs(f.x),abs(f.y))>.5) return 0.; return texture(uDamga,vec2((n+f.x+.5)/8.,f.y+.5)).a; }
void main(){
  if(alanNo(poz)!=uMaske) discard;
  float m=distance(poz,uMerkez)+(bulut(poz*.012+uTohum)-.5)*uYari*.5+(gurultu(poz*.06)-.5)*14.; float a=1.-smoothstep(uYari-10.,uYari,m); if(a<=0.) discard;
  float dane=texture(uKagit,poz/512.).r, islak=smoothstep(uYari-34.,uYari-8.,m); vec3 c=uRenk;
  if(uDesen==1) c=exp(-emme(uRenk)*(.62+bulut(poz*.0075+uTohum)*.62+(dane-.5)*.32));                       // suluboya
  else if(uDesen==2){ float g=smoothstep(.2,.52,dane*.7+gurultu(vec2(dot(poz,vec2(.7,.72))*.018,dot(poz,vec2(-.72,.7))*.19))*.36); c=mix(vec3(1),uRenk,g*.94); } // pastel
  else if(uDesen==3) c=mix(uRenk,uRenk2,damga(poz,74.,7.,.52));                                              // puantiye
  else if(uDesen==4) c=mix(uRenk,uRenk2,damga(poz,92.,0.,.74));                                              // yıldız
  else if(uDesen==5) c=mix(uRenk,uRenk2,damga(poz,88.,1.,.72));                                              // kalp
  else if(uDesen==6) c=mix(uRenk,uRenk2,damga(poz,104.,2.,.84));                                             // çiçek
  else if(uDesen==7){ float s=fract(dot(poz,vec2(.7071))/46.); c=mix(uRenk,uRenk2,smoothstep(.48,.51,s)*(1.-smoothstep(.97,1.,s))); } // çizgili
  else if(uDesen==8){ vec2 s=fract(poz/84.); float x=step(.5,s.x),y=step(.5,s.y); c=mix(uRenk,uRenk2,(x+y)*.36+.0); }                       // ekose
  else if(uDesen==9){ float t=(poz.x*.45+poz.y)/uBoy.y*1.9+uTohum*.0; vec3 h=clamp(abs(fract(t+vec3(0.,.6667,.3333))*6.-3.)-1.,0.,1.); c=vec3(.34,.32,.33)+h*vec3(.64,.6,.62); }   // gökkuşağı
  else if(uDesen==10) c=uRenk*(.94+dane*.1);                                                                // simli
  else if(uDesen==11) c=mix(uRenk,uRenk2,smoothstep(-.42,.42,(poz.y-uMerkez.y)/max(uTohum,1.)));              // renk geçişi (uTohum: alanın boyu)
  else if(uDesen==12){ c=texture(uKaynak,poz/uBoy).rgb; c=exp(-emme(c)*(.88+bulut(poz*.006)*.22+(dane-.5)*.2)); }  // resmin kendi rengi
  c*=1.-islak*.1; o=vec4(c*a,a);
}`],

  /* ---- izi kâğıda işler ---- */
  isle: [DORTGEN, `${ORTAK}${KATMAN}
in vec2 poz; out vec4 o; uniform sampler2D uAlt,uVurus,uKagit; uniform vec2 uBoy; uniform int uSu;
void main(){ vec2 uv=poz/uBoy; vec4 a=texture(uAlt,uv); if(uSu==1){ o=vec4(suyla(a.rgb,uv,texture(uKagit,poz/512.).r),a.a); } else o=ustune(a,texture(uVurus,uv)); }`],

  /* ---- ıslak boyanın kâğıtta yürümesi (yarı çözünürlükte) ---- */
  aksin: [DORTGEN, `${ORTAK}${ALAN}
in vec2 poz; out vec4 o; uniform sampler2D uSuDoku,uKagit; uniform float uKuru; uniform int uDuvar;
void main(){
  ivec2 p=ivec2(poz), b=textureSize(uSuDoku,0)-1; vec4 w=texelFetch(uSuDoku,p,0); vec2 kp=(poz/vec2(b+1))*uBoy; int ben=uDuvar==1?alanNo(kp):0; float dane=texture(uKagit,kp/512.).r; vec3 r=w.rgb; float su=w.a;
  for(int i=0;i<4;i++){ ivec2 d=i==0?ivec2(1,0):i==1?ivec2(-1,0):i==2?ivec2(0,1):ivec2(0,-1); ivec2 n=clamp(p+d,ivec2(0),b); vec4 k=texelFetch(uSuDoku,n,0);
    if(uDuvar==1 && alanNo((vec2(n)+.5)/vec2(b+1)*uBoy)!=ben) continue;
    float gec=min(w.a,k.a)*.2; r+=(k.rgb-w.rgb)*gec; float it=max(0.,k.a-w.a-.34-dane*.42); su+=it*.22; r+=k.rgb*it*.075; }
  o=vec4(r,max(0.,su-uKuru)); if(o.a<.01) o.rgb=w.rgb;
}`],

  /* ---- ekrana çizim: kâğıt, boya, ışık, sim, siyah çizgiler ---- */
  ekran: [`${ORTAK} in vec2 k; uniform vec2 uEkran; uniform float uTers; out vec2 poz; void main(){ poz=vec2(k.x*.5+.5,.5-k.y*.5*uTers)*uEkran; gl_Position=vec4(k,0,1); }`,
  `${ORTAK}${KATMAN}
in vec2 poz; out vec4 o; uniform sampler2D uAlt,uVurus,uKagit,uCizgi; uniform vec2 uBoy,uKonum,uIsik; uniform float uOlcek,uGolge,uKoyu; uniform int uVar,uSuVar,uSade,uCizgisiz; uniform vec3 uKagitRenk;
vec4 boya(vec2 d){ vec2 uv=d/uBoy; vec4 a=texture(uAlt,uv); if(uVar==1) a=ustune(a,texture(uVurus,uv)); return a; }
void main(){
  vec2 d=(poz-uKonum)/uOlcek; vec2 m=max(-d,d-uBoy)*uOlcek; float dis=max(m.x,m.y);
  if(dis>.5){ vec2 q=d-vec2(0,9)/uOlcek,g=max(max(-q,q-uBoy)*uOlcek,0.),k=max(max(-d,d-uBoy)*uOlcek,0.); float s=uGolge*(exp(-dot(g,g)/240.)*.17+exp(-dot(k,k)/9.)*.12); o=vec4(vec3(.04,.09,.18)*s,s); return; }
  float dane=texture(uKagit,d/512.).r; vec4 r;
  if(uOlcek<.72 && uSade==0){ float e=.25/uOlcek; r=(boya(d+vec2(e,e*.4))+boya(d+vec2(-e*.4,e))+boya(d+vec2(-e,-e*.4))+boya(d+vec2(e*.4,-e)))*.25; } else r=boya(d); if(uSuVar==1) r.rgb=suyla(r.rgb,d/uBoy,dane);
  vec3 c=r.rgb*uKagitRenk;
  if(uSade==0){ float h=texture(uKagit,(d+vec2(1.6,1.6))/512.).r; c*=1.+(dane-h)*.1*smoothstep(.3,1.1,uOlcek)+(dane-.5)*.014; }
  if(r.a>.02){ // sim: taneler ışığın açısına göre tek tek parlar
    vec2 q=d/3.8,h=floor(q),kim=h; float en=9.; for(int j=-1;j<2;j++) for(int i=-1;i<2;i++){ vec2 n=h+vec2(i,j); float u=distance(q,n+.5+(vec2(ras(n),ras(n+31.))-.5)*.8); if(u<en){ en=u; kim=n; } }
    float t=ras(kim),y=ras(kim+19.7); vec2 v=vec2(cos(t*6.283),sin(t*6.283))*y; float p=pow(max(0.,1.-distance(v,fract(uIsik+t*.6)*2.-1.)),9.); c=mix(c,c*(.8+y*.42),r.a); c+=r.a*(p*1.5+step(.96,t)*.5)*(1.-smoothstep(.35,.75,en))*vec3(1.,.98,.9); }
  if(uCizgisiz==0){ float k=min(1.,(1.-texture(uCizgi,d/uBoy).r)*1.12); c=mix(c,mix(vec3(.075,.085,.12),c,uKoyu),k); }
  float a=1.-smoothstep(-.5,.5,dis); o=vec4(clamp(c,0.,1.)*a,a);
}`],
};

export function program(gl, [v, f], ad) {
  const p = gl.createProgram(), parca = [[gl.VERTEX_SHADER, v], [gl.FRAGMENT_SHADER, f]].map(([t, s]) => { const g = gl.createShader(t); gl.shaderSource(g, s); gl.compileShader(g); gl.attachShader(p, g); return g; });
  ['k', 'd0', 'd1', 'd2'].forEach((a, i) => gl.bindAttribLocation(p, i, a)); gl.linkProgram(p);
  return { p, bitir() {
    if (!gl.getProgramParameter(p, gl.LINK_STATUS)) throw new Error(`${ad}: ${parca.map((g) => gl.getShaderInfoLog(g)).join('')}${gl.getProgramInfoLog(p)}`);
    const u = {}; for (let i = gl.getProgramParameter(p, gl.ACTIVE_UNIFORMS) - 1; i >= 0; i--) { const n = gl.getActiveUniform(p, i).name; u[n] = gl.getUniformLocation(p, n); } this.u = u; parca.forEach((g) => gl.deleteShader(g)); return this;
  } };
}

/** Kâğıdın dokusu: ince lifli, kenarları birbirine uyan 512 noktalık kare (0-1 arası yükseklik) */
export function kagitDokusu(n = 512) {
  let s = 7; const r = () => (s = (s * 16807) % 2147483647) / 2147483647, kat = (h) => { const g = Float32Array.from({ length: h * h }, r); return (x, y) => { const a = x / n * h, b = y / n * h, i = a | 0, j = b | 0, u = a - i, v = b - j, U = u * u * (3 - 2 * u), V = v * v * (3 - 2 * v), i1 = (i + 1) % h, j1 = (j + 1) % h; return (g[j * h + i] * (1 - U) + g[j * h + i1] * U) * (1 - V) + (g[j1 * h + i] * (1 - U) + g[j1 * h + i1] * U) * V; }; };
  const k = [[kat(64), .2], [kat(128), .36], [kat(256), .44]], o = new Float32Array(n * n); let az = 9, cok = -9;
  for (let y = 0, i = 0; y < n; y++) for (let x = 0; x < n; x++, i++) { let t = 0; for (const [f, a] of k) t += f(x, y) * a; o[i] = t; if (t < az) az = t; if (t > cok) cok = t; }
  return Uint8Array.from(o, (t) => { const v = (t - az) / (cok - az); return Math.max(0, Math.min(255, (v - .5) * 1.5 * 255 + 128)); });
}

/** Damga biçimleri: yan yana sekiz kare. Kırmızı kanal ışık, saydamlık biçimdir */
export function damgaDokusu(b = 128) {
  const c = document.createElement('canvas'); c.width = b * 8; c.height = b; const x = c.getContext('2d'); x.lineJoin = 'round';
  const yer = (i, f) => { x.save(); x.translate(i * b + b / 2, b / 2); x.scale(b / 100, b / 100); x.fillStyle = '#fff'; f(); x.restore(); };
  const yildiz = (n, R, r, d = -Math.PI / 2) => { x.beginPath(); for (let i = 0; i < n * 2; i++) { const a = d + i * Math.PI / n, q = i % 2 ? r : R; x.lineTo(Math.cos(a) * q, Math.sin(a) * q); } x.closePath(); }, daire = (X, Y, R) => { x.beginPath(); x.arc(X, Y, R, 0, 7); x.fill(); };
  yer(0, () => { yildiz(5, 40, 19); x.fill(); x.lineWidth = 9; x.strokeStyle = '#fff'; x.stroke(); });
  yer(1, () => { x.beginPath(); x.moveTo(0, 41); x.bezierCurveTo(-62, 2, -44, -42, -20, -38); x.bezierCurveTo(-8, -37, -2, -28, 0, -20); x.bezierCurveTo(2, -28, 8, -37, 20, -38); x.bezierCurveTo(44, -42, 62, 2, 0, 41); x.fill(); });
  yer(2, () => { for (let i = 0; i < 6; i++) { const a = i * Math.PI / 3; x.beginPath(); x.ellipse(Math.cos(a) * 25, Math.sin(a) * 25, 21, 14, a, 0, 7); x.fill(); } x.fillStyle = '#000'; daire(0, 0, 12); });
  yer(3, () => { for (const [a, b_, r, e, t] of [[-21, -17, 25, 19, .7], [21, -17, 25, 19, -.7], [-16, 19, 18, 15, -.6], [16, 19, 18, 15, .6]]) { x.beginPath(); x.ellipse(a, b_, r, e, t, 0, 7); x.fill(); } x.fillStyle = '#000'; x.beginPath(); x.ellipse(0, 2, 4.5, 28, 0, 0, 7); x.fill(); });
  yer(4, () => { x.beginPath(); x.arc(-4, 0, 40, .9, 5.4); x.arc(14, 0, 32, 5.05, 1.23, true); x.closePath(); x.fill(); });
  yer(5, () => { daire(-20, 8, 20); daire(4, -6, 26); daire(26, 10, 17); x.fillRect(-22, 8, 48, 20); });
  yer(6, () => { yildiz(4, 44, 11); x.fill(); });
  yer(7, () => daire(0, 0, 42));
  return c;
}
