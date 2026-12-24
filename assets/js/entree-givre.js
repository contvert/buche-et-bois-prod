/* Page d'entrée « vitre givrée » : clic ou Entrée → état chaud → entrée automatique dans la boutique après 3 s. */

const CLE_INTRO = 'bb_intro_vue';
const DELAI_REDIRECTION_MS = 3000;
const RE_ROBOT = /bot|crawl|spider|slurp|mediapartners|bingpreview|facebookexternalhit|twitterbot|linkedinbot|whatsapp|telegrambot|applebot|duckduckbot|yandex|baiduspider|semrush|ahrefs|mj12bot|dotbot|petalbot|lighthouse|pagespeed|chrome-lighthouse|gtmetrix|pingdom|ptst|headlesschrome/i;

function dejaVue() {
	try {
		if (localStorage.getItem(CLE_INTRO) === '1') return true;
	} catch { /* navigation privée */ }
	try {
		return sessionStorage.getItem(CLE_INTRO) === '1';
	} catch {
		return false;
	}
}

function memoriserVue() {
	try {
		localStorage.setItem(CLE_INTRO, '1');
	} catch { /* navigation privée */ }
	try {
		sessionStorage.setItem(CLE_INTRO, '1');
	} catch { /* ignore */ }
}

function peuplerParticules(racine) {
	const embers = racine.querySelector('[data-eg-embers]');
	if (embers) {
		const frag = document.createDocumentFragment();
		for (let i = 0; i < 26; i++) {
			const s = document.createElement('span');
			s.className = 'eg-emb';
			s.style.left = (30 + Math.random() * 40).toFixed(1) + '%';
			s.style.setProperty('--dx', Math.round((Math.random() - 0.5) * 160) + 'px');
			s.style.animationDuration = (3 + Math.random() * 3).toFixed(2) + 's';
			s.style.animationDelay = (Math.random() * 4).toFixed(2) + 's';
			frag.appendChild(s);
		}
		embers.appendChild(frag);
	}

	const snow = racine.querySelector('[data-eg-snow]');
	if (snow) {
		const frag = document.createDocumentFragment();
		for (let i = 0; i < 90; i++) {
			const s = document.createElement('span');
			s.className = i % 3 === 0 ? 'eg-flake eg-far' : 'eg-flake';
			s.style.left = (Math.random() * 100).toFixed(1) + '%';
			const size = (2 + Math.random() * 5).toFixed(1) + 'px';
			s.style.width = size;
			s.style.height = size;
			s.style.setProperty('--dx', Math.round((Math.random() - 0.3) * 120) + 'px');
			s.style.animationDuration = (6 + Math.random() * 8).toFixed(2) + 's';
			s.style.animationDelay = (-Math.random() * 14).toFixed(2) + 's';
			frag.appendChild(s);
		}
		snow.appendChild(frag);
	}
}

