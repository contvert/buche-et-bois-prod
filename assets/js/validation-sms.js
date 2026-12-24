// Gestion de la saisie des 6 chiffres SMS, validation AJAX et renvoi du code.
const page = document.querySelector('[data-bb-sms-page]');

if (page) {
  const ajaxUrl = page.dataset.bbAjax;
  const nonce = page.dataset.bbNonce;
  const form = page.querySelector('[data-bb-validation-sms]');
  const conteneurChiffres = page.querySelector('[data-bb-sms-digits]');
  const inputs = Array.from(conteneurChiffres?.querySelectorAll('input') || []);
  const zoneErreur = page.querySelector('[data-bb-sms-error]');
  const zoneStatut = page.querySelector('[data-bb-sms-status]');
  const btnSubmit = form?.querySelector('[type="submit"]');
  const btnResend = page.querySelector('[data-bb-sms-resend]');
  const compteur = page.querySelector('[data-bb-sms-count]');

  function afficherErreur(msg) {
    conteneurChiffres?.classList.add('est-invalide');
    if (zoneErreur) {
      zoneErreur.textContent = msg;
      zoneErreur.hidden = false;
    }
  }

  function effacerErreur() {
    conteneurChiffres?.classList.remove('est-invalide');
    if (zoneErreur) zoneErreur.hidden = true;
  }

  function lireCode() {
    return inputs.map(i => i.value.replace(/\D/g, '')).join('');
  }

  inputs.forEach((input, idx) => {
    input.addEventListener('input', () => {
      effacerErreur();
      const chiffre = input.value.replace(/\D/g, '').slice(-1);
      input.value = chiffre;
      if (chiffre && inputs[idx + 1]) {
        inputs[idx + 1].focus();
      }
    });

    input.addEventListener('keydown', e => {
      if (e.key === 'Backspace' && !input.value && inputs[idx - 1]) {
        inputs[idx - 1].focus();
      }
    });

    input.addEventListener('paste', e => {
      const collage = (e.clipboardData?.getData('text') || '').replace(/\D/g, '').slice(0, inputs.length);
      if (!collage) return;
      e.preventDefault();
      effacerErreur();
      inputs.forEach((champ, i) => {
        champ.value = collage[i] || '';
      });
      const dernier = Math.min(collage.length, inputs.length) - 1;
      if (dernier >= 0) inputs[dernier].focus();
    });
  });

  function demarrerCompteARebours(secondes = 30) {
    if (!btnResend || !compteur) return;
    let reste = Math.max(0, Number(secondes) || 0);
    btnResend.disabled = reste > 0;

    const maj = () => {
      if (reste <= 0) {
        btnResend.disabled = false;
        compteur.textContent = '';
        return false;
      }
      const s = String(reste).padStart(2, '0');
      compteur.textContent = `(00:${s})`;
      return true;
    };

    if (!maj()) return;
    const id = window.setInterval(() => {
      reste -= 1;
      if (!maj()) window.clearInterval(id);
    }, 1000);
  }

  form?.addEventListener('submit', async e => {
    e.preventDefault();
    effacerErreur();
    const code = lireCode();
    if (code.length !== 6) {
      afficherErreur('Saisissez les 6 chiffres du code reçu par SMS.');
      const vide = inputs.find(i => !i.value) || inputs[0];
      vide?.focus();
      return;
    }

    if (btnSubmit) btnSubmit.disabled = true;
    if (zoneStatut) zoneStatut.textContent = 'Vérification du code…';

    try {
      const body = new URLSearchParams({ action: 'bb_sms_verifier', nonce, code });
      const res = await fetch(ajaxUrl, { method: 'POST', credentials: 'same-origin', body }).then(r => r.json());
      if (res?.success && res.data?.redirect) {
        window.location.assign(res.data.redirect);
        return;
      }
      afficherErreur(res?.data?.message || 'Le code est incorrect. Vérifiez le SMS reçu et réessayez.');
      inputs.forEach(i => { i.value = ''; });
      inputs[0]?.focus();
    } catch {
      afficherErreur('Erreur réseau lors de la vérification. Réessayez.');
    } finally {
      if (btnSubmit) btnSubmit.disabled = false;
      if (zoneStatut) zoneStatut.textContent = '';
    }
  });

  btnResend?.addEventListener('click', async () => {
    btnResend.disabled = true;
    if (zoneStatut) zoneStatut.textContent = 'Envoi d’un nouveau code…';
    try {
      const body = new URLSearchParams({ action: 'bb_sms_envoyer', nonce, forcer: '1' });
      const res = await fetch(ajaxUrl, { method: 'POST', credentials: 'same-origin', body }).then(r => r.json());
      if (res?.success) {
        effacerErreur();
        if (zoneStatut) zoneStatut.textContent = 'Aucun nouveau code n’est généré par le système.';
        demarrerCompteARebours(res.data?.cooldown || 30);
        return;
      }
      afficherErreur(res?.data?.message || 'Renvoi impossible pour le moment.');
      demarrerCompteARebours(res?.data?.cooldown || 30);
    } catch {
      afficherErreur('Erreur réseau lors du renvoi du code.');
      btnResend.disabled = false;
    }
  });

  // Le numéro vient d'être changé : le code précédent est caduc, les cases se vident.
  document.addEventListener('bb:sms-code-envoye', e => {
    effacerErreur();
    inputs.forEach(i => {
      i.value = '';
    });
    if (zoneStatut) zoneStatut.textContent = 'Numéro enregistré. Saisissez un code à 6 chiffres.';
    demarrerCompteARebours(e.detail?.cooldown || 0);
    inputs[0]?.focus();
  });

  demarrerCompteARebours(30);
  inputs[0]?.focus();
}
