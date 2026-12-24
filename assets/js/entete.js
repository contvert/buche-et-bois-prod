// En-tête (NavC.dc.html) : barre d'infos tournante, méga-menu, recherche instantanée (Store API),
// panier latéral, compteur en coupe de bûche, thermomètre, bouton d'aide + assistant.
import { config, eur, esc, norm, reduireAnimations } from './lib/config.js';
import { lirePanier, chercherProduits, produitsParIds } from './lib/panier.js';
import { creerAssistant, PUCES, PUCES_CP } from './lib/assistant.js';

const entete = document.querySelector('[data-bb-entete]');
const $ = (sel, racine = document) => racine.querySelector(sel);
const $$ = (sel, racine = document) => Array.from(racine.querySelectorAll(sel));

/* ---------- Barre d'infos tournante (un message toutes les 4 s) + bonjour météo ---------- */
(function barre() {
  const el = $('[data-bb-messages]');
  if (!el) return;
  let baseMsgs = [];
  try { baseMsgs = JSON.parse(el.dataset.bbMessages); } catch { return; }
  if (!baseMsgs.length) return;
  let msgs = [...baseMsgs];
  let i = 0;
  let cpActuel = '';

  const suivant = () => {
    if (msgs.length < 2) return;
    i = (i + 1) % msgs.length;
    el.textContent = msgs[i];
  };
  if (reduireAnimations()) setInterval(suivant, 4000);
  else el.addEventListener('animationiteration', suivant);

  async function chargerMeteo(cp) {
    const propre = String(cp || '').replace(/\D/g, '');
    if (!/^(?!20|97|98)\d{5}$/.test(propre) || propre === cpActuel) return;
    cpActuel = propre;
    try {
      const r = await fetch(`${config().api}meteo?cp=${encodeURIComponent(propre)}`).then(rep => rep.json());
      if (r && r.ok && r.message) {
        msgs = [r.message, ...baseMsgs];
        i = 0;
        el.textContent = r.message;
        el.dataset.bbMeteo = '1';
        return;
      }
    } catch { /* service météo indisponible : la ligne disparaît proprement */ }
    msgs = [...baseMsgs];
    if (el.dataset.bbMeteo) {
      i = 0;
      el.textContent = msgs[0];
      delete el.dataset.bbMeteo;
    }
  }

  document.addEventListener('bb:cp', e => chargerMeteo(e.detail?.cp || ''));
  let memo = '';
  try { memo = localStorage.getItem('bb_cp') || ''; } catch { /* stockage indisponible */ }
  const cpInit = memo || config().cp || '';
  if (cpInit) chargerMeteo(cpInit);
})();

/* ---------- Méga-menu ---------- */
(function megaMenu() {
  const mega = $('#nc-mega');
  const boutons = $$('[data-bb-rayon]');
  if (!mega || !boutons.length) return;
  let ouvert = null;

  function ouvrir(cle) {
    ouvert = cle;
    mega.hidden = false;
    $$('[data-bb-panneau]', mega).forEach(p => { p.hidden = p.dataset.bbPanneau !== cle; });
    boutons.forEach(b => b.setAttribute('aria-expanded', String(b.dataset.bbRayon === cle)));
  }
  function fermer() {
    ouvert = null;
    mega.hidden = true;
    boutons.forEach(b => b.setAttribute('aria-expanded', 'false'));
  }
  boutons.forEach(b => {
    b.addEventListener('pointerenter', e => { if (e.pointerType === 'mouse') ouvrir(b.dataset.bbRayon); });
    b.addEventListener('click', () => (ouvert === b.dataset.bbRayon ? fermer() : ouvrir(b.dataset.bbRayon)));
  });
  entete.addEventListener('mouseleave', fermer);
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape' && ouvert) {
      const b = boutons.find(x => x.dataset.bbRayon === ouvert);
      fermer();
      b?.focus();
    }
  });
  document.addEventListener('click', e => { if (ouvert && !entete.contains(e.target)) fermer(); });
  document.addEventListener('bb:fermer-menus', fermer);
})();

