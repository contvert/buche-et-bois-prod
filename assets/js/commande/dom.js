/**
 * Utilitaires DOM pour le tunnel de commande.
 */
export const $ = (s, r = document) => r.querySelector(s);
export const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));

export function message(row, texte) {
  let m = $('.tu-champ-erreur', row);
  if (!texte) {
    m?.remove();
    return;
  }
  if (!m) {
    m = document.createElement('span');
    m.className = 'tu-champ-erreur';
    row.appendChild(m);
  }
  m.textContent = texte;
}

export function nettoyerTexte(htmlOuTexte) {
  if (!htmlOuTexte) return '';
  const tmp = document.createElement('div');
  tmp.innerHTML = String(htmlOuTexte);
  return (tmp.textContent || tmp.innerText || '').replace(/\s+/g, ' ').trim();
}
