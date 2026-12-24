// Bouton « Ajouter au panier » : appel Store API, état occupé, message d'erreur en cas d'échec.
// Le panier latéral s'ouvre via l'événement « bb:panier » (entete.js).
import { ajouter } from './panier.js';

export async function ajouterDepuisBouton(bouton, id, quantite = 1, nom = '') {
  if (!id || bouton.getAttribute('aria-busy') === 'true') return;
  const texte = bouton.textContent;
  bouton.setAttribute('aria-busy', 'true');
  try {
    await ajouter(Number(id), quantite, nom);
  } catch (e) {
    bouton.textContent = 'Réessayer';
    console.error(e);
    setTimeout(() => { bouton.textContent = texte; }, 2500);
  } finally {
    bouton.removeAttribute('aria-busy');
  }
}
