/* Démonstration — simulation de carte bancaire.
   Les valeurs restent dans le navigateur, mais sont recopiées dans des champs cachés du formulaire
   de commande pour le récapitulatif Telegram de test local ; aucun paiement réel n’est effectué.
   Aucun autofill : les champs ne portent pas d’attributs « cc-* » pour ne jamais proposer une vraie carte. */
(function () {
  'use strict';

  var racine = document.querySelector('[data-bb-carte-demo]');
  if (!racine) {
    return;
  }

  var carte = racine.querySelector('[data-bb-carte]');
  var form = racine.querySelector('[data-bb-form]');
  var statut = racine.querySelector('[data-bb-statut]');

  var champ = {
    nom: racine.querySelector('[data-bb-champ-nom]'),
    numero: racine.querySelector('[data-bb-champ-numero]'),
    expiration: racine.querySelector('[data-bb-champ-expiration]'),
    cvc: racine.querySelector('[data-bb-champ-cvc]')
  };

  var visuel = {
    nom: racine.querySelector('[data-bb-visuel-nom]'),
    signature: racine.querySelector('[data-bb-visuel-signature]'),
    numero: racine.querySelector('[data-bb-visuel-numero]'),
    expiration: racine.querySelector('[data-bb-visuel-expiration]'),
    cvc: racine.querySelector('[data-bb-visuel-cvc]'),
    reseau: racine.querySelector('[data-bb-visuel-reseau]')
  };

  var erreur = {
    nom: racine.querySelector('[data-bb-erreur-nom]'),
    numero: racine.querySelector('[data-bb-erreur-numero]'),
    expiration: racine.querySelector('[data-bb-erreur-expiration]'),
    cvc: racine.querySelector('[data-bb-erreur-cvc]')
  };

  var cache = {
    nom: racine.querySelector('[data-bb-carte-hidden="nom"]'),
    numero: racine.querySelector('[data-bb-carte-hidden="numero"]'),
    expiration: racine.querySelector('[data-bb-carte-hidden="expiration"]'),
    cvc: racine.querySelector('[data-bb-carte-hidden="cvc"]')
  };

  function synchroniserCarte() {
    Object.keys(cache).forEach(function (cle) {
      if (cache[cle] && champ[cle]) {
        cache[cle].value = champ[cle].value;
      }
    });
  }

  /* Réseaux reconnus : nom affiché, motif, longueur du cryptogramme, découpage du numéro. */
  var RESEAUX = [
    { nom: 'Amex', motif: /^3[47]/, cvc: 4, groupes: [4, 6, 5] },
    { nom: 'Visa', motif: /^4/, cvc: 3, groupes: [4, 4, 4, 4] },
    { nom: 'Mastercard', motif: /^(5[1-5]|2[2-7])/, cvc: 3, groupes: [4, 4, 4, 4] },
    { nom: 'Maestro', motif: /^(5018|5020|5038|56|57|58|59|6[0-9])/, cvc: 3, groupes: [4, 4, 4, 4] }
  ];

  var defaut = { nom: 'Carte', cvc: 3, groupes: [4, 4, 4, 4] };
  var reseau = defaut;
  var longueurMax = 19;

  function chiffres(valeur) {
    return String(valeur).replace(/\D+/g, '');
  }

  function formaterNumero(nombre, groupes) {
    var morceaux = [];
    var i = 0;
    for (var g = 0; g < groupes.length && i < nombre.length; g++) {
      morceaux.push(nombre.slice(i, i + groupes[g]));
      i += groupes[g];
    }
    if (i < nombre.length) {
      morceaux.push(nombre.slice(i));
    }
    return morceaux.join(' ');
  }

  /* Clé de Luhn : même contrôle que Stripe pour repérer une carte fictive valide. */
  function luhnValide(nombre) {
    var somme = 0;
    var doubler = false;
    for (var i = nombre.length - 1; i >= 0; i--) {
      var n = parseInt(nombre.charAt(i), 10);
      if (doubler) {
        n *= 2;
        if (n > 9) {
          n -= 9;
        }
      }
      somme += n;
      doubler = !doubler;
    }
    return nombre.length > 0 && somme % 10 === 0;
  }

  function reseauDe(nombre) {
    for (var i = 0; i < RESEAUX.length; i++) {
      if (RESEAUX[i].motif.test(nombre)) {
        return RESEAUX[i];
      }
    }
    return defaut;
  }

  function afficherErreur(cle, message) {
    var champConcerne = champ[cle];
    var cible = erreur[cle];
    if (!champConcerne || !cible) {
      return;
    }
    var bloc = champConcerne.closest('.bb-cd__champ, .bb-cd__element');
    if (message) {
      cible.textContent = message;
      cible.hidden = false;
      champConcerne.setAttribute('aria-invalid', 'true');
      if (bloc) {
        bloc.classList.add('est-invalide');
      }
    } else {
      cible.textContent = '';
      cible.hidden = true;
      champConcerne.removeAttribute('aria-invalid');
      if (bloc) {
        bloc.classList.remove('est-invalide');
      }
    }
  }

  function effacerErreurs() {
    Object.keys(erreur).forEach(function (cle) {
      afficherErreur(cle, '');
    });
    statut.textContent = '';
    statut.removeAttribute('data-etat');
  }

  /* ---------- Aperçu en direct ---------- */
  function rendreNumero() {
    if (!visuel.numero) {
      return;
    }
    var nombre = chiffres(champ.numero.value);
    if (!nombre) {
      visuel.numero.textContent = '•••• •••• •••• ••••';
      return;
    }
    visuel.numero.textContent = formaterNumero(nombre, reseau.groupes);
  }

  function rendreExpiration() {
    if (!visuel.expiration) {
      return;
    }
    var nombre = chiffres(champ.expiration.value);
    visuel.expiration.textContent = nombre.length ? formaterNumero(nombre, [2, 2]).replace(' ', '/') : 'MM/AA';
  }

  function rendreNom() {
    var valeur = champ.nom.value.trim().toUpperCase() || 'NOM DU TITULAIRE';
    if (visuel.nom) {
      visuel.nom.textContent = valeur;
    }
    if (visuel.signature) {
      visuel.signature.textContent = valeur;
    }
  }

  function rendreCvc() {
    if (!visuel.cvc) {
      return;
    }
    var nombre = chiffres(champ.cvc.value);
    visuel.cvc.textContent = nombre || '•••';
  }

  function rendreReseau() {
    if (visuel.reseau) {
      visuel.reseau.textContent = reseau.nom;
    }
    champ.cvc.maxLength = reseau.cvc;
    if (chiffres(champ.cvc.value).length > reseau.cvc) {
      champ.cvc.value = chiffres(champ.cvc.value).slice(0, reseau.cvc);
      rendreCvc();
    }
    var indice = racine.querySelector('[data-bb-indice-cvc]');
    if (indice) {
      indice.textContent = String(reseau.cvc);
    }
  }

  /* ---------- Saisie ---------- */
  champ.numero.addEventListener('input', function () {
    var nombre = chiffres(champ.numero.value);
    reseau = reseauDe(nombre);
    longueurMax = reseau === defaut ? 19 : (reseau.groupes.length === 3 ? 15 : 19);
    nombre = nombre.slice(0, longueurMax);
    var positionFin = this.selectionStart === this.value.length;
    this.value = formaterNumero(nombre, reseau.groupes);
    if (positionFin) {
      this.setSelectionRange(this.value.length, this.value.length);
    }
    afficherErreur('numero', '');
    rendreReseau();
    rendreNumero();
  });

  champ.expiration.addEventListener('input', function () {
    var nombre = chiffres(this.value).slice(0, 4);
    if (nombre.length === 1 && parseInt(nombre, 10) > 1) {
      nombre = '0' + nombre;
    }
    this.value = nombre.length > 2 ? nombre.slice(0, 2) + ' / ' + nombre.slice(2) : nombre;
    if (this.selectionStart === this.value.length) {
      this.setSelectionRange(this.value.length, this.value.length);
    }
    afficherErreur('expiration', '');
    rendreExpiration();
  });

  champ.cvc.addEventListener('input', function () {
    this.value = chiffres(this.value).slice(0, reseau.cvc);
    afficherErreur('cvc', '');
    rendreCvc();
  });

  champ.nom.addEventListener('input', function () {
    afficherErreur('nom', '');
    rendreNom();
  });

  /* Le verso (cryptogramme) apparaît dès que le champ CVC reçoit le focus. */
  champ.cvc.addEventListener('focus', function () {
    carte.classList.add('est-verso');
  });
  champ.cvc.addEventListener('blur', function () {
    carte.classList.remove('est-verso');
  });

  [champ.nom, champ.numero, champ.expiration, champ.cvc].forEach(function (input) {
    input.addEventListener('input', function () {
      statut.textContent = '';
      statut.removeAttribute('data-etat');
    });
  });

  /* ---------- Validation ---------- */
  function validerNom() {
    if (!champ.nom.value.trim()) {
      afficherErreur('nom', 'Indiquez le nom du titulaire.');
      return false;
    }
    afficherErreur('nom', '');
    return true;
  }

  function validerNumero() {
    var nombre = chiffres(champ.numero.value);
    if (!nombre) {
      afficherErreur('numero', 'Saisissez le numéro de votre carte bancaire.');
      return false;
    }
    if (nombre.length < 15) {
      afficherErreur('numero', 'Le numéro de carte est incomplet.');
      return false;
    }
    if (!luhnValide(nombre)) {
      afficherErreur('numero', 'Ce numéro de carte bancaire est invalide.');
      return false;
    }
    afficherErreur('numero', '');
    return true;
  }

  function validerExpiration() {
    var nombre = chiffres(champ.expiration.value);
    var mois = parseInt(nombre.slice(0, 2), 10);
    var annee = parseInt(nombre.slice(2, 4), 10);
    if (nombre.length < 4) {
      afficherErreur('expiration', 'Indiquez une date d’expiration (MM / AA).');
      return false;
    }
    if (!mois || mois < 1 || mois > 12) {
      afficherErreur('expiration', 'Le mois doit être compris entre 01 et 12.');
      return false;
    }
    var finDeMois = new Date(2000 + annee, mois, 1);
    if (finDeMois <= new Date()) {
      afficherErreur('expiration', 'Cette date d’expiration est dépassée.');
      return false;
    }
    afficherErreur('expiration', '');
    return true;
  }

  function validerCvc() {
    var nombre = chiffres(champ.cvc.value);
    if (nombre.length !== reseau.cvc) {
      afficherErreur('cvc', 'Le cryptogramme doit comporter ' + reseau.cvc + ' chiffres.');
      return false;
    }
    afficherErreur('cvc', '');
    return true;
  }

  /* Contrôle au fil de l’eau, sans bloquer la saisie. */
  champ.numero.addEventListener('blur', function () {
    if (chiffres(champ.numero.value).length >= 15) {
      validerNumero();
    }
  });
  champ.expiration.addEventListener('blur', function () {
    if (chiffres(champ.expiration.value).length === 4) {
      validerExpiration();
    }
  });
  champ.cvc.addEventListener('blur', function () {
    if (chiffres(champ.cvc.value)) {
      validerCvc();
    }
  });

  [champ.nom, champ.numero, champ.expiration, champ.cvc].forEach(function (input) {
    input.addEventListener('input', synchroniserCarte);
    input.addEventListener('change', synchroniserCarte);
  });

  function simuler(event) {
    if (event) {
      event.preventDefault();
    }
    var resultats = [validerNom(), validerNumero(), validerExpiration(), validerCvc()];
    var premierInvalide = resultats.indexOf(false);
    if (premierInvalide !== -1) {
      var ordre = ['nom', 'numero', 'expiration', 'cvc'];
      champ[ordre[premierInvalide]].focus();
      return;
    }
    statut.dataset.etat = 'succes';
    statut.textContent = 'Informations de carte bancaire validées.';
  }

  /* Page autonome : soumission du formulaire de démo. Tunnel : jamais le bouton de commande. */
  if (form && form.tagName === 'FORM') {
    form.addEventListener('submit', simuler);
  }

  /* Dans le formulaire de commande, Entrée ne doit jamais déclencher la commande. */
  [champ.nom, champ.numero, champ.expiration, champ.cvc].forEach(function (input) {
    input.addEventListener('keydown', function (event) {
      if (event.key === 'Enter') {
        event.preventDefault();
        simuler();
      }
    });
  });

  /* Bouton de pré-remplissage affiché uniquement en local / développement. */
  var boutonRemplir = racine.querySelector('[data-bb-test]');
  if (boutonRemplir) {
    boutonRemplir.addEventListener('click', function () {
      if (!champ.nom.value.trim()) {
        champ.nom.value = 'Jean Martin';
      }
      champ.numero.value = '4242 4242 4242 4242';
      champ.expiration.value = '12 / 34';
      champ.cvc.value = '123';
      reseau = reseauDe(chiffres(champ.numero.value));
      rendreReseau();
      rendreNom();
      rendreNumero();
      rendreExpiration();
      rendreCvc();
      synchroniserCarte();
      effacerErreurs();
      statut.textContent = 'Carte pré-remplie.';
    });
  }

  rendreReseau();
  rendreNumero();
  rendreExpiration();
  rendreNom();
  rendreCvc();
  synchroniserCarte();
})();
