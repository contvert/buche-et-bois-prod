<?php
/**
 * Réclamation (ChantierCAide, bloc « Signaler un problème »), avec photos jointes à l'e-mail.
 *
 * Photos : 5 au plus, 5 Mo chacune, 15 Mo au total ; JPG, PNG, WebP ou HEIC, type réel contrôlé
 * (finfo + getimagesize). Elles ne sont jamais enregistrées dans un dossier public : renommées
 * (photo-1.jpg…) dans un dossier temporaire du serveur, jointes à l'e-mail, puis supprimées.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

const BB_RECLAMATION_NATURES = array( 'Palette abîmée', 'Bois humide', 'Volume non conforme', 'Produit différent', 'Autre' );
const BB_PHOTOS_MAX          = 5;
const BB_PHOTO_TAILLE_MAX    = 5 * MB_IN_BYTES;
const BB_PHOTOS_TOTAL_MAX    = 15 * MB_IN_BYTES;
const BB_PHOTOS_TYPES        = array(
	'image/jpeg' => 'jpg',
	'image/png'  => 'png',
	'image/webp' => 'webp',
	'image/heic' => 'heic',
	'image/heif' => 'heif',
);

/**
 * Liste à plat des photos envoyées (format $_FILES, champ « photos[] »).
 *
 * @param array $fichiers Fichiers bruts.
 * @return array<int, array{name:string, tmp_name:string, error:int, size:int}>
 */
function bb_reclamation_photos( array $fichiers ): array {
	if ( empty( $fichiers['photos'] ) || ! is_array( $fichiers['photos'] ) ) {
		return array();
	}
	$p      = $fichiers['photos'];
	$liste  = array();
	$noms   = (array) ( $p['name'] ?? array() );
	foreach ( array_keys( $noms ) as $i ) {
		$erreur = (int) ( (array) $p['error'] )[ $i ];
		if ( UPLOAD_ERR_NO_FILE === $erreur ) {
			continue;
		}
		$liste[] = array(
			'name'     => (string) $noms[ $i ],
			'tmp_name' => (string) ( (array) $p['tmp_name'] )[ $i ],
			'error'    => $erreur,
			'size'     => (int) ( (array) $p['size'] )[ $i ],
		);
	}
	return $liste;
}

/**
 * Contrôle des photos. Renvoie un message d'erreur, ou une chaîne vide.
 *
 * @param array $photos Liste issue de bb_reclamation_photos().
 */
