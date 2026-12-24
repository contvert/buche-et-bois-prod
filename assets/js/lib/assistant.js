// Assistant guidé (version A, sans IA) — logique de js/assistant.js et de NavC.dc.html (answer()),
// mêmes textes, liens remplacés par les vraies URL du site.
// Usage : const a = creerAssistant({ repondre: (texte, liens) => … }); a.demander('Délais');
import { config } from './config.js';

export const PUCES = ['Prix de livraison', 'Délais', 'Quel combustible ?', 'Sec ou extra sec ?', 'Suivre ma commande', 'Palette abîmée', 'Parler à un conseiller'];
export const PUCES_CP = ['02870', '75001', '71700'];

function zoneFor(cp) {
  const Z1 = ['71290', '71700', '71240', '71370', '71500', '71470', '71260', '01190', '01560'];
  const Z2 = ['71100', '71380', '71880', '71530', '71000', '71870', '71118', '71330', '71580', '71480', '01750', '01570', '01380'];
  const Z3 = ['71', '01', '39', '21'];
  if (cp.slice(0, 2) === '20') return null;
  if (Z1.includes(cp)) return ['Zone 1 – moins de 20 km', 'sous 48 h', 15, 20, 10];
  if (Z2.includes(cp)) return ['Zone 2 – de 20 à 35 km', 'sous 48 à 72 h', 25, 30, 15];
  if (Z3.includes(cp.slice(0, 2))) return ['Zone 3 – départements voisins', '3 à 7 jours', 30, 35, 25];
  return ['Autres départements', '7 à 15 jours', 35, 35, 35];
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
    const cp = (raw.match(/\b\d{5}\b/) || [])[0];
    if (cp || (etat.mode === 'cp' && /\d{2}/.test(raw))) {
      const c = cp || raw.replace(/\D/g, '').slice(0, 5);
      const z = zoneFor(c.padEnd(5, '0'));
      etat.mode = null;
      if (!z) return dire('Désolé, nous ne livrons pas la Corse. Nous livrons toute la France métropolitaine et la Belgique.');
      return dire(z[0] + ' · délai ' + z[1] + '\n1 palette : ' + z[2] + ' €\n2 palettes : ' + z[3] + ' €\n3 palettes et + : offerte, avec une boîte d\'allume-feux\nSacs / colis seuls : ' + z[4] + ' €\n\nLa zone exacte est confirmée par téléphone.', [L('Tous les tarifs', u.livraison), L('Voir le catalogue', u.catalogue)]);
    }
    const has = (...k) => k.some(w => t.includes(w));
    if (has('humain', 'conseiller', 'appeler', 'parler', 'whatsapp', 'telephone')) return dire('Un conseiller vous répond sur WhatsApp ou au ' + telAff + '.', [L('Écrire sur WhatsApp', wa, '_blank'), L('Appeler le ' + telAff, tel)]);
    if (has('delai', 'quand', 'combien de temps')) return dire('Bois et bûches compressées : 5 à 10 jours ouvrés.\nGranulés en sacs : 7 à 12 jours ouvrés.\nVrac : environ 3 à 4 semaines.\nOn vous appelle 48 h avant pour fixer le créneau.');
    if (has('prix de livraison', 'cout', 'frais', 'tarif livraison', 'livraison prix')) { etat.mode = 'cp'; return dire('Donnez-moi votre code postal, je calcule vos frais de livraison.'); }
    if (/\bsec\b|extra|humid/.test(t)) return dire('Bois sec : humidité inférieure à 23 %, pour tous les foyers.\nBois extra sec : inférieure à 15 %, allumage instantané et rendement maximal.', [L('Bois extra sec', u.bes), L('Bois sec', u.bs)]);
    if (has('choisir', 'quel bois', 'combustible', 'conseil ', 'poele', 'insert', 'cheminee', 'granule')) {
      if (has('granule')) return dire('Pour un poêle à granulés : Granulés Premium (dès 55 € les 10 sacs) ou Confort (dès 52 €). En palette, ça compte pour la livraison offerte.', [L('Voir les granulés', u.granules)]);
      if (has('cheminee')) return dire('Pour une cheminée ouverte : Bois sec 50 cm, dès 229 € la palette de 2 m³.', [L('Voir le bois sec', u.bs)]);
      if (has('insert')) return dire('Pour un insert : Bois extra sec 40 cm, 269 € la palette de 2 m³.', [L('Voir la fiche', u.bes)]);
      if (has('poele')) return dire('Pour un poêle à bois : Bois extra sec 30 cm, 285 € la palette de 2 m³. Peu de place ? Les bûches compressées Confort se stockent en intérieur.', [L('Voir la fiche', u.bes), L('Bûches Confort', u.bc)]);
      return dire('Quel est votre appareil ? Répondez « poêle », « insert », « cheminée » ou « granulés », ou faites notre questionnaire en 3 questions.', [L('Le questionnaire', u.quiz)]);
    }
    if (has('suivi', 'suivre', 'ma commande', 'ou en est')) return dire('Suivez votre commande avec votre numéro et votre e-mail.', [L('Mon espace client', u.compte), L('Suivi sans compte', u.aide + '#suivi')]);
    if (has('abime', 'casse', 'mouille', 'probleme', 'reclam', 'retour', 'rembours')) return dire('À la livraison : notez vos réserves sur le bon avant de signer et prenez des photos datées. Ensuite, signalez-le sous 48 h : échange, avoir ou remboursement partiel selon le cas.', [L('Signaler un problème', u.aide + '#reclamation')]);
    if (has('paie', 'carte', 'virement', 'facture')) return dire('Carte bancaire (3D Secure) ou virement SEPA. La facture est disponible dans votre espace client ; facture pro sur demande.');
    if (has('stock', 'ranger', 'conserver')) return dire('À l\'abri de la pluie, surélevé du sol, dans un endroit ventilé et sec.', [L('Guide : stocker son bois', u.guideStocker)]);
    if (has('offert', 'promo', 'gratuit', '3 palettes')) return dire('Dès 3 palettes : livraison offerte + 1 boîte d\'allume-feux offerte. Les sacs et colis ajoutés à une palette voyagent sans frais.');
    if (has('pro', 'devis', 'entreprise', 'collectiv', 'restaurant')) return dire('Pour un devis professionnel, laissez-nous votre besoin : nous vous répondons rapidement.', [L('Demander un devis', u.contact)]);
    return dire('Je n\'ai pas de réponse sûre à cette question. Un conseiller peut vous aider :', [L('Écrire sur WhatsApp', wa, '_blank'), L('Formulaire de contact', u.contact)]);
  }

  return {
    demander(texte) { if (texte && texte.trim()) answer(texte); },
    get modeCodePostal() { return etat.mode === 'cp'; }
  };
}
