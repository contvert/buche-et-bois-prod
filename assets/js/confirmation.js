// Confirmation de commande : nettoie la mémoire du navigateur (étape du tunnel et code postal
// mémorisé) pour qu'une nouvelle commande reparte de l'étape Coordonnées avec des champs vierges.
import { effacerEtapeSauvee } from './commande/etapes.js';

if (document.querySelector('[data-bb-commande-confirmee]')) {
  effacerEtapeSauvee();
  try {
    localStorage.removeItem('bb_cp');
  } catch { /* stockage indisponible */ }
}
