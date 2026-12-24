// Palette 3D (Palette3D.dc.html) : rotation automatique, glisser pour pivoter, boutons ±60°,
// échelle calculée sur la largeur du cadre (ResizeObserver).
// Économie : l'animation s'arrête hors écran ou dans une diapositive masquée ; aucune rotation
// automatique si l'utilisateur réduit les animations.
import { reduireAnimations } from './config.js';

const LIBELLES = { bois: 'Palette de bûches de bois sec en 3D', compresse: 'Palette de bûches compressées en 3D', granule: 'Palette de sacs de granulés en 3D' };

export function palette3d(racine, { auto = true } = {}) {
  const obj = racine.querySelector('.p3__obj');
  const pop = racine.querySelector('.p3__pop');
  const taille = parseFloat(racine.dataset.taille || '1') || 1;
  const reduit = reduireAnimations();
  let ry = -32, glisse = false, lx = 0, cible = null, visible = true, raf = 0;

  const ajuster = () => {
    const fit = Math.max(0.5, Math.min(1, (racine.clientWidth || 640) / 440));
    racine.style.setProperty('--p3-echelle', (taille * fit).toFixed(3));
    racine.style.height = Math.round(540 * Math.max(0.62, fit)) + 'px';
  };
  if ('ResizeObserver' in window) new ResizeObserver(ajuster).observe(racine);
  ajuster();

  const rendre = () => { obj.style.transform = `rotateX(-17deg) rotateY(${ry.toFixed(2)}deg)`; };
  const tick = () => {
    raf = 0;
    if (!visible) return;
    if (cible !== null) { const d = cible - ry; if (Math.abs(d) < 0.3) { ry = cible; cible = null; } else ry += d * 0.12; }
    else if (!glisse && auto && !reduit) ry += 0.16;
    rendre();
    if (cible !== null || glisse || (auto && !reduit)) raf = requestAnimationFrame(tick);
  };
  const relancer = () => { if (!raf && visible) raf = requestAnimationFrame(tick); };

  if ('IntersectionObserver' in window) {
    new IntersectionObserver(([e]) => { visible = e.isIntersecting && !racine.closest('[inert]'); if (visible) relancer(); }).observe(racine);
  }
  racine.addEventListener('pointerdown', e => {
    if (e.target.closest('button')) return;
    glisse = true; lx = e.clientX; cible = null;
    racine.classList.add('est-glisse');
    racine.setPointerCapture?.(e.pointerId);
    relancer();
  });
  racine.addEventListener('pointermove', e => { if (!glisse) return; ry += (e.clientX - lx) * 0.6; lx = e.clientX; });
  ['pointerup', 'pointercancel', 'pointerleave'].forEach(t => racine.addEventListener(t, () => { glisse = false; racine.classList.remove('est-glisse'); }));
  racine.querySelectorAll('[data-rot]').forEach(b => b.addEventListener('click', () => { cible = ry + Number(b.dataset.rot); relancer(); }));
  rendre();
  relancer();

  return {
    reveiller() { visible = !racine.closest('[inert]'); relancer(); },
    setProduit(p) {
      racine.dataset.produit = p;
      obj.setAttribute('aria-label', LIBELLES[p] || LIBELLES.bois);
      pop.style.animation = 'none'; void pop.offsetWidth; pop.style.animation = '';
    }
  };
}

export function initialiserPalettes(racine = document) {
  return Array.from(racine.querySelectorAll('[data-bb-p3]')).map(el => (el.bbP3 = palette3d(el)));
}
