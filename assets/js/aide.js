// Page Aide : FAQ cherchable (sans accents), filtre par thème, accordéons ; suivi de commande sans compte.
import { config, norm, esc } from './lib/config.js';

const racine = document.querySelector('[data-bb-page-aide]');
if (racine) {
  initFaq();
  initSuivi();
}

/* ---------------------------------------------------------------- FAQ */
function initFaq() {
  const champ = racine.querySelector('[data-ai-q]');
  const recherche = racine.querySelector('[data-ai-recherche]');
  const titre = racine.querySelector('[data-ai-titre]');
  const tout = racine.querySelector('[data-ai-tout]');
  const vide = racine.querySelector('[data-ai-vide]');
  const videQ = racine.querySelector('[data-ai-vide-q]');
  const annonce = racine.querySelector('[data-ai-annonce]');
  const themes = Array.from(racine.querySelectorAll('[data-ai-theme]'));
  const items = Array.from(racine.querySelectorAll('.ai-q')).map(el => ({
    el,
    cat: el.dataset.aiCat,
    btn: el.querySelector('.ai-q__b'),
    texte: norm(el.querySelector('.ai-q__t').textContent + ' ' + el.querySelector('.ai-q__r').textContent),
  }));
  if (!champ || !items.length) return;

  const noms = Object.fromEntries(themes.map(b => [b.dataset.aiTheme, b.querySelector('.ai-theme__nom').textContent]));
  let theme = null;
  let minuterie = 0;
  titre.tabIndex = -1;

  const ouvrir = cible => items.forEach(i => {
    const o = i === cible;
    i.btn.setAttribute('aria-expanded', String(o));
    i.el.toggleAttribute('data-open', o);
  });
  const visibles = () => items.filter(i => !i.el.hidden);

  function appliquer({ annoncer = true } = {}) {
    const brut = champ.value.trim();
    const n = norm(brut);
    const vus = items.filter(i => {
      const ok = (!theme || i.cat === theme) && (!n || i.texte.includes(n));
      i.el.hidden = !ok;
      return ok;
    });
    titre.textContent = n ? `${vus.length} réponse${vus.length > 1 ? 's' : ''}` : (theme ? noms[theme] : 'Questions fréquentes');
    tout.hidden = !(theme || n);
    vide.hidden = vus.length > 0;
    videQ.textContent = brut;
    themes.forEach(b => b.setAttribute('aria-pressed', String(b.dataset.aiTheme === theme)));
    ouvrir(vus[0] || null); // comme la maquette : la première réponse visible s'ouvre
    // Adresse partageable (?q=), identique au filtrage serveur sans JavaScript.
    const url = new URL(location.href);
    if (brut) url.searchParams.set('q', brut); else url.searchParams.delete('q');
    history.replaceState(history.state, '', url);
    if (annoncer) {
      clearTimeout(minuterie);
      minuterie = setTimeout(() => {
        annonce.textContent = vus.length
          ? `${vus.length} question${vus.length > 1 ? 's' : ''} affichée${vus.length > 1 ? 's' : ''}.`
          : `Aucune réponse pour « ${brut} ».`;
      }, 450);
    }
  }

  champ.addEventListener('input', () => appliquer());
  recherche?.addEventListener('submit', e => { e.preventDefault(); appliquer(); });

  themes.forEach(b => b.addEventListener('click', () => {
    theme = theme === b.dataset.aiTheme ? null : b.dataset.aiTheme;
    appliquer();
  }));

  tout.addEventListener('click', e => {
    e.preventDefault();
    theme = null;
    champ.value = '';
    appliquer();
    titre.focus();
  });

  items.forEach(i => {
    i.btn.addEventListener('click', () => ouvrir(i.btn.getAttribute('aria-expanded') === 'true' ? null : i));
    // Flèches haut / bas, Début, Fin entre les questions visibles (modèle accordéon WAI-ARIA).
    i.btn.addEventListener('keydown', e => {
      const liste = visibles();
      const k = liste.indexOf(i);
      const cible = { ArrowDown: liste[k + 1] || liste[0], ArrowUp: liste[k - 1] || liste[liste.length - 1], Home: liste[0], End: liste[liste.length - 1] }[e.key];
      if (cible) { e.preventDefault(); cible.btn.focus(); }
    });
  });

  // État initial : recherche venue de l'adresse ou du navigateur (retour arrière).
  if (champ.value.trim()) appliquer({ annoncer: false });
}

