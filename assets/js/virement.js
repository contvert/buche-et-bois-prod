/* Buche & bois — popup virement SEPA : ouverture, copie RIB/référence et envoi de justificatif */

const MAX_TAILLE = 5 * 1024 * 1024;
const TYPES_OK = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];

const lireConfig = () => {
	try {
		const el = document.getElementById('bb-config');
		return el ? JSON.parse(el.textContent || '{}') : {};
	} catch {
		return {};
	}
};

const copierTexte = async texte => {
	if (navigator.clipboard?.writeText) {
		try {
			await navigator.clipboard.writeText(texte);
			return true;
		} catch { /* repli */ }
	}
	const ta = document.createElement('textarea');
	ta.value = texte;
	ta.setAttribute('readonly', '');
	ta.style.position = 'fixed';
	ta.style.left = '-9999px';
	document.body.appendChild(ta);
	ta.select();
	let ok = false;
	try { ok = document.execCommand('copy'); } catch { ok = false; }
	ta.remove();
	return ok;
};

const modal = document.querySelector('[data-bb-virement-modal]');

if (modal) {
	const cfg = lireConfig();
	const annonce = modal.querySelector('[data-bb-virement-annonce]');
	const form = modal.querySelector('[data-bb-virement-form]');
	const champFichier = modal.querySelector('[data-bb-virement-fichier]');
	const nomFichier = modal.querySelector('[data-bb-virement-nom]');
	const errZone = modal.querySelector('[data-bb-virement-err]');
	const okZone = modal.querySelector('[data-bb-virement-ok]');
	const submitBtn = modal.querySelector('[data-bb-virement-submit]');
	const statutCarte = document.querySelector('[data-bb-virement-statut]');

	const annoncer = msg => {
		if (annonce) annonce.textContent = msg;
	};

	const ouvrir = () => {
		if (typeof modal.showModal === 'function') {
			if (!modal.open) modal.showModal();
		} else {
			modal.setAttribute('open', '');
		}
	};

	const fermer = () => {
		if (typeof modal.close === 'function') {
			if (modal.open) modal.close();
		} else {
			modal.removeAttribute('open');
		}
	};

	document.querySelectorAll('[data-bb-virement-ouvrir]').forEach(btn => {
		btn.addEventListener('click', ouvrir);
	});

	modal.querySelectorAll('[data-bb-virement-fermer]').forEach(btn => {
		btn.addEventListener('click', fermer);
	});

	modal.addEventListener('click', e => {
		if (e.target === modal) fermer();
	});

	modal.querySelectorAll('[data-bb-copier]').forEach(btn => {
		btn.addEventListener('click', async () => {
			const val = btn.dataset.bbCopier || '';
			if (!val) return;
			const ok = await copierTexte(val);
			if (!ok) return;
			const initial = btn.dataset.bbLabelInit || btn.textContent;
			btn.dataset.bbLabelInit = initial;
			btn.textContent = 'Copié ✓';
			btn.classList.add('est-copie');
			annoncer(`${val} copié dans le presse-papiers.`);
			window.setTimeout(() => {
				btn.textContent = initial;
				btn.classList.remove('est-copie');
			}, 2500);
		});
	});

	if (champFichier && nomFichier) {
		champFichier.addEventListener('change', () => {
			const f = champFichier.files?.[0];
			if (!f) {
				nomFichier.hidden = true;
				nomFichier.textContent = '';
				return;
			}
			const ko = Math.max(1, Math.round(f.size / 1024));
			nomFichier.textContent = `${f.name} (${ko} Ko)`;
			nomFichier.hidden = false;
			if (errZone) errZone.hidden = true;
		});
	}

	if (form && submitBtn) {
		const texteInit = submitBtn.textContent;

		const afficherErr = msg => {
			if (!errZone) return;
			errZone.textContent = msg;
			errZone.hidden = false;
		};

		form.addEventListener('submit', async e => {
			e.preventDefault();
			if (errZone) errZone.hidden = true;

			const f = champFichier?.files?.[0];
			if (!f) {
				afficherErr('Sélectionnez une capture d’écran ou un récépissé PDF.');
				champFichier?.focus();
				return;
			}
			if (f.size > MAX_TAILLE) {
				afficherErr('Le fichier doit faire moins de 5 Mo.');
				return;
			}
			if (f.type && !TYPES_OK.includes(f.type)) {
				afficherErr('Formats acceptés : JPG, PNG, WebP ou PDF (5 Mo maximum).');
				return;
			}

			submitBtn.disabled = true;
			submitBtn.textContent = 'Envoi en cours…';
			annoncer('Envoi du justificatif en cours.');

			try {
				const baseApi = (cfg.api || '/wp-json/bb/v1/').replace(/\/?$/, '/');
				const res = await fetch(`${baseApi}commande/preuve-virement`, {
					method: 'POST',
					headers: cfg.nonce ? { 'X-WP-Nonce': cfg.nonce } : {},
					body: new FormData(form),
					credentials: 'same-origin',
				});
				const json = await res.json().catch(() => ({}));
				if (!res.ok || !json.ok) {
					afficherErr(json.message || 'L’envoi a échoué. Réessayez.');
					return;
				}
				if (okZone) {
					okZone.textContent = json.message || 'Justificatif bien transmis !';
					okZone.hidden = false;
				}
				if (statutCarte) {
					statutCarte.textContent = json.date ? `Justificatif transmis le ${json.date}.` : 'Justificatif transmis.';
					statutCarte.hidden = false;
				}
				modal.dataset.autoOpen = '0';
				form.reset();
				if (nomFichier) {
					nomFichier.hidden = true;
					nomFichier.textContent = '';
				}
				annoncer(json.message || 'Justificatif bien transmis.');
			} catch {
				afficherErr('Connexion impossible. Vérifiez votre réseau puis réessayez.');
			} finally {
				submitBtn.disabled = false;
				submitBtn.textContent = texteInit;
			}
		});
	}

	if (modal.dataset.autoOpen === '1') {
		ouvrir();
	}
}
