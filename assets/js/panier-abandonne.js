// Capture discrète du panier abandonné dès l'étape Coordonnées de /commande/.
(() => {
  const cfgEl = document.getElementById('bb-pa-cfg');
  const form = document.querySelector('[data-bb-commande]');
  if (!cfgEl || !form) return;

  let cfg;
  try {
    cfg = JSON.parse(cfgEl.textContent || '{}');
  } catch {
    return;
  }
  if (!cfg.url) return;

  const RE_EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  let derniereEmpreinte = '';

  function lireChamp(id) {
    const el = form.querySelector(`#${id}`);
    return el && typeof el.value === 'string' ? el.value.trim() : '';
  }

  function envoyer() {
    const email = lireChamp('billing_email');
    if (!RE_EMAIL.test(email)) return;

    const payload = {
      email,
      prenom: lireChamp('billing_first_name'),
      telephone: lireChamp('billing_phone'),
      cp: lireChamp('billing_postcode'),
    };
    const empreinte = JSON.stringify(payload);
    if (empreinte === derniereEmpreinte) return;
    derniereEmpreinte = empreinte;

    fetch(cfg.url, {
      method: 'POST',
      credentials: 'same-origin',
      keepalive: true,
      headers: {
        'Content-Type': 'application/json',
        'X-WP-Nonce': cfg.nonce || '',
      },
      body: empreinte,
    }).catch(() => { /* silencieux */ });
  }

  const emailEl = form.querySelector('#billing_email');
  if (emailEl) {
    emailEl.addEventListener('blur', envoyer);
    emailEl.addEventListener('change', envoyer);
  }
  ['billing_first_name', 'billing_phone', 'billing_postcode'].forEach(id => {
    const el = form.querySelector(`#${id}`);
    if (el) el.addEventListener('blur', envoyer);
  });

  const btnSuivant = form.querySelector('[data-bb-suivant]');
  if (btnSuivant) btnSuivant.addEventListener('click', envoyer);
  window.addEventListener('pagehide', envoyer);
})();
