// Formulaires maison (contact, réclamation, alertes) : validation, erreurs en givre, envoi, succès.
// Balisage attendu (gabarits template-parts/formulaires/*.php) :
//   form[data-bb-formulaire="contact|reclamation|alertes"]
//     [data-bb-corps]            contenu masqué après succès
//     [data-bb-erreur="champ"]   message d'erreur du champ (id = <id du champ>-err)
//     [data-bb-resume]           message général (givre, role=alert)
//     [data-bb-envoyer]          bouton (chargement en cernes)
//     [data-bb-annonce]          zone polie pour lecteurs d'écran
//     [data-bb-succes]           panneau de succès ([data-bb-succes-nom], [data-bb-succes-mail])
//     [data-bb-reinitialiser]    « Envoyer un autre message »
//     [data-bb-garder]           valeurs conservées après succès (identité)
// Sans JavaScript, le formulaire poste vers admin-post.php (repli serveur).
import { config } from './config.js';

export const MESSAGES = {
  requis: 'Champ requis',
  email: 'Adresse e-mail invalide',
  long: 'Texte trop long',
  consentement: 'Accord requis pour envoyer',
  resume: 'Merci de compléter les champs signalés.',
  envoi: "L'envoi a échoué. Réessayez dans un instant.",
  reseau: 'Connexion impossible. Vérifiez votre réseau, puis réessayez.',
  cours: 'Envoi en cours…',
};

const champsNommes = form => Array.from(form.elements).filter(el => el.name && !el.disabled && el.type !== 'hidden' && el.name !== 'bb_pm' && el.name !== 'cf-turnstile-response' && !el.closest('[hidden]'));

function reinitialiserTurnstile(form) {
  if (!window.turnstile?.reset) return;
  for (const w of form.querySelectorAll('.cf-turnstile')) {
    try { window.turnstile.reset(w); } catch { /* widget non prêt */ }
  }
}

function jetonTurnstileManquant(form) {
  const widget = form.querySelector('.cf-turnstile');
  if (!widget) return false;
  const champ = form.querySelector('input[name="cf-turnstile-response"]');
  return !(champ && champ.value.trim());
}

// Message d'erreur d'un élément selon sa validité native (attributs required, type, pattern, maxlength).
function messageNatif(el) {
  const v = el.validity;
  if (v.valid) return '';
  if (v.valueMissing) return el.name === 'consentement' ? MESSAGES.consentement : MESSAGES.requis;
  if (v.typeMismatch && el.type === 'email') return MESSAGES.email;
  if (v.patternMismatch) return el.dataset.bbMotif || MESSAGES.requis;
  if (v.tooLong) return MESSAGES.long;
  return el.validationMessage || MESSAGES.requis;
}