(() => {
	const tpl = document.getElementById('bb-entree-tpl');
	if (!tpl) return;

	const force = tpl.dataset.force === '1';
	if (!force) {
		if (window.location.hash) return;
		if (navigator.webdriver === true || RE_ROBOT.test(navigator.userAgent || '')) return;
		if (dejaVue()) return;
	}

	const clone = tpl.content.cloneNode(true);
	const overlay = clone.getElementById('bb-entree');
	if (!overlay) return;

	const precedent = document.activeElement;
	const inertes = [];
	const ignorer = new Set(['SCRIPT', 'STYLE', 'TEMPLATE', 'LINK']);
	for (const el of Array.from(document.body.children)) {
		if (!ignorer.has(el.tagName) && !el.inert) {
			el.inert = true;
			inertes.push(el);
		}
	}

	document.documentElement.classList.add('bb-entree-ouverte');
	document.body.appendChild(clone);

	const reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	const frost = overlay.querySelector('[data-eg-frost]');
	const edge = overlay.querySelector('[data-eg-edge]');
	const snow = overlay.querySelector('[data-eg-snow]');
	const cold = overlay.querySelector('[data-eg-cold]');
	const warm = overlay.querySelector('[data-eg-warm]');
	const holdBtn = overlay.querySelector('[data-eg-hold]');
	const statut = overlay.querySelector('[data-eg-statut]');
	const enterBtn = overlay.querySelector('.eg-enter');
	const campfireHost = overlay.querySelector('[data-eg-campfire]');

	let done = false;
	let ferme = false;
	let detruit = false;
	let timerRedirection = 0;
	let campfireCtrl = null;
	let campfireOptions = { flameHeight: 140, fireIntensity: 195 };

	function majAccessibiliteFeu(actif) {
		const canvas = campfireHost?.querySelector('canvas');
		if (!canvas) return;
		canvas.setAttribute('aria-label', 'Feu de bois interactif. Glissez une bûche avec la souris, ou choisissez une bûche avec les flèches puis Espace pour la déplacer.');
		canvas.tabIndex = (actif && !reduce) ? 0 : -1;
		if (actif) {
			canvas.removeAttribute('aria-hidden');
		} else {
			canvas.setAttribute('aria-hidden', 'true');
		}
	}

	function synchroniserFeu(progression) {
		if (!campfireCtrl) return;
		const p = Math.max(0, Math.min(1, progression));
		const hCible = campfireOptions.flameHeight ?? 140;
		const iCible = campfireOptions.fireIntensity ?? 195;
		const hMin = Math.min(95, hCible);
		const iMin = Math.min(115, iCible);
		campfireCtrl.update({
			flameHeight: Math.round(hMin + (hCible - hMin) * p),
			fireIntensity: Math.round(iMin + (iCible - iMin) * p),
		}).catch(() => {});
	}

	function detruireFeu() {
		if (detruit) return;
		detruit = true;
		try {
			campfireCtrl?.destroy();
		} catch { /* ignore */ }
		campfireCtrl = null;
	}

	if (campfireHost) {
		Promise.all([
			import('../vendor/campfire/src/campfire.js'),
			import('../vendor/campfire/campfire.options.js'),
		]).then(([{ mountCampfire }, optsMod]) => {
			if (detruit || ferme) return;
			campfireOptions = optsMod.default || campfireOptions;
			const initial = (done || reduce)
				? campfireOptions
				: {
					flameHeight: Math.min(95, campfireOptions.flameHeight ?? 140),
					fireIntensity: Math.min(115, campfireOptions.fireIntensity ?? 195),
				};
			campfireCtrl = mountCampfire(campfireHost, initial);
			majAccessibiliteFeu(done);
		}).catch(err => {
			console.error('Intro Campfire:', err);
		});
	}

	function annulerRedirection() {
		if (timerRedirection) {
			clearTimeout(timerRedirection);
			timerRedirection = 0;
		}
	}

	function passerAuChaud(immediat) {
		if (done || ferme) return;
		done = true;
		overlay.classList.add('est-chaud');
		if (frost) frost.hidden = true;
		if (edge) edge.hidden = true;
		if (snow) snow.hidden = true;
		if (cold) cold.hidden = true;
		if (warm) warm.hidden = false;
		majAccessibiliteFeu(true);
		synchroniserFeu(1);
		if (statut) statut.textContent = 'Chez vous : 21 °C. Entrée dans la boutique dans 3 secondes.';
		if (enterBtn) {
			if (immediat) {
				enterBtn.focus({ preventScroll: true });
			} else {
				requestAnimationFrame(() => enterBtn.focus({ preventScroll: true }));
			}
		}
		annulerRedirection();
		timerRedirection = window.setTimeout(() => {
			timerRedirection = 0;
			fermer();
		}, DELAI_REDIRECTION_MS);
	}

	function surToucheDocument(e) {
		if (e.key === 'Escape') {
			e.preventDefault();
			fermer();
			return;
		}
		if (e.key === 'Enter' && !done && !ferme) {
			if (e.target && typeof e.target.closest === 'function' && e.target.closest('[data-eg-fermer]')) {
				return;
			}
			e.preventDefault();
			passerAuChaud(false);
		}
	}

	function nettoyer() {
		annulerRedirection();
		detruireFeu();
		overlay.remove();
		for (const el of inertes) el.inert = false;
		document.documentElement.classList.remove('bb-entree-ouverte');
		const cible = document.getElementById('contenu');
		if (precedent && precedent.isConnected && typeof precedent.focus === 'function') {
			precedent.focus({ preventScroll: true });
		} else if (cible) {
			cible.focus({ preventScroll: true });
		}
		window.dispatchEvent(new CustomEvent('bb:entree-fermee'));
	}

	function fermer() {
		if (ferme) return;
		ferme = true;
		annulerRedirection();
		document.removeEventListener('keydown', surToucheDocument);
		memoriserVue();
		if (reduce) {
			nettoyer();
			return;
		}
		overlay.classList.add('est-fermeture');
		let fait = false;
		const achever = () => {
			if (fait) return;
			fait = true;
			nettoyer();
		};
		overlay.addEventListener('transitionend', achever, { once: true });
		setTimeout(achever, 400);
	}

	document.addEventListener('keydown', surToucheDocument);
	for (const btn of overlay.querySelectorAll('[data-eg-fermer]')) {
		btn.addEventListener('click', fermer);
	}

	if (reduce) {
		passerAuChaud(true);
		return;
	}

	peuplerParticules(overlay);

	if (holdBtn) {
		holdBtn.addEventListener('click', () => passerAuChaud(false));
		holdBtn.addEventListener('keydown', e => {
			if (e.key === ' ' || e.key === 'Enter') {
				e.preventDefault();
				passerAuChaud(false);
			}
		});
		holdBtn.focus({ preventScroll: true });
	}
})();
