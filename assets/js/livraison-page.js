// Page Livraison : calculateur instantané (tarif unique 20 € partout, délai 3 à 5 jours max).
import { calculer } from './lib/livraison.js';
import { eur, esc, reduireAnimations } from './lib/config.js';

const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
const MAX = 12;

const lignes = n => (n > 0 ? [{ prix: 0, quantite: n, type: 'bois' }] : [{ prix: 0, quantite: 1, type: 'colis' }]);
const libellePalettes = n => (n === 0 ? 'Colis / sacs' : `${n} palette${n > 1 ? 's' : ''}`);

export function calculerEtat({ pays, cp, palettes, options }) {
  const belgique = pays === 'BE';
  const dispo = { confort: palettes > 0 };
  const retenus = { confort: dispo.confort && !!options.confort };
  const res = calculer({ codePostal: cp, belgique, lignes: lignes(palettes), options: retenus });
  return { dispo, retenus, res };
}

function resultat(etat, { res }) {
  if (res.zone === null) return { ok: false, refus: res.message || '' };
  const p = res.postes;
  const parts = [`Tarif unique : ${eur(p.livraison)}`];
  if (p.confort !== null) parts.push(`Option confort : ${eur(p.confort)}`);
  return {
    ok: true,
    zone: 'Tarif unique · France métropolitaine (hors Corse) & Belgique',
    delai: res.delai,
    detail: parts.join(' · '),
    total: eur(res.frais),
    sous: 'TTC, options comprises',
    frais: res.frais,
  };
}

(function calculateur() {
  const form = $('[data-lv-calc]');
  if (!form) return;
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
  const caseConfort = $('[data-lv-opt="confort"]', form);
  let veutConfort = caseConfort ? $('input', caseConfort).checked : false;
  let palettes = Number(select.value) || 0;
  let tour = 0;
  let dernier = '';

  select.hidden = true;
  select.disabled = true;
  compteur.hidden = false;
  $('[data-lv-envoyer]', form).hidden = true;

  function etat() {
    return { pays: pays.value === 'BE' ? 'BE' : 'FR', cp: cp.value, palettes, options: { confort: veutConfort } };
  }

  function maj() {
    const e = etat();
    cpBloc.hidden = e.pays !== 'FR';
    sortie.textContent = libellePalettes(palettes);
    select.value = String(palettes);
    moins.disabled = palettes <= 0;
    plus.disabled = palettes >= MAX;
    const calc = calculerEtat(e);
    if (caseConfort) {
      const input = $('input', caseConfort);
      input.disabled = !calc.dispo.confort;
      input.checked = calc.retenus.confort;
      caseConfort.classList.toggle('est-indisponible', !calc.dispo.confort);
    }
    if (pourquoi) pourquoi.hidden = calc.dispo.confort;
    const r = resultat(e, calc);
    lignesTarifs.forEach(tr => tr.classList.toggle('est-active', r.ok));
    zoneRes.dataset.lvFrais = r.ok ? String(r.frais) : '';
    let html;
    if (!r.ok && r.refus) html = `<p class="lv-calc__refus bb-givre">${esc(r.refus)}</p>`;
    else {
      tour += 1;
      const anim = reduireAnimations() ? '' : (tour % 2 ? ' lv-anim-a' : ' lv-anim-b');
      html = `<div class="lv-calc__ok${anim}"><div><span class="lv-calc__zone">${esc(r.zone)}</span>`
        + `<div class="lv-calc__delai">Délai garanti : <strong>${esc(r.delai)}</strong></div>`
        + `<div class="lv-calc__detail">${esc(r.detail)}</div></div>`
        + `<div class="lv-calc__tot"><strong>${esc(r.total)}</strong><span>${esc(r.sous)}</span></div></div>`;
    }
    const cle = html.replace(/ lv-anim-[ab]/, '');
    if (cle !== dernier) { zoneRes.innerHTML = html; dernier = cle; }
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
  if (caseConfort) $('input', caseConfort).addEventListener('change', ev => { veutConfort = ev.target.checked; maj(); });
  form.addEventListener('submit', ev => { ev.preventDefault(); maj(); });

  if (!cp.value && pays.value === 'FR') {
    try { const memo = localStorage.getItem('bb_cp'); if (memo && /^\d{5}$/.test(memo)) cp.value = memo; } catch { /* rien */ }
  }
  maj();
})();
