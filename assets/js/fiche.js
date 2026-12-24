// Fiche produit (ChantierCProduit.dc.html) : galerie (3D, gros plan, schéma, livraison), options sur
// 1 ou 2 niveaux, prix unitaire, quantité, progression vers 3 palettes, estimation au code postal,
// tableau des prix, ventes croisées, barre d'achat fixe.
import { config, eur, reduireAnimations } from './lib/config.js';
import { initialiserAccordeons } from './lib/accordeon.js';
import { ajouterDepuisBouton } from './lib/ajout.js';
import { zonePour, motifRefus } from './lib/livraison.js';

const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
const racine = $('[data-bb-fiche]');

if (racine) {
  const F = JSON.parse($('[data-bb-fiche-donnees]', racine).textContent);
  initialiserAccordeons(racine);

  const deux = F.a1.length > 1;
  const etat = {
    ai: Math.min(F.def[0] ?? 0, F.a1.length - 1),
    oi: 0,
    qte: 1,
    palettesPanier: Number($('[data-bb-objectif]', racine).dataset.palettes || 0)
  };
  etat.oi = Math.min(F.def[1] ?? 0, F.a1[etat.ai].opts.length - 1);

  // Lien direct vers un format : ?v=<identifiant de variation>.
  const vDemande = Number(new URLSearchParams(location.search).get('v'));
  if (vDemande) F.a1.forEach((a, ai) => a.opts.forEach((o, oi) => { if (o.id === vDemande) { etat.ai = ai; etat.oi = oi; } }));

  const axe = () => F.a1[etat.ai];
  const opt = () => axe().opts[etat.oi];
  const fmtL = () => (axe().label ? axe().label + ' · ' : '') + opt().label;
  const rejouer = (el, c) => { if (reduireAnimations()) return; el.classList.remove(c); void el.offsetWidth; el.classList.add(c); };

  // Libellés des zones propres à la fiche (maquette) ; tarifs : data/livraison.json.
  const LIB_ZONES = { 1: ['Zone 1 – moins de 20 km', 'sous 48 h'], 2: ['Zone 2 – 20 à 35 km', '48 à 72 h'], 3: ['Zone 3 – départements voisins', '3 à 7 jours'], 4: ['Autres départements', '7 à 15 jours'] };
  const tarifs = config().livraison?.zones || {};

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
      b.innerHTML = '<span class="fp-opt__l"><strong></strong><strong class="fp-opt__p"></strong></span><span class="fp-opt__n"></span>';
      b.querySelector('strong').textContent = o.label;
      b.querySelector('.fp-opt__p').textContent = o.price != null ? eur(o.price) : '[PRIX]';
      b.querySelector('.fp-opt__n').textContent = o.note;
      zone.appendChild(b);
    });
  }

  function rendre({ animerPrix = false } = {}) {
    const o = opt();
    const achat = o.price != null && o.stock !== false;
    const qte = F.noQty ? 1 : etat.qte;
    const mots = o.pal ? ['palette', 'palettes'] : F.qw;
    const mot = qte > 1 ? mots[1] : mots[0];

    $$('[data-bb-axe1] [role="radio"]', racine).forEach((b, i) => { b.setAttribute('aria-checked', String(i === etat.ai)); b.tabIndex = i === etat.ai ? 0 : -1; });
    $$('[data-bb-axe2] [role="radio"]', racine).forEach((b, i) => { b.setAttribute('aria-checked', String(i === etat.oi)); b.tabIndex = i === etat.oi ? 0 : -1; });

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
    const marquePalEl = $('[data-bb-marque-pal]', racine);
    if (marquePalEl) marquePalEl.hidden = !o.pal;

    $('[data-bb-acheter]', racine).hidden = !achat;
    $('[data-bb-devis]', racine).hidden = achat;
    const qteEl = $('[data-bb-qte]', racine);
    if (qteEl) qteEl.textContent = qte + ' ' + mot;
    const ligne = achat ? eur(o.price * qte) : 'Sur devis';
    $$('[data-bb-ligne]', racine).forEach(el => { el.textContent = ligne; });

    // Barre fixe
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
    if (lv && !F.vrac) lv.textContent = o.pal ? 'Appel 48 h avant. Palette devant chez vous.' : 'Appel 48 h avant. Colis devant chez vous.';

    // Tableau de tous les prix : ligne de l'option choisie
    const sel = F.gridSel[etat.ai + ':' + etat.oi];
    $$('[data-bb-ligne-prix]', racine).forEach(tr => {
      const actif = Number(tr.dataset.bbLignePrix) === sel;
      tr.classList.toggle('est-choisi', actif);
      if (actif) tr.setAttribute('aria-current', 'true'); else tr.removeAttribute('aria-current');
    });

    // Progression vers 3 palettes (panier + ce choix)
    const total = etat.palettesPanier + (o.pal ? qte : 0);
    const reste = Math.max(0, 3 - total);
    $('[data-bb-but]', racine).textContent = reste ? `Plus que ${reste} palette${reste > 1 ? 's' : ''} pour la livraison offerte` : 'Livraison offerte + allume-feux offerts';
    $('[data-bb-but-n]', racine).textContent = Math.min(total, 3);
    $('[data-bb-but-jauge]', racine).style.width = Math.min(100, Math.round(total / 3 * 100)) + '%';

    estimer(total);
  }

  /* ---------- Estimation au code postal (règles de la maquette, tarifs de livraison.json) ---------- */
  const champCp = $('[data-bb-cp]', racine);
  function estimer(total) {
    const cp = champCp.value;
    const o = opt();
    const motif = cp.length >= 2 ? motifRefus(cp) : 'cp';
    const z = cp.length >= 2 && !motif ? zonePour(cp) : null;
    $('[data-bb-refus]', racine).hidden = !(motif === 'corse' || motif === 'outre-mer');
    const boite = $('[data-bb-zone]', racine);
    boite.hidden = !z;
    if (!z) return;
    const T = tarifs[z] || {};
    let envoi = '', offert = false, delai = LIB_ZONES[z][1];
    if (F.vrac) { offert = (o.tonnes || parseInt(o.label, 10)) >= 3; envoi = offert ? 'Soufflage offert' : 'Soufflage 35 €'; delai = 'environ 3 à 4 semaines'; }
    else if (total >= 3) { offert = true; envoi = 'Livraison offerte'; }
    else if (total >= 1) { envoi = 'Livraison ' + eur(total === 2 ? T.deux_palettes : T.une_palette) + (o.pal ? '' : ' (colis offert)'); }
    else { envoi = 'Livraison colis ' + eur(T.colis_seuls); }
    $('[data-bb-zone-nom]', racine).textContent = LIB_ZONES[z][0] + ' · ' + delai;
    const e = $('[data-bb-envoi]', racine);
    e.textContent = envoi;
    e.classList.toggle('est-offert', offert);
  }
  champCp.addEventListener('input', () => {
    champCp.value = champCp.value.replace(/\D/g, '').slice(0, 5);
    try { if (champCp.value.length === 5) { localStorage.setItem('bb_cp', champCp.value); document.dispatchEvent(new CustomEvent('bb:cp', { detail: { cp: champCp.value } })); } } catch { /* rien */ }
    rendre();
  });
  try { const memo = localStorage.getItem('bb_cp'); if (memo) champCp.value = memo; } catch { /* rien */ }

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

  // Le panier change : la progression vers 3 palettes suit.
  document.addEventListener('bb:panier', e => {
    const p = e.detail?.panier?.extensions?.bb?.palettes;
    if (typeof p === 'number') { etat.palettesPanier = p; rendre(); }
  });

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
