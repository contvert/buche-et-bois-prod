/* Gestion du consentement cookies (RGPD / CNIL) sans aucun traceur avant accord. */

const NOM_COOKIE = 'bb_consent';
const DUREE_S = 15552000; // 6 mois (180 jours, recommandation CNIL).
const RE_ROBOT = /bot|crawl|spider|slurp|mediapartners|bingpreview|facebookexternalhit|twitterbot|linkedinbot|whatsapp|telegrambot|applebot|duckduckbot|yandex|baiduspider|semrush|ahrefs|mj12bot|dotbot|petalbot|lighthouse|pagespeed|chrome-lighthouse|gtmetrix|pingdom|ptst|headlesschrome/i;

function lireConsentement() {
	const paires = (document.cookie || '').split(';').map(s => s.trim());
	for (const p of paires) {
		if (!p.startsWith(NOM_COOKIE + '=')) continue;
		const params = new URLSearchParams(p.slice(NOM_COOKIE.length + 1));
		if (params.get('v') === '1') {
			return {
				necessaires: true,
				audience: params.get('audience') === '1',
				choisi: true,
			};
		}
	}
	return { necessaires: true, audience: false, choisi: false };
}

function majGoogleConsent(audience) {
	window.dataLayer = window.dataLayer || [];
	if (typeof window.gtag !== 'function') {
		window.gtag = function gtag() { window.dataLayer.push(arguments); };
	}
	const etat = audience ? 'granted' : 'denied';
	window.gtag('consent', 'update', {
		ad_storage: etat,
		ad_user_data: etat,
		ad_personalization: etat,
		analytics_storage: etat,
	});
}

function ecrireConsentement(audience) {
	const etat = { necessaires: true, audience: Boolean(audience), choisi: true };
	const sec = window.location.protocol === 'https:' ? '; Secure' : '';
	document.cookie = `${NOM_COOKIE}=v=1&audience=${etat.audience ? '1' : '0'}; Max-Age=${DUREE_S}; Path=/; SameSite=Lax${sec}`;
	window.bbConsent = etat;
	majGoogleConsent(etat.audience);
	window.dispatchEvent(new CustomEvent('bb:consentement', { detail: etat }));
	return etat;
}

(() => {
	window.bbConsent = lireConsentement();

	const tpl = document.getElementById('bb-cookies-tpl');
	if (!tpl) return;

	let precedent = null;

	function fermer(restaurerFocus) {
		const actuel = document.getElementById('bb-cookies');
		if (actuel) actuel.remove();
		document.removeEventListener('keydown', surEchap);
		if (restaurerFocus && precedent && precedent.isConnected && typeof precedent.focus === 'function') {
			precedent.focus({ preventScroll: true });
		}
	}

	function surEchap(e) {
		if (e.key === 'Escape' && window.bbConsent.choisi) {
			e.preventDefault();
			fermer(true);
		}
	}

	function afficher(ouvrirPrefs = false) {
		if (document.getElementById('bb-cookies')) return;
		precedent = document.activeElement;
		const clone = tpl.content.cloneNode(true);
		const boite = clone.getElementById('bb-cookies');
		if (!boite) return;

		const prefs = boite.querySelector('#bb-ck-prefs');
		const btnPerso = boite.querySelector('[data-bb-ck="perso"]');
		const chkAudience = boite.querySelector('[data-bb-ck-audience]');
		if (chkAudience) chkAudience.checked = Boolean(window.bbConsent.audience);

		if (ouvrirPrefs && prefs && btnPerso) {
			prefs.hidden = false;
			btnPerso.setAttribute('aria-expanded', 'true');
		}

		boite.querySelector('[data-bb-ck="refuser"]')?.addEventListener('click', () => {
			ecrireConsentement(false);
			fermer(true);
		});
		boite.querySelector('[data-bb-ck="accepter"]')?.addEventListener('click', () => {
			ecrireConsentement(true);
			fermer(true);
		});
		btnPerso?.addEventListener('click', () => {
			if (!prefs) return;
			const ouvert = prefs.hidden;
			prefs.hidden = !ouvert;
			btnPerso.setAttribute('aria-expanded', ouvert ? 'true' : 'false');
		});
		boite.querySelector('[data-bb-ck="enregistrer"]')?.addEventListener('click', () => {
			ecrireConsentement(Boolean(chkAudience && chkAudience.checked));
			fermer(true);
		});

		document.body.appendChild(clone);
		document.addEventListener('keydown', surEchap);
		boite.querySelector('[data-bb-ck="refuser"]')?.focus({ preventScroll: true });
	}

	document.addEventListener('click', e => {
		const btn = e.target.closest('[data-bb-ouvrir-cookies]');
		if (!btn) return;
		e.preventDefault();
		afficher(false);
	});

	const force = tpl.dataset.force === '1';
	const estAutomate = navigator.webdriver === true || RE_ROBOT.test(navigator.userAgent || '');
	if (force || (!window.bbConsent.choisi && !estAutomate)) {
		if (document.getElementById('bb-entree')) {
			window.addEventListener('bb:entree-fermee', () => afficher(false), { once: true });
		} else {
			afficher(false);
		}
	}
})();
