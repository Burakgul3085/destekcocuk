/** Çok hızlı ekranlarda (120, 144 Hz) sahne her tazelemede değil, saniyede en çok 60-80 kez çizilir: göz farkı görmez, yük yarıya iner */
export const erken = (now, son) => son > 0 && now - son < 9;
