// Assistant guidé (sans IA) — aligné sur les nouveaux tarifs, livraison unique 20 €, délai 3 à 5 jours max,
// garantie Satisfait ou remboursé et moyens de paiement.
import { config } from './config.js';

export const PUCES = ['Prix de livraison', 'Délais', 'Quel combustible ?', 'Sec ou extra sec ?', 'Suivre ma commande', 'Garantie', 'Parler à un conseiller'];
export const PUCES_CP = ['75001', '69001', '02870'];

function estRefuse(cp) {
  const brut = String(cp || '').trim().toUpperCase();
  if (brut.startsWith('2A') || brut.startsWith('2B')) return true;
  const dep = brut.replace(/\D/g, '').slice(0, 2);
  return dep === '20' || dep === '97' || dep === '98';
}

export function creerAssistant({ repondre }) {
  const etat = { mode: null };
  const u = config().urls;
  const wa = config().whatsapp;
  const tel = 'tel:' + (config().telephone || '');
  const telAff = config().telAffiche || '';
  const L = (label, href, target) => ({ label, href, target: target || '_self' });
  const dire = (texte, liens) => repondre(texte, liens || []);

  function answer(raw) {
    const t = raw.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
    const cp = (raw.match(/\b(?:2[AB]\d{3}|\d{4,5})\b/i) || [])[0];
    if (cp || (etat.mode === 'cp' && /\d{2}/.test(raw))) {
      const c = cp || raw.replace(/[^0-9ABab]/g, '').slice(0, 5);
      etat.mode = null;
      if (estRefuse(c)) {
        return dire('Désolé, nous ne livrons pas la Corse ni l’outre-mer. Nous livrons toute la France métropolitaine et la Belgique au tarif unique de 20 €.');
      }
      return dire('Livraison unique : 20 € partout en France métropolitaine (hors Corse) & Belgique.\nDélai garanti : livré en 3 à 5 jours maximum.\nPrise de RDV téléphonique avant livraison.', [L('Tout sur la livraison', u.livraison), L('Voir le catalogue', u.catalogue)]);
    }
    const has = (...k) => k.some(w => t.includes(w));
    if (has('humain', 'conseiller', 'appeler', 'parler', 'whatsapp', 'telephone')) return dire('Un conseiller vous répond sur WhatsApp ou au ' + telAff + '.', [L('Écrire sur WhatsApp', wa, '_blank'), L('Appeler le ' + telAff, tel)]);
    if (has('delai', 'quand', 'combien de temps')) return dire('Délai garanti : livré en 3 à 5 jours maximum partout en France métropolitaine (hors Corse) et Belgique, au tarif unique de 20 €.\nNous vous appelons avant la livraison pour fixer le créneau.');
    if (has('prix de livraison', 'cout', 'frais', 'tarif livraison', 'livraison prix', 'livraison')) {
      return dire('Livraison unique : 20 € partout en France métropolitaine (hors Corse) & Belgique (tarif fixe).\nDélai garanti : 3 à 5 jours maximum avec prise de RDV téléphonique.', [L('Tout sur la livraison', u.livraison), L('Voir le catalogue', u.catalogue)]);
    }
    if (/\bsec\b|extra|humid/.test(t)) return dire('Bois sec : humidité inférieure à 23 %, dès 98 € (ballot 1,7 m³) et dès 108 € (palette 2 m³).\nBois extra sec : inférieure à 15 %, prêt à brûler immédiat, dès 108 €.', [L('Bois extra sec', u.bes), L('Bois sec', u.bs)]);
    if (has('choisir', 'quel bois', 'combustible', 'conseil ', 'poele', 'insert', 'cheminee', 'granule')) {
      if (has('granule')) return dire('Pour un poêle à granulés : Granulés Confort dès 44 € les 10 sacs (250 € la palette de 70 sacs) ou Premium dès 47 € (250 € la palette de 66 sacs). Vrac soufflé dès 300 € la tonne.', [L('Voir les granulés', u.granules)]);
      if (has('cheminee')) return dire('Pour une cheminée ouverte : Bois sec 50 cm, 108 € la palette de 2 m³ (au lieu de 229 €).', [L('Voir le bois sec', u.bs)]);
      if (has('insert')) return dire('Pour un insert : Bois extra sec 40 cm, 158 € la palette de 2 m³ (au lieu de 269 €).', [L('Voir la fiche', u.bes)]);
      if (has('poele')) return dire('Pour un poêle à bois : Bois extra sec 30 cm, 168 € la palette de 2 m³ (au lieu de 285 €). Peu de place ? Les bûches compressées Confort se stockent en intérieur.', [L('Voir la fiche', u.bes), L('Bûches Confort', u.bc)]);
      return dire('Quel est votre appareil ? Répondez « poêle », « insert », « cheminée » ou « granulés », ou faites notre questionnaire en 3 questions.', [L('Le questionnaire', u.quiz)]);
    }
    if (has('suivi', 'suivre', 'ma commande', 'ou en est')) return dire('Suivez votre commande avec votre numéro et votre e-mail.', [L('Mon espace client', u.compte), L('Suivi sans compte', u.aide + '#suivi')]);
    if (has('garanti', 'abime', 'casse', 'mouille', 'probleme', 'reclam', 'retour', 'rembours')) return dire('Garantie Satisfait ou remboursé. En cas de problème à la réception, notez vos réserves sur le bon de livraison, prenez des photos et contactez-nous : échange, avoir ou remboursement.', [L('Signaler un problème', u.aide + '#reclamation'), L('Appeler le ' + telAff, tel)]);
    if (has('paie', 'carte', 'virement', 'paypal', 'apple', 'google', '3x', '4x', 'facture')) return dire('Paiement sécurisé 3D Secure : carte bancaire (Stripe), Apple Pay, Google Pay, PayPal, paiement en 3x / 4x sans frais (selon disponibilité) et virement SEPA. Facture disponible dans votre espace client.');
    if (has('stock', 'ranger', 'conserver')) return dire('À l\'abri de la pluie, surélevé du sol, dans un endroit ventilé et sec.', [L('Guide : stocker son bois', u.guideStocker)]);
    if (has('pro', 'devis', 'entreprise', 'collectiv', 'restaurant')) return dire('Pour un devis professionnel, laissez-nous votre besoin : nous vous répondons rapidement.', [L('Demander un devis', u.contact)]);
    return dire('Je n\'ai pas de réponse sûre à cette question. Un conseiller peut vous aider :', [L('Écrire sur WhatsApp', wa, '_blank'), L('Formulaire de contact', u.contact)]);
  }

  return {
    demander(texte) { if (texte && texte.trim()) answer(texte); },
    get modeCodePostal() { return etat.mode === 'cp'; }
  };
}
