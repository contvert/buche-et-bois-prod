<?php
/**
 * Flux XML natif Google Merchant Center / Google Shopping (RSS 2.0 + namespace g:).
 *
 * Accessible sur /feed/google-shopping.xml (ou ?bb_feed=google-shopping).
 * Exclut automatiquement les produits sans prix (« Sur devis ») et expose uniquement
 * les prix TTC réels issus de WooCommerce.
 *
 * @package buche-et-bois
 */

defined( 'ABSPATH' ) || exit;

/**
 * Échappe proprement un texte pour une balise XML UTF-8 (sans caractères de contrôle).
 */
function bb_gshopping_xml( string $texte, int $max = 0 ): string {
	$propre = wp_strip_all_tags( html_entity_decode( $texte, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	$propre = (string) preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', ' ', $propre );
	$propre = trim( (string) preg_replace( '/\s+/u', ' ', $propre ) );
	if ( $max > 0 && mb_strlen( $propre, 'UTF-8' ) > $max ) {
		$propre = rtrim( mb_substr( $propre, 0, $max - 1, 'UTF-8' ), " ,.;:-" ) . '…';
	}
	return htmlspecialchars( $propre, ENT_XML1 | ENT_QUOTES, 'UTF-8' );
}

/**
 * Retourne l'URL absolue de la meilleure image produit disponible.
 */
function bb_gshopping_image( WC_Product $item, WC_Product $parent ): string {
	$img = (string) get_the_post_thumbnail_url( $item->get_id(), 'full' );
	if ( '' === $img && $parent->get_id() !== $item->get_id() ) {
		$img = (string) get_the_post_thumbnail_url( $parent->get_id(), 'full' );
	}
	if ( '' === $img && function_exists( 'bb_image_produit' ) && function_exists( 'bb_produit_cle' ) ) {
		$img = (string) bb_image_produit( bb_produit_cle( $parent ), 'full' );
	}
	if ( '' === $img && function_exists( 'bb_asset' ) ) {
		$img = (string) bb_asset( 'img/logo.png' );
	}
	return $img;
}

/**
 * Construit le titre Merchant Center d'un produit simple ou d'une variation (max 150 car.).
 */
function bb_gshopping_titre( WC_Product $item, WC_Product $parent ): string {
	$base = function_exists( 'bb_nom_court' ) ? bb_nom_court( $parent ) : $parent->get_name();
	if ( $item->is_type( 'variation' ) ) {
		$attrs = array();
		foreach ( $item->get_attributes() as $cle => $val ) {
			if ( '' === $val ) {
				continue;
			}
			$terme    = taxonomy_exists( $cle ) ? get_term_by( 'slug', $val, $cle ) : false;
			$nom_attr = $terme instanceof WP_Term ? $terme->name : $val;
			$attrs[]  = '' !== $nom_attr ? $nom_attr : $val;
		}
		if ( ! empty( $attrs ) ) {
			$base .= ' — ' . implode( ' · ', $attrs );
		}
	}
	return $base;
}

/**
 * Construit la description produit enrichie avec les caractéristiques techniques.
 */
function bb_gshopping_description( WC_Product $item, WC_Product $parent, string $famille ): string {
	$parts = array();
	$court = trim( (string) ( $item->get_description() ?: $parent->get_short_description() ?: $parent->get_description() ) );
	if ( '' !== $court ) {
		$parts[] = wp_strip_all_tags( $court );
	} else {
		$parts[] = sprintf( '%s par Buche & bois, livré en France métropolitaine (hors Corse) et en Belgique.', bb_gshopping_titre( $item, $parent ) );
	}
	$specs = array();
	foreach ( (array) get_post_meta( $parent->get_id(), '_bb_specs', true ) as $sp ) {
		if ( is_array( $sp ) && count( $sp ) >= 2 ) {
			$specs[] = $sp[0] . ' : ' . $sp[1];
		}
	}
	if ( ! empty( $specs ) ) {
		$parts[] = implode( ' | ', array_slice( $specs, 0, 8 ) );
	}
	if ( 'poeles' === $famille ) {
		$parts[] = 'Vendu et livré appareil seul, hors installation (pose à confier à un installateur RGE Qualibois). Livraison unique 20 € en 3 à 5 jours maximum, garantie Satisfait ou remboursé.';
	} else {
		$parts[] = 'Livraison unique 20 € en 3 à 5 jours maximum, garantie Satisfait ou remboursé.';
	}
	return implode( ' ', $parts );
}

/**
 * Catégorie Google Merchant Center la plus pertinente selon la famille.
 */
function bb_gshopping_categorie_google( string $famille ): string {
	if ( 'poeles' === $famille ) {
		return '2056'; // Poêles et cheminées.
	}
	if ( in_array( $famille, array( 'accessoires', 'acc' ), true ) ) {
		return '505779'; // Accessoires pour cheminée et poêle à bois.
	}
	return '536'; // Combustibles pour cheminée.
}

/**
 * Émet le bloc XML d'un article Merchant Center.
 */
function bb_gshopping_emettre_item( WC_Product $item, WC_Product $parent ): void {
	$prix_ttc = (float) wc_get_price_including_tax( $item );
	if ( $prix_ttc <= 0 ) {
		return;
	}
	$reg_raw  = $item->get_regular_price();
	$reg_ttc  = ( '' !== $reg_raw && is_numeric( $reg_raw ) ) ? (float) wc_get_price_including_tax( $item, array( 'price' => (float) $reg_raw ) ) : 0.0;
	$en_promo = $item->is_on_sale() && $reg_ttc > $prix_ttc;
	$parent_id = $parent->get_id();
	$famille   = (string) get_post_meta( $parent_id, '_bb_famille', true );
	$id_sku    = trim( (string) $item->get_sku() );
	if ( '' === $id_sku ) {
		$id_sku = 'BB-' . $item->get_id();
	}
	$grp_sku = trim( (string) $parent->get_sku() );
	if ( '' === $grp_sku ) {
		$grp_sku = 'BB-GRP-' . $parent_id;
	}

	$titre = bb_gshopping_titre( $item, $parent );
	$desc  = bb_gshopping_description( $item, $parent, $famille );
	$lien  = (string) get_permalink( $item->get_id() );
	$image = bb_gshopping_image( $item, $parent );
	$dispo = $item->is_in_stock() ? 'in_stock' : 'out_of_stock';
	$prix  = number_format( $prix_ttc, 2, '.', '' ) . ' EUR';
	$gcat  = bb_gshopping_categorie_google( $famille );

	$cats_noms = wp_get_post_terms( $parent_id, 'product_cat', array( 'fields' => 'names' ) );
	$ptype     = ( ! is_wp_error( $cats_noms ) && ! empty( $cats_noms ) ) ? implode( ' > ', $cats_noms ) : 'Chauffage au bois';

	$gtin = '';
	if ( method_exists( $item, 'get_global_unique_id' ) ) {
		$gtin = trim( (string) $item->get_global_unique_id() );
	}
	$est_pal = function_exists( 'bb_est_palette' ) && bb_est_palette( $item );
	$label_0 = $en_promo ? 'promo-nouvelle-grille' : ( $est_pal ? 'palette-tarif-unique-20' : 'colis-ou-appareil' );
	$label_1 = '' !== $famille ? $famille : 'catalogue';

	echo "\t\t<item>\n";
	echo "\t\t\t<g:id>" . bb_gshopping_xml( $id_sku, 50 ) . "</g:id>\n";
	if ( $item->is_type( 'variation' ) ) {
		echo "\t\t\t<g:item_group_id>" . bb_gshopping_xml( $grp_sku, 50 ) . "</g:item_group_id>\n";
	}
	echo "\t\t\t<g:title>" . bb_gshopping_xml( $titre, 150 ) . "</g:title>\n";
	echo "\t\t\t<g:description>" . bb_gshopping_xml( $desc, 4500 ) . "</g:description>\n";
	echo "\t\t\t<g:link>" . htmlspecialchars( $lien, ENT_XML1 | ENT_QUOTES, 'UTF-8' ) . "</g:link>\n";
	if ( '' !== $image ) {
		echo "\t\t\t<g:image_link>" . htmlspecialchars( $image, ENT_XML1 | ENT_QUOTES, 'UTF-8' ) . "</g:image_link>\n";
	}
	echo "\t\t\t<g:availability>" . $dispo . "</g:availability>\n";
	if ( $en_promo ) {
		echo "\t\t\t<g:price>" . number_format( $reg_ttc, 2, '.', '' ) . " EUR</g:price>\n";
		echo "\t\t\t<g:sale_price>" . $prix . "</g:sale_price>\n";
	} else {
		echo "\t\t\t<g:price>" . $prix . "</g:price>\n";
	}
	echo "\t\t\t<g:brand>Buche &amp; bois</g:brand>\n";
	echo "\t\t\t<g:condition>new</g:condition>\n";
	if ( '' !== $gtin ) {
		echo "\t\t\t<g:gtin>" . bb_gshopping_xml( $gtin, 50 ) . "</g:gtin>\n";
		echo "\t\t\t<g:identifier_exists>yes</g:identifier_exists>\n";
	} else {
		echo "\t\t\t<g:mpn>" . bb_gshopping_xml( $id_sku, 70 ) . "</g:mpn>\n";
		echo "\t\t\t<g:identifier_exists>no</g:identifier_exists>\n";
	}
	echo "\t\t\t<g:google_product_category>" . $gcat . "</g:google_product_category>\n";
	echo "\t\t\t<g:product_type>" . bb_gshopping_xml( $ptype, 750 ) . "</g:product_type>\n";
	foreach ( array( 'FR', 'BE' ) as $pays ) {
		echo "\t\t\t<g:shipping>\n";
		echo "\t\t\t\t<g:country>" . $pays . "</g:country>\n";
		echo "\t\t\t\t<g:service>Livraison standard</g:service>\n";
		echo "\t\t\t\t<g:price>20.00 EUR</g:price>\n";
		echo "\t\t\t</g:shipping>\n";
	}
	echo "\t\t\t<g:custom_label_0>" . bb_gshopping_xml( $label_0, 100 ) . "</g:custom_label_0>\n";
	echo "\t\t\t<g:custom_label_1>" . bb_gshopping_xml( $label_1, 100 ) . "</g:custom_label_1>\n";
	echo "\t\t</item>\n";
}

add_action(
	'template_redirect',
	static function () {
		$chemin    = trim( (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ), '/' );
		$param_get = isset( $_GET['bb_feed'] ) ? sanitize_key( (string) wp_unslash( $_GET['bb_feed'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'feed/google-shopping.xml' !== $chemin && 'google-shopping' !== $param_get ) {
			return;
		}
		if ( ! function_exists( 'wc_get_products' ) ) {
			status_header( 503 );
			exit;
		}

		// Neutraliser tout statut 404 positionné par WP_Query sur l'URL virtuelle.
		global $wp_query;
		if ( isset( $wp_query ) && $wp_query instanceof WP_Query ) {
			$wp_query->is_404 = false;
		}

		status_header( 200 );
		header( 'Content-Type: application/xml; charset=UTF-8', true );
		header( 'Cache-Control: public, max-age=3600', true );
		header( 'X-Robots-Tag: noindex, follow', true );

		echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
		echo '<rss version="2.0" xmlns:g="http://base.google.com/ns/1.0">' . "\n";
		echo "\t<channel>\n";
		echo "\t\t<title>Buche &amp; bois — Catalogue Google Shopping</title>\n";
		echo "\t\t<link>" . htmlspecialchars( home_url( '/' ), ENT_XML1 | ENT_QUOTES, 'UTF-8' ) . "</link>\n";
		echo "\t\t<description>Bois de chauffage sec et extra sec, bûches compressées, granulés de bois ENplus A1 et poêles livrés en France et en Belgique.</description>\n";

		$produits = wc_get_products(
			array(
				'status'  => 'publish',
				'limit'   => -1,
				'orderby' => 'menu_order',
				'order'   => 'ASC',
			)
		);

		foreach ( $produits as $produit ) {
			if ( ! $produit instanceof WC_Product ) {
				continue;
			}
			if ( function_exists( 'bb_sur_devis' ) && bb_sur_devis( $produit ) ) {
				continue;
			}
			if ( $produit->is_type( 'variable' ) ) {
				foreach ( $produit->get_children() as $var_id ) {
					$variation = wc_get_product( (int) $var_id );
					if ( ! $variation instanceof WC_Product || 'publish' !== $variation->get_status() ) {
						continue;
					}
					if ( '' === $variation->get_price() ) {
						continue;
					}
					bb_gshopping_emettre_item( $variation, $produit );
				}
			} elseif ( '' !== $produit->get_price() ) {
				bb_gshopping_emettre_item( $produit, $produit );
			}
		}

		echo "\t</channel>\n";
		echo "</rss>\n";
		exit;
	},
	1
);
