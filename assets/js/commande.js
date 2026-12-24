// Tunnel, étapes 2 à 4 (Coordonnées, Livraison, Paiement) sur le formulaire WooCommerce classique.
import { $, $$, nettoyerTexte } from './commande/dom.js';
import { creerNavigation, lireEtapeSauvee } from './commande/etapes.js';
import { lierCorrectionSaisie, verifierCoordonnees } from './commande/validation.js';
import { creerGestionErreurs } from './commande/erreurs.js';

const form = $('[data-bb-commande]');

if (form) {
  const panneaux = $$('[data-bb-panneau]', form);
  const btnSuivant = $('[data-bb-suivant]', form);
  const btnRetour = $('[data-bb-retour]', form);
  const nav = $('[data-bb-etapes]');

  form.classList.add('est-par-etapes');

  lierCorrectionSaisie(panneaux[0]);
  if (panneaux[2]) lierCorrectionSaisie(panneaux[2]);

  const { aller, getEtape } = creerNavigation({
    form,
    panneaux,
    nav,
    btnSuivant,
    btnRetour,
    onAvantSuivant: etape => (etape === 1 ? verifierCoordonnees(form, panneaux[0]) : true),
  });

  const { afficherChargement, effacerEchecPaiement, traiterErreurCheckout } = creerGestionErreurs({
    form,
    panneaux,
    aller,
  });

  /* ---------- Accès difficile : option confort conseillée ---------- */
  $$('[data-bb-acces]', form).forEach(r => {
    r.addEventListener('change', () => {
      if (r.value !== 'difficile' || !r.checked) return;
      const confort = $('[data-bb-option-cachee="confort"]', form);
      if (confort && confort.value !== '1') {
        confort.value = '1';
        document.body.dispatchEvent(new Event('update_checkout'));
      }
    });
  });

  /* ---------- Récapitulatif remis à jour par WooCommerce : zone, délai ---------- */
  function lireZone() {
    const t = $('.woocommerce-checkout-review-order-table', form);
    if (!t) return;
    $('[data-bb-liv-zone]', form).textContent = t.dataset.bbZoneNom || 'Zone à déterminer';
    $('[data-bb-liv-delai]', form).textContent = t.dataset.bbZoneDelai || '—';
  }
  new MutationObserver(lireZone).observe($('#order_review', form), { childList: true, subtree: true });

  /* ---------- Choix du moyen de paiement ---------- */
  form.addEventListener('click', e => {
    const bascule = e.target.closest('[data-bb-choisir-virement]', form);
    if (!bascule) return;
    const radio = $('#payment_method_bacs', form);
    if (!radio) return;
    radio.checked = true;
    radio.dispatchEvent(new Event('change', { bubbles: true }));
    $('label[for="payment_method_bacs"]', form)?.focus();
  });

  /* ---------- Validation des CGV avant soumission finale ---------- */
  form.addEventListener('click', e => {
    const btn = e.target.closest('#place_order');
    if (!btn || getEtape() !== 3) return;
    const cgv = $('#terms', form);
    if (cgv && !cgv.checked) return;
    effacerEchecPaiement();
    afficherChargement();
  });

  form.addEventListener('change', e => {
    if (e.target.id === 'terms') {
      $('.tu-case--cgv', form)?.classList.toggle('est-invalide', !e.target.checked);
    }
  });

  lireZone();
  const erreurInitiale = $$('.woocommerce-notices-wrapper .woocommerce-error, .woocommerce-notices-wrapper .woocommerce-NoticeGroup-checkout, form.checkout .woocommerce-NoticeGroup-checkout, form.checkout .woocommerce-error')
    .find(el => !el.closest('.tu-paiement-echec') && nettoyerTexte(el.textContent));
  if (erreurInitiale) {
    traiterErreurCheckout({ conteneur: erreurInitiale });
  } else {
    aller(lireEtapeSauvee(), { focus: false });
  }
}
