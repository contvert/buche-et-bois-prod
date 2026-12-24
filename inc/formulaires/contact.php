<?php
/**
 * Formulaire de contact (ChantierCContact : sujets conditionnels ; variante « aide » : ChantierCAide #contact).
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sujets du formulaire (data/contact.json → sujets_formulaire), indexés par identifiant d'URL.
 * « cas » : pro (champs du devis professionnel), sav (renvoi vers la réclamation) ou vide.
 *
 * @return array<string, array{libelle:string, cas:string}>
 */
function bb_formulaire_sujets(): array {
	$liste  = bb_donnees( 'contact' )['sujets_formulaire'] ?? array();
	$sortie = array();
	foreach ( (array) $liste as $libelle ) {
		$libelle = (string) $libelle;
		$cas     = '';
		if ( false !== stripos( $libelle, 'devis' ) ) {
			$cas = 'pro';
		} elseif ( false !== stripos( $libelle, 'SAV' ) ) {
			$cas = 'sav';
		}
		$sortie[ sanitize_title( $libelle ) ] = array( 'libelle' => $libelle, 'cas' => $cas );
	}
	return $sortie;
}

/**
 * Nom du produit pour le préremplissage « ?produit=ch » (identifiant maquette), ou chaîne vide.
 */
function bb_formulaire_produit( string $cle ): string {
	$cle = sanitize_key( $cle );
	if ( ! isset( BB_PRODUITS[ $cle ] ) || ! function_exists( 'wc_get_product' ) ) {
		return '';
	}
	$produit = wc_get_product( bb_produit_id( $cle ) );
	return $produit ? wp_strip_all_tags( $produit->get_name() ) : '';
}

/**
 * Validation du formulaire de contact.
 *
 * @param array $d        Champs envoyés.
 * @param array $fichiers Inutilisé.
 * @return array{erreurs: array, valeurs: array}
 */
function bb_formulaire_contact_valider( array $d, array $fichiers = array() ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
	$sujets = bb_formulaire_sujets();
	$v      = array(
		'variante'   => ( isset( $d['variante'] ) && 'aide' === $d['variante'] ) ? 'aide' : 'complet',
		'sujet'      => sanitize_title( bb_formulaire_texte( $d, 'sujet' ) ),
		'prenom'     => bb_formulaire_texte( $d, 'prenom' ),
		'nom'        => bb_formulaire_texte( $d, 'nom' ),
		'email'      => bb_formulaire_texte( $d, 'email' ),
		'tel'        => bb_formulaire_texte( $d, 'tel' ),
		'cp'         => bb_formulaire_texte( $d, 'cp' ),
		'entreprise' => bb_formulaire_texte( $d, 'entreprise' ),
		'siret'      => bb_formulaire_texte( $d, 'siret' ),
		'produits'   => bb_formulaire_texte( $d, 'produits' ),
		'volume'     => bb_formulaire_texte( $d, 'volume' ),
		'message'    => bb_formulaire_texte( $d, 'message', true ),
		'produit'    => sanitize_key( bb_formulaire_texte( $d, 'produit' ) ),
	);
	$e = array();
	if ( ! isset( $sujets[ $v['sujet'] ] ) ) {
		$e['sujet'] = 'Choisissez un sujet';
	}
	bb_formulaire_verifier( $e, 'prenom', $v['prenom'], array( 'requis' => 'complet' === $v['variante'], 'max' => 60 ) );
	bb_formulaire_verifier( $e, 'nom', $v['nom'], array( 'requis' => true, 'max' => 80 ) );
	bb_formulaire_verifier( $e, 'email', $v['email'], array( 'requis' => true, 'max' => 120, 'email' => true ) );
	bb_formulaire_verifier( $e, 'tel', $v['tel'], array( 'max' => 20, 'motif' => '/^[0-9 +.()\-]{6,20}$/', 'message' => 'Numéro de téléphone invalide' ) );
	bb_formulaire_verifier( $e, 'cp', $v['cp'], array( 'motif' => '/^[0-9]{4,5}$/', 'message' => 'Code postal invalide (4 ou 5 chiffres)' ) );
	if ( 'pro' === ( $sujets[ $v['sujet'] ]['cas'] ?? '' ) ) {
		bb_formulaire_verifier( $e, 'entreprise', $v['entreprise'], array( 'max' => 120 ) );
		bb_formulaire_verifier( $e, 'siret', (string) preg_replace( '/\s+/', '', $v['siret'] ), array( 'motif' => '/^[0-9]{14}$/', 'message' => 'Le SIRET compte 14 chiffres' ) );
		bb_formulaire_verifier( $e, 'produits', $v['produits'], array( 'max' => 200 ) );
		bb_formulaire_verifier( $e, 'volume', $v['volume'], array( 'max' => 120 ) );
	} else {
		$v['entreprise'] = '';
		$v['siret']      = '';
		$v['produits']   = '';
		$v['volume']     = '';
	}
	bb_formulaire_verifier( $e, 'message', $v['message'], array( 'requis' => true, 'max' => 5000 ) );
	if ( ! bb_formulaire_consentement( $d ) ) {
		$e['consentement'] = bb_formulaire_message( 'consentement' );
	}
	if ( ! isset( BB_PRODUITS[ $v['produit'] ] ) ) {
		$v['produit'] = '';
	}
	return array( 'erreurs' => $e, 'valeurs' => $v );
}

