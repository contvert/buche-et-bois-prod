// Accueil (ChantierCAccueil.dc.html) : carrousel de promotions, compte à rebours, questionnaire,
// incontournables (format + ajout), estimation de livraison au code postal, FAQ, palette 3D.
import { eur, reduireAnimations } from './lib/config.js';
import { initialiserPalettes } from './lib/palette3d.js';
import { initialiserAccordeons } from './lib/accordeon.js';
import { ajouterDepuisBouton } from './lib/ajout.js';
import { zonePour, motifRefus } from './lib/livraison.js';

const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
const rejouer = (el, classe) => { el.classList.remove(classe); void el.offsetWidth; el.classList.add(classe); };

initialiserPalettes();
initialiserAccordeons();

/* ---------- Carrousel : 7 s par diapositive, pause au survol, au focus et au bouton ---------- */
(function carrousel() {
  const racine = $('[data-bb-carrousel]');
  if (!racine) return;
  const DUREE = 7000;
  const piste = $('[data-bb-piste]', racine);
  const diapos = $$('.ac-diapo', piste);
  const onglets = $$('[data-bb-onglet]', racine);
  const btnLecture = $('[data-bb-lecture]', racine);
  const n = diapos.length;
  let courant = 0, prog = 0, lecture = !reduireAnimations(), survol = false;

  function aller(i, focus = false) {
    courant = (i + n) % n;
    prog = 0;
    piste.style.transform = `translateX(${-courant * 100}%)`;
    diapos.forEach((d, k) => {
      const actif = k === courant;
      d.classList.toggle('est-on', actif);
      d.classList.toggle('est-off', !actif);
      d.inert = !actif;
      if (actif) d.removeAttribute('aria-hidden'); else d.setAttribute('aria-hidden', 'true');
      if (actif) $$('[data-bb-p3]', d).forEach(p => p.bbP3?.reveiller());
    });
    onglets.forEach((o, k) => {
      o.setAttribute('aria-selected', String(k === courant));
      o.tabIndex = k === courant ? 0 : -1;
    });
    if (focus) onglets[courant].focus();
    dessinerProgression();
  }
  function dessinerProgression() {
    onglets[courant]?.style.setProperty('--prog', (lecture ? Math.round(prog / DUREE * 100) : 100) + '%');
  }
  function majLecture() {
    btnLecture.setAttribute('aria-label', lecture ? 'Mettre le défilement en pause' : 'Relancer le défilement');
    $('path', btnLecture).setAttribute('d', lecture ? 'M6 5h4v14H6zM14 5h4v14h-4z' : 'M7 5l12 7-12 7z');
    dessinerProgression();
  }

  setInterval(() => {
    if (!lecture || survol || document.hidden) return;
    prog += 100;
    if (prog >= DUREE) aller(courant + 1); else dessinerProgression();
  }, 100);

  onglets.forEach((o, k) => {
    o.addEventListener('click', () => aller(k));
    o.addEventListener('keydown', e => {
      const cible = { ArrowRight: courant + 1, ArrowLeft: courant - 1, Home: 0, End: n - 1 }[e.key];
      if (cible === undefined) return;
      e.preventDefault();
      aller(cible, true);
    });
  });
  $('[data-bb-prec]', racine).addEventListener('click', () => aller(courant - 1));
  $('[data-bb-suiv]', racine).addEventListener('click', () => aller(courant + 1));
  btnLecture.addEventListener('click', () => { lecture = !lecture; majLecture(); });
  racine.addEventListener('mouseenter', () => { survol = true; });
  racine.addEventListener('mouseleave', () => { survol = racine.contains(document.activeElement); });
  racine.addEventListener('focusin', () => { survol = true; });
  racine.addEventListener('focusout', e => { if (!racine.contains(e.relatedTarget)) survol = racine.matches(':hover'); });

  // Glissement au doigt (ou à la souris) : 60 px suffisent.
  let x0 = null;
  piste.addEventListener('pointerdown', e => { if (!e.target.closest('[data-bb-p3]')) x0 = e.clientX; });
  piste.addEventListener('pointerup', e => {
    if (x0 === null) return;
    const dx = e.clientX - x0; x0 = null;
    if (Math.abs(dx) > 60) aller(courant + (dx < 0 ? 1 : -1));
  });

  majLecture();
})();

