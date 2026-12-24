import { reduireAnimations } from '../lib/config.js';
import { $, $$, nettoyerTexte } from './dom.js';

const REGEX_TRADUCTIONS = [
  [/insufficient[_\s-]*funds/i, 'Fonds insuffisants sur votre carte bancaire.'],
  [/expired[_\s-]*card|card has expired/i, 'Votre carte bancaire est expirée.'],
  [/incorrect[_\s-]*cvc|invalid[_\s-]*cvc|incomplete[_\s-]*cvc|security code is invalid|security code is incomplete/i, 'Le code de sécurité (CVV / CVC) de la carte est incorrect ou incomplet.'],
  [/incorrect[_\s-]*number|invalid[_\s-]*number|incomplete[_\s-]*number|card number is invalid|card number is incomplete/i, 'Le numéro de carte bancaire est incorrect ou incomplet.'],
  [/invalid[_\s-]*expiry|incomplete[_\s-]*expiry|expiration date is incomplete|expiration year is in the past/i, 'La date d’expiration de la carte est invalide ou incomplète.'],
  [/authentication[_\s-]*required|payment[_\s-]*intent[_\s-]*authentication[_\s-]*failure|3d\s*secure|unable to authenticate/i, 'L’authentification 3D Secure n’a pas abouti ou a été annulée.'],
  [/do[_\s-]*not[_\s-]*honor/i, 'Transaction refusée par votre banque sans motif détaillé (contactez votre banque ou essayez une autre carte).'],
  [/lost[_\s-]*card|stolen[_\s-]*card|fraudulent|pickup[_\s-]*card|restricted[_\s-]*card/i, 'Votre banque a bloqué cette carte pour raison de sécurité.'],
  [/withdrawal[_\s-]*count[_\s-]*limit[_\s-]*exceeded|card[_\s-]*velocity[_\s-]*exceeded/i, 'Plafond ou nombre de paiements autorisés sur votre carte dépassé.'],
  [/transaction[_\s-]*not[_\s-]*allowed|card[_\s-]*not[_\s-]*supported/i, 'Ce type de carte ou d’opération n’est pas autorisé pour ce paiement.'],
  [/currency[_\s-]*not[_\s-]*supported/i, 'Votre carte ne prend pas en charge les paiements en euros (EUR).'],
  [/processing[_\s-]*error|try[_\s-]*again[_\s-]*later/i, 'Erreur temporaire lors du traitement par la banque. Réessayez dans un instant.'],
  [/incorrect[_\s-]*zip|postal[_\s-]*code[_\s-]*invalid/i, 'Le code postal associé à votre carte bancaire ne correspond pas.'],
  [/generic[_\s-]*decline|your card was declined|card[_\s-]*declined/i, 'La carte a été refusée par votre banque (vérifiez vos plafonds ou utilisez un autre moyen de paiement).'],
  [/unknown error|error processing your payment|an error occurred while processing/i, 'Le paiement n’a pas pu être validé. Vérifiez vos informations et réessayez.'],
];

function traduireRaisonPaiement(texte) {
  const propre = nettoyerTexte(texte);
  if (!propre) return '';
  for (const [motif, traduction] of REGEX_TRADUCTIONS) {
    if (motif.test(propre)) return traduction;
  }
  return propre;
}

function extraireMessagesErreur(conteneur, htmlBrut = '') {
  const trouves = [];
  const ajouter = val => {
    const trad = traduireRaisonPaiement(val);
    if (trad && !trouves.includes(trad)) trouves.push(trad);
  };

  if (conteneur) {
    const items = $$('.woocommerce-error li, li', conteneur);
    if (items.length) {
      items.forEach(li => ajouter(li.textContent));
    } else {
      const blocs = $$('.woocommerce-error, .wc-block-components-notice-banner__content, #wc-stripe-upe-errors, .stripe-source-errors', conteneur)
        .filter(el => !el.closest('.tu-paiement-echec'));
      if (blocs.length) blocs.forEach(b => ajouter(b.textContent));
      else if (!conteneur.closest('.tu-paiement-echec')) ajouter(conteneur.textContent);
    }
  }

  if (!trouves.length && htmlBrut) {
    const tmp = document.createElement('div');
    tmp.innerHTML = String(htmlBrut);
    const items = $$('li', tmp);
    if (items.length) items.forEach(li => ajouter(li.textContent));
    else ajouter(tmp.textContent);
  }

  return trouves;
}

