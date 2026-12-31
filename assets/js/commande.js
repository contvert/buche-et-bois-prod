// Tunnel simplifié — Page commande en une seule vue (conserve les modules prod validation/erreurs/bascule virement).
import { $, $$, nettoyerTexte } from './commande/dom.js';
import { lierCorrectionSaisie, verifierCoordonnees } from './commande/validation.js';
import { creerGestionErreurs } from './commande/erreurs.js';
import { reduireAnimations } from './lib/config.js';

const form = $('[data-bb-commande]');

if (form) {
  const panneaux = $$('[data-bb-panneau]', form);
  const panneauCoord = panneaux[0];
  const panneauPaiement = panneaux[panneaux.length - 1];

  // Mode page unique : tous les panneaux restent toujours visibles.
  panneaux.forEach(p => { p.hidden = false; });

  if (panneauCoord) lierCorrectionSaisie(panneauCoord);
  if (panneauPaiement && panneauPaiement !== panneauCoord) lierCorrectionSaisie(panneauPaiement);

  // Case « Créer mon espace client » décochée par défaut : afficher/masquer les champs éventuels.
  const chkCompte = $('#createaccount', form);
  const blocCompte = $('.create-account', form);
  if (chkCompte && blocCompte) {
    const syncCompte = () => { blocCompte.hidden = !chkCompte.checked; };
    chkCompte.addEventListener('change', syncCompte);
    syncCompte();
  }

  // En page unique, aller(cible) ne masque jamais de panneau : il scrolle simplement vers la section concernée.
  const aller = (cible, { focus = false } = {}) => {
    const cibleEl = panneaux[(cible || 1) - 1] || panneauCoord || form;
    if (cibleEl && focus) {
      const haut = Math.max(0, cibleEl.getBoundingClientRect().top + window.scrollY - 24);
      window.scrollTo({ top: haut, behavior: reduireAnimations() ? 'auto' : 'smooth' });
    }
  };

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

  /* ---------- Récapitulatif remis à jour par WooCommerce ---------- */
  function lireZone() {
    const t = $('.woocommerce-checkout-review-order-table', form);
    if (!t) return;
    const delaiEl = $('[data-bb-liv-delai]', form);
    if (delaiEl) delaiEl.textContent = t.dataset.bbZoneDelai || '3 à 5 jours max';
  }
  const orderReview = $('#order_review', form);
  if (orderReview) new MutationObserver(lireZone).observe(orderReview, { childList: true, subtree: true });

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

  /* ---------- Validation coordonnées + CGV avant soumission ---------- */
  form.addEventListener('click', e => {
    const btn = e.target.closest('#place_order');
    if (!btn) return;
    if (panneauCoord && !verifierCoordonnees(form, panneauCoord)) {
      e.preventDefault();
      return;
    }
    const cgv = $('#terms', form);
    if (cgv && !cgv.checked) {
      $('.tu-case--cgv', form)?.classList.add('est-invalide');
      return;
    }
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
  }
}
