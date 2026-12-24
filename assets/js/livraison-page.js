// Page Livraison (ChantierCLivraison.dc.html) : calculateur instantané.
// Le calcul est celui du module partagé lib/livraison.js (règles de data/livraison.json via bb-config),
// identique à BB_Livraison_Calcul (PHP) et à GET /wp-json/bb/v1/livraison. Rien n'est recopié ici :
// la disponibilité des options vient aussi du calcul (poste non nul quand toutes les options sont demandées).
// Même algorithme que bb_livraison_page_calcul() / bb_livraison_page_resultat() (inc/pages/livraison.php),
// qui sert le rendu sans JavaScript.
import { calculer } from './lib/livraison.js';
import { eur, esc, reduireAnimations } from './lib/config.js';

const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
const MAX = 12;
const OPTIONS = ['confort', 'rangement', 'express'];

const lignes = n => (n > 0 ? [{ prix: 0, quantite: n, type: 'bois' }] : [{ prix: 0, quantite: 1, type: 'colis' }]);
const libellePalettes = n => (n === 0 ? 'Colis seuls' : `${n} palette${n > 1 ? 's' : ''}`);

// Calcul complet pour un état : options disponibles, options retenues, résultat.
export function calculerEtat({ pays, cp, palettes, options }) {
  const belgique = pays === 'BE';
  const toutes = { confort: true, rangement: true, express: true };
  let sonde = calculer({ codePostal: cp, belgique, lignes: lignes(palettes), options: toutes });
  if (sonde.zone === null) sonde = calculer({ codePostal: '', belgique: true, lignes: lignes(palettes), options: toutes });
  const dispo = {}, retenus = {};
  OPTIONS.forEach(o => { dispo[o] = sonde.postes && sonde.postes[o] !== null && sonde.postes[o] !== undefined; retenus[o] = dispo[o] && !!options[o]; });
  const res = calculer({ codePostal: cp, belgique, lignes: lignes(palettes), options: retenus });
  return { dispo, retenus, res };
}

function resultat(etat, { res }, zones) {
  if (res.zone === null) return { ok: false, refus: res.message || '' };
  const z = zones[res.zone] || { n: `Zone ${res.zone}`, name: res.nom };
  const p = res.postes, n = etat.palettes, parts = [];
  if (n === 0) parts.push(`Colis seuls : ${eur(p.livraison)}`);
  else if (res.cadeaux.length) parts.push(`${n} palettes : livraison offerte + allume-feux offerts`);
  else parts.push(`${n} palette${n > 1 ? 's' : ''} : ${eur(p.livraison)}`);
  if (p.confort !== null) parts.push(`Confort : ${p.confort > 0 ? eur(p.confort) : 'offerte'}`);
  if (p.rangement !== null) parts.push(`Rangement : ${eur(p.rangement)}`);
  if (p.express !== null) parts.push(`Express : ${eur(p.express)}`);
  const offerte = res.frais === 0;
  return {
    ok: true,
    zone: `${z.n} · ${z.name}`,
    delai: p.express !== null ? '24 h (express)' : res.delai,
    detail: parts.join(' · '),
    total: offerte ? 'Offerte' : eur(res.frais),
    offerte,
    sous: offerte ? 'Livraison offerte' : 'TTC, options comprises',
    frais: res.frais,
  };
}

