<?php
/**
 * Livraison : branchement du calcul (BB_Livraison_Calcul) sur WooCommerce.
 *
 * - Méthode de livraison « bb_livraison » (zone WooCommerce « France métropolitaine & Belgique ») :
 *   livraison palette / colis + forfait soufflage du vrac.
 * - Options confort / rangement / express : frais WooCommerce (woocommerce_cart_calculate_fees),
 *   choisies à la commande (champ classique ou Store API, espace « bb-livraison »).
 * - Corse et outre-mer : aucun tarif, message clair, commande bloquée.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/class-bb-livraison-calcul.php';
require_once __DIR__ . '/cadeau.php';

/** Clé de session des options choisies. */
const BB_SESSION_OPTIONS = 'bb_options_livraison';

/**
 * Calcul partagé, alimenté par data/livraison.json (filtrable).
 */
function bb_livraison(): BB_Livraison_Calcul {
	static $calcul = null;
	if ( null === $calcul ) {
		$calcul = new BB_Livraison_Calcul( (array) apply_filters( 'bb_livraison_donnees', bb_donnees( 'livraison' ) ) );
	}
	return $calcul;
}

/**
 * Lignes de calcul à partir d'éléments de panier (panier complet ou contenu d'un colis WooCommerce).
 * Les lignes offertes sont ignorées ; pour le vrac, quantité = tonnes (méta _bb_tonnes × quantité).
 *
 * @param array $elements Éléments du panier.
 */
function bb_livraison_lignes( array $elements ): array {
	$lignes = array();
	foreach ( $elements as $el ) {
		$produit = $el['data'] ?? null;
		if ( ! $produit instanceof WC_Product || ! empty( $el['bb_offert'] ) ) {
			continue;
		}
		$quantite = (float) $el['quantity'];
		$type     = bb_type_livraison( $produit );
		$total    = (float) ( $el['line_subtotal'] ?? 0 ) + (float) ( $el['line_subtotal_tax'] ?? 0 );
		if ( 'vrac' === $type ) {
			$tonnes   = (float) get_post_meta( $produit->get_id(), '_bb_tonnes', true );
			$quantite = $quantite * ( $tonnes > 0 ? $tonnes : 1 );
		}
		$lignes[] = array(
			'prix'     => $quantite > 0 ? $total / $quantite : 0,
			'quantite' => $quantite,
			'type'     => $type,
		);
	}
	return $lignes;
}

/**
 * Options choisies (session WooCommerce).
 *
 * @return array{confort:bool,rangement:bool,express:bool}
 */
function bb_livraison_options(): array {
	$brut = ( function_exists( 'WC' ) && WC()->session ) ? (array) WC()->session->get( BB_SESSION_OPTIONS, array() ) : array();
	return array(
		'confort'   => ! empty( $brut['confort'] ),
		'rangement' => ! empty( $brut['rangement'] ),
		'express'   => ! empty( $brut['express'] ),
	);
}

/**
 * Enregistre les options choisies (valeurs booléennes uniquement).
 */
function bb_livraison_enregistrer_options( array $valeurs ): void {
	if ( ! function_exists( 'WC' ) || ! WC()->session ) {
		return;
	}
	$options = bb_livraison_options();
	foreach ( array_keys( $options ) as $cle ) {
		if ( array_key_exists( $cle, $valeurs ) ) {
			$options[ $cle ] = rest_sanitize_boolean( $valeurs[ $cle ] );
		}
	}
	WC()->session->set( BB_SESSION_OPTIONS, $options );
}

/**
 * Destination de livraison du client : [code postal, belgique ?, pays].
 *
 * @return array{0:string,1:bool,2:string}
 */
function bb_livraison_destination(): array {
	$client = ( function_exists( 'WC' ) && WC()->customer ) ? WC()->customer : null;
	if ( ! $client ) {
		return array( '', false, '' );
	}
	$pays = (string) ( $client->get_shipping_country() ? $client->get_shipping_country() : $client->get_billing_country() );
	$cp   = (string) ( $client->get_shipping_postcode() ? $client->get_shipping_postcode() : $client->get_billing_postcode() );
	return array( $cp, 'BE' === $pays, $pays );
}

/**
 * Calcul complet pour le panier en cours (destination du client + options en session).
 */
