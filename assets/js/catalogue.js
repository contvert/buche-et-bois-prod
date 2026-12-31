// Catalogue (ChantierCCatalogue.dc.html) : filtres (catégorie, appareil, conditionnement, budget),
// compteurs, étiquettes actives, tri, choix du format, ajout direct, aperçu rapide.
// Les cartes sont rendues par le serveur ; ce module les montre, masque et réordonne.
// Données : JSON de la page, puis rafraîchies par la Store API (prix à jour même si la page vient d'un cache).
import { config, eur, reduireAnimations } from './lib/config.js';
import { ajouterDepuisBouton } from './lib/ajout.js';

const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
const racine = $('[data-bb-catalogue]');

if (racine) {
  const donnees = JSON.parse($('[data-bb-catalogue-donnees]', racine).textContent);
  const { filtres, ctx } = donnees;
  const cartes = new Map(donnees.cartes.map(c => [c.id, c]));
  const etat = { cats: [...ctx.cats], app: [...ctx.app], cond: [...ctx.cond], max: ctx.max, tri: ctx.tri };
  const choix = new Map(); // format choisi par carte (indice)
  const grille = $('[data-bb-grille]', racine);
  const titreInitial = $('[data-bb-titre]').textContent;
  const contexteLibre = ctx.restreint === null; // boutique ou rayon de premier niveau

  const minP = c => (c.min == null ? 1e9 : c.min);
  const passe = (c, sauf) =>
    (ctx.restreint === null || ctx.restreint.includes(c.id)) &&
    (sauf === 'cats' || !etat.cats.length || etat.cats.includes(c.cat)) &&
    (sauf === 'app' || !etat.app.length || c.app.some(a => etat.app.includes(a))) &&
    (sauf === 'cond' || !etat.cond.length || c.cond.some(x => etat.cond.includes(x))) &&
    (etat.max >= 3000 || (c.min != null && c.min <= etat.max));

  /* ---------- Application des filtres ---------- */
  function appliquer({ animer = true } = {}) {
    let liste = [...cartes.values()].filter(c => passe(c));
    if (etat.tri === 'asc') liste.sort((a, b) => minP(a) - minP(b));
    else if (etat.tri === 'desc') liste.sort((a, b) => (minP(b) === 1e9 ? -1 : minP(b)) - (minP(a) === 1e9 ? -1 : minP(a)));
    else liste.sort((a, b) => a.rel - b.rel);

    const visibles = new Set(liste.map(c => c.id));
    const elements = $$('[data-bb-carte]', grille);
    elements.forEach(el => { el.hidden = !visibles.has(Number(el.dataset.bbCarte)); });
    liste.forEach((c, i) => {
      const el = grille.querySelector(`[data-bb-carte="${c.id}"]`);
      if (!el) return;
      grille.appendChild(el);
      el.style.setProperty('--dl', (i * 0.05).toFixed(2) + 's');
      if (animer && !reduireAnimations()) { el.classList.add('est-rejoue'); void el.offsetWidth; el.classList.remove('est-rejoue'); }
    });

    // Compteurs par option (sans le groupe lui-même, comme la maquette).
    $$('[data-bb-compte]', racine).forEach(el => {
      const [groupe, v] = el.dataset.bbCompte.split(':');
      el.textContent = [...cartes.values()].filter(c => passe(c, groupe) && (groupe === 'cats' ? c.cat === v : c[groupe].includes(v))).length;
    });
    $$('[data-bb-groupe]', racine).forEach(cb => { cb.checked = etat[cb.dataset.bbGroupe].includes(cb.value); });

    // Étiquettes des filtres actifs (cliquer = retirer).
    const etiquettes = [
      ...etat.cats.map(v => ['cats', v, filtres.cats[v]]),
      ...etat.app.map(v => ['app', v, filtres.apps[v]]),
      ...etat.cond.map(v => ['cond', v, filtres.conds[v]]),
      ...(etat.max < 3000 ? [['max', 3000, '≤ ' + etat.max + ' €']] : [])
    ];
    const zone = $('[data-bb-etiquettes]', racine);
    zone.textContent = '';
    etiquettes.forEach(([g, v, l]) => {
      const b = document.createElement('button');
      b.type = 'button';
      b.className = 'cat-etiquette';
      b.setAttribute('aria-label', 'Retirer le filtre ' + l);
      b.innerHTML = '<span></span> <span aria-hidden="true">×</span>';
      b.firstChild.textContent = l;
      b.addEventListener('click', () => { if (g === 'max') etat.max = 3000; else basculer(g, v); appliquer(); });
      zone.appendChild(b);
    });

    $('[data-bb-nb]', racine).textContent = liste.length + ' produits';
    $('[data-bb-filtrer]', racine).textContent = (filtresOuverts ? 'Masquer les filtres' : 'Filtrer') + (etiquettes.length ? ` (${etiquettes.length})` : '');
    $$('[data-bb-tri]', racine).forEach(b => b.setAttribute('aria-pressed', String(b.dataset.bbTri === etat.tri)));
    const budget = $('[data-bb-budget]', racine);
    budget.value = etat.max;
    const libBudget = etat.max >= 3000 ? 'Sans limite' : etat.max + ' €';
    $('[data-bb-budget-l]', racine).textContent = libBudget;
    budget.setAttribute('aria-valuetext', etat.max >= 3000 ? 'Sans limite' : etat.max + ' euros');

    const vide = $('[data-bb-vide]', racine);
    vide.hidden = liste.length > 0;
    $('[data-bb-vide-t]', vide).textContent = 'Aucun produit';
    $('[data-bb-vide-d]', vide).textContent = 'Aucun produit ne correspond à ces filtres. Élargissez votre budget ou retirez un filtre.';

    // Titre : le rayon choisi, sinon « Catalogue » (boutique et rayons principaux).
    if (contexteLibre) $('[data-bb-titre]').textContent = etat.cats.length === 1 ? filtres.cats[etat.cats[0]] : (ctx.cats.length ? 'Catalogue' : titreInitial);

    // Adresse partageable, sans recharger.
    const p = new URLSearchParams(location.search);
    const fixer = (k, v) => (v ? p.set(k, v) : p.delete(k));
    if (!ctx.cats.length) fixer('rayon', etat.cats.join(','));
    fixer('appareil', etat.app.join(','));
    fixer('cond', etat.cond.join(','));
    fixer('max', etat.max < 2500 ? etat.max : '');
    fixer('tri', etat.tri !== 'rel' ? etat.tri : '');
    history.replaceState(null, '', location.pathname + (p.toString() ? '?' + p : '') + location.hash);
  }

  function basculer(groupe, v) {
    const a = etat[groupe];
    etat[groupe] = a.includes(v) ? a.filter(x => x !== v) : [...a, v];
  }

  $$('[data-bb-groupe]', racine).forEach(cb => cb.addEventListener('change', () => { basculer(cb.dataset.bbGroupe, cb.value); appliquer(); }));
  $('[data-bb-budget]', racine).addEventListener('input', e => { etat.max = Number(e.target.value); appliquer({ animer: false }); });
  $$('[data-bb-tri]', racine).forEach(b => b.addEventListener('click', () => { etat.tri = b.dataset.bbTri; appliquer(); }));
  $$('[data-bb-reset]', racine).forEach(b => b.addEventListener('click', () => {
    Object.assign(etat, { cats: [], app: [], cond: [], max: 3000 });
    appliquer();
  }));

  // Filtres repliables sur mobile.
  let filtresOuverts = false;
  const btnFiltrer = $('[data-bb-filtrer]', racine);
  btnFiltrer.addEventListener('click', () => {
    filtresOuverts = !filtresOuverts;
    $('[data-bb-filtres]', racine).classList.toggle('est-ouvert', filtresOuverts);
    btnFiltrer.setAttribute('aria-expanded', String(filtresOuverts));
    appliquer({ animer: false });
  });

  /* ---------- Cartes : format, prix, ajout, aperçu ---------- */
  function afficherFormat(el, c, animer = true) {
    const i = choix.get(c.id) ?? 0;
    const f = c.formats[i];
    const prix = $('[data-bb-prix]', el);
    const prixBarre = $('[data-bb-prix-barre]', el);
    prix.textContent = f ? eur(f.prix) : '[PRIX]';
    if (prixBarre) {
      const aBarre = f && f.prix_barre != null && Number(f.prix_barre) > Number(f.prix);
      prixBarre.textContent = aBarre ? eur(f.prix_barre) : '';
      prixBarre.hidden = !aBarre;
    }
    $('[data-bb-sub]', el).textContent = f ? 'TTC · ' + f.libelle : 'Prix à compléter';
    if (animer) { prix.classList.remove('est-change'); void prix.offsetWidth; prix.classList.add('est-change'); }
    $$('[role="radio"]', el).forEach((b, k) => { b.setAttribute('aria-checked', String(k === i)); b.tabIndex = k === i ? 0 : -1; });
  }

  grille.addEventListener('click', e => {
    const el = e.target.closest('[data-bb-carte]');
    if (!el) return;
    const c = cartes.get(Number(el.dataset.bbCarte));
    const radio = e.target.closest('[role="radio"]');
    if (radio) { choix.set(c.id, Number(radio.dataset.i)); afficherFormat(el, c); return; }
    const ajout = e.target.closest('[data-bb-ajout]');
    if (ajout) { const f = c.formats[choix.get(c.id) ?? 0]; if (f) ajouterDepuisBouton(ajout, f.id, 1, c.nom); return; }
    if (e.target.closest('[data-bb-apercu]')) ouvrirApercu(c, e.target.closest('[data-bb-apercu]'));
  });
  grille.addEventListener('keydown', e => {
    const radio = e.target.closest('[role="radio"]');
    const d = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[e.key];
    if (!radio || !d) return;
    e.preventDefault();
    const el = radio.closest('[data-bb-carte]');
    const c = cartes.get(Number(el.dataset.bbCarte));
    const n = c.formats.length;
    choix.set(c.id, ((choix.get(c.id) ?? 0) + d + n) % n);
    afficherFormat(el, c);
    $$('[role="radio"]', el)[choix.get(c.id)].focus();
  });

  /* ---------- Aperçu rapide ---------- */
  const dialogue = $('[data-bb-dialogue]');
  let carteApercu = null;

  function dessinerApercu() {
    const c = carteApercu;
    const i = choix.get(c.id) ?? 0;
    const f = c.formats[i];
    $('[data-bb-apercu-prix]', dialogue).textContent = f ? eur(f.prix) : '[PRIX]';
    const pb = $('[data-bb-apercu-prix-barre]', dialogue);
    if (pb) {
      const aBarre = f && f.prix_barre != null && Number(f.prix_barre) > Number(f.prix);
      pb.textContent = aBarre ? eur(f.prix_barre) : '';
      pb.hidden = !aBarre;
    }
    const zone = $('[data-bb-apercu-fmts]', dialogue);
    zone.textContent = '';
    if (c.formats.length > 1) {
      c.formats.forEach((x, k) => {
        const b = document.createElement('button');
        b.type = 'button';
        b.textContent = x.libelle;
        b.setAttribute('aria-pressed', String(k === i));
        b.addEventListener('click', () => {
          choix.set(c.id, k);
          dessinerApercu();
          const el = grille.querySelector(`[data-bb-carte="${c.id}"]`);
          if (el) afficherFormat(el, c);
          zone.children[k]?.focus();
        });
        zone.appendChild(b);
      });
    }
    $('[data-bb-apercu-ajout]', dialogue).hidden = !f;
  }

  function ouvrirApercu(c, declencheur) {
    carteApercu = c;
    $('[data-bb-apercu-cat]', dialogue).textContent = c.catL;
    $('[data-bb-apercu-nom]', dialogue).textContent = c.nom;
    $('[data-bb-apercu-desc]', dialogue).textContent = c.desc;
    $('[data-bb-apercu-lien]', dialogue).href = c.href;
    const accEl = $('[data-bb-apercu-acc]', dialogue);
    accEl.className = `${c.tx || 'bb-tx-acc'} cat-apercu__acc`;
    accEl.hidden = false;
    const imgAcc = $('[data-bb-apercu-photo]', accEl);
    const svgAcc = $('svg', accEl);
    const urlPhoto = c.image_hd || c.image || '';
    if (urlPhoto) {
      imgAcc.src = urlPhoto;
      imgAcc.alt = c.nom;
      imgAcc.hidden = false;
      svgAcc.hidden = true;
    } else {
      imgAcc.removeAttribute('src');
      imgAcc.hidden = true;
      svgAcc.hidden = false;
      $('[data-bb-apercu-ico]', dialogue).setAttribute('d', c.icon || '');
    }
    dessinerApercu();
    dialogue.bbDeclencheur = declencheur;
    dialogue.showModal();
    $('[data-bb-apercu-fermer]', dialogue).focus();
  }
  $('[data-bb-apercu-fermer]', dialogue).addEventListener('click', () => dialogue.close());
  dialogue.addEventListener('click', e => { if (e.target === dialogue) dialogue.close(); }); // clic sur le fond
  dialogue.addEventListener('close', () => dialogue.bbDeclencheur?.focus());
  $('[data-bb-apercu-ajout]', dialogue).addEventListener('click', e => {
    const f = carteApercu.formats[choix.get(carteApercu.id) ?? 0];
    if (f) ajouterDepuisBouton(e.currentTarget, f.id, 1, carteApercu.nom).then(() => dialogue.close());
  });

  /* ---------- Prix à jour depuis la Store API ---------- */
  fetch(config().storeApi + 'products?per_page=100', { credentials: 'same-origin' })
    .then(r => (r.ok ? r.json() : []))
    .then(produits => {
      produits.forEach(p => {
        const frais = p.extensions?.bb?.carte;
        if (!frais || !cartes.has(p.id)) return;
        const c = cartes.get(p.id);
        c.formats = frais.formats;
        c.min = frais.min;
        const el = grille.querySelector(`[data-bb-carte="${p.id}"]`);
        if (el && $('[data-bb-prix]', el)) afficherFormat(el, c, false);
      });
      appliquer({ animer: false });
    })
    .catch(() => { /* on garde les prix de la page */ });

  appliquer({ animer: false });
}