(function calculateur() {
  const form = $('[data-lv-calc]');
  if (!form) return;
  const zones = JSON.parse($('[data-lv-zones]')?.textContent || '{}');
  const pays = $('[data-lv-pays]', form);
  const cp = $('[data-lv-cp]', form);
  const cpBloc = $('[data-lv-cp-bloc]', form);
  const select = $('[data-lv-pal-select]', form);
  const compteur = $('[data-lv-compteur]', form);
  const sortie = $('[data-lv-pal]', form);
  const moins = $('[data-lv-moins]', form);
  const plus = $('[data-lv-plus]', form);
  const zoneRes = $('[data-lv-res]', form);
  const pourquoi = $('[data-lv-pourquoi]', form);
  const lignesTarifs = $$('[data-lv-zone]');
  const cases = Object.fromEntries(OPTIONS.map(o => [o, $(`[data-lv-opt="${o}"]`, form)]));
  const voulues = Object.fromEntries(OPTIONS.map(o => [o, $('input', cases[o]).checked]));
  let palettes = Number(select.value) || 0;
  let tour = 0;
  let dernier = '';

  // Amélioration progressive : compteur −/+ de la maquette à la place de la liste, recalcul sans bouton.
  select.hidden = true;
  select.disabled = true; // la valeur est portée par le compteur (et réinjectée si le formulaire est envoyé)
  compteur.hidden = false;
  $('[data-lv-envoyer]', form).hidden = true;

  function etat() {
    return { pays: pays.value === 'BE' ? 'BE' : 'FR', cp: cp.value, palettes, options: { ...voulues } };
  }

  function maj() {
    const e = etat();
    cpBloc.hidden = e.pays !== 'FR';
    sortie.textContent = libellePalettes(palettes);
    select.value = String(palettes);
    moins.disabled = palettes <= 0;
    plus.disabled = palettes >= MAX;
    const calc = calculerEtat(e);
    OPTIONS.forEach(o => {
      const c = cases[o], input = $('input', c);
      input.disabled = !calc.dispo[o];
      input.checked = calc.retenus[o];
      c.classList.toggle('est-indisponible', !calc.dispo[o]);
    });
    if (pourquoi) pourquoi.hidden = calc.dispo.confort;
    const r = resultat(e, calc, zones);
    lignesTarifs.forEach(tr => tr.classList.toggle('est-active', r.ok && Number(tr.dataset.lvZone) === calc.res.zone));
    zoneRes.dataset.lvFrais = r.ok ? String(r.frais) : '';
    let html;
    if (!r.ok && r.refus) html = `<p class="lv-calc__refus bb-givre">${esc(r.refus)}</p>`;
    else if (!r.ok) html = '<p class="lv-calc__hint">Saisissez votre code postal pour voir votre prix de livraison.</p>';
    else {
      tour += 1;
      const anim = reduireAnimations() ? '' : (tour % 2 ? ' lv-anim-a' : ' lv-anim-b');
      html = `<div class="lv-calc__ok${anim}"><div><span class="lv-calc__zone">${esc(r.zone)}</span>`
        + `<div class="lv-calc__delai">Délai de la zone : <strong>${esc(r.delai)}</strong></div>`
        + `<div class="lv-calc__detail">${esc(r.detail)}</div></div>`
        + `<div class="lv-calc__tot"><strong class="${r.offerte ? 'est-offerte' : ''}">${esc(r.total)}</strong><span>${esc(r.sous)}</span></div></div>`;
    }
    // On ne réécrit la zone annoncée (aria-live) que si le texte change.
    const cle = html.replace(/ lv-anim-[ab]/, '');
    if (cle !== dernier) { zoneRes.innerHTML = html; dernier = cle; }
    // Code postal mémorisé sur cet appareil (accueil, fiche produit, bonjour météo) — jamais envoyé sans action.
    try { if (e.pays === 'FR' && /^\d{5}$/.test(e.cp)) { localStorage.setItem('bb_cp', e.cp); document.dispatchEvent(new CustomEvent('bb:cp', { detail: { cp: e.cp } })); } } catch { /* stockage indisponible */ }
  }

  pays.addEventListener('change', maj);
  cp.addEventListener('input', () => {
    const propre = cp.value.toUpperCase().replace(/[^0-9AB]/g, '').slice(0, 5);
    if (propre !== cp.value) cp.value = propre;
    maj();
  });
  moins.addEventListener('click', () => { palettes = Math.max(0, palettes - 1); maj(); });
  plus.addEventListener('click', () => { palettes = Math.min(MAX, palettes + 1); maj(); });
  OPTIONS.forEach(o => $('input', cases[o]).addEventListener('change', ev => { voulues[o] = ev.target.checked; maj(); }));
  form.addEventListener('submit', ev => { ev.preventDefault(); maj(); });

  // Préremplissage par le code postal mémorisé, sauf si l'URL en fournit déjà un.
  if (!cp.value && pays.value === 'FR') {
    try { const memo = localStorage.getItem('bb_cp'); if (memo && /^\d{5}$/.test(memo)) cp.value = memo; } catch { /* rien */ }
  }
  maj();
})();
