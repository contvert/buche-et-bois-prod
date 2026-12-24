// Configuration transmise par PHP (inc/assets.php → <script type="application/json" id="bb-config">).
let cache = null;

export function config() {
  if (cache) return cache;
  const el = document.getElementById('bb-config');
  try { cache = el ? JSON.parse(el.textContent) : {}; } catch { cache = {}; }
  cache.urls = cache.urls || {};
  return cache;
}

export const reduireAnimations = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// Montant en euros à la française (« 285 € », « 7,50 € »), comme bb_eur() côté PHP.
export function eur(n) {
  const entier = Math.round(n * 100) % 100 === 0;
  return n.toLocaleString('fr-FR', { minimumFractionDigits: entier ? 0 : 2, maximumFractionDigits: 2 }) + ' €';
}

// Échappement HTML pour les gabarits construits en JS.
export function esc(s) {
  return String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}

// Normalisation pour la recherche (sans accents, minuscules).
export const norm = t => String(t).toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
