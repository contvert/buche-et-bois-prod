// Formulaire d'inscription aux alertes de saison dans le pied de page.
import { config } from './lib/config.js';
import { MESSAGES } from './lib/formulaire.js';

const form = document.querySelector('form[data-bb-formulaire="alertes"]');
if (form) {
  const email = form.elements.email;
  const accord = form.elements.consentement;
  const bouton = form.querySelector('[data-bb-envoyer]');
  const etat = form.querySelector('[data-bb-etat]');
  const errEmail = form.querySelector('[data-bb-erreur="email"]');
  const errAccord = form.querySelector('[data-bb-erreur="consentement"]');
  let tente = false;
  let occupe = false;
  form.noValidate = true;

  function poserEtat(message, erreur) {
    if (!etat) return;
    etat.textContent = message || '';
    etat.classList.toggle('bb-givre', !!erreur);
    etat.hidden = !message;
  }

  function valider() {
    const e = {};
    const v = email?.value.trim() || '';
    if (!v) e.email = 'Indiquez votre adresse e-mail.';
    else if (email.validity.typeMismatch || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) e.email = `${MESSAGES.email}.`;
    if (!accord?.checked) e.consentement = 'Cochez la case pour accepter de recevoir les alertes.';
    return e;
  }

  function afficherErreurs(e, message) {
    if (email) {
      if (e.email) email.setAttribute('aria-invalid', 'true');
      else email.removeAttribute('aria-invalid');
    }
    if (errEmail) errEmail.textContent = e.email || '';
    if (accord) {
      if (e.consentement) accord.setAttribute('aria-invalid', 'true');
      else accord.removeAttribute('aria-invalid');
    }
    if (errAccord) errAccord.textContent = e.consentement || '';
    const texte = message || e.email || e.consentement || '';
    poserEtat(texte, !!texte);
  }

  function chargement(actif) {
    occupe = actif;
    if (bouton) {
      bouton.setAttribute('aria-busy', String(actif));
      bouton.disabled = actif;
      const cernes = bouton.querySelector('.fo-envoyer__cernes');
      if (cernes) cernes.hidden = !actif;
    }
  }

  async function poster(formNonce, identifiants) {
    const headers = { 'X-BB-Form-Nonce': formNonce || '', Accept: 'application/json' };
    if (identifiants === 'same-origin' && config().nonce) {
      headers['X-WP-Nonce'] = config().nonce;
    }
    return fetch(`${config().api}formulaire/alertes`, {
      method: 'POST',
      body: new FormData(form),
      headers,
      credentials: identifiants,
    });
  }

  async function envoyer() {
    let reponse = await poster(config().formNonce, 'same-origin');
    let corps = await reponse.json().catch(() => ({}));
    if (reponse.status === 403 && /nonce/.test(corps.code || '')) {
      const jeton = await fetch(`${config().api}formulaire/jeton`, { credentials: 'omit', cache: 'no-store' }).then(r => r.json()).catch(() => ({}));
      if (jeton.nonce) {
        config().formNonce = jeton.nonce;
        reponse = await poster(jeton.nonce, 'omit');
        corps = await reponse.json().catch(() => ({}));
      }
    }
    return { statut: reponse.status, corps };
  }

  function resetTurnstile() {
    if (!window.turnstile?.reset) return;
    for (const w of form.querySelectorAll('.cf-turnstile')) {
      try { window.turnstile.reset(w); } catch { /* widget non prêt */ }
    }
  }

  function verifierTurnstile() {
    if (!form.querySelector('.cf-turnstile')) return true;
    const champ = form.querySelector('input[name="cf-turnstile-response"]');
    return !!(champ && champ.value.trim());
  }

  const revalider = () => {
    if (!tente) return;
    const e = valider();
    afficherErreurs(e, e.email || e.consentement || '');
  };
  email?.addEventListener('input', revalider);
  accord?.addEventListener('change', revalider);

  form.addEventListener('submit', async ev => {
    ev.preventDefault();
    if (occupe) return;
    tente = true;
    const e = valider();
    if (e.email || e.consentement) {
      afficherErreurs(e);
      (e.email ? email : accord)?.focus();
      return;
    }
    if (!verifierTurnstile()) {
      poserEtat('Veuillez patienter pendant la vérification anti-robot avant d’envoyer.', true);
      return;
    }
    chargement(true);
    try {
      const { statut, corps: r } = await envoyer();
      resetTurnstile();
      if (statut === 200 && r.ok) {
        tente = false;
        afficherErreurs({}, '');
        poserEtat(r.message || 'Inscription enregistrée.', false);
        if (email) email.value = '';
        if (accord) accord.checked = false;
        return;
      }
      if (statut === 400 && r.erreurs) {
        afficherErreurs(r.erreurs, r.message);
        (r.erreurs.email ? email : accord)?.focus();
        return;
      }
      afficherErreurs({}, r.message || MESSAGES.envoi);
    } catch {
      resetTurnstile();
      afficherErreurs({}, MESSAGES.reseau);
    } finally {
      chargement(false);
    }
  });
}
