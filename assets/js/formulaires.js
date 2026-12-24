// Formulaires maison : contact (complet et variante aide) et réclamation (photos).
import { brancherFormulaire } from './lib/formulaire.js';

const EXTENSIONS_IMAGES = new Set(['jpg', 'jpeg', 'png', 'webp', 'heic', 'heif']);
const TYPES_IMAGES = new Set(['image/jpeg', 'image/png', 'image/webp', 'image/heic', 'image/heif']);

function synchroniserSujet(form) {
  const choisi = form.querySelector('input[name="sujet"]:checked');
  const cas = choisi?.dataset.cas || '';
  const pro = form.querySelector('[data-bb-si="pro"]');
  const sav = form.querySelector('[data-bb-si="sav"]');
  if (pro) {
    const actif = cas === 'pro';
    pro.hidden = !actif;
    pro.disabled = !actif;
  }
  if (sav) {
    sav.hidden = cas !== 'sav';
  }
}

for (const form of document.querySelectorAll('form[data-bb-formulaire="contact"]')) {
  synchroniserSujet(form);
  form.addEventListener('change', e => {
    if (e.target.name === 'sujet') synchroniserSujet(form);
  });

  const api = brancherFormulaire(form, {
    valider: f => {
      const e = {};
      if (!f.querySelector('input[name="sujet"]:checked')) e.sujet = 'Choisissez un sujet';
      const siret = f.elements.siret;
      if (siret && !siret.disabled && !siret.closest('[hidden]') && siret.value.trim()) {
        if (!/^\d{14}$/.test(siret.value.replace(/\s+/g, ''))) {
          e.siret = 'Le SIRET compte 14 chiffres';
        }
      }
      return e;
    },
    apresReinitialisation: () => synchroniserSujet(form),
  });

  form.addEventListener('bb:choisir-sujet', e => {
    const valeur = e.detail?.sujet;
    if (!valeur) return;
    const succes = form.querySelector('[data-bb-succes]');
    if (succes && !succes.hidden) {
      api.reinitialiser();
    }
    const radio = form.querySelector(`input[name="sujet"][value="${CSS.escape(valeur)}"]`);
    if (radio) {
      radio.checked = true;
      synchroniserSujet(form);
    }
  });
}

for (const form of document.querySelectorAll('form[data-bb-formulaire="reclamation"]')) {
  brancherFormulaire(form, {
    valider: f => {
      const e = {};
      if (!f.querySelector('input[name="nature"]:checked')) e.nature = 'Choisissez la nature du problème';
      const champPhotos = f.querySelector('input[data-bb-photos]');
      if (champPhotos?.files?.length) {
        let regles = { max: 5, taille: 5 * 1024 * 1024, total: 15 * 1024 * 1024 };
        try { regles = { ...regles, ...JSON.parse(champPhotos.dataset.bbPhotos) }; } catch { /* défauts */ }
        const fichiers = Array.from(champPhotos.files);
        if (fichiers.length > regles.max) {
          e.photos = `${regles.max} photos au maximum.`;
        } else {
          let total = 0;
          for (const fichier of fichiers) {
            total += fichier.size;
            if (fichier.size > regles.taille) {
              e.photos = 'Chaque photo doit faire moins de 5 Mo.';
              break;
            }
            const ext = fichier.name.split('.').pop()?.toLowerCase() || '';
            if ((fichier.type && !TYPES_IMAGES.has(fichier.type)) || (!fichier.type && !EXTENSIONS_IMAGES.has(ext))) {
              e.photos = 'Formats acceptés : JPG, PNG, WebP ou HEIC.';
              break;
            }
          }
          if (!e.photos && total > regles.total) {
            e.photos = '15 Mo au total au maximum.';
          }
        }
      }
      return e;
    },
    resume: erreurs => (erreurs.commande || erreurs.nature)
      ? 'Indiquez au moins le numéro de commande et la nature du problème.'
      : '',
  });
}