/* ---------- Recherche instantanée (Store API, débounce, clavier) ---------- */
(function recherche() {
  const zone = $('[data-bb-recherche]');
  if (!zone) return;
  const input = $('#bb-recherche', zone);
  const res = $('#bb-recherche-res', zone);
  const titre = $('.nc-search__titre', res);
  const liste = $('.nc-search__liste', res);
  const vide = $('.nc-search__vide', res);
  const fermerBtn = $('.nc-search__fermer', zone);
  const conf = config().recherche || { defaut: [], extras: [] };
  let minuteur = null;
  let controleur = null;
  let defaut = null;
  let sansReouverture = false; // Échap rend le focus au champ sans rouvrir la liste

  const ligne = r => `<a class="nc-res" href="${esc(r.href)}"><span aria-hidden="true" class="nc-res__img ${esc(r.tx)}">${r.image ? `<img class="bb-photo" src="${esc(r.image)}" alt="" loading="lazy" decoding="async">` : ''}</span><span class="nc-res__txt"><strong>${esc(r.name)}</strong><span>${esc(r.cat)}</span></span><strong class="nc-res__prix">${esc(r.from)}</strong></a>`;
  const depuisProduit = p => ({
    name: p.name.replace(/<[^>]*>/g, ''),
    cat: p.extensions?.bb?.rayon || (p.categories?.[0]?.name ?? ''),
    from: p.extensions?.bb?.a_partir || '',
    tx: 'bb-' + (p.extensions?.bb?.texture || 'tx-acc'),
    image: p.extensions?.bb?.image || '',
    href: p.permalink
  });

  function afficher(resultats, q) {
    titre.textContent = q ? resultats.length + ' résultat' + (resultats.length > 1 ? 's' : '') : 'Les plus recherchés';
    liste.innerHTML = resultats.map(ligne).join('');
    vide.hidden = !(q && resultats.length === 0);
  }
  function chargement() { liste.innerHTML = '<span class="bb-cernes" role="img" aria-label="Recherche en cours"></span>'; vide.hidden = true; }

  function ouvrir() {
    document.dispatchEvent(new CustomEvent('bb:fermer-menus'));
    res.hidden = false;
    fermerBtn.hidden = false;
    input.setAttribute('aria-expanded', 'true');
    if (!input.value.trim()) montrerDefaut();
  }
  function fermer(vider) {
    res.hidden = true;
    fermerBtn.hidden = true;
    input.setAttribute('aria-expanded', 'false');
    if (vider) input.value = '';
  }
  async function montrerDefaut() {
    if (defaut) return afficher(defaut, '');
    titre.textContent = 'Les plus recherchés';
    chargement();
    try {
      defaut = (await produitsParIds(conf.defaut || [])).map(depuisProduit);
      if (!input.value.trim()) afficher(defaut, '');
    } catch { liste.innerHTML = ''; }
  }
  async function chercher(brut) {
    const q = norm(brut.trim());
    if (!q) return montrerDefaut();
    controleur?.abort();
    controleur = new AbortController();
    chargement();
    try {
      const produits = (await chercherProduits(brut.trim(), controleur.signal)).map(depuisProduit);
      const extras = (conf.extras || []).filter(r => norm(r.name + ' ' + r.cat).includes(q));
      afficher([...produits, ...extras].slice(0, 6), q);
    } catch (e) {
      if (e.name !== 'AbortError') afficher((conf.extras || []).filter(r => norm(r.name + ' ' + r.cat).includes(q)), q);
    }
  }

  input.addEventListener('focus', () => { if (sansReouverture) sansReouverture = false; else ouvrir(); });
  const rendreFocus = () => { sansReouverture = true; input.focus(); };
  input.addEventListener('input', () => {
    if (res.hidden) ouvrir();
    clearTimeout(minuteur);
    minuteur = setTimeout(() => chercher(input.value), 200);
  });
  fermerBtn.addEventListener('click', () => { fermer(true); rendreFocus(); });
  zone.addEventListener('keydown', e => {
    const liens = $$('.nc-res', liste);
    const idx = liens.indexOf(document.activeElement);
    if (e.key === 'ArrowDown') { e.preventDefault(); if (res.hidden) ouvrir(); (liens[idx + 1] || liens[0])?.focus(); }
    else if (e.key === 'ArrowUp') { e.preventDefault(); if (idx <= 0) input.focus(); else liens[idx - 1].focus(); }
    else if (e.key === 'Escape' && !res.hidden) { e.preventDefault(); fermer(false); rendreFocus(); }
  });
  document.addEventListener('click', e => { if (!zone.contains(e.target)) fermer(false); });
  zone.addEventListener('focusout', e => { if (!zone.contains(e.relatedTarget) && e.relatedTarget) fermer(false); });
})();

/* ---------- Panier : compteur, thermomètre, panier latéral ---------- */
const panneau = $('#bb-panier');
const voile = $('.nc-voile');
const boutonPanier = $('[data-bb-ouvrir-panier]');
let dernierFocus = null;
let panierCharge = false;