/* ---------- Calculateur de puissance (page Poêles & cheminées) ---------- */
const calcPoele = $('[data-bb-calc-poele]');
if (calcPoele) {
  let modeles = [];
  try { modeles = JSON.parse(calcPoele.dataset.poCatalogue || '[]'); } catch { modeles = []; }
  const surfInput = $('[data-po-surface]', calcPoele);
  const surfLabel = $('[data-po-surface-v]', calcPoele);
  const kwOut = $('[data-po-kw]', calcPoele);
  const msgOut = $('[data-po-msg]', calcPoele);
  const recosOut = $('[data-po-recos]', calcPoele);
  const isoLabels = { '0.06': 'isolation récente RE2020/RT2012', '0.085': 'isolation correcte', '0.115': 'logement ancien peu isolé' };
  const hLabels = { '1': '2,5 m', '1.15': '3,0 m', '1.3': '3,5 m' };

  function majCalc() {
    const surface = Number(surfInput?.value || 85);
    const hVal = $('[data-po-h]:checked', calcPoele)?.value || '1';
    const isoVal = $('[data-po-iso]:checked', calcPoele)?.value || '0.085';
    const hCoef = Number(hVal);
    const isoCoef = Number(isoVal);
    const brute = surface * isoCoef * hCoef;
    const minKw = Math.max(5, Math.floor(brute));
    const maxKw = Math.max(minKw + 1, Math.ceil(brute + 1));

    if (surfLabel) surfLabel.textContent = `${surface} m²`;
    surfInput?.setAttribute('aria-valuetext', `${surface} mètres carrés`);
    if (kwOut) kwOut.textContent = `${minKw} à ${maxKw} kW`;
    if (msgOut) {
      msgOut.textContent = `Pour ${surface} m² (${isoLabels[isoVal] || ''}, plafond ${hLabels[hVal] || '2,5 m'}). Règle d’or : préférez une puissance ajustée utilisée à plein régime plutôt qu’un appareil trop gros bridé au ralenti.`;
    }
    if (recosOut && modeles.length) {
      const milieu = (minKw + maxKw) / 2;
      const compatibles = [...modeles]
        .sort((a, b) => {
          const score = m => {
            const dans = milieu >= m.minKw && milieu <= m.maxKw ? 0 : 10;
            return dans + Math.abs(milieu - (m.minKw + m.maxKw) / 2);
          };
          return score(a) - score(b);
        })
        .slice(0, 3);
      recosOut.textContent = '';
      compatibles.forEach(m => {
        const li = document.createElement('li');
        const a = document.createElement('a');
        a.href = m.href;
        const s = document.createElement('span');
        s.textContent = m.nom;
        const st = document.createElement('strong');
        st.textContent = m.prix || `${m.minKw}–${m.maxKw} kW`;
        a.append(s, st);
        li.appendChild(a);
        recosOut.appendChild(li);
      });
    }
  }

  surfInput?.addEventListener('input', majCalc);
  $$('[data-po-h], [data-po-iso]', calcPoele).forEach(el => el.addEventListener('change', majCalc));
  majCalc();
}