export function brancherFormulaire(form, options = {}) {
  const type = form.dataset.bbFormulaire;
  const corps = form.querySelector('[data-bb-corps]');
  const succes = form.querySelector('[data-bb-succes]');
  const resume = form.querySelector('[data-bb-resume]');
  const bouton = form.querySelector('[data-bb-envoyer]');
  const annonce = form.querySelector('[data-bb-annonce]');
  let tente = false;
  let occupe = false;
  form.noValidate = true; // messages et style givre maison à la place des bulles du navigateur

  const zoneErreur = nom => form.querySelector(`[data-bb-erreur="${CSS.escape(nom)}"]`);
  const elements = nom => Array.from(form.elements).filter(el => el.name === nom);

  function poserErreur(nom, message) {
    const zone = zoneErreur(nom);
    if (zone) { zone.textContent = message || ''; zone.hidden = !message; }
    elements(nom).forEach(el => {
      if (message) el.setAttribute('aria-invalid', 'true'); else el.removeAttribute('aria-invalid');
      el.closest('.fo-champ, .fo-groupe, .fo-accord-bloc')?.classList.toggle('est-invalide', !!message);
    });
  }

  function poserResume(message) {
    if (!resume) return;
    resume.textContent = message || '';
    resume.hidden = !message;
  }

  // Validation : erreurs natives + règles propres au formulaire (options.valider).
  function valider() {
    const erreurs = {};
    for (const el of champsNommes(form)) {
      if (erreurs[el.name]) continue;
      const m = messageNatif(el);
      if (m) erreurs[el.name] = m;
    }
    Object.assign(erreurs, options.valider ? options.valider(form) : {});
    return erreurs;
  }

  function afficher(erreurs, message) {
    const noms = new Set([...champsNommes(form).map(el => el.name), ...Object.keys(erreurs)]);
    noms.forEach(nom => poserErreur(nom, erreurs[nom] || ''));
    const liste = Object.keys(erreurs);
    poserResume(liste.length ? (message || options.resume?.(erreurs) || MESSAGES.resume) : '');
    options.apresErreurs?.(erreurs, message);
    return liste;
  }

  function focaliserPremiere(liste) {
    const premier = champsNommes(form).find(el => liste.includes(el.name));
    if (premier) {
      const cible = premier.type === 'radio' ? (elements(premier.name).find(r => r.checked) || premier) : premier;
      cible.focus();
    } else if (resume && !resume.hidden) {
      resume.setAttribute('tabindex', '-1'); resume.focus();
    }
  }

  // Après une première tentative, chaque champ se revalide pendant la saisie (comme la maquette).
  const revalider = e => {
    const el = e.target;
    if (!tente || !el.name) return;
    const toutes = valider();
    poserErreur(el.name, toutes[el.name] || '');
    if (!Object.keys(toutes).length) poserResume('');
  };
  form.addEventListener('input', revalider);
  form.addEventListener('change', revalider);

  function chargement(actif) {
    occupe = actif;
    if (bouton) {
      bouton.setAttribute('aria-busy', String(actif));
      bouton.disabled = actif;
      const cernes = bouton.querySelector('.fo-envoyer__cernes');
      if (cernes) cernes.hidden = !actif;
    }
    if (annonce) annonce.textContent = actif ? MESSAGES.cours : '';
  }

  async function poster(formNonce, identifiants) {
    const headers = { 'X-BB-Form-Nonce': formNonce || '', Accept: 'application/json' };
    if (identifiants === 'same-origin' && config().nonce) {
      headers['X-WP-Nonce'] = config().nonce;
    }
    return fetch(`${config().api}formulaire/${type}`, {
      method: 'POST',
      body: new FormData(form),
      headers,
      credentials: identifiants,
    });
  }

  async function envoyer() {
    let reponse = await poster(config().formNonce, 'same-origin');
    let corpsJson = await reponse.json().catch(() => ({}));
    // Page servie depuis un cache avec un nonce expiré : on en demande un neuf, une seule fois.
    if (reponse.status === 403 && /nonce/.test(corpsJson.code || '')) {
      const jeton = await fetch(`${config().api}formulaire/jeton`, { credentials: 'omit', cache: 'no-store' }).then(r => r.json()).catch(() => ({}));
      if (jeton.nonce) {
        config().formNonce = jeton.nonce;
        reponse = await poster(jeton.nonce, 'omit');
        corpsJson = await reponse.json().catch(() => ({}));
      }
    }
    return { statut: reponse.status, corps: corpsJson };
  }

  function montrerSucces(donnees = {}) {
    if (options.succes) { options.succes(donnees); return; }
    const nom = form.querySelector('[data-bb-succes-nom]');
    const mail = form.querySelector('[data-bb-succes-mail]');
    if (nom) nom.textContent = donnees.prenom ? `, ${donnees.prenom}` : '';
    if (mail) mail.textContent = donnees.email || 'votre e-mail';
    if (corps) corps.hidden = true;
    if (succes) { succes.hidden = false; succes.focus({ preventScroll: true }); succes.scrollIntoView({ block: 'nearest' }); }
  }

  function reinitialiser() {
    Array.from(form.elements).forEach(el => {
      if (!el.name || el.type === 'hidden' || el.hasAttribute('data-bb-garder')) return;
      if (el.type === 'checkbox' || el.type === 'radio') el.checked = false;
      else el.value = '';
    });
    tente = false;
    afficher({});
    reinitialiserTurnstile(form);
    options.apresReinitialisation?.();
    if (succes) succes.hidden = true;
    if (corps) corps.hidden = false;
    champsNommes(form).find(el => !el.value && el.type !== 'radio' && el.type !== 'checkbox')?.focus();
  }

  form.querySelector('[data-bb-reinitialiser]')?.addEventListener('click', e => { e.preventDefault(); reinitialiser(); });

  form.addEventListener('submit', async e => {
    e.preventDefault();
    if (occupe) return;
    tente = true;
    const liste = afficher(valider());
    if (liste.length) { focaliserPremiere(liste); return; }
    if (jetonTurnstileManquant(form)) {
      poserResume('Veuillez patienter pendant la vérification anti-robot avant d’envoyer.');
      focaliserPremiere([]);
      return;
    }
    chargement(true);
    try {
      const { statut, corps: r } = await envoyer();
      if (statut === 200 && r.ok) { tente = false; reinitialiserTurnstile(form); montrerSucces(r.donnees || {}); return; }
      reinitialiserTurnstile(form);
      if (statut === 400 && r.erreurs) { focaliserPremiere(afficher(r.erreurs, r.message)); return; }
      afficher({}); poserResume(r.message || MESSAGES.envoi); focaliserPremiere([]);
    } catch {
      reinitialiserTurnstile(form);
      afficher({}); poserResume(MESSAGES.reseau); focaliserPremiere([]);
    } finally {
      chargement(false);
    }
  });

  return { reinitialiser, valider, afficher };
}