/* ---------- Compte à rebours jusqu'à la fin de l'offre (heure de Paris, calculée côté serveur) ---------- */
(function compteARebours() {
  const bloc = $('[data-bb-compte]');
  const racine = $('[data-bb-carrousel]');
  if (!bloc || !racine) return;
  const fin = Number(racine.dataset.fin);
  const cases = $$('.ac-cd__v', bloc);
  const p2 = v => String(v).padStart(2, '0');
  let derniereMinute = -1;
  const maj = () => {
    const reste = Math.max(0, fin - Date.now());
    if (!reste) { bloc.hidden = true; return false; }
    const d = Math.floor(reste / 864e5), h = Math.floor(reste / 36e5) % 24, m = Math.floor(reste / 6e4) % 60, s = Math.floor(reste / 1e3) % 60;
    [d, h, m, s].forEach((v, i) => { if (cases[i]) cases[i].textContent = p2(v); });
    // Le libellé accessible ne change qu'à la minute, pour ne pas saturer les lecteurs d'écran.
    if (m !== derniereMinute) {
      derniereMinute = m;
      bloc.setAttribute('aria-label', `Temps restant avant la fin de l'offre : ${d} jours, ${h} heures et ${m} minutes`);
    }
    return true;
  };
  if (maj()) { const iv = setInterval(() => { if (!maj()) clearInterval(iv); }, 1000); }
})();

/* ---------- Questionnaire « le bon combustible en 3 questions » ---------- */
(function quiz() {
  const racine = $('[data-bb-quiz]');
  if (!racine) return;
  const donnees = JSON.parse($('[data-bb-quiz-donnees]', racine).textContent);
  const etapes = $$('[data-bb-quiz-etape]', racine);
  const resultat = $('[data-bb-quiz-resultat]', racine);
  const pas = $$('[data-bb-quiz-pas]', racine);
  const compte = $('[data-bb-quiz-compte]', racine);
  const annonce = $('[data-bb-quiz-annonce]', racine);
  let reponses = [];
  let reco = null;

  // Logique recFor() de la maquette, à l'identique.
  function recommandation([a, u, st]) {
    if (a === 'granule') return u === 'principal' && st !== 'peu' ? 'gp_palette' : 'gc_sacs';
    if (st === 'peu' || st === 'interieur') return u === 'principal' ? 'bc_palette' : 'bc_24';
    if (a === 'cheminee') return u === 'principal' ? 'bs_50' : 'bs_ballot';
    if (a === 'insert') return u === 'principal' ? 'bes_40_20' : 'bes_40_13';
    return u === 'principal' ? 'bes_30_20' : 'bes_30_13';
  }
  const libelle = (i, k) => donnees.questions[i].opts.find(o => o.k === k)?.label || '';

  function afficher() {
    const etape = reponses.length;
    pas.forEach((p, i) => { p.classList.toggle('est-fait', i < etape); p.classList.toggle('est-courant', i === etape); });
    compte.textContent = etape < 3 ? `Question ${etape + 1} / 3` : 'Terminé';
    etapes.forEach((e, i) => { e.hidden = i !== etape; });
    resultat.hidden = etape < 3;
    if (etape < 3) {
      rejouer(etapes[etape], 'est-entree');
      annonce.textContent = `Question ${etape + 1} sur 3 : ${donnees.questions[etape].title}`;
      $('.ac-quiz__titre', etapes[etape]).focus({ preventScroll: true });
      return;
    }
    reco = donnees.recs[recommandation(reponses)];
    $('[data-bb-reco-tx]', racine).className = 'ac-reco__visuel ' + reco.tx;
    const recoImg = $('[data-bb-reco-img]', racine);
    if (recoImg) {
      const url = reco.image_hd || reco.image || '';
      if (url) { recoImg.src = url; recoImg.hidden = false; } else { recoImg.removeAttribute('src'); recoImg.hidden = true; }
    }
    $('[data-bb-reco-recap]', racine).textContent = reponses.map((k, i) => libelle(i, k)).join(' · ');
    $('[data-bb-reco-nom]', racine).textContent = reco.name;
    $('[data-bb-reco-why]', racine).textContent = reco.why;
    $('[data-bb-reco-prix]', racine).textContent = reco.price != null ? eur(reco.price) : '[PRIX]';
    $('[data-bb-reco-fmt]', racine).textContent = reco.fmt;
    $('[data-bb-reco-lien]', racine).href = reco.href;
    $('[data-bb-reco-alt]', racine).textContent = reco.alt;
    rejouer(resultat, 'est-entree');
    annonce.textContent = `Notre recommandation : ${reco.name}, ${reco.fmt}.`;
    $('[data-bb-reco-nom]', racine).focus({ preventScroll: true });
  }

  racine.addEventListener('click', e => {
    const choix = e.target.closest('[data-bb-quiz-choix]');
    if (choix) { reponses.push(choix.dataset.bbQuizChoix); afficher(); return; }
    if (e.target.closest('[data-bb-quiz-retour]')) { reponses.pop(); afficher(); return; }
    if (e.target.closest('[data-bb-quiz-recommencer]')) { reponses = []; afficher(); return; }
    const ajout = e.target.closest('[data-bb-reco-ajout]');
    if (ajout && reco) ajouterDepuisBouton(ajout, reco.id, 1, reco.name);
  });
})();