function bb_livraison_panier(): ?array {
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return null;
	}
	list( $cp, $belgique, $pays ) = bb_livraison_destination();
	if ( $pays && ! in_array( $pays, array( 'FR', 'BE' ), true ) ) {
		return null;
	}
	return bb_livraison()->calculer(
		array(
			'codePostal' => $cp,
			'belgique'   => $belgique,
			'lignes'     => bb_livraison_lignes( WC()->cart->get_cart() ),
			'options'    => bb_livraison_options(),
		)
	);
}

/* ---------------------------------------------------------------------------
 * Méthode de livraison
 * ------------------------------------------------------------------------- */

add_action(
	'woocommerce_shipping_init',
	static function () {
		require_once __DIR__ . '/class-bb-methode-livraison.php';
	}
);

add_filter(
	'woocommerce_shipping_methods',
	static function ( array $methodes ): array {
		$methodes['bb_livraison'] = 'BB_Methode_Livraison';
		return $methodes;
	}
);

/* Message clair quand aucune livraison n'est possible (Corse, outre-mer, code postal manquant). */
function bb_livraison_message_indisponible( string $html ): string {
	list( $cp, $belgique ) = bb_livraison_destination();
	$motif                 = bb_livraison()->motif_refus( $cp, $belgique );
	if ( in_array( $motif, array( 'corse', 'outre-mer' ), true ) ) {
		return '<p class="bb-givre bb-livraison-refus">' . esc_html( BB_Livraison_Calcul::MESSAGE_NON_DESSERVI ) . '</p>';
	}
	if ( 'cp' === $motif ) {
		return '<p class="bb-livraison-refus">' . esc_html__( 'Saisissez votre code postal pour voir votre prix de livraison.', 'buche-et-bois' ) . '</p>';
	}
	return $html;
}
add_filter( 'woocommerce_no_shipping_available_html', 'bb_livraison_message_indisponible' );
add_filter( 'woocommerce_cart_no_shipping_available_html', 'bb_livraison_message_indisponible' );

/* Dev local : WooCommerce accepte tout code postal (format pays ignoré). */
if ( 'local' === wp_get_environment_type() ) {
	add_filter( 'woocommerce_validate_postcode', '__return_true', 99 );
}

/* Commande refusée pour une destination non desservie (validation serveur, en plus de l'absence de tarif). */
add_action(
	'woocommerce_after_checkout_validation',
	static function ( array $donnees, WP_Error $erreurs ) {
		error_log( '[BB DEBUG] donnees : ' . print_r( $donnees, true ) ); // phpcs:ignore -- DEBUG temporaire, à retirer.
		$pays = (string) ( $donnees['ship_to_different_address'] ? ( $donnees['shipping_country'] ?? '' ) : ( $donnees['billing_country'] ?? '' ) );
		$cp   = (string) ( $donnees['ship_to_different_address'] ? ( $donnees['shipping_postcode'] ?? '' ) : ( $donnees['billing_postcode'] ?? '' ) );
		if ( in_array( bb_livraison()->motif_refus( $cp, 'BE' === $pays ), array( 'corse', 'outre-mer' ), true ) ) {
			$erreurs->add( 'bb_livraison', BB_Livraison_Calcul::MESSAGE_NON_DESSERVI );
		}
	},
	10,
	2
);

/* ---------------------------------------------------------------------------
 * Options : frais WooCommerce
 * ------------------------------------------------------------------------- */

add_action(
	'woocommerce_cart_calculate_fees',
	static function ( WC_Cart $panier ) {
		$res = bb_livraison_panier();
		if ( ! $res || null === $res['zone'] ) {
			return;
		}
		$postes = $res['postes'];
		if ( null !== $postes['confort'] ) {
			$panier->add_fee( $postes['confort'] > 0 ? 'Option confort' : 'Option confort (offerte dès 5 palettes)', $postes['confort'], false );
		}
		if ( null !== $postes['rangement'] ) {
			$panier->add_fee( 'Rangement', $postes['rangement'], false );
		}
		if ( null !== $postes['express'] ) {
			$panier->add_fee( 'Express 24 h', $postes['express'], false );
		}
	}
);

/*
 * Choix des options, formulaire de commande : champs cachés bb_confort / bb_rangement / bb_express,
 * envoyés avec le marqueur bb_options (les options se choisissent à l'étape 1 ; commande.js les
 * reporte ici et les modifie si l'accès est « difficile »). Sans le marqueur, la session reste inchangée.
 */
