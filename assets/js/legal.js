// Informations légales (ChantierCLegal.dc.html) : onglets ARIA (flèches, Début, Fin),
// ancres #cgv, #mentions, #confidentialite, #cookies au chargement et au changement d'adresse.
// Sans ce module, les quatre documents restent affichés l'un sous l'autre (liens d'ancre).
import { reduireAnimations } from './lib/config.js';

const racine = document.querySelector('[data-bb-legal]');
const liste = racine?.querySelector('[data-bb-onglets]');
const onglets = liste ? [...liste.querySelectorAll('[data-bb-onglet]')] : [];
const panneaux = onglets.map(o => document.getElementById(o.dataset.bbOnglet));

if (onglets.length && panneaux.every(Boolean)) {
  const cles = onglets.map(o => o.dataset.bbOnglet);
  let actif = null;

  // Mise en place du modèle « onglets » (le balisage serveur est un simple menu d'ancres).
  liste.setAttribute('role', 'tablist');
  onglets.forEach((o, i) => {
    o.setAttribute('role', 'tab');
    o.setAttribute('aria-controls', panneaux[i].id);
    panneaux[i].setAttribute('role', 'tabpanel');
    panneaux[i].setAttribute('aria-labelledby', o.id);
    panneaux[i].tabIndex = 0;
  });
  racine.classList.add('lg--onglets');

  function activer(cle, { focus = false, animer = true } = {}) {
    const i = cles.indexOf(cle);
    if (i < 0) return;
    const change = actif !== cle;
    actif = cle;
    onglets.forEach((o, j) => {
      const sel = j === i;
      o.setAttribute('aria-selected', String(sel));
      o.tabIndex = sel ? 0 : -1;
      panneaux[j].hidden = !sel;
    });
    if (change && animer && !reduireAnimations()) {
      // Relance l'apparition (inA / inB de la maquette).
      const p = panneaux[i];
      p.classList.remove('lg-doc--entree');
      void p.offsetWidth;
      p.classList.add('lg-doc--entree');
    }
    if (focus) onglets[i].focus();
  }

  // Garde l'onglet dans l'adresse (partage, retour), sans défilement ni événement hashchange.
  function memoriser(cle) {
    try { history.replaceState(history.state, '', '#' + cle); } catch { /* adresse inchangée */ }
  }

  function choisir(i) {
    const cle = cles[(i + cles.length) % cles.length];
    activer(cle, { focus: true });
    memoriser(cle);
  }

  liste.addEventListener('click', e => {
    const o = e.target.closest('[data-bb-onglet]');
    if (!o) return;
    e.preventDefault();
    choisir(onglets.indexOf(o));
  });

  liste.addEventListener('keydown', e => {
    const i = onglets.indexOf(document.activeElement);
    if (i < 0) return;
    const cibles = { ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: cles.length - 1 };
    if (e.key in cibles) {
      e.preventDefault();
      choisir(cibles[e.key]);
    } else if (e.key === ' ') {
      // Un lien ne réagit pas à Espace : comportement d'onglet attendu.
      e.preventDefault();
      choisir(i);
    }
  });

  // Lecture de l'ancre : un document (#cookies) ou un article (#cgv-paiement, lien du sommaire).
  function lireAncre({ chargement = false } = {}) {
    let h = '';
    try { h = decodeURIComponent(location.hash.slice(1)); } catch { h = ''; }
    if (!h) return false;
    const comportement = chargement || reduireAnimations() ? 'instant' : 'smooth';
    if (cles.includes(h)) {
      activer(h, { animer: !chargement });
      liste.scrollIntoView({ block: 'start', behavior: comportement });
      return true;
    }
    const cible = document.getElementById(h);
    const panneau = cible?.closest('[data-bb-panneau]');
    if (!panneau) return false;
    const dejaVisible = actif === panneau.dataset.bbPanneau;
    activer(panneau.dataset.bbPanneau, { animer: false });
    if (!dejaVisible || chargement) cible.scrollIntoView({ block: 'start', behavior: comportement });
    return true;
  }

  if (!lireAncre({ chargement: true })) activer(cles[0], { animer: false });
  window.addEventListener('hashchange', () => lireAncre());
}
