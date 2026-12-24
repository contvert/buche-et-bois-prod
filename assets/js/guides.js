/**
 * Guides conseils : filtres de l'archive (sans rechargement) et sommaire actif au défilement.
 * Sans JavaScript : les filtres envoient le formulaire (?sujet=…) et le sommaire reste un lien d'ancre.
 */

const reduit = window.matchMedia('(prefers-reduced-motion: reduce)');

/* ---------- Archive : filtres ---------- */
function filtres() {
	const form = document.querySelector('[data-gd-filtres]');
	if (!form) return;
	const boutons = [...form.querySelectorAll('button[name="sujet"]')];
	const unes = [...document.querySelectorAll('[data-gd-une]')];
	const cartes = [...document.querySelectorAll('[data-gd-carte]')];
	const zones = [...document.querySelectorAll('[data-gd-zone]')];
	const annonce = document.querySelector('[data-gd-annonce]');

	function appliquer(sujet) {
		const visibles = unes.filter((u) => !sujet || u.dataset.sujet === sujet);
		const premier = visibles[0];
		unes.forEach((u) => { u.hidden = u !== premier; });
		cartes.forEach((c, i) => {
			const ok = !sujet || c.dataset.sujet === sujet;
			c.hidden = !ok || (premier && unes.indexOf(premier) === i);
		});
		boutons.forEach((b) => b.setAttribute('aria-pressed', String(b.value === sujet)));
		// Rejoue l'apparition (alternance de deux animations identiques, comme la maquette).
		if (!reduit.matches) zones.forEach((z) => z.classList.toggle('is-rejoue'));
		if (annonce) annonce.textContent = `${visibles.length} guide${visibles.length > 1 ? 's' : ''} affiché${visibles.length > 1 ? 's' : ''}.`;
		const url = new URL(window.location.href);
		if (sujet) url.searchParams.set('sujet', sujet); else url.searchParams.delete('sujet');
		history.replaceState(null, '', url);
	}

	form.addEventListener('submit', (e) => {
		e.preventDefault();
		const bouton = e.submitter;
		if (bouton && bouton.name === 'sujet') appliquer(bouton.value);
	});
}

/* ---------- Article : sommaire actif ---------- */
function sommaire() {
	const nav = document.querySelector('[data-gd-sommaire]');
	if (!nav) return;
	const liens = [...nav.querySelectorAll('a[href^="#"]')];
	const sections = liens.map((a) => document.getElementById(decodeURIComponent(a.hash.slice(1)))).filter(Boolean);
	if (!sections.length) return;

	let actif = null;
	function activer(i) {
		if (i === actif) return;
		actif = i;
		liens.forEach((a, j) => {
			if (j === i) a.setAttribute('aria-current', 'true'); else a.removeAttribute('aria-current');
		});
	}

	// Section active : la dernière dont le titre est arrivé en haut de la fenêtre (à 120 px près, ou au cinquième sur petit écran).
	let attente = false;
	function calculer() {
		attente = false;
		const seuil = Math.min(120, window.innerHeight * 0.2);
		let i = 0;
		sections.forEach((s, j) => { if (s.getBoundingClientRect().top <= seuil) i = j; });
		// En bas de page, la dernière section est active même si elle est courte.
		if (window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 2) {
			const derniere = sections[sections.length - 1].getBoundingClientRect();
			if (derniere.top < window.innerHeight) i = sections.length - 1;
		}
		activer(i);
	}
	function planifier() {
		if (!attente) { attente = true; requestAnimationFrame(calculer); }
	}
	window.addEventListener('scroll', planifier, { passive: true });
	window.addEventListener('resize', planifier);
	calculer();

	// Clic ou Entrée sur un lien : la section reçoit le focus (lecteurs d'écran, Tab suivant).
	liens.forEach((a, j) => {
		a.addEventListener('click', () => {
			const cible = sections[j];
			if (!cible) return;
			cible.setAttribute('tabindex', '-1');
			cible.focus({ preventScroll: true });
			activer(j);
		});
	});
}

filtres();
sommaire();
