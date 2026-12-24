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
	$degres  = array( '−3 °C', '5 °C', '13 °C', '21 °C' );
	$reste   = 3 - $palettes;
	if ( $palettes >= 3 ) {
		$txt = 'Livraison offerte, et les allume-feux avec';
	} elseif ( 0 === $palettes ) {
		$txt = $articles ? 'Ajoutez une palette pour réchauffer la livraison' : 'Panier vide : il fait froid ici';
	} else {
		$txt = 'Plus que ' . $reste . ' palette' . ( $reste > 1 ? 's' : '' ) . ' pour la livraison offerte';
	}
	return array(
		'palettes' => $palettes,
		'pct'      => (int) max( 4, min( 100, round( $palettes / 3 * 100 ) ) ),
		'deg'      => $degres[ min( $palettes, 3 ) ],
		'txt'      => $txt,
		'label'    => 'Votre commande compte ' . $palettes . ' palette' . ( $palettes > 1 ? 's' : '' ) . ' sur les 3 qui donnent la livraison offerte',
	);
}
