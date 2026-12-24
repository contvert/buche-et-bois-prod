// Page Contact : bouton « Demander un devis → » sélectionne le sujet « Devis professionnel ».
const form = document.getElementById('fo-contact');

for (const lien of document.querySelectorAll('[data-bb-choisir-sujet]')) {
  lien.addEventListener('click', e => {
    if (!form) return;
    e.preventDefault();
    const sujet = lien.dataset.bbChoisirSujet;
    form.dispatchEvent(new CustomEvent('bb:choisir-sujet', { detail: { sujet } }));
    const bloc = document.getElementById('formulaire');
    bloc?.scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
    const cible = form.querySelector('#fo-contact-entreprise:not([disabled]), #fo-contact-prenom');
    cible?.focus({ preventScroll: true });
  });
}
