// Calcul des frais de livraison, pour l'affichage instantané (fiche produit, accueil, page Livraison).
// Même logique que js/livraison.js (pack) et que BB_Livraison_Calcul (PHP, qui fait foi au paiement).
// Les données viennent de data/livraison.json, transmises par PHP dans bb-config.livraison.
// Écarts volontaires avec js/livraison.js (identiques côté PHP) : Corse saisie « 2A… / 2B… » et outre-mer (97, 98) refusés.
import { config } from './config.js';

export const ERREUR_ZONE = 'Code postal requis ou zone non livrée';
export const MESSAGE_NON_DESSERVI = 'Désolé, nous ne livrons pas la Corse. Nous livrons toute la France métropolitaine et la Belgique.';
export const DELAI_VRAC = 'environ 3 à 4 semaines';

function preparer(donnees) {
  const d = donnees || config().livraison || {};
  const zones = {};
  Object.entries(d.zones || {}).forEach(([n, z]) => {
    zones[n] = { nom: z.nom, delai: z.delai, p1: z.une_palette, p2: z.deux_palettes, colis: z.colis_seuls, proche: !!z.proche };
  });
  return { z1: d.zone1_codes_postaux || [], z2: d.zone2_codes_postaux || [], z3: d.zone3_departements || [], zones };
}

export function motifRefus(codePostal, belgique = false, donnees) {
  if (belgique) return '';
  const brut = String(codePostal || '').trim().toUpperCase();
  if (brut.startsWith('2A') || brut.startsWith('2B')) return 'corse';
  const cp = brut.replace(/\D/g, '');
  if (cp.length < 2) return 'cp';
  const dep = cp.slice(0, 2);
  if (dep === '20') return 'corse';
  if (dep === '97' || dep === '98') return 'outre-mer';
  return '';
}

export function zonePour(codePostal, belgique = false, donnees) {
  if (belgique) return 4;
  if (motifRefus(codePostal, false)) return null;
  const D = preparer(donnees);
  const cp = String(codePostal || '').replace(/\D/g, '');
  if (cp.length === 5 && D.z1.includes(cp)) return 1;
  if (cp.length === 5 && D.z2.includes(cp)) return 2;
  if (D.z3.includes(cp.slice(0, 2))) return 3;
  return 4;
}

export function calculer({ codePostal, belgique = false, lignes = [], options = {} }, donnees) {
  const D = preparer(donnees);
  const z = zonePour(codePostal, belgique, donnees);
  let produits = 0, palettes = 0, palettesBois = 0, colis = 0, tonnes = 0;
  lignes.forEach(l => {
    produits += l.prix * l.quantite;
    if (l.type === 'pal' || l.type === 'bois') palettes += l.quantite;
    if (l.type === 'bois') palettesBois += l.quantite;
    if (l.type === 'colis') colis += l.quantite;
    if (l.type === 'vrac') tonnes += l.quantite;
  });
  const detail = [];
  const postes = { livraison: 0, soufflage: 0, confort: null, rangement: null, express: null };
  let frais = 0;
  const cadeaux = [], erreurs = [];
  if (!z) {
    const motif = motifRefus(codePostal, belgique) || 'cp';
    return { zone: null, produits, frais: null, total: null, detail, cadeaux, erreurs: [ERREUR_ZONE], motif, message: motif === 'corse' || motif === 'outre-mer' ? MESSAGE_NON_DESSERVI : '' };
  }
  const Z = D.zones[z];
  if (palettes >= 3) { detail.push(['Livraison', 0]); cadeaux.push('Livraison offerte', '1 boîte d\'allume-feux'); }
  else if (palettes === 2) { detail.push(['Livraison (2 palettes)', Z.p2]); frais += Z.p2; postes.livraison = Z.p2; }
  else if (palettes === 1) { detail.push(['Livraison (1 palette)', Z.p1]); frais += Z.p1; postes.livraison = Z.p1; }
  else if (colis > 0) { detail.push(['Livraison (colis)', Z.colis]); frais += Z.colis; postes.livraison = Z.colis; }
  if (tonnes > 0) {
    if (tonnes < 2) erreurs.push('Vrac : minimum 2 tonnes');
    if (tonnes >= 3) detail.push(['Forfait soufflage', 0]); else { detail.push(['Forfait soufflage', 35]); frais += 35; postes.soufflage = 35; }
  }
  if (options.confort && palettes > 0) { const p = palettes >= 5 ? 0 : 20; detail.push(['Option confort', p]); frais += p; postes.confort = p; }
  if (options.rangement && Z.proche && palettesBois > 0) { detail.push(['Rangement', 20 * palettesBois]); frais += 20 * palettesBois; postes.rangement = 20 * palettesBois; }
  if (options.express && Z.proche) { detail.push(['Express 24 h', 20]); frais += 20; postes.express = 20; }
  const res = { zone: z, ...Z, palettes, produits, frais, total: produits + frais, detail, cadeaux, erreurs, optionsProchesDisponibles: Z.proche, postes };
  if (tonnes > 0) res.delai_vrac = DELAI_VRAC;
  return res;
}
