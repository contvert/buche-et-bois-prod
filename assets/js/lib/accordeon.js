// Accordéon (FAQ) : un seul panneau ouvert à la fois, comme les maquettes.
// Balisage : [data-bb-accordeon] > … > button.bb-faq__q[aria-expanded][aria-controls] + .bb-faq__r
export function accordeon(racine) {
  const boutons = Array.from(racine.querySelectorAll('.bb-faq__q'));
  boutons.forEach(b => b.addEventListener('click', () => {
    const ouvrir = b.getAttribute('aria-expanded') !== 'true';
    boutons.forEach(x => x.setAttribute('aria-expanded', String(x === b && ouvrir)));
  }));
}

export function initialiserAccordeons(racine = document) {
  racine.querySelectorAll('[data-bb-accordeon]').forEach(accordeon);
}
