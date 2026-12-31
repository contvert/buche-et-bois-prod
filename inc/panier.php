<?php
/**
 * Panier : nombre de palettes et thermomètre de commande.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/**
 * Nombre de palettes du panier (lignes dont la variation a _bb_palette = oui, multipliées par la quantité).
 */
function bb_panier_palettes(): int {
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return 0;
	}
	$palettes = 0;
	foreach ( WC()->cart->get_cart() as $ligne ) {
		if ( ! empty( $ligne['bb_offert'] ) ) {
			continue; // Cadeau (allume-feux offerts) : ne compte pas.
		}
		$id = ! empty( $ligne['variation_id'] ) ? (int) $ligne['variation_id'] : (int) $ligne['product_id'];
		if ( bb_est_palette( $id ) ) {
			$palettes += (int) $ligne['quantity'];
		}
	}
	return $palettes;
}

/**
 * Nombre d'articles du panier (somme des quantités).
 */
function bb_panier_articles(): int {
	return ( function_exists( 'WC' ) && WC()->cart ) ? (int) WC()->cart->get_cart_contents_count() : 0;
}

/**
 * État du thermomètre (mêmes règles et mêmes textes que NavC.dc.html).
 *
 * @return array{pct:int,deg:string,txt:string,label:string,palettes:int}
 */
function bb_thermometre( int $palettes, int $articles ): array {
	$degres = array( '−3 °C', '5 °C', '13 °C', '21 °C' );
	$niveau = min( max( $palettes, $articles > 0 ? 1 : 0 ), 3 );
	if ( 0 === $articles ) {
		$txt = 'Livraison unique 20 € partout · Livré en 3 à 5 jours max · Satisfait ou remboursé';
	} else {
		$txt = 'Livraison unique 20 € · Livré en 3 à 5 jours max · Garantie Satisfait ou remboursé';
	}
	return array(
		'palettes' => $palettes,
		'pct'      => $articles > 0 ? (int) max( 33, min( 100, round( $niveau / 3 * 100 ) ) ) : 4,
		'deg'      => $degres[ $niveau ],
		'txt'      => $txt,
		'label'    => 'Livraison unique 20 € partout, livré en 3 à 5 jours max, garantie Satisfait ou remboursé',
	);
}
