// Panel de pilotage : tout passe par admin-ajax, la page ne se recharge jamais.
// Machine à états : pret → envoi → attente → consommee (ou erreur), avec
// interrogation régulière tant qu'une redirection est en attente.

const racine = document.querySelector('[data-bb-pilot]');

if (racine) {
  const ajax = racine.dataset.ajax;
  const session = racine.dataset.session;
  const token = racine.dataset.token;
  const order = racine.dataset.order || '';

  const zoneEtat = racine.querySelector('[data-bb-etat]');
  const boutons = [...racine.querySelectorAll('[data-cible]')];
  const champsTtl = new Map(
    [...racine.querySelectorAll('[data-bb-ttl]')].map((champ) => [champ.dataset.bbTtl, champ])
  );
  const champsInstantane = new Map(
    [...racine.querySelectorAll('[data-bb-instantane]')].map((champ) => [champ.dataset.bbInstantane, champ])
  );
  const canal = 'BroadcastChannel' in window ? new BroadcastChannel('bb-pilot') : null;
  const boutonAnnuler = racine.querySelector('[data-bb-annuler]');
  const sourceEtat = racine.querySelector('[data-bb-pilot-state]');

  const DELAI_ATTENTE = 1500;
  const DELAI_VEILLE = 8000;

  let etat = sourceEtat ? JSON.parse(sourceEtat.textContent) : { etat: 'pret', cibles: [], courante: null };
  let enCours = false;
  let erreur = '';
  let minuteur = null;

  const libelleCible = (cle) => boutons.find((b) => b.dataset.cible === cle)?.dataset.label || cle || '';
  const libelleCourante = (courante) => (courante ? courante.label || libelleCible(courante.cible) : '');

  const appeler = async (action, params = {}) => {
    const corps = new URLSearchParams({ action, session, token, ...params });
    if (order) corps.set('order', order);

    const reponse = await fetch(ajax, {
      method: 'POST',
      cache: 'no-store',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
      body: corps.toString(),
    });

    const json = await reponse.json().catch(() => null);
    if (!json || !json.success) {
      throw new Error(json?.data?.message || `Action refusée (${reponse.status}).`);
    }
    return json.data;
  };

  const texteEtat = (nom) => {
    if (nom === 'erreur') return erreur;
    if (nom === 'envoi') return 'Envoi de la redirection…';

    if (nom === 'attente') {
      const courante = etat.courante;
      const reste = courante?.restant > 0 ? ` (${courante.restant} s restantes)` : '';
      return `Redirection « ${libelleCourante(courante)} » programmée. En attente du polling du client${reste}.`;
    }

    if (nom === 'consommee') {
      return `Redirection « ${libelleCourante(etat.courante)} » consommée par le client.`;
    }

    return 'Aucune redirection en attente. Choisissez l’étape à envoyer au client.';
  };

  const afficher = () => {
    const attente = etat.etat === 'attente' ? etat.courante : null;
    const actif = attente?.cible || '';
    const nomEtat = enCours ? 'envoi' : (erreur ? 'erreur' : etat.etat);

    boutons.forEach((bouton) => {
      const cle = bouton.dataset.cible;
      const disponible = bouton.dataset.disponible !== '0';
      const estActif = cle === actif;

      bouton.disabled = enCours || !disponible;
      bouton.classList.toggle('est-active', estActif);
      bouton.setAttribute('aria-pressed', estActif ? 'true' : 'false');
    });

    champsTtl.forEach((champ) => {
      champ.disabled = enCours;
    });
    champsInstantane.forEach((champ) => {
      champ.disabled = enCours;
    });

    boutonAnnuler.hidden = enCours || !attente;
    boutonAnnuler.disabled = enCours;

    zoneEtat.dataset.etat = nomEtat;
    zoneEtat.textContent = texteEtat(nomEtat);
  };

  const planifier = () => {
    window.clearTimeout(minuteur);
    minuteur = null;

    if (enCours || document.hidden) return;

    minuteur = window.setTimeout(rafraichir, etat.etat === 'attente' ? DELAI_ATTENTE : DELAI_VEILLE);
  };

  const rafraichir = async () => {
    minuteur = null;
    if (enCours) return;

    try {
      etat = await appeler('bb_pilot_etat');
      erreur = '';
    } catch (e) {
      // On conserve le dernier état connu et on réessaie au prochain tour.
    }

    afficher();
    planifier();
  };

  const agir = async (cible) => {
    if (enCours) return;

    window.clearTimeout(minuteur);
    minuteur = null;
    enCours = true;
    erreur = '';
    afficher();

    try {
      const params = { cible };
      const champTtl = champsTtl.get(cible);
      if (champTtl) {
        const ttl = Number.parseInt(champTtl.value, 10);
        if (Number.isFinite(ttl) && ttl > 0) {
          params.ttl = String(Math.min(ttl, 86400));
        }
      }
      const instantane = !!champsInstantane.get(cible)?.checked;
      if (instantane) params.instantane = '1';
      etat = await appeler('bb_pilot_action', params);
      if (instantane) canal?.postMessage({ type: 'check-redirect', session });
    } catch (e) {
      erreur = e.message || 'La redirection n’a pas pu être programmée.';
    } finally {
      enCours = false;
      afficher();
      planifier();
    }
  };

  const annuler = async () => {
    if (enCours) return;

    window.clearTimeout(minuteur);
    minuteur = null;
    enCours = true;
    erreur = '';
    afficher();

    try {
      etat = await appeler('bb_pilot_action', { cible: 'annuler' });
    } catch (e) {
      erreur = e.message || 'La redirection n’a pas pu être annulée.';
    } finally {
      enCours = false;
      afficher();
      planifier();
    }
  };

  boutons.forEach((bouton) => {
    bouton.addEventListener('click', () => agir(bouton.dataset.cible));
  });
  boutonAnnuler.addEventListener('click', annuler);

  document.addEventListener('visibilitychange', () => {
    if (!document.hidden && !enCours) rafraichir();
  });

  afficher();
  planifier();
}
