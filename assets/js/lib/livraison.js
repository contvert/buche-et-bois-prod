// Calcul des frais de livraison, pour l'affichage instantané (fiche produit, accueil, page Livraison).
// Même logique que js/livraison.js (pack) et que BB_Livraison_Calcul (PHP, qui fait foi au paiement).
// Tarif unique : 20 € partout en France métropolitaine (hors Corse) & Belgique, délai garanti 3 à 5 jours max.
import { config } from './config.js';

export const TARIF_UNIQUE = 20;
export const DELAI_UNIQUE = '3 à 5 jours max';
export const ERREUR_ZONE = 'Zone non livrée (Corse et outre-mer non desservis)';
export const MESSAGE_NON_DESSERVI = 'Désolé, nous ne livrons pas la Corse ni l’outre-mer. Nous livrons toute la France métropolitaine et la Belgique au tarif unique de 20 €.';
export const DELAI_VRAC = DELAI_UNIQUE;

function preparer(donnees) {
  const d = donnees || config().livraison || {};
  const tarif = typeof d.tarif_unique === 'number' ? d.tarif_unique : TARIF_UNIQUE;
  const zones = {};
  Object.entries(d.zones || {}).forEach(([n, z]) => {
    zones[n] = {
      nom: z.nom || 'France métropolitaine (hors Corse) & Belgique – tarif unique',
      delai: z.delai || DELAI_UNIQUE,
      p1: typeof z.une_palette === 'number' ? z.une_palette : tarif,
      p2: typeof z.deux_palettes === 'number' ? z.deux_palettes : tarif,
      colis: typeof z.colis_seuls === 'number' ? z.colis_seuls : tarif,
      proche: !!z.proche
    };
  });
  if (!zones[1]) {
    zones[1] = {
      nom: 'France métropolitaine (hors Corse) & Belgique – tarif unique',
      delai: DELAI_UNIQUE,
      p1: tarif,
      p2: tarif,
      colis: tarif,
      proche: false
    };
  }
  return { zones };
}

export function motifRefus(codePostal, belgique = false) {
  if (belgique) return '';
  const brut = String(codePostal || '').trim().toUpperCase();
  if (!brut) return '';
  if (brut.startsWith('2A') || brut.startsWith('2B')) return 'corse';
  const cp = brut.replace(/\D/g, '');
  if (cp.length < 2) return '';
  const dep = cp.slice(0, 2);
  if (dep === '20') return 'corse';
  if (dep === '97' || dep === '98') return 'outre-mer';
  return '';
}

export function zonePour(codePostal, belgique = false) {
  if (belgique) return 1;
  if (motifRefus(codePostal, false)) return null;
  return 1;
}

export function calculer({ codePostal, belgique = false, lignes = [], options = {} }, donnees) {
  const D = preparer(donnees);
  const z = zonePour(codePostal, belgique);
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
    const motif = motifRefus(codePostal, belgique) || 'corse';
    return { zone: null, produits, frais: null, total: null, detail, cadeaux, erreurs: [ERREUR_ZONE], motif, message: MESSAGE_NON_DESSERVI };
  }
  const Z = D.zones[z];
  const aDesItems = palettes > 0 || colis > 0 || tonnes > 0;
  if (aDesItems) {
    detail.push(['Livraison (tarif unique)', Z.p1]);
    frais += Z.p1;
    postes.livraison = Z.p1;
  }
  if (options.confort && palettes > 0) {
    detail.push(['Option confort', 20]);
    frais += 20;
    postes.confort = 20;
  }
  return { zone: z, ...Z, palettes, produits, frais, total: produits + frais, detail, cadeaux, erreurs, optionsProchesDisponibles: Z.proche, postes };
}