function ouvrirPanier() {
  if (!panneau) return;
  document.dispatchEvent(new CustomEvent('bb:fermer-aide'));
  dernierFocus = document.activeElement;
  voile.hidden = false;
  panneau.inert = false;
  panneau.classList.add('est-ouvert'); // visible tout de suite : le focus peut y entrer
  requestAnimationFrame(() => voile.classList.add('est-ouvert'));
  boutonPanier?.setAttribute('aria-expanded', 'true');
  $('.nc-drawer__fermer', panneau)?.focus({ preventScroll: true });
  if (!panierCharge) lirePanier().catch(() => {});
}
function fermerPanier() {
  if (!panneau || !panneau.classList.contains('est-ouvert')) return;
  panneau.classList.remove('est-ouvert');
  voile.classList.remove('est-ouvert');
  panneau.inert = true;
  boutonPanier?.setAttribute('aria-expanded', 'false');
  setTimeout(() => { voile.hidden = true; }, reduireAnimations() ? 0 : 350);
  (dernierFocus || boutonPanier)?.focus();
}
boutonPanier?.addEventListener('click', ouvrirPanier);
$$('[data-bb-fermer-panier]').forEach(el => el.addEventListener('click', fermerPanier));
panneau?.addEventListener('keydown', e => {
  if (e.key === 'Escape') { e.preventDefault(); fermerPanier(); return; }
  if (e.key !== 'Tab') return;
  const f = $$('a[href], button:not([disabled]), input, [tabindex]:not([tabindex="-1"])', panneau).filter(x => x.offsetParent !== null);
  if (!f.length) return;
  if (e.shiftKey && document.activeElement === f[0]) { e.preventDefault(); f[f.length - 1].focus(); }
  else if (!e.shiftKey && document.activeElement === f[f.length - 1]) { e.preventDefault(); f[0].focus(); }
});

function rejouer(el, classe) {
  if (!el || reduireAnimations()) return;
  el.classList.remove(classe);
  void el.offsetWidth; // relance l'animation
  el.classList.add(classe);
}

const montant = (valeur, minor) => Number(valeur || 0) / Math.pow(10, minor ?? 2);

function majPanier({ panier, ajout }) {
  if (!panier) return;
  panierCharge = true;
  const minor = panier.totals?.currency_minor_unit ?? 2;
  const n = panier.items_count ?? 0;
  const bb = panier.extensions?.bb || {};
  const pal = bb.palettes ?? 0;

  // Compteur en coupe de bûche
  $$('[data-bb-compteur]').forEach(el => { el.textContent = n; });
  $$('[data-bb-compteur-texte]').forEach(el => { el.textContent = n; });
  boutonPanier?.setAttribute('aria-label', 'Ouvrir le panier, ' + n + ' articles');

  // Thermomètre
  const th = bb.thermometre;
  const thermo = $('[data-bb-thermo]');
  if (th && thermo) {
    $('.nc-thermo__fill', thermo).style.width = th.pct + '%';
    $('[data-bb-thermo-deg]', thermo).textContent = th.deg;
    $('[data-bb-thermo-txt]', thermo).textContent = th.txt;
    thermo.setAttribute('aria-label', th.label);
  }

  // Lignes du panier latéral
  const lignes = $('[data-bb-lignes]');
  if (lignes) {
    const items = panier.items || [];
    lignes.innerHTML = items.length
      ? items.map(it => {
          const ext = it.extensions?.bb || {};
          const total = montant(it.totals?.line_subtotal, minor) + montant(it.totals?.line_subtotal_tax, minor);
          const fmt = ext.format || (it.variation || []).map(v => v.value).join(' · ');
          return `<div class="nc-ligne"><span aria-hidden="true" class="nc-ligne__img bb-${esc(ext.texture || 'tx-acc')}">${ext.image ? `<img class="bb-photo" src="${esc(ext.image)}" alt="" loading="lazy" decoding="async">` : ''}</span><span class="nc-ligne__txt"><strong>${esc(it.name)}</strong><span>${esc(fmt ? fmt + ' · ' : '')}× ${esc(it.quantity)}</span></span><strong class="nc-ligne__prix">${ext.offert ? 'Offert' : (total ? esc(eur(total)) : '[PRIX]')}</strong></div>`;
        }).join('')
      : `<p class="nc-drawer__vide">Votre panier est vide. <a href="${esc(config().urls.catalogue)}">Voir le catalogue →</a></p>`;
  }
  const sousTotal = montant(panier.totals?.total_items, minor) + montant(panier.totals?.total_items_tax, minor);
  $$('[data-bb-total]').forEach(el => { el.textContent = eur(sousTotal); });
  const reste = 3 - pal;
  $$('[data-bb-pal-msg]').forEach(el => { el.textContent = pal >= 3 ? 'Livraison offerte + allume-feux offerts' : 'Encore ' + reste + ' palette' + (reste > 1 ? 's' : '') + ' pour la livraison offerte'; });
  $$('[data-bb-pal-n]').forEach(el => { el.textContent = Math.min(pal, 3); });
  $$('[data-bb-pal-jauge]').forEach(el => { el.style.width = Math.min(100, Math.round(pal / 3 * 100)) + '%'; });

  // Ajout : bandeau vert, bûche qui tombe, compteur qui rebondit, ouverture du panneau
  if (ajout) {
    const bandeau = $('[data-bb-ajout-bandeau]');
    const nom = ajout.nom || (panier.items || []).find(it => it.id === ajout.id)?.name || 'Produit';
    if (bandeau) { $('[data-bb-ajout-texte]', bandeau).textContent = nom + ' ajouté au panier'; bandeau.hidden = false; }
    rejouer($('.nc-drop'), 'est-tombe');
    rejouer($('[data-bb-compteur]'), 'est-bump');
    ouvrirPanier();
  }
}
document.addEventListener('bb:panier', e => majPanier(e.detail || {}));

