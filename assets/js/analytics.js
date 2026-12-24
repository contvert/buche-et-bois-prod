// Mesure d'audience respectueuse du consentement cookies (bbConsent), Consent Mode v2 et dataLayer e-commerce GTM.
(() => {
  const el = document.getElementById('bb-analytics-cfg');
  let cfg = { fournisseur: '', id: '', url: '', ecommerce: {} };
  if (el) {
    try {
      cfg = Object.assign(cfg, JSON.parse(el.textContent || '{}'));
    } catch { /* ignore */ }
  }

  window.dataLayer = window.dataLayer || [];
  window.gtag = window.gtag || function gtag() { window.dataLayer.push(arguments); };

  const estSansCookies = cfg.fournisseur === 'plausible' || cfg.fournisseur === 'umami';
  let charge = false;

  function peutCharger(consentement = window.bbConsent) {
    if (!cfg.fournisseur || !cfg.id) return false;
    if (estSansCookies) {
      return !(consentement?.choisi && !consentement.audience);
    }
    return Boolean(consentement?.audience);
  }

  function majConsentMode(consentement = window.bbConsent) {
    if (!consentement?.choisi) return;
    const etat = consentement.audience ? 'granted' : 'denied';
    window.gtag('consent', 'update', {
      ad_storage: etat,
      ad_user_data: etat,
      ad_personalization: etat,
      analytics_storage: etat,
    });
  }

  function injecterScript(src, attrs = {}) {
    if (document.querySelector(`script[data-bb-ana="${cfg.fournisseur}"]`)) return;
    const s = document.createElement('script');
    s.async = true;
    s.defer = true;
    s.src = src;
    s.dataset.bbAna = cfg.fournisseur;
    for (const [k, v] of Object.entries(attrs)) {
      if (v !== '' && v != null) s.setAttribute(k, String(v));
    }
    document.head.appendChild(s);
  }

  function demarrerFournisseur() {
    if (charge || !peutCharger()) return;
    charge = true;

    if (cfg.fournisseur === 'plausible') {
      const base = cfg.url || 'https://plausible.io/js/script.js';
      injecterScript(base, { 'data-domain': cfg.id });
    } else if (cfg.fournisseur === 'umami') {
      if (cfg.url) injecterScript(cfg.url, { 'data-website-id': cfg.id });
    } else if (cfg.fournisseur === 'matomo') {
      if (!cfg.url) return;
      const base = cfg.url.replace(/\/+$/, '');
      window._paq = window._paq || [];
      window._paq.push(['trackPageView']);
      window._paq.push(['enableLinkTracking']);
      window._paq.push(['setTrackerUrl', `${base}/matomo.php`]);
      window._paq.push(['setSiteId', String(cfg.id)]);
      injecterScript(`${base}/matomo.js`);
    } else if (cfg.fournisseur === 'ga4') {
      window.gtag('js', new Date());
      window.gtag('config', cfg.id, { anonymize_ip: true });
      injecterScript(`https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(cfg.id)}`);
    }
  }

  function pousserDataLayer(nom, ecommerceParams = null, extra = {}) {
    if (ecommerceParams) {
      window.dataLayer.push({ ecommerce: null });
      window.dataLayer.push(Object.assign({ event: nom, ecommerce: ecommerceParams }, extra));
    } else {
      window.dataLayer.push(Object.assign({ event: nom }, extra));
    }
  }

  function suivreEvenement(nom, ecommerceParams = null, extra = {}) {
    pousserDataLayer(nom, ecommerceParams, extra);

    if (!charge) return;
    const props = ecommerceParams || extra;
    if (cfg.fournisseur === 'plausible' && typeof window.plausible === 'function') {
      window.plausible(nom, { props });
    } else if (cfg.fournisseur === 'umami' && window.umami && typeof window.umami.track === 'function') {
      window.umami.track(nom, props);
    } else if (cfg.fournisseur === 'matomo' && Array.isArray(window._paq)) {
      window._paq.push(['trackEvent', 'ecommerce', nom, String(props.transaction_id || props.item_name || ''), Number(props.value || 0)]);
    } else if (cfg.fournisseur === 'ga4' && typeof window.gtag === 'function') {
      window.gtag('event', nom, props);
    }
  }

  function pousserEtapesInitiales() {
    const eco = cfg.ecommerce || {};
    if (eco.view_item) {
      suivreEvenement('view_item', eco.view_item);
    }
    if (eco.view_cart) {
      suivreEvenement('view_cart', eco.view_cart);
    }
    if (eco.begin_checkout) {
      suivreEvenement('begin_checkout', eco.begin_checkout);
    } else if (document.querySelector('[data-bb-commande]')) {
      suivreEvenement('begin_checkout', { currency: 'EUR' });
    }
    const confirmee = document.querySelector('[data-bb-commande-confirmee]');
    if (confirmee) {
      try {
        const infos = JSON.parse(confirmee.dataset.bbCommandeConfirmee || '{}');
        const cle = infos.id ? `bb_ana_tx_${infos.id}` : '';
        if (!cle || !sessionStorage.getItem(cle)) {
          if (cle) sessionStorage.setItem(cle, '1');
          suivreEvenement('purchase', {
            transaction_id: infos.id || '',
            value: Number(infos.total || 0),
            currency: infos.currency || 'EUR',
          });
        }
      } catch { /* ignore */ }
    }
  }

  function observerFormulairesLeads() {
    document.querySelectorAll('[data-bb-formulaire]').forEach(form => {
      const succes = form.querySelector('[data-bb-succes]');
      if (!succes) return;
      const typeForm = form.getAttribute('data-bb-formulaire') || 'formulaire';
      let envoye = !succes.hidden;
      if (envoye) {
        suivreEvenement('generate_lead', null, { form_type: typeForm });
        return;
      }
      const obs = new MutationObserver(() => {
        if (!envoye && !succes.hidden) {
          envoye = true;
          suivreEvenement('generate_lead', null, { form_type: typeForm });
          obs.disconnect();
        }
      });
      obs.observe(succes, { attributes: true, attributeFilter: ['hidden'] });
    });
  }

  document.addEventListener('bb:panier', e => {
    const ajout = e.detail?.ajout;
    if (!ajout) return;
    const qty = Number(ajout.quantite || 1);
    suivreEvenement('add_to_cart', {
      currency: 'EUR',
      items: [
        {
          item_id: String(ajout.id || ''),
          item_name: String(ajout.nom || ''),
          quantity: qty,
        },
      ],
    });
  });

  window.addEventListener('bb:consentement', e => {
    majConsentMode(e.detail || window.bbConsent);
    if (!charge && peutCharger(e.detail || window.bbConsent)) {
      demarrerFournisseur();
    }
  });

  majConsentMode();
  demarrerFournisseur();
  pousserEtapesInitiales();
  observerFormulairesLeads();
})();
