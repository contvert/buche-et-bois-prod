<?php
/**
 * Offre cadeau 3 palettes désactivée : tarif unique de livraison à 20 € partout,
 * sans livraison gratuite ni ajout automatique d'allume-feux offerts.
 *
 * Ce fichier nettoie proprement toute ancienne ligne « bb_offert » éventuellement présente en session.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/**
 * Retire toute ancienne ligne cadeau « bb_offert » restée dans une session panier existante.
 */
function bb_cadeau_nettoyer_session(): void {
	static $en_cours = false;
	if ( $en_cours || ! function_exists( 'WC' ) || ! WC()->cart ) {
		return;
	}
	$en_cours = true;
	foreach ( WC()->cart->get_cart() as $cle => $ligne ) {
		if ( ! empty( $ligne['bb_offert'] ) ) {
			WC()->cart->remove_cart_item( $cle );
		}
	}
	$en_cours = false;
}
add_action( 'woocommerce_before_calculate_totals', 'bb_cadeau_nettoyer_session', 5 );