// Page servie depuis un cache : on resynchronise si un panier existe (cookie WooCommerce).
if (/(^|;\s*)woocommerce_items_in_cart=/.test(document.cookie)) lirePanier().catch(() => {});

/* ---------- Bouton « Besoin d'aide ? » + assistant ---------- */
(function aide() {
  const bouton = $('[data-bb-aide]');
  const panel = $('#nc-assist');
  if (!bouton || !panel) return;
  const fil = $('[data-bb-fil]', panel);
  const puces = $('[data-bb-puces]', panel);
  const form = $('[data-bb-aide-form]', panel);
  const saisie = $('[data-bb-aide-saisie]', panel);
  const ico = $('[data-bb-aide-ico]', bouton);
  const texte = $('[data-bb-aide-texte]', bouton);
  const icones = { ouvrir: ico.innerHTML, fermer: ico.innerHTML.replace(/<path d="[^"]*"/, '<path d="M6 6l12 12M18 6L6 18"') };
  let ouvert = false;
  let minuteur = null;

  const assistant = creerAssistant({
    repondre(txt, liens) {
      const ecrit = document.createElement('div');
      ecrit.className = 'nc-ecrit';
      ecrit.setAttribute('aria-label', 'L\'assistant écrit');
      ecrit.innerHTML = '<span></span><span></span><span></span>';
      fil.appendChild(ecrit);
      defiler();
      clearTimeout(minuteur);
      minuteur = setTimeout(() => {
        ecrit.remove();
        ajouterMessage('bot', txt, liens);
        dessinerPuces();
      }, reduireAnimations() ? 0 : 650);
    }
  });

  function defiler() { fil.scrollTop = fil.scrollHeight; }
  function ajouterMessage(de, txt, liens = []) {
    const m = document.createElement('div');
    m.className = 'nc-msg' + (de === 'moi' ? ' nc-msg--moi' : ' nc-msg--bot');
    m.innerHTML = `<div class="nc-msg__bulle">${esc(txt)}</div>` + (liens.length
      ? `<div class="nc-msg__liens">${liens.map(l => `<a href="${esc(l.href)}"${l.target === '_blank' ? ' target="_blank" rel="noopener"' : ''}>${esc(l.label)} →</a>`).join('')}</div>`
      : '');
    fil.appendChild(m);
    defiler();
  }
  function dessinerPuces() {
    const liste = assistant.modeCodePostal ? PUCES_CP : PUCES;
    puces.innerHTML = liste.map(p => `<button type="button" class="nc-chip">${esc(p)}</button>`).join('');
    saisie.placeholder = assistant.modeCodePostal ? 'Votre code postal' : 'Posez votre question…';
  }
  function demander(txt) {
    if (!txt.trim()) return;
    ajouterMessage('moi', txt);
    saisie.value = '';
    assistant.demander(txt);
  }
  function basculer(etat) {
    ouvert = etat ?? !ouvert;
    if (ouvert) fermerPanier();
    panel.classList.toggle('est-ouvert', ouvert);
    panel.inert = !ouvert;
    bouton.setAttribute('aria-expanded', String(ouvert));
    bouton.setAttribute('aria-label', ouvert ? 'Fermer l\'aide' : 'Besoin d\'aide ? Assistant, WhatsApp, téléphone');
    texte.textContent = ouvert ? 'Fermer' : 'Besoin d\'aide ?';
    ico.innerHTML = ouvert ? icones.fermer : icones.ouvrir;
    if (ouvert) saisie.focus({ preventScroll: true });
  }

  dessinerPuces();
  bouton.addEventListener('click', () => basculer());
  $('[data-bb-aide-fermer]', panel).addEventListener('click', () => { basculer(false); bouton.focus(); });
  puces.addEventListener('click', e => { const b = e.target.closest('.nc-chip'); if (b) demander(b.textContent); });
  form.addEventListener('submit', e => { e.preventDefault(); demander(saisie.value); });
  panel.addEventListener('keydown', e => { if (e.key === 'Escape') { basculer(false); bouton.focus(); } });
  document.addEventListener('bb:fermer-aide', () => { if (ouvert) basculer(false); });
})();