function bb_reclamation_verifier_photos( array $photos ): string {
	if ( count( $photos ) > BB_PHOTOS_MAX ) {
		return BB_PHOTOS_MAX . ' photos au maximum.';
	}
	$total = 0;
	$finfo = function_exists( 'finfo_open' ) ? finfo_open( FILEINFO_MIME_TYPE ) : false;
	foreach ( $photos as $photo ) {
		if ( UPLOAD_ERR_INI_SIZE === $photo['error'] || UPLOAD_ERR_FORM_SIZE === $photo['error'] || $photo['size'] > BB_PHOTO_TAILLE_MAX ) {
			return 'Chaque photo doit faire moins de 5 Mo.';
		}
		if ( UPLOAD_ERR_OK !== $photo['error'] || ! is_uploaded_file( $photo['tmp_name'] ) ) {
			return "Une photo n'a pas pu être reçue. Réessayez.";
		}
		$total += $photo['size'];
		$type   = $finfo ? (string) finfo_file( $finfo, $photo['tmp_name'] ) : '';
		if ( ! isset( BB_PHOTOS_TYPES[ $type ] ) ) {
			return 'Formats acceptés : JPG, PNG, WebP ou HEIC.';
		}
		if ( in_array( $type, array( 'image/jpeg', 'image/png', 'image/webp' ), true ) && ! @getimagesize( $photo['tmp_name'] ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
			return 'Formats acceptés : JPG, PNG, WebP ou HEIC.';
		}
	}
	if ( $total > BB_PHOTOS_TOTAL_MAX ) {
		return '15 Mo au total au maximum.';
	}
	return '';
}

/**
 * Validation de la réclamation.
 *
 * @param array $d        Champs envoyés.
 * @param array $fichiers Fichiers envoyés.
 * @return array{erreurs: array, valeurs: array, message?: string}
 */
function bb_formulaire_reclamation_valider( array $d, array $fichiers = array() ): array {
	$v = array(
		'commande'    => (string) preg_replace( '/[^A-Za-z0-9#\- ]/', '', bb_formulaire_texte( $d, 'commande' ) ),
		'email'       => bb_formulaire_texte( $d, 'email' ),
		'nature'      => bb_formulaire_texte( $d, 'nature' ),
		'description' => bb_formulaire_texte( $d, 'description', true ),
		'reserves'    => ! empty( $d['reserves'] ) && '1' === (string) $d['reserves'],
	);
	$e = array();
	bb_formulaire_verifier( $e, 'commande', $v['commande'], array( 'requis' => true, 'max' => 40 ) );
	bb_formulaire_verifier( $e, 'email', $v['email'], array( 'requis' => true, 'max' => 120, 'email' => true ) );
	if ( ! in_array( $v['nature'], BB_RECLAMATION_NATURES, true ) ) {
		$e['nature'] = 'Choisissez la nature du problème';
		$v['nature'] = '';
	}
	bb_formulaire_verifier( $e, 'description', $v['description'], array( 'max' => 5000 ) );
	$photos = bb_reclamation_photos( $fichiers );
	$erreur = bb_reclamation_verifier_photos( $photos );
	if ( $erreur ) {
		$e['photos'] = $erreur;
	}
	if ( ! bb_formulaire_consentement( $d ) ) {
		$e['consentement'] = bb_formulaire_message( 'consentement' );
	}
	$res = array( 'erreurs' => $e, 'valeurs' => $v );
	if ( isset( $e['commande'] ) || isset( $e['nature'] ) ) {
		$res['message'] = 'Indiquez au moins le numéro de commande et la nature du problème.';
	}
	return $res;
}

/**
 * Envoi : e-mail à l'entreprise avec photos jointes, puis accusé de réception au client.
 *
 * @param array $v        Valeurs validées.
 * @param array $fichiers Fichiers envoyés (déjà contrôlés).
 */
function bb_formulaire_reclamation_envoyer( array $v, array $fichiers = array() ): array {
	// Rapprochement discret avec une commande WooCommerce (jamais révélé au visiteur).
	$rapprochement = 'Commande non retrouvée automatiquement : vérifier le numéro.';
	$commande = function_exists( 'bb_commande_trouver_par_numero' ) ? bb_commande_trouver_par_numero( $v['commande'] ) : null;
	if ( ! $commande ) {
		$num      = (int) preg_replace( '/\D/', '', $v['commande'] );
		$commande = ( $num && function_exists( 'wc_get_order' ) ) ? wc_get_order( $num ) : false;
	}
	if ( $commande instanceof WC_Order && strtolower( $commande->get_billing_email() ) === strtolower( $v['email'] ) ) {
		$rapprochement = 'Commande #' . $commande->get_order_number() . ' retrouvée, e-mail concordant : ' . $commande->get_edit_order_url();
	}

	$dossier = '';
	$pj      = array();
	$photos  = bb_reclamation_photos( $fichiers );
	try {
		if ( $photos ) {
			$finfo   = finfo_open( FILEINFO_MIME_TYPE );
			$dossier = trailingslashit( get_temp_dir() ) . 'bb-reclamation-' . wp_generate_password( 16, false );
			if ( ! wp_mkdir_p( $dossier ) ) {
				return array( 'ok' => false );
			}
			foreach ( $photos as $i => $photo ) {
				$ext  = BB_PHOTOS_TYPES[ (string) finfo_file( $finfo, $photo['tmp_name'] ) ] ?? 'jpg';
				$dest = $dossier . '/photo-' . ( $i + 1 ) . '.' . $ext;
				if ( move_uploaded_file( $photo['tmp_name'], $dest ) ) {
					$pj[] = $dest;
				}
			}
		}

		$corps  = "Nouvelle réclamation depuis la page Aide du site.\n\n";
		$corps .= bb_formulaire_lignes(
			array(
				'N° de commande'      => $v['commande'],
				'E-mail'              => $v['email'],
				'Nature du problème'  => $v['nature'],
				'Réserves notées sur le bon de livraison' => $v['reserves'] ? 'oui' : 'non',
				'Photos jointes'      => (string) count( $pj ),
				'Description'         => $v['description'],
				'Rapprochement'       => $rapprochement,
				'Page'                => $v['page'],
			)
		);
		$corps .= "\nConsentement RGPD : oui, donné le " . $v['horodatage'] . "\n« J'accepte que mes informations soient utilisées pour traiter ma réclamation. »\n";

		$ok = bb_formulaire_mail(
			bb_contact( 'email' ),
			'[Réclamation] ' . $v['commande'] . ' — ' . $v['nature'],
			$corps,
			array( 'Reply-To: <' . sanitize_email( $v['email'] ) . '>' ),
			$pj
		);
	} finally {
		foreach ( $pj as $fichier ) {
			wp_delete_file( $fichier );
		}
		if ( $dossier && is_dir( $dossier ) ) {
			@rmdir( $dossier ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
		}
	}
	if ( empty( $ok ) ) {
		return array( 'ok' => false );
	}

	bb_formulaire_mail(
		sanitize_email( $v['email'] ),
		'Réclamation reçue — ' . bb_contact( 'raison_sociale' ),
		"Bonjour,\n\nNous avons bien reçu votre réclamation pour la commande " . $v['commande'] . ' (' . $v['nature'] . ").\nNotre équipe l'étudie sous 48 h ouvrées et vous répond par e-mail. Selon le cas : échange, avoir ou remboursement partiel.\n\nPour une urgence, appelez le " . bb_contact( 'telephone_affiche' ) . '.',
		array( 'Reply-To: ' . bb_formulaire_nom_entete( bb_contact( 'raison_sociale' ) ) . ' <' . sanitize_email( bb_contact( 'email' ) ) . '>' )
	);

	return array( 'ok' => true, 'message' => 'Réclamation envoyée', 'donnees' => array( 'email' => $v['email'] ) );
}