/**
 * Gère l'écran de chargement, les erreurs serveur WooCommerce et les notifications.
 */
export function creerGestionErreurs({ form, panneaux, aller }) {
  const charge = $('[data-bb-paiement-charge]', form);
  const chargeTitre = $('[data-bb-charge-titre]', form);
  const chargeTexte = $('[data-bb-charge-texte]', form);
  let libelleBouton = '';
  let avaitProcessing = false;
  let minuteurSecurite = 0;
  let renduEnCours = false;
  let dernierRenduErreur = 0;

  function effacerEchecPaiement() {
    renduEnCours = true;
    try {
      $$('.tu-paiement-echec', form).forEach(el => el.remove());
      $$('.woocommerce-notices-wrapper').forEach(wrap => {
        $$('.woocommerce-NoticeGroup-checkout, .woocommerce-error, .wc-block-components-notices', wrap).forEach(el => el.remove());
      });
      $$('.woocommerce-NoticeGroup-checkout, .woocommerce-error, .wc-block-components-notices', form)
        .filter(el => !el.closest('.tu-paiement-echec'))
        .forEach(el => el.remove());
    } finally {
      renduEnCours = false;
    }
  }

  function masquerChargement() {
    clearTimeout(minuteurSecurite);
    minuteurSecurite = 0;
    avaitProcessing = false;
    form.classList.remove('est-validation-en-cours');
    if (charge) charge.hidden = true;
    const btn = $('#place_order', form);
    if (btn) {
      btn.classList.remove('est-en-cours');
      btn.setAttribute('aria-busy', 'false');
      if (libelleBouton) {
        btn.textContent = libelleBouton;
        libelleBouton = '';
      }
    }
  }

  function afficherChargement() {
    if (!charge) return;
    const cgv = $('#terms', form);
    if (cgv && !cgv.checked) return;
    if (chargeTitre) chargeTitre.textContent = 'Enregistrement de votre commande…';
    if (chargeTexte) chargeTexte.textContent = 'Nous finalisons l’enregistrement de votre commande.';
    form.classList.add('est-validation-en-cours');
    charge.hidden = false;

    const btn = $('#place_order', form);
    if (btn) {
      if (!libelleBouton && !btn.classList.contains('est-en-cours')) {
        libelleBouton = btn.textContent;
      }
      btn.classList.add('est-en-cours');
      btn.setAttribute('aria-busy', 'true');
      btn.textContent = 'Validation en cours…';
    }

    clearTimeout(minuteurSecurite);
    minuteurSecurite = window.setTimeout(() => {
      if (!form.classList.contains('processing') && !$('.blockUI.blockOverlay')) {
        masquerChargement();
      }
    }, 2500);
  }

  function afficherEchecPaiement(raisons, cible = 3) {
    masquerChargement();
    const motifs = (Array.isArray(raisons) ? raisons : [raisons])
      .map(traduireRaisonPaiement)
      .filter(Boolean);
    if (!motifs.length) {
      motifs.push('Impossible de valider la commande. Vérifiez vos informations et réessayez.');
    }

    renduEnCours = true;
    let banniere;
    try {
      effacerEchecPaiement();
      banniere = document.createElement('div');
      banniere.className = 'bb-givre tu-paiement-echec';
      banniere.setAttribute('role', 'alert');
      banniere.setAttribute('aria-live', 'assertive');
      banniere.setAttribute('tabindex', '-1');

      const titre = document.createElement('strong');
      titre.className = 'tu-paiement-echec__titre';
      titre.textContent = 'Impossible de valider la commande';
      banniere.appendChild(titre);

      if (motifs.length === 1) {
        const p = document.createElement('p');
        p.className = 'tu-paiement-echec__raison';
        const lib = document.createElement('strong');
        lib.textContent = 'Raison : ';
        p.append(lib, document.createTextNode(motifs[0]));
        banniere.appendChild(p);
      } else {
        const ul = document.createElement('ul');
        ul.className = 'tu-paiement-echec__liste';
        motifs.forEach(m => {
          const li = document.createElement('li');
          li.textContent = m;
          ul.appendChild(li);
        });
        banniere.appendChild(ul);
      }

      const panneau = panneaux[cible - 1] || panneaux[panneaux.length - 1];
      panneau.prepend(banniere);
      dernierRenduErreur = Date.now();
    } finally {
      renduEnCours = false;
    }

    aller(cible, { focus: false, animer: false });
    window.jQuery?.('html, body').stop(true);
    requestAnimationFrame(() => {
      if (!banniere) return;
      const haut = Math.max(0, banniere.getBoundingClientRect().top + window.scrollY - 24);
      window.scrollTo({ top: haut, behavior: reduireAnimations() ? 'auto' : 'smooth' });
      banniere.focus({ preventScroll: true });
    });
  }

  function traiterErreurCheckout({ conteneur = null, htmlBrut = '' } = {}) {
    masquerChargement();
    const cibleIds = conteneur ? $$('[data-id]', conteneur).map(el => el.dataset.id) : [];
    let cible = 3;
    for (const id of cibleIds) {
      const champ = form.querySelector(`[name="${CSS.escape(id)}"]`);
      const row = champ?.closest('.form-row');
      if (row) row.classList.add('woocommerce-invalid');
      if (champ) champ.setAttribute('aria-invalid', 'true');
      const panneau = champ?.closest('[data-bb-panneau]');
      if (panneau) cible = Math.min(cible, Number(panneau.dataset.bbPanneau));
    }
    if (cibleIds.includes('terms') || ($('#terms', form)?.checked === false && /conditions générales|cgv/i.test(conteneur?.textContent || htmlBrut || ''))) {
      $('.tu-case--cgv', form)?.classList.add('est-invalide');
    }
    afficherEchecPaiement(extraireMessagesErreur(conteneur, htmlBrut), cible);
  }

  function inspecterConteneurErreurs(racine) {
    if (renduEnCours || !racine) return;
    const groupe = $('.woocommerce-NoticeGroup-checkout, .woocommerce-error, .wc-block-components-notices', racine);
    if (groupe && !groupe.closest('.tu-paiement-echec') && nettoyerTexte(groupe.textContent)) {
      traiterErreurCheckout({ conteneur: groupe });
    }
  }

  new MutationObserver(() => {
    const estProcessing = form.classList.contains('processing');
    if (estProcessing && !avaitProcessing) {
      avaitProcessing = true;
      afficherChargement();
    } else if (!estProcessing && avaitProcessing) {
      masquerChargement();
    }
  }).observe(form, { attributes: true, attributeFilter: ['class'] });

  window.addEventListener('pageshow', masquerChargement);

  new MutationObserver(() => inspecterConteneurErreurs(form)).observe(form, { childList: true, subtree: true });
  $$('.woocommerce-notices-wrapper').forEach(wrapper => {
    new MutationObserver(() => inspecterConteneurErreurs(wrapper)).observe(wrapper, { childList: true, subtree: true });
  });

  if (window.jQuery) {
    const $body = window.jQuery(document.body);
    $body.on('checkout_error', (_ev, errorMessage) => {
      masquerChargement();
      window.setTimeout(() => {
        if (renduEnCours) return;
        const existant = $('.tu-paiement-echec', form);
        if (existant && Date.now() - dernierRenduErreur < 1500) return;
        const wrap = $('.woocommerce-notices-wrapper');
        const source = $('.woocommerce-NoticeGroup-checkout, .woocommerce-error, .wc-block-components-notices', wrap || document)
          || $('.woocommerce-NoticeGroup-checkout, .woocommerce-error', form);
        traiterErreurCheckout({
          conteneur: source && !source.closest('.tu-paiement-echec') ? source : null,
          htmlBrut: typeof errorMessage === 'string' ? errorMessage : '',
        });
      }, 0);
    });
    $body.on('updated_checkout', () => {
      if (!form.classList.contains('processing')) masquerChargement();
    });
  }

  return { afficherChargement, effacerEchecPaiement, traiterErreurCheckout };
}
