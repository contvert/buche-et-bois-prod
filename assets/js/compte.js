/** Petites améliorations progressives ; les formulaires et accordéons fonctionnent sans JS. */
const compte = document.querySelector('.bb-compte');
if (compte) {
  const actif = compte.querySelector('.bb-compte__menu [aria-current="page"]');
  if (actif && matchMedia('(max-width: 640px)').matches) {
    actif.parentElement.scrollLeft = actif.offsetLeft - actif.parentElement.offsetLeft;
  }
  compte.querySelectorAll('.bb-compte__commandes details').forEach((accordeon) => {
    accordeon.addEventListener('toggle', () => {
      if (!accordeon.open) return;
      compte.querySelectorAll('.bb-compte__commandes details[open]').forEach((autre) => {
        if (autre !== accordeon) autre.open = false;
      });
    });
  });
  const erreur = compte.querySelector('.woocommerce-error');
  if (erreur) {
    erreur.tabIndex = -1;
    erreur.focus();
  }
  // Un champ invalide dans le panneau mot de passe doit rester accessible au clavier.
  compte.addEventListener('invalid', (event) => {
    const panneau = event.target.closest('details');
    if (panneau) panneau.open = true;
  }, true);
}