function bb_livraison_options_du_formulaire( array $champs ): void {
	if ( empty( $champs['bb_options'] ) ) {
		return;
	}
	bb_livraison_enregistrer_options(
		array(
			'confort'   => ! empty( $champs['bb_confort'] ),
			'rangement' => ! empty( $champs['bb_rangement'] ),
			'express'   => ! empty( $champs['bb_express'] ),
		)
	);
}
add_action(
	'woocommerce_checkout_update_order_review',
	static function ( $post_data ) {
		parse_str( (string) $post_data, $champs );
		bb_livraison_options_du_formulaire( $champs );
	}
);
add_action(
	'woocommerce_checkout_process',
	static function () {
		// Nonce de commande déjà vérifié par WooCommerce (woocommerce-process-checkout-nonce).
		bb_livraison_options_du_formulaire( wp_unslash( $_POST ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	}
);

/* Choix des options, Store API : POST /wc/store/v1/cart/extensions { namespace: "bb-livraison", data: { confort, rangement, express } }. */
add_action(
	'woocommerce_init',
	static function () {
		if ( function_exists( 'woocommerce_store_api_register_update_callback' ) ) {
			woocommerce_store_api_register_update_callback(
				array(
					'namespace' => 'bb-livraison',
					'callback'  => static function ( $donnees ) {
						bb_livraison_enregistrer_options( is_array( $donnees ) ? $donnees : array() );
					},
				)
			);
		}
	}
);

/**
 * Options de livraison telles que présentées à l'étape 1 du tunnel (textes de la maquette ChantierCCommande).
 *
 * @return array<string, array{0:string,1:string,2:string}>
 */
function bb_livraison_options_textes(): array {
	return array(
		'confort'   => array( 'Livraison confort', 'Chariot élévateur, palette posée jusqu’à ~15 m. Offerte dès 5 palettes.', '+20 €' ),
		'rangement' => array( 'Rangement du bois', 'Dans votre abri (zones 1 et 2).', '+20 €/pal.' ),
		'express'   => array( 'Express sous 24 h', 'Zones 1 et 2, selon le stock.', '+20 €' ),
	);
}

/* ---------------------------------------------------------------------------
 * Commande : mémoriser zone, délai et options
 * ------------------------------------------------------------------------- */

/**
 * Enregistre la livraison calculée sur la commande.
 */
function bb_livraison_sur_commande( WC_Order $commande ): void {
	$res = bb_livraison_panier();
	if ( ! $res || null === $res['zone'] ) {
		return;
	}
	$commande->update_meta_data(
		'_bb_livraison',
		array(
			'zone'       => $res['zone'],
			'nom'        => $res['nom'],
			'delai'      => $res['delai'],
			'delai_vrac' => $res['delai_vrac'] ?? '',
			'palettes'   => $res['palettes'],
			'options'    => bb_livraison_options(),
			'detail'     => $res['detail'],
		)
	);
}
add_action( 'woocommerce_checkout_create_order', 'bb_livraison_sur_commande' );
add_action( 'woocommerce_store_api_checkout_update_order_meta', 'bb_livraison_sur_commande' );

/* Après la commande, les options repartent à zéro. */
add_action(
	'woocommerce_thankyou',
	static function () {
		if ( function_exists( 'WC' ) && WC()->session ) {
			WC()->session->__unset( BB_SESSION_OPTIONS );
		}
	}
);

/**
 * Résumé de la livraison du panier pour le front (Store API, extension « bb »).
 */
function bb_livraison_resume(): array {
	$res = bb_livraison_panier();
	list( $cp ) = bb_livraison_destination();
	if ( ! $res ) {
		return array( 'zone' => null, 'code_postal' => $cp );
	}
	return array(
		'zone'        => $res['zone'],
		'code_postal' => $cp,
		'nom'         => $res['nom'] ?? '',
		'delai'       => $res['delai'] ?? '',
		'delai_vrac'  => $res['delai_vrac'] ?? '',
		'frais'       => $res['frais'],
		'detail'      => $res['detail'],
		'cadeaux'     => $res['cadeaux'],
		'erreurs'     => $res['erreurs'],
		'message'     => $res['message'] ?? '',
		'proche'      => (bool) ( $res['proche'] ?? false ),
		'options'     => bb_livraison_options(),
	);
}
