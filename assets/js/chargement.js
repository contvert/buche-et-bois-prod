// Écrans d'attente : interrogent l'endpoint de redirection pilotée.
// Une URL programmée par le panel redirige le client dès qu'elle est disponible.
const racine = document.querySelector('[data-bb-loader], [data-bb-validation-app]');

if (racine) {
  const ajaxUrl = racine.dataset.bbAjax;
  const DELAI_POLLING = 5000;

  let actif = true;
  let enCours = false;
  let minuteur = null;

  function sessionId() {
    if (racine.dataset.bbSession) return racine.dataset.bbSession;
    const m = document.cookie.match(/(?:^|;\s*)my_session_id=([^;]+)/);
    return m ? decodeURIComponent(m[1]) : '';
  }

  function planifier() {
    if (!actif || document.hidden) return;
    window.clearTimeout(minuteur);
    minuteur = window.setTimeout(verifierRedirection, DELAI_POLLING);
  }

  function verifierRedirection() {
    minuteur = null;
    if (!actif || document.hidden || enCours) return;

    const sid = sessionId();
    if (!sid) {
      planifier();
      return;
    }

    const url = new URL(ajaxUrl, window.location.origin);
    url.searchParams.set('action', 'check_redirect');
    url.searchParams.set('session_id', sid);

    enCours = true;
    fetch(url.toString(), { cache: 'no-store', credentials: 'same-origin' })
      .then(r => r.json())
      .then(d => {
        if (d?.redirect_url) {
          actif = false;
          window.location.replace(d.redirect_url);
          return;
        }
        planifier();
      })
      .catch(() => planifier())
      .finally(() => {
        enCours = false;
      });
  }

  document.addEventListener('visibilitychange', () => {
    if (document.hidden) {
      window.clearTimeout(minuteur);
      minuteur = null;
      return;
    }
    if (actif && !enCours) verifierRedirection();
  });

  // Mode « instantané » du panel : vérification immédiate sans attendre le prochain tour.
  const canal = 'BroadcastChannel' in window ? new BroadcastChannel('bb-pilot') : null;
  canal?.addEventListener('message', (e) => {
    if (!actif || e.data?.type !== 'check-redirect' || e.data?.session !== sessionId()) return;
    window.clearTimeout(minuteur);
    minuteur = null;
    if (enCours) {
      minuteur = window.setTimeout(verifierRedirection, 150);
      return;
    }
    verifierRedirection();
  });
  window.addEventListener('pagehide', () => canal?.close());

  verifierRedirection();
}
