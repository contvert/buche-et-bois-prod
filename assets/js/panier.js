// Tunnel, étape 1 — Panier (ChantierCCommande, « 1 PANIER ») : quantités, suppression, « +1 palette »,
// code postal / Belgique, options de livraison. Tout passe par la Store API ; le récapitulatif
// (extension bb.recap, calculé par le serveur) est redessiné après chaque réponse.
import { esc } from './lib/config.js';
import { modifier, retirer, majDestination, majExtension, appliquerCodePromo, retirerCodePromo, lirePanier } from './lib/panier.js';

const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
const racine = $('[data-bb-tunnel-panier]');

if (racine) {
  const conteneur = $('[data-bb-lignes]', racine);
  const modele = $('[data-bb-modele-ligne]', racine);
  const champCp = $('[data-bb-cp]', racine);
  const btnBe = $('[data-bb-be]', racine);
  const passer = $('[data-bb-passer]', racine);
  const bloque = $('[data-bb-bloque]', racine);
  let recap = null;

  /* ---------- Rendu à partir du panier renvoyé par la Store API ---------- */
  function rendre(panier) {
    recap = panier?.extensions?.bb?.recap;
    if (!recap) return;
    const vide = recap.lignes.length === 0;
    $('[data-bb-vide]', racine).hidden = !vide;
    conteneur.hidden = vide;

    // Lignes : on réutilise les éléments existants, on crée ou retire le reste.
    const existantes = new Map($$('[data-bb-ligne]', conteneur).map(el => [el.dataset.bbLigne, el]));
    recap.lignes.forEach(l => {
      let el = existantes.get(l.cle);
      if (!el) { el = modele.content.firstElementChild.cloneNode(true); el.dataset.bbLigne = l.cle; }
      existantes.delete(l.cle);
      $('[data-bb-l-tx]', el).className = 'tu-ligne__img ' + l.tx;
      const img = $('[data-bb-l-img]', el);
      if (img) {
        if (l.image) { img.src = l.image; img.hidden = false; }
        else { img.removeAttribute('src'); img.hidden = true; }
      }
      $('[data-bb-l-nom]', el).textContent = l.name;
      $('[data-bb-l-fmt]', el).textContent = [l.fmt, l.unit_l + ' l\'unité'].filter(Boolean).join(' · ');
      $('[data-bb-l-pal]', el).hidden = !l.pal;
      $('[data-bb-l-q]', el).textContent = l.q;
      $('[data-bb-l-total]', el).textContent = l.total_l;
      $('[data-bb-l-moins]', el).setAttribute('aria-label', 'Retirer une unité de ' + l.name);
      $('[data-bb-l-plus]', el).setAttribute('aria-label', 'Ajouter une unité de ' + l.name);
      $('[data-bb-l-suppr]', el).setAttribute('aria-label', 'Supprimer ' + l.name);
      el.classList.remove('est-occupee');
      conteneur.appendChild(el);
    });
    existantes.forEach(el => el.remove());

    // Proposition « +1 palette »
    const pal = recap.palettes;
    $('[data-bb-upsell]', racine).hidden = !(pal > 0 && pal < 3);
    if (pal < 3) $('[data-bb-upsell-t]', racine).textContent = `Plus que ${3 - pal} palette${3 - pal > 1 ? 's' : ''} pour la livraison offerte`;

    // Zone, refus, options (rangement et express : zones 1 et 2 seulement)
    $('[data-bb-zone]', racine).hidden = !recap.zone;
    $('[data-bb-zone-nom]', racine).textContent = recap.nom_zone || '';
    $('[data-bb-zone-delai]', racine).textContent = recap.delai || '';
    const refus = $('[data-bb-refus]', racine);
    refus.hidden = !recap.message;
    refus.textContent = recap.message || '';
    $$('[data-bb-option]', racine).forEach(cb => {
      const k = cb.dataset.bbOption;
      const indispo = k !== 'confort' && !recap.proche;
      cb.disabled = indispo;
      cb.checked = !!recap.options?.[k] && !indispo;
      const label = cb.closest('.tu-option');
      label.classList.toggle('est-indisponible', indispo);
      label.classList.toggle('est-choisie', cb.checked);
    });

    // Codes promo appliqués
    const promoTags = $('[data-bb-promo-tags]', racine);
    if (promoTags) {
      const coupons = Array.isArray(recap.coupons) ? recap.coupons : [];
      promoTags.hidden = coupons.length === 0;
      promoTags.innerHTML = coupons.map(c => `<span class="tu-promo__tag"><span class="tu-mono">${esc(c.code)}</span> <span>(${esc(c.remise_l)})</span><button type="button" class="tu-promo__retirer" data-bb-promo-retirer="${esc(c.code_brut)}" aria-label="Retirer le code promo ${esc(c.code)}">×</button></span>`).join('');
    }

    // Récapitulatif
    const r = $('[data-bb-recap]');
    $('[data-bb-recap-lignes]', r).innerHTML = recap.lignes.map(l => `<div class="tu-recap__ligne"><span>${esc(l.q)} × ${esc(l.name)}<span class="tu-recap__fmt">${esc(l.fmt)}</span></span><strong>${esc(l.total_l)}</strong></div>`).join('');
    $('[data-bb-recap-palmsg]', r).textContent = pal >= 3 ? 'Livraison offerte !' : `Encore ${3 - pal} palette${3 - pal > 1 ? 's' : ''} pour la livraison offerte`;
    $('[data-bb-recap-paln]', r).textContent = Math.min(pal, 3);
    $('[data-bb-recap-jauge]', r).style.width = Math.min(100, Math.round(pal / 3 * 100)) + '%';
    $('[data-bb-recap-rows]', r).innerHTML = recap.rows.map(x => `<div class="tu-recap__row"><span>${esc(x.a)}</span><span class="${x.st ? 'est-' + esc(x.st) : ''}">${esc(x.b)}</span></div>`).join('');
    $('[data-bb-recap-total]', r).textContent = recap.total_l;

    // « Passer commande » : il faut des articles et une zone livrée.
    const pret = !vide && !!recap.zone;
    if (pret) { passer.removeAttribute('aria-disabled'); bloque.hidden = true; } else passer.setAttribute('aria-disabled', 'true');
  }

  async function action(promesse, ligne) {
    if (ligne) ligne.classList.add('est-occupee');
    try { rendre(await promesse); }
    catch (e) {
      // Ligne déjà retirée (double clic, autre onglet) : on relit simplement le panier, sans alerte.
      if (!/invalid_key/.test(e.donnees?.code || '')) {
        console.error(e);
        bloque.textContent = 'La mise à jour n\'a pas abouti. Réessayez ou appelez-nous.';
        bloque.hidden = false;
      }
      lirePanier().then(rendre).catch(() => {});
    }
  }

  /* ---------- Lignes : − / + / supprimer ---------- */
  conteneur.addEventListener('click', e => {
    const el = e.target.closest('[data-bb-ligne]');
    if (!el) return;
    const cle = el.dataset.bbLigne;
    const q = Number($('[data-bb-l-q]', el).textContent);
    if (e.target.closest('[data-bb-l-plus]')) action(modifier(cle, q + 1), el);
    else if (e.target.closest('[data-bb-l-moins]')) action(q > 1 ? modifier(cle, q - 1) : retirer(cle), el);
    else if (e.target.closest('[data-bb-l-suppr]')) action(retirer(cle), el);
  });

  // +1 palette : on ajoute une unité à la première ligne palette (maquette).
  $('[data-bb-upsell-ajout]', racine).addEventListener('click', () => {
    const l = recap?.lignes.find(x => x.pal);
    if (l) action(modifier(l.cle, l.q + 1));
  });

  /* ---------- Où livrer ? ---------- */
  let minuteur = null;
  const pays = () => (btnBe.getAttribute('aria-pressed') === 'true' ? 'BE' : 'FR');
  function envoyerCp() {
    const cp = champCp.value;
    const complet = pays() === 'BE' ? /^\d{4}$/.test(cp) : /^\d{5}$/.test(cp);
    if (!complet && !/^20/.test(cp)) return;
    try { if (pays() === 'FR' && cp.length === 5) { localStorage.setItem('bb_cp', cp); document.dispatchEvent(new CustomEvent('bb:cp', { detail: { cp } })); } } catch { /* rien */ }
    action(majDestination(cp, pays()));
  }
  champCp.addEventListener('input', () => {
    champCp.value = champCp.value.replace(/\D/g, '').slice(0, 5);
    clearTimeout(minuteur);
    minuteur = setTimeout(envoyerCp, 350);
  });
  btnBe.addEventListener('click', () => {
    btnBe.setAttribute('aria-pressed', String(pays() !== 'BE'));
    if (champCp.value) envoyerCp();
  });
  $$('[data-bb-option]', racine).forEach(cb => cb.addEventListener('change', () => {
    const donnees = {};
    $$('[data-bb-option]', racine).forEach(x => { donnees[x.dataset.bbOption] = x.checked; });
    action(majExtension('bb-livraison', donnees));
  }));

  passer.addEventListener('click', e => {
    if (passer.getAttribute('aria-disabled') !== 'true') return;
    e.preventDefault();
    bloque.textContent = !recap || recap.lignes.length === 0 ? 'Le bûcher est vide : ajoutez un produit pour commander.' : (recap.message || 'Indiquez votre code postal pour connaître votre livraison.');
    bloque.hidden = false;
    if (recap && recap.lignes.length) champCp.focus();
  });

  // Code promo (appliquer / retirer)
  const promoBox = $('[data-bb-promo]', racine);
  if (promoBox) {
    const promoForm = $('[data-bb-promo-form]', promoBox);
    const promoInput = $('[data-bb-promo-input]', promoBox);
    const promoMsg = $('[data-bb-promo-msg]', promoBox);
    const promoBtn = $('button[type="submit"]', promoForm);
    const nettoyerMsg = txt => {
      const tmp = document.createElement('div');
      tmp.innerHTML = String(txt || '');
      return (tmp.textContent || tmp.innerText || '').replace(/\s+/g, ' ').trim();
    };
    const afficherMsgPromo = (txt, err = false) => {
      if (!promoMsg) return;
      promoMsg.textContent = txt;
      promoMsg.classList.toggle('est-erreur', err);
      promoMsg.classList.toggle('bb-givre', err);
      promoMsg.hidden = !txt;
    };
    promoForm?.addEventListener('submit', async e => {
      e.preventDefault();
      const code = (promoInput?.value || '').trim();
      if (!code) { promoInput?.focus(); return; }
      if (promoBtn) promoBtn.disabled = true;
      afficherMsgPromo('');
      try {
        rendre(await appliquerCodePromo(code));
        if (promoInput) promoInput.value = '';
        afficherMsgPromo(`Code « ${code.toUpperCase()} » appliqué.`);
      } catch (err) {
        afficherMsgPromo(nettoyerMsg(err?.message) || 'Code promo invalide ou expiré.', true);
      } finally {
        if (promoBtn) promoBtn.disabled = false;
      }
    });
    promoBox.addEventListener('click', async e => {
      const btn = e.target.closest('[data-bb-promo-retirer]');
      if (!btn) return;
      const code = btn.dataset.bbPromoRetirer;
      if (!code) return;
      btn.disabled = true;
      afficherMsgPromo('');
      try {
        rendre(await retirerCodePromo(code));
        afficherMsgPromo(`Code « ${code.toUpperCase()} » retiré.`);
      } catch (err) {
        afficherMsgPromo(nettoyerMsg(err?.message) || 'Impossible de retirer ce code promo.', true);
      } finally {
        btn.disabled = false;
      }
    });
  }

  // Code postal déjà saisi ailleurs sur le site (accueil, fiche) : repris s'il manque ici.
  try {
    const memo = localStorage.getItem('bb_cp');
    if (!champCp.value && memo) { champCp.value = memo; envoyerCp(); }
  } catch { /* rien */ }
}
