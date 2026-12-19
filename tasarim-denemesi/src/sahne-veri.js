// Ana sayfa sahnesi. Gerçek sitede bu liste panelden gelecek: görsel, konum, boy,
// sallanma, bağlantı ve renkler ayrı ayrı değiştirilebilir.
// g: görsel adı · x,z: sayfadaki yer · w: genişlik · y: yerden yükseklik · stem: çubuk
export const spreads = [
  {
    ad: 'Gölet', baski: 'golet', dark: false,
    renk: { ust: '#7CCBE0', orta: '#C6EBE6', alt: '#FFF2C9', sis: '#DDF0D6', yer: '#A5D063', halka: ['#97C959', '#79B952', '#58A452', '#3C8F50', '#2B7B4C', '#1D6645'], tepe: ['#62AC5B', '#8AC37A', '#B0D8A6', '#D0E9CB'], isik: '#FFF0CF', guc: 2.75, gok: '#F2FAFF', golge: '#C9DFB0', dolgu: 1.75, parlama: '#FFF6CF', toz: '#FFFDE8' },
    duck: { x: 0.02, z: 0.66, y: 0.02, s: 0.56, turn: 0.62, float: true }, dal: 'dal1',
    layers: [
      { g: 'gunes', x: 1.28, z: -2.0, w: 1.25, y: 1.62, stem: true, spin: 0.05 }, { g: 'bulut2', x: -1.2, z: -1.92, w: 1.4, y: 2.15, stem: true, drift: 0.16 }, { g: 'bulut1', x: 2.8, z: -1.95, w: 1.0, y: 2.05, stem: true, drift: 0.12 },
      { g: 'tepe1', x: 0, z: -1.8, w: 6.7 }, { g: 'kasaba1', x: -2.1, z: -1.12, w: 2.35 }, { g: 'kasaba2', x: 2.12, z: -1.08, w: 2.35 },
      { g: 'agac1', x: -0.62, z: -1.0, w: 0.92, sway: 0.02 }, { g: 'cam1', x: 0.62, z: -1.15, w: 0.78, sway: 0.015 }, { g: 'agac2', x: 3.02, z: 0.02, w: 0.92, sway: 0.02 }, { g: 'cam2', x: -3.02, z: -0.05, w: 0.8, sway: 0.015 },
      { g: 'kus', x: -0.1, z: -1.45, w: 0.36, y: 1.75, stem: true, drift: 0.25 }, { g: 'saz', x: -1.95, z: 0.82, w: 0.74, sway: 0.03 }, { g: 'saz', x: 2.02, z: 1.02, w: 0.68, sway: 0.03, flip: true },
      { g: 'cicek', x: 2.85, z: 1.5, w: 0.82, sway: 0.03 }, { g: 'cicek', x: -2.9, z: 1.45, w: 0.74, sway: 0.03, flip: true }, { g: 'cali', x: -3.05, z: 0.8, w: 0.62 }, { g: 'cimen', x: -1.75, z: 2.06, w: 2.9 }, { g: 'cimen', x: 1.75, z: 2.06, w: 2.9, flip: true },
    ],
    dunya: [
      { g: 'agac1', x: -6.4, z: -3.4, w: 1.9 }, { g: 'cam1', x: -8.2, z: -4.2, w: 2.1 }, { g: 'agac2', x: 6.5, z: -3.6, w: 1.9 }, { g: 'cam2', x: 8.6, z: -4.6, w: 2.3 }, { g: 'agac2', x: -10.8, z: -5.4, w: 2.5 }, { g: 'agac1', x: 11.2, z: -5.8, w: 2.6 },
      { g: 'kulube', x: 10, z: -7.4, w: 2, y: 1.2 }, { g: 'cali', x: -5.4, z: -2.2, w: 1.5 }, { g: 'cali', x: 5.5, z: -2.0, w: 1.4, flip: true }, { g: 'mantar', x: -5.3, z: 1.2, w: 0.7 }, { g: 'cicek', x: 5.4, z: 1.3, w: 1.1 },
      { g: 'bulut1', x: -8.4, z: -10, w: 3.6, y: 3.9, hava: 0.5 }, { g: 'bulut3', x: 8, z: -12, w: 4.4, y: 4.5, hava: 0.7 }, { g: 'bulut2', x: 14.5, z: -13, w: 4, y: 5.6, hava: 0.4 }, { g: 'balon', x: -13, z: -12, w: 1.8, y: 4.7, hava: 0.6 },
    ],
  },
  {
    ad: 'Orman', baski: 'orman', dark: false,
    renk: { ust: '#F4917E', orta: '#FFC1A1', alt: '#FFE9B8', sis: '#FBD3AE', yer: '#F2BC6B', halka: ['#EDAC57', '#E59445', '#D9793A', '#C95D3A', '#AB4538', '#87323A'], tepe: ['#D06E3C', '#E18E5E', '#EFAF89', '#F9CFB4'], isik: '#FFE2B0', guc: 2.8, gok: '#FFF1E4', golge: '#F0B98A', dolgu: 1.7, parlama: '#FFF0C0', toz: '#FFE3A0' },
    duck: { x: 0.02, z: 1.12, y: 0, s: 0.5, turn: 0.9 }, dal: 'dal2',
    layers: [
      { g: 'balon', x: -1.75, z: -1.95, w: 0.95, y: 1.35, stem: true, drift: 0.18 }, { g: 'pembebulut', x: 0.3, z: -2.0, w: 1.25, y: 2.3, stem: true, drift: 0.14 }, { g: 'tepe2', x: 0, z: -1.85, w: 6.7 },
      { g: 'cam3', x: -3.0, z: -1.25, w: 0.95, sway: 0.015 }, { g: 'cam2', x: 1.5, z: -1.45, w: 1.0, sway: 0.015 }, { g: 'agac3', x: -0.28, z: -1.4, w: 0.8, sway: 0.015 }, { g: 'cam3', x: 3.15, z: -1.5, w: 0.8, sway: 0.015 },
      { g: 'yas1', x: -2.45, z: 0.5, w: 1.45, sway: 0.016, link: '0-3' }, { g: 'yas2', x: -1.02, z: -0.1, w: 1.5, sway: 0.016, link: '3-5' }, { g: 'yas3', x: 0.68, z: -0.5, w: 1.5, sway: 0.014, link: '6-8' }, { g: 'yas4', x: 2.42, z: -0.8, w: 1.6, sway: 0.012, link: '9-12' },
      { g: 'tilki', x: 1.95, z: 1.0, w: 0.82 }, { g: 'ayi', x: -1.45, z: 1.3, w: 0.74 }, { g: 'mantar', x: 2.95, z: 1.35, w: 0.42 }, { g: 'calimercan', x: 3.0, z: 0.2, w: 0.66 }, { g: 'cicek', x: -2.95, z: 1.55, w: 0.66, sway: 0.03 }, { g: 'cimenkizil', x: -1.75, z: 2.06, w: 2.9 }, { g: 'cimenkizil', x: 1.75, z: 2.06, w: 2.9, flip: true },
    ],
    dunya: [
      { g: 'cam3', x: -6.2, z: -3.2, w: 2.1 }, { g: 'agac3', x: -8.4, z: -4.2, w: 2.3 }, { g: 'cam3', x: -10.8, z: -5.4, w: 2.8 }, { g: 'agac3', x: 6.4, z: -3.4, w: 2 }, { g: 'cam2', x: 8.4, z: -4.4, w: 2.4 }, { g: 'cam3', x: 10.9, z: -5.6, w: 2.8 }, { g: 'calimercan', x: 5.5, z: -2.0, w: 1.5 }, { g: 'calimercan', x: -5.5, z: -2.0, w: 1.4, flip: true }, { g: 'mantar', x: 5.5, z: 1.3, w: 0.9 }, { g: 'mantar', x: -5.5, z: 1.2, w: 0.7 },
      { g: 'pembebulut', x: -9.4, z: -11, w: 4, y: 4.1, hava: 0.5 }, { g: 'pembebulut', x: 10, z: -12, w: 4.4, y: 4.7, hava: 0.6 }, { g: 'kus2', x: 4.6, z: -7, w: 0.7, y: 4.6, hava: 1.2 }, { g: 'kus2', x: 5.6, z: -7.4, w: 0.55, y: 5.0, hava: 1.2 },
    ],
  },
  {
    ad: 'Deniz', baski: 'deniz', dark: true,
    renk: { ust: '#0D1540', orta: '#21397A', alt: '#5377BB', sis: '#2F4C8E', yer: '#26599A', halka: ['#23508F', '#1F4684', '#1B3B76', '#173166', '#132755', '#0F1E45'], tepe: ['#182A60', '#22397A', '#2F4C92', '#4463AB'], isik: '#C9D8FF', guc: 1.75, gok: '#A9BEFF', golge: '#26356F', dolgu: 1.75, parlama: '#FFE9A8', toz: '#FFE7A0' },
    duck: { x: 0.08, z: 0.22, y: 0.5, s: 0.56, turn: 0.42, float: true }, dal: 'dal3', gece: true,
    layers: [
      { g: 'ay', x: 0.95, z: -2.0, w: 1.0, y: 1.8, stem: true, stemTop: 0.05, isil: 2.4 }, { g: 'yildiz', x: -0.7, z: -2.0, w: 0.36, y: 2.45, stem: true, sway: 0.08 }, { g: 'yildiz', x: 1.95, z: -2.0, w: 0.3, y: 2.6, stem: true, sway: 0.08 }, { g: 'yildiz', x: -2.75, z: -2.0, w: 0.32, y: 2.4, stem: true, sway: 0.08 }, { g: 'gecebulut', x: -1.75, z: -2.02, w: 1.2, y: 1.85, stem: true, drift: 0.12 },
      { g: 'dalga1', x: 0, z: -1.7, w: 6.7, slide: 0.07 }, { g: 'fener', x: 2.5, z: -1.35, w: 1.05, y: 0.12, fener: true }, { g: 'balina', x: -1.95, z: -1.1, w: 2.35, y: 0.34, bob: 0.06 }, { g: 'dalga1', x: 0, z: -0.72, w: 6.7, slide: -0.1, hs: 0.82, flip: true },
      { g: 'balik', x: -1.35, z: 0.1, w: 0.42, y: 0.62, stem: true, bob: 0.12, flip: true }, { g: 'kayik', x: 0.08, z: 0.62, w: 2.15, y: 0.26, sway: 0.035, bob: 0.03 }, { g: 'balik2', x: 1.75, z: 0.7, w: 0.36, y: 0.6, stem: true, bob: 0.1 }, { g: 'dalga2', x: 0, z: 1.0, w: 6.7, slide: 0.12, hs: 0.62 }, { g: 'dalga3', x: 0, z: 1.9, w: 6.7, slide: -0.1, hs: 0.5, flip: true },
    ],
    dunya: [
      { g: 'gecebulut', x: -9.6, z: -10, w: 4, y: 3.7, hava: 0.5 }, { g: 'gecebulut', x: 10.5, z: -11, w: 4.2, y: 4.2, hava: 0.4 }, { g: 'dalga2', x: -8.4, z: -3.6, w: 6.4, slide: 0.2 }, { g: 'dalga2', x: 8.6, z: -3.8, w: 6.4, slide: -0.2, flip: true }, { g: 'kayik', x: -8.6, z: -5.0, w: 1.7, y: 0.95, bob: 0.07 },
      { g: 'yildiz', x: -5.4, z: -12, w: 0.5, y: 8.2, hava: 0 }, { g: 'yildiz', x: -10.6, z: -12, w: 0.7, y: 7.3, hava: 0 }, { g: 'yildiz', x: 4.8, z: -12, w: 0.55, y: 8.6, hava: 0 }, { g: 'yildiz', x: 11.4, z: -12, w: 0.7, y: 8, hava: 0 }, { g: 'yildiz', x: 13.4, z: -12, w: 0.45, y: 5.8, hava: 0 }, { g: 'yildiz', x: -13, z: -12, w: 0.5, y: 5.4, hava: 0 },
    ],
  },
];
