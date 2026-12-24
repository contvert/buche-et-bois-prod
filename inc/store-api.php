<?php
/**
 * Extensions de la Store API WooCommerce (espace de noms « bb »).
 *
 * - products/*        : extensions.bb { texture, a_partir, rayon, sur_devis }
 * - cart.items[]      : extensions.bb { texture, palette, format, offert }
 * - cart              : extensions.bb { palettes, thermometre }
 *
 * Le front (panier latéral, thermomètre, recherche) lit ces données sans recharger la page.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

use Automattic\WooCommerce\StoreApi\Schemas\V1\CartItemSchema;
use Automattic\WooCommerce\StoreApi\Schemas\V1\CartSchema;
use Automattic\WooCommerce\StoreApi\Schemas\V1\ProductSchema;

/**
 * Schéma d'une propriété en lecture seule.
 */
function bb_schema( string $type, string $description ): array {
	return array(
		'description' => $description,
		'type'        => $type,
		'context'     => array( 'view', 'edit' ),
		'readonly'    => true,
	);
}

/**
 * Libellé du format d'une variation (« 30 cm · 2 m³ », « Palette 66 sacs »).
 */
function bb_format_variation( WC_Product $produit ): string {
	if ( ! $produit->is_type( 'variation' ) ) {
		return '';
	}
	$valeurs = array();
	foreach ( $produit->get_variation_attributes( false ) as $taxonomie => $slug ) {
		$terme     = taxonomy_exists( $taxonomie ) ? get_term_by( 'slug', $slug, $taxonomie ) : null;
		$valeurs[] = $terme ? $terme->name : $slug;
	}
	return implode( ' · ', array_filter( $valeurs ) );
}

/*
 * « woocommerce_blocks_loaded » est déclenché pendant plugins_loaded, donc avant le chargement du thème :
 * on enregistre les extensions à « after_setup_theme » (la Store API est prête, aucune requête REST n'a commencé).
 */
add_action(
	'after_setup_theme',
	static function () {
		if ( ! function_exists( 'woocommerce_store_api_register_endpoint_data' ) ) {
			return;
		}

		woocommerce_store_api_register_endpoint_data(
			array(
				'endpoint'        => ProductSchema::IDENTIFIER,
				'namespace'       => 'bb',
				'schema_type'     => ARRAY_A,
				'data_callback'   => static function ( WC_Product $produit ): array {
					$rayon = (string) get_post_meta( $produit->get_id(), '_bb_rayon', true );
					if ( '' === $rayon ) {
						$cats  = wc_get_product_terms( $produit->get_id(), 'product_cat', array( 'orderby' => 'parent', 'order' => 'ASC' ) );
						$rayon = $cats ? $cats[0]->name : '';
					}
					$cle = bb_produit_cle( $produit );
					return array(
						'id'        => $cle,
						'texture'   => bb_texture( $produit ),
						'image'     => bb_image_produit( $cle, 'carte' ),
						'image_hd'  => bb_image_produit( $cle, 'full' ),
						'a_partir'  => bb_a_partir( $produit ),
						'rayon'     => $rayon,
						'sur_devis' => bb_sur_devis( $produit ),
						'carte'     => $produit->is_type( array( 'simple', 'variable' ) ) ? bb_carte( $produit ) : null,
					);
				},
				'schema_callback' => static fn() => array(
					'carte'     => bb_schema( 'object', 'Carte du catalogue : textes, formats et prix.' ),
					'id'        => bb_schema( 'string', 'Identifiant maquette.' ),
					'texture'   => bb_schema( 'string', 'Texture de remplacement.' ),
					'image'     => bb_schema( 'string', 'URL vignette produit WebP.' ),
					'image_hd'  => bb_schema( 'string', 'URL photo produit HD WebP.' ),
					'a_partir'  => bb_schema( 'string', 'Prix d’appel affiché.' ),
					'rayon'     => bb_schema( 'string', 'Rayon principal.' ),
					'sur_devis' => bb_schema( 'boolean', 'Produit sans prix (sur devis).' ),
				),
			)
		);

		woocommerce_store_api_register_endpoint_data(
			array(
				'endpoint'        => CartItemSchema::IDENTIFIER,
				'namespace'       => 'bb',
				'schema_type'     => ARRAY_A,
				'data_callback'   => static function ( array $ligne ): array {
					$produit = $ligne['data'] ?? null;
					if ( ! $produit instanceof WC_Product ) {
						return array();
					}
					return array(
						'texture' => bb_texture( $produit ),
						'image'   => bb_image_produit( bb_produit_cle( $produit ), 'carte' ),
						'palette' => bb_est_palette( $produit ),
						'format'  => bb_format_variation( $produit ),
						'offert'  => ! empty( $ligne['bb_offert'] ),
					);
				},
				'schema_callback' => static fn() => array(
					'texture' => bb_schema( 'string', 'Texture de remplacement.' ),
					'image'   => bb_schema( 'string', 'URL vignette produit WebP.' ),
					'palette' => bb_schema( 'boolean', 'Compte comme une palette.' ),
					'format'  => bb_schema( 'string', 'Format choisi.' ),
					'offert'  => bb_schema( 'boolean', 'Ligne offerte.' ),
				),
			)
		);

		woocommerce_store_api_register_endpoint_data(
			array(
				'endpoint'        => CartSchema::IDENTIFIER,
				'namespace'       => 'bb',
				'schema_type'     => ARRAY_A,
				'data_callback'   => static function (): array {
					$palettes = bb_panier_palettes();
					return (array) apply_filters(
						'bb_store_api_panier',
						array(
							'palettes'    => $palettes,
							'thermometre' => bb_thermometre( $palettes, bb_panier_articles() ),
							'livraison'   => bb_livraison_resume(),
						)
					);
				},
				'schema_callback' => static fn() => array(
					'recap'       => bb_schema( 'object', 'Récapitulatif du tunnel de commande.' ),
					'palettes'    => bb_schema( 'integer', 'Nombre de palettes du panier.' ),
					'thermometre' => bb_schema( 'object', 'État du thermomètre de commande.' ),
					'livraison'   => bb_schema( 'object', 'Zone, délai, détail des frais et options de livraison.' ),
				),
			)
		);
	}
);
