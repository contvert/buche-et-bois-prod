<?php
/**
 * Offre 3 palettes : une boîte d'allume-feux ajoutée gratuitement au panier (ligne à 0 €).
 *
 * - Ajoutée dès que le panier compte 3 palettes, retirée en dessous.
 * - Si le client la retire lui-même, elle ne revient pas tant que le panier reste à 3 palettes ou plus.
 * - Quantité figée à 1, prix forcé à 0, mention « Offert » sur la ligne de commande.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/** SKU de la variation offerte (Allume-feux écologiques, 1 boîte). */
const BB_CADEAU_SKU = 'BB-AF-1';

/** Clé de session : le client a retiré le cadeau. */
const BB_SESSION_CADEAU_REFUSE = 'bb_cadeau_refuse';

/**
 * Clé de la ligne offerte dans le panier, ou ''.
 */
function bb_cadeau_cle(): string {
	foreach ( WC()->cart->get_cart() as $cle => $ligne ) {
		if ( ! empty( $ligne['bb_offert'] ) ) {
			return (string) $cle;
		}
	}
	return '';
}

/**
 * Met le panier en conformité avec l'offre (appelé avant chaque calcul des totaux).
 */
function bb_cadeau_synchroniser(): void {
	static $en_cours = false;
	if ( $en_cours || ! function_exists( 'WC' ) || ! WC()->cart ) {
		return;
	}
	$en_cours = true;

	$palettes = bb_panier_palettes();
	$cle      = bb_cadeau_cle();

	if ( $palettes >= 3 ) {
		$refuse = WC()->session && WC()->session->get( BB_SESSION_CADEAU_REFUSE );
		if ( ! $cle && ! $refuse ) {
			$variation = wc_get_product( wc_get_product_id_by_sku( BB_CADEAU_SKU ) );
			if ( $variation && $variation->is_type( 'variation' ) ) {
				WC()->cart->add_to_cart( $variation->get_parent_id(), 1, $variation->get_id(), $variation->get_variation_attributes(), array( 'bb_offert' => 1 ) );
			}
		}
	} else {
		if ( $cle ) {
			WC()->cart->remove_cart_item( $cle );
		}
		if ( WC()->session ) {
			WC()->session->__unset( BB_SESSION_CADEAU_REFUSE );
		}
	}

	$en_cours = false;
}

add_action(
	'woocommerce_before_calculate_totals',
	static function ( WC_Cart $panier ) {
		bb_cadeau_synchroniser();
		foreach ( $panier->get_cart() as $cle => $ligne ) {
			if ( ! empty( $ligne['bb_offert'] ) ) {
				$ligne['data']->set_price( 0 );
				if ( 1 !== (int) $ligne['quantity'] ) {
					$panier->cart_contents[ $cle ]['quantity'] = 1;
				}
			}
		}
	},
	5
);

/* Le client retire lui-même le cadeau : on respecte son choix. */
add_action(
	'woocommerce_remove_cart_item',
	static function ( string $cle, WC_Cart $panier ) {
		if ( ! empty( $panier->cart_contents[ $cle ]['bb_offert'] ) && bb_panier_palettes() >= 3 && WC()->session ) {
			WC()->session->set( BB_SESSION_CADEAU_REFUSE, 1 );
		}
	},
	10,
	2
);

/* Panier classique : quantité figée, prix « Offert ». */
add_filter(
	'woocommerce_cart_item_quantity',
	static function ( $html, $cle, $ligne ) {
		return empty( $ligne['bb_offert'] ) ? $html : '1';
	},
	10,
	3
);
add_filter(
	'woocommerce_cart_item_price',
	static function ( $html, $ligne ) {
		return empty( $ligne['bb_offert'] ) ? $html : esc_html__( 'Offert', 'buche-et-bois' );
	},
	10,
	2
);
add_filter(
	'woocommerce_cart_item_subtotal',
	static function ( $html, $ligne ) {
		return empty( $ligne['bb_offert'] ) ? $html : esc_html__( 'Offert', 'buche-et-bois' );
	},
	10,
	2
);

/* Store API : quantité non modifiable. */
add_filter(
	'woocommerce_store_api_product_quantity_editable',
	static function ( $modifiable, $produit, $ligne = null ) {
		return ( is_array( $ligne ) && ! empty( $ligne['bb_offert'] ) ) ? false : $modifiable;
	},
	10,
	3
);

/* Commande : la ligne garde la mention de l'offre. */
add_action(
	'woocommerce_checkout_create_order_line_item',
	static function ( WC_Order_Item_Product $article, $cle, array $valeurs ) {
		if ( ! empty( $valeurs['bb_offert'] ) ) {
			$article->add_meta_data( 'Offert', 'Offre 3 palettes : livraison offerte + 1 boîte d\'allume-feux', true );
			$article->add_meta_data( '_bb_offert', 1, true );
		}
	},
	10,
	3
);
