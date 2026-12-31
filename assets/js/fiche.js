// Fiche produit : galerie, options sur 1 ou 2 niveaux, prix barrés + nouveaux prix, prix unitaire,
// quantité, vérification d'éligibilité code postal (tarif unique 20 € / 3 à 5 jours max), tableau des prix,
// ventes croisées, barre d'achat fixe.
import { eur, reduireAnimations } from './lib/config.js';
import { initialiserAccordeons } from './lib/accordeon.js';
import { ajouterDepuisBouton } from './lib/ajout.js';
import { motifRefus } from './lib/livraison.js';

const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
const racine = $('[data-bb-fiche]');

if (racine) {
  const F = JSON.parse($('[data-bb-fiche-donnees]', racine).textContent);
  initialiserAccordeons(racine);

  const etat = {
    ai: Math.min(F.def[0] ?? 0, F.a1.length - 1),
    oi: 0,
    qte: 1,
  };
  etat.oi = Math.min(F.def[1] ?? 0, F.a1[etat.ai].opts.length - 1);

  // Lien direct vers un format : ?v=<identifiant de variation>.
  const vDemande = Number(new URLSearchParams(location.search).get('v'));
  if (vDemande) F.a1.forEach((a, ai) => a.opts.forEach((o, oi) => { if (o.id === vDemande) { etat.ai = ai; etat.oi = oi; } }));

  const axe = () => F.a1[etat.ai];
  const opt = () => axe().opts[etat.oi];
  const fmtL = () => (axe().label ? axe().label + ' · ' : '') + opt().label;
  const rejouer = (el, c) => { if (reduireAnimations()) return; el.classList.remove(c); void el.offsetWidth; el.classList.add(c); };

  /* ---------- Options ---------- */
  function dessinerOptions() {
    const zone = $('[data-bb-axe2]', racine);
    zone.textContent = '';
    axe().opts.forEach((o, i) => {
      const b = document.createElement('button');
      b.type = 'button';
      b.className = 'fp-opt';
      b.setAttribute('role', 'radio');
      b.dataset.i = i;
      const aBarre = o.regular_price != null && o.price != null && Number(o.regular_price) > Number(o.price);
      b.innerHTML = '<span class="fp-opt__l"><strong></strong><span class="fp-opt__prix"></span></span><span class="fp-opt__n"></span>';
      b.querySelector('strong').textContent = o.label;
      const prixWrap = b.querySelector('.fp-opt__prix');
      if (aBarre) {
        const del = document.createElement('del');
        del.className = 'fp-opt__barre';
        del.textContent = eur(o.regular_price);
        prixWrap.appendChild(del);
        prixWrap.appendChild(document.createTextNode(' '));
      }
      const pStrong = document.createElement('strong');
      pStrong.className = 'fp-opt__p';
      pStrong.textContent = o.price != null ? eur(o.price) : '[PRIX]';
      prixWrap.appendChild(pStrong);
      b.querySelector('.fp-opt__n').textContent = o.note;
      zone.appendChild(b);
    });
  }

  function rendre({ animerPrix = false } = {}) {
    const o = opt();
    const achat = o.price != null && o.stock !== false;
    const aBarre = o.regular_price != null && o.price != null && Number(o.regular_price) > Number(o.price);
    const qte = F.noQty ? 1 : etat.qte;
    const mots = o.pal ? ['palette', 'palettes'] : F.qw;
    const mot = qte > 1 ? mots[1] : mots[0];

    $$('[data-bb-axe1] [role="radio"]', racine).forEach((b, i) => { b.setAttribute('aria-checked', String(i === etat.ai)); b.tabIndex = i === etat.ai ? 0 : -1; });
    $$('[data-bb-axe2] [role="radio"]', racine).forEach((b, i) => { b.setAttribute('aria-checked', String(i === etat.oi)); b.tabIndex = i === etat.oi ? 0 : -1; });

    const prixBarre = $('[data-bb-prix-barre]', racine);
    if (prixBarre) {
      prixBarre.textContent = aBarre ? eur(o.regular_price) : '';
      prixBarre.hidden = !aBarre;
    }

    const prix = $('[data-bb-prix]', racine);
    prix.textContent = o.price != null ? eur(o.price) : 'Sur devis';
    if (animerPrix) rejouer(prix, 'est-change');
    $('[data-bb-unite]', racine).textContent = o.price != null ? o.unit : 'prix sur demande';
    const per = $('[data-bb-per]', racine);
    per.textContent = o.per;
    per.hidden = !o.per;
    const stockEl = $('[data-bb-stock]', racine);
    if (stockEl) {
      stockEl.textContent = o.stock === false ? 'ÉPUISÉ' : 'EN STOCK';
      stockEl.classList.toggle('bb-givre', o.stock === false);
    }
    const dernieresEl = $('[data-bb-dernieres]', racine);
    if (dernieresEl) dernieresEl.hidden = !o.stock_bas;

    $('[data-bb-acheter]', racine).hidden = !achat;
    $('[data-bb-devis]', racine).hidden = achat;
    const qteEl = $('[data-bb-qte]', racine);
    if (qteEl) qteEl.textContent = qte + ' ' + mot;
    const ligne = achat ? eur(o.price * qte) : 'Sur devis';
    $$('[data-bb-ligne]', racine).forEach(el => { el.textContent = ligne; });

    // Barre fixe
    const barreBarre = $('[data-bb-barre-barre]', racine);
    if (barreBarre) {
      barreBarre.textContent = (achat && aBarre) ? eur(o.regular_price * qte) : '';
      barreBarre.hidden = !(achat && aBarre);
    }
    $('[data-bb-barre-prix]', racine).textContent = ligne;
    $('[data-bb-barre-sel]', racine).textContent = fmtL() + (achat && !F.noQty ? ' · ' + qte + ' ' + mot : '');
    $('[data-bb-barre-ajout]', racine).hidden = !achat;
    $('[data-bb-barre-devis]', racine).hidden = achat;

    // Schéma et vue livraison
    const dim = $('[data-bb-dim]', racine);
    if (dim) {
      dim.textContent = axe().label ? 'BÛCHES ' + axe().label.toUpperCase() : o.label.toUpperCase();
      $('[data-bb-vol]', racine).textContent = o.label.replace(/^Palette |^Ballot /, '').toUpperCase();
      $('[data-bb-schema]', racine).setAttribute('aria-label', 'Schéma : ' + fmtL());
    }
    const lv = $('[data-bb-livvue-t]', racine);
    if (lv && !F.vrac) lv.textContent = o.pal ? 'Prise de RDV téléphonique. Palette devant chez vous.' : 'Prise de RDV téléphonique. Colis devant chez vous.';

    // Tableau de tous les prix : ligne de l'option choisie
    const sel = F.gridSel[etat.ai + ':' + etat.oi];
    $$('[data-bb-ligne-prix]', racine).forEach(tr => {
      const actif = Number(tr.dataset.bbLignePrix) === sel;
      tr.classList.toggle('est-choisi', actif);
      if (actif) tr.setAttribute('aria-current', 'true'); else tr.removeAttribute('aria-current');
    });

    estimer();
  }

  /* ---------- Vérification code postal (tarif unique 20 €, 3 à 5 jours max) ---------- */
  const champCp = $('[data-bb-cp]', racine);
  function estimer() {
    if (!champCp) return;
    const cp = champCp.value;
    const motif = cp.length >= 2 ? motifRefus(cp) : '';
    const refuse = motif === 'corse' || motif === 'outre-mer';
    const refusEl = $('[data-bb-refus]', racine);
    if (refusEl) refusEl.hidden = !refuse;
    const boite = $('[data-bb-zone]', racine);
    if (boite) {
      boite.hidden = refuse;
      if (!refuse) {
        $('[data-bb-zone-nom]', racine).textContent = 'France métropolitaine (hors Corse) & Belgique · 3 à 5 jours max';
        $('[data-bb-envoi]', racine).textContent = 'Livraison unique 20 €';
      }
    }
  }
  champCp?.addEventListener('input', () => {
    champCp.value = champCp.value.toUpperCase().replace(/[^0-9AB]/g, '').slice(0, 5);
    try {
      if (/^\d{5}$/.test(champCp.value)) {
        localStorage.setItem('bb_cp', champCp.value);
        document.dispatchEvent(new CustomEvent('bb:cp', { detail: { cp: champCp.value } }));
      }
    } catch { /* rien */ }
    estimer();
  });
  try { const memo = localStorage.getItem('bb_cp'); if (champCp && memo) champCp.value = memo; } catch { /* rien */ }

  /* ---------- Groupes de boutons radio (clic + flèches) ---------- */
  function groupeRadio(conteneur, choisir) {
    if (!conteneur) return;
    conteneur.addEventListener('click', e => { const b = e.target.closest('[role="radio"]'); if (b) choisir(Number(b.dataset.i)); });
    conteneur.addEventListener('keydown', e => {
      const d = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[e.key];
      if (!d) return;
      e.preventDefault();
      const boutons = $$('[role="radio"]', conteneur);
      const i = boutons.indexOf(document.activeElement);
      const n = (i + d + boutons.length) % boutons.length;
      choisir(n);
      $$('[role="radio"]', conteneur)[n].focus();
    });
  }
  groupeRadio($('[data-bb-axe1]', racine), i => {
    etat.ai = i;
    etat.oi = Math.min(etat.oi, axe().opts.length - 1);
    dessinerOptions();
    rendre({ animerPrix: true });
  });
  groupeRadio($('[data-bb-axe2]', racine), i => { etat.oi = i; rendre({ animerPrix: true }); });

  /* ---------- Quantité et ajout au panier ---------- */
  $('[data-bb-moins]', racine)?.addEventListener('click', () => { etat.qte = Math.max(1, etat.qte - 1); rendre(); });
  $('[data-bb-plus]', racine)?.addEventListener('click', () => { etat.qte = Math.min(20, etat.qte + 1); rendre(); });
  $$('[data-bb-ajouter]', racine).forEach(b => b.addEventListener('click', () => {
    const o = opt();
    if (o.price != null) ajouterDepuisBouton(b, o.id, F.noQty ? 1 : etat.qte, F.nom);
  }));
  $$('[data-bb-xs]', racine).forEach(b => b.addEventListener('click', () => ajouterDepuisBouton(b, b.dataset.bbXs, 1, b.dataset.nom)));

  /* ---------- Galerie : onglets des vues ---------- */
  const onglets = $$('[data-bb-onglet-vue]', racine);
  function montrerVue(i, focus) {
    onglets.forEach((o, k) => { o.setAttribute('aria-selected', String(k === i)); o.tabIndex = k === i ? 0 : -1; });
    const id = onglets[i].dataset.bbOngletVue;
    $$('[data-bb-vue]', racine).forEach(v => { v.hidden = v.dataset.bbVue !== id; });
    $('[data-bb-vue-label]', racine).textContent = onglets[i].querySelector('.fp-vignette__l').textContent;
    if (focus) onglets[i].focus();
  }
  onglets.forEach((o, i) => {
    o.addEventListener('click', () => montrerVue(i));
    o.addEventListener('keydown', e => {
      const c = { ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: onglets.length - 1 }[e.key];
      if (c === undefined) return;
      e.preventDefault();
      montrerVue((c + onglets.length) % onglets.length, true);
    });
  });

  // « La gamme » défile horizontalement sur mobile : le produit en cours est amené en vue.
  const gamme = $('.fp-gamme', racine);
  const courant = $('[aria-current="page"]', gamme);
  if (gamme && courant && gamme.scrollWidth > gamme.clientWidth) {
    gamme.scrollLeft = courant.offsetLeft - (gamme.clientWidth - courant.offsetWidth) / 2;
  }

  if (vDemande) dessinerOptions();
  rendre();
}