/**
 * Envoi : e-mail à l'entreprise (réponse directe au client), puis accusé de réception au client.
 * L'accusé ne reprend aucun texte saisi (pas de relais de contenu vers une adresse tierce).
 *
 * @param array $v        Valeurs validées.
 * @param array $fichiers Inutilisé.
 */
function bb_formulaire_contact_envoyer( array $v, array $fichiers = array() ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
	$sujets  = bb_formulaire_sujets();
	$libelle = $sujets[ $v['sujet'] ]['libelle'];
	$nom     = trim( $v['prenom'] . ' ' . $v['nom'] );
	$produit = $v['produit'] ? bb_formulaire_produit( $v['produit'] ) . ' (' . $v['produit'] . ')' : '';

	$corps  = "Nouveau message depuis le formulaire de contact du site.\n\n";
	$corps .= bb_formulaire_lignes(
		array(
			'Sujet'                    => $libelle,
			'Prénom'                   => $v['prenom'],
			'Nom'                      => $v['nom'],
			'E-mail'                   => $v['email'],
			'Téléphone'                => $v['tel'],
			'Code postal de livraison' => $v['cp'],
			'Produit concerné'         => $produit,
			'Entreprise / collectivité' => $v['entreprise'],
			'SIRET'                    => $v['siret'],
			'Produits concernés'       => $v['produits'],
			'Volume estimé par saison' => $v['volume'],
			'Message'                  => $v['message'],
			'Page'                     => $v['page'],
		)
	);
	$corps .= "\nConsentement RGPD : oui, donné le " . $v['horodatage'] . "\n« J'accepte que mes informations soient utilisées pour répondre à ma demande. »\n";

	$ok = bb_formulaire_mail(
		bb_contact( 'email' ),
		'[Contact] ' . $libelle . ' — ' . $nom,
		$corps,
		array( 'Reply-To: ' . bb_formulaire_nom_entete( $nom ) . ' <' . sanitize_email( $v['email'] ) . '>' )
	);
	if ( ! $ok ) {
		return array( 'ok' => false );
	}

	bb_formulaire_mail(
		sanitize_email( $v['email'] ),
		'Nous avons bien reçu votre message — ' . bb_contact( 'raison_sociale' ),
		"Bonjour,\n\nNous avons bien reçu votre demande « " . $libelle . ' » du ' . wp_date( 'd/m/Y \à H:i' ) . ".\nUne vraie personne vous répond au plus vite.\n\nPour une urgence, appelez le " . bb_contact( 'telephone_affiche' ) . '.',
		array( 'Reply-To: ' . bb_formulaire_nom_entete( bb_contact( 'raison_sociale' ) ) . ' <' . sanitize_email( bb_contact( 'email' ) ) . '>' )
	);

	return array(
		'ok'      => true,
		'message' => 'Message envoyé',
		'donnees' => array( 'prenom' => $v['prenom'], 'email' => $v['email'] ),
	);
}
