import { reduireAnimations } from '../lib/config.js';
import { $, $$ } from './dom.js';

const LIBELLES = ['Panier', 'Coordonnées', 'Livraison', 'Paiement', 'Confirmation'];
const SUIVANT = { 1: 'Continuer vers la livraison →', 2: 'Continuer vers le paiement →' };
const CLE_ETAPE = 'bb_commande_etape';

export function lireEtapeSauvee() {
  try {
    const n = Number(sessionStorage.getItem(CLE_ETAPE));
    return n >= 1 && n <= 3 ? n : 1;
  } catch {
    return 1;
  }
}

function sauverEtape(n) {
  try {
    sessionStorage.setItem(CLE_ETAPE, String(n));
  } catch {}
}

/** Oublie l'étape mémorisée (fin de commande) pour qu'une nouvelle commande reparte de l'étape 1. */
export function effacerEtapeSauvee() {
  try {
    sessionStorage.removeItem(CLE_ETAPE);
  } catch {}
}

/**
 * Gère la navigation entre les étapes du tunnel de commande.
 */
export function creerNavigation({ form, panneaux, nav, btnSuivant, btnRetour, onAvantSuivant }) {
  let etape = 1;
  let atteinte = 1;

  function aller(n, { focus = true, animer = true } = {}) {
    etape = n;
    atteinte = Math.max(atteinte, n);
    sauverEtape(n);

    panneaux.forEach(p => {
      const actif = Number(p.dataset.bbPanneau) === n;
      p.hidden = !actif;
      p.classList.remove('est-entree');
      if (actif && animer && !reduireAnimations()) {
        void p.offsetWidth;
        p.classList.add('est-entree');
      }
    });

    btnSuivant.hidden = n === 3;
    btnSuivant.textContent = SUIVANT[n] || '';
    btnRetour.textContent = '← Retour';

    $$('[data-bb-etape-nav]', nav).forEach(b => {
      const i = Number(b.dataset.bbEtapeNav);
      const fait = i < n;
      b.classList.toggle('est-faite', fait);
      if (i === n) b.setAttribute('aria-current', 'step');
      else b.removeAttribute('aria-current');
      if (b.tagName === 'BUTTON') b.disabled = !(i >= 1 && i <= atteinte && i !== n);
      const num = $('.tu-etape__n', b);
      if (num) num.textContent = fait ? '✓' : String(i + 1);
      const sr = $('.bb-sr', b);
      if (sr) sr.textContent = `Étape ${i + 1} : ${LIBELLES[i]}${fait ? ' (terminée)' : ''}`;
    });

    $('[data-bb-prog]').style.width = n * 25 + '%';
    $('[data-bb-etape-texte]').textContent = `Étape ${n + 1} / 5 — ${LIBELLES[n]}`;

    if (focus) {
      window.scrollTo({ top: 0, behavior: reduireAnimations() ? 'auto' : 'smooth' });
      $('.tu-h1', panneaux[n - 1])?.focus({ preventScroll: true });
    }
    if (n === 3) {
      requestAnimationFrame(() => window.dispatchEvent(new Event('resize')));
    }
  }

  btnSuivant.addEventListener('click', () => {
    if (onAvantSuivant && !onAvantSuivant(etape)) return;
    aller(etape + 1);
  });

  btnRetour.addEventListener('click', () => {
    if (etape === 1) {
      location.href = $('a[data-bb-etape-nav="0"]', nav)?.href || '/panier/';
      return;
    }
    aller(etape - 1);
  });

  $$('button[data-bb-etape-nav]', nav).forEach(b => {
    b.addEventListener('click', () => {
      const i = Number(b.dataset.bbEtapeNav);
      if (i >= 1 && i <= atteinte) aller(i);
    });
  });

  form.addEventListener('keydown', e => {
    if (e.key === 'Enter' && etape < 3 && e.target.matches('input:not([type="checkbox"]):not([type="radio"])')) {
      e.preventDefault();
      btnSuivant.click();
    }
  });

  return { aller, getEtape: () => etape };
}
