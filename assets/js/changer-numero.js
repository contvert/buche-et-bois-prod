// Changement du numéro de téléphone : nouveau code SMS avant validation,
// correction du numéro de contact après validation de la commande.
const blocs = document.querySelectorAll('[data-bb-changer-numero]');

blocs.forEach(bloc => {
  const form = bloc.querySelector('[data-bb-changer-form]');
  const ouvrir = bloc.querySelector('[data-bb-changer-ouvrir]');
  const fermer = bloc.querySelector('[data-bb-changer-fermer]');
  const champ = bloc.querySelector('[data-bb-changer-champ]');
  const valider = bloc.querySelector('[data-bb-changer-valider]');
  const statut = bloc.querySelector('.bb-tel__statut');
  const affiche = bloc.querySelector('[data-bb-tel-affiche]');
  const contexte = bloc.dataset.contexte === 'commande' ? 'commande' : 'validation';
  const ajaxUrl = bloc.dataset.bbAjax;
  const nonce = bloc.dataset.bbNonce;

  if (!form || !champ) return;

  function message(texte, etat) {
    if (!statut) return;
    statut.textContent = texte;
    if (etat) {
      statut.dataset.etat = etat;
    } else {
      statut.removeAttribute('data-etat');
    }
  }

  function basculer(visible) {
    form.hidden = !visible;
    ouvrir?.setAttribute('aria-expanded', String(visible));
    if (!visible) return;
    // Le bloc reste ouvert sur la confirmation : le message de succès n'est effacé qu'à la réouverture.
    message('', '');
    champ.focus();
  }

  ouvrir?.addEventListener('click', () => basculer(form.hidden));
  fermer?.addEventListener('click', () => basculer(false));

  // Le bouton est désactivé pendant l'envoi : le focus retombe sur le corps du document,
  // l'écoute se fait donc au niveau du document tant que le formulaire est ouvert.
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape' && !form.hidden) {
      basculer(false);
      ouvrir?.focus();
    }
  });

  form.addEventListener('submit', async e => {
    e.preventDefault();
    const valeur = champ.value.trim();
    if (!valeur) {
      message('Saisissez le nouveau numéro de téléphone.', 'erreur');
      champ.focus();
      return;
    }

    const donnees = new URLSearchParams({ action: 'bb_sms_changer_numero', nonce, contexte, telephone: valeur });
    if (contexte === 'commande') {
      donnees.set('commande', form.querySelector('[name="commande"]')?.value || '');
      donnees.set('cle', form.querySelector('[name="cle"]')?.value || '');
    }

    if (valider) valider.disabled = true;
    message('Enregistrement…', '');

    try {
      const res = await fetch(ajaxUrl, { method: 'POST', credentials: 'same-origin', body: donnees }).then(r => r.json());
      if (!res?.success) {
        message(res?.data?.message || 'Enregistrement impossible. Réessayez.', 'erreur');
        return;
      }

      message(res.data.message, 'succes');
      champ.value = '';
      if (affiche && res.data.telephone) affiche.textContent = res.data.telephone;
      document.querySelectorAll('[data-bb-telephone-courant]').forEach(el => {
        if (res.data.telephone) el.textContent = res.data.telephone;
      });

      if (contexte === 'validation') {
        // Le code précédent est caduc : l'écran SMS vide les cases et relance le compte à rebours.
        document.dispatchEvent(new CustomEvent('bb:sms-code-envoye', { detail: { cooldown: res.data.cooldown } }));
      } else {
        basculer(false);
      }
    } catch {
      message('Erreur réseau. Vérifiez votre connexion et réessayez.', 'erreur');
    } finally {
      if (valider) valider.disabled = false;
    }
  });
});
