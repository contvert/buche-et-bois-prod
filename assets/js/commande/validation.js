import { $, $$, message } from './dom.js';

/**
 * Vérifie les champs obligatoires de l'étape Coordonnées.
 */
export function verifierCoordonnees(form, panneau) {
  let premier = null;
  $$('.validate-required', panneau).forEach(row => {
    const champ = $('input, select, textarea', row);
    if (!champ || champ.type === 'hidden') return;
    const v = champ.value.trim();
    let erreur = '';
    if (!v) erreur = 'Champ requis';
    else if (champ.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) erreur = 'Adresse e-mail incomplète';
    else if (champ.type === 'tel' && v.replace(/\D/g, '').length < 9) erreur = 'Numéro incomplet';
    else if (champ.name === 'billing_postcode' && !/^\d{4,5}$/.test(v)) erreur = 'Code postal incomplet';

    row.classList.toggle('woocommerce-invalid', !!erreur);
    champ.setAttribute('aria-invalid', String(!!erreur));
    message(row, erreur);
    if (erreur && !premier) premier = champ;
  });
  $('[data-bb-erreur]', form).hidden = !premier;
  if (premier) premier.focus();
  return !premier;
}

/**
 * Efface l'erreur visuelle dès que l'utilisateur modifie un champ invalide.
 */
export function lierCorrectionSaisie(conteneur) {
  conteneur.addEventListener('input', e => {
    const row = e.target.closest('.validate-required');
    if (row && row.classList.contains('woocommerce-invalid') && e.target.value.trim()) {
      row.classList.remove('woocommerce-invalid');
      e.target.setAttribute('aria-invalid', 'false');
      message(row, '');
    }
  });
}
