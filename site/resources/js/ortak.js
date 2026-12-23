// Her sayfanın kullandığı küçük yardımcılar
export const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
const KEY = 'hareket', reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
export const motionOn = () => { let v = null; try { v = localStorage.getItem(KEY); } catch { /* özel pencere */ } return v === null ? !reduced : v === '1'; };
export const setMotion = (on) => { try { localStorage.setItem(KEY, on ? '1' : '0'); } catch { /* özel pencere */ } document.documentElement.classList.toggle('hareketsiz', !on); dispatchEvent(new CustomEvent('hareket', { detail: on })); };
export const json = (id) => JSON.parse($(`#${id}`)?.textContent || '{}');
// Aramada büyük küçük harf ve Türkçe harf farkı gözetilmez
export const duz = (s) => s.toLocaleLowerCase('tr').normalize('NFD').replace(/\p{M}/gu, '').replaceAll('ı', 'i');