/* ---------------------------------------------------------------- Suivi */
const MESSAGES = {
  champs: 'Renseignez le numéro de commande et l\'e-mail.',
  panne: 'Le suivi est momentanément indisponible. Réessayez dans un instant ou appelez-nous.',
  reseau: 'Connexion impossible. Vérifiez votre réseau puis réessayez.',
};
const MARQUES = { faite: '✓', actuelle: '•', 'a-venir': '' };
const ETATS = { faite: 'étape terminée', actuelle: 'étape en cours', 'a-venir': 'à venir' };

function rendu(d) {
  if (!d.trouve) return `<p class="bb-givre ai-suivi__neutre">${esc(d.message)}</p>`;
  const etapes = (d.etapes || []).map((e, i) => `
    <li class="ai-etape ai-etape--${esc(e.etat)}"${e.etat === 'actuelle' ? ' aria-current="step"' : ''} style="--ai-dl: ${(i * 0.15).toFixed(2)}s">
      <span class="ai-etape__rail" aria-hidden="true"><span class="ai-etape__m">${MARQUES[e.etat] ?? ''}</span><span class="ai-etape__l"></span></span>
      <span class="ai-etape__txt"><strong>${esc(e.t)}</strong><span>${esc(e.d + (e.date !== '—' ? ' · ' + e.date : ''))}</span><span class="bb-sr"> (${ETATS[e.etat] ?? ''})</span></span>
    </li>`).join('');
  return `<div class="ai-suivi__res">
    <span class="ai-suivi__k">COMMANDE ${esc(d.numero)}</span>
    <p class="ai-suivi__statut${d.attente ? ' bb-givre' : ''}"><strong>${esc(d.statut)}</strong> ${esc(d.texte)}</p>
    <ol class="ai-etapes" aria-label="Étapes du suivi">${etapes}</ol>
    ${d.creneau ? `<p class="ai-suivi__creneau"><span class="ai-suivi__k">CRÉNEAU</span><strong>${esc(d.creneau)}</strong></p>` : ''}
  </div>`;
}

function initSuivi() {
  const form = racine.querySelector('[data-ai-suivi-form]');
  if (!form) return;
  const num = form.querySelector('[data-ai-suivi-num]');
  const mail = form.querySelector('[data-ai-suivi-mail]');
  const btn = form.querySelector('[data-ai-suivi-btn]');
  const err = form.querySelector('[data-ai-suivi-err]');
  const zone = racine.querySelector('[data-ai-suivi-res]');
  const annonce = racine.querySelector('[data-ai-suivi-annonce]');
  const cfg = config();
  let enCours = false;

  const erreur = msg => { err.hidden = false; err.textContent = msg; };
  const effacer = () => { err.hidden = true; err.textContent = ''; [num, mail].forEach(c => c.removeAttribute('aria-invalid')); };

  form.addEventListener('submit', async e => {
    e.preventDefault();
    if (enCours) return;
    effacer();
    const n = num.value.trim();
    const m = mail.value.trim();
    if (!n || !m) {
      if (!n) num.setAttribute('aria-invalid', 'true');
      if (!m) mail.setAttribute('aria-invalid', 'true');
      zone.innerHTML = '';
      erreur(MESSAGES.champs);
      (n ? mail : num).focus();
      return;
    }
    const widgetTs = form.querySelector('.cf-turnstile');
    const tokenTs = widgetTs ? (form.querySelector('input[name="cf-turnstile-response"]')?.value.trim() || '') : '';
    if (widgetTs && !tokenTs) {
      zone.innerHTML = '';
      erreur('Veuillez patienter pendant la vérification anti-robot avant d’envoyer.');
      return;
    }
    enCours = true;
    btn.setAttribute('aria-busy', 'true');
    annonce.textContent = '';
    try {
      const r = await fetch(cfg.api + 'suivi', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce || '' },
        body: JSON.stringify({ commande: n, email: m, turnstile: tokenTs }),
      });
      const d = await r.json().catch(() => ({}));
      if (r.ok) {
        zone.innerHTML = rendu(d);
        annonce.textContent = d.trouve ? `Commande ${d.numero} : ${d.statut}.` : d.message;
      } else {
        zone.innerHTML = '';
        erreur(d.message || MESSAGES.panne);
      }
    } catch {
      zone.innerHTML = '';
      erreur(MESSAGES.reseau);
    } finally {
      if (widgetTs && window.turnstile?.reset) {
        try { window.turnstile.reset(widgetTs); } catch { /* widget non prêt */ }
      }
      enCours = false;
      btn.removeAttribute('aria-busy');
    }
  });
}