/* ---------- Les incontournables : choix du format sur la carte, ajout direct ---------- */
$$('[data-bb-carte]').forEach(carte => {
  const pastilles = $$('[role="radio"]', carte);
  const prix = $('[data-bb-prix]', carte);
  const prixBarre = $('[data-bb-prix-barre]', carte);
  const fmt = $('[data-bb-fmt]', carte);
  const choisir = (p, focus) => {
    pastilles.forEach(x => { x.setAttribute('aria-checked', String(x === p)); x.tabIndex = x === p ? 0 : -1; });
    prix.textContent = p.dataset.prix;
    if (prixBarre) {
      const pb = p.dataset.prixBarre || '';
      prixBarre.textContent = pb;
      prixBarre.hidden = !pb;
    }
    fmt.textContent = p.dataset.libelle;
    rejouer(prix, 'est-change');
    if (focus) p.focus();
  };
  pastilles.forEach((p, i) => {
    p.addEventListener('click', () => choisir(p));
    // Groupe de boutons radio : flèches pour changer de format.
    p.addEventListener('keydown', e => {
      const d = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[e.key];
      if (!d) return;
      e.preventDefault();
      choisir(pastilles[(i + d + pastilles.length) % pastilles.length], true);
    });
  });
  const bouton = $('[data-bb-ajout]', carte);
  bouton.addEventListener('click', () => {
    const p = pastilles.find(x => x.getAttribute('aria-checked') === 'true') || pastilles[0];
    ajouterDepuisBouton(bouton, p.dataset.id, 1, bouton.dataset.nom);
  });
});

/* ---------- Combien coûte ma livraison ? ---------- */
(function estimation() {
  const racine = $('[data-bb-estimation]');
  if (!racine) return;
  const champ = $('[data-bb-cp]', racine);
  const zones = JSON.parse($('[data-bb-zones]', racine).textContent);
  const boite = $('[data-bb-zone]', racine);
  const refus = $('[data-bb-zone-refus]', racine);
  const cases = $$('[data-bb-zone-case]', racine);
  const prix = v => eur(Number(v));

  function maj() {
    champ.value = champ.value.toUpperCase().replace(/[^0-9AB]/g, '').slice(0, 5);
    const cp = champ.value;
    const motif = cp.length >= 2 ? motifRefus(cp) : '';
    const z = cp.length >= 2 && !motif ? zonePour(cp) : null;
    boite.hidden = !z;
    refus.hidden = !(motif === 'corse' || motif === 'outre-mer');
    refus.textContent = motif === 'outre-mer'
      ? 'Désolé, nous livrons la France métropolitaine (hors Corse) et la Belgique.'
      : 'Désolé, nous ne livrons pas la Corse.';
    cases.forEach(c => c.classList.toggle('est-active', Number(c.dataset.bbZoneCase) === z));
    if (z && zones[z]) {
      const Z = zones[z];
      $('[data-bb-zone-nom]', boite).textContent = Z.name;
      $('[data-bb-zone-tarifs]', boite).textContent = `Tarif unique ${prix(Z.p1)} · Livré en ${Z.delay}`;
    }
    try { if (/^\d{5}$/.test(cp)) { localStorage.setItem('bb_cp', cp); document.dispatchEvent(new CustomEvent('bb:cp', { detail: { cp } })); } } catch { /* stockage indisponible */ }
  }
  champ.addEventListener('input', maj);
  try { const memo = localStorage.getItem('bb_cp'); if (memo) { champ.value = memo; maj(); } } catch { /* rien */ }
})();
