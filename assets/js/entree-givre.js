/* Page d'entrée « vitre givrée » : maintenu pour faire fondre, première visite seulement. */

const CLE_INTRO = 'bb_intro_vue';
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

function formaterTemp(progression) {
	const t = Math.round(-3 + 24 * Math.max(0, Math.min(1, progression)));
	return (t < 0 ? '−' + Math.abs(t) : String(t)) + ' °C';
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

function creerGouttes(frost) {
	const frag = document.createDocumentFragment();
	for (let i = 0; i < 14; i++) {
		const d = document.createElement('span');
		d.className = 'eg-drip';
		d.style.left = (10 + Math.random() * 80).toFixed(1) + '%';
		d.style.top = (10 + Math.random() * 60).toFixed(1) + '%';
		d.style.height = Math.round(20 + Math.random() * 50) + 'px';
		d.style.animationDelay = (Math.random() * 2.6).toFixed(2) + 's';
		frag.appendChild(d);
	}
	frost.appendChild(frag);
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
	const tempEl = overlay.querySelector('[data-eg-temp]');
	const holdBtn = overlay.querySelector('[data-eg-hold]');
	const holdLabel = overlay.querySelector('[data-eg-hold-label]');
	const ring = overlay.querySelector('[data-eg-ring]');
	const statut = overlay.querySelector('[data-eg-statut]');
	const enterBtn = overlay.querySelector('.eg-enter');
	const campfireHost = overlay.querySelector('[data-eg-campfire]');

	let melt = 0;
	let holding = false;
	let done = false;
	let dripsAjoutees = false;
	let raf = 0;
	let dernierT = 0;
	let ferme = false;
	let detruit = false;
	let dernierPalier = -1;
	let dernierPalierFeu = -1;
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
			if (!done && melt > 0) {
				synchroniserFeu(melt / 100);
			}
		}).catch(err => {
			console.error('Intro Campfire:', err);
		});
	}

	function passerAuChaud(immediat) {
		done = true;
		holding = false;
		melt = 100;
		if (raf) {
			cancelAnimationFrame(raf);
			raf = 0;
		}
		overlay.classList.add('est-chaud');
		if (frost) frost.hidden = true;
		if (edge) edge.hidden = true;
		if (snow) snow.hidden = true;
		if (cold) cold.hidden = true;
		if (warm) warm.hidden = false;
		majAccessibiliteFeu(true);
		synchroniserFeu(1);
		if (statut) statut.textContent = 'Chez vous : 21 °C. La boutique est prête.';
		if (enterBtn) {
			if (immediat) {
				enterBtn.focus({ preventScroll: true });
			} else {
				requestAnimationFrame(() => enterBtn.focus({ preventScroll: true }));
			}
		}
	}

	function appliquerEtat() {
		const r = melt * 1.35 - 10;
		if (frost) {
			const mask = melt <= 0 ? 'none' : `radial-gradient(circle at 50% 62%, transparent ${r.toFixed(1)}%, #000 ${(r + 16).toFixed(1)}%)`;
			frost.style.webkitMaskImage = mask;
			frost.style.maskImage = mask;
			frost.style.opacity = done ? '0' : '1';
			if (melt > 12 && !dripsAjoutees) {
				creerGouttes(frost);
				dripsAjoutees = true;
			}
		}
		if (edge) {
			edge.style.background = (melt <= 0 || done)
				? 'none'
				: `radial-gradient(circle at 50% 62%, transparent ${Math.max(0, r - 2).toFixed(1)}%, rgba(255,170,90,.5) ${(r + 6).toFixed(1)}%, transparent ${(r + 20).toFixed(1)}%)`;
		}
		if (snow) {
			snow.style.opacity = done ? '0' : Math.max(0, 1 - melt / 85).toFixed(2);
		}
		if (cold) {
			cold.style.opacity = melt > 70 ? Math.max(0, (100 - melt) / 30).toFixed(2) : '1';
		}
		if (ring) {
			ring.setAttribute('stroke-dashoffset', (100 - melt).toFixed(1));
		}
		if (tempEl) {
			tempEl.textContent = formaterTemp(melt / 100);
		}
		const palier = Math.floor(melt / 33);
		if (palier > dernierPalier && palier >= 1 && palier <= 2 && statut) {
			dernierPalier = palier;
			statut.textContent = 'La vitre dégivre : ' + formaterTemp(melt / 100);
		}
		const palierFeu = Math.round(melt / 5);
		if (palierFeu !== dernierPalierFeu) {
			dernierPalierFeu = palierFeu;
			synchroniserFeu(melt / 100);
		}
	}

	function boucle(maintenant) {
		raf = 0;
		if (done || ferme) return;
		const dt = dernierT ? Math.min(50, maintenant - dernierT) / 30 : 1;
		dernierT = maintenant;

		if (holding) {
			melt = Math.min(100, melt + 1.7 * dt);
		} else if (melt > 0) {
			melt = Math.max(0, melt - 0.6 * dt);
		}

		if (melt >= 100) {
			passerAuChaud(false);
			return;
		}

		appliquerEtat();
		if (holding || melt > 0) {
			raf = requestAnimationFrame(boucle);
		} else {
			dernierT = 0;
		}
	}

	function definirMaintien(actif) {
		if (done || ferme || holding === actif) return;
		holding = actif;
		if (holdBtn) holdBtn.setAttribute('aria-pressed', actif ? 'true' : 'false');
		if (holdLabel) holdLabel.textContent = actif ? 'Ça chauffe…' : 'Maintenir';
		if ((actif || melt > 0) && !raf) {
			dernierT = 0;
			raf = requestAnimationFrame(boucle);
		}
	}

	function surToucheDocument(e) {
		if (e.key === 'Escape') {
			e.preventDefault();
			fermer();
		}
	}

	function nettoyer() {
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
		holding = false;
		if (raf) {
			cancelAnimationFrame(raf);
			raf = 0;
		}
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
		holdBtn.addEventListener('contextmenu', e => e.preventDefault());
		holdBtn.addEventListener('pointerdown', e => {
			if (e.button && e.button !== 0) return;
			try { holdBtn.setPointerCapture(e.pointerId); } catch { /* ignore */ }
			definirMaintien(true);
		});
		const relacher = () => definirMaintien(false);
		holdBtn.addEventListener('pointerup', relacher);
		holdBtn.addEventListener('pointercancel', relacher);
		holdBtn.addEventListener('lostpointercapture', relacher);
		holdBtn.addEventListener('blur', relacher);
		holdBtn.addEventListener('keydown', e => {
			if (e.key === ' ' || e.key === 'Enter') {
				e.preventDefault();
				definirMaintien(true);
			}
		});
		holdBtn.addEventListener('keyup', e => {
			if (e.key === ' ' || e.key === 'Enter') {
				definirMaintien(false);
			}
		});
		holdBtn.focus({ preventScroll: true });
	}
})();
