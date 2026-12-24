// Client minimal de la Store API WooCommerce (/wp-json/wc/store/v1/…).
// Chaque mise à jour du panier émet l'événement document « bb:panier » { panier, ajout }.
import { config } from './config.js';

let nonce = null;

async function appel(chemin, options = {}) {
  const c = config();
  nonce = nonce || c.storeNonce;
  const rep = await fetch(c.storeApi + chemin, {
    credentials: 'same-origin',
    ...options,
    headers: { 'Content-Type': 'application/json', Nonce: nonce, ...(options.headers || {}) }
  });
  const nouveau = rep.headers.get('Nonce');
  if (nouveau) nonce = nouveau;
  const donnees = await rep.json().catch(() => null);
  if (!rep.ok) {
    const err = new Error((donnees && donnees.message) || 'Erreur ' + rep.status);
    err.donnees = donnees;
    throw err;
  }
  return donnees;
}

function annoncer(panier, ajout = null) {
  document.dispatchEvent(new CustomEvent('bb:panier', { detail: { panier, ajout } }));
  return panier;
}

export const lirePanier = async () => annoncer(await appel('cart'));

// Ajoute un produit (ou une variation) au panier. nom = libellé affiché dans « … ajouté au panier ».
export async function ajouter(id, quantite = 1, nom = '') {
  const panier = await appel('cart/add-item', { method: 'POST', body: JSON.stringify({ id, quantity: quantite }) });
  return annoncer(panier, { id, quantite, nom });
}

export async function modifier(cle, quantite) {
  return annoncer(await appel('cart/update-item', { method: 'POST', body: JSON.stringify({ key: cle, quantity: quantite }) }));
}

export async function retirer(cle) {
  return annoncer(await appel('cart/remove-item', { method: 'POST', body: JSON.stringify({ key: cle }) }));
}

// Adresse de livraison (code postal et pays suffisent pour calculer la livraison).
export async function majDestination(codePostal, pays = 'FR') {
  const adresse = { postcode: codePostal, country: pays };
  return annoncer(await appel('cart/update-customer', { method: 'POST', body: JSON.stringify({ shipping_address: adresse, billing_address: adresse }) }));
}

// Données d'extension du panier (ex. options de livraison : espace « bb-livraison »).
export async function majExtension(espace, donnees) {
  return annoncer(await appel('cart/extensions', { method: 'POST', body: JSON.stringify({ namespace: espace, data: donnees }) }));
}

export async function appliquerCodePromo(code) {
  return annoncer(await appel('cart/apply-coupon', { method: 'POST', body: JSON.stringify({ code: String(code || '').trim() }) }));
}

export async function retirerCodePromo(code) {
  return annoncer(await appel('cart/remove-coupon', { method: 'POST', body: JSON.stringify({ code: String(code || '').trim() }) }));
}

export const chercherProduits = (q, signal) =>
  appel('products?per_page=6&search=' + encodeURIComponent(q), { signal });

export async function produitsParIds(ids, signal) {
  const liste = await appel('products?per_page=' + ids.length + '&include=' + ids.join(','), { signal });
  return ids.map(id => liste.find(p => p.id === id)).filter(Boolean);
}
